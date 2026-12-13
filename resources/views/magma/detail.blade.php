@extends('layouts.app')

@section('title', 'Detail ' . $gunung->nama_gunung . ' - MAGMA Command')

@push('styles')
<style>
    .kartu-level { border-left: 4px solid; }
    .kartu-waspada { border-left-color: #fbbf24; }
    .kartu-siaga { border-left-color: #f97316; }
    .kartu-awas { border-left-color: #dc2626; }
</style>
@endpush

@section('content')
@php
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
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex justify-between items-start">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">{{ $gunung->nama_gunung }}</h1>
            <p class="text-gray-600 text-sm">{{ $gunung->kabupaten }}, {{ $gunung->provinsi }}</p>
        </div>
        <a href="{{ route('magma.index') }}" class="text-sm text-red-600 hover:underline">&larr; Kembali ke Beranda</a>
    </div>

    <!-- Jarak dari posisi terakhir pengguna (dihitung di peramban) -->
    <div id="kartu-jarak" class="hidden bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm text-blue-900">
        <p id="teks-jarak"></p>
    </div>

    <!-- Status -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <div class="flex flex-col md:flex-row gap-4 items-end">
            <div class="kartu-level {{ strtolower($dataMagma['level_aktivitas'] ?? '') === 'awas' ? 'kartu-awas' : (strtolower($dataMagma['level_aktivitas'] ?? '') === 'siaga' ? 'kartu-siaga' : 'kartu-waspada') }} bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Level Aktivitas</h3>
                <p class="text-3xl font-bold uppercase text-gray-800 mt-1">{{ strtoupper($dataMagma['level_aktivitas'] ?? 'tidak diketahui') }}</p>
            </div>

            <div class="flex-1 bg-gray-50 p-4 rounded-lg border border-gray-200 grid grid-cols-2 gap-4">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase">Waktu Data Sumber (WIB)</p>
                    <p class="text-sm text-gray-700">{{ $formatWaktu($dataMagma['waktu_data_magma'] ?? null, 'Asia/Jakarta') }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase">Terakhir Diambil (WITA)</p>
                    <p class="text-sm text-gray-700">{{ $formatWaktu($dataMagma['waktu_ambil_terakhir'] ?? null, 'Asia/Makassar') }}</p>
                </div>
                @if(isset($dataMagma['mode_demo']) && $dataMagma['mode_demo'])
                <div class="col-span-2">
                    <span class="inline-flex items-center gap-1 px-2 py-1 bg-orange-100 text-orange-700 text-xs rounded font-bold">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        MODE DEMO / CACHE - Data terakhir tersimpan
                    </span>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Rekomendasi -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Rekomendasi Resmi</h2>
        <div class="bg-amber-50 border border-amber-100 rounded-lg p-5 text-amber-800 text-sm leading-relaxed">
            {!! $dataMagma['rekomendasi_resmi'] ?? 'Tidak ada rekomendasi resmi.' !!}
        </div>
        <p class="text-xs text-gray-500 mt-3">
            Sumber: {{ ($dataMagma['status_cache'] ?? '') === 'demo' ? 'Cache Terakhir (Mode Demo)' : 'MAGMA Indonesia, PVMBG' }}
        </p>
    </div>

    <!-- Laporan Asli -->
    @if(!empty($dataMagma['laporan_ringkas_asli']))
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Laporan Ringkas Asli</h2>
        <div class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 p-4 rounded border border-gray-100">
            {!! $dataMagma['laporan_ringkas_asli'] !!}
        </div>
    </div>
    @endif

    <!-- Panduan Bahasa Awam -->
    @if($panduan)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Panduan Keselamatan (Bahasa Awam)</h2>
        
        <h3 class="font-bold text-lg text-red-700 mb-2">{{ $panduan->judul_awam }}</h3>
        <p class="text-gray-700 mb-4">{{ $panduan->penjelasan_sederhana }}</p>

        <div class="bg-orange-50 border border-orange-100 rounded-lg p-4 mb-4">
            <h4 class="text-sm font-bold text-orange-800 uppercase tracking-wider mb-2">Potensi Bahaya</h4>
            <p class="text-sm text-orange-700">{{ $panduan->potensi_bahaya_awam }}</p>
        </div>

        <div class="border-t border-gray-200 pt-4">
            <h4 class="text-sm font-bold text-gray-700 uppercase tracking-wider mb-3">Checklist Kesiapsiagaan Keluarga</h4>
            <ul class="space-y-2">
                @foreach($panduan->getChecklistArray() as $item)
                <li class="flex items-start gap-3 p-3 bg-gray-50 rounded border border-gray-100">
                    <input type="checkbox" class="mt-0.5 w-4 h-4 text-red-600 rounded focus:ring-red-500">
                    <span class="text-sm text-gray-700 leading-relaxed">{{ $item }}</span>
                </li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <!-- Titik Kumpul -->
    @if($titikKumpul->count() > 0)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4">Titik Kumpul di Sekitar {{ $gunung->nama_gunung }}</h2>
        <div id="peta-detail" class="leaflet-container mb-4"></div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nama Lokasi</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Desa / Kecamatan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Jenis</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Keterangan Akses</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($titikKumpul as $titik)
                    <tr>
                        <td class="px-4 py-3 text-gray-800 font-medium">{{ $titik->nama_lokasi }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $titik->desa_kecamatan }}</td>
                        <td class="px-4 py-3 text-gray-600 capitalize">{{ $titik->jenis_lokasi }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $titik->keterangan_akses ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm rounded-lg mt-6">
        <strong>Penting:</strong> Aplikasi ini bukan kanal peringatan resmi PVMBG. Selalu ikuti arahan BPBD dan otoritas setempat.
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var peta = L.map('peta-detail', { scrollWheelZoom: false }).setView([{{ $gunung->latitude }}, {{ $gunung->longitude }}], 11);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(peta);

    var markerGunung = L.marker([{{ $gunung->latitude }}, {{ $gunung->longitude }}]).addTo(peta);
    markerGunung.bindPopup('<b>{{ $gunung->nama_gunung }}</b>').openPopup();

    @foreach($titikKumpul as $titik)
    var markerTitik = L.marker([{{ $titik->latitude }}, {{ $titik->longitude }}]).addTo(peta);
    markerTitik.bindPopup('<b>{{ $titik->nama_lokasi }}</b>');
    @endforeach

    // Tampilkan jarak dari posisi terakhir yang tersimpan di perangkat
    try {
        var posisi = JSON.parse(localStorage.getItem('magma:posisi') || 'null');

        if (posisi && typeof posisi.lat === 'number' && typeof posisi.lng === 'number') {
            var R = 6371;
            var lat1 = posisi.lat, lng1 = posisi.lng;
            var lat2 = {{ (float) $gunung->latitude }}, lng2 = {{ (float) $gunung->longitude }};
            var dLat = (lat2 - lat1) * Math.PI / 180;
            var dLng = (lng2 - lng1) * Math.PI / 180;
            var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                    Math.sin(dLng / 2) * Math.sin(dLng / 2);
            var jarak = R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

            var kartu = document.getElementById('kartu-jarak');
            var teks = document.getElementById('teks-jarak');
            var tampil = jarak < 1
                ? Math.round(jarak * 1000) + ' meter'
                : jarak.toFixed(1) + ' km';

            teks.textContent = 'Jarak dari lokasi terakhir Anda: ' + tampil +
                ' (garis lurus). Perbarui lokasi di halaman beranda bila Anda sudah berpindah tempat.';
            kartu.classList.remove('hidden');

            L.circleMarker([lat1, lng1], {
                radius: 7, color: '#1e3a8a', weight: 2, fillColor: '#2563eb', fillOpacity: 0.9
            }).addTo(peta).bindPopup('Lokasi terakhir Anda');
        }
    } catch (e) {
        // abaikan bila penyimpanan peramban tidak tersedia
    }
});
</script>
@endpush
