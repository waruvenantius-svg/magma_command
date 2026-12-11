<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TitikKumpul extends Model
{
    use HasFactory;

    protected $table = 'titik_kumpul';

    protected $fillable = [
        'gunung_api_id',
        'nama_lokasi',
        'desa_kecamatan',
        'kabupaten',
        'jenis_lokasi',
        'kapasitas_estimasi',
        'latitude',
        'longitude',
        'keterangan_akses',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'kapasitas_estimasi' => 'integer',
    ];

    public function gunung(): BelongsTo
    {
        return $this->belongsTo(GunungApi::class, 'gunung_api_id');
    }

    public function jarakKe(float $lat, float $lng): float
    {
        $R = 6371;
        $dLat = deg2rad($lat - $this->latitude);
        $dLng = deg2rad($lng - $this->longitude);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($this->latitude)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($R * $c, 2);
    }
}
