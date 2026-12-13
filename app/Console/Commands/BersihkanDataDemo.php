<?php

namespace App\Console\Commands;

use App\Models\GunungApi;
use Illuminate\Console\Command;

/**
 * Menghapus data status hasil seeder demo (level, laporan, rekomendasi) agar
 * aplikasi tidak pernah menampilkan status yang tidak berasal dari MAGMA/PVMBG.
 *
 * Baris gunung tetap dipertahankan karena nama, provinsi, kabupaten, dan
 * koordinat adalah fakta geografis; begitu API tersambung, kolom status akan
 * terisi otomatis oleh magma:sync.
 */
class BersihkanDataDemo extends Command
{
    protected $signature = 'magma:bersihkan-demo
                            {--kode=INERIE001 : Kode gunung yang datanya dibersihkan}
                            {--semua : Bersihkan seluruh gunung yang berstatus demo}';

    protected $description = 'Hapus status/rekomendasi hasil seeder demo, sisakan data lokasi';

    public function handle(): int
    {
        $query = GunungApi::query();

        if (!$this->option('semua')) {
            $query->where('kode_gunung', $this->option('kode'));
        }

        $daftar = $query->get();

        if ($daftar->isEmpty()) {
            $this->warn('Tidak ada gunung yang cocok. Tidak ada yang diubah.');
            return self::SUCCESS;
        }

        foreach ($daftar as $gunung) {
            $gunung->update([
                'level_aktivitas' => null,
                'status_teks' => null,
                'laporan_ringkas_asli' => null,
                'rekomendasi_resmi' => null,
                'radius_rekomendasi_km' => null,
                'waktu_data_magma' => null,
                'waktu_ambil_terakhir' => null,
                'status_cache' => 'belum_ada_data',
            ]);

            $this->line("  {$gunung->kode_gunung}: status demo dibersihkan (lokasi & panduan dipertahankan).");
        }

        $this->info('Selesai. Kolom status akan terisi kembali setelah magma:sync berhasil.');

        return self::SUCCESS;
    }
}
