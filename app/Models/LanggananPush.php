<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class LanggananPush extends Model
{
    use HasFactory;

    protected $table = 'langganan_push';

    protected $fillable = [
        'endpoint_push',
        'endpoint_push_hash',
        'kunci_p256dh',
        'kunci_auth',
        'kabupaten_saat_ini',
        'kabupaten_rumah',
        'latitude_terakhir',
        'longitude_terakhir',
        'waktu_lokasi_terakhir',
        'aktif',
    ];

    protected $casts = [
        'latitude_terakhir' => 'decimal:7',
        'longitude_terakhir' => 'decimal:7',
        'waktu_lokasi_terakhir' => 'datetime',
        'aktif' => 'boolean',
    ];

    protected function lokasiTerakhir(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->latitude_terakhir || !$this->longitude_terakhir) {
                    return null;
                }
                return [
                    'latitude' => (float) $this->latitude_terakhir,
                    'longitude' => (float) $this->longitude_terakhir,
                    'waktu' => $this->waktu_lokasi_terakhir?->toISOString(),
                ];
            }
        );
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function scopeDiWilayah($query, string $kabupaten)
    {
        return $query->where(function ($q) use ($kabupaten) {
            $q->where('kabupaten_saat_ini', $kabupaten)
              ->orWhere('kabupaten_rumah', $kabupaten);
        })->where('aktif', true);
    }
}
