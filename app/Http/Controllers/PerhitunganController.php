<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use App\Models\MatriksKeputusan;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerhitunganController extends Controller
{
    use RefreshesHasilPerhitungan;

    /**
     * Tampilkan perhitungan SAW mengikuti konsep Space: langkah 1
     * normalisasi (R), langkah 2 skor akhir (ranking), heatmap 10 besar,
     * dan grafik batang Top 10. Tabel panjang di-scroll di dalam kartu,
     * bukan dipanjangkan sampai bawah halaman.
     */
    public function index(): View
    {
        return view('perhitungan.index', $this->indexData());
    }

    /**
     * Data yang sama dipakai page Perhitungan dan page Ranking
     * (Ranking = view perhitungan yang sama, di-scroll ke ranking).
     *
     * Bentuk kanonis yang dibaca Blade (per baris: kode, nama, nilai[]):
     * - $matriksX / $matriks: nilai mentah per kriteria (urutan kriteria).
     * - $maks / $maxValues: nilai maks tiap kriteria (urutan kriteria).
     * - $matriksR / $ternormalisasi: nilai ternormalisasi (urutan kriteria).
     * - $preferensi / $ranking: baris ranking (id, kode, nama, jenis_usaha,
     *   skor/nilai, peringkat/rank, nilai_ternormalisasi), urut peringkat.
     * - $heatmap: 10 baris teratas (id, kode, nama, nilai[] ternormalisasi).
     * - $top10: 10 baris ranking teratas.
     */
    public function indexData(): array
    {
        $data = $this->refreshHasilPerhitungan();

        $kriterias = $data['kriterias'];
        $alternatifs = $data['alternatifs'];
        $normalized = $data['normalized'];
        $scores = $data['scores'];
        $rankingMap = $data['ranking'];
        $layakMap = $data['layak'];
        $maks = $data['maks'];

        // Matriks X (nilai mentah) dan matriks R (ternormalisasi).
        $nilai = MatriksKeputusan::all()->groupBy('alternatif_id');
        $matriksX = [];
        $matriksR = [];
        foreach ($alternatifs as $alt) {
            $grup = $nilai[$alt->id] ?? collect();
            $barisX = [];
            $barisR = [];
            foreach ($kriterias as $j => $kriteria) {
                $sel = $grup->firstWhere('kriteria_id', $kriteria->id);
                $barisX[] = (float) ($sel->nilai ?? 0);
                $barisR[] = $normalized[$alt->id][$j] ?? 0.0;
            }
            $matriksX[] = ['kode' => $alt->kode, 'nama' => $alt->nama, 'nilai' => $barisX];
            $matriksR[] = ['kode' => $alt->kode, 'nama' => $alt->nama, 'nilai' => $barisR];
        }

        // Nilai maks per kriteria (urutan kriteria).
        $maksList = array_values($maks);

        // Ranking kanonis, urut peringkat menaik.
        $ranking = $alternatifs
            ->sortBy(fn ($alt) => $rankingMap[$alt->id] ?? PHP_INT_MAX)
            ->values()
            ->map(function ($alt) use ($kriterias, $scores, $rankingMap, $layakMap, $normalized) {
                $ternormalisasi = [];
                foreach ($kriterias as $j => $kriteria) {
                    $ternormalisasi[$kriteria->kode] = $normalized[$alt->id][$j] ?? 0.0;
                }
                // Skor TAMPIL (4 desimal) dari trait — bukan skor mentah.
                $skor = $scores[$alt->id] ?? 0.0;
                $peringkat = $rankingMap[$alt->id] ?? null;

                return [
                    'id' => $alt->id,
                    'kode' => $alt->kode,
                    'nama' => $alt->nama,
                    'jenis_usaha' => $alt->jenis_usaha,
                    'skor' => $skor,
                    'nilai' => $skor,
                    'peringkat' => $peringkat,
                    'rank' => $peringkat,
                    'layak' => $layakMap[$alt->id] ?? false,
                    'nilai_ternormalisasi' => $ternormalisasi,
                ];
            })->all();

        // Heatmap: 10 UMKM TERATAS saja (nilai ternormalisasi per kriteria),
        // mengikuti konsep Space — ranking lengkap tetap ada di page Ranking.
        $heatmap = array_slice(array_map(function ($row) {
            return [
                'id' => $row['id'],
                'kode' => $row['kode'],
                'nama' => $row['nama'],
                'nilai' => array_values($row['nilai_ternormalisasi']),
            ];
        }, $ranking), 0, 10);

        $top10 = array_slice($ranking, 0, 10);

        // Data rincian per UMKM untuk panel detail inline di page ini
        // (sumber sama dengan page Detail: $data['kontribusi'] dari trait,
        // dihitung dari bobot AHP presisi penuh).
        $kontribusi = $data['kontribusi'];
        $rankingById = [];
        foreach ($ranking as $r) {
            $rankingById[$r['id']] = $r;
        }
        $detailData = [];
        foreach ($alternatifs as $alt) {
            $detailData[$alt->id] = [
                'kode' => $alt->kode,
                'nama' => $alt->nama,
                'jenis' => $alt->jenis_usaha,
                'marketplace' => is_array($alt->marketplace) && $alt->marketplace ? implode(', ', $alt->marketplace) : '-',
                'tanggal' => $alt->tanggal_daftar ? $alt->tanggal_daftar->format('d/m/Y') : '-',
                'peringkat' => $rankingById[$alt->id]['peringkat'] ?? null,
                'skor' => $rankingById[$alt->id]['skor'] ?? 0.0,
                'baris' => $kontribusi[$alt->id] ?? [],
            ];
        }

        return [
            'kriterias' => $kriterias,
            'alternatifs' => $alternatifs,
            'matriksX' => $matriksX,
            'matriks' => $matriksX,
            'maks' => $maksList,
            'maxValues' => $maksList,
            'matriksR' => $matriksR,
            'ternormalisasi' => $matriksR,
            'preferensi' => $ranking,
            'ranking' => $ranking,
            'heatmap' => $heatmap,
            'top10' => $top10,
            'detailData' => $detailData,
        ];
    }

    /**
     * Unduh ranking sebagai CSV (dipakai tombol di langkah 2).
     * Format mengikuti Space persis: header Peringkat;Kode;Nama UMKM;
     * Jenis Usaha;C1..C5;Skor Akhir, kolom C1..C5 berisi NILAI MENTAH
     * (bukan R), pemisah ';', nama file ranking-saw-umkm-binaan.csv.
     */
    public function exportCsv(): StreamedResponse
    {
        $data = $this->refreshHasilPerhitungan();

        $kriterias = $data['kriterias'];
        $alternatifs = $data['alternatifs'];
        $normalized = $data['normalized'];
        $scores = $data['scores'];
        $rankingMap = $data['ranking'];
        $layakMap = $data['layak'];

        $kodeKriteria = [];
        foreach ($kriterias as $k) {
            $kodeKriteria[] = $k->kode;
        }

        // Ranking kanonis, urut peringkat menaik (sama seperti index()).
        $ranking = $alternatifs
            ->sortBy(fn ($alt) => $rankingMap[$alt->id] ?? PHP_INT_MAX)
            ->values()
            ->map(function ($alt) use ($kriterias, $scores, $rankingMap, $layakMap, $normalized) {
                $ternormalisasi = [];
                foreach ($kriterias as $j => $kriteria) {
                    $ternormalisasi[$kriteria->kode] = $normalized[$alt->id][$j] ?? 0.0;
                }
                return [
                    'kode' => $alt->kode,
                    'nama' => $alt->nama,
                    'jenis_usaha' => $alt->jenis_usaha,
                    'skor' => $scores[$alt->id] ?? 0.0,
                    'peringkat' => $rankingMap[$alt->id] ?? null,
                    'layak' => $layakMap[$alt->id] ?? false,
                    'nilai_ternormalisasi' => $ternormalisasi,
                ];
            })->all();

        // Nilai mentah per UMKM (urutan kriteria), sama seperti index().
        $nilai = MatriksKeputusan::all()->groupBy('alternatif_id');
        $mentah = [];
        foreach ($alternatifs as $alt) {
            $grup = $nilai[$alt->id] ?? collect();
            $baris = [];
            foreach ($kriterias as $kriteria) {
                $sel = $grup->firstWhere('kriteria_id', $kriteria->id);
                $baris[] = (float) ($sel->nilai ?? 0);
            }
            $mentah[$alt->kode] = $baris;
        }

        return response()->streamDownload(function () use ($kodeKriteria, $mentah, $ranking) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $kepala = array_merge(
                ['Peringkat', 'Kode', 'Nama UMKM', 'Jenis Usaha'],
                $kodeKriteria,
                ['Skor Akhir']
            );
            fputcsv($out, $kepala, ';');
            foreach ($ranking as $row) {
                $baris = array_merge(
                    [$row['peringkat'], $row['kode'], $row['nama'], $row['jenis_usaha']],
                    $mentah[$row['kode']] ?? [],
                    [number_format($row['skor'], 4, ',', '.')]
                );
                fputcsv($out, $baris, ';');
            }
            fclose($out);
        }, 'ranking-saw-umkm-binaan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
