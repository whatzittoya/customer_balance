<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A store's own home-screen icon for its customer app (else made from the logo). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_themes', function (Blueprint $t) {
            $t->string('icon_path', 255)->nullable()->after('tier_window');
        });
    }

    public function down(): void
    {
        Schema::table('client_themes', function (Blueprint $t) {
            $t->dropColumn('icon_path');
        });
    }
};
