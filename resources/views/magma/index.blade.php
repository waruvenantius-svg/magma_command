@extends('layouts.app')

@section('title', 'Beranda - MAGMA Command')

@push('styles')
<style>
    .kartu-level { border-left: 4px solid; }
    .kartu-waspada { border-left-color: #fbbf24; }
    .kartu-siaga { border-left-color: #f97316; }
    .kartu-awas { border-left-color: #dc2626; }
    .angka { font-variant-numeric: tabular-nums; }
    .leaflet-container { height: 340px; width: 100%; border-radius: 0.75rem; }
    #daftar-terdekat .terdekat-item { transition: background-color .15s ease; }
    #daftar-terdekat .terdekat-item:hover { background-color: #f9fafb; }
</style>
@endpush

@section('content')
@php
    $level = strtolower((string) ($dataMagma['level_aktivitas'] ?? ''));
    $kelasLevel = $level === 'awas' ? 'kartu-awas' : ($level === 'siaga' ? 'kartu-siaga' : 'kartu-waspada');
    $modeDemo = (bool) ($dataMagma['mode_demo'] ?? false);
    $sumber = ($dataMagma['status_cache'] ?? '') === 'demo' ? 'Cache Terakhir (Mode Demo)' : 'MAGMA Indonesia, PVMBG';
    $titikJson = $titikKumpul->map(fn ($t) => [
        'id' => $t->id,
        'nama' => $t->nama_lokasi,
        'desa' => $t->desa_kecamatan,
        'kabupaten' => $t->kabupaten,
        'jenis' => $t->jenis_lokasi,
        'kapasitas' => $t->kapasitas_estimasi,
        'lat' => (float) $t->latitude,
        'lng' => (float) $t->longitude,
        'akses' => $t->keterangan_akses,
    ])->values();

    // Format waktu yang ramah dibaca, dengan zona waktu yang dinyatakan terang-terangan.
    $formatWaktu = function ($nilai, string $zona = 'Asia/Jakarta') {
        if (empty($nilai)) {
            return 'tidak tersedia';
        }

        try {
            $waktu = \Illuminate\Support\Carbon::parse($nilai)->timezone($zona)->locale('id');
            return $waktu->translatedFormat('d F Y, H.i') . ' ' . ($zona === 'Asia/Jakarta' ? 'WIB' : 'WITA');
        } catch (\Throwable $e) {
            return (string) $nilai;
        }
    };
@endphp

<div class="space-y-6" id="beranda">

    <!-- Peringatan status koneksi -->
    <div id="peringatan-koneksi" class="hidden bg-gray-800 text-white px-4 py-3 rounded-xl text-sm flex items-center justify-between gap-4">
        <span><strong>Mode offline.</strong> Anda sedang melihat data terakhir yang tersimpan di perangkat. Data mungkin sudah tidak terbaru.</span>
        <button id="btnMuatUlangOffline" class="shrink-0 bg-white text-gray-900 px-3 py-1.5 rounded-lg text-xs font-semibold">Muat Ulang</button>
    </div>

    <!-- Status gunung api utama -->
    @if($gunung)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <h1 class="text-xl font-bold text-gray-800">Status {{ $gunung->nama_gunung }}</h1>
                <p class="text-gray-600 text-sm">{{ $gunung->kabupaten }}, {{ $gunung->provinsi }}</p>
            </div>
            <a href="{{ route('magma.detail', $gunung->kode_gunung) }}" class="text-sm text-red-600 hover:underline">Lihat detail &rarr;</a>
        </div>

        <label for="pilihGunungBeranda" class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Pilih gunung api lain</label>
        <select id="pilihGunungBeranda" class="w-full sm:max-w-md px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white mb-4">
            @foreach($petaGunung as $g)
            <option value="{{ $g['url'] }}" @selected($gunung && $g['kode'] === $gunung->kode_gunung)>{{ $g['nama'] }} — {{ $g['kabupaten'] }}</option>
            @endforeach
        </select>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="kartu-level {{ $kelasLevel }} bg-white p-4 rounded-lg border border-gray-200">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Level Aktivitas</h2>
                <p class="text-3xl font-bold uppercase text-gray-800 mt-1">{{ $level !== '' ? strtoupper($level) : 'BELUM ADA DATA' }}</p>
                @if($modeDemo)
                <span class="inline-block mt-2 px-2 py-1 bg-orange-100 text-orange-700 text-xs rounded font-bold">MODE DEMO / CACHE</span>
                @endif
            </div>

            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 md:col-span-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Waktu Data (WIB)</p>
                        <p class="text-gray-700">{{ $formatWaktu($dataMagma['waktu_data_magma'] ?? null, 'Asia/Jakarta') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Terakhir Disinkronkan (WITA)</p>
                        <p class="text-gray-700">{{ $formatWaktu($dataMagma['waktu_ambil_terakhir'] ?? null, 'Asia/Makassar') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Sumber</p>
                        <p class="text-gray-700">{{ $sumber }} — bukan kanal peringatan resmi PVMBG.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-5">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Rekomendasi Resmi</h2>
            <div class="bg-amber-50 border border-amber-100 rounded-lg p-4 mt-2 text-sm text-amber-900 leading-relaxed">
                {!! $dataMagma['rekomendasi_resmi'] ?? 'Tidak ada rekomendasi resmi yang tersedia.' !!}
            </div>
            <p class="text-xs text-gray-500 mt-2">Rekomendasi ditampilkan apa adanya dari sumber; aplikasi tidak mengubah dan tidak memprakirakan status.</p>
        </div>
    </div>
    @else
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6 text-sm text-gray-700">
        Belum ada data gunung api pada basis data. Jalankan <code class="bg-gray-100 px-1 rounded">php artisan db:seed</code> terlebih dahulu.
    </div>
    @endif

    <!-- Wilayah pantauan: kabupaten saat ini & kabupaten rumah -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-1">Wilayah yang Dipantau</h2>
        <p class="text-sm text-gray-600 mb-4">
            Pilih <strong>kabupaten saat ini</strong> (tempat Anda berada sekarang) dan <strong>kabupaten rumah</strong>
            (wilayah asal keluarga). Keduanya dipakai untuk menentukan notifikasi mana yang relevan bagi Anda.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="kabupatenSaatIni" class="block text-sm font-semibold text-gray-700 mb-1">Kabupaten Saat Ini</label>
                <select id="kabupatenSaatIni" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-red-500 focus:border-red-500">
                    <option value="">-- Pilih kabupaten --</option>
                    @foreach($daftarKabupaten as $kab)
                    <option value="{{ $kab }}">{{ $kab }}</option>
                    @endforeach
                    <option value="__lainnya">Lainnya (tulis manual)</option>
                </select>
                <input id="kabupatenSaatIniManual" type="text" maxlength="100" placeholder="Tulis nama kabupaten/kota"
                       class="hidden mt-2 w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
            </div>

            <div>
                <label for="kabupatenRumah" class="block text-sm font-semibold text-gray-700 mb-1">Kabupaten Rumah (opsional)</label>
                <select id="kabupatenRumah" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-red-500 focus:border-red-500">
                    <option value="">-- Pilih kabupaten rumah --</option>
                    @foreach($daftarKabupaten as $kab)
                    <option value="{{ $kab }}">{{ $kab }}</option>
                    @endforeach
                    <option value="__lainnya">Lainnya (tulis manual)</option>
                </select>
                <input id="kabupatenRumahManual" type="text" maxlength="100" placeholder="Tulis nama kabupaten/kota"
                       class="hidden mt-2 w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button id="btnSimpanWilayah" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                Simpan Wilayah
            </button>
            <span id="statusWilayah" class="text-sm text-gray-500" role="status" aria-live="polite"></span>
        </div>

        <div class="mt-4 p-3 bg-blue-50 rounded-lg border border-blue-200 text-sm text-blue-900 leading-relaxed">
            <strong>Kenapa lokasi dibedakan?</strong> Jika Anda warga Ngada yang sedang berada di Jawa, pembaruan gunung api
            di Jawa tetap relevan bagi keselamatan Anda, sementara gunung di kampung halaman tetap penting untuk keluarga.
            Karena itu aplikasi menyimpan dua konteks wilayah sekaligus.
        </div>
    </div>

    <!-- Notifikasi Web Push -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-1">Notifikasi Web Push</h2>
        <p class="text-sm text-gray-600 mb-4">
            Setelah menekan <strong>Aktifkan Notifikasi</strong> di bilah atas, perangkat ini akan menerima pemberitahuan
            ketika ada pembaruan pada gunung api di wilayah yang Anda pantau — termasuk saat tab ditutup.
        </p>

        <div class="flex flex-wrap items-center gap-3">
            <button id="btnUjiNotif" disabled
                    class="bg-gray-300 text-gray-600 px-4 py-2 rounded-lg text-sm font-medium transition cursor-not-allowed">
                Kirim Notifikasi Uji
            </button>
            <span id="statusLangganan" class="text-sm text-gray-500" role="status" aria-live="polite">Memeriksa status langganan…</span>
        </div>

        <p class="mt-3 text-xs text-gray-500 leading-relaxed">
            Notifikasi uji hanya dikirim ke perangkat ini (bukan disiarkan ke pengguna lain) dan dibatasi tiga kali per menit.
            Web Push memerlukan HTTPS atau <code class="bg-gray-100 px-1 rounded">localhost</code>, serta dukungan peramban.
        </p>
    </div>

    <!-- Deteksi lokasi -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-1">Deteksi Lokasi Anda</h2>
        <p class="text-sm text-gray-600 mb-4">
            Posisi Anda dipakai untuk menghitung jarak ke gunung api dan mengurutkan titik kumpul terdekat.
            Perhitungan dilakukan di perangkat Anda memakai rumus Haversine.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
            <button id="btnDeteksiGPS" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg text-sm font-medium transition shadow-sm flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Deteksi Lokasi Saya
            </button>
            <button id="btnMuatUlangData" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-3 rounded-lg text-sm font-medium transition">
                Muat Ulang Data
            </button>
        </div>

        <div id="hasil-lokasi" class="mt-4 p-3 bg-gray-50 rounded-lg border border-gray-200 text-sm text-gray-700 hidden">
            <p id="teks-lokasi"></p>
            <p id="teks-akurasi" class="text-xs text-gray-500 mt-1"></p>
        </div>

        <p class="mt-4 text-xs text-gray-500 leading-relaxed">
            <strong>Batasan yang perlu Anda tahu:</strong> browser hanya mengizinkan pembacaan GPS saat halaman ini terbuka
            atau saat Anda menekan tombol di atas. Lokasi tidak dilacak di latar belakang saat aplikasi ditutup penuh —
            ini demi privasi dan hemat baterai. Jika GPS gagal atau tidak akurat, pilih kabupaten secara manual pada
            bagian wilayah di atas.
        </p>
    </div>

    <!-- Gunung api terdekat (diisi JavaScript) -->
    <div id="kartu-terdekat" class="hidden bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-1">Gunung Api Terdekat dari Posisi Anda</h2>
        <p class="text-sm text-gray-600 mb-4">Diurutkan berdasarkan jarak garis lurus (Haversine) dari posisi Anda.</p>
        <ul id="daftar-terdekat" class="divide-y divide-gray-100"></ul>
    </div>

    <!-- Laporan ringkas asli -->
    @if(!empty($dataMagma['laporan_ringkas_asli']))
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Laporan Ringkas dari Sumber</h2>
        <div class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 p-4 rounded-lg border border-gray-100">{!! $dataMagma['laporan_ringkas_asli'] !!}</div>
    </div>
    @endif

    <!-- Panduan bahasa awam -->
    @if($panduan)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <div class="flex items-start justify-between gap-3 mb-3">
            <h2 class="text-lg font-bold text-gray-800">Panduan Keselamatan (Bahasa Awam)</h2>
            <span class="shrink-0 px-2 py-1 bg-emerald-50 text-emerald-700 text-xs rounded font-semibold border border-emerald-200">Penjelasan edukasi aplikasi</span>
        </div>

        @if($panduanUmum ?? false)
        <p class="text-xs text-orange-800 bg-orange-50 border border-orange-200 rounded-lg p-2.5 mb-3 leading-relaxed">
            Panduan umum kesiapsiagaan. Status resmi gunung ini belum tersedia dari MAGMA Indonesia, PVMBG —
            yang tampil di bawah bukan penyesuaian terhadap level aktivitas terkini.
        </p>
        @endif

        <h3 class="font-bold text-lg text-red-700 mb-2">{{ $panduan->judul_awam }}</h3>
        <p class="text-gray-700 mb-4 leading-relaxed">{{ $panduan->penjelasan_sederhana }}</p>

        <div class="bg-orange-50 border border-orange-100 rounded-lg p-4 mb-5">
            <h4 class="text-xs font-bold text-orange-800 uppercase tracking-wider mb-1">Potensi Bahaya</h4>
            <p class="text-sm text-orange-800 leading-relaxed">{{ $panduan->potensi_bahaya_awam }}</p>
        </div>

        <div class="border-t border-gray-200 pt-4">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-sm font-bold text-gray-700 uppercase tracking-wider">Checklist Kesiapsiagaan Keluarga</h4>
                <span id="progres-checklist" class="text-xs text-gray-500 angka">0 / 0 selesai</span>
            </div>
            <ul class="space-y-2" id="daftar-checklist">
                @foreach($panduan->getChecklistArray() as $i => $item)
                <li class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg border border-gray-100">
                    <input type="checkbox" id="checklist-{{ $i }}" data-indeks="{{ $i }}"
                           class="checklist-item mt-0.5 w-4 h-4 text-red-600 rounded focus:ring-red-500">
                    <label for="checklist-{{ $i }}" class="text-sm text-gray-700 leading-relaxed cursor-pointer">{{ $item }}</label>
                </li>
                @endforeach
            </ul>
            <p class="text-xs text-gray-500 mt-3">Centang tersimpan di perangkat Anda, tidak dikirim ke server.</p>
        </div>
    </div>
    @endif

    <!-- Titik kumpul + peta -->
    @if($titikKumpul->count() > 0)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-1">Titik Kumpul Terdekat</h2>
        <p class="text-sm text-gray-600 mb-3">
            Urutan otomatis menyesuaikan posisi Anda setelah lokasi terdeteksi. Jarak dihitung dengan rumus Haversine.
        </p>

        <p id="catatan-titik-kumpul" class="hidden text-xs bg-blue-50 border border-blue-200 text-blue-900 rounded-lg p-3 mb-3 leading-relaxed"></p>

        <div id="peta-titik-kumpul" class="leaflet-container mb-4"></div>

        <ul id="daftar-titik-kumpul" class="divide-y divide-gray-100"></ul>
    </div>
    @endif

    <div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-sm rounded-lg leading-relaxed">
        <strong>Penting:</strong> MAGMA Command bukan kanal peringatan resmi PVMBG. Data bersumber dari
        <strong>MAGMA Indonesia, PVMBG</strong>. Selalu ikuti arahan BPBD dan otoritas setempat.
        <a href="{{ route('magma.tentang') }}" class="underline font-semibold">Baca keterbatasan data &amp; sumber</a>.
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    var DATA_GUNUNG = @json($petaGunung);
    var TITIK_KUMPUL = @json($titikJson);
    var KUNCI_POSISI = 'magma:posisi';
    var KUNCI_KAB_SAAT_INI = 'magma:kabupaten_saat_ini';
    var KUNCI_KAB_RUMAH = 'magma:kabupaten_rumah';
    var KODE_GUNUNG = @json($gunung?->kode_gunung);
    var LEVEL_GUNUNG = @json($level);

    var posisi = null;
    var peta = null;
    var markerUser = null;
    var lapisanJarak = null;
    var markerTitik = {};

    function bacaPenyimpanan(kunci, bawaan) {
        try {
            var nilai = localStorage.getItem(kunci);
            return nilai === null ? bawaan : nilai;
        } catch (e) {
            return bawaan;
        }
    }

    function simpanPenyimpanan(kunci, nilai) {
        try {
            localStorage.setItem(kunci, nilai);
        } catch (e) {
            // penyimpanan penuh atau mode privat: abaikan dengan tenang
        }
    }

    function haversine(lat1, lng1, lat2, lng2) {
        var R = 6371;
        var dLat = (lat2 - lat1) * Math.PI / 180;
        var dLng = (lng2 - lng1) * Math.PI / 180;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function formatJarak(km) {
        if (km === null || isNaN(km)) return '-';
        if (km < 1) return Math.round(km * 1000) + ' m';
        if (km < 10) return km.toFixed(1) + ' km';
        return Math.round(km) + ' km';
    }

    function warnaLevel(level) {
        var l = (level || '').toLowerCase();
        if (l === 'awas') return 'bg-red-100 text-red-800 border-red-200';
        if (l === 'siaga') return 'bg-orange-100 text-orange-800 border-orange-200';
        if (l === 'waspada') return 'bg-amber-100 text-amber-800 border-amber-200';
        return 'bg-gray-100 text-gray-700 border-gray-200';
    }

    /* ---------- Peta ---------- */

    function inisialisasiPeta() {
        var elemen = document.getElementById('peta-titik-kumpul');
        if (!elemen || typeof L === 'undefined') return;

        var pusat = DATA_GUNUNG.length > 0 ? [DATA_GUNUNG[0].lat, DATA_GUNUNG[0].lng] : [-8.71, 120.98];
        peta = L.map('peta-titik-kumpul', { scrollWheelZoom: false }).setView(pusat, 10);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(peta);

        var batas = [];

        DATA_GUNUNG.forEach(function (g) {
            var m = L.circleMarker([g.lat, g.lng], {
                radius: 9, color: '#7f1d1d', weight: 2, fillColor: '#dc2626', fillOpacity: 0.85
            }).addTo(peta);
            m.bindPopup('<strong>' + g.nama + '</strong><br>' + g.kabupaten + '<br>Level: ' + (g.level || '-') +
                        '<br><a href="' + g.url + '">Lihat detail</a>');
            batas.push([g.lat, g.lng]);
        });

        TITIK_KUMPUL.forEach(function (t) {
            var m = L.marker([t.lat, t.lng]).addTo(peta);
            m.bindPopup('<strong>' + t.nama + '</strong><br>' + (t.desa || '') + '<br>' +
                        (t.kapasitas ? 'Kapasitas: ' + t.kapasitas + ' orang' : ''));
            markerTitik[t.id] = m;
            batas.push([t.lat, t.lng]);
        });

        if (batas.length > 1 && batas.length <= 12) {
            peta.fitBounds(batas, { padding: [30, 30], maxZoom: 11 });
        } else if (batas.length > 1) {
            // Cakupan nasional: jangan zoom ke seluruh Indonesia,
            // tampilkan konteks gunung fokus agar peta tetap terbaca.
            peta.setView(pusat, 8);
        }

        if (posisi) {
            gambarPosisiPengguna(posisi.lat, posisi.lng);
        }
    }

    function gambarPosisiPengguna(lat, lng) {
        if (!peta) return;

        if (markerUser) peta.removeLayer(markerUser);
        if (lapisanJarak) peta.removeLayer(lapisanJarak);

        markerUser = L.circleMarker([lat, lng], {
            radius: 8, color: '#1e3a8a', weight: 2, fillColor: '#2563eb', fillOpacity: 0.9
        }).addTo(peta);
        markerUser.bindPopup('<strong>Lokasi Anda</strong><br>' + lat.toFixed(5) + ', ' + lng.toFixed(5));

        var terdekat = cariTitikTerdekat(lat, lng);
        if (terdekat) {
            lapisanJarak = L.polyline([[lat, lng], [terdekat.lat, terdekat.lng]], {
                color: '#dc2626', weight: 2, opacity: 0.65, dashArray: '6 8'
            }).addTo(peta);
        }

        // Zoom ke tingkat wilayah, bukan ke titik tunggal, agar gunung api
        // di sekitar pengguna tetap terlihat dalam konteks.
        peta.setView([lat, lng], 7);
    }

    /**
     * Menjelaskan wilayah asal daftar titik kumpul. Data titik kumpul saat ini
     * terikat pada gunung fokus; bila pengguna jauh dari wilayah itu, aplikasi
     * mengatakannya terus terang alih-alih menyajikan angka tanpa konteks.
     */
    function perbaruiCatatanTitikKumpul() {
        var el = document.getElementById('catatan-titik-kumpul');
        var fokus = DATA_GUNUNG.length > 0 ? DATA_GUNUNG[0] : null;

        if (!el || !fokus) return;

        var teks = 'Titik kumpul yang terdata saat ini berada di wilayah ' + (fokus.kabupaten || '-') +
                   ' (Gunung ' + String(fokus.nama || '').replace(/^Gunung\s+/i, '') + ').';

        if (posisi) {
            var jarakFokus = haversine(posisi.lat, posisi.lng, fokus.lat, fokus.lng);
            teks += ' Jaraknya ' + formatJarak(jarakFokus) + ' dari posisi Anda.';

            if (jarakFokus > 100) {
                teks += ' Karena Anda berada di luar wilayah tersebut, daftar ini belum tentu relevan. ' +
                        'Untuk titik evakuasi setempat, ikuti arahan BPBD kabupaten Anda.';
            }

            var terdekat = null;
            DATA_GUNUNG.forEach(function (g) {
                var d = haversine(posisi.lat, posisi.lng, g.lat, g.lng);
                if (terdekat === null || d < terdekat.jarak) {
                    terdekat = { gunung: g, jarak: d };
                }
            });

            if (terdekat && terdekat.gunung.kode !== fokus.kode) {
                teks += ' Gunung api terdekat dari posisi Anda: ' + terdekat.gunung.nama +
                        ' (' + formatJarak(terdekat.jarak) + ').';
            }
        }

        el.textContent = teks;
        el.classList.remove('hidden');
    }

    function cariTitikTerdekat(lat, lng) {
        var terbaik = null;

        TITIK_KUMPUL.forEach(function (t) {
            var d = haversine(lat, lng, t.lat, t.lng);
            if (terbaik === null || d < terbaik.jarak) {
                terbaik = { jarak: d, lat: t.lat, lng: t.lng, nama: t.nama };
            }
        });

        return terbaik;
    }

    /* ---------- Daftar titik kumpul ---------- */

    function renderTitikKumpul() {
        var wadah = document.getElementById('daftar-titik-kumpul');
        if (!wadah) return;

        var daftar = TITIK_KUMPUL.map(function (t) {
            return {
                data: t,
                jarak: posisi ? haversine(posisi.lat, posisi.lng, t.lat, t.lng) : null
            };
        });

        if (posisi) {
            daftar.sort(function (a, b) { return a.jarak - b.jarak; });
        }

        wadah.innerHTML = '';

        daftar.forEach(function (item) {
            var t = item.data;

            var li = document.createElement('li');
            li.className = 'flex items-start justify-between gap-3 py-3';

            var kiri = document.createElement('div');
            kiri.className = 'min-w-0';

            var nama = document.createElement('p');
            nama.className = 'font-semibold text-gray-800 text-sm truncate';
            nama.textContent = t.nama;
            nama.title = t.nama;

            var keterangan = [t.desa, (t.jenis || '').replace(/_/g, ' ')];
            if (t.kapasitas) keterangan.push(t.kapasitas + ' orang');

            var ket = document.createElement('p');
            ket.className = 'text-xs text-gray-500 mt-0.5 leading-snug';
            ket.textContent = keterangan.filter(Boolean).join(' • ');

            kiri.appendChild(nama);
            kiri.appendChild(ket);

            var kanan = document.createElement('div');
            kanan.className = 'text-right shrink-0';

            var jarak = document.createElement('p');
            jarak.className = 'font-bold text-gray-800 text-sm angka';
            jarak.textContent = item.jarak === null ? '—' : formatJarak(item.jarak);

            kanan.appendChild(jarak);

            li.appendChild(kiri);
            li.appendChild(kanan);
            wadah.appendChild(li);
        });
    }

    /* ---------- Daftar gunung terdekat ---------- */

    function renderGunungTerdekat() {
        var wadah = document.getElementById('kartu-terdekat');
        var daftar = document.getElementById('daftar-terdekat');
        if (!wadah || !daftar || !posisi || DATA_GUNUNG.length === 0) return;

        var urut = DATA_GUNUNG.map(function (g) {
            return { g: g, jarak: haversine(posisi.lat, posisi.lng, g.lat, g.lng) };
        }).sort(function (a, b) { return a.jarak - b.jarak; });

        daftar.innerHTML = '';

        urut.slice(0, 3).forEach(function (item) {
            var li = document.createElement('li');
            li.className = 'terdekat-item flex items-center justify-between gap-3 py-3';

            var kiri = document.createElement('div');
            kiri.className = 'min-w-0';

            var nama = document.createElement('a');
            nama.href = item.g.url;
            nama.className = 'font-semibold text-gray-800 hover:text-red-600 block truncate';
            nama.textContent = item.g.nama;

            var ket = document.createElement('p');
            ket.className = 'text-xs text-gray-500';
            ket.textContent = (item.g.kabupaten || '') + ' • Level ' + (item.g.level || '-');

            kiri.appendChild(nama);
            kiri.appendChild(ket);

            var kanan = document.createElement('div');
            kanan.className = 'text-right shrink-0';

            var jarak = document.createElement('p');
            jarak.className = 'font-bold text-red-700 angka';
            jarak.textContent = formatJarak(item.jarak);

            var badge = document.createElement('span');
            badge.className = 'inline-block mt-1 px-2 py-0.5 rounded-full border text-xs font-semibold ' + warnaLevel(item.g.level);
            badge.textContent = item.g.level || 'TIDAK DIKETAHUI';

            kanan.appendChild(jarak);
            kanan.appendChild(badge);

            li.appendChild(kiri);
            li.appendChild(kanan);
            daftar.appendChild(li);
        });

        wadah.classList.remove('hidden');
    }

    /* ---------- Checklist ---------- */

    function kunciChecklist() {
        return 'magma:checklist:' + (KODE_GUNUNG || 'umum') + ':' + (LEVEL_GUNUNG || 'umum');
    }

    function muatChecklist() {
        var kotak = document.querySelectorAll('.checklist-item');
        if (kotak.length === 0) return;

        var tersimpan = {};
        try {
            tersimpan = JSON.parse(bacaPenyimpanan(kunciChecklist(), '{}')) || {};
        } catch (e) {
            tersimpan = {};
        }

        kotak.forEach(function (el) {
            el.checked = tersimpan[el.getAttribute('data-indeks')] === true;
            el.addEventListener('change', function () {
                tersimpan[el.getAttribute('data-indeks')] = el.checked;
                simpanPenyimpanan(kunciChecklist(), JSON.stringify(tersimpan));
                perbaruiProgres();
            });
        });

        perbaruiProgres();
    }

    function perbaruiProgres() {
        var kotak = document.querySelectorAll('.checklist-item');
        var label = document.getElementById('progres-checklist');
        if (!label || kotak.length === 0) return;

        var selesai = 0;
        kotak.forEach(function (el) { if (el.checked) selesai++; });
        label.textContent = selesai + ' / ' + kotak.length + ' selesai';
        label.className = selesai === kotak.length
            ? 'text-xs font-semibold text-emerald-600 angka'
            : 'text-xs text-gray-500 angka';
    }

    /* ---------- Wilayah ---------- */

    function nilaiKabupaten(selectId, inputId) {
        var select = document.getElementById(selectId);
        var input = document.getElementById(inputId);

        if (!select) return '';

        if (select.value === '__lainnya') {
            return input && input.value ? input.value.trim() : '';
        }

        return select.value;
    }

    function terapkanKabupaten(selectId, inputId, nilai) {
        var select = document.getElementById(selectId);
        var input = document.getElementById(inputId);
        if (!select) return;

        if (!nilai) {
            select.value = '';
            return;
        }

        var cocok = Array.prototype.some.call(select.options, function (opt) { return opt.value === nilai; });

        if (cocok) {
            select.value = nilai;
        } else {
            select.value = '__lainnya';
            if (input) {
                input.classList.remove('hidden');
                input.value = nilai;
            }
        }
    }

    function muatWilayah() {
        terapkanKabupaten('kabupatenSaatIni', 'kabupatenSaatIniManual', bacaPenyimpanan(KUNCI_KAB_SAAT_INI, ''));
        terapkanKabupaten('kabupatenRumah', 'kabupatenRumahManual', bacaPenyimpanan(KUNCI_KAB_RUMAH, ''));

        ['kabupatenSaatIni', 'kabupatenRumah'].forEach(function (id) {
            var select = document.getElementById(id);
            if (!select) return;
            select.addEventListener('change', function () {
                var manual = document.getElementById(id + 'Manual');
                if (!manual) return;
                manual.classList.toggle('hidden', select.value !== '__lainnya');
            });
        });
    }

    function simpanWilayah() {
        var saatIni = nilaiKabupaten('kabupatenSaatIni', 'kabupatenSaatIniManual');
        var rumah = nilaiKabupaten('kabupatenRumah', 'kabupatenRumahManual');

        simpanPenyimpanan(KUNCI_KAB_SAAT_INI, saatIni);
        simpanPenyimpanan(KUNCI_KAB_RUMAH, rumah);

        var status = document.getElementById('statusWilayah');
        if (status) {
            status.textContent = 'Tersimpan di perangkat ini.';
            setTimeout(function () { status.textContent = ''; }, 2500);
        }

        kirimLokasiKeServer(saatIni, rumah);
    }

    /* ---------- Kirim posisi/langganan ke server ---------- */

    function dapatkanLangganan() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            return Promise.resolve(null);
        }

        return navigator.serviceWorker.ready
            .then(function (reg) { return reg.pushManager.getSubscription(); })
            .catch(function () { return null; });
    }

    function kirimLokasiKeServer(kabupatenSaatIni, kabupatenRumah) {
        if (!posisi) return;

        dapatkanLangganan().then(function (sub) {
            if (!sub) return;

            var csrf = document.querySelector('meta[name="csrf-token"]');
            if (!csrf) return;

            return fetch('/api/push/update-lokasi', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf.getAttribute('content')
                },
                body: JSON.stringify({
                    endpoint_push: sub.endpoint,
                    latitude_terakhir: posisi.lat,
                    longitude_terakhir: posisi.lng,
                    kabupaten_saat_ini: kabupatenSaatIni || null,
                    kabupaten_rumah: kabupatenRumah || null
                })
            }).catch(function () {
                // offline: posisi tetap tersimpan lokal, akan dikirim saat online lagi
            });
        });
    }

    /* ---------- GPS ---------- */

    function perbaruiTampilanPosisi() {
        var kotak = document.getElementById('hasil-lokasi');
        var teks = document.getElementById('teks-lokasi');
        var akurasi = document.getElementById('teks-akurasi');

        if (!kotak || !teks || !posisi) return;

        kotak.classList.remove('hidden');
        teks.textContent = 'Posisi: ' + posisi.lat.toFixed(5) + ', ' + posisi.lng.toFixed(5);

        var info = [];
        if (posisi.akurasi) info.push('akurasi ±' + Math.round(posisi.akurasi) + ' m');
        if (posisi.waktu) info.push('diperbarui ' + new Date(posisi.waktu).toLocaleString('id-ID'));
        info.push('sumber: GPS perangkat');
        akurasi.textContent = info.join(' • ');

        renderTitikKumpul();
        renderGunungTerdekat();
        perbaruiCatatanTitikKumpul();
    }

    function deteksiPosisi(manual) {
        var tombol = document.getElementById('btnDeteksiGPS');
        if (!tombol) return;

        if (!navigator.geolocation) {
            alert('Peramban ini tidak mendukung deteksi lokasi. Silakan pilih kabupaten secara manual.');
            return;
        }

        var teksAsli = tombol.innerHTML;
        tombol.disabled = true;
        tombol.innerHTML = 'Mendeteksi lokasi...';

        navigator.geolocation.getCurrentPosition(function (hasil) {
            posisi = {
                lat: hasil.coords.latitude,
                lng: hasil.coords.longitude,
                akurasi: hasil.coords.accuracy,
                waktu: Date.now()
            };

            simpanPenyimpanan(KUNCI_POSISI, JSON.stringify(posisi));

            perbaruiTampilanPosisi();
            gambarPosisiPengguna(posisi.lat, posisi.lng);

            tombol.disabled = false;
            tombol.innerHTML = teksAsli;

            kirimLokasiKeServer(
                nilaiKabupaten('kabupatenSaatIni', 'kabupatenSaatIniManual'),
                nilaiKabupaten('kabupatenRumah', 'kabupatenRumahManual')
            );
        }, function (galat) {
            tombol.disabled = false;
            tombol.innerHTML = teksAsli;

            var pesan = galat.code === 1
                ? 'Izin lokasi ditolak. Anda tetap bisa memakai aplikasi dengan memilih kabupaten manual.'
                : 'Lokasi gagal dideteksi (' + galat.message + '). Silakan pilih kabupaten manual atau coba lagi.';
            alert(pesan);
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
    }

    /* ---------- Notifikasi uji ---------- */

    function periksaLangganan() {
        var tombol = document.getElementById('btnUjiNotif');
        var status = document.getElementById('statusLangganan');
        if (!tombol || !status) return;

        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            status.textContent = 'Peramban ini tidak mendukung Web Push.';
            return;
        }

        var siap = (typeof pastikanServiceWorker === 'function')
            ? pastikanServiceWorker()
            : navigator.serviceWorker.ready;

        siap
            .then(function (reg) { return reg.pushManager.getSubscription(); })
            .then(function (sub) {
                if (sub) {
                    tombol.disabled = false;
                    tombol.className = 'bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm';
                    status.textContent = 'Aktif pada perangkat ini.';
                    status.className = 'text-sm text-emerald-700 font-medium';
                } else {
                    tombol.disabled = true;
                    tombol.className = 'bg-gray-300 text-gray-600 px-4 py-2 rounded-lg text-sm font-medium transition cursor-not-allowed';
                    status.textContent = 'Belum aktif. Tekan "Aktifkan Notifikasi" di bilah atas.';
                    status.className = 'text-sm text-gray-500';
                }
            })
            .catch(function () {
                status.textContent = 'Status langganan tidak dapat dibaca pada peramban ini.';
            });
    }

    function kirimNotifUji() {
        var tombol = document.getElementById('btnUjiNotif');
        var teksAsli = tombol ? tombol.innerHTML : '';

        navigator.serviceWorker.ready
            .then(function (reg) { return reg.pushManager.getSubscription(); })
            .then(function (sub) {
                if (!sub) {
                    alert('Aktifkan notifikasi terlebih dahulu melalui tombol di bilah atas.');
                    return null;
                }

                var csrf = document.querySelector('meta[name="csrf-token"]');
                if (tombol) { tombol.disabled = true; tombol.innerHTML = 'Mengirim...'; }

                return fetch('/api/push/uji', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : ''
                    },
                    body: JSON.stringify({ endpoint_push: sub.endpoint })
                }).then(function (res) { return res.json(); });
            })
            .then(function (data) {
                if (!data) return;
                alert(data.message || 'Permintaan selesai.');
            })
            .catch(function () {
                alert('Gagal menghubungi server. Periksa koneksi Anda.');
            })
            .finally(function () {
                if (tombol) { tombol.disabled = false; tombol.innerHTML = teksAsli; }
            });
    }

    /* ---------- Koneksi & muat ulang ---------- */

    function perbaruiStatusKoneksi() {
        var banner = document.getElementById('peringatan-koneksi');
        if (!banner) return;
        banner.classList.toggle('hidden', navigator.onLine !== false);
    }

    /* ---------- Inisialisasi ---------- */

    document.addEventListener('DOMContentLoaded', function () {
        try {
            var tersimpan = JSON.parse(bacaPenyimpanan(KUNCI_POSISI, 'null'));
            if (tersimpan && typeof tersimpan.lat === 'number' && typeof tersimpan.lng === 'number') {
                posisi = tersimpan;
            }
        } catch (e) {
            posisi = null;
        }

        muatWilayah();
        muatChecklist();
        renderTitikKumpul();
        perbaruiCatatanTitikKumpul();
        inisialisasiPeta();
        periksaLangganan();

        var tombolUji = document.getElementById('btnUjiNotif');
        if (tombolUji) tombolUji.addEventListener('click', kirimNotifUji);

        var pilihGunung = document.getElementById('pilihGunungBeranda');
        if (pilihGunung) {
            pilihGunung.addEventListener('change', function () {
                if (pilihGunung.value) window.location.href = pilihGunung.value;
            });
        }
        window.addEventListener('focus', periksaLangganan);
        window.addEventListener('magma-push-aktif', periksaLangganan);

        if (posisi) {
            perbaruiTampilanPosisi();
            renderGunungTerdekat();
        }

        var tombolGps = document.getElementById('btnDeteksiGPS');
        if (tombolGps) tombolGps.addEventListener('click', function () { deteksiPosisi(false); });

        var tombolSimpan = document.getElementById('btnSimpanWilayah');
        if (tombolSimpan) tombolSimpan.addEventListener('click', simpanWilayah);

        var tombolMuat = document.getElementById('btnMuatUlangData');
        if (tombolMuat) {
            tombolMuat.addEventListener('click', function () {
                if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
                    navigator.serviceWorker.controller.postMessage({ tipe: 'BERSIHKAN_CACHE' });
                }
                window.location.reload(true);
            });
        }

        var tombolMuatOffline = document.getElementById('btnMuatUlangOffline');
        if (tombolMuatOffline) {
            tombolMuatOffline.addEventListener('click', function () { window.location.reload(true); });
        }

        perbaruiStatusKoneksi();
        window.addEventListener('online', perbaruiStatusKoneksi);
        window.addEventListener('offline', perbaruiStatusKoneksi);

        // Sinkronkan ulang posisi ketika koneksi kembali
        window.addEventListener('online', function () {
            kirimLokasiKeServer(
                nilaiKabupaten('kabupatenSaatIni', 'kabupatenSaatIniManual'),
                nilaiKabupaten('kabupatenRumah', 'kabupatenRumahManual')
            );
        });
    });
})();
</script>
@endpush
