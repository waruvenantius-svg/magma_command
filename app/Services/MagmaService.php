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
        $this->apiBaseUrl = rtrim(config('services.magma.api_base_url', ''), '/');
        $this->pollIntervalSeconds = (int) config('services.magma.poll_interval_seconds', 60);
        $this->http = new Client([
            'timeout' => 15,
            'verify' => true,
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
            $response = $this->http->post("{$this->apiBaseUrl}/auth/login", [
                'json' => [
                    'app_id' => $this->appId,
                    'secret_key' => $this->secretKey,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['access_token'])) {
                Log::error('MAGMA API: respons login tidak memiliki access_token', $data);
                return null;
            }

            $token = $data['access_token'];
            $ttl = (int) ($data['expires_in'] ?? 3600);
            $expiredAt = Carbon::now()->addSeconds($ttl);

            Cache::put($this->cacheTokenKey, $token, $expiredAt);
            Cache::put($this->cacheTokenExpiredKey, $expiredAt, $expiredAt);

            Log::info('MAGMA API: token berhasil diperbarui dan disimpan ke cache');

            return $token;
        } catch (RequestException $e) {
            Log::error('MAGMA API: login gagal', [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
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

        try {
            $response = $this->http->get("{$this->apiBaseUrl}/gunung-api/{$kodeGunung}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            $this->simpanLog($kodeGunung, "{$this->apiBaseUrl}/gunung-api/{$kodeGunung}", $data, 'api_magma');

            $hasil = $this->normalisasiResponsGunung($data);
            Cache::put($cacheKey, $hasil, Carbon::now()->addMinutes(30));

            return $hasil;
        } catch (RequestException $e) {
            if ($e->getCode() === 401) {
                Cache::forget($this->cacheTokenKey);
                Cache::forget($this->cacheTokenExpiredKey);
                return $this->ambilDataGunung($kodeGunung);
            }

            Log::warning('MAGMA API: gagal mengambil data, fallback ke cache/demo', [
                'kode' => $kodeGunung,
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            return $this->modeDemo($kodeGunung);
        } catch (\Throwable $e) {
            Log::error('MAGMA API: error tak terduga', [
                'kode' => $kodeGunung,
                'message' => $e->getMessage(),
            ]);
            return $this->modeDemo($kodeGunung);
        }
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

    protected function normalisasiRespons(array $data): array
    {
        return [
            'kode_gunung' => $data['kode_gunung'] ?? null,
            'nama_gunung' => $data['nama_gunung'] ?? null,
            'level_aktivitas' => $data['level_aktivitas'] ?? null,
            'status_teks' => $data['status_teks'] ?? null,
            'laporan_ringkas_asli' => $data['laporan_ringkas_asli'] ?? null,
            'rekomendasi_resmi' => $data['rekomendasi_resmi'] ?? null,
            'radius_rekomendasi_km' => $data['radius_rekomendasi_km'] ?? null,
            'waktu_data_magma' => $data['waktu_data_magma'] ?? null,
            'waktu_ambil_terakhir' => now()->toISOString(),
            'status_cache' => 'segarkan',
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

    public function buatPayloadPush(string $judul, string $isi, array $langganan, string $url = '/'): array
    {
        $vapidPublicKey = config('services.vapid.public_key');
        $vapidPrivateKey = config('services.vapid.private_key');
        $vapidSubject = config('services.vapid.subject', 'mailto:admin@example.com');

        $auth = [
            'VAPID' => [
                'subject' => $vapidSubject,
                'publicKey' => $vapidPublicKey,
                'privateKey' => $vapidPrivateKey,
            ],
        ];

        $webPush = new WebPush($auth);
        $payload = json_encode([
            'title' => $judul,
            'body' => $isi,
            'icon' => '/icon-192.png',
            'badge' => '/icon-192.png',
            'url' => $url,
            'data' => [
                'timestamp' => now()->toISOString(),
                'sumber' => 'MAGMA Indonesia, PVMBG',
            ],
        ]);

        $hasil = [];
        foreach ($langganan as $sub) {
            $subscription = Subscription::create([
                'endpoint' => $sub->endpoint_push,
                'keys' => [
                    'p256dh' => $sub->kunci_p256dh,
                    'auth' => $sub->kunci_auth,
                ],
            ]);

            $status = $webPush->sendNotification($subscription, $payload);
            $hasil[] = [
                'endpoint' => $sub->endpoint_push,
                'status_code' => $status->getStatusCode(),
                'berhasil' => $status->isSuccess(),
            ];
        }

        return $hasil;
    }
}
