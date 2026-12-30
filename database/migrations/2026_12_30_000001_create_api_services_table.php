<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token aplikasi/layanan: satu baris per aplikasi lain (mis. Sepakat).
 * Tokennya sendiri tetap di personal_access_tokens (Sanctum, ter-hash),
 * dengan tokenable menunjuk ke api_services, bukan ke users.
 */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('api_services')) {
            Schema::create('api_services', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('api_services');
    }
};
