<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->string('foto_wajah_path')->nullable()->after('foto_path');
            $table->string('foto_kerja_path')->nullable()->after('foto_wajah_path');
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn(['foto_wajah_path', 'foto_kerja_path']);
        });
    }
};