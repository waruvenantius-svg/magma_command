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

## Aturan Kepatuhan (Wajib Dipatuhi)
- [ ] Atribusi "MAGMA Indonesia, PVMBG" di setiap layar
- [ ] Disclaimer: bukan kanal peringatan resmi PVMBG
- [ ] Stempel waktu data (waktu_data_magma vs waktu_ambil_terakhir)
- [ ] Tidak ada logo PVMBG / Badan Geologi / Kementerian ESDM
- [ ] Status dan rekomendasi apa adanya (tanpa prediksi)
- [ ] Kredensial hanya di `.env` (masuk `.gitignore`)
- [ ] Polling ≥ 60 detik, login max 1x per jam
- [ ] `Cache::lock()` mencegah login ganda
- [ ] Mode cache/demo saat API tidak aktif
- [ ] 100% komponen open source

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