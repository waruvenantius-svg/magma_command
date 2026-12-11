<?php

namespace App\Http\Controllers;

use App\Models\GunungApi;
use App\Models\LanggananPush;
use App\Models\PanduanBahasaAwam;
use App\Models\TitikKumpul;
use App\Services\MagmaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;

class MagmaController extends Controller
{
    protected MagmaService $magma;

    public function __construct(MagmaService $magma)
    {
        $this->magma = $magma;
    }

    public function index()
    {
        $gunung = GunungApi::first();
        $dataMagma = $gunung ? $this->magma->ambilDataGunung($gunung->kode_gunung) : [];

        $panduan = $gunung ? $gunung->panduanAktif($dataMagma['level_aktivitas'] ?? '') : null;
        $titikKumpul = $gunung ? $gunung->titikKumpul()->orderBy('nama_lokasi')->get() : [];

        return view('magma.index', [
            'gunung' => $gunung,
            'dataMagma' => $dataMagma,
            'panduan' => $panduan,
            'titikKumpul' => $titikKumpul,
        ]);
    }

    public function detail(string $kodeGunung)
    {
        $gunung = GunungApi::where('kode_gunung', $kodeGunung)->firstOrFail();
        $dataMagma = $this->magma->ambilDataGunung($kodeGunung);
        $panduan = $gunung->panduanAktif($dataMagma['level_aktivitas'] ?? '');
        $titikKumpul = $gunung->titikKumpul()->orderBy('nama_lokasi')->get();

        return view('magma.detail', [
            'gunung' => $gunung,
            'dataMagma' => $dataMagma,
            'panduan' => $panduan,
            'titikKumpul' => $titikKumpul,
        ]);
    }

    public function push(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint_push' => 'required|url',
            'kunci_p256dh' => 'required|string',
            'kunci_auth' => 'required|string',
            'kabupaten_saat_ini' => 'nullable|string|max:100',
            'kabupaten_rumah' => 'nullable|string|max:100',
            'latitude_terakhir' => 'nullable|numeric|between:-90,90',
            'longitude_terakhir' => 'nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        RateLimiter::for('push-subscribe', function ($request) {
            return \Illuminate\Cache\RateLimiter::perMinute(10);
        });

        if (RateLimiter::tooManyAttempts('push-subscribe', $request->ip())) {
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan. Coba lagi nanti.',
            ], 429);
        }

        RateLimiter::hit('push-subscribe', $request->ip());

        $langganan = LanggananPush::updateOrCreate(
            ['endpoint_push' => $request->endpoint_push],
            [
                'kunci_p256dh' => $request->kunci_p256dh,
                'kunci_auth' => $request->kunci_auth,
                'kabupaten_saat_ini' => $request->kabupaten_saat_ini,
                'kabupaten_rumah' => $request->kabupaten_rumah,
                'latitude_terakhir' => $request->latitude_terakhir,
                'longitude_terakhir' => $request->longitude_terakhir,
                'waktu_lokasi_terakhir' => now(),
                'aktif' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Langganan notifikasi berhasil didaftarkan.',
            'langganan_id' => $langganan->id,
        ]);
    }

    public function updateLokasi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint_push' => 'required|url',
            'latitude_terakhir' => 'required|numeric|between:-90,90',
            'longitude_terakhir' => 'required|numeric|between:-180,180',
            'kabupaten_saat_ini' => 'nullable|string|max:100',
            'kabupaten_rumah' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $langganan = LanggananPush::where('endpoint_push', $request->endpoint_push)->first();

        if (!$langganan) {
            return response()->json(['error' => 'Langganan tidak ditemukan.'], 404);
        }

        $langganan->update([
            'latitude_terakhir' => $request->latitude_terakhir,
            'longitude_terakhir' => $request->longitude_terakhir,
            'waktu_lokasi_terakhir' => now(),
            'kabupaten_saat_ini' => $request->kabupaten_saat_ini ?? $langganan->kabupaten_saat_ini,
            'kabupaten_rumah' => $request->kabupaten_rumah ?? $langganan->kabupaten_rumah,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lokasi berhasil diperbarui.',
        ]);
    }
}
