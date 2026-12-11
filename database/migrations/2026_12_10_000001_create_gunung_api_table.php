<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gunung_api', function (Blueprint $table) {
            $table->id();
            $table->string('kode_gunung')->unique();
            $table->string('nama_gunung');
            $table->string('provinsi');
            $table->string('kabupaten');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('level_aktivitas'); // waspada, siaga, awas
            $table->text('status_teks')->nullable();
            $table->text('laporan_ringkas_asli')->nullable();
            $table->text('rekomendasi_resmi')->nullable();
            $table->decimal('radius_rekomendasi_km', 8, 2)->nullable();
            $table->timestamp('waktu_data_magma')->nullable();
            $table->timestamp('waktu_ambil_terakhir')->nullable();
            $table->string('status_cache', 20)->default('segarkan'); // segarkan, kadaluarsa, demo
            $table->timestamps();
            $table->index('kabupaten');
            $table->index('level_aktivitas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gunung_api');
    }
};
