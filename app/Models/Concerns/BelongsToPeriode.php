<?php

namespace App\Models\Concerns;

use App\Models\Periode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Semua tabel domain SPK (kriteria, alternatif, matriks keputusan,
 * perbandingan AHP, hasil perhitungan) dimiliki oleh satu periode.
 *
 * Trait ini memasang:
 * - Global scope: semua query otomatis hanya membaca data PERIODE
 *   AKTIF. Semua halaman lama (Dashboard, Kriteria, Alternatif,
 *   Matriks, AHP, Perhitungan, Ranking) tidak perlu diubah — begitu
 *   periode aktif diganti, seluruh aplikasi menampilkan data periode
 *   itu. Untuk membaca periode lain (halaman Riwayat), pakai
 *   `Model::withoutGlobalScopes()`.
 * - Hook creating: baris baru otomatis mendapat periode aktif bila
 *   periode_id belum diisi (dipakai seeder + semua form).
 *
 * Pengaman: bila tabel `periodes` belum ada (migrasi belum jalan)
 * atau belum ada periode aktif, scope tidak memfilter apa-apa,
 * supaya migrate --seed dan instalasi lama tidak gagal.
 */
trait BelongsToPeriode
{
    public static function bootBelongsToPeriode(): void
    {
        static::addGlobalScope('periode_aktif', function (Builder $query) {
            $id = static::idPeriodeAktif();
            if ($id !== null) {
                $query->where($query->getModel()->getTable().'.periode_id', $id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->periode_id)) {
                $model->periode_id = static::idPeriodeAktif();
            }
        });
    }

    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }

    protected static function idPeriodeAktif(): ?int
    {
        static $adaTabel = null;
        static $idAktif = null;
        static $sudahDicek = false;

        if ($adaTabel === null) {
            try {
                $adaTabel = Schema::hasTable('periodes');
            } catch (\Throwable) {
                $adaTabel = false;
            }
        }

        if (! $adaTabel) {
            return null;
        }

        // Periode aktif di-cache per request; diganti periode aktif
        // berarti request baru, jadi cache ini aman.
        if (! $sudahDicek) {
            $sudahDicek = true;
            try {
                $idAktif = Periode::idAktif();
            } catch (\Throwable) {
                $idAktif = null;
            }
        }

        return $idAktif;
    }
}
