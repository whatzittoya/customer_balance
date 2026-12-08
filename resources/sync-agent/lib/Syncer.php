<?php

/**
 * One sync: for each POS table, read every row in id order, compare it with
 * what was sent last time (a hash per id in data/state/<table>.json) and send
 * only new or changed rows. Point Member upserts on the POS id, so a row sent
 * twice (a run cut short, a full resync) only overwrites itself: never a duplicate.
 */
final class Syncer
{
    /** Staff first: a store can sign in as soon as its staff are there. */
    public const TABLES = ['tbl_employees', 'tbl_customers', 'tbl_point_transactions'];

    private const READ_CHUNK = 2000;

    /** Never sent: photos, large and unused by Point Member. */
    private const SKIP = ['image'];

    /** @var PDO */
    private $pdo;

    /** @var Api */
    private $api;

    /** @var int */
    private $batch = 500;

    public function __construct(PDO $pdo, Api $api)
    {
        $this->pdo = $pdo;
        $this->api = $api;
    }

    /** @return array<string,array{checked:int,sent:int}> */
    public function run(): array
    {
        $ping = $this->api->ping();
        $this->batch = max(1, min(500, (int) ($ping['max_rows'] ?? 500)));
        $serverColumns = (array) ($ping['columns'] ?? []);

        $result = [];
        foreach (self::TABLES as $table) {
            $result[$table] = $this->syncTable($table, (array) ($serverColumns[$table] ?? []));
            Log::info(sprintf('%s: %d rows checked, %d sent.', $table, $result[$table]['checked'], $result[$table]['sent']));
        }

        return $result;
    }

    /** Forget what was sent, so the next run sends everything again. */
    public static function forgetState(): void
    {
        foreach (self::TABLES as $table) {
            @unlink(PMS_DATA . '/state/' . $table . '.json');
        }
    }

    /**
     * @param array<int,string> $serverColumns
     * @return array{checked:int,sent:int}
     */
    private function syncTable(string $table, array $serverColumns): array
    {
        if ($serverColumns === []) {
            throw new RuntimeException("Point Member did not list the columns of {$table}.");
        }
        $local = [];
        foreach ($this->pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll() as $c) {
            $local[(string) $c['Field']] = strtolower((string) $c['Type']);
        }
        $cols = [];
        foreach ($local as $name => $type) {
            if (in_array($name, $serverColumns, true) && !in_array($name, self::SKIP, true)) {
                $cols[] = $name;
            }
        }
        if (!in_array('id', $cols, true)) {
            throw new RuntimeException("{$table} has no id column.");
        }
        $select = [];
        foreach ($cols as $c) {
            // bit(1) comes out of MySQL as a raw byte; send it as 0/1.
            $select[] = strpos($local[$c], 'bit') === 0 ? "CAST(`{$c}` AS UNSIGNED) AS `{$c}`" : "`{$c}`";
        }
        $read = $this->pdo->prepare('SELECT ' . implode(', ', $select) . " FROM `{$table}` WHERE id > ? ORDER BY id LIMIT " . self::READ_CHUNK);

        $stateFile = 'state/' . $table . '.json';
        $state = Config::readJson($stateFile);
        $queue = [];
        $checked = 0;
        $sent = 0;
        $lastId = 0;

        while (true) {
            $read->execute([$lastId]);
            $rows = $read->fetchAll();
            if ($rows === []) {
                break;
            }
            foreach ($rows as $row) {
                $row = self::normalize($row);
                $lastId = $row['id'];
                $checked++;
                $hash = substr(md5((string) json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)), 0, 16);
                if (($state[$lastId] ?? null) !== $hash) {
                    $queue[$lastId] = [$row, $hash];
                }
                if (count($queue) >= $this->batch) {
                    $sent += $this->flush($table, $queue, $state, $stateFile);
                }
            }
            if (count($rows) < self::READ_CHUNK) {
                break;
            }
        }
        if ($queue !== []) {
            $sent += $this->flush($table, $queue, $state, $stateFile);
        }

        return ['checked' => $checked, 'sent' => $sent];
    }

    /**
     * Send the queued rows; only once Point Member has them is the state saved.
     *
     * @param array<int,array{0:array<string,mixed>,1:string}> $queue
     * @param array<int|string,string> $state
     */
    private function flush(string $table, array &$queue, array &$state, string $stateFile): int
    {
        $rows = [];
        foreach ($queue as $item) {
            $rows[] = $item[0];
        }
        $this->api->push($table, $rows);
        foreach ($queue as $id => $item) {
            $state[$id] = $item[1];
        }
        Config::writeJson($stateFile, $state);
        $n = count($queue);
        $queue = [];

        return $n;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function normalize(array $row): array
    {
        foreach ($row as $k => $v) {
            // MySQL 5.1 allows 0000-00-00; strict MySQL on the server does not.
            if (is_string($v) && strncmp($v, '0000-00-00', 10) === 0) {
                $row[$k] = null;
            }
        }
        $row['id'] = (int) $row['id'];

        return $row;
    }
}
