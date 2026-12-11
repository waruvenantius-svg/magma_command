<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class GunungApi extends Model
{
    use HasFactory;

    protected $table = 'gunung_api';

    protected $fillable = [
        'kode_gunung',
        'nama_gunung',
        'provinsi',
        'kabupaten',
        'latitude',
        'longitude',
        'level_aktivitas',
        'status_teks',
        'laporan_ringkas_asli',
        'rekomendasi_resmi',
        'radius_rekomendasi_km',
        'waktu_data_magma',
        'waktu_ambil_terakhir',
        'status_cache',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'radius_rekomendasi_km' => 'decimal:2',
        'waktu_data_magma' => 'datetime',
        'waktu_ambil_terakhir' => 'datetime',
    ];

    public function panduanAwam(): HasMany
    {
        return $this->hasMany(PanduanBahasaAwam::class, 'gunung_api_id');
    }

    public function titikKumpul(): HasMany
    {
        return $this->hasMany(TitikKumpul::class, 'gunung_api_id');
    }

    public function logApi(): HasMany
    {
        return $this->hasMany(LogApiMagma::class, 'gunung_api_id');
    }

    public function panduanAktif(string $levelAktivitas): ?PanduanBahasaAwam
    {
        return $this->panduanAwam()
            ->where('level_aktivitas', $levelAktivitas)
            ->first();
    }

    public function jarakKe(float $lat, float $lng): float
    {
        return $this->hitungHaversine($this->latitude, $this->longitude, $lat, $lng);
    }

    protected function hitungHaversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($R * $c, 2);
    }

    public function isKadaluarsa(int $detikMaksimum = 3600): bool
    {
        if (!$this->waktu_data_magma) {
            return true;
        }
        return Carbon::parse($this->waktu_data_magma)->diffInSeconds(now()) > $detikMaksimum;
    }
}
