<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('istilah_kebencanaan', function (Blueprint $table) {
            $table->id();
            $table->string('istilah');
            $table->string('kategori'); // gunung_api / gempa_tsunami / gerakan_tanah
            $table->text('arti_sederhana');
            $table->text('contoh_tindakan');
            $table->timestamps();
            $table->index('kategori');
            $table->unique(['istilah', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('istilah_kebencanaan');
    }
};
