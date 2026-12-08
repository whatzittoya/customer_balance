<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Member codes are now always used trimmed (the POS can keep " ABC"). Codes
 * saved before with their spaces are trimmed so they still match.
 */
return new class extends Migration
{
    public function up(): void
    {
        // table => the other column of its unique key on customer_code (null: no unique key)
        foreach ([
            'customer_otps' => null, 'customer_sessions' => null, 'client_announcements' => null,
            'voucher_targets' => 'voucher_id', 'voucher_redemptions' => 'voucher_id', 'customer_reads' => 'client_id',
        ] as $table => $key) {
            if ($key !== null) {
                // Drop a spaced row whose trimmed twin exists, or the update would collide.
                DB::statement("DELETE r FROM `{$table}` r JOIN `{$table}` t
                    ON t.`{$key}` = r.`{$key}` AND t.customer_code = TRIM(r.customer_code)
                    WHERE r.customer_code <> TRIM(r.customer_code)");
            }
            DB::table($table)->whereNotNull('customer_code')
                ->whereRaw('customer_code <> TRIM(customer_code)')
                ->update(['customer_code' => DB::raw('TRIM(customer_code)')]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: trimmed codes are what the app uses.
    }
};
