<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GunungApi;
use App\Models\PanduanBahasaAwam;
use App\Models\IstilahKebencanaan;
use App\Models\TitikKumpul;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $gunung = GunungApi::create([
            'kode_gunung' => 'INERIE001',
            'nama_gunung' => 'Gunung Inerie',
            'provinsi' => 'Nusa Tenggara Timur',
            'kabupaten' => 'Ngada',
            'latitude' => -8.7100000,
            'longitude' => 120.9800000,
            'level_aktivitas' => 'waspada',
            'status_teks' => 'Gunung Api Inerie berada pada level waspada.',
            'laporan_ringkas_asli' => 'Pantauan visual dan seismik gunung api Inerie menunjukkan aktivitas yang masih dalam batas normal. Tidak ada indikasi erupsi mendesak.',
            'rekomendasi_resmi' => 'Masyarakat di sekitar gunung api disarankan untuk tetap waspada, tidak melakukan kegiatan dalam radius 2 km dari puncak, dan selalu memperhatikan informasi terbaru dari PVMBG.',
            'radius_rekomendasi_km' => 2.00,
            'waktu_data_magma' => now()->subHours(2),
            'waktu_ambil_terakhir' => now(),
            'status_cache' => 'segarkan',
        ]);

        PanduanBahasaAwam::create([
            'gunung_api_id' => $gunung->id,
            'level_aktivitas' => 'waspada',
            'judul_awam' => 'Gunung Inerie masih aman, tetapi jaga waspada',
            'penjelasan_sederhana' => 'Gunung Inerie saat ini masih dalam kondisi normal. Tidak ada tanda-tanda bahwa gunung ini akan meletus segera. Tetapi, karena merupakan gunung api, kita perlu tetap waspada dan siap evakuasi jika ada tanda bahaya.',
            'potensi_bahaya_awam' => 'Jika ada erupsi, bahaya utama bisa berupa abu vulkanik, gas vulkanik, dan material panas yang bisa menyebar ke sekitar gunung.',
            'checklist_kesiapsiagaan_json' => json_encode([
                'Siapkan tas siaga darurat dengan pakaian, obat, makanan ringan, dan air minum untuk 3 hari.',
                'Buat rute evakuasi terdekat dari rumah Anda ke titik kumpul aman.',
                'Simpan kontak darurat (BPBD, PMI, petugas setempat) di telepon Anda.',
                'Pastikan seluruh anggota keluarga tahu apa yang harus dilakukan jika ada peringatan.',
                'Jaga agar dokumen penting (KTP, KK, akta) ada di tempat yang mudah diambil.',
            ]),
        ]);

        PanduanBahasaAwam::create([
            'gunung_api_id' => $gunung->id,
            'level_aktivitas' => 'siaga',
            'judul_awam' => 'Siap evakuasi kapan saja',
            'penjelasan_sederhana' => 'Gunung Inerie menunjukkan tanda-tanda aktivitas yang meningkat. Warga di sekitar gunung perlu siap evakuasi kapan saja jika diberi instruksi oleh otoritas.',
            'potensi_bahaya_awam' => 'Abu vulkanik, panas panas, dan material meletus bisa menyebar. Hindari area dekat puncak gunung.',
            'checklist_kesiapsiagaan_json' => json_encode([
                'Siapkan tas siaga darurat lengkap.',
                'Siapkan rencana tempat sementara untuk tinggal.',
                'Hindari aktivitas di radius bahaya yang ditetapkan.',
                'Ikuti info resmi dari PVMBG dan BPBD.',
            ]),
        ]);

        PanduanBahasaAwam::create([
            'gunung_api_id' => $gunung->id,
            'level_aktivitas' => 'awas',
            'judul_awam' => 'Segera evakuasi ke tempat aman',
            'penjelasan_sederhana' => 'Gunung Inerie dalam status awas. Erupsi bisa terjadi kapan saja. Segera pindah ke titik kumpul atau tempat aman yang ditentukan otoritas.',
            'potensi_bahaya_awam' => 'Erupsi gunung api bisa mengeluarkan abu, gas panas, lava, dan material meletus yang sangat berbahaya.',
            'checklist_kesiapsiagaan_json' => json_encode([
                'Segera evakuasi ke titik kumpul terdekat.',
                'Bawa tas siaga darurat dan dokumen penting.',
                'Jauhi area dekat puncak gunung.',
                'Ikuti arahan petugas di lapangan.',
            ]),
        ]);

        TitikKumpul::create([
            'gunung_api_id' => $gunung->id,
            'nama_lokasi' => 'Gereja St. Yosef, Bajawa',
            'desa_kecamatan' => 'Bajawa Selatan',
            'kabupaten' => 'Ngada',
            'jenis_lokasi' => 'titik_kumpul',
            'kapasitas_estimasi' => 500,
            'latitude' => -8.7900000,
            'longitude' => 120.9400000,
            'keterangan_akses' => 'Jalan raya, mudah diakses kendaraan roda empat.',
        ]);

        TitikKumpul::create([
            'gunung_api_id' => $gunung->id,
            'nama_lokasi' => 'Lapangan Olahraga Bajawa',
            'desa_kecamatan' => 'Bajawa Utara',
            'kabupaten' => 'Ngada',
            'jenis_lokasi' => 'titik_kumpul',
            'kapasitas_estimasi' => 1000,
            'latitude' => -8.7700000,
            'longitude' => 120.9600000,
            'keterangan_akses' => 'Lapangan terbuka, luas, cocok untuk berkumpul besar-besaran.',
        ]);

        IstilahKebencanaan::create([
            'istilah' => 'Waspada',
            'kategori' => 'gunung_api',
            'arti_sederhana' => 'Status pertama yang berarti gunung api masih aman tetapi perlu dipantau lebih erat.',
            'contoh_tindakan' => 'Tetap pantau info resmi, siapkan tas siaga darurat, jangan panik.',
        ]);

        IstilahKebencanaan::create([
            'istilah' => 'Siaga',
            'kategori' => 'gunung_api',
            'arti_sederhana' => 'Status yang berarti aktivitas meningkat, warga perlu siap evakuasi kapan saja.',
            'contoh_tindakan' => 'Siapkan tas siaga darurat, identifikasi rute evakuasi, jaga kontak darurat.',
        ]);

        IstilahKebencanaan::create([
            'istilah' => 'Awas',
            'kategori' => 'gunung_api',
            'arti_sederhana' => 'Status tertinggi yang berarti erupsi bisa terjadi kapan saja, evakuasi segera.',
            'contoh_tindakan' => 'Segera pindah ke titik kumpul, ikuti arahan petugas, jangan kembali ke rumah.',
        ]);

        IstilahKebencanaan::create([
            'istilah' => 'Abu Vulkanik',
            'kategori' => 'gunung_api',
            'arti_sederhana' => 'Debu halus dari erupsi gunung api yang bisa menyebabkan sesak napas dan mengganggu mata.',
            'contoh_tindakan' => 'Pakai masker, tutup mata, jaga rumah agar debu tidak masuk.',
        ]);
    }
}
