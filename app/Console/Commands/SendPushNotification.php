<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LanggananPush;
use App\Services\MagmaService;

class SendPushNotification extends Command
{
    protected $signature = 'push:send {judul} {isi} {--kabupaten= : Kirim hanya ke kabupaten tertentu}';
    protected $description = 'Kirim Web Push Notification ke pelanggan';

    public function handle(MagmaService $magma): int
    {
        $judul = $this->argument('judul');
        $isi = $this->argument('isi');
        $kabupaten = $this->option('kabupaten');

        $query = LanggananPush::aktif();
        if ($kabupaten) {
            $query = $query->diWilayah($kabupaten);
        }

        $langganan = $query->get();

        if ($langganan->isEmpty()) {
            $this->warn('Tidak ada pelanggan push yang aktif.');
            return 0;
        }

        $this->info("Mengirim notifikasi ke {$langganan->count()} pelanggan...");

        $hasil = $magma->buatPayloadPush($judul, $isi, $langganan);

        $berhasil = 0;
        $gagal = 0;
        foreach ($hasil as $h) {
            if ($h['berhasil']) {
                $berhasil++;
                continue;
            }

            $gagal++;
            $this->warn('  gagal: ' . substr($h['endpoint'], 0, 60) . ' (' . ($h['alasan'] ?? '-') . ')');

            if (in_array($h['status_code'], [404, 410], true)) {
                LanggananPush::where('endpoint_push', $h['endpoint'])->update(['aktif' => false]);
            }
        }

        $this->info("Berhasil: {$berhasil}, Gagal: {$gagal}");
        return 0;
    }
}
