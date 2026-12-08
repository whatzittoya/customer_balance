<?php

/**
 * data/preset.php: our API address and the store's key (made by Point Member,
 * comes in the zip). data/config.php: what tech support set up here.
 * data/status.json and data/state/*.json: the sync's own bookkeeping.
 */
final class Config
{
    /** @var array<string,mixed>|null */
    private static $config = null;

    /** @var array<string,mixed>|null */
    private static $preset = null;

    /** @return mixed */
    public static function preset(?string $key = null, $default = null)
    {
        if (self::$preset === null) {
            $file = PMS_DATA . '/preset.php';
            self::$preset = is_file($file) ? (array) include $file : [];
        }

        return $key === null ? self::$preset : (self::$preset[$key] ?? $default);
    }

    /** @return mixed */
    public static function get(string $key, $default = null)
    {
        if (self::$config === null) {
            $file = PMS_DATA . '/config.php';
            self::$config = is_file($file) ? (array) include $file : [];
        }

        return self::$config[$key] ?? $default;
    }

    public static function isConfigured(): bool
    {
        $db = self::get('db', []);

        return is_array($db) && !empty($db['name']);
    }

    /** @param array<string,mixed> $values merged into data/config.php */
    public static function save(array $values): void
    {
        self::get('db'); // load
        self::$config = array_merge((array) self::$config, $values);
        self::writeFile(PMS_DATA . '/config.php', "<?php\n// Point Member Sync settings. Change them in the browser (setup.php).\nreturn "
            . var_export(self::$config, true) . ";\n");
    }

    /** @return array<string,mixed> */
    public static function readJson(string $name): array
    {
        $file = PMS_DATA . '/' . $name;
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : [];
    }

    /** @param array<string,mixed> $data */
    public static function writeJson(string $name, array $data): void
    {
        self::writeFile(PMS_DATA . '/' . $name, (string) json_encode($data));
    }

    public static function writeFile(string $file, string $contents): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Cannot create folder {$dir}.");
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $contents, LOCK_EX) === false) {
            throw new RuntimeException("Cannot write {$file}. Check that the data folder is writable.");
        }
        // Windows can refuse to replace a file another process is reading: copy instead.
        if (!@rename($tmp, $file) && !(@copy($tmp, $file) && @unlink($tmp))) {
            @unlink($tmp);
            throw new RuntimeException("Cannot replace {$file}.");
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }
}
