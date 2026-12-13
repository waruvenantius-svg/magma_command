# Dokumentasi MAGMA Command

Dokumen ini disusun mengikuti ketentuan **Bagian 6 Peraturan dan Ketentuan MAGMA API Hackathon 2026**
(kode sumber, aplikasi yang dapat dijalankan, dokumentasi singkat, video demonstrasi, dan daftar komponen).

- **Nama aplikasi:** MAGMA Command
- **Jenis:** Aplikasi Web + Progressive Web App (PWA)
- **Repositori:** https://github.com/waruvenantius-svg/magma_command
- **Lisensi karya:** hak ekonomi dialihkan kepada PVMBG sesuai Bagian 9 Peraturan (surat pernyataan dilampirkan terpisah)

---

## 1. Deskripsi Singkat

MAGMA Command membantu masyarakat di wilayah berisiko bencana geologi memahami informasi teknis MAGMA Indonesia
tanpa harus menafsirkan sendiri istilah vulkanologi. Aplikasi menerjemahkan status gunung api ke bahasa sehari-hari,
menyajikan langkah keselamatan yang bisa langsung dilakukan keluarga, menghitung jarak posisi pengguna ke gunung api,
serta menunjukkan titik kumpul terdekat. Aplikasi berjalan di peramban (tanpa APK), tanpa akun, tanpa login warga,
dan tanpa SMS.

## 2. Permasalahan yang Diselesaikan

1. **Kesenjangan bahasa.** Informasi resmi gunung api memakai istilah teknis (level, radius rekomendasi, laporan
   kegempaan) yang sulit dipahami warga awam, terutama saat panik.
2. **Informasi tidak kontekstual.** Warga tidak tahu seberapa jauh posisi mereka dari gunung api atau ke titik kumpul
   terdekat, padahal itu menentukan keputusan evakuasi.
3. **Keterbatasan jaringan.** Di lereng dan wilayah blank spot, situs web biasa gagal dimuat saat paling dibutuhkan.
4. **Warga yang sedang merantau.** Warga Ngada yang berada di Jawa tetap perlu tahu kondisi gunung di lokasi barunya
   sekaligus kondisi gunung di kampung halaman keluarganya.

## 3. Fitur Utama dan Cara Kerja

- **Status & rekomendasi apa adanya.** Level aktivitas, laporan ringkas, dan rekomendasi resmi ditampilkan tanpa
  diubah, disertai waktu data sumber dan waktu sinkronisasi terakhir.
- **Penanda mode cache/demo.** Ketika API tidak dapat dihubungi, aplikasi menampilkan badge `MODE DEMO / CACHE` dan
  menyebut sumbernya "Cache Terakhir" agar data lama tidak disangka data terkini.
- **Dual-context wilayah.** Pengguna menyimpan `kabupaten_saat_ini` (lokasi sekarang) dan `kabupaten_rumah`
  (wilayah asal keluarga); keduanya dikirim bersama langganan push agar notifikasi relevan di dua konteks.
- **Deteksi lokasi & jarak Haversine.** Posisi GPS dihitung jaraknya ke setiap gunung api dan titik kumpul; daftar
  titik kumpul otomatis diurutkan dari yang terdekat, lengkap dengan peta Leaflet/OpenStreetMap.
- **Panduan bahasa awam & checklist keluarga.** Setiap level aktivitas memiliki penjelasan sederhana, potensi bahaya,
  dan checklist kesiapsiagaan yang bisa dicentang (tersimpan di perangkat).
- **Kamus istilah kebencanaan.** Istilah teknis dijelaskan dalam bahasa sehari-hari, dipisahkan per kategori
  (gunung api, gempa & tsunami, gerakan tanah).
- **Notifikasi Web Push + notifikasi uji.** Pengguna dapat mengaktifkan notifikasi dan mengirim satu notifikasi uji ke
  perangkatnya sendiri untuk memastikan jalur push bekerja.
- **Offline-first.** Service Worker memakai strategi *network-first* untuk halaman, *stale-while-revalidate* untuk aset,
  dan fallback data terakhir; ada indikator online/offline serta tombol "Muat Ulang Data".

## 4. Pemanfaatan API MAGMA

