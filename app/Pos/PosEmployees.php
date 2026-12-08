<?php

namespace App\Pos;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * A store's POS `tbl_employees`: staff login credentials (name/code + PIN) and
 * the staff list the super admin manages. Whether an employee may use this app
 * is decided separately, by a grant in the parent DB (client_users).
 */
class PosEmployees
{
    public function __construct(private ?ConnectionInterface $db = null)
    {
        $this->db ??= DB::connection('pos');
    }

    /**
     * A working employee by (name OR code) + PIN. Resigned and deactivated
     * staff are refused.
     *
     * @return array<string,mixed>|null
     */
    public function authenticate(string $username, string $pin): ?array
    {
        $r = $this->db->selectOne(
            "SELECT id, name, code, jobTitle FROM tbl_employees
             WHERE (name = ? OR code = ?) AND pin = ? AND pin <> ''
               AND active = b'1' AND resigned = b'0'
             LIMIT 1",
            [$username, $username, $pin]
        );

        return $r === null ? null : (array) $r;
    }

    /** @return array<int,array<string,mixed>> */
    public function all(): array
    {
        return array_map(static fn ($r) => (array) $r, $this->db->select(
            'SELECT id, name, code, jobTitle, pin, phone1, email,
                    CAST(active AS UNSIGNED) AS active, CAST(resigned AS UNSIGNED) AS resigned
             FROM tbl_employees ORDER BY name'
        ));
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $r = $this->db->selectOne(
            'SELECT id, name, code, jobTitle, pin, phone1, email,
                    CAST(active AS UNSIGNED) AS active, CAST(resigned AS UNSIGNED) AS resigned
             FROM tbl_employees WHERE id = ?',
            [$id]
        );

        return $r === null ? null : (array) $r;
    }

    /**
     * Is this name or code already used by someone else? Login matches
     * `name = :u OR code = :u`, so a collision would make it ambiguous.
     */
    public function loginNameTaken(string $value, ?int $exceptId = null): bool
    {
        if ($value === '') {
            return false;
        }
        $sql = 'SELECT 1 FROM tbl_employees WHERE (name = ? OR code = ?)';
        $params = [$value, $value];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return $this->db->selectOne($sql . ' LIMIT 1', $params) !== null;
    }

    /**
     * Add a member of staff. `active`, `driver` and `resigned` are NOT NULL
     * bit(1) columns with no default, so they are written explicitly — as
     * b'1'/b'0' literals: a bound PHP value would be the character '1' (0x31),
     * which MySQL rejects as "Data too long". Both are booleans resolved here.
     *
     * @param array<string,mixed> $d name, code, jobTitle, pin, phone, email, active, resigned
     */
    public function create(array $d): int
    {
        $active   = !empty($d['active']) ? "b'1'" : "b'0'";
        $resigned = !empty($d['resigned']) ? "b'1'" : "b'0'";

        $this->db->insert(
            "INSERT INTO tbl_employees (active, driver, resigned, name, code, jobTitle, pin, phone1, email, joined)
             VALUES ($active, b'0', $resigned, ?, ?, ?, ?, ?, ?, CURDATE())",
            [$d['name'], $d['code'] ?? null, $d['jobTitle'] ?? null, $d['pin'] ?? null, $d['phone'] ?? null, $d['email'] ?? null]
        );

        return (int) $this->db->getPdo()->lastInsertId();
    }

    /**
     * Update a member of staff. A null `pin` keeps the current one.
     *
     * @param array<string,mixed> $d
     */
    public function update(int $id, array $d): void
    {
        $active   = !empty($d['active']) ? "b'1'" : "b'0'";
        $resigned = !empty($d['resigned']) ? "b'1'" : "b'0'";

        $sql = "UPDATE tbl_employees SET name = ?, code = ?, jobTitle = ?, phone1 = ?, email = ?,
                    active = $active, resigned = $resigned";
        $params = [$d['name'], $d['code'] ?? null, $d['jobTitle'] ?? null, $d['phone'] ?? null, $d['email'] ?? null];
        if (($d['pin'] ?? null) !== null) {
            $sql .= ', pin = ?';
            $params[] = $d['pin'];
        }
        $params[] = $id;

        $this->db->update($sql . ' WHERE id = ?', $params);
    }

    public function setPin(int $id, string $pin): void
    {
        $this->db->update('UPDATE tbl_employees SET pin = ? WHERE id = ?', [$pin, $id]);
    }
}
