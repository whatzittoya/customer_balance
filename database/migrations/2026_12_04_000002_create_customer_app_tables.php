<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the customer app adds to the parent database. The POS database of
 * each store is never altered: customers are referred to by their POS member
 * code (tbl_customers.code), the same key the printed QR codes carry.
 */
return new class extends Migration
{
    public function up(): void
    {
        $client = static function (Blueprint $t): void {
            // clients.id is a signed int(11) in the original schema.
            $t->integer('client_id');
            $t->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
        };

        // Look of a store's customer app. One row per store, created on first save.
        Schema::create('client_themes', function (Blueprint $t) {
            $t->integer('client_id')->primary();
            $t->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
            $t->char('primary_color', 7)->default('#6d28d9');
            $t->char('secondary_color', 7)->default('#4f46e5');
            $t->string('balance_label', 40)->default('Saldo');
            $t->enum('balance_format', ['money', 'number'])->default('money');
            $t->string('welcome_text', 200)->nullable();
            $t->enum('tier_window', ['lifetime', '12m'])->default('lifetime');
            $t->timestamps();
        });

        Schema::create('client_banners', function (Blueprint $t) use ($client) {
            $t->id();
            $client($t);
            $t->string('image_path', 255);
            $t->string('link_url', 500)->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['client_id', 'active', 'sort']);
        });

        // Spend-based tiers: a customer is in the highest tier whose min_spend
        // they have reached (CONSUME spend from tbl_point_transactions).
        Schema::create('client_tiers', function (Blueprint $t) use ($client) {
            $t->id();
            $client($t);
            $t->string('name', 40);
            $t->decimal('min_spend', 15, 2)->default(0);
            $t->char('color', 7)->default('#b45309');
            $t->text('benefits')->nullable(); // one benefit per line
            $t->timestamps();
            $t->index(['client_id', 'min_spend']);
        });

        Schema::create('vouchers', function (Blueprint $t) use ($client) {
            $t->id();
            $client($t);
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->text('terms')->nullable();
            $t->string('image_path', 255)->nullable();
            $t->date('valid_from')->nullable();
            $t->date('valid_until')->nullable();
            $t->enum('audience', ['all', 'selected'])->default('all');
            $t->boolean('active')->default(true);
            $t->bigInteger('created_by_employee_id')->nullable();
            $t->timestamps();
            $t->index(['client_id', 'active']);
        });

        // Customers a "selected" voucher is for (by POS member code).
        Schema::create('voucher_targets', function (Blueprint $t) {
            $t->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $t->string('customer_code', 191);
            $t->primary(['voucher_id', 'customer_code']);
            $t->index('customer_code');
        });

        // One use per customer per voucher.
        Schema::create('voucher_redemptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $t->string('customer_code', 191);
            $t->dateTime('redeemed_at');
            $t->bigInteger('employee_id')->nullable();
            $t->string('employee_name', 191)->nullable();
            $t->unique(['voucher_id', 'customer_code']);
        });

        Schema::create('customer_otps', function (Blueprint $t) use ($client) {
            $t->id();
            $client($t);
            $t->string('customer_code', 191);
            $t->string('email', 191);
            $t->string('code_hash', 255);
            $t->dateTime('expires_at');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->dateTime('used_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->dateTime('created_at');
            $t->index(['client_id', 'customer_code', 'created_at']);
        });

        // Remember-me sessions of the customer app (the cookie holds the token,
        // only its sha256 is stored).
        Schema::create('customer_sessions', function (Blueprint $t) use ($client) {
            $t->id();
            $client($t);
            $t->string('customer_code', 191);
            $t->char('token_hash', 64)->unique();
            $t->string('user_agent', 255)->nullable();
            $t->dateTime('created_at');
            $t->dateTime('last_seen_at');
            $t->dateTime('expires_at');
            $t->index(['client_id', 'customer_code']);
        });

        // "Info" notifications. customer_code NULL = every customer of the store.
        Schema::create('client_announcements', function (Blueprint $t) use ($client) {
            $t->id();
            $client($t);
            $t->string('customer_code', 191)->nullable();
            $t->string('title', 160);
            $t->text('body')->nullable();
            $t->bigInteger('created_by_employee_id')->nullable();
            $t->timestamps();
            $t->index(['client_id', 'customer_code', 'created_at']);
        });

        // When a customer last opened their notifications (unread badge).
        Schema::create('customer_reads', function (Blueprint $t) use ($client) {
            $client($t);
            $t->string('customer_code', 191);
            $t->dateTime('last_read_at');
            $t->primary(['client_id', 'customer_code']);
        });
    }

    public function down(): void
    {
        foreach ([
            'customer_reads', 'client_announcements', 'customer_sessions', 'customer_otps',
            'voucher_redemptions', 'voucher_targets', 'vouchers', 'client_tiers',
            'client_banners', 'client_themes',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
