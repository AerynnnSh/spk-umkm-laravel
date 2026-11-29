<?php

namespace Database\Seeders;

use App\Models\Kriteria;
use Illuminate\Database\Seeder;

class KriteriaSeeder extends Seeder
{
    /**
     * 5 kriteria dari data kanonis (data.json). Bobot awal = hasil AHP.
     */
    public function run(): void
    {
        $data = [
            [
                'kode' => 'C1',
                'nama' => 'Legalitas usaha',
                'skala_penilaian' => '1 = belum ada · 2 = izin usaha / NPWP · 3 = PIRT (IRT) · 4 = Halal',
                'jenis' => 'benefit',
                'bobot' => 0.3390,
                'sumber_data' => 'LEGALITAS USAHA',
                'alasan' => 'Makin kuat legalitas, makin siap usaha dikembangkan',
            ],
            [
                'kode' => 'C2',
                'nama' => 'Jumlah karyawan',
                'skala_penilaian' => 'Angka asli (orang)',
                'jenis' => 'benefit',
                'bobot' => 0.0867,
                'sumber_data' => 'JUMLAH KARYAWAN',
                'alasan' => 'Menggambarkan skala usaha dan serapan tenaga kerja',
            ],
            [
                'kode' => 'C3',
                'nama' => 'Pemasaran digital',
                'skala_penilaian' => '0–3 = jumlah kanal yang dimiliki (Facebook, Instagram, marketplace bernama)',
                'jenis' => 'benefit',
                'bobot' => 0.3390,
                'sumber_data' => 'FACEBOOK, INSTAGRAM, MARKETPLACE',
                'alasan' => 'Makin banyak kanal, makin luas jangkauan pemasaran online',
            ],
            [
                'kode' => 'C4',
                'nama' => 'Rantai usaha',
                'skala_penilaian' => '1 = reseller / lainnya · 2 = supplier · 3 = produksi',
                'jenis' => 'benefit',
                'bobot' => 0.1671,
                'sumber_data' => 'RANTAI USAHA',
                'alasan' => 'Usaha yang memproduksi sendiri punya nilai tambah lebih besar untuk dibina',
            ],
            [
                'kode' => 'C5',
                'nama' => 'Status nasabah BRI',
                'skala_penilaian' => '0–2 = jumlah status nasabah BRI (simpanan, pinjaman)',
                'jenis' => 'benefit',
                'bobot' => 0.0681,
                'sumber_data' => 'NASABAH SIMPANAN, NASABAH PINJAMAN',
                'alasan' => 'Nasabah BRI lebih mudah dijangkau program dan layanan pembina',
            ],
        ];

        foreach ($data as $row) {
            Kriteria::updateOrCreate(['kode' => $row['kode']], $row);
        }
    }
}