| Aspek | Implementasi |
|---|---|
| Autentikasi | `POST {MAGMA_API_BASE_URL}/login/stakeholder?app_id=...&secret_key=...` dari sisi server, lalu `Authorization: Bearer <token>` pada setiap permintaan |
| Penyimpanan token | Token dan `expired_at` disimpan pada cache server; login hanya dilakukan sekali dan diulang hanya bila token ditolak (401) |
| Pencegahan login ganda | `Cache::lock()` dengan masa tunggu 5 detik, sesuai batas 1 permintaan autentikasi per jam |
| Pengambilan data | Endpoint aktivitas gunung api v2 dengan beberapa pola path; respons dinormalisasi ke struktur internal (`level_aktivitas`, `rekomendasi_resmi`, `waktu_data_magma`, dan seterusnya) |
| Cache & polling | Cache data 30 menit, jeda polling minimal 60 detik (jauh di atas batas minimum 3 detik) |
| Pencatatan | Setiap pengambilan dicatat pada tabel `log_api_magma` (endpoint, respons JSON, sumber data, waktu) |
| Fallback | Bila API gagal/timeout/ditolak, aplikasi memakai snapshot basis data dengan penanda `mode_demo` |
| Rahasia | `MAGMA_APP_ID` dan `MAGMA_SECRET_KEY` hanya ada di `.env` server; peramban tidak pernah menerima kredensial maupun token |

**Catatan jujur mengenai pengujian:** selama masa pengembangan, permintaan otomatis dari jaringan pengembang ditolak
oleh mekanisme keamanan di sisi server penyedia (respons 403). Aplikasi tetap dapat didemonstrasikan penuh memakai
mode demo/cache, dan akan menampilkan data real-time otomatis ketika dijalankan pada jaringan yang diizinkan penyedia.
Tidak ada upaya menembus mekanisme pembatasan tersebut.

## 5. Teknologi yang Digunakan

- **Backend:** PHP 8.3, Laravel 13 (routing, Eloquent, cache, validasi, rate limiting, console command & scheduler)
- **Basis data:** MySQL/MariaDB (6 tabel berbahasa Indonesia)
- **Frontend:** Blade, Tailwind CSS, Alpine.js, JavaScript vanilla
- **Peta:** Leaflet.js + OpenStreetMap
- **PWA:** Web App Manifest, Service Worker (`public/sw.js`), Cache API
- **Web Push:** minishlink/web-push (VAPID)
- **Perkakas:** Composer, Git, PHPUnit

## 6. Struktur Data

`gunung_api` · `log_api_magma` · `panduan_bahasa_awam` · `istilah_kebencanaan` · `titik_kumpul` · `langganan_push`

## 7. Petunjuk Instalasi dan Penggunaan

### 7.1 Menjalankan secara lokal

```bash
git clone https://github.com/waruvenantius-svg/magma_command.git
cd magma_command
composer install
cp .env.example .env
php artisan key:generate

# Isi kredensial MAGMA dan kunci VAPID pada .env
php artisan web-push:vapid-keys     # bila belum punya kunci VAPID

php artisan migrate --seed
php artisan optimize:clear
php artisan serve
```

Buka `http://localhost:8000`.

Catatan: `CACHE_STORE=file` wajib dipertahankan karena `Cache::lock()` dan rate limiter memerlukannya.

### 7.2 Sinkronisasi data

```bash
php artisan magma:sync --all        # sinkron semua gunung api
php artisan magma:sync --kode=INERIE001
php artisan schedule:work           # menjalankan penjadwalan (sinkron tiap 15 menit)
```

### 7.3 Mengirim notifikasi

```bash
php artisan push:send "Pembaruan status" "Level Gunung Inerie berubah menjadi SIAGA." --kabupaten=Ngada
```

Tombol **Kirim Notifikasi Uji** pada halaman beranda hanya mengirim ke perangkat yang sedang dipakai.

### 7.4 Menjalankan di hosting (wajib HTTPS untuk Web Push)

