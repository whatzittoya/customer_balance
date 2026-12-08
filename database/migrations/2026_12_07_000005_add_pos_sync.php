<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores whose POS runs on their own PC push tbl_customers, tbl_employees and
 * tbl_point_transactions to us with the Point Member Sync app (a zip the super
 * admin downloads, pre-set with the store's key).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->boolean('pos_sync')->default(false)->after('db_name');
            $t->text('sync_key')->nullable()->after('pos_sync'); // "<secret>", encrypted with APP_KEY
            $t->dateTime('last_sync_at')->nullable()->after('sync_key');
            $t->string('last_sync_status', 20)->nullable()->after('last_sync_at');
            $t->text('last_sync_message')->nullable()->after('last_sync_status');
        });

        // A PIN reset by the super admin for a synced store. The sync keeps our
        // PIN while the POS still sends the PIN it had at the reset (pos_pin_sha);
        // once the POS PIN changes, the POS wins again and the row is removed.
        Schema::create('employee_pin_overrides', function (Blueprint $t) {
            $t->integer('client_id');
            $t->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
            $t->bigInteger('employee_id');
            $t->char('pos_pin_sha', 64);
            $t->dateTime('created_at');
            $t->primary(['client_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_pin_overrides');
        Schema::table('clients', function (Blueprint $t) {
            $t->dropColumn(['pos_sync', 'sync_key', 'last_sync_at', 'last_sync_status', 'last_sync_message']);
        });
    }
};
