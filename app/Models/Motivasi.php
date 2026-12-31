<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kata motivasi yang dikelola admin (Pengaturan Admin).
 *
 * Yang tampil di pengingat WA hanya baris aktif di tabel ini.
 * Kutipan dari API masuk sebagai tidak aktif (menunggu) sampai
 * admin menyetujuinya dengan mengaktifkan.
 */
class Motivasi extends Model
{
    protected $table = 'motivasi';

    protected $fillable = [
        'isi', 'penulis', 'jenis', 'tema', 'aktif', 'sumber',
        'terakhir_tampil', 'jumlah_tampil',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'terakhir_tampil' => 'date:Y-m-d',
        'jumlah_tampil' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Motivasi $motivasi) {
            $motivasi->isi_hash = self::hashIsi($motivasi->isi);
        });
    }

    /** Sidik jari isi untuk mencegah kutipan yang sama masuk dua kali. */
    public static function hashIsi(?string $isi): string
    {
        return hash('sha256', mb_strtolower(trim((string) $isi)));
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /** Teks siap tampil di pesan WA: "isi" - penulis. */
    public function teksTampil(): string
    {
        $isi = trim((string) $this->isi);
        if (! str_starts_with($isi, '"')) {
            $isi = '"' . $isi . '"';
        }

        return $this->penulis ? $isi . ' - ' . $this->penulis : $isi;
    }
}
