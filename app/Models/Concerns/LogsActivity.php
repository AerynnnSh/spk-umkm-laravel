<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Catat otomatis tambah / ubah / hapus satu baris model ke
 * activity_logs. Dipakai Kriteria, Alternatif, User, dan Periode.
 *
 * TIDAK dipakai MatriksKeputusan dan PerbandinganAhp: keduanya
 * disimpan borongan (300 sel matriks, 25 sel AHP per simpan) —
 * dicatat satu ringkasan per aksi dari controller-nya, bukan satu
 * baris log per sel.
 *
 * Model yang memakai trait ini wajib menyediakan:
 * - fiturLog(): string — nama fitur, mis. 'Kriteria'
 * - labelLog(): string — nama barisnya, mis. 'Kriteria C1 (Legalitas usaha)'
 * - labelAtributLog(): array — peta atribut => label tampil,
 *   mis. ['bobot' => 'Bobot']; kosong = nama atribut apa adanya
 * - atributLogDikecualikan(): array — atribut yang tidak dicatat
 *   (bawaan: id, periode_id, created_at, updated_at)
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            ActivityLog::catat(
                'tambah',
                $model->fiturLog(),
                'Menambah '.$model->labelLog(),
                $model->atributLogUntukCatatan(),
            );
        });

        static::updated(function ($model) {
            $berubah = $model->perubahanLog();
            if ($berubah === []) {
                return;
            }

            ActivityLog::catat(
                'ubah',
                $model->fiturLog(),
                'Mengubah '.$model->labelLog().': '.$model->ringkasanPerubahan($berubah),
                $berubah,
            );
        });

        static::deleted(function ($model) {
            ActivityLog::catat(
                'hapus',
                $model->fiturLog(),
                'Menghapus '.$model->labelLog(),
                $model->atributLogUntukCatatan(true),
            );
        });
    }

    /**
     * Perubahan pada simpan terakhir: {label: [lama, baru]}.
     * Kosong bila tidak ada atribut yang benar-benar berubah.
     */
    public function perubahanLog(): array
    {
        $berubah = [];
        $label = $this->labelAtributLog();

        foreach ($this->getChanges() as $atribut => $baru) {
            if (in_array($atribut, $this->atributLogDikecualikan(), true)) {
                continue;
            }
            $lama = $this->getOriginal($atribut);
            if ((string) $lama === (string) $baru) {
                continue;
            }
            $berubah[$label[$atribut] ?? $atribut] = [$lama, $baru];
        }

        return $berubah;
    }

    /**
     * Ringkasan perubahan untuk kolom deskripsi: maksimal 3 field,
     * sisanya diringkas ("+2 perubahan lain").
     */
    public function ringkasanPerubahan(array $berubah): string
    {
        $bagian = [];
        $i = 0;
        foreach ($berubah as $field => [$lama, $baru]) {
            if ($i >= 3) {
                break;
            }
            $bagian[] = $field.' '.ActivityLog::formatNilai($lama).' → '.ActivityLog::formatNilai($baru);
            $i++;
        }
        $sisa = count($berubah) - $i;
        if ($sisa > 0) {
            $bagian[] = '+'.$sisa.' perubahan lain';
        }

        return implode('; ', $bagian);
    }

    /**
     * Semua atribut yang dicatat, sebagai {label: [lama, baru]}.
     * Untuk tambah: lama = null. Untuk hapus: baru = null.
     */
    public function atributLogUntukCatatan(bool $hapus = false): array
    {
        $hasil = [];
        $label = $this->labelAtributLog();

        foreach ($this->getAttributes() as $atribut => $nilai) {
            if (in_array($atribut, $this->atributLogDikecualikan(), true)) {
                continue;
            }
            $hasil[$label[$atribut] ?? $atribut] = $hapus ? [$nilai, null] : [null, $nilai];
        }

        return $hasil;
    }

    public function labelAtributLog(): array
    {
        return [];
    }

    public function atributLogDikecualikan(): array
    {
        return ['id', 'periode_id', 'created_at', 'updated_at'];
    }
}
