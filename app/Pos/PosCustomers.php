<?php

namespace App\Pos;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * A store's POS `tbl_customers`. Read-only, except for the e-mail address that
 * staff can set so the customer can receive sign-in codes.
 */
class PosCustomers
{
    public const PAGE_SIZE = 50;

    public function __construct(private ?ConnectionInterface $db = null)
    {
        $this->db ??= DB::connection('pos');
    }

    /**
     * One page of active customers, optionally filtered on name / code / phone.
     *
     * @return array{rows:array<int,array<string,mixed>>,total:int,pages:int,page:int}
     */
    public function activeList(string $q = '', int $page = 1, ?int $pageSize = self::PAGE_SIZE): array
    {
        [$where, $params] = $this->activeWhere($q);
        $total = (int) $this->db->selectOne("SELECT COUNT(*) AS n FROM tbl_customers c $where", $params)->n;

        $sql = "SELECT c.id, c.name, c.code, c.phone1, c.email, COALESCE(c.balance, 0) AS balance
                FROM tbl_customers c $where ORDER BY c.name, c.id";
        if ($pageSize !== null) {
            $pages = max(1, (int) ceil($total / $pageSize));
            $page  = min(max(1, $page), $pages);
            $sql  .= ' LIMIT ' . $pageSize . ' OFFSET ' . (($page - 1) * $pageSize);
        } else {
            $pages = 1;
            $page  = 1;
        }

        return ['rows' => $this->rows($sql, $params), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** Sum of every active customer's balance — the deposit liability held. */
    public function totalBalance(): float
    {
        return (float) $this->db->selectOne("SELECT COALESCE(SUM(balance), 0) AS t FROM tbl_customers WHERE active = b'1'")->t;
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT id, name, code, phone1, email, created, expired,
                    COALESCE(balance, 0) AS balance, CAST(active AS UNSIGNED) AS active
             FROM tbl_customers WHERE id = ?',
            [$id]
        );
    }

    /**
     * @param array<int,int|string> $ids
     * @return array<int,array<string,mixed>> active customers with a code
     */
    public function findManyWithCode(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));

        return $this->rows(
            "SELECT id, name, code FROM tbl_customers
             WHERE id IN ($in) AND active = b'1' AND code IS NOT NULL AND code <> ''
             ORDER BY name, id",
            $ids
        );
    }

    /**
     * The customer a member code points at. Codes aren't unique in the POS, so
     * the oldest active row with that code wins — the same one every time.
     *
     * @return array<string,mixed>|null
     */
    public function findActiveByCode(string $code): ?array
    {
        if (trim($code) === '') {
            return null;
        }

        return $this->row(
            "SELECT id, name, code, phone1, email, COALESCE(balance, 0) AS balance
             FROM tbl_customers WHERE TRIM(code) = ? AND active = b'1'
             ORDER BY id LIMIT 1",
            [trim($code)]
        );
    }

    /**
     * Customers matching what someone typed on the app's sign-in page: their
     * member code or their e-mail address (both exact, case-insensitive).
     * Only active customers that have a member code can use the app.
     *
     * @return array<int,array<string,mixed>> at most a handful of rows
     */
    public function findForLogin(string $identifier): array
    {
        $id = trim($identifier);
        if ($id === '') {
            return [];
        }
        $base = "SELECT id, name, code, email FROM tbl_customers
                 WHERE active = b'1' AND code IS NOT NULL AND code <> '' AND ";

        if (str_contains($id, '@')) {
            $byEmail = $this->rows($base . 'LOWER(TRIM(email)) = LOWER(?) ORDER BY id LIMIT 5', [$id]);
            // Several rows with the same e-mail but the same code are still one member.
            $codes = array_unique(array_map(fn ($r) => strtolower(trim((string) $r['code'])), $byEmail));

            return count($codes) <= 1 ? array_slice($byEmail, 0, 1) : $byEmail;
        }

        // A shared code is one member for the app (the oldest row).
        return array_slice($this->rows($base . 'LOWER(TRIM(code)) = LOWER(?) ORDER BY id LIMIT 5', [$id]), 0, 1);
    }

    /** Set (or clear, with '') a customer's e-mail address in the POS. */
    public function setEmail(int $id, string $email): void
    {
        $this->db->update('UPDATE tbl_customers SET email = ? WHERE id = ?', [$email !== '' ? $email : null, $id]);
    }

    /**
     * Codes shared by more than one active customer.
     *
     * @return array<string,int> code => how many customers share it
     */
    public function duplicateCodes(): array
    {
        $out = [];
        foreach ($this->rows(
            "SELECT TRIM(code) AS code, COUNT(*) AS n FROM tbl_customers
             WHERE active = b'1' AND code IS NOT NULL AND TRIM(code) <> ''
             GROUP BY TRIM(code) HAVING n > 1"
        ) as $r) {
            $out[(string) $r['code']] = (int) $r['n'];
        }

        return $out;
    }

    /** @return array{0:string,1:array<int,string>} */
    private function activeWhere(string $q): array
    {
        $where  = "WHERE c.active = b'1'";
        $params = [];
        if ($q !== '') {
            // Escape LIKE wildcards so a literal % or _ in the query isn't a wildcard.
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (c.name LIKE ? OR c.code LIKE ? OR c.phone1 LIKE ?)';
            $params = [$like, $like, $like];
        }

        return [$where, $params];
    }

    /** @return array<int,array<string,mixed>> */
    private function rows(string $sql, array $params = []): array
    {
        return array_map(static fn ($r) => self::clean((array) $r), $this->db->select($sql, $params));
    }

    /** @return array<string,mixed>|null */
    private function row(string $sql, array $params = []): ?array
    {
        $r = $this->db->selectOne($sql, $params);

        return $r === null ? null : self::clean((array) $r);
    }

    /**
     * The POS sometimes keeps a member code with spaces around it (" ABC").
     * Point Member always uses the trimmed code, so the app, staff pages,
     * vouchers and messages agree on who the member is.
     *
     * @param array<string,mixed> $r
     * @return array<string,mixed>
     */
    private static function clean(array $r): array
    {
        if (isset($r['code']) && is_string($r['code'])) {
            $r['code'] = trim($r['code']);
        }

        return $r;
    }
}
