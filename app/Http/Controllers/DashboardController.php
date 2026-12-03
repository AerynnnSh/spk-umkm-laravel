<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use RefreshesHasilPerhitungan;

    public function index(): View
    {
        $data = $this->refreshHasilPerhitungan();

        $kriterias = $data['kriterias'];
        $alternatifs = $data['alternatifs'];
        // Skor TAMPIL (4 desimal) dari trait — bukan skor mentah.
        $scores = $data['scores'];
        $rankingMap = $data['ranking'];
        $layakMap = $data['layak'];
        // Nilai r TAMPIL (4 desimal) dari trait.
        $normalized = $data['normalized'];

        // Ranking kanonis: daftar baris (id, kode, nama, jenis_usaha,
        // skor/nilai, peringkat/rank, nilai_ternormalisasi), urut peringkat.
        $ranking = $alternatifs
            ->sortBy(fn ($alt) => $rankingMap[$alt->id] ?? PHP_INT_MAX)
            ->values()
            ->map(function ($alt) use ($kriterias, $scores, $rankingMap, $layakMap, $normalized) {
                $ternormalisasi = [];
                foreach ($kriterias as $j => $kriteria) {
                    $ternormalisasi[$kriteria->kode] = $normalized[$alt->id][$j] ?? 0.0;
                }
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

        $rank1 = $ranking[0] ?? null;
        $top3 = array_slice($ranking, 0, 3);
        $top5 = array_slice($ranking, 0, 5);

        // Data rincian per UMKM untuk kartu detail inline di dashboard
        // (pola sama seperti PerhitunganController::indexData: kontribusi
        // tampil per kriteria dari trait, dihitung dari bobot AHP presisi penuh).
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

        // KPI. Rata-rata dihitung dari SKOR TAMPIL (0,5803; dari skor
        // mentah pun 0,5803 pada data kanonis).
        $totalUmkm = count($ranking);
        $rataSaw = $totalUmkm > 0 ? round(array_sum($scores) / $totalUmkm, 4) : 0.0;
        $jumlahLayak = count(array_filter($layakMap));

        // Kriteria dominan = bobot terbesar. Bila ada yang imbang
        // (C1 dan C3 sama-sama 0,3390 di data kanonis), tampilkan
        // SEMUA kriteria yang imbang (ikut Space: "C1 Legalitas usaha
        // · C3 Pemasaran digital").
        $nilaiMaks = $kriterias->max(fn ($k) => (float) $k->bobot);
        $dominan = $kriterias->filter(fn ($k) => abs((float) $k->bobot - $nilaiMaks) < 0.00005)
            ->map(fn ($k) => $k->kode.' '.$k->nama)->values()->all();
        $kpi = [
            'total_umkm' => $totalUmkm,
            'rata_saw' => $rataSaw,
            'layak' => $jumlahLayak,
            'bobot_dominan' => [
                'nama' => $dominan !== [] ? implode(' · ', $dominan) : '-',
                'nilai' => $nilaiMaks,
            ],
        ];

        // Komposisi per jenis usaha (jenis => jumlah).
        $komposisi = $alternatifs->groupBy('jenis_usaha')
            ->map(fn ($grup) => $grup->count())
            ->sortDesc()
            ->all();

        return view('dashboard', [
            'kpi' => $kpi,
            'rank1' => $rank1,
            'top3' => $top3,
            'top5' => $top5,
            'ranking' => $ranking,
            'detailData' => $detailData,
            'kriterias' => $kriterias,
            'maks' => $data['maks'],
            'komposisi' => $komposisi,
        ]);
    }
}
