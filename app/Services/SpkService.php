<?php

namespace App\Services;

/**
 * Logika murni SPK (AHP + SAW).
 *
 * Tidak ada dependensi ke database atau HTTP: semua input berupa array
 * PHP biasa, sehingga mudah diuji dan dipakai ulang oleh controller
 * maupun seeder.
 */
class SpkService
{
    /**
     * Ambang kelayakan: skor SAW >= 0,70 dianggap Layak.
     */
    public const AMBANG_LAYAK = 0.70;

    /**
     * Tabel Random Index (RI) Saaty untuk n = 1..10.
     *
     * @var array<int, float>
     */
    public const RI = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49,
    ];

    /**
     * Presisi tampil: semua angka yang dikirim ke Blade dibulatkan
     * ke 4 desimal (kecuali nilai mentah X / maks yang memang bulat).
     */
    public const PRESISI_TAMPIL = 4;

    /**
     * Toleransi kanonikalisasi Saaty: bila 1/nilai berjarak <= 0,001
     * dari bilangan bulat 1-9, nilai itu dianggap pembulatan 4 desimal
     * dari 1/bulat tersebut (mis. 0,3333 = 1/3).
     */
    public const TOLERANSI_KANONIK = 0.001;

    /**
     * Bulatkan satu angka untuk tampil (4 desimal).
     */
    public static function bulatkan(float $nilai): float
    {
        return round($nilai, self::PRESISI_TAMPIL);
    }

    /**
     * Bulatkan tiap sel matriks untuk tampil (4 desimal).
     *
     * @param  array<int, array<int, float>>  $matriks
     * @return array<int, array<int, float>>
     */
    public static function bulatkanMatriks(array $matriks): array
    {
        $hasil = [];
        foreach ($matriks as $i => $baris) {
            foreach ($baris as $j => $nilai) {
                $hasil[$i][$j] = self::bulatkan((float) $nilai);
            }
        }

        return $hasil;
    }

    /**
     * Kanonikalisasi satu nilai skala Saaty.
     *
     * Nilai tersimpan memakai decimal(10,4), jadi pecahan 1/3 tersimpan
     * sebagai 0,3333. Bila nilai < 1 dan kebalikannya dekat dengan
     * bilangan bulat 1-9 (selisih <= 0,001), kembalikan pecahan eksak
     * 1/bulat itu (mis. 0,3333 -> 1/3). Bila nilai >= 1 dan dekat
     * dengan bilangan bulat (mis. 3,0003), kembalikan bilangan bulatnya.
     * Nilai lain (mis. 2,5) dikembalikan apa adanya.
     */
    public static function kanonikNilaiSaaty(float $nilai): float
    {
        if ($nilai <= 0) {
            return $nilai;
        }

        if ($nilai < 1) {
            $balik = 1.0 / $nilai;
            $bulat = round($balik);
            if ($bulat >= 1 && $bulat <= 9 && abs($balik - $bulat) <= self::TOLERANSI_KANONIK) {
                return 1.0 / $bulat;
            }

            return $nilai;
        }

        $bulat = round($nilai);
        if ($bulat >= 1 && $bulat <= 9 && abs($nilai - $bulat) <= self::TOLERANSI_KANONIK) {
            return (float) $bulat;
        }

        return $nilai;
    }

    /**
     * Bangun matriks perbandingan penuh dari segitiga atas.
     *
     * Hanya sel segitiga atas ($atas[$i][$j], $i < $j) yang dibaca;
     * diagonal = 1; segitiga bawah = kebalikan EKSAK dari nilai
     * kanonik atas (1/3 tetap 0,3333..., bukan 0,3333), sehingga
     * 1/(1/3) = 3,0000 — bukan 1/0,3333 = 3,0003.
     *
     * @param  array<int, array<int, float>>  $atas  Matriks n x n (sel bawah/diagonal diabaikan).
     * @return array<int, array<int, float>>
     */
    public static function bangunMatriksKanonik(array $atas): array
    {
        $n = count($atas);
        $pairwise = [];
        for ($i = 0; $i < $n; $i++) {
            $pairwise[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                if ($i === $j) {
                    $pairwise[$i][$j] = 1.0;
                } elseif ($i < $j) {
                    $pairwise[$i][$j] = self::kanonikNilaiSaaty((float) ($atas[$i][$j] ?? 1));
                } else {
                    $pairwise[$i][$j] = 1.0 / self::kanonikNilaiSaaty((float) ($atas[$j][$i] ?? 1));
                }
            }
        }

        return $pairwise;
    }

    /**
     * Kontribusi tampil SAW untuk satu alternatif.
     *
     * Tiap kontribusi dibulatkan dulu ke 4 desimal; skor tampil =
     * round(jumlah kontribusi MENTAH, 4) — SATU sumber kebenaran untuk
     * skor yang tampil di Dashboard, Perhitungan, Ranking, dan detail
     * UMKM. Jumlah kontribusi tampil bisa selisih 0,0001 dari skor
     * tampil (mis. A56: 0,8451 vs 0,8452) karena bobot presisi penuh
     * (0,3390118... di balik angka tampil 0,3390) — residu pembulatan,
     * bukan salah hitung.
     *
     * @param  array<int, float>  $ternormalisasi  Nilai r per kriteria (mentah).
     * @param  array<int, float>  $weights         Bobot presisi penuh per kriteria.
     * @return array{kontribusi: array<int, float>, total: float}
     */
    public function kontribusiTampil(array $ternormalisasi, array $weights): array
    {
        $kontribusi = [];
        $totalMentah = 0.0;
        foreach ($ternormalisasi as $j => $r) {
            $c = ($weights[$j] ?? 0.0) * (float) $r;
            $totalMentah += $c;
            $kontribusi[$j] = self::bulatkan($c);
        }

        return ['kontribusi' => $kontribusi, 'total' => self::bulatkan($totalMentah)];
    }

    /**
     * Hitung bobot AHP dari matriks perbandingan berpasangan.
     *
     * @param  array<int, array<int, float>>  $pairwise  Matriks n x n, diagonal 1,
     *                                                   a[j][i] = 1 / a[i][j].
     * @return array{weights: array<int, float>, lambda_max: float, ci: float, ri: float, cr: float, konsisten: bool}
     */
    public function hitungBobotAHP(array $pairwise): array
    {
        $n = count($pairwise);

        if ($n === 0) {
            return [
                'weights' => [],
                'lambda_max' => 0.0,
                'ci' => 0.0,
                'ri' => 0.0,
                'cr' => 0.0,
                'konsisten' => false,
            ];
        }

        // 1. Jumlah tiap kolom.
        $jumlahKolom = array_fill(0, $n, 0.0);
        foreach ($pairwise as $baris) {
            foreach ($baris as $j => $nilai) {
                $jumlahKolom[$j] += (float) $nilai;
            }
        }

        // 2. Normalisasi kolom, lalu bobot = rata-rata tiap baris.
        $weights = [];
        foreach ($pairwise as $i => $baris) {
            $jumlahBaris = 0.0;
            foreach ($baris as $j => $nilai) {
                $jumlahBaris += $jumlahKolom[$j] > 0 ? (float) $nilai / $jumlahKolom[$j] : 0.0;
            }
            $weights[$i] = $jumlahBaris / $n;
        }

        // 3. Lambda maks = rata-rata dari (A * w) / w.
        $lambdaSum = 0.0;
        foreach ($pairwise as $i => $baris) {
            $aw = 0.0;
            foreach ($baris as $j => $nilai) {
                $aw += (float) $nilai * $weights[$j];
            }
            $lambdaSum += $weights[$i] > 0 ? $aw / $weights[$i] : 0.0;
        }
        $lambdaMax = $lambdaSum / $n;

        // 4. CI, CR, dan status konsistensi.
        $ci = $n > 1 ? ($lambdaMax - $n) / ($n - 1) : 0.0;
        $ri = self::RI[$n] ?? 1.49;
        $cr = $ri > 0 ? $ci / $ri : 0.0;

        return [
            'weights' => $weights,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'konsisten' => $cr <= 0.10,
        ];
    }

    /**
     * Hitung skor SAW dari matriks keputusan.
     *
     * @param  array<int, array<int, float>>  $matrix  Matriks m x n (alternatif x kriteria).
     * @param  array<int, float>              $weights Bobot tiap kriteria (sebaiknya total = 1).
     * @param  array<int, string>             $jenis   'benefit' atau 'cost' per kriteria.
     * @return array{normalized: array<int, array<int, float>>, scores: array<int, float>, ranking: array<int, int>, layak: array<int, bool>}
     *         `ranking` memetakan indeks alternatif ke peringkat (1 = terbaik);
     *         `layak` memetakan indeks alternatif ke status skor >= 0,70.
     */
    public function hitungSAW(array $matrix, array $weights, array $jenis): array
    {
        $m = count($matrix);
        $n = $m > 0 ? count($matrix[0]) : 0;

        if ($m === 0 || $n === 0) {
            return ['normalized' => [], 'scores' => [], 'ranking' => [], 'layak' => []];
        }

        // Nilai maks / min tiap kolom (kriteria).
        $maks = array_fill(0, $n, 0.0);
        $min = array_fill(0, $n, INF);
        foreach ($matrix as $baris) {
            foreach ($baris as $j => $nilai) {
                $nilai = (float) $nilai;
                if ($nilai > $maks[$j]) {
                    $maks[$j] = $nilai;
                }
                if ($nilai < $min[$j]) {
                    $min[$j] = $nilai;
                }
            }
        }

        // Normalisasi: benefit = x / maks, cost = min / x.
        $normalized = [];
        $scores = [];
        foreach ($matrix as $i => $baris) {
            $normalized[$i] = [];
            $skor = 0.0;
            foreach ($baris as $j => $nilai) {
                $nilai = (float) $nilai;
                if (($jenis[$j] ?? 'benefit') === 'cost') {
                    $r = ($nilai > 0 && $min[$j] > 0) ? $min[$j] / $nilai : 0.0;
                } else {
                    $r = $maks[$j] > 0 ? $nilai / $maks[$j] : 0.0;
                }
                $normalized[$i][$j] = $r;
                $skor += ($weights[$j] ?? 0.0) * $r;
            }
            $scores[$i] = $skor;
        }

        // Ranking menurun berdasarkan skor (peringkat 1 = skor tertinggi).
        $urutan = array_keys($scores);
        usort($urutan, fn ($a, $b) => $scores[$b] <=> $scores[$a]);

        $ranking = [];
        $layak = [];
        foreach ($urutan as $posisi => $i) {
            $ranking[$i] = $posisi + 1;
            $layak[$i] = $scores[$i] >= self::AMBANG_LAYAK;
        }

        return [
            'normalized' => $normalized,
            'scores' => $scores,
            'ranking' => $ranking,
            'layak' => $layak,
        ];
    }
}
