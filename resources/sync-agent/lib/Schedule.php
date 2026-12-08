<?php

/**
 * When to sync. The Windows task starts sync.php every minute; this decides
 * whether that minute is a sync. Modes: every N minutes, every N hours, or
 * daily at HH:MM.
 */
final class Schedule
{
    /** A run that starts a few seconds early still counts (the task fires once a minute). */
    private const GRACE = 20;

    /** @return array{mode:string,every:int,at:string} */
    public static function get(): array
    {
        $s = (array) Config::get('schedule', []);
        $mode = in_array($s['mode'] ?? '', ['minutes', 'hours', 'daily'], true) ? $s['mode'] : 'minutes';
        $at = isset($s['at']) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $s['at']) ? (string) $s['at'] : '02:00';

        return ['mode' => $mode, 'every' => max(1, (int) ($s['every'] ?? 15)), 'at' => $at];
    }

    /** @param array{mode:string,every:int,at:string} $s */
    public static function describe(array $s): string
    {
        if ($s['mode'] === 'daily') {
            return 'Every day at ' . $s['at'];
        }
        $unit = $s['mode'] === 'hours' ? 'hour' : 'minute';

        return $s['every'] === 1 ? "Every {$unit}" : "Every {$s['every']} {$unit}s";
    }

    /** @param array{mode:string,every:int,at:string} $s */
    public static function nextRun(array $s, ?int $lastRun, int $now): int
    {
        if ($s['mode'] === 'daily') {
            $todayAt = (int) strtotime(date('Y-m-d', $now) . ' ' . $s['at'] . ':00');
            if ($lastRun !== null && $lastRun >= $todayAt - self::GRACE) {
                return (int) strtotime('+1 day', $todayAt);
            }

            return $todayAt; // in the past = due now (e.g. the PC was off at that time)
        }
        if ($lastRun === null) {
            return $now;
        }

        return $lastRun + $s['every'] * ($s['mode'] === 'hours' ? 3600 : 60);
    }

    /** @param array{mode:string,every:int,at:string} $s */
    public static function isDue(array $s, ?int $lastRun, int $now): bool
    {
        return self::nextRun($s, $lastRun, $now) <= $now + self::GRACE;
    }
}
