<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Alternatif;
use App\Models\HasilPerhitungan;
use App\Models\Kriteria;
use App\Models\MatriksKeputusan;
use App\Models\PerbandinganAhp;
use App\Services\SpkService;

/**
 * Menghitung ulang skor SAW dari data di database dan me-refresh
 * snapshot tabel hasil_perhitungans.
 *
 * Dipakai DashboardController, AhpController, PerhitunganController,
 * AlternatifController, dan RankingController.
 *
 * SATU sumber kebenaran untuk angka tampil:
 * - Bobot hitung = hasil AHP presisi penuh dari matriks pairwise
 *   kanonik (pecahan eksak, mis. 1/3), BUKAN bobot tersimpan yang
 *   sudah dibulatkan 4 desimal (0,3390). Bobot TAMPIL tetap 0,3390
 *   dst. — yang presisi penuh hanya dipakai di dalam hitungan,
 *   sama seperti Excel/data.json, sehingga skor tampil cocok dengan
 *   data kanonis (A19 0,9269, A1 0,8538, A56 0,8452, A44 0,1405,
 *   rata-rata 0,5803, Layak 15). Bila tabel perbandingan_ahp masih
 *   kosong, dipakai bobot tersimpan sebagai fallback.
 * - Skor tampil per alternatif = round(skor mentah, 4); kontribusi
 *   tampil per kriteria = round(bobot x r, 4) — lihat
 *   SpkService::kontribusiTampil(). Kunci 'scores' di bawah ini
 *   SUDAH berisi skor tampil (bukan mentah).
 * - 'normalized' SUDAH dibulatkan 4 desimal untuk tampil.
 * - 'layak' dinilai dari skor tampil (>= 0,70).
 */
trait RefreshesHasilPerhitungan
{
    /**
     * Matriks perbandingan kanonik (pecahan eksak) dari tabel
     * perbandingan_ahp. Hanya segitiga atas tersimpan yang dipakai;
     * segitiga bawah = kebalikan eksak (lihat SpkService), jadi
     * 1/(1/3) = 3,0000 — bukan 1/0,3333 = 3,0003.
     * Sel yang belum ada dianggap 1 (sama penting).
     *
     * PENTING: sel dibaca lewat Collection::get(), BUKAN lewat
     * `$nilai[$kunci]->first()->nilai ?? 1`. Bentuk rantai itu
     * TIDAK menahan warning "Undefined array key" — `??` tidak
     * men-suppress akses ArrayAccess yang dilanjutkan method call
     * (->first()) — dan Laravel mengubah warning itu jadi
     * ErrorException 500. Itu yang terjadi saat kriteria C6
     * ditambah 29 Nov 2026: kunci "1-6" dst. belum ada, aplikasi
     * 500 di semua halaman sampai baris C6 dihapus manual dari
     * MySQL. get() mengembalikan null untuk kunci yang hilang,
     * jadi default 1 benar-benar jalan.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Kriteria>  $kriterias
     * @return array<int, array<int, float>>
     */
    protected function bangunMatriksKanonikDariDb($kriterias): array
    {
        $nilai = PerbandinganAhp::all()->groupBy(function ($row) {
            return $row->kriteria_a_id.'-'.$row->kriteria_b_id;
        });

        $atas = [];
        foreach ($kriterias as $i => $a) {
            $atas[$i] = [];
            foreach ($kriterias as $j => $b) {
                $atas[$i][$j] = (float) ($nilai->get($a->id.'-'.$b->id)?->first()?->nilai ?? 1);
            }
        }

        return SpkService::bangunMatriksKanonik($atas);
    }

    /**
     * Bobot AHP presisi penuh dari matriks pairwise kanonik.
     * Mengembalikan null bila tabel perbandingan_ahp masih kosong
     * (pemanggil memakai bobot tersimpan sebagai fallback).
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Kriteria>  $kriterias
     * @return array{weights: array<int, float>, lambda_max: float, ci: float, ri: float, cr: float, konsisten: bool}|null
     */
    protected function hitungBobotAHPDariDb($kriterias): ?array
    {
        if (PerbandinganAhp::count() === 0) {
            return null;
        }

        $spk = new SpkService();

        return $spk->hitungBobotAHP($this->bangunMatriksKanonikDariDb($kriterias));
    }

