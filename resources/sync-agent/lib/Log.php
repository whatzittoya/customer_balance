<?php

/** One file per day in data/logs, kept 30 days. Also printed when run from the command line. */
final class Log
{
    public const KEEP_DAYS = 30;

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function dir(): string
    {
        return PMS_DATA . '/logs';
    }

    private static function write(string $level, string $message): void
    {
        $line = '[' . date('H:i:s') . '] ' . str_pad($level, 5) . ' ' . str_replace(["\r", "\n"], ' ', $message) . PHP_EOL;
        if (!is_dir(self::dir())) {
            @mkdir(self::dir(), 0775, true);
        }
        @file_put_contents(self::dir() . '/' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
        if (PHP_SAPI === 'cli') {
            echo $line;
        }
    }

    /** @return array<int,string> dates (Y-m-d) that have a log, newest first */
    public static function dates(): array
    {
        $dates = [];
        foreach (glob(self::dir() . '/*.log') ?: [] as $file) {
            $d = basename($file, '.log');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                $dates[] = $d;
            }
        }
        rsort($dates);

        return $dates;
    }

    /** @return array<int,string> the last $max lines of a day's log */
    public static function tail(string $date, int $max = 500): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        $file = self::dir() . '/' . $date . '.log';
        if (!is_file($file)) {
            return [];
        }
        $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];

        return array_slice($lines, -$max);
    }

    public static function cleanup(): void
    {
        $cutoff = date('Y-m-d', strtotime('-' . self::KEEP_DAYS . ' days'));
        foreach (self::dates() as $d) {
            if ($d < $cutoff) {
                @unlink(self::dir() . '/' . $d . '.log');
            }
        }
    }
}
