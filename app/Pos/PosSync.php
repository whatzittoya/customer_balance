<?php

namespace App\Pos;

use App\Models\Client;
use App\Models\EmployeePinOverride;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Writes rows pushed by a store's sync app (their POS on their own PC) into the
 * store's POS database here. Every row is an upsert on its POS primary key, so
 * sending a row twice only overwrites it: no duplicates.
 *
 * Two fields belong to Point Member once set here:
 *   - tbl_customers.email: kept when we have one (staff set it for sign-in codes).
 *   - tbl_employees.pin: kept after a super admin reset, until the POS PIN changes.
 */
class PosSync
{
    public const MAX_ROWS = 500;

    /** Never synced: large and unused by Point Member. */
    private const SKIP_COLUMNS = ['image'];

    /** @var array<string,array<string,string>> table => column => type */
    private array $columns = [];

    public function __construct(private Client $client, private ?ConnectionInterface $db = null)
    {
        $this->db ??= DB::connection('pos');
    }

    /**
     * Columns of each synced table that we accept, as the server table has them.
     *
     * @return array<string,array<int,string>>
     */
    public function acceptedColumns(): array
    {
        $out = [];
        foreach (PosSchema::TABLES as $table) {
            $out[$table] = array_keys($this->columns($table));
        }

        return $out;
    }

    /**
     * @param array<int,mixed> $rows
     * @return int rows written
     */
    public function push(string $table, array $rows): int
    {
        if (!in_array($table, PosSchema::TABLES, true)) {
            throw new InvalidArgumentException("Unknown table {$table}.");
        }
        if ($rows === []) {
            return 0;
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('At most ' . self::MAX_ROWS . ' rows per request.');
        }

        $known = $this->columns($table);
        $first = $rows[0] ?? null;
        if (!is_array($first)) {
            throw new InvalidArgumentException('Each row must be an object.');
        }
        // The columns of this batch: what the sync app sent and we have, `id` first.
        $cols = array_values(array_filter(
            array_keys($first),
            fn ($c) => is_string($c) && isset($known[$c]) && !in_array($c, self::SKIP_COLUMNS, true)
        ));
        if (!in_array('id', $cols, true)) {
            throw new InvalidArgumentException('Rows need an id.');
        }

        $clean = [];
        foreach ($rows as $i => $row) {
            if (!is_array($row) || array_keys($row) !== array_keys($first)) {
                throw new InvalidArgumentException("Row {$i} has different columns from the first row.");
            }
            if (!is_int($row['id']) && !(is_string($row['id']) && ctype_digit($row['id']))) {
                throw new InvalidArgumentException("Row {$i} has no valid id.");
            }
            $r = [];
            foreach ($cols as $c) {
                $v = $row[$c];
                if ($v !== null && !is_scalar($v)) {
                    throw new InvalidArgumentException("Row {$i}, column {$c}: not a plain value.");
                }
                if (is_bool($v)) {
                    $v = (int) $v;
                } elseif (is_float($v)) {
                    // A bound float becomes a 14-digit string; keep every digit of a balance.
                    $v = json_encode($v);
                }
                $r[$c] = $v;
            }
            $r['id'] = (int) $r['id'];
            $clean[] = $r;
        }

        if ($table === 'tbl_employees' && in_array('pin', $cols, true)) {
            $clean = $this->keepResetPins($clean);
        }

        $this->db->transaction(function () use ($table, $cols, $known, $clean) {
            $this->upsert($table, $cols, $known, $clean);
        });

        return count($clean);
    }

    /**
     * @param array<int,string> $cols
     * @param array<string,string> $known column => type
     * @param array<int,array<string,mixed>> $rows
     */
    private function upsert(string $table, array $cols, array $known, array $rows): void
    {
        // bit(1) columns: a bound '1' is the byte 0x31 and is rejected, so cast.
        $holders = array_map(
            static fn ($c) => str_starts_with($known[$c], 'bit') ? 'CAST(? AS UNSIGNED)' : '?',
            $cols
        );
        $tuple = '(' . implode(', ', $holders) . ')';

        $updates = [];
        foreach ($cols as $c) {
            if ($c === 'id') {
                continue;
            }
            $q = '`' . $c . '`';
            $updates[] = $table === 'tbl_customers' && $c === 'email'
                ? "{$q} = IF({$q} IS NULL OR {$q} = '', VALUES({$q}), {$q})"
                : "{$q} = VALUES({$q})";
        }
        if ($updates === []) {
            $updates[] = '`id` = `id`';
        }

        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $cols) . '`) VALUES '
            . implode(', ', array_fill(0, count($rows), $tuple))
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updates);

        $bindings = [];
        foreach ($rows as $r) {
            foreach ($cols as $c) {
                $bindings[] = $r[$c];
            }
        }
        $this->db->statement($sql, $bindings);
    }

    /**
     * A PIN the super admin reset here stays while the POS still sends the PIN
     * it had then. A different POS PIN is a newer change: it wins and the
     * override goes.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private function keepResetPins(array $rows): array
    {
        $ids = array_column($rows, 'id');
        $overrides = EmployeePinOverride::where('client_id', $this->client->id)
            ->whereIn('employee_id', $ids)->pluck('pos_pin_sha', 'employee_id');
        if ($overrides->isEmpty()) {
            return $rows;
        }
        $ours = collect($this->db->table('tbl_employees')->whereIn('id', $overrides->keys())->pluck('pin', 'id'));

        foreach ($rows as &$r) {
            $sha = $overrides[$r['id']] ?? null;
            if ($sha === null) {
                continue;
            }
            if (hash_equals($sha, EmployeePinOverride::sha($r['pin']))) {
                $r['pin'] = $ours[$r['id']] ?? $r['pin'];
            } else {
                EmployeePinOverride::where('client_id', $this->client->id)->where('employee_id', $r['id'])->delete();
            }
        }

        return $rows;
    }

    /** @return array<string,string> column => lowercased type, without skipped columns */
    private function columns(string $table): array
    {
        if (!isset($this->columns[$table])) {
            $cols = [];
            foreach ($this->db->select('SHOW COLUMNS FROM `' . $table . '`') as $c) {
                $c = (array) $c;
                if (!in_array($c['Field'], self::SKIP_COLUMNS, true)) {
                    $cols[(string) $c['Field']] = strtolower((string) $c['Type']);
                }
            }
            $this->columns[$table] = $cols;
        }

        return $this->columns[$table];
    }
}
