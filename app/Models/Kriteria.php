<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'skala_penilaian',
        'jenis',
        'bobot',
        'sumber_data',
        'alasan',
    ];

    protected $casts = [
        'bobot' => 'decimal:4',
    ];

    public function matriksKeputusan(): HasMany
    {
        return $this->hasMany(MatriksKeputusan::class);
    }

    public function perbandinganA(): HasMany
    {
        return $this->hasMany(PerbandinganAhp::class, 'kriteria_a_id');
    }

    public function perbandinganB(): HasMany
    {
        return $this->hasMany(PerbandinganAhp::class, 'kriteria_b_id');
    }
}
