<?php

/** The store's POS MySQL on this computer. */
final class Db
{
    public const TABLES = ['tbl_customers', 'tbl_employees', 'tbl_point_transactions'];

    private const SYSTEM = ['information_schema', 'mysql', 'performance_schema', 'sys'];

    /** @param array<string,mixed> $c host, port, user, pass */
    public static function connect(array $c, ?string $database = null): PDO
    {
        $dsn = 'mysql:host=' . ($c['host'] ?? '127.0.0.1') . ';port=' . (int) ($c['port'] ?? 3306)
            . ($database !== null && $database !== '' ? ';dbname=' . $database : '')
            . ';charset=utf8'; // the POS tables are latin1: MySQL converts, we always get UTF-8

        try {
            return new PDO($dsn, (string) ($c['user'] ?? ''), (string) ($c['pass'] ?? ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 10,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(self::explain($e), 0, $e);
        }
    }

    /**
     * Databases on the server, each with how many of the three POS tables it has.
     *
     * @return array<string,int>
     */
    public static function databases(PDO $pdo): array
    {
        $out = [];
        foreach ($pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN) as $name) {
            if (!in_array(strtolower((string) $name), self::SYSTEM, true)) {
                $out[(string) $name] = 0;
            }
        }
        $in = implode(',', array_fill(0, count(self::TABLES), '?'));
        $st = $pdo->prepare("SELECT table_schema AS db, COUNT(*) AS n FROM information_schema.tables
                             WHERE table_name IN ($in) GROUP BY table_schema");
        $st->execute(self::TABLES);
        foreach ($st->fetchAll() as $r) {
            if (isset($out[$r['db']])) {
                $out[$r['db']] = (int) $r['n'];
            }
        }

        return $out;
    }

    /** @return array<int,string> POS tables this database lacks */
    public static function missingTables(PDO $pdo, string $database): array
    {
        $in = implode(',', array_fill(0, count(self::TABLES), '?'));
        $st = $pdo->prepare("SELECT LOWER(table_name) FROM information_schema.tables WHERE table_schema = ? AND table_name IN ($in)");
        $st->execute(array_merge([$database], self::TABLES));

        return array_values(array_diff(self::TABLES, $st->fetchAll(PDO::FETCH_COLUMN)));
    }

    private static function explain(PDOException $e): string
    {
        $msg = $e->getMessage();
        if (stripos($msg, 'old insecure authentication') !== false) {
            return 'This MySQL user still has an old-style (pre-4.1) password, which current PHP cannot use. '
                . 'In MySQL run: SET old_passwords = 0; SET PASSWORD FOR \'user\'@\'host\' = PASSWORD(\'...\'); — or create a new user for the sync app.';
        }
        if (strpos($msg, '[2002]') !== false) {
            return 'Cannot reach MySQL at that host and port. Is the POS database server running? (' . $msg . ')';
        }
        if (strpos($msg, '[1045]') !== false) {
            return 'MySQL refused this user name or password.';
        }

        return $msg;
    }
}
