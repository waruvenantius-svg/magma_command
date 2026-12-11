<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('titik_kumpul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gunung_api_id')->constrained('gunung_api')->cascadeOnDelete();
            $table->string('nama_lokasi');
            $table->string('desa_kecamatan');
            $table->string('kabupaten');
            $table->string('jenis_lokasi'); // titik_kumpul, posko, faskes
            $table->integer('kapasitas_estimasi')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->text('keterangan_akses')->nullable();
            $table->timestamps();
            $table->index('gunung_api_id');
            $table->index('kabupaten');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('titik_kumpul');
    }
};
