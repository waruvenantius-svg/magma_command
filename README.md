# MAGMA Command — Sistem Web & PWA Kesiapsiagaan Masyarakat

Aplikasi Web + Progressive Web App (PWA) untuk masyarakat di wilayah/kabupaten berisiko gunung api. Dikembangkan untuk **MAGMA API Hackathon 2026** (PVMBG - Badan Geologi - Kementerian ESDM).

## Tim & Waktu
- **Tanggal:** 11 Desember 2026 (malam WITA)
- **Code Freeze:** 13 Desember 2026 pukul 23.59
- **Pengumpulan:** Sebelum 14 Desember 2026

## Teknologi
- **Backend:** Laravel (PHP 8.2+)
- **Database:** MySQL/MariaDB
- **Frontend:** Tailwind CSS + Alpine.js
- **Peta:** Leaflet.js + OpenStreetMap
- **PWA:** Web App Manifest + Service Worker (offline cache)
- **Web Push:** minishlink/web-push (VAPID)

## Struktur Database (6 Entitas, Bahasa Indonesia)
1. `gunung_api` — data status gunung api
2. `log_api_magma` — riwayat pengambilan API
3. `panduan_bahasa_awam` — panduan keselamatan bahasa sehari-hari
4. `istilah_kebencanaan` — kamus istilah kebencanaan
5. `titik_kumpul` — daftar titik kumpul aman
6. `langganan_push` — subscription Web Push + lokasi pengguna

## Dokumentasi Pengumpulan
Lihat [DOKUMENTASI.md](DOKUMENTASI.md) untuk deskripsi aplikasi, pemanfaatan API MAGMA, petunjuk instalasi,
daftar komponen & lisensi, hasil audit dependensi, dan catatan penggunaan AI.

## Fitur Halaman Masyarakat (12 Desember 2026)
- **Status gunung api** apa adanya: level, laporan ringkas, rekomendasi resmi, waktu data sumber dan waktu sinkronisasi, plus badge **MODE DEMO / CACHE** ketika API tidak dapat dihubungi.
- **Dual-context wilayah**: pengguna memilih `kabupaten_saat_ini` (lokasi sekarang) dan `kabupaten_rumah` (wilayah asal keluarga); pilihan disimpan di perangkat dan dikirim bersama langganan push.
- **Deteksi lokasi & jarak Haversine**: menghitung jarak ke gunung api dan mengurutkan titik kumpul terdekat; mendukung posisi tersimpan (localStorage) dan tombol "Muat Ulang Data".
- **Gunung api terdekat**: daftar tiga gunung terdekat beserta level aktivitas dan tautan detail.
- **Titik kumpul + peta Leaflet/OpenStreetMap**: penanda pengguna, gunung api, dan titik kumpul; garis putus-putus ke titik kumpul terdekat.
- **Panduan bahasa awam + checklist keluarga**: checklist tersimpan di perangkat dengan indikator progres.
- **Kamus istilah** per kategori (gunung api, gempa & tsunami, gerakan tanah).
- **Halaman Tentang**: atribusi, alur data, batasan, privasi, dan daftar komponen open source (kesiapan dokumentasi pengumpulan).
- **PWA offline-first**: Service Worker `network-first` untuk halaman, `cache-first` untuk aset, fallback data terakhir; banner mode offline dan indikator koneksi.
- **Validasi & rate limit** endpoint publik (`/api/push/subscribe` 10/menit, `/api/push/update-lokasi` 30/menit per IP).

## Aturan Kepatuhan (Wajib Dipatuhi)
- [x] Atribusi "MAGMA Indonesia, PVMBG" di setiap layar
- [x] Disclaimer: bukan kanal peringatan resmi PVMBG
- [x] Stempel waktu data (waktu_data_magma vs waktu_ambil_terakhir)
- [x] Tidak ada logo PVMBG / Badan Geologi / Kementerian ESDM
- [x] Status dan rekomendasi apa adanya (tanpa prediksi)
- [x] Kredensial hanya di `.env` (masuk `.gitignore`)
- [x] Polling ≥ 60 detik, login max 1x per jam
- [x] `Cache::lock()` mencegah login ganda
- [x] Mode cache/demo saat API tidak aktif
- [x] 100% komponen open source

## Instalasi

```bash
# 1. Clone dan masuk folder
cd magma-project

# 2. Install dependency
composer install

# 3. Salin .env dan isi kredensial
cp .env.example .env
php artisan key:generate

# 4. Buat database dan jalankan migrasi
php artisan migrate
php artisan db:seed

# 5. Generate VAPID keys (untuk Web Push)
# php artisan web-push:vapid-keys (jika package tersedia)

# 6. Jalankan server
php artisan serve
```

## Git Commit Timeline (10–14 Des 2026)

Setiap hari wajib commit bertahap:

```
10 Des: git commit -m "chore: inisialisasi repo git env example lisensi dan readme"
10 Des: git commit -m "feat: buat 6 migrasi database bahasa indonesia"
10 Des: git commit -m "feat: tambah seeder data gunung api panduan awam dan titik kumpul"

11 Des: git commit -m "feat: tambah model eloquent dan MagmaService dengan cache"
11 Des: git commit -m "feat: tambah pencatatan log api dan mode fallback cache demo"

12 Des: git commit -m "feat: bangun halaman masyarakat dengan atribusi dan disclaimer"
12 Des: git commit -m "feat: tambah deteksi lokasi jarak wilayah pindah dan bahasa awam"
12 Des: git commit -m "feat: integrasi peta leaflet checklist dan titik kumpul terdekat"

13 Des: git commit -m "feat: tambah manifest pwa dan service worker offline cache"
13 Des: git commit -m "feat: tambah web push notification dan pembaruan lokasi wilayah"

14 Des: git commit -m "test: uji alur offline cache web push dan mode fallback"
14 Des: git commit -m "docs: lengkapi tabel lisensi hasil audit dan panduan demo"
```

## File Utama
- `app/Services/MagmaService.php` — inti integrasi API MAGMA (caching, polling, lock, demo)
- `app/Http/Controllers/MagmaController.php` — controller halaman & API push
- `routes/web.php` — rute web
- `resources/views/layouts/app.blade.php` — layout utama (dengan disclaimer wajib)
- `resources/views/magma/index.blade.php` — beranda
- `resources/views/magma/detail.blade.php` — detail gunung api
- `public/manifest.json` — PWA manifest
- `public/sw.js` — Service Worker (offline cache + push)
- `database/migrations/` — 6 migrasi tabel Bahasa Indonesia
- `database/seeders/DatabaseSeeder.php` — data sampel G. Inerie

## Lisensi
MIT License. Semua komponen open source. Lihat `composer.json` untuk daftar lengkap.

## Peringatan Keamanan
- Jangan commit `.env` ke repository.
- Kredensial API MAGMA hanya disimpan di server backend.
- Jangan simpan Secret Key atau token akses di kode sisi klien.