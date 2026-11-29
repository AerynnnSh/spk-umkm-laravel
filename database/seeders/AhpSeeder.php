<?php

namespace Database\Seeders;

use App\Models\Kriteria;
use App\Models\PerbandinganAhp;
use Illuminate\Database\Seeder;

class AhpSeeder extends Seeder
{
    /**
     * Matriks perbandingan AHP 5x5 (25 baris) dari data.json.
     * Nilai pecahan disimpan apa adanya (mis. 1/3 = 0,3333).
     * Bobot hasil AHP disimpan di KriteriaSeeder.
     */
    public function run(): void
    {
        $pairwise = [
            [1.0000, 3.0000, 1.0000, 3.0000, 5.0000],
            [0.3333, 1.0000, 0.3333, 0.3333, 1.0000],
            [1.0000, 3.0000, 1.0000, 3.0000, 5.0000],
            [0.3333, 3.0000, 0.3333, 1.0000, 3.0000],
            [0.2000, 1.0000, 0.2000, 0.3333, 1.0000],
        ];

        $kriterias = Kriteria::orderBy('kode')->pluck('id', 'kode');

        foreach ($pairwise as $i => $baris) {
            foreach ($baris as $j => $v) {
                PerbandinganAhp::updateOrCreate(
                    [
                        'kriteria_a_id' => $kriterias['C' . ($i + 1)],
                        'kriteria_b_id' => $kriterias['C' . ($j + 1)],
                    ],
                    ['nilai' => $v]
                );
            }
        }
    }
}
