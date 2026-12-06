<?php

namespace App\Support;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The store the current request is for (resolved from the {slug} URL segment
 * by App\Http\Middleware\ResolveClient) and its POS database connection.
 */
class Store
{
    private static ?Client $current = null;

    public static function set(Client $client): void
    {
        self::$current = $client;
        self::connect((string) $client->db_name);
    }

    public static function get(): Client
    {
        return self::$current ?? throw new RuntimeException('No store resolved for this request.');
    }

    public static function has(): bool
    {
        return self::$current !== null;
    }

    /** Point the `pos` connection at a POS database (a name from the clients table, never from input). */
    public static function connect(string $dbName): void
    {
        if (config('database.connections.pos.database') === $dbName) {
            return;
        }
        config(['database.connections.pos.database' => $dbName]);
        DB::purge('pos');
    }

    /** Run a callback against another store's POS database (super admin pages). */
    public static function withPos(Client $client, callable $fn): mixed
    {
        self::connect((string) $client->db_name);

        return $fn();
    }
}
