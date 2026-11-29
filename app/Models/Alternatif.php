<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'jenis_usaha',
        'marketplace',
        'tanggal_daftar',
        'legalitas',
        'jumlah_karyawan',
        'facebook',
        'instagram',
        'rantai_usaha',
        'nasabah_simpanan',
        'nasabah_pinjaman',
    ];

    protected $casts = [
        'marketplace' => 'array',
        'tanggal_daftar' => 'date',
        'facebook' => 'boolean',
        'instagram' => 'boolean',
    ];

    public function matriksKeputusan(): HasMany
    {
        return $this->hasMany(MatriksKeputusan::class);
    }

    public function hasilPerhitungan(): HasMany
    {
        return $this->hasMany(HasilPerhitungan::class);
    }
}
