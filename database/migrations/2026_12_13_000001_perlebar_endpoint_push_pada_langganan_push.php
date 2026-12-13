<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Endpoint Web Push dari Chrome dapat melebihi 255 karakter, sedangkan kolom
 * awal hanya VARCHAR(255). Kolom diperlebar menjadi TEXT dan keunikan
 * dipindahkan ke hash SHA-256 (kolom TEXT tidak dapat diindeks langsung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('langganan_push', function (Blueprint $table) {
            $table->dropUnique('langganan_push_endpoint_push_unique');
        });

        Schema::table('langganan_push', function (Blueprint $table) {
            $table->text('endpoint_push')->change();
            $table->string('endpoint_push_hash', 64)->nullable()->after('endpoint_push');
            $table->index('endpoint_push_hash', 'langganan_push_hash_index');
        });

        DB::table('langganan_push')
            ->select('id', 'endpoint_push')
            ->orderBy('id')
            ->get()
            ->each(function ($baris) {
                DB::table('langganan_push')
                    ->where('id', $baris->id)
                    ->update([
                        'endpoint_push_hash' => hash('sha256', (string) $baris->endpoint_push),
                    ]);
            });

        Schema::table('langganan_push', function (Blueprint $table) {
            $table->unique('endpoint_push_hash', 'langganan_push_hash_unique');
        });
    }

    public function down(): void
    {
        Schema::table('langganan_push', function (Blueprint $table) {
            $table->dropUnique('langganan_push_hash_unique');
        });

        Schema::table('langganan_push', function (Blueprint $table) {
            $table->dropIndex('langganan_push_hash_index');
            $table->dropColumn('endpoint_push_hash');
        });

        Schema::table('langganan_push', function (Blueprint $table) {
            $table->string('endpoint_push', 255)->change();
            $table->unique('endpoint_push');
        });
    }
};
