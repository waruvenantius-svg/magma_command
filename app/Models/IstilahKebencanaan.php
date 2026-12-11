<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IstilahKebencanaan extends Model
{
    use HasFactory;

    protected $table = 'istilah_kebencanaan';

    protected $fillable = [
        'istilah',
        'kategori',
        'arti_sederhana',
        'contoh_tindakan',
    ];

    public function scopeKategori($query, string $kategori)
    {
        return $query->where('kategori', $kategori);
    }
}
