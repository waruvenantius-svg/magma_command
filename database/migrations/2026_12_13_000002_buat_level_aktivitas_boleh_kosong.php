<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Level aktivitas wajib berasal dari MAGMA/PVMBG. Selama API belum tersambung,
 * gunung yang baru terdaftar belum punya level resmi, sehingga kolom ini harus
 * boleh kosong. Menampilkan "BELUM ADA DATA" lebih jujur daripada mengarang
 * status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gunung_api', function (Blueprint $table) {
            $table->string('level_aktivitas')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('gunung_api', function (Blueprint $table) {
            $table->string('level_aktivitas')->nullable(false)->change();
        });
    }
};
