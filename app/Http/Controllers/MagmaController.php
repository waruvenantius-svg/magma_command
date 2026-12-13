<?php

namespace App\Http\Controllers;

use App\Models\GunungApi;
use App\Models\IstilahKebencanaan;
use App\Models\LanggananPush;
use App\Services\MagmaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class MagmaController extends Controller
{
    /**
     * Kabupaten/kota yang secara geografis berdekatan dengan gunung api aktif
     * di Nusa Tenggara Timur. Dipakai sebagai pilihan awal pada formulir wilayah;
     * pengguna tetap dapat menuliskan kabupaten lain secara manual.
     */
    private const KABUPATEN_RAWAN = [
        'Ngada', 'Nagekeo', 'Ende', 'Sikka', 'Flores Timur', 'Lembata',
        'Manggarai', 'Manggarai Barat', 'Manggarai Timur',
        'Sumba Timur', 'Sumba Barat', 'Sumba Barat Daya', 'Sumba Tengah',
        'Alor', 'Belu', 'Malaka', 'Timor Tengah Utara', 'Timor Tengah Selatan', 'Kupang',
    ];

    public function __construct(protected MagmaService $magma)
    {
    }

    public function index()
    {
        $daftarGunung = GunungApi::orderBy('nama_gunung')->get();
        $gunung = $daftarGunung->first();

        // Hanya gunung utama yang ditarik ke API pada setiap muat halaman agar
        // permintaan tetap hemat (aturan: cache wajib, polling >= 3 detik).
        $dataMagma = $gunung ? $this->magma->ambilDataGunung($gunung->kode_gunung) : [];

        $panduan = $gunung
            ? $gunung->panduanAktif($dataMagma['level_aktivitas'] ?? '')
            : null;

        $titikKumpul = $gunung
            ? $gunung->titikKumpul()->orderBy('nama_lokasi')->get()
            : collect();

        return view('magma.index', [
            'gunung' => $gunung,
            'dataMagma' => $dataMagma,
            'panduan' => $panduan,
            'titikKumpul' => $titikKumpul,
            'daftarGunung' => $daftarGunung,
            'daftarKabupaten' => $this->daftarKabupaten($daftarGunung),
            'petaGunung' => $this->petaGunung($daftarGunung),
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

    public function kamus()
    {
        return view('magma.kamus', [
            'istilahGunungApi' => IstilahKebencanaan::kategori('gunung_api')->orderBy('istilah')->get(),
            'istilahGempaTsunami' => IstilahKebencanaan::kategori('gempa_tsunami')->orderBy('istilah')->get(),
            'istilahGerakanTanah' => IstilahKebencanaan::kategori('gerakan_tanah')->orderBy('istilah')->get(),
        ]);
    }

    public function tentang()
    {
        return view('magma.tentang', [
            'daftarGunung' => GunungApi::orderBy('nama_gunung')->get(),
        ]);
    }

    /**
     * Daftar gunung api dalam bentuk ringkas untuk dipakai peta & perhitungan
     * jarak (Haversine) di sisi peramban.
     */
    private function petaGunung($daftarGunung): array
    {
        return $daftarGunung->map(function (GunungApi $g) {
            return [
                'kode' => $g->kode_gunung,
                'nama' => $g->nama_gunung,
                'kabupaten' => $g->kabupaten,
                'provinsi' => $g->provinsi,
                'level' => strtoupper((string) $g->level_aktivitas),
                'lat' => (float) $g->latitude,
                'lng' => (float) $g->longitude,
                'radius' => (float) ($g->radius_rekomendasi_km ?? 0),
                'status_cache' => $g->status_cache,
                'waktu_data' => optional($g->waktu_data_magma)->toIso8601String(),
                'url' => route('magma.detail', $g->kode_gunung),
            ];
        })->values()->all();
    }

    private function daftarKabupaten($daftarGunung): array
    {
        $dariBasisData = $daftarGunung->pluck('kabupaten')->filter()->all();
        $gabungan = array_merge($dariBasisData, self::KABUPATEN_RAWAN);

        $gabungan = array_map('trim', array_filter($gabungan));
        $gabungan = array_values(array_unique($gabungan));
        sort($gabungan);

        return $gabungan;
    }

    public function push(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint_push' => 'required|url|max:500',
            'kunci_p256dh' => 'required|string|max:255',
            'kunci_auth' => 'required|string|max:255',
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

        if ($this->terlaluSering('push-subscribe', 10)) {
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan. Coba lagi dalam satu menit.',
            ], 429);
        }

        $langganan = LanggananPush::updateOrCreate(
            ['endpoint_push' => $request->input('endpoint_push')],
            [
                'kunci_p256dh' => $request->input('kunci_p256dh'),
                'kunci_auth' => $request->input('kunci_auth'),
                'kabupaten_saat_ini' => $request->input('kabupaten_saat_ini'),
                'kabupaten_rumah' => $request->input('kabupaten_rumah'),
                'latitude_terakhir' => $request->input('latitude_terakhir'),
                'longitude_terakhir' => $request->input('longitude_terakhir'),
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
            'endpoint_push' => 'required|url|max:500',
            'latitude_terakhir' => 'required|numeric|between:-90,90',
            'longitude_terakhir' => 'required|numeric|between:-180,180',
            'kabupaten_saat_ini' => 'nullable|string|max:100',
            'kabupaten_rumah' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($this->terlaluSering('push-lokasi', 30)) {
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak pembaruan lokasi. Coba lagi sebentar.',
            ], 429);
        }

        $langganan = LanggananPush::where('endpoint_push', $request->input('endpoint_push'))->first();

        if (!$langganan) {
            return response()->json([
                'success' => false,
                'message' => 'Langganan tidak ditemukan. Aktifkan notifikasi terlebih dahulu.',
            ], 404);
        }

        $langganan->update([
            'latitude_terakhir' => $request->input('latitude_terakhir'),
            'longitude_terakhir' => $request->input('longitude_terakhir'),
            'waktu_lokasi_terakhir' => now(),
            'kabupaten_saat_ini' => $request->input('kabupaten_saat_ini') ?: $langganan->kabupaten_saat_ini,
            'kabupaten_rumah' => $request->input('kabupaten_rumah') ?: $langganan->kabupaten_rumah,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lokasi berhasil diperbarui.',
            'kabupaten_saat_ini' => $langganan->kabupaten_saat_ini,
        ]);
    }

    /**
     * Pembatas laju sederhana per alamat IP untuk endpoint publik tanpa login.
     */
    private function terlaluSering(string $aksi, int $maksimalPerMenit): bool
    {
        $kunci = $aksi . ':' . request()->ip();

        if (RateLimiter::tooManyAttempts($kunci, $maksimalPerMenit)) {
            return true;
        }

        RateLimiter::hit($kunci, 60);

        return false;
    }
}
