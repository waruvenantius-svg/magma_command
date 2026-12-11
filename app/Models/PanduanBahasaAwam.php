<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanduanBahasaAwam extends Model
{
    use HasFactory;

    protected $table = 'panduan_bahasa_awam';

    protected $fillable = [
        'gunung_api_id',
        'level_aktivitas',
        'judul_awam',
        'penjelasan_sederhana',
        'potensi_bahaya_awam',
        'checklist_kesiapsiagaan_json',
    ];

    protected $casts = [
        'checklist_kesiapsiagaan_json' => 'array',
    ];

    public function gunung(): BelongsTo
    {
        return $this->belongsTo(GunungApi::class, 'gunung_api_id');
    }

    public function getChecklistArray(): array
    {
        return is_array($this->checklist_kesiapsiagaan_json)
            ? $this->checklist_kesiapsiagaan_json
            : json_decode($this->checklist_kesiapsiagaan_json ?? '[]', true) ?? [];
    }
}
