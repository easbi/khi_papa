<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Aplikasi/layanan lain yang memakai API KHI (mis. Sepakat, PANDAWA).
 *
 * Token layanan terikat ke baris ini, BUKAN ke user pribadi, jadi
 * aplikasi lain tidak pernah bertindak atas nama pegawai tertentu.
 * Abilities-nya hanya verifikasi login pegawai dan membaca master
 * pegawai; tidak ada akses ke kegiatan pribadi siapa pun.
 */
class ApiService extends Authenticatable
{
    use HasApiTokens;

    public const ABILITIES = ['auth:verify', 'employees:read'];

    protected $fillable = ['name'];
}
