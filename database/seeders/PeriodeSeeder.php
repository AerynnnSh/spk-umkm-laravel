<?php

namespace Database\Seeders;

use App\Models\Periode;
use Illuminate\Database\Seeder;

class PeriodeSeeder extends Seeder
{
    /**
     * Periode awal: 2026 (data kanonis berisi pendaftar 2025–2026).
     * firstOrCreate supaya aman dijalankan ulang — dan supaya tidak
     * bentrok dengan periode yang sudah dibuat migrasi backfill pada
     * database lama (migrasi 2026_12_02 sudah membuat Periode 2026).
     *
     * PENTING: seeder ini HARUS jalan pertama di DatabaseSeeder,
     * karena semua seeder lain mengisi data ke periode aktif lewat
     * hook BelongsToPeriode.
     */
    public function run(): void
    {
        $periode = Periode::firstOrCreate(
            ['tahun' => 2026],
            ['nama' => 'Periode 2026', 'aktif' => true]
        );

        if (! $periode->aktif && Periode::where('aktif', true)->count() === 0) {
            $periode->aktifkan();
        }
    }
}
