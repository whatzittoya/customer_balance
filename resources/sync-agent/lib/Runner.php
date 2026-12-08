<?php

/**
 * Runs a sync at most once at a time (a lock file) and records how it went in
 * data/status.json. Used by sync.php (scheduler) and the "Run now" button.
 */
final class Runner
{
    public const SKIPPED = 'skipped';
    public const BUSY = 'busy';
    public const OK = 'ok';
    public const ERROR = 'error';

    /** @return string one of the constants above */
    public static function run(bool $force, string $trigger): string
    {
        $lock = @fopen(PMS_DATA . '/sync.lock', 'c');
        if ($lock === false) {
            Log::error('Cannot open data/sync.lock. Check that the data folder is writable.');

            return self::ERROR;
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);

            return self::BUSY;
        }

        try {
            $status = self::status();
            if (!$force) {
                $last = isset($status['last_attempt_at']) ? (int) $status['last_attempt_at'] : null;
                if (!Config::get('enabled', false) || !Schedule::isDue(Schedule::get(), $last, time())) {
                    return self::SKIPPED;
                }
            }
            return self::sync($trigger, $status);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** Is a sync going on right now (in this or another process)? */
    public static function isRunning(): bool
    {
        $lock = @fopen(PMS_DATA . '/sync.lock', 'c');
        if ($lock === false) {
            return false;
        }
        $free = flock($lock, LOCK_EX | LOCK_NB);
        if ($free) {
            flock($lock, LOCK_UN);
        }
        fclose($lock);

        return !$free;
    }

    /** @return array<string,mixed> */
    public static function status(): array
    {
        return Config::readJson('status.json');
    }

    /** @param array<string,mixed> $status */
    private static function sync(string $trigger, array $status): string
    {
        @set_time_limit(0);
        $started = time();
        $status['last_attempt_at'] = $started;
        Config::writeJson('status.json', $status);
        Log::cleanup();
        Log::info("Sync started ({$trigger}).");

        $api = null;
        try {
            $api = new Api();
            $db = (array) Config::get('db', []);
            $counts = (new Syncer(Db::connect($db, (string) $db['name']), $api))->run();

            $sent = array_sum(array_column($counts, 'sent'));
            $parts = [];
            foreach ($counts as $table => $c) {
                $parts[] = str_replace('tbl_', '', $table) . ' ' . $c['sent'] . '/' . $c['checked'];
            }
            $message = "Sent {$sent} changed rows (" . implode(', ', $parts) . ') in ' . (time() - $started) . 's.';
            Log::info('Sync finished. ' . $message);
            $api->report('ok', $message);
            $result = self::OK;
        } catch (Throwable $e) {
            $message = $e->getMessage();
            Log::error('Sync failed: ' . $message);
            if ($api !== null) {
                try {
                    $api->report('error', $message);
                } catch (Throwable $ignored) {
                    // Point Member itself is unreachable: the log has it.
                }
            }
            $result = self::ERROR;
            $counts = [];
        }

        $status['last_finished_at'] = time();
        $status['last_result'] = $result;
        $status['last_message'] = $message;
        if ($result === self::OK) {
            $status['last_ok_at'] = time();
            $status['last_counts'] = $counts;
        }
        Config::writeJson('status.json', $status);

        return $result;
    }
}
