<?php

namespace Database\Seeders;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\MatriksKeputusan;
use Illuminate\Database\Seeder;

class MatriksSeeder extends Seeder
{
    /**
     * 300 baris matriks keputusan (60 UMKM x 5 kriteria) dari data.json.
     * Nilai ditulis apa adanya dari data kanonis, bukan dihitung ulang,
     * agar seeder cocok dengan Excel yang sudah terverifikasi.
     */
    public function run(): void
    {
        $matrix = [
            'A1' => [4, 2, 3, 3, 0],
            'A2' => [4, 6, 1, 3, 2],
            'A3' => [2, 0, 2, 3, 1],
            'A4' => [3, 4, 1, 3, 1],
            'A5' => [2, 3, 2, 3, 2],
            'A6' => [2, 5, 2, 3, 0],
            'A7' => [3, 0, 0, 1, 2],
            'A8' => [2, 1, 3, 3, 1],
            'A9' => [1, 0, 2, 3, 0],
            'A10' => [4, 0, 2, 3, 1],
            'A11' => [2, 2, 2, 3, 0],
            'A12' => [1, 1, 1, 3, 0],
            'A13' => [1, 1, 0, 1, 2],
            'A14' => [4, 1, 2, 3, 0],
            'A15' => [3, 3, 2, 3, 0],
            'A16' => [4, 7, 2, 3, 1],
            'A17' => [4, 2, 0, 3, 1],
            'A18' => [4, 1, 2, 2, 0],
            'A19' => [4, 11, 3, 3, 1],
            'A20' => [2, 20, 2, 3, 0],
            'A21' => [1, 1, 2, 3, 0],
            'A22' => [4, 0, 1, 3, 0],
            'A23' => [2, 1, 2, 3, 0],
            'A24' => [1, 1, 2, 3, 2],
            'A25' => [1, 1, 1, 3, 1],
            'A26' => [1, 5, 1, 1, 0],
            'A27' => [4, 3, 2, 3, 1],
            'A28' => [2, 2, 2, 3, 1],
            'A29' => [2, 12, 2, 2, 2],
            'A30' => [2, 0, 2, 1, 0],
            'A31' => [1, 0, 2, 1, 0],
            'A32' => [1, 0, 0, 3, 0],
            'A33' => [2, 2, 2, 3, 1],
            'A34' => [2, 2, 2, 3, 1],
            'A35' => [1, 0, 3, 3, 1],
            'A36' => [2, 0, 1, 1, 2],
            'A37' => [2, 0, 1, 3, 1],
            'A38' => [4, 1, 2, 3, 1],
            'A39' => [1, 7, 3, 3, 0],
            'A40' => [1, 0, 1, 3, 0],
            'A41' => [4, 2, 1, 1, 0],
            'A42' => [4, 1, 1, 3, 0],
            'A43' => [2, 4, 2, 3, 2],
            'A44' => [1, 0, 0, 1, 0],
            'A45' => [3, 1, 1, 1, 0],
            'A46' => [1, 0, 2, 1, 2],
            'A47' => [4, 0, 0, 3, 0],
            'A48' => [2, 2, 2, 3, 1],
            'A49' => [2, 3, 3, 3, 2],
            'A50' => [1, 0, 3, 1, 2],
            'A51' => [4, 2, 2, 3, 0],
            'A52' => [2, 1, 2, 3, 1],
            'A53' => [2, 8, 3, 3, 2],
            'A54' => [2, 2, 2, 3, 1],
            'A55' => [2, 2, 1, 3, 1],
            'A56' => [4, 0, 3, 3, 0],
            'A57' => [2, 5, 3, 3, 1],
            'A58' => [4, 1, 1, 3, 1],
            'A59' => [2, 3, 1, 3, 2],
            'A60' => [2, 6, 3, 3, 0],
        ];

        $kriterias = Kriteria::orderBy('kode')->pluck('id', 'kode');
        $alternatifs = Alternatif::pluck('id', 'kode');

        foreach ($matrix as $kodeAlt => $nilai) {
            foreach ($nilai as $i => $v) {
                MatriksKeputusan::updateOrCreate(
                    [
                        'alternatif_id' => $alternatifs[$kodeAlt],
                        'kriteria_id' => $kriterias['C' . ($i + 1)],
                    ],
                    ['nilai' => $v]
                );
            }
        }
    }
}
