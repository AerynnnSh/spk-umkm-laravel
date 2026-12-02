<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPeriode;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    use BelongsToPeriode, LogsActivity;

    public function fiturLog(): string
    {
        return 'Kriteria';
    }

    public function labelLog(): string
    {
        return 'Kriteria '.$this->kode.' ('.$this->nama.')';
    }

    public function labelAtributLog(): array
    {
        return [
            'kode' => 'Kode',
            'nama' => 'Nama',
            'skala_penilaian' => 'Skala penilaian',
            'jenis' => 'Jenis',
            'bobot' => 'Bobot',
            'sumber_data' => 'Sumber data',
            'alasan' => 'Alasan',
        ];
    }

    protected $fillable = [
        'periode_id',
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
