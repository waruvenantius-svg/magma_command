<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogApiMagma extends Model
{
    use HasFactory;

    protected $table = 'log_api_magma';

    protected $fillable = [
        'gunung_api_id',
        'endpoint',
        'respons_json',
        'sumber_data',
        'waktu_data_magma',
        'waktu_ambil',
    ];

    protected $casts = [
        'waktu_data_magma' => 'datetime',
        'waktu_ambil' => 'datetime',
    ];

    public function gunung(): BelongsTo
    {
        return $this->belongsTo(GunungApi::class, 'gunung_api_id');
    }
}
