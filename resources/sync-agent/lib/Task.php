<?php

/**
 * The Windows scheduled task that starts sync.php every minute. Whether a
 * minute really syncs is decided by the settings in the browser, so the task
 * itself never needs changing.
 */
final class Task
{
    public static function isWindows(): bool
    {
        return DIRECTORY_SEPARATOR === '\\';
    }

    /** php.exe for the task: the saved one, else next to XAMPP's php.ini. */
    public static function phpPath(): string
    {
        $saved = (string) Config::get('php_path', '');
        if ($saved !== '') {
            return $saved;
        }

        return self::detectPhp();
    }

    public static function detectPhp(): string
    {
        $candidates = [];
        $ini = php_ini_loaded_file();
        if (is_string($ini) && $ini !== '') {
            $candidates[] = dirname($ini) . DIRECTORY_SEPARATOR . (self::isWindows() ? 'php.exe' : 'php');
        }
        if (PHP_SAPI === 'cli' && PHP_BINARY !== '') {
            $candidates[] = PHP_BINARY;
        }
        $candidates[] = 'C:\\xampp\\php\\php.exe';
        foreach ($candidates as $c) {
            if (is_file($c)) {
                return $c;
            }
        }

        return $candidates[0];
    }

    public static function script(): string
    {
        return PMS_ROOT . DIRECTORY_SEPARATOR . 'sync.php';
    }

    /** The command to type in an administrator Command Prompt. */
    public static function createCommand(): string
    {
        $tr = '\\"' . self::phpPath() . '\\" \\"' . self::script() . '\\"';

        return 'schtasks /Create /TN "' . PMS_TASK . '" /SC MINUTE /MO 1 /TR "' . $tr . '" /RU SYSTEM /RL HIGHEST /F';
    }

    public static function deleteCommand(): string
    {
        return 'schtasks /Delete /TN "' . PMS_TASK . '" /F';
    }

    /** @return array{installed:bool,details:string} */
    public static function query(): array
    {
        if (!self::isWindows()) {
            return ['installed' => false, 'details' => 'Not Windows: run "php sync.php" from cron every minute instead.'];
        }
        [$code, $out] = self::exec('schtasks /Query /TN "' . PMS_TASK . '" /FO LIST');

        return ['installed' => $code === 0, 'details' => $code === 0 ? $out : ''];
    }

    /** @return array{ok:bool,output:string} */
    public static function install(): array
    {
        if (!self::isWindows()) {
            return ['ok' => false, 'output' => 'Windows only.'];
        }
        [$code, $out] = self::exec(self::createCommand());

        return ['ok' => $code === 0, 'output' => $out];
    }

    /** @return array{ok:bool,output:string} */
    public static function remove(): array
    {
        if (!self::isWindows()) {
            return ['ok' => false, 'output' => 'Windows only.'];
        }
        [$code, $out] = self::exec(self::deleteCommand());

        return ['ok' => $code === 0, 'output' => $out];
    }

    /** @return array{0:int,1:string} */
    private static function exec(string $cmd): array
    {
        if (!function_exists('exec')) {
            return [1, 'PHP exec() is disabled.'];
        }
        $out = [];
        $code = 1;
        @exec($cmd . ' 2>&1', $out, $code);

        return [(int) $code, trim(implode("\n", $out))];
    }
}
