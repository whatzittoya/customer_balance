<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The sign-in code in readable form, so store staff can give it to the member. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_otps', function (Blueprint $t) {
            $t->string('code', 6)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('customer_otps', function (Blueprint $t) {
            $t->dropColumn('code');
        });
    }
};
