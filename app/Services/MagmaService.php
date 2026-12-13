<?php

namespace App\Services;

use App\Models\GunungApi;
use App\Models\LogApiMagma;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class MagmaService
{
    protected Client $http;
    protected string $appId;
    protected string $secretKey;
    protected string $apiBaseUrl;
    protected int $pollIntervalSeconds;
    protected string $cacheTokenKey = 'magma:token:access';
    protected string $cacheTokenExpiredKey = 'magma:token:expired_at';
    protected string $cacheDataPrefix = 'magma:data:gunung:';
    protected string $lockKey = 'magma:lock:login';

    public function __construct()
    {
        $this->appId = config('services.magma.app_id');
        $this->secretKey = config('services.magma.secret_key');
        $this->apiBaseUrl = rtrim(config('services.magma.api_base_url', 'https://vsi.esdm.go.id/data/api'), '/');
        $this->pollIntervalSeconds = (int) config('services.magma.poll_interval_seconds', 60);
        // Catatan: CURLOPT_IPRESOLVE tidak boleh ditaruh di sini (dikelola Guzzle
        // lewat force_ip_resolve). Hanya CURLOPT_RESOLVE yang aman ditambahkan.
        $opsiCurl = [];

        $petaResolve = trim((string) config('services.magma.curl_resolve', ''));

        if ($petaResolve !== '') {
            $entri = array_values(array_filter(array_map('trim', explode(',', $petaResolve))));

            if ($entri !== []) {
                $opsiCurl[CURLOPT_RESOLVE] = $entri;
            }
        }

        $this->http = new Client([
            'timeout' => 15,
            'verify' => filter_var(config('services.magma.verify_ssl', true), FILTER_VALIDATE_BOOLEAN),
            // Sebagian jaringan Windows gagal me-resolve host lewat c-ares/IPv6.
            // Memaksa IPv4 membuat permintaan keluar tetap berjalan.
            'force_ip_resolve' => 'v4',
            'curl' => $opsiCurl,
            'headers' => [
                'User-Agent' => (string) config('services.magma.user_agent', 'MAGMACommand/1.0'),
                'Accept' => 'application/json',
            ],
        ]);
    }

    public function ensureToken(): ?string
    {
        $token = Cache::get($this->cacheTokenKey);
        $expiredAt = Cache::get($this->cacheTokenExpiredKey);

        if ($token && $expiredAt && Carbon::parse($expiredAt)->isFuture()) {
            return $token;
        }

        return Cache::lock($this->lockKey, 10)->block(5, function () use ($token, $expiredAt) {
            $token = Cache::get($this->cacheTokenKey);
            $expiredAt = Cache::get($this->cacheTokenExpiredKey);

            if ($token && $expiredAt && Carbon::parse($expiredAt)->isFuture()) {
                return $token;
            }

            return $this->loginDanSimpanToken();
        });
    }

    protected function loginDanSimpanToken(): ?string
    {
        try {
            // MAGMA Open API v2: login via query params, not JSON body
$response = $this->http->post("{$this->apiBaseUrl}/login/stakeholder", [
            'query' => [
                'app_id' => $this->appId,
                'secret_key' => $this->secretKey,
            ],
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['token'])) {
                Log::error('MAGMA API: respons login tidak memiliki token', $data);
                return null;
            }

            $token = $data['token'];

            // expired_at adalah tanggal kadaluarsa (misal: 2028-04-09 00:00:00)
            $expiredAt = isset($data['expired_at'])
                ? Carbon::parse($data['expired_at'])
                : Carbon::now()->addHours(23);

            // Jangan login-ulang sebelum kedaluwarsa (maks 1x per jam per aturan kompetisi)
            Cache::put($this->cacheTokenKey, $token, $expiredAt);
            Cache::put($this->cacheTokenExpiredKey, $expiredAt, $expiredAt);

            Log::info('MAGMA API: token berhasil diperbarui dan disimpan ke cache');

            return $token;
        } catch (RequestException $e) {
            Log::error('MAGMA API: login gagal', [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
                'response' => $e->getResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);
            return null;
        } catch (\Throwable $e) {
            Log::error('MAGMA API: error tak terduga saat login', [
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function ambilDataGunung(string $kodeGunung): array
    {
        $token = $this->ensureToken();
        if (!$token) {
            return $this->modeDemo($kodeGunung);
        }

        $cacheKey = $this->cacheDataPrefix . $kodeGunung;
        $cacheData = Cache::get($cacheKey);

        if ($cacheData && $this->masihSegar($cacheData)) {
            return $cacheData;
        }

        // Coba beberapa endpoint pola yang mungkin untuk aktivitas gunung api
        $endpoints = [
            "/v2/volcano/activity-level/{$kodeGunung}",
            "/v2/volcano/{$kodeGunung}",
            "/v2/volcano/activity-level?volcode={$kodeGunung}",
        ];

        $lastError = null;

        foreach ($endpoints as $endpoint) {
            try {
                $response = $this->http->get("{$this->apiBaseUrl}{$endpoint}", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                        'Accept' => 'application/json',
                    ],
                ]);

                $data = json_decode($response->getBody()->getContents(), true);

                $this->simpanLog($kodeGunung, "{$this->apiBaseUrl}{$endpoint}", $data, 'api_magma');

                $hasil = $this->normalisasiRespons($data, $kodeGunung);
                Cache::put($cacheKey, $hasil, Carbon::now()->addMinutes(30));

                return $hasil;
            } catch (RequestException $e) {
                $lastError = $e;
                if ($e->getCode() === 401) {
                    Cache::forget($this->cacheTokenKey);
                    Cache::forget($this->cacheTokenExpiredKey);
                    $token = $this->loginDanSimpanToken();
                    if (!$token) {
                        break;
                    }
                    continue; // coba endpoint lagi dengan token baru
                }
                if ($e->getCode() === 404) {
                    continue; // coba endpoint berikutnya
                }
                Log::warning('MAGMA API: gagal mengambil data', [
                    'kode' => $kodeGunung,
                    'endpoint' => $endpoint,
                    'code' => $e->getCode(),
                    'message' => $e->getMessage(),
                ]);
            } catch (\Throwable $e) {
                $lastError = $e;
                Log::error('MAGMA API: error tak terduga', [
                    'kode' => $kodeGunung,
                    'endpoint' => $endpoint,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        Log::warning('MAGMA API: semua endpoint gagal, fallback ke demo', [
            'kode' => $kodeGunung,
            'error' => $lastError?->getMessage() ?? 'unknown',
        ]);

        return $this->modeDemo($kodeGunung);
    }

    public function sinkronSemuaGunung(): array
    {
        $gunung = GunungApi::all();
        $hasil = [];

        foreach ($gunung as $g) {
            $data = $this->ambilDataGunung($g->kode_gunung);
            $hasil[$g->kode_gunung] = $data;

            if (!empty($data['waktu_data_magma'])) {
                $g->update([
                    'level_aktivitas' => $data['level_aktivitas'] ?? $g->level_aktivitas,
                    'status_teks' => $data['status_teks'] ?? $g->status_teks,
                    'laporan_ringkas_asli' => $data['laporan_ringkas_asli'] ?? $g->laporan_ringkas_asli,
                    'rekomendasi_resmi' => $data['rekomendasi_resmi'] ?? $g->rekomendasi_resmi,
                    'radius_rekomendasi_km' => $data['radius_rekomendasi_km'] ?? $g->radius_rekomendasi_km,
                    'waktu_data_magma' => $data['waktu_data_magma'] ?? null,
                    'waktu_ambil_terakhir' => now(),
                    'status_cache' => $data['status_cache'] ?? 'segarkan',
                ]);
            }

            sleep(max(1, (int) ($this->pollIntervalSeconds / 10)));
        }

        return $hasil;
    }

    public function cekPerluPolling(string $kodeGunung): bool
    {
        $cacheKey = $this->cacheDataPrefix . $kodeGunung . ':waktu_polling';
        $terakhir = Cache::get($cacheKey);

        if (!$terakhir) {
            return true;
        }

        return Carbon::parse($terakhir)->diffInSeconds(now()) >= $this->pollIntervalSeconds;
    }

    public function tandaiTerpolling(string $kodeGunung): void
    {
        $cacheKey = $this->cacheDataPrefix . $kodeGunung . ':waktu_polling';
        Cache::put($cacheKey, now(), Carbon::now()->addHour());
    }

    protected function masihSegar(array $data): bool
    {
        if (!isset($data['waktu_ambil_terakhir'])) {
            return false;
        }

        $waktu = Carbon::parse($data['waktu_ambil_terakhir']);
        return $waktu->diffInSeconds(now()) < $this->pollIntervalSeconds;
    }

    protected function simpanLog(string $kodeGunung, string $endpoint, array $respons, string $sumber): void
    {
        $gunung = GunungApi::where('kode_gunung', $kodeGunung)->first();
        if (!$gunung) {
            return;
        }

        LogApiMagma::create([
            'gunung_api_id' => $gunung->id,
            'endpoint' => $endpoint,
            'respons_json' => json_encode($respons, JSON_UNESCAPED_UNICODE),
            'sumber_data' => $sumber,
            'waktu_data_magma' => $respons['waktu_data_magma'] ?? null,
            'waktu_ambil' => now(),
        ]);
    }

    protected function normalisasiRespons(array $data, string $kodeGunung): array
    {
        // API MAGMA v2 mungkin mengembalikan data dalam bentuk array 'data' atau langsung objek
        $gunungData = $data['data'] ?? $data;

        // Jika 'data' adalah array (list), ambil yang pertama yang cocok kode gunung
        if (is_array($gunungData) && isset($gunungData[0])) {
            $gunungData = $gunungData[0];
        }

        // Coba ekstrak dari nested 'volcano' jika ada
        if (isset($gunungData['volcano']) && is_array($gunungData['volcano'])) {
            $volcano = $gunungData['volcano'];
            $kodeGunung = $volcano['code'] ?? $kodeGunung;
            $namaGunung = $volcano['name'] ?? null;
        } else {
            $namaGunung = $gunungData['nama_gunung'] ?? $gunungData['name'] ?? null;
        }

        return [
            'kode_gunung' => $kodeGunung,
            'nama_gunung' => $namaGunung,
            'level_aktivitas' => $gunungData['level_aktivitas'] ?? $gunungData['activity_level'] ?? $gunungData['status'] ?? null,
            'status_teks' => $gunungData['status_teks'] ?? $gunungData['status_text'] ?? $gunungData['keterangan'] ?? null,
            'laporan_ringkas_asli' => $gunungData['laporan_ringkas_asli'] ?? $gunungData['summary'] ?? $gunungData['description'] ?? null,
            'rekomendasi_resmi' => $gunungData['rekomendasi_resmi'] ?? $gunungData['recommendation'] ?? null,
            'radius_rekomendasi_km' => $gunungData['radius_rekomendasi_km'] ?? $gunungData['radius_km'] ?? null,
            'waktu_data_magma' => $gunungData['waktu_data_magma'] ?? $gunungData['date'] ?? $gunungData['updated_at'] ?? null,
            'waktu_ambil_terakhir' => now()->toISOString(),
            'status_cache' => 'segarkan',
            'sumber_api' => 'magma_v2',
        ];
    }

    protected function modeDemo(string $kodeGunung): array
    {
        $gunung = GunungApi::where('kode_gunung', $kodeGunung)->first();

        if (!$gunung) {
            return [
                'status_cache' => 'demo',
                'mode_demo' => true,
                'pesan' => 'Data tidak tersedia (mode demo fallback)',
            ];
        }

        return [
            'kode_gunung' => $gunung->kode_gunung,
            'nama_gunung' => $gunung->nama_gunung,
            'level_aktivitas' => $gunung->level_aktivitas,
            'status_teks' => $gunung->status_teks,
            'laporan_ringkas_asli' => $gunung->laporan_ringkas_asli,
            'rekomendasi_resmi' => $gunung->rekomendasi_resmi,
            'radius_rekomendasi_km' => $gunung->radius_rekomendasi_km,
            'waktu_data_magma' => $gunung->waktu_data_magma?->toISOString(),
            'waktu_ambil_terakhir' => now()->toISOString(),
            'status_cache' => 'demo',
            'mode_demo' => true,
            'pesan' => 'API MAGMA tidak dapat dihubungi. Menampilkan data terakhir tersimpan (mode demo/cache).',
        ];
    }

    public function buatPayloadPush(string $judul, string $isi, iterable $langganan, string $url = '/'): array
    {
        $vapidPublicKey = config('services.vapid.public_key');
        $vapidPrivateKey = config('services.vapid.private_key');
        $vapidSubject = config('services.vapid.subject', 'mailto:admin@example.com');

        if (!$vapidPublicKey || !$vapidPrivateKey) {
            Log::warning('Web Push: kunci VAPID belum diatur, pengiriman dilewati.');
            return [];
        }

        $auth = [
            'VAPID' => [
                'subject' => $vapidSubject,
                'publicKey' => $vapidPublicKey,
                'privateKey' => $vapidPrivateKey,
            ],
        ];

        // Pakai klien HTTP yang sama (IPv4, timeout, verifikasi SSL) untuk push.
        $webPush = new WebPush($auth, [], $this->http);
        $payload = json_encode([
            'title' => $judul,
            'body' => $isi,
            'icon' => '/icon-192.svg',
            'badge' => '/icon-192.svg',
            'url' => $url,
            'data' => [
                'timestamp' => now()->toISOString(),
                'sumber' => 'MAGMA Indonesia, PVMBG',
            ],
        ]);

        $hasil = [];
        foreach ($langganan as $sub) {
            try {
                $subscription = Subscription::create([
                    'endpoint' => $sub->endpoint_push,
                    'keys' => [
                        'p256dh' => $sub->kunci_p256dh,
                        'auth' => $sub->kunci_auth,
                    ],
                ]);

                $laporan = $webPush->sendOneNotification($subscription, $payload);
                $respons = $laporan->getResponse();

                $hasil[] = [
                    'endpoint' => $sub->endpoint_push,
                    'status_code' => $respons ? $respons->getStatusCode() : 0,
                    'berhasil' => $laporan->isSuccess(),
                    'alasan' => $laporan->getReason(),
                ];
            } catch (\Throwable $e) {
                Log::error('Web Push: gagal mengirim notifikasi', [
                    'endpoint' => substr((string) $sub->endpoint_push, 0, 80),
                    'message' => $e->getMessage(),
                ]);

                $hasil[] = [
                    'endpoint' => $sub->endpoint_push,
                    'status_code' => 0,
                    'berhasil' => false,
                    'alasan' => $e->getMessage(),
                ];
            }
        }

        return $hasil;
    }
}
