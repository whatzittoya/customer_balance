<?php

namespace App\Pos;

use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * A store's POS `tbl_point_transactions` — the balance ledger (TOPUP, CONSUME,
 * ADJUSTMENT, REFUND). Rows link to a customer through customerCode.
 */
class PosTransactions
{
    public const LABELS = ['TOPUP' => 'Top up', 'CONSUME' => 'Purchase', 'ADJUSTMENT' => 'Adjustment', 'REFUND' => 'Refund'];

    public function __construct(private ?ConnectionInterface $db = null)
    {
        $this->db ??= DB::connection('pos');
    }

    /** @return array<int,array<string,mixed>> newest first */
    public function historyForCode(string $code, ?int $limit = null): array
    {
        if ($code === '') {
            return [];
        }
        $sql = 'SELECT id, date, remark, amount, paymentMethod, paymentRemark, outlet, employeeName, station
                FROM tbl_point_transactions WHERE TRIM(customerCode) = ? ORDER BY date DESC, id DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return array_map(static fn ($r) => (array) $r, $this->db->select($sql, [trim($code)]));
    }

    public function countForCode(string $code): int
    {
        return $code === '' ? 0 : (int) $this->db->selectOne(
            'SELECT COUNT(*) AS n FROM tbl_point_transactions WHERE TRIM(customerCode) = ?',
            [trim($code)]
        )->n;
    }

    /** Total spent (CONSUME rows, as a positive number), optionally since a date. */
    public function spendForCode(string $code, ?CarbonInterface $since = null): float
    {
        if ($code === '') {
            return 0.0;
        }
        $sql = "SELECT COALESCE(-SUM(amount), 0) AS s FROM tbl_point_transactions
                WHERE TRIM(customerCode) = ? AND UPPER(TRIM(remark)) = 'CONSUME'";
        $params = [trim($code)];
        if ($since !== null) {
            $sql .= ' AND date >= ?';
            $params[] = $since->toDateTimeString();
        }

        return max(0.0, (float) $this->db->selectOne($sql, $params)->s);
    }

    public static function label(?string $remark): string
    {
        $r = strtoupper(trim((string) $remark));

        return self::LABELS[$r] ?? ($r !== '' ? ucfirst(strtolower($r)) : 'Transaction');
    }
}
