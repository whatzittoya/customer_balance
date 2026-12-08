<?php

namespace App\Support;

use App\Pos\PosSchema;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Creates a new, empty POS database for a store and puts the Point Member
 * tables in it.
 *
 * On cPanel the app's MySQL user can't run CREATE DATABASE, so the database is
 * made with cPanel's `uapi` command and the app's user is given rights on it.
 * Elsewhere a plain CREATE DATABASE is used.
 */
class PosDatabase
{
    private const UAPI = '/usr/bin/uapi';

    /** The database name for a store slug: "<prefix>pm_<slug>", at most 64 characters. */
    public static function nameFor(string $slug): string
    {
        $base = 'pm_' . str_replace('-', '_', strtolower($slug));

        return substr(self::prefix() . $base, 0, 64);
    }

    /**
     * Create the database and its tables. Throws with a message fit for the
     * super admin when anything fails; a database made before the failure is
     * left in place (it is empty) and named in the message.
     */
    public static function create(string $name): void
    {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $name)) {
            throw new RuntimeException('Invalid database name.');
        }
        if (self::exists($name)) {
            throw new RuntimeException("Database {$name} already exists. Pick it from the list instead.");
        }

        if (self::useCpanel()) {
            self::uapi('create_database', ['name' => $name]);
            self::uapi('set_privileges_on_database', [
                'user'       => (string) config('database.connections.mysql.username'),
                'database'   => $name,
                'privileges' => 'ALL%20PRIVILEGES', // uapi decodes URL escapes
            ]);
        } else {
            DB::statement('CREATE DATABASE `' . $name . '` CHARACTER SET latin1');
        }

        try {
            Store::connect($name);
            PosSchema::create(DB::connection('pos'));
        } catch (Throwable $e) {
            throw new RuntimeException("Database {$name} was created, but its tables could not be: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Delete a store's POS database. Never the app's own database.
     */
    public static function drop(string $name): void
    {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $name)) {
            throw new RuntimeException('Invalid database name.');
        }
        if (in_array(strtolower($name), ['information_schema', 'mysql', 'performance_schema', 'sys', strtolower((string) config('database.connections.mysql.database'))], true)) {
            throw new RuntimeException("Database {$name} is not a store database.");
        }
        if (!self::exists($name)) {
            return;
        }
        DB::purge('pos');
        if (self::useCpanel()) {
            self::uapi('delete_database', ['name' => $name]);
        } else {
            DB::statement('DROP DATABASE `' . $name . '`');
        }
    }

    public static function exists(string $name): bool
    {
        return DB::selectOne('SELECT 1 AS x FROM information_schema.schemata WHERE schema_name = ?', [$name]) !== null;
    }

    /** cPanel names databases "<account>_<name>"; the app's DB user carries the same prefix. */
    private static function prefix(): string
    {
        $configured = config('pointmember.pos_db.prefix');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }
        if (!self::useCpanel()) {
            return '';
        }
        $user = (string) config('database.connections.mysql.username');

        return str_contains($user, '_') ? strstr($user, '_', true) . '_' : '';
    }

    private static function useCpanel(): bool
    {
        return match ((string) config('pointmember.pos_db.driver', 'auto')) {
            'cpanel' => true,
            'mysql'  => false,
            default  => is_executable(self::UAPI) && function_exists('proc_open'),
        };
    }

    /** @param array<string,string> $args */
    private static function uapi(string $function, array $args): void
    {
        $cmd = [self::UAPI, '--output=json', 'Mysql', $function];
        foreach ($args as $k => $v) {
            $cmd[] = $k . '=' . $v;
        }
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($proc)) {
            throw new RuntimeException('Could not run cPanel uapi.');
        }
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);

        $result = json_decode($out, true)['result'] ?? null;
        if (!is_array($result) || (int) ($result['status'] ?? 0) !== 1) {
            $why = is_array($result) ? implode(' ', (array) ($result['errors'] ?? [])) : trim($err ?: $out);
            throw new RuntimeException("cPanel refused {$function}: " . ($why !== '' ? $why : 'no reason given') . '.');
        }
    }
}
