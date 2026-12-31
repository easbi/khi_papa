<?php

use App\Helpers\MotivasiHarian;
use App\Models\Motivasi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kata motivasi pengingat WA, dikelola admin lewat Pengaturan Admin.
 * Yang tampil hanya yang aktif di tabel ini; kutipan dari API masuk
 * sebagai menunggu (tidak aktif) sampai disetujui admin.
 * Seed awal: hadist terverifikasi + cadangan lokal yang sebelumnya
 * tertanam di helper, langsung aktif supaya perilaku tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('motivasi')) {
            Schema::create('motivasi', function (Blueprint $table) {
                $table->id();
                $table->text('isi');
                $table->char('isi_hash', 64)->unique();
                $table->string('penulis')->nullable();
                // kutipan | hadist
                $table->string('jenis', 20)->default('kutipan');
                $table->string('tema', 50)->nullable();
                // Hanya yang aktif yang boleh tampil.
                $table->boolean('aktif')->default(false);
                // manual | api | bawaan
                $table->string('sumber', 20)->default('manual');
                $table->date('terakhir_tampil')->nullable();
                $table->unsignedInteger('jumlah_tampil')->default(0);
                $table->timestamps();
            });
        }

        $sekarang = now();
        $seed = [];
        foreach (MotivasiHarian::HADIST as $isi) {
            $seed[] = ['isi' => $isi, 'jenis' => 'hadist', 'tema' => 'kerja dan amanah'];
        }
        foreach (MotivasiHarian::CADANGAN as $isi) {
            $seed[] = ['isi' => $isi, 'jenis' => 'kutipan', 'tema' => 'disiplin dan tim'];
        }

        foreach ($seed as $item) {
            DB::table('motivasi')->insertOrIgnore([
                'isi' => $item['isi'],
                'isi_hash' => Motivasi::hashIsi($item['isi']),
                'penulis' => null,
                'jenis' => $item['jenis'],
                'tema' => $item['tema'],
                'aktif' => true,
                'sumber' => 'bawaan',
                'terakhir_tampil' => null,
                'jumlah_tampil' => 0,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('motivasi');
    }
};
