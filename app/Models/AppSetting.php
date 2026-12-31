<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan aplikasi sederhana (key-value), diatur admin (user id 1)
 * lewat menu Pengaturan Admin.
 */
class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = ['key', 'value'];

    /** Kunci pengaturan pembukaan pendaftaran tim kerja tahun berikutnya. */
    public const KEY_PENDAFTARAN_TAHUN_BERIKUTNYA = 'pendaftaran_tim_kerja_tahun_berikutnya';

    /** Pilihan yang sah: selalu dibuka, hanya Desember, ditutup. */
    public const MODE_SELALU = 'selalu';
    public const MODE_DESEMBER = 'desember';
    public const MODE_TUTUP = 'tutup';

    public static function getValue(string $key, $default = null)
    {
        // Sebelum migrasi jalan, perilaku lama tetap berlaku.
        if (! Schema::hasTable('app_settings')) {
            return $default;
        }

        $row = static::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Mode pembukaan pendaftaran tim kerja tahun berikutnya.
     * Bawaan "selalu" (perilaku sebelum pengaturan ini ada).
     */
    public static function modePendaftaranTahunBerikutnya(): string
    {
        $mode = static::getValue(self::KEY_PENDAFTARAN_TAHUN_BERIKUTNYA, self::MODE_SELALU);

        return in_array($mode, [self::MODE_SELALU, self::MODE_DESEMBER, self::MODE_TUTUP], true)
            ? $mode
            : self::MODE_SELALU;
    }

    /** Apakah pendaftaran tim kerja tahun berikutnya sedang terbuka sekarang. */
    public static function pendaftaranTahunBerikutnyaTerbuka(): bool
    {
        switch (static::modePendaftaranTahunBerikutnya()) {
            case self::MODE_TUTUP:
                return false;
            case self::MODE_DESEMBER:
                return (int) date('n') === 12;
            default:
                return true;
        }
    }
}
