<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GunungApi;
use App\Services\MagmaService;
use Illuminate\Support\Log;

class SyncMagmaData extends Command
{
    protected $signature = 'magma:sync {--all : Sinkronkan semua gunung api} {--kode= : Sinkronkan satu gunung berdasarkan kode}';
    protected $description = 'Sinkronkan data MAGMA ke database lokal (cache/demo)';

    public function handle(MagmaService $magma): int
    {
        $kode = $this->option('kode');
        $semua = $this->option('all');

        if ($semua) {
            $this->info('Memulai sinkronisasi semua gunung api...');
            $hasil = $magma->sinkronSemuaGunung();
            $this->info('Sinkronisasi selesai.');
            foreach ($hasil as $kodeGunung => $data) {
                $status = isset($data['mode_demo']) && $data['mode_demo'] ? 'DEMO' : 'OK';
                $this->line("  {$kodeGunung}: [{$status}] " . ($data['level_aktivitas'] ?? '-'));
            }
            return 0;
        }

        if ($kode) {
            $this->info("Sinkronisasi data untuk {$kode}...");
            $data = $magma->ambilDataGunung($kode);
            $this->info('Selesai.');
            $this->line("  Level: " . ($data['level_aktivitas'] ?? '-'));
            $this->line("  Status cache: " . ($data['status_cache'] ?? '-'));
            return 0;
        }

        $gunung = GunungApi::first();
        if (!$gunung) {
            $this->error('Tidak ada gunung api terdaftar. Jalankan seeder terlebih dahulu.');
            return 1;
        }

        $this->info("Sinkronisasi data untuk {$gunung->kode_gunung}...");
        $data = $magma->ambilDataGunung($gunung->kode_gunung);
        $this->info('Selesai.');
        return 0;
    }
}
