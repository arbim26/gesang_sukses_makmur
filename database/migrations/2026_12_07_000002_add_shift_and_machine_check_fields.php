<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            // Fix: tambahkan shift yang diterima oleh endpoint absensi.
            $table->string('shift')->nullable()->after('tipe');
        });

        Schema::table('machine_reports', function (Blueprint $table) {
            // Fix: persistensikan indikator cek mesin.
            $table->boolean('cek_pelumas')->default(false)->after('photo_path');
            $table->boolean('cek_suhu')->default(false)->after('cek_pelumas');
            $table->boolean('cek_listrik')->default(false)->after('cek_suhu');
            $table->boolean('cek_bersih')->default(false)->after('cek_listrik');
        });
    }

    public function down(): void
    {
        Schema::table('machine_reports', function (Blueprint $table) {
            $table->dropColumn(['cek_pelumas', 'cek_suhu', 'cek_listrik', 'cek_bersih']);
        });

        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn('shift');
        });
    }
};