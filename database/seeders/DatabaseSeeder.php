<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi database dengan data kanonis (data.json).
     * Urutan penting: kriteria dulu (dipakai matriks & AHP),
     * lalu alternatif, matriks, perbandingan AHP, terakhir ranking.
     */
    public function run(): void
    {
        $this->call([
            PeriodeSeeder::class,
            UserSeeder::class,
            KriteriaSeeder::class,
            AlternatifSeeder::class,
            MatriksSeeder::class,
            AhpSeeder::class,
            HasilPerhitunganSeeder::class,
        ]);
    }
}
