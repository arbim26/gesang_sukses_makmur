<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class PresentationSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ([
            'machine_reports',
            'absensis',
            'surat_jalans',
            'detail_invoices',
            'invoices',
            'purchase_orders',
            'barangs',
            'customers',
            'rekenings',
            'pegawais',
        ] as $table) {
            DB::table($table)->truncate();
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->call([
            RekeningSeeder::class,
            PegawaiSeeder::class,
            CustomerSeeder::class,
            BarangSeeder::class,
            PurchaseOrderSeeder::class,
            InvoiceSeeder::class,
            DetailInvoiceSeeder::class,
            SuratJalanSeeder::class,
        ]);

        $now = Carbon::now();

        DB::table('absensis')->insert([
            [
                'Id_Pegawai' => 'PGW-004',
                'tipe' => 'masuk',
                'waktu' => Carbon::now()->subDays(1)->setTime(7, 55),
                'foto_path' => null,
                'latitude' => -6.2088000,
                'longitude' => 106.8456000,
                'keterangan' => 'Presensi masuk sebelum memulai kerja.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'Id_Pegawai' => 'PGW-004',
                'tipe' => 'pulang',
                'waktu' => Carbon::now()->subDays(1)->setTime(16, 10),
                'foto_path' => null,
                'latitude' => -6.2088000,
                'longitude' => 106.8456000,
                'keterangan' => 'Presensi pulang.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'Id_Pegawai' => 'PGW-005',
                'tipe' => 'masuk',
                'waktu' => Carbon::now()->setTime(7, 48),
                'foto_path' => null,
                'latitude' => -6.2088000,
                'longitude' => 106.8456000,
                'keterangan' => 'Siap melakukan pengiriman barang.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('machine_reports')->insert([
            [
                'report_code' => 'RPT-DEMO-001',
                'id_pegawai' => 'PGW-003',
                'machine_name' => 'CNC Milling R1',
                'shift' => 'Pagi',
                'machine_status' => 'Normal',
                'notes' => 'Mesin beroperasi normal. Pengecekan oli dan pendingin selesai.',
                'has_photo' => false,
                'photo_path' => null,
                'reported_at' => Carbon::now()->subHours(3),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'report_code' => 'RPT-DEMO-002',
                'id_pegawai' => 'PGW-004',
                'machine_name' => 'Mesin Bubut B2',
                'shift' => 'Pagi',
                'machine_status' => 'Service',
                'notes' => 'Muncul suara tidak normal pada kepala lepas. Perlu pengecekan teknis.',
                'has_photo' => false,
                'photo_path' => null,
                'reported_at' => Carbon::now()->subHours(1),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'report_code' => 'RPT-DEMO-003',
                'id_pegawai' => 'PGW-005',
                'machine_name' => 'Kompressor Utama',
                'shift' => 'Siang',
                'machine_status' => 'Rusak',
                'notes' => 'Tekanan tidak stabil dan perlu perbaikan sebelum produksi dilanjutkan.',
                'has_photo' => false,
                'photo_path' => null,
                'reported_at' => Carbon::now(),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->command->info('Seeder presentasi berhasil: rekening, pegawai, customer, barang, PO, invoice, detail, surat jalan, absensi, dan laporan mesin telah terisi.');
    }
}
