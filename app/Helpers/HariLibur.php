<?php

namespace App\Helpers;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Penentu hari libur untuk notifikasi WA terjadwal.
 *
 * Libur = Sabtu/Minggu, atau tanggalnya ada di tabel holidays
 * (dikelola admin di Pengaturan Admin). Tabel lokal adalah sumber
 * kebenaran; API hari libur hanya dipakai saat admin menekan tombol
 * impor, tidak pernah dipanggil saat notifikasi berjalan.
 */
class HariLibur
{
    /** Apakah tanggal ini hari libur (akhir pekan atau terdaftar)? */
    public static function apakahLibur($tanggal = null): bool
    {
        $tgl = $tanggal ? Carbon::parse($tanggal) : Carbon::today();

        if ($tgl->isWeekend()) {
            return true;
        }

        if (! Schema::hasTable('holidays')) {
            return false;
        }

        return Holiday::whereDate('tanggal', $tgl->format('Y-m-d'))->exists();
    }

    /** Nama liburnya, bila terdaftar (akhir pekan tanpa nama = null). */
    public static function namaLibur($tanggal = null): ?string
    {
        $tgl = $tanggal ? Carbon::parse($tanggal) : Carbon::today();

        if (! Schema::hasTable('holidays')) {
            return null;
        }

        $row = Holiday::whereDate('tanggal', $tgl->format('Y-m-d'))->first();

        return $row ? $row->nama : null;
    }

    /**
     * Uraikan respons API hari libur menjadi daftar [tanggal, nama].
     *
     * Format terverifikasi dari https://api-harilibur.vercel.app/api?year=2026
     * (31 Des 2026): array berisi objek
     * {holiday_date: "2026-01-1", holiday_name: "...", is_national_holiday: true}.
     * Hanya libur nasional yang diambil; tanggal dinormalkan ke Y-m-d.
     * Format yang tidak dikenal menghasilkan array kosong supaya pemanggil
     * bisa gagal dengan pesan jelas, bukan mengimpor data ngawur.
     */
    public static function parseApiResponse($data, int $tahun): array
    {
        if (! is_array($data)) {
            return [];
        }

        $hasil = [];
        foreach ($data as $item) {
            if (! is_array($item)
                || ! isset($item['holiday_date'], $item['holiday_name'])
                || empty($item['is_national_holiday'])) {
                continue;
            }

            try {
                $tgl = Carbon::parse($item['holiday_date']);
            } catch (\Exception $e) {
                continue;
            }

            if ((int) $tgl->format('Y') !== $tahun) {
                continue;
            }

            $hasil[$tgl->format('Y-m-d')] = trim((string) $item['holiday_name']);
        }

        ksort($hasil);

        return array_map(
            fn ($tanggal, $nama) => ['tanggal' => $tanggal, 'nama' => $nama],
            array_keys($hasil),
            array_values($hasil)
        );
    }
}
