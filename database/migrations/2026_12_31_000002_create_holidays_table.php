<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar hari libur (tanggal merah + cuti bersama) yang dikelola admin
 * lewat menu Pengaturan Admin. Notifikasi WA terjadwal tidak dikirim
 * pada Sabtu-Minggu dan tanggal di tabel ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('holidays')) {
            Schema::create('holidays', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('nama');
                // manual = diisi admin, api = diambil dari API hari libur.
                $table->string('sumber', 20)->default('manual');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
