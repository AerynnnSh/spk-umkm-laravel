<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPeriode;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model
{
    use BelongsToPeriode, LogsActivity;

    public function fiturLog(): string
    {
        return 'Alternatif';
    }

    public function labelLog(): string
    {
        return 'UMKM '.$this->kode.' ('.$this->nama.')';
    }

    public function labelAtributLog(): array
    {
        return [
            'kode' => 'Kode',
            'nama' => 'Nama',
            'jenis_usaha' => 'Jenis usaha',
            'marketplace' => 'Marketplace',
            'tanggal_daftar' => 'Tanggal daftar',
            'legalitas' => 'Legalitas',
            'jumlah_karyawan' => 'Jumlah karyawan',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'rantai_usaha' => 'Rantai usaha',
            'nasabah_simpanan' => 'Nasabah simpanan',
            'nasabah_pinjaman' => 'Nasabah pinjaman',
        ];
    }

    protected $fillable = [
        'periode_id',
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
