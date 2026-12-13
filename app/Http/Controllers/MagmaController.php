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

        // Beranda menampilkan satu gunung fokus; daftar nasional tetap dikirim
        // seluruhnya agar pencarian gunung terdekat mencakup seluruh Indonesia.
        $kodeFokus = (string) config('services.aplikasi.gunung_utama', 'INERIE001');
        $gunung = $daftarGunung->firstWhere('kode_gunung', $kodeFokus) ?? $daftarGunung->first();

        // Hanya gunung utama yang ditarik ke API pada setiap muat halaman agar
        // permintaan tetap hemat (aturan: cache wajib, polling >= 3 detik).
        $dataMagma = $gunung ? $this->magma->ambilDataGunung($gunung->kode_gunung) : [];

        $level = (string) ($dataMagma['level_aktivitas'] ?? '');

        $panduan = $gunung ? $gunung->panduanAktif($level) : null;

        // Panduan edukasi tidak bergantung pada status resmi. Bila level belum
        // tersedia (API belum tersambung), tampilkan panduan yang ada dengan
        // label "panduan umum" di antarmuka.
        if (!$panduan && $gunung) {
            $panduan = $gunung->panduanAwam()->orderBy('id')->first();
        }

        $titikKumpul = $gunung
            ? $gunung->titikKumpul()->orderBy('nama_lokasi')->get()
            : collect();

        return view('magma.index', [
            'gunung' => $gunung,
            'dataMagma' => $dataMagma,
            'panduan' => $panduan,
            'panduanUmum' => $panduan !== null && $level === '',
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

        $level = (string) ($dataMagma['level_aktivitas'] ?? '');

        $panduan = $gunung->panduanAktif($level);

        if (!$panduan) {
            $panduan = $gunung->panduanAwam()->orderBy('id')->first();
        }

        $daftarGunung = GunungApi::orderBy('nama_gunung')->get();

        return view('magma.detail', [
            'gunung' => $gunung,
            'dataMagma' => $dataMagma,
            'panduan' => $panduan,
            'panduanUmum' => $panduan !== null && $level === '',
            'titikKumpul' => $gunung->titikKumpul()->orderBy('nama_lokasi')->get(),
            'petaGunung' => $this->petaGunung($daftarGunung),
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
        $kodeFokus = (string) config('services.aplikasi.gunung_utama', 'INERIE001');

        // Gunung fokus di urutan pertama agar peta & daftar terdekat membuka
        // pada konteks yang benar, bukan pada abjad pertama.
        $urut = $daftarGunung
            ->sortBy(fn (GunungApi $g) => $g->kode_gunung === $kodeFokus ? 0 : 1)
            ->values();

        return $urut->map(function (GunungApi $g) {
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
            'endpoint_push' => 'required|url|max:1024',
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

        $endpoint = (string) $request->input('endpoint_push');

        try {
            $langganan = LanggananPush::updateOrCreate(
                ['endpoint_push_hash' => hash('sha256', $endpoint)],
                [
                    'endpoint_push' => $endpoint,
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
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? 'Gagal menyimpan langganan: ' . $e->getMessage()
                    : 'Gagal menyimpan langganan di server. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Langganan notifikasi berhasil didaftarkan.',
            'langganan_id' => $langganan->id,
        ]);
    }

    public function updateLokasi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint_push' => 'required|url|max:1024',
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

        $langganan = LanggananPush::where('endpoint_push_hash', hash('sha256', (string) $request->input('endpoint_push')))->first();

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
     * Kirim satu notifikasi uji ke langganan yang benar-benar terdaftar pada
     * perangkat peminta. Dipakai tombol "Kirim Notifikasi Uji".
     */
    public function ujiPush(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint_push' => 'required|url|max:1024',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($this->terlaluSering('push-uji', 3)) {
            return response()->json([
                'success' => false,
                'message' => 'Batas 3 notifikasi uji per menit tercapai. Coba lagi sebentar.',
            ], 429);
        }

        $langganan = LanggananPush::where('endpoint_push_hash', hash('sha256', (string) $request->input('endpoint_push')))->first();

        if (!$langganan) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat ini belum terdaftar sebagai penerima notifikasi. Tekan "Aktifkan Notifikasi" terlebih dahulu.',
            ], 404);
        }

        $hasil = $this->magma->buatPayloadPush(
            'Notifikasi Uji — MAGMA Command',
            'Ini contoh notifikasi. Sumber data: MAGMA Indonesia, PVMBG. Aplikasi ini bukan kanal peringatan resmi PVMBG.',
            [$langganan],
            '/'
        );

        $kirim = $hasil[0] ?? ['berhasil' => false, 'status_code' => 0, 'alasan' => 'Tidak ada laporan pengiriman.'];
        $berhasil = (bool) ($kirim['berhasil'] ?? false);

        return response()->json([
            'success' => $berhasil,
            'message' => $berhasil
                ? 'Notifikasi uji terkirim. Periksa bilah notifikasi perangkat Anda.'
                : 'Gagal mengirim notifikasi uji. Pastikan kunci VAPID benar dan aplikasi diakses melalui HTTPS.',
            'detail' => $kirim,
        ], $berhasil ? 200 : 502);
    }

    /**
     * Pembatas laju sederhana per alamat IP untuk endpoint publik tanpa login.
     */
    private function terlaluSering(string $aksi, int $maksimalPerMenit): bool
    {
        $kunci = $aksi . ':' . request()->ip();

        try {
            if (RateLimiter::tooManyAttempts($kunci, $maksimalPerMenit)) {
                return true;
            }

            RateLimiter::hit($kunci, 60);
        } catch (\Throwable $e) {
            // Cache bermasalah tidak boleh menjatuhkan endpoint publik.
            report($e);
            return false;
        }

        return false;
    }
}
