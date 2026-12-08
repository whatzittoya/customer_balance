<?php

namespace App\Support;

use App\Models\Client;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * The Point Member Sync app (resources/sync-agent) as a zip for one store, with
 * data/preset.php holding our API address and the store's key, so tech support
 * only has to point it at the store's POS database.
 */
class SyncAgentZip
{
    public const FOLDER = 'pointmember-sync';

    public static function source(): string
    {
        return resource_path('sync-agent');
    }

    /** Path of a temp zip file; the caller sends and deletes it. */
    public static function build(Client $client): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is not enabled on this server.');
        }
        $path = tempnam(sys_get_temp_dir(), 'pms');
        $zip = new ZipArchive();
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the zip file.');
        }

        $src = self::source();
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($src) + 1));
            // Only the code and the data folder's guard file: never a local test install's settings.
            if (str_starts_with($rel, 'data/') && $rel !== 'data/.htaccess') {
                continue;
            }
            if (basename($rel) === '.DS_Store') {
                continue;
            }
            $zip->addFile($file->getPathname(), self::FOLDER . '/' . $rel);
        }
        $zip->addFromString(self::FOLDER . '/data/preset.php', self::preset($client));
        // XAMPP's curl often has no list of trusted HTTPS certificates: bring ours.
        if (($ca = self::caBundle()) !== null) {
            $zip->addFile($ca, self::FOLDER . '/lib/cacert.pem');
        }
        $zip->close();

        return $path;
    }

    public static function filename(Client $client): string
    {
        return self::FOLDER . '-' . $client->slug . '.zip';
    }

    /** The server's own CA bundle, when it has a readable one. */
    private static function caBundle(): ?string
    {
        $locations = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : [];
        foreach ([
            ini_get('curl.cainfo'), ini_get('openssl.cafile'), $locations['default_cert_file'] ?? null,
            '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem',
        ] as $file) {
            if (is_string($file) && $file !== '' && is_readable($file) && filesize($file) > 10000) {
                return $file;
            }
        }

        return null;
    }

    private static function preset(Client $client): string
    {
        $preset = [
            'api_url'      => rtrim(url('/api/sync'), '/'),
            'key'          => $client->syncKey(),
            'store'        => (string) $client->name,
            'slug'         => (string) $client->slug,
            'timezone'     => (string) config('app.timezone'),
            'generated_at' => now()->toIso8601String(),
        ];

        return "<?php\n// Made by Point Member for this store. Download a new zip after rotating the key.\nreturn "
            . var_export($preset, true) . ";\n";
    }
}
