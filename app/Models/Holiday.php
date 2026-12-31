<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Hari libur yang dikelola admin (Pengaturan Admin).
 * Tabel lokal ini sumber kebenaran; API hanya alat bantu mengisi.
 */
class Holiday extends Model
{
    protected $table = 'holidays';

    protected $fillable = ['tanggal', 'nama', 'sumber'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
    ];
}
