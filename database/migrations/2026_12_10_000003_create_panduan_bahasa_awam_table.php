<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panduan_bahasa_awam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gunung_api_id')->constrained('gunung_api')->cascadeOnDelete();
            $table->string('level_aktivitas');
            $table->string('judul_awam');
            $table->text('penjelasan_sederhana');
            $table->text('potensi_bahaya_awam');
            $table->longText('checklist_kesiapsiagaan_json'); // JSON array
            $table->timestamps();
            $table->index('gunung_api_id');
            $table->index('level_aktivitas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panduan_bahasa_awam');
    }
};