    /**
     * @return array{
     *   kriterias: \Illuminate\Database\Eloquent\Collection<int, Kriteria>,
     *   alternatifs: \Illuminate\Database\Eloquent\Collection<int, Alternatif>,
     *   normalized: array<int, array<int, float>>,
     *   scores: array<int, float>,
     *   kontribusi: array<int, array<int, array{kode: string, nama: string, mentah: float, nilai: float, maks: float, ternormalisasi: float, bobot: float, kontribusi: float}>>,
     *   ranking: array<int, int>,
     *   layak: array<int, bool>,
     *   maks: array<int, float>
     * }
     * `scores` = skor TAMPIL (4 desimal); `normalized` = nilai r
     * TAMPIL (4 desimal); `kontribusi` = baris kontribusi tampil
     * per alternatif (id alternatif => baris per kriteria, bentuk
     * sama seperti yang dipakai Dashboard/detail UMKM);
     * `layak` dinilai dari skor tampil.
     */
    protected function refreshHasilPerhitungan(): array
    {
        $kriterias = Kriteria::orderBy('kode')->get();
        // Urutan numerik berdasarkan kode (A1, A2, ..., A10, ...),
        // bukan leksikografis (A1, A10, A11, ..., A2).
        $alternatifs = Alternatif::orderByRaw('CAST(SUBSTRING(kode, 2) AS UNSIGNED)')->get();

        $jenis = $kriterias->pluck('jenis')->all();

        // Bobot hitung: AHP presisi penuh dari matriks pairwise kanonik;
        // fallback ke bobot tersimpan bila tabel perbandingan masih kosong.
        // Pengecualian: bila Admin mengubah bobot manual lewat form
        // Kriteria sehingga bobot tersimpan BERBEDA dari bobot AHP
        // (di luar pembulatan 4 desimal), bobot tersimpan itulah yang
        // dipakai — edit bobot manual memang fitur Admin dan harus
        // berdampak pada ranking. Pada data kanonis, bobot tersimpan
        // = pembulatan bobot AHP, jadi jalur AHP presisi penuh yang
        // dipakai dan skor tampil cocok dengan Excel (A19 0,9269 dst.).
        $ahp = $this->hitungBobotAHPDariDb($kriterias);
        $tersimpan = $kriterias->pluck('bobot')->map(fn ($b) => (float) $b)->all();
        $weights = $tersimpan;
        if ($ahp !== null) {
            $ahpWeights = array_values($ahp['weights']);
            $overrideManual = false;
            foreach ($tersimpan as $j => $b) {
                if (abs($b - SpkService::bulatkan($ahpWeights[$j] ?? 0.0)) > 0.00005) {
                    $overrideManual = true;
                    break;
                }
            }
            $weights = $overrideManual ? $tersimpan : $ahpWeights;
        }

        // Matriks keputusan: [id alternatif][indeks kriteria] => nilai.
        $nilai = MatriksKeputusan::all()->groupBy('alternatif_id');
        $matrix = [];
        $maks = array_fill(0, count($kriterias), 0.0);
        foreach ($alternatifs as $alt) {
            $baris = [];
            foreach ($kriterias as $j => $kriteria) {
                $v = (float) ($nilai->get($alt->id)?->firstWhere('kriteria_id', $kriteria->id)?->nilai ?? 0);
                $baris[$j] = $v;
                if ($v > $maks[$j]) {
                    $maks[$j] = $v;
                }
            }
            $matrix[$alt->id] = $baris;
        }

        $spk = new SpkService();
        $hasil = $spk->hitungSAW(array_values($matrix), $weights, $jenis);

        // Kunci hasil SAW memakai indeks urutan alternatif; kembalikan ke id.
        $ids = array_keys($matrix);
        $scores = [];
        $ranking = [];
        $layak = [];
        $normalized = [];
        $kontribusi = [];
        foreach ($ids as $i => $id) {
            $rMentah = $hasil['normalized'][$i];
            $tampil = $spk->kontribusiTampil($rMentah, $weights);
            $scores[$id] = $tampil['total'];
            $ranking[$id] = $hasil['ranking'][$i];
            $layak[$id] = $tampil['total'] >= SpkService::AMBANG_LAYAK;
            $normalized[$id] = array_map(
                fn ($v) => SpkService::bulatkan((float) $v),
                $rMentah
            );

            $barisKontribusi = [];
            foreach ($kriterias as $j => $kriteria) {
                $barisKontribusi[] = [
                    'kode' => $kriteria->kode,
                    'nama' => $kriteria->nama,
                    'mentah' => $matrix[$id][$j],
                    'nilai' => $matrix[$id][$j],
                    'maks' => $maks[$j] ?? 0.0,
                    'ternormalisasi' => $normalized[$id][$j] ?? 0.0,
                    'bobot' => SpkService::bulatkan((float) ($weights[$j] ?? 0.0)),
                    'kontribusi' => $tampil['kontribusi'][$j] ?? 0.0,
                ];
            }
            $kontribusi[$id] = $barisKontribusi;
        }

        // Refresh snapshot hasil_perhitungans (skor tampil, 4 desimal).
        foreach ($ids as $id) {
            HasilPerhitungan::updateOrCreate(
                ['alternatif_id' => $id],
                ['skor' => $scores[$id], 'peringkat' => $ranking[$id]]
            );
        }

        return [
            'kriterias' => $kriterias,
            'alternatifs' => $alternatifs,
            'normalized' => $normalized,
            'scores' => $scores,
            'kontribusi' => $kontribusi,
            'ranking' => $ranking,
            'layak' => $layak,
            'maks' => $maks,
        ];
    }
}
