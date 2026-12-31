<?php

namespace App\Helpers;

/**
 * Status kehadiran yang berarti pegawai tidak bekerja hari itu.
 * Untuk status ini tim/project/kegiatan utama tidak wajib diisi
 * (diperlakukan seperti TAMBAHAN untuk validasi master), nama
 * kegiatan terisi otomatis dari statusnya bila kosong, dan
 * pengingat WA isi kegiatan tidak dikirim.
 */
class Kehadiran
{
    public const TIDAK_BEKERJA = ['Sakit', 'Cuti', 'Izin'];

    public static function apakahTidakBekerja($wfoWfh): bool
    {
        return in_array($wfoWfh, self::TIDAK_BEKERJA, true);
    }
}
