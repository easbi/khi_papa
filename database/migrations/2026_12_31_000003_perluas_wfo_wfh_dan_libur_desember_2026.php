<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dua perbaikan:
 *
 * 1. Kolom daily_activity.wfo_wfh di server berupa enum lama
 *    (WFO, WFA, Lembur, Adhoc, TL, Lainnya) sehingga entri baru
 *    Sakit/Cuti/Izin ditolak database dan form menampilkan
 *    "Upload gagal, Server error (500)" pada 40%. Kolom diubah
 *    menjadi varchar(50) supaya status baru (dan berikutnya)
 *    tidak perlu migrasi lagi. Di SQLite (tes) tidak ada enum,
 *    langkah ini dilewati.
 *
 * 2. Isi libur 24-25 Desember 2026 ke tabel holidays supaya
 *    pemberitahuan tanggal belum isi saat rekap/export tidak lagi
 *    meminta tanggal libur/cuti bersama itu. insertOrIgnore:
 *    tidak menimpa isian manual admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('daily_activity', 'wfo_wfh')) {
            $kolom = DB::selectOne(
                "SELECT DATA_TYPE AS tipe, IS_NULLABLE AS boleh_null
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'daily_activity'
                   AND COLUMN_NAME = 'wfo_wfh'"
            );

            if ($kolom && $kolom->tipe === 'enum') {
                $null = $kolom->boleh_null === 'YES' ? 'NULL' : 'NOT NULL';
                DB::statement("ALTER TABLE daily_activity MODIFY wfo_wfh VARCHAR(50) {$null}");
            }
        }

        if (Schema::hasTable('holidays')) {
            DB::table('holidays')->insertOrIgnore([
                [
                    'tanggal' => '2026-12-24',
                    'nama' => 'Cuti Bersama Kelahiran Yesus Kristus',
                    'sumber' => 'manual',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'tanggal' => '2026-12-25',
                    'nama' => 'Kelahiran Yesus Kristus',
                    'sumber' => 'manual',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan ke enum lama: data Sakit/Cuti/Izin
        // yang sudah tersimpan akan rusak. Baris libur Desember 2026
        // juga dibiarkan, admin bisa menghapusnya dari Pengaturan Admin.
    }
};
