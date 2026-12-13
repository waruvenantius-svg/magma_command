<?php

namespace Database\Seeders;

use App\Models\GunungApi;
use Illuminate\Database\Seeder;

/**
 * Sebaran gunung api Indonesia (lokasi & wilayah administratif).
 *
 * CATATAN KEPATUHAN: seeder ini HANYA mengisi data lokasi geografis yang
 * bersifat umum (nama, provinsi, kabupaten, koordinat). Level aktivitas,
 * status, dan rekomendasi resmi sengaja dikosongkan karena wajib berasal dari
 * MAGMA Indonesia/PVMBG melalui sinkronisasi API. Selama API belum tersambung,
 * baris-baris ini tampil sebagai "belum ada data", bukan status karangan.
 *
 * Koordinat bersifat perkiraan puncak dan dipakai untuk perhitungan jarak;
 * nilai final akan ditimpa oleh hasil normalisasi API.
 */
class GunungApiNasionalSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            // Sumatera
            ['SINABUNG001', 'Gunung Sinabung', 'Sumatera Utara', 'Karo', 3.170, 98.392],
            ['SIBAYAK001', 'Gunung Sibayak', 'Sumatera Utara', 'Karo', 3.230, 98.520],
            ['MARAPI001', 'Gunung Marapi', 'Sumatera Barat', 'Agam', -0.381, 100.473],
            ['TALANG001', 'Gunung Talang', 'Sumatera Barat', 'Solok', -0.978, 100.680],
            ['KERINCI001', 'Gunung Kerinci', 'Jambi', 'Kerinci', -1.697, 101.264],
            ['KABA001', 'Gunung Kaba', 'Bengkulu', 'Rejang Lebong', -3.520, 102.620],
            ['DEMPO001', 'Gunung Dempo', 'Sumatera Selatan', 'Pagar Alam', -4.030, 103.130],
            ['KRAKATAU001', 'Anak Krakatau', 'Lampung', 'Lampung Selatan', -6.102, 105.423],

            // Jawa
            ['SALAK001', 'Gunung Salak', 'Jawa Barat', 'Bogor', -6.720, 106.730],
            ['GEDE001', 'Gunung Gede', 'Jawa Barat', 'Cianjur', -6.785, 106.982],
            ['TANGKUBAN001', 'Gunung Tangkuban Parahu', 'Jawa Barat', 'Bandung Barat', -6.770, 107.600],
            ['PAPANDAYAN001', 'Gunung Papandayan', 'Jawa Barat', 'Garut', -7.320, 107.730],
            ['GUNTUR001', 'Gunung Guntur', 'Jawa Barat', 'Garut', -7.143, 107.840],
            ['GALUNGGUNG001', 'Gunung Galunggung', 'Jawa Barat', 'Tasikmalaya', -7.250, 108.058],
            ['CIREMAI001', 'Gunung Ciremai', 'Jawa Barat', 'Kuningan', -6.892, 108.403],
            ['DIENG001', 'Dataran Tinggi Dieng', 'Jawa Tengah', 'Banjarnegara', -7.200, 109.920],
            ['SUMBING001', 'Gunung Sumbing', 'Jawa Tengah', 'Temanggung', -7.384, 110.070],
            ['SINDORO001', 'Gunung Sindoro', 'Jawa Tengah', 'Temanggung', -7.300, 109.990],
            ['SLAMET001', 'Gunung Slamet', 'Jawa Tengah', 'Pemalang', -7.242, 109.208],
            ['MERBABU001', 'Gunung Merbabu', 'Jawa Tengah', 'Magelang', -7.450, 110.430],
            ['MERAPI001', 'Gunung Merapi', 'DI Yogyakarta', 'Sleman', -7.540, 110.446],
            ['KELUD001', 'Gunung Kelud', 'Jawa Timur', 'Kediri', -7.930, 112.310],
            ['BROMO001', 'Gunung Bromo', 'Jawa Timur', 'Probolinggo', -7.942, 112.953],
            ['SEMERU001', 'Gunung Semeru', 'Jawa Timur', 'Lumajang', -8.108, 112.920],
            ['RAUNG001', 'Gunung Raung', 'Jawa Timur', 'Bondowoso', -8.125, 114.042],
            ['IJEN001', 'Gunung Ijen', 'Jawa Timur', 'Banyuwangi', -8.058, 114.242],

            // Bali & Nusa Tenggara
            ['BATUR001', 'Gunung Batur', 'Bali', 'Bangli', -8.242, 115.375],
            ['AGUNG001', 'Gunung Agung', 'Bali', 'Karangasem', -8.343, 115.508],
            ['RINJANI001', 'Gunung Rinjani', 'Nusa Tenggara Barat', 'Lombok Timur', -8.420, 116.460],
            ['TAMBORA001', 'Gunung Tambora', 'Nusa Tenggara Barat', 'Bima', -8.250, 118.000],
            ['SANGEANGAPI001', 'Gunung Sangeangapi', 'Nusa Tenggara Barat', 'Bima', -8.200, 119.070],
            ['KELIMUTU001', 'Gunung Kelimutu', 'Nusa Tenggara Timur', 'Ende', -8.770, 121.820],
            ['EGON001', 'Gunung Egon', 'Nusa Tenggara Timur', 'Sikka', -8.670, 122.450],
            ['ROKATENDA001', 'Gunung Rokatenda', 'Nusa Tenggara Timur', 'Sikka', -8.320, 121.710],
            ['LEWOTOBI001', 'Gunung Lewotobi', 'Nusa Tenggara Timur', 'Flores Timur', -8.530, 123.500],
            ['ILEWOTOLOK001', 'Gunung Ili Lewotolok', 'Nusa Tenggara Timur', 'Lembata', -8.270, 123.510],

            // Sulawesi, Maluku & Papua
            ['LOKON001', 'Gunung Lokon', 'Sulawesi Utara', 'Tomohon', 1.358, 124.792],
            ['SOPUTAN001', 'Gunung Soputan', 'Sulawesi Utara', 'Minahasa Tenggara', 1.112, 124.737],
            ['KARANGETANG001', 'Gunung Karangetang', 'Sulawesi Utara', 'Kepulauan Sitaro', 2.780, 125.410],
            ['GAMALAMA001', 'Gunung Gamalama', 'Maluku Utara', 'Ternate', 0.810, 127.330],
            ['DUKONO001', 'Gunung Dukono', 'Maluku Utara', 'Halmahera Utara', 1.680, 127.880],
            ['IBU001', 'Gunung Ibu', 'Maluku Utara', 'Halmahera Barat', 1.488, 127.630],
            ['BANDAAPI001', 'Gunung Banda Api', 'Maluku', 'Maluku Tengah', -4.525, 129.871],
        ];

        foreach ($daftar as [$kode, $nama, $provinsi, $kabupaten, $lat, $lng]) {
            GunungApi::updateOrCreate(
                ['kode_gunung' => $kode],
                [
                    'nama_gunung' => $nama,
                    'provinsi' => $provinsi,
                    'kabupaten' => $kabupaten,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    // Status resmi menunggu sinkronisasi API MAGMA.
                    'level_aktivitas' => null,
                    'status_teks' => 'Menunggu sinkronisasi data resmi MAGMA Indonesia, PVMBG.',
                    'laporan_ringkas_asli' => null,
                    'rekomendasi_resmi' => null,
                    'radius_rekomendasi_km' => null,
                    'waktu_data_magma' => null,
                    'waktu_ambil_terakhir' => now(),
                    'status_cache' => 'belum_ada_data',
                ]
            );
        }

        $this->command?->info('Sebaran nasional: ' . count($daftar) . ' gunung api ditambahkan/diperbarui.');
    }
}
