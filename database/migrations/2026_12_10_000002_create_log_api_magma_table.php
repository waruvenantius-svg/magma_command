<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_api_magma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gunung_api_id')->constrained('gunung_api')->cascadeOnDelete();
            $table->string('endpoint');
            $table->longText('respons_json')->nullable();
            $table->string('sumber_data')->default('api_magma'); // api_magma, mode_demo
            $table->timestamp('waktu_data_magma')->nullable();
            $table->timestamp('waktu_ambil');
            $table->timestamps();
            $table->index('gunung_api_id');
            $table->index('sumber_data');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_api_magma');
    }
};
