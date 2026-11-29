<?php

namespace App\View\Composers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use App\Services\SpkService;
use Illuminate\View\View;

/**
 * Hero + "Catatan bobot" tampil di SEMUA page (seperti Space: hero
 * hidup di dalam <header class="site-header">, di luar panel tab,
 * jadi tidak pernah disembunyikan saat pindah tab). Datanya dibagikan
 * ke layout dari satu tempat ini, bukan dari tiap controller.
 *
 * Data yang dibagikan sebagai $hero:
 * - totalUmkm, jumlahKriteria, rank1Kode/Nama/Skor/Persen
 * - kontribusi rank-1 (untuk baris rincian spotlight)
 * - spotKuat (kriteria dengan R >= 0,999) + spotLemah (R terkecil)
 * - cr (CR AHP dinamis untuk kartu "Catatan bobot")
 */
class HeroComposer
{
    use RefreshesHasilPerhitungan;

    public function compose(View $view): void
    {
        $data = $this->refreshHasilPerhitungan();

        $kriterias = $data['kriterias'];
        $scores = $data['scores'];
        $rankingMap = $data['ranking'];
        $kontribusiMap = $data['kontribusi'];

        $rank1Alt = null;
        $rank1Skor = 0.0;
        foreach ($data['alternatifs'] as $alt) {
            if (($rankingMap[$alt->id] ?? null) === 1) {
                $rank1Alt = $alt;
                $rank1Skor = $scores[$alt->id] ?? 0.0;
                break;
            }
        }

        $kontribusi = $rank1Alt ? ($kontribusiMap[$rank1Alt->id] ?? []) : [];

        // Lebar baris spotlight (ikut renderSpotlight Space): kontribusi
        // relatif terhadap bobot terbesar (bukan R-nya), 1 desimal.
        $maksBobot = 0.0;
        foreach ($kontribusi as $row) {
            $maksBobot = max($maksBobot, (float) ($row['bobot'] ?? 0));
        }

        // Catatan spotlight (ikut logika renderSpotlight Space):
        // kriteria kuat = R mencapai maksimum (R >= 0,999);
        // paling perlu dibina = R terkecil.
        $kuat = [];
        $lemah = null;
        foreach ($kontribusi as $j => $row) {
            $r = (float) ($row['ternormalisasi'] ?? 0);
            $kont = $r * (float) ($row['bobot'] ?? 0);
            $kontribusi[$j]['pct'] = $maksBobot > 0 ? round(max(0, min(100, $kont / $maksBobot * 100)), 1) : 0;
            $kontribusi[$j]['kuat'] = $r >= 0.999;
            if ($r >= 0.999) {
                $kuat[] = $row['kode'].' '.$row['nama'];
            }
            if ($lemah === null || $r < (float) ($lemah['ternormalisasi'] ?? 0)) {
                $lemah = $row;
            }
        }

        // CR dinamis untuk kartu "Catatan bobot" (Space menampilkannya
        // statis 0,0335; di sini dihitung dari matriks AHP di database).
        $ahp = $this->hitungBobotAHPDariDb($kriterias);
        $cr = $ahp !== null ? SpkService::bulatkan($ahp['cr']) : 0.0335;

        $view->with('hero', [
            'totalUmkm' => count($data['alternatifs']),
            'jumlahKriteria' => count($kriterias),
            'rank1Kode' => $rank1Alt ? $rank1Alt->kode : '-',
            'rank1Nama' => $rank1Alt ? $rank1Alt->nama : '-',
            'rank1Skor' => $rank1Skor,
            'rank1Persen' => round($rank1Skor * 100, 1),
            'kontribusi' => $kontribusi,
            'spotKuat' => $kuat,
            'spotLemah' => $lemah,
            'spotLemahR' => $lemah ? (float) ($lemah['ternormalisasi'] ?? 0) : 0,
            'cr' => $cr,
        ]);
    }
}
