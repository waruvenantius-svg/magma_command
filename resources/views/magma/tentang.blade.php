@extends('layouts.app')

@section('title', 'Tentang & Sumber Data - MAGMA Command')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h1 class="text-2xl font-bold text-gray-800 mb-2">Tentang MAGMA Command</h1>
        <p class="text-gray-700 leading-relaxed">
            MAGMA Command adalah aplikasi web dan <em>Progressive Web App</em> (PWA) pendamping kesiapsiagaan masyarakat
            di wilayah yang berisiko terdampak bencana geologi. Aplikasi ini menerjemahkan informasi teknis MAGMA Indonesia
            ke bahasa sehari-hari, menampilkan panduan keselamatan, menghitung jarak posisi pengguna ke gunung api,
            serta menunjukkan titik kumpul terdekat. Tidak ada instalasi APK, tidak ada akun, dan tidak ada SMS.
        </p>
    </div>

    <!-- Sumber data & atribusi -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Sumber Data dan Atribusi</h2>
        <ul class="text-sm text-gray-700 space-y-2 leading-relaxed list-disc pl-5">
            <li>Data kebencanaan bersumber dari <strong>MAGMA Indonesia, PVMBG</strong> (Badan Geologi, Kementerian ESDM)
                melalui API resmi yang disediakan penyelenggara.</li>
            <li>Status, tingkat aktivitas, waktu pembaruan, dan rekomendasi resmi ditampilkan <strong>apa adanya</strong>.
                Aplikasi tidak mengubah, menafsirkan ulang, dan tidak memprakirakan status gunung api.</li>
            <li>Setiap tampilan mencantumkan waktu data diterbitkan atau terakhir diperbarui, serta keterangan bahwa
                aplikasi ini <strong>bukan kanal peringatan resmi PVMBG</strong>.</li>
            <li>Aplikasi tidak menggunakan logo PVMBG, Badan Geologi, maupun Kementerian ESDM.</li>
            <li>Penjelasan bahasa awam, kamus istilah, dan checklist keluarga adalah <strong>materi edukasi aplikasi</strong>,
                bukan kutipan atau keputusan resmi PVMBG.</li>
        </ul>
    </div>

    <!-- Cara kerja data -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Bagaimana Data Mengalir</h2>
        <ol class="text-sm text-gray-700 space-y-2 leading-relaxed list-decimal pl-5">
            <li>Server aplikasi melakukan autentikasi ke API MAGMA memakai kredensial yang tersimpan di
                <em>environment variable</em> (tidak pernah dikirim ke peramban).</li>
            <li>Token akses disimpan di cache server; login hanya dilakukan sekali untuk menghindari batas
                satu permintaan autentikasi per jam.</li>
            <li>Data gunung api diambil dengan jeda minimal 60 detik dan disimpan sementara (cache) sesuai ketentuan.</li>
            <li>Jika API tidak dapat dihubungi (jaringan bermasalah, pemeliharaan, atau pembatasan keamanan),
                aplikasi beralih ke <strong>mode cache/demo</strong> dan menampilkan penanda yang jelas beserta
                waktu data terakhir.</li>
            <li>Peramban menyimpan salinan halaman dan data terakhir melalui Service Worker sehingga informasi tetap
                terbaca saat sinyal hilang.</li>
        </ol>
        <div class="mt-4 bg-orange-50 border border-orange-200 text-orange-900 text-sm rounded-lg p-4">
            <strong>Catatan jujur soal koneksi API:</strong> pada saat pengembangan, permintaan otomatis dari jaringan
            pengembang sempat ditolak oleh sistem keamanan di sisi penyedia API. Aplikasi tetap berjalan penuh dalam
            mode demo/cache dan akan menampilkan data real-time secara otomatis begitu server aplikasi berada pada
            jaringan yang diizinkan oleh penyedia API.
        </div>
    </div>

    <!-- Batasan -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Batasan yang Perlu Anda Ketahui</h2>
        <ul class="text-sm text-gray-700 space-y-2 leading-relaxed list-disc pl-5">
            <li>Notifikasi web membutuhkan koneksi internet dan layanan push bawaan peramban/sistem operasi.
                Notifikasi dapat tertunda pada area tanpa sinyal dan tidak menggantikan sirene fisik maupun arahan resmi
                BPBD atau aparat setempat.</li>
            <li>Peramban hanya mengizinkan pembacaan GPS saat halaman terbuka. Lokasi tidak dilacak di latar belakang
                ketika aplikasi ditutup penuh, demi privasi dan penghematan baterai.</li>
            <li>Sebagian peramban (misalnya Safari pada iOS versi lama) memiliki dukungan Web Push terbatas. Aplikasi
                mendeteksi kemampuan ini dan tetap dapat dipakai tanpa notifikasi.</li>
            <li>Jarak dihitung sebagai garis lurus (Haversine), bukan jarak tempuh melalui jalan.</li>
        </ul>
    </div>

    <!-- Privasi -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Privasi</h2>
        <ul class="text-sm text-gray-700 space-y-2 leading-relaxed list-disc pl-5">
            <li>Tidak ada akun, tidak ada kata sandi, dan tidak ada SMS.</li>
            <li>Preferensi wilayah dan posisi terakhir disimpan di perangkat Anda (localStorage), bukan di server.</li>
            <li>Server hanya menyimpan token langganan push beserta wilayah pantauan (kabupaten saat ini dan kabupaten
                rumah) yang Anda pilih, semata untuk mengirim notifikasi yang relevan.</li>
        </ul>
    </div>

    <!-- Komponen & lisensi -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Komponen Open Source</h2>
        <ul class="divide-y divide-gray-100 text-sm">
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">Laravel (PHP)</p>
                    <p class="text-xs text-gray-600">Kerangka backend, routing, cache, queue</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">MIT</span>
            </li>
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">Tailwind CSS</p>
                    <p class="text-xs text-gray-600">Tata letak dan gaya antarmuka</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">MIT</span>
            </li>
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">Alpine.js</p>
                    <p class="text-xs text-gray-600">Interaksi ringan di sisi klien</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">MIT</span>
            </li>
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">Leaflet.js</p>
                    <p class="text-xs text-gray-600">Peta interaktif</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">BSD-2-Clause</span>
            </li>
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">OpenStreetMap</p>
                    <p class="text-xs text-gray-600">Data dan tile peta</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">ODbL</span>
            </li>
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">minishlink/web-push</p>
                    <p class="text-xs text-gray-600">Pengiriman Web Push (VAPID)</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">MIT</span>
            </li>
            <li class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800">MySQL / MariaDB</p>
                    <p class="text-xs text-gray-600">Basis data relasional</p>
                </div>
                <span class="text-xs font-semibold text-gray-700 shrink-0">GPLv2</span>
            </li>
        </ul>
        <p class="text-xs text-gray-500 mt-3">
            Daftar lengkap beserta versi tercatat pada <code class="bg-gray-100 px-1 rounded">composer.lock</code> dan
            <code class="bg-gray-100 px-1 rounded">package.json</code> di repositori.
        </p>
    </div>

    <!-- AI & lisensi karya -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-3">Penggunaan Asisten AI</h2>
        <p class="text-sm text-gray-700 leading-relaxed">
            Asisten kecerdasan artifisial digunakan sebagai alat bantu penulisan kode, perbaikan tata bahasa, dan
            penyusunan dokumentasi. Seluruh kode ditinjau, diuji, dan dipahami oleh anggota tim; tim bertanggung jawab
            penuh atas kebenaran, keamanan, dan kepatuhan lisensi setiap bagian kode yang diserahkan. Rincian asisten
            yang digunakan dicantumkan pada dokumentasi pengumpulan.
        </p>
    </div>

    <div class="bg-gray-50 border border-gray-200 rounded-xl p-6 text-sm text-gray-600">
        <p class="mb-2"><strong>Repositori:</strong>
            <a href="https://github.com/waruvenantius-svg/magma_command" class="text-red-600 underline" target="_blank" rel="noopener">github.com/waruvenantius-svg/magma_command</a>
        </p>
        <p>Dikembangkan untuk MAGMA API Hackathon 2026 (PVMBG — Badan Geologi — Kementerian ESDM).</p>
    </div>

</div>
@endsection
