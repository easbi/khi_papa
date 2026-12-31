<?php

namespace App\Jobs\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Rem global pengiriman WA KHI: maksimal 1 pesan per menit dari
 * nomor yang sama, lintas semua jalur (pengingat belum isi,
 * reminder kegiatan, ulang tahun, penugasan, laporan pimpinan).
 *
 * Ini pengaman terakhir di atas jeda 5 menit per kelompok yang
 * sudah ada. Setiap job WA memanggil klaimSlotWa() sebelum
 * mengirim. Slot diklaim atomik di tabel wa_gate (satu baris,
 * dikunci lockForUpdate): slot berikutnya selalu minimal 60 detik
 * sesudah slot sebelumnya. Bila slot job ini masih di masa depan,
 * job dilepas kembali ke antrean database dengan delay sampai
 * slotnya, jadi pesan tidak hilang dan tidak ada sleep menggantung.
 * Urutan wajar mengikuti urutan job diproses worker.
 */
trait RemGlobalWa
{
    /**
     * Klaim slot kirim. true = boleh kirim sekarang.
     * false = job sudah dijadwalkan ulang ke slotnya, berhenti di sini.
     */
    protected function klaimSlotWa(): bool
    {
        if (! Schema::hasTable('wa_gate')) {
            // Migrasi belum jalan: jangan sampai pesan hilang,
            // kirim seperti sebelum ada rem, beri peringatan di log.
            Log::warning('Rem global WA: tabel wa_gate belum ada, jalankan migrate. Pesan dikirim tanpa rem.');

            return true;
        }

        $slot = DB::transaction(function () {
            DB::table('wa_gate')->insertOrIgnore(['id' => 1]);

            $baris = DB::table('wa_gate')->where('id', 1)->lockForUpdate()->first();
            $sekarang = Carbon::now();
            $terakhir = $baris && $baris->terakhir_kirim
                ? Carbon::parse($baris->terakhir_kirim)
                : null;

            $slot = $terakhir && $terakhir->copy()->addSeconds(60)->gt($sekarang)
                ? $terakhir->copy()->addSeconds(60)
                : $sekarang;

            DB::table('wa_gate')->where('id', 1)->update([
                'terakhir_kirim' => $slot->format('Y-m-d H:i:s'),
            ]);

            return $slot;
        });

        $tunggu = Carbon::now()->diffInSeconds($slot, false);

        if ($tunggu <= 0) {
            return true;
        }

        if (isset($this->job) && $this->job) {
            // Lepas kembali ke antrean, tersedia lagi tepat di slotnya.
            $this->release((int) $tunggu);
            Log::info("Rem global WA: pesan ".static::class." dijadwalkan ulang {$tunggu} detik lagi agar maksimal 1 pesan/menit.");

            return false;
        }

        // Di luar antrean (tidak seharusnya terjadi, semua jalur WA
        // memakai antrean database): jangan hilangkan pesan.
        Log::warning('Rem global WA: job di luar antrean, pesan tetap dikirim.');

        return true;
    }
}
