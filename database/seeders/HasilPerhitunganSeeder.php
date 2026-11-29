<?php

namespace Database\Seeders;

use App\Models\Alternatif;
use App\Models\HasilPerhitungan;
use Illuminate\Database\Seeder;

class HasilPerhitunganSeeder extends Seeder
{
    /**
     * Snapshot ranking SAW (60 baris) dari data.json.
     * Dipakai sebagai data awal; DashboardController menghitung ulang
     * dan me-refresh snapshot ini setiap kali dashboard dibuka.
     */
    public function run(): void
    {
        $ranking = [
            ['kode' => 'A19', 'skor' => 0.9269, 'peringkat' => 1],
            ['kode' => 'A1', 'skor' => 0.8538, 'peringkat' => 2],
            ['kode' => 'A56', 'skor' => 0.8452, 'peringkat' => 3],
            ['kode' => 'A16', 'skor' => 0.7966, 'peringkat' => 4],
            ['kode' => 'A27', 'skor' => 0.7792, 'peringkat' => 5],
            ['kode' => 'A53', 'skor' => 0.7785, 'peringkat' => 6],
            ['kode' => 'A38', 'skor' => 0.7706, 'peringkat' => 7],
            ['kode' => 'A10', 'skor' => 0.7662, 'peringkat' => 8],
            ['kode' => 'A49', 'skor' => 0.7568, 'peringkat' => 9],
            ['kode' => 'A51', 'skor' => 0.7408, 'peringkat' => 10],
            ['kode' => 'A14', 'skor' => 0.7365, 'peringkat' => 11],
            ['kode' => 'A57', 'skor' => 0.7314, 'peringkat' => 12],
            ['kode' => 'A8', 'skor' => 0.7141, 'peringkat' => 13],
            ['kode' => 'A2', 'skor' => 0.7133, 'peringkat' => 14],
            ['kode' => 'A60', 'skor' => 0.7017, 'peringkat' => 15],
            ['kode' => 'A18', 'skor' => 0.6808, 'peringkat' => 16],
            ['kode' => 'A15', 'skor' => 0.6604, 'peringkat' => 17],
            ['kode' => 'A58', 'skor' => 0.6575, 'peringkat' => 18],
            ['kode' => 'A20', 'skor' => 0.6494, 'peringkat' => 19],
            ['kode' => 'A43', 'skor' => 0.6481, 'peringkat' => 20],
            ['kode' => 'A5', 'skor' => 0.6438, 'peringkat' => 21],
            ['kode' => 'A29', 'skor' => 0.6271, 'peringkat' => 22],
            ['kode' => 'A35', 'skor' => 0.6250, 'peringkat' => 23],
            ['kode' => 'A42', 'skor' => 0.6235, 'peringkat' => 24],
            ['kode' => 'A39', 'skor' => 0.6213, 'peringkat' => 25],
            ['kode' => 'A22', 'skor' => 0.6192, 'peringkat' => 26],
            ['kode' => 'A28', 'skor' => 0.6054, 'peringkat' => 27],
            ['kode' => 'A33', 'skor' => 0.6054, 'peringkat' => 28],
            ['kode' => 'A34', 'skor' => 0.6054, 'peringkat' => 29],
            ['kode' => 'A48', 'skor' => 0.6054, 'peringkat' => 30],
            ['kode' => 'A54', 'skor' => 0.6054, 'peringkat' => 31],
            ['kode' => 'A52', 'skor' => 0.6010, 'peringkat' => 32],
            ['kode' => 'A3', 'skor' => 0.5967, 'peringkat' => 33],
            ['kode' => 'A4', 'skor' => 0.5858, 'peringkat' => 34],
            ['kode' => 'A6', 'skor' => 0.5843, 'peringkat' => 35],
            ['kode' => 'A11', 'skor' => 0.5713, 'peringkat' => 36],
            ['kode' => 'A23', 'skor' => 0.5670, 'peringkat' => 37],
            ['kode' => 'A24', 'skor' => 0.5504, 'peringkat' => 38],
            ['kode' => 'A17', 'skor' => 0.5489, 'peringkat' => 39],
            ['kode' => 'A50', 'skor' => 0.5476, 'peringkat' => 40],
            ['kode' => 'A59', 'skor' => 0.5308, 'peringkat' => 41],
            ['kode' => 'A41', 'skor' => 0.5164, 'peringkat' => 42],
            ['kode' => 'A47', 'skor' => 0.5062, 'peringkat' => 43],
            ['kode' => 'A55', 'skor' => 0.4924, 'peringkat' => 44],
            ['kode' => 'A37', 'skor' => 0.4837, 'peringkat' => 45],
            ['kode' => 'A21', 'skor' => 0.4822, 'peringkat' => 46],
            ['kode' => 'A9', 'skor' => 0.4779, 'peringkat' => 47],
            ['kode' => 'A30', 'skor' => 0.4512, 'peringkat' => 48],
            ['kode' => 'A46', 'skor' => 0.4346, 'peringkat' => 49],
            ['kode' => 'A45', 'skor' => 0.4273, 'peringkat' => 50],
            ['kode' => 'A36', 'skor' => 0.4063, 'peringkat' => 51],
            ['kode' => 'A25', 'skor' => 0.4033, 'peringkat' => 52],
            ['kode' => 'A7', 'skor' => 0.3781, 'peringkat' => 53],
            ['kode' => 'A12', 'skor' => 0.3692, 'peringkat' => 54],
            ['kode' => 'A31', 'skor' => 0.3665, 'peringkat' => 55],
            ['kode' => 'A40', 'skor' => 0.3649, 'peringkat' => 56],
            ['kode' => 'A26', 'skor' => 0.2751, 'peringkat' => 57],
            ['kode' => 'A32', 'skor' => 0.2519, 'peringkat' => 58],
            ['kode' => 'A13', 'skor' => 0.2129, 'peringkat' => 59],
            ['kode' => 'A44', 'skor' => 0.1405, 'peringkat' => 60],
        ];

        $alternatifs = Alternatif::pluck('id', 'kode');

        foreach ($ranking as $row) {
            HasilPerhitungan::updateOrCreate(
                ['alternatif_id' => $alternatifs[$row['kode']]],
                ['skor' => $row['skor'], 'peringkat' => $row['peringkat']]
            );
        }
    }
}