1. Arahkan domain ke document root pada folder `public/`.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`.
3. Jalankan `php artisan migrate --force`, `php artisan optimize`, dan aktifkan cron
   `* * * * * php /path/artisan schedule:run`.
4. Pastikan HTTPS aktif sebelum menguji notifikasi (Service Worker dan Push API mensyaratkannya).

### 7.5 Cara pakai untuk masyarakat

1. Buka halaman, pilih **kabupaten saat ini** dan (opsional) **kabupaten rumah**, lalu **Simpan Wilayah**.
2. Tekan **Deteksi Lokasi Saya** untuk melihat jarak ke gunung api dan urutan titik kumpul terdekat.
3. Tekan **Aktifkan Notifikasi**, lalu **Kirim Notifikasi Uji** untuk memastikan notifikasi masuk.
4. Baca panduan bahasa awam dan centang checklist kesiapsiagaan keluarga.

## 8. Komponen dan Dependensi

| Komponen | Versi | Sumber | Lisensi |
|---|---|---|---|
| PHP | 8.3+ | php.net | PHP License 3.01 |
| Laravel Framework | ^13.17 | github.com/laravel/framework | MIT |
| minishlink/web-push | ^11.0 | github.com/web-push-libs/web-push-php | MIT |
| Guzzle HTTP Client | ^7 | github.com/guzzle/guzzle | MIT |
| Tailwind CSS | 3 (CDN) | tailwindcss.com | MIT |
| Alpine.js | 3 (CDN) | alpinejs.dev | MIT |
| Leaflet.js | 1.9.4 | leafletjs.com | BSD-2-Clause |
| OpenStreetMap (tile & data) | — | openstreetmap.org | ODbL 1.0 |
| MySQL / MariaDB | 8 / 10.x | mysql.com · mariadb.org | GPLv2 |
| PHPUnit | ^12.5 | phpunit.de | BSD-3-Clause |
| Laravel Pint (dev) | ^1.27 | github.com/laravel/pint | MIT |

Daftar versi lengkap dan terkunci tersedia pada `composer.lock` di repositori.

## 9. Hasil Pemindaian Kerentanan Dependensi

Perintah yang dijalankan sebelum pengumpulan:

```bash
composer audit
npm audit            # bila menggunakan aset npm
```

Ringkasan hasil terakhir: **isi setelah menjalankan perintah di atas** (lampirkan tangkapan layar atau keluaran
terminal pada paket pengumpulan). Tidak ada kredensial yang tersimpan di repositori; `.env` diabaikan oleh
`.gitignore` dan hanya `.env.example` berisi nilai contoh.

## 10. Catatan Penggunaan Asisten AI

- Asisten AI digunakan untuk membantu penulisan kode, penelusuran kesalahan, perbaikan tata bahasa Indonesia, dan
  penyusunan dokumentasi.
- Seluruh kode ditinjau dan diuji oleh anggota tim; tim bertanggung jawab penuh atas kebenaran, keamanan, dan
  kepatuhan lisensi setiap bagian kode.
- Asisten yang digunakan: **DeepSeek Harness Agent** (penulisan kode, penelusuran kesalahan, dan dokumentasi) serta
  **asisten AI pada IDE** untuk saran teknis. Lengkapi daftar ini bila tim memakai asisten lain.
- Penggunaan AI tidak menggantikan pemahaman tim: seluruh alur aplikasi dapat dijelaskan pada saat presentasi.

## 11. Batasan yang Diakui

- Notifikasi bergantung pada koneksi internet dan layanan push peramban/sistem operasi; dapat tertunda di area tanpa sinyal.
- GPS hanya terbaca saat halaman aktif; tidak ada pelacakan latar belakang.
- Jarak dihitung garis lurus (Haversine), bukan jarak tempuh jalan.
- Dukungan Web Push pada sebagian peramban (mis. Safari iOS versi lama) terbatas; aplikasi mendeteksi dan tetap berfungsi tanpa notifikasi.
- Aplikasi bukan kanal peringatan resmi PVMBG dan tidak menggantikan sirene maupun arahan BPBD.

## 12. Keberlanjutan dan Pengembangan Lanjutan

- Arsitektur modular siap diperluas ke gempa bumi & tsunami serta gerakan tanah (tabel `istilah_kebencanaan` sudah
  memiliki kategori untuk keduanya).
- Penjadwalan sinkronisasi dan antrean notifikasi memakai komponen standar Laravel sehingga mudah dipindahkan ke
  server produksi PVMBG.
- Seluruh komponen berlisensi open source sehingga dapat dipelihara dan dikembangkan lebih lanjut oleh PVMBG.
