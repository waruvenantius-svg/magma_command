@extends('layouts.app')

@section('title', 'Kamus Istilah Kebencanaan - MAGMA Command')

@push('styles')
<style>
    .kartu-istilah { border-left: 4px solid; }
    .kategori-gunung { border-left-color: #dc2626; }
    .kategori-gempa { border-left-color: #2563eb; }
    .kategori-gerakan { border-left-color: #059669; }
</style>
@endpush

@section('content')
<div class="space-y-6">

    <!-- Judul Halaman -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h1 class="text-2xl font-bold text-gray-800 mb-2">Kamus Istilah Kebencanaan</h1>
        <p class="text-gray-600 text-sm">
            Penjelasan istilah teknis kebencanaan dalam bahasa sederhana yang mudah dipahami masyarakat.
            Semua penjelasan di bawah ini adalah edukasi dari aplikasi MAGMA Command, bukan kutipan resmi PVMBG.
        </p>
    </div>

    <!-- Istilah Gunung Api -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Kategori: Gunung Api</h2>
        <div class="space-y-3">
            @foreach($istilahGunungApi as $istilah)
            <div class="kartu-istilah kategori-gunung bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-lg font-bold text-red-700 mb-1">{{ $istilah->istilah }}</h3>
                <p class="text-sm text-gray-700 mb-2">{{ $istilah->arti_sederhana }}</p>
                <p class="text-xs text-gray-500 italic"><strong>Contoh tindakan:</strong> {{ $istilah->contoh_tindakan }}</p>
            </div>
            @endforeach
            @if($istilahGunungApi->isEmpty())
            <p class="text-gray-500 text-sm">Belum ada istilah untuk kategori ini.</p>
            @endif
        </div>
    </div>

    <!-- Istilah Gempa Bumi & Tsunami -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Kategori: Gempa Bumi & Tsunami</h2>
        <div class="space-y-3">
            @foreach($istilahGempaTsunami as $istilah)
            <div class="kartu-istilah kategori-gempa bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-lg font-bold text-blue-700 mb-1">{{ $istilah->istilah }}</h3>
                <p class="text-sm text-gray-700 mb-2">{{ $istilah->arti_sederhana }}</p>
                <p class="text-xs text-gray-500 italic"><strong>Contoh tindakan:</strong> {{ $istilah->contoh_tindakan }}</p>
            </div>
            @endforeach
            @if($istilahGempaTsunami->isEmpty())
            <p class="text-gray-500 text-sm">Belum ada istilah untuk kategori ini.</p>
            @endif
        </div>
    </div>

    <!-- Istilah Gerakan Tanah -->
    <div class="bg-white rounded-xl shadow border border-gray-200 p-4 sm:p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Kategori: Gerakan Tanah</h2>
        <div class="space-y-3">
            @foreach($istilahGerakanTanah as $istilah)
            <div class="kartu-istilah kategori-gerakan bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-lg font-bold text-green-700 mb-1">{{ $istilah->istilah }}</h3>
                <p class="text-sm text-gray-700 mb-2">{{ $istilah->arti_sederhana }}</p>
                <p class="text-xs text-gray-500 italic"><strong>Contoh tindakan:</strong> {{ $istilah->contoh_tindakan }}</p>
            </div>
            @endforeach
            @if($istilahGerakanTanah->isEmpty())
            <p class="text-gray-500 text-sm">Belum ada istilah untuk kategori ini.</p>
            @endif
        </div>
    </div>

    <!-- Disclaimer edukasi -->
    <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm rounded-lg">
        <strong class="font-semibold">Penting:</strong> Semua penjelasan di atas adalah edukasi dari aplikasi MAGMA Command
        dan bukan merupakan kutipan atau keputusan resmi PVMBG. Untuk informasi resmi, selalu kunjungi situs
        <strong>MAGMA Indonesia, PVMBG</strong>.
    </div>

</div>
@endsection
