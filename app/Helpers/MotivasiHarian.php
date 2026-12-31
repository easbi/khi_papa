<?php

namespace App\Helpers;

use App\Models\Motivasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Kutipan motivasi harian untuk pengingat WA belum isi kegiatan.
 *
 * Sumber utama: tabel `motivasi` yang dikelola admin di Pengaturan
 * Admin. Yang tampil hanya baris aktif; kutipan dari API masuk ke
 * tabel sebagai menunggu dan baru tampil setelah admin
 * mengaktifkannya. API tidak dipanggil saat pengingat jalan, hanya
 * saat admin menekan "Ambil dari API".
 *
 * Rotasi: satu kutipan yang sama untuk semua pegawai pada hari itu
 * (pilihan di-cache per tanggal), mengutamakan yang paling lama
 * belum tampil. Tanggal tampil terakhir dan jumlah tampil dicatat.
 *
 * Bila tabel belum ada atau tidak ada yang aktif, dipakai cara lama:
 * hadist lokal di hari ganjil, kutipan API ZenQuotes di hari genap
 * (di-cache harian), cadangan lokal Bahasa Indonesia bila API gagal.
 */
class MotivasiHarian
{
    /** Hadist terverifikasi (teks terjemahan + perawi). */
    public const HADIST = [
        '"Sesungguhnya Allah mencintai seseorang yang apabila bekerja, ia mengerjakannya dengan itqan (tekun dan profesional)." (HR. Ath-Thabrani)',
        '"Tidaklah seseorang memakan makanan yang lebih baik daripada hasil kerja tangannya sendiri. Dan sesungguhnya Nabi Dawud makan dari hasil kerja tangannya sendiri." (HR. Bukhari no. 2072)',
        '"Sesungguhnya Allah telah mewajibkan ihsan (berbuat sebaik-baiknya) atas segala sesuatu." (HR. Muslim no. 1955)',
        '"Sebaik-baik manusia adalah yang paling bermanfaat bagi manusia lainnya." (HR. Ath-Thabrani, dihasankan Al-Albani)',
    ];

    /** Cadangan lokal Bahasa Indonesia bila API tidak bisa diakses. */
    public const CADANGAN = [
        '"Disiplin adalah jembatan antara tujuan dan pencapaian."',
        '"Sendiri kita bisa sedikit, bersama kita bisa jauh lebih banyak."',
        '"Kualitas berarti melakukannya dengan benar ketika tidak ada yang melihat."',
        '"Tim yang hebat adalah orang-orang biasa yang bekerja sama dengan hebat."',
        '"Profesionalisme adalah melakukan pekerjaan dengan baik, bahkan saat tidak ada yang mengawasi."',
        '"Konsistensi kecil setiap hari mengalahkan semangat besar yang sesekali."',
    ];

    /** Kutipan motivasi untuk tanggal tertentu (bawaan hari ini). */
    public static function kutipanHariIni($tanggal = null): string
    {
        $tgl = $tanggal ? Carbon::parse($tanggal) : Carbon::today();

        $dariDb = self::pilihDariDatabase($tgl);
        if ($dariDb !== null) {
            return $dariDb;
        }

        return self::kutipanCadangan($tgl);
    }

    /**
     * Pilih satu motivasi aktif dari database untuk tanggal itu.
     * Null bila tabel belum ada / tidak ada yang aktif.
     */
    protected static function pilihDariDatabase(Carbon $tgl): ?string
    {
        try {
            if (! Schema::hasTable('motivasi')) {
                return null;
            }

            $id = Cache::remember(
                'motivasi-db-' . $tgl->toDateString(),
                $tgl->copy()->endOfDay(),
                function () use ($tgl) {
                    // Paling lama belum tampil duluan; yang belum
                    // pernah tampil (null) paling depan.
                    $pilihan = Motivasi::aktif()
                        ->orderByRaw('terakhir_tampil IS NOT NULL')
                        ->orderBy('terakhir_tampil')
                        ->orderBy('id')
                        ->first();

                    if (! $pilihan) {
                        return null;
                    }

                    $pilihan->forceFill([
                        'terakhir_tampil' => $tgl->toDateString(),
                        'jumlah_tampil' => $pilihan->jumlah_tampil + 1,
                    ])->save();

                    return $pilihan->id;
                }
            );

            if (! $id) {
                return null;
            }

            $motivasi = Motivasi::aktif()->find($id);

            return $motivasi?->teksTampil();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Cara lama, hanya bila database kosong/belum termigrasi. */
    protected static function kutipanCadangan(Carbon $tgl): string
    {
        if ($tgl->dayOfYear % 2 === 1) {
            return self::HADIST[intdiv($tgl->dayOfYear, 2) % count(self::HADIST)];
        }

        return Cache::remember(
            'motivasi-api-' . $tgl->toDateString(),
            $tgl->copy()->endOfDay(),
            fn () => self::ambilDariApi() ?? self::cadangan($tgl)
        );
    }

    /**
     * Ambil beberapa kutipan dari API untuk pratinjau admin.
     * Dipakai hanya dari Pengaturan Admin, bukan saat pengingat jalan.
     * Mengembalikan daftar ['isi' => ..., 'penulis' => ...].
     */
    public static function ambilDaftarDariApi(int $maksimal = 10): array
    {
        $url = env('MOTIVASI_API_QUOTES_URL', 'https://zenquotes.io/api/quotes');
        $respons = Http::timeout(15)->get($url);

        if (! $respons->successful() || ! is_array($respons->json())) {
            // Cadangan: kutipan hari ini saja.
            $urlHariIni = env('MOTIVASI_API_URL', 'https://zenquotes.io/api/today');
            $respons = Http::timeout(15)->get($urlHariIni);
            if (! $respons->successful() || ! is_array($respons->json())) {
                return [];
            }
        }

        $daftar = [];
        foreach ($respons->json() as $item) {
            if (! is_array($item) || empty($item['q'])) {
                continue;
            }
            $daftar[] = [
                'isi' => trim((string) $item['q']),
                'penulis' => trim((string) ($item['a'] ?? '')) ?: null,
            ];
            if (count($daftar) >= $maksimal) {
                break;
            }
        }

        return $daftar;
    }

    /** Ambil kutipan hari ini dari ZenQuotes; null bila gagal. */
    protected static function ambilDariApi(): ?string
    {
        try {
            $url = env('MOTIVASI_API_URL', 'https://zenquotes.io/api/today');
            $respons = Http::timeout(5)->get($url);

            if (! $respons->successful()) {
                return null;
            }

            $data = $respons->json();
            $item = is_array($data) ? ($data[0] ?? null) : null;

            if (! is_array($item) || empty($item['q'])) {
                return null;
            }

            $penulis = trim((string) ($item['a'] ?? ''));
            $kutipan = '"' . trim((string) $item['q']) . '"';

            return $penulis !== '' ? $kutipan . ' - ' . $penulis : $kutipan;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected static function cadangan(Carbon $tgl): string
    {
        return self::CADANGAN[intdiv($tgl->dayOfYear, 2) % count(self::CADANGAN)];
    }
}
