@extends('layouts.app')

@section('title', 'Beranda - MAGMA Command')

@stack('styles')
<style>
    .kartu-level { border-left: 4px solid; }
    .kartu-waspada { border-left-color: #fbbf24; }
    .kartu-siaga { border-left-color: #f97316; }
    .kartu-awas { border-left-color: #dc2626; }
</style>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Info Gunung & Status -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-2">Status Gunung Api</h2>
        <p class="text-gray-600 text-sm mb-4">
            {{ $gunung->nama_gunung }}, {{ $gunung->kabupaten }}, {{ $gunung->provinsi }}
        </p>

        <div class="flex flex-col md:flex-row gap-4">
            <div class="kartu-level {{ strtolower($dataMagma['level_aktivitas'] ?? '') === 'awas' ? 'kartu-awas' : (strtolower($dataMagma['level_aktivitas'] ?? '') === 'siaga' ? 'kartu-siaga' : 'kartu-waspada') }} bg-white p-4 rounded-lg shadow-sm border border-gray-200 flex-1">
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Level Aktivitas</h3>
                <p class="text-2xl font-bold uppercase text-gray-800">{{ strtoupper($dataMagma['level_aktivitas'] ?? 'tidak diketahui') }}</p>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 flex-1">
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Waktu Data Sumber</h3>
                <p class="text-sm text-gray-700">{{ $dataMagma['waktu_data_magma'] ?? 'tidak tersedia' }} WIB</p>
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mt-2">Terakhir Diambil</h3>
                <p class="text-sm text-gray-700">{{ $dataMagma['waktu_ambil_terakhir'] ?? 'tidak tersedia' }}</p>
                @if(isset($dataMagma['mode_demo']) && $dataMagma['mode_demo'])
                    <span class="inline-block mt-2 px-2 py-1 bg-orange-100 text-orange-700 text-xs rounded font-bold">MODE DEMO / CACHE</span>
                @endif
            </div>
        </div>

        <div class="mt-6">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Rekomendasi Resmi</h3>
            <div class="bg-amber-50 border border-amber-100 rounded-lg p-4 mt-2 text-sm text-amber-800">
                {!! $dataMagma['rekomendasi_resmi'] ?? 'Tidak ada rekomendasi resmi yang tersedia.' !!}
            </div>
            <p class="text-xs text-gray-500 mt-2">Sumber: {{ $dataMagma['status_cache'] === 'demo' ? 'Cache Terakhir (Mode Demo)' : 'MAGMA Indonesia, PVMBG' }}</p>
        </div>
    </div>

    <!-- Laporan & Ringkasan -->
    @if(!empty($dataMagma['laporan_ringkas_asli']))
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-2">Laporan Ringkas Asli</h2>
        <div class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 p-4 rounded border border-gray-100">
            {!! $dataMagma['laporan_ringkas_asli'] !!}
        </div>
    </div>
    @endif

    <!-- Panduan Bahasa Awam -->
    @if($panduan)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-2">Panduan Keselamatan (Bahasa Awam)</h2>
        
        <h3 class="font-bold text-lg text-red-700 mb-2">{{ $panduan->judul_awam }}</h3>
        
        <p class="text-gray-700 mb-4">{{ $panduan->penjelasan_sederhana }}</p>

        <div class="bg-orange-50 border border-orange-100 rounded-lg p-4 mb-4">
            <h4 class="text-sm font-bold text-orange-800 uppercase tracking-wider mb-2">Potensi Bahaya</h4>
            <p class="text-sm text-orange-700">{{ $panduan->potensi_bahaya_awam }}</p>
        </div>

        <div class="border-t border-gray-200 pt-4">
            <h4 class="text-sm font-bold text-gray-700 uppercase tracking-wider mb-3">Checklist Kesiapsiagaan Keluarga</h4>
            <ul class="space-y-2" x-data="{ open: false }">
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

    <!-- Titik Kumpul & Peta -->
    @if($titikKumpul->count() > 0)
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Titik Kumpul Terdekat</h2>
        <p class="text-sm text-gray-600 mb-4">Posisi Anda akan dibandingkan dengan koordinat gunung api untuk menampilkan titik kumpul terdekat.</p>

        <div id="peta-titik-kumpul" class="leaflet-container mb-4"></div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nama Lokasi</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Desa / Kecamatan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Jenis</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Jarak</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($titikKumpul as $titik)
                    <tr>
                        <td class="px-4 py-3 text-gray-800 font-medium">{{ $titik->nama_lokasi }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $titik->desa_kecamatan }}</td>
                        <td class="px-4 py-3 text-gray-600 capitalize">{{ $titik->jenis_lokasi }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 font-medium">
                            <span class="text-red-600">-</span> km
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Lokasi Pengguna -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Deteksi Lokasi Anda</h2>
        <p class="text-sm text-gray-600 mb-3">
            Gunakan fitur ini untuk melihat jarak posisi Anda ke gunung api dan titik kumpul terdekat.
        </p>
        
        <div class="flex flex-col sm:flex-row gap-3">
            <button id="btnDeteksiGPS" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg text-sm font-medium transition shadow-sm flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2-2 5-5 2z"></path></svg>
                Deteksi Lokasi Saya
            </button>
            <button id="btnPerbaruiLokasi" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                Perbarui Lokasi
            </button>
        </div>
        
        <div id="hasil-lokasi" class="mt-4 p-3 bg-gray-50 rounded border border-gray-100 hidden text-sm text-gray-700">
            <p id="teks-lokasi"></p>
        </div>

        <p class="mt-4 text-xs text-gray-500">
            <strong>Catatan:</strong> GPS browser web tidak dapat melacak posisi Anda diam-diam saat aplikasi ditutup total. Lokasi hanya diperbarui saat Anda membuka halaman ini atau menekan tombol di atas. Data lokasi tidak disimpan secara permanen tanpa izin Anda melalui fitur notifikasi push.
        </p>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi peta Leaflet
    var peta = L.map('peta-titik-kumpul', { scrollWheelZoom: false }).setView([-8.6, 121.2], 10);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(peta);

    var markerGunung = L.marker([-8.63, 121.13]).addTo(peta);
    markerGunung.bindPopup('<b>{{ $gunung->nama_gunung }}</b>').openPopup();

    @foreach($titikKumpul as $titik)
    var markerTitik = L.marker([{{ $titik->latitude }}, {{ $titik->longitude }}]).addTo(peta);
    markerTitik.bindPopup('<b>{{ $titik->nama_lokasi }}</b><br>{{ $titik->desa_kecamatan }}');
    @endforeach

    // Deteksi GPS
    document.getElementById('btnDeteksiGPS').addEventListener('click', function() {
        if (!navigator.geolocation) {
            alert('Geolocation tidak didukung oleh browser ini.');
            return;
        }
        
        var btn = this;
        var teksAsli = btn.innerHTML;
        btn.innerHTML = 'Mendeteksi...';
        btn.disabled = true;

        navigator.geolocation.getCurrentPosition(function(pos) {
            var lat = pos.coords.latitude.toFixed(4);
            var lng = pos.coords.longitude.toFixed(4);
            var akurasi = Math.round(pos.coords.accuracy) + ' m';
            
            document.getElementById('hasil-lokasi').classList.remove('hidden');
            document.getElementById('teks-lokasi').innerHTML = 
                'Posisi: ' + lat + ', ' + lng + '<br>Akurasi: ' + akurasi;
            
            btn.innerHTML = teksAsli;
            btn.disabled = false;
        }, function(err) {
            alert('Gagal mendeteksi lokasi: ' + err.message + '. Silakan pilih kabupaten secara manual.');
            btn.innerHTML = teksAsli;
            btn.disabled = false;
        }, { enableHighAccuracy: true, timeout: 10000 });
    });
});
</script>
@endpush
