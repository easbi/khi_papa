<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wa_gate')) {
            Schema::create('wa_gate', function (Blueprint $table) {
                $table->id();
                // Slot kirim WA terakhir yang diklaim (bisa di masa
                // depan bila antrean sedang menumpuk).
                $table->dateTime('terakhir_kirim')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_gate');
    }
};
