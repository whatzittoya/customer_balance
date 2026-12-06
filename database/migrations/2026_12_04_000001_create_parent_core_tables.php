<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parent tables the original (Slim) Point Member created from
 * sql/parent_schema.sql. Existing installs already have them, so each one is
 * only created when missing — running this on the live database is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sa_admins')) {
            Schema::create('sa_admins', function (Blueprint $t) {
                $t->integer('id', true); // signed int(11), as the original schema
                $t->string('username', 64)->unique('uq_sa_admins_username');
                $t->string('password_hash', 255);
                $t->dateTime('created_at');
            });
        }

        if (!Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $t) {
                $t->integer('id', true); // signed int(11), as the original schema
                $t->string('name', 120);
                $t->string('slug', 64)->unique('uq_clients_slug');
                $t->string('logo_path', 255)->nullable();
                $t->string('db_name', 64);
                $t->boolean('active')->default(true);
                $t->dateTime('created_at');
                $t->dateTime('updated_at');
            });
        }

        if (!Schema::hasTable('client_users')) {
            Schema::create('client_users', function (Blueprint $t) {
                $t->integer('id', true); // signed int(11), as the original schema
                $t->integer('client_id');
                $t->bigInteger('employee_id');
                $t->enum('role', ['admin', 'cashier'])->default('cashier');
                $t->dateTime('created_at');
                $t->unique(['client_id', 'employee_id'], 'uq_client_users');
                $t->foreign('client_id', 'fk_client_users_client')->references('id')->on('clients')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Never drop the original tables: they hold the live super admins,
        // clients and staff grants.
    }
};
