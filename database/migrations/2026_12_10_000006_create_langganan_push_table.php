<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('langganan_push', function (Blueprint $table) {
            $table->id();
            $table->string('endpoint_push')->unique();
            $table->string('kunci_p256dh');
            $table->string('kunci_auth');
            $table->string('kabupaten_saat_ini')->nullable();
            $table->string('kabupaten_rumah')->nullable();
            $table->decimal('latitude_terakhir', 10, 7)->nullable();
            $table->decimal('longitude_terakhir', 10, 7)->nullable();
            $table->timestamp('waktu_lokasi_terakhir')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index('aktif');
            $table->index('kabupaten_saat_ini');
            $table->index('kabupaten_rumah');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langganan_push');
    }
};
