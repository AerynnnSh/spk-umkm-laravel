<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use App\Models\ActivityLog;
use App\Models\Kriteria;
use App\Models\PerbandinganAhp;
use App\Services\SpkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AhpController extends Controller
{
    use RefreshesHasilPerhitungan;

    public function index(): View
    {
        $kriterias = Kriteria::orderBy('kode')->get();

        // Matriks kanonik (pecahan eksak, mis. 1/3) dari database.
        // Matriks yang sama dikirim ke Blade sebagai $pairwise: input
        // segitiga atas diformat 4 desimal oleh Blade, dan span
        // resiprokal menghitung 1/nilai-kanonik sehingga 1/(1/3) =
        // 3,0000 — bukan 1/0,3333 = 3,0003.
        $pairwise = $this->bangunMatriksDariDb($kriterias);

        $spk = new SpkService();
        $ahp = $spk->hitungBobotAHP($pairwise);

        // Matriks ternormalisasi AHP: tiap sel dibagi jumlah kolomnya
        // (dipakai Blade sebagai $normalized / $ternormalisasi),
        // dibulatkan 4 desimal untuk tampil.
        $jumlahKolom = array_fill(0, count($kriterias), 0.0);
        foreach ($pairwise as $baris) {
            foreach ($baris as $j => $nilai) {
                $jumlahKolom[$j] += (float) $nilai;
            }
        }
        $normalized = [];
        foreach ($pairwise as $i => $baris) {
            foreach ($baris as $j => $nilai) {
                $normalized[$i][$j] = SpkService::bulatkan($jumlahKolom[$j] > 0 ? (float) $nilai / $jumlahKolom[$j] : 0.0);
            }
        }

        // 10 pernyataan preferensi (pasangan segitiga atas, urutan C1-C2,
        // C1-C3, C1-C4, C1-C5, C2-C3, C2-C4, C2-C5, C3-C4, C3-C5, C4-C5),
        // sebagai kalimat — bukan array — agar Blade bisa mencetaknya.
        $pasangan = $this->pasanganSegitigaAtas($kriterias);
        $preferences = $this->pernyataanPreferensi($pasangan);

        // Bobot/λ/CI/CR dikirim SUDAH dibulatkan 4 desimal untuk tampil
        // (satu-satunya tempat pembulatan: SpkService::bulatkan).
        // Bobot tampil tetap 0,3390 / 0,0867 / 0,3390 / 0,1671 / 0,0681;
        // CR tampil 0,0335 (λ 5,1499, CI 0,0375 — sesuai Excel/data.json;
        // lihat catatan di SpkService/bangunMatriksKanonik).
        return view('ahp.index', [
            'kriterias' => $kriterias,
            'pairwise' => $pairwise,
            'normalized' => $normalized,
            'ternormalisasi' => $normalized,
            'bobot' => array_map(fn ($w) => SpkService::bulatkan((float) $w), array_values($ahp['weights'])),
            'lambdaMax' => SpkService::bulatkan($ahp['lambda_max']),
            'ci' => SpkService::bulatkan($ahp['ci']),
            'ri' => $ahp['ri'],
            'cr' => SpkService::bulatkan($ahp['cr']),
            'konsisten' => $ahp['konsisten'],
            'preferences' => $preferences,
            'preferensi' => $preferences,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Hanya Manager yang mengubah perbandingan AHP (Admin hanya
        // melihat tabel read-only). Keamanan ganda: route ahp.update
        // memakai middleware role:manager.
        if (auth()->user()->role !== 'manager') {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        $kriterias = Kriteria::orderBy('kode')->get();
        $n = $kriterias->count();

        // Terima 10 nilai segitiga atas: pairwise[<id_a>][<id_b>] skala
        // Saaty 1-9 beserta kebalikannya 1/9-1 (mis. 0,3333 = 1/3,
        // "3x kurang penting"). Nilai pecahan HARUS diterima: form
        // yang terisi data seed mengandung 0,3333 dan harus bisa
        // disimpan tanpa mengubah preferensi. Nama input ini harus
        // sama dengan name="pairwise[{{ $ka->id }}][{{ $kb->id }}]"
        // di Blade.
        $rules = [];
        foreach ($kriterias as $i => $a) {
            foreach ($kriterias as $j => $b) {
                if ($i < $j) {
                    $rules["pairwise.{$a->id}.{$b->id}"] = ['required', 'numeric', 'min:0.1111', 'max:9'];
                }
            }
        }

        $validated = $request->validate($rules, [
            'pairwise.*.*.required' => 'Semua perbandingan wajib diisi.',
            'pairwise.*.*.numeric' => 'Nilai perbandingan harus berupa angka.',
            'pairwise.*.*.min' => 'Skala Saaty antara 1/9 sampai 9.',
            'pairwise.*.*.max' => 'Skala Saaty maksimal 9.',
        ]);

        // Bangun matriks penuh: diagonal 1, segitiga bawah = kebalikan
        // eksak dari nilai kanonik atas (mis. 1/3, bukan 1/0,3333).
        $pairwise = [];
        for ($i = 0; $i < $n; $i++) {
            $pairwise[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                if ($i === $j) {
                    $pairwise[$i][$j] = 1.0;
                } elseif ($i < $j) {
                    $pairwise[$i][$j] = SpkService::kanonikNilaiSaaty((float) $validated['pairwise'][$kriterias[$i]->id][$kriterias[$j]->id]);
                } else {
                    $pairwise[$i][$j] = 1.0 / SpkService::kanonikNilaiSaaty((float) $validated['pairwise'][$kriterias[$j]->id][$kriterias[$i]->id]);
                }
            }
        }

        $spk = new SpkService();
        $ahp = $spk->hitungBobotAHP($pairwise);

        // Nilai lama (untuk log aktivitas): matriks + bobot + CR
        // sebelum disimpan — sesudah simpan, yang lama sudah tertimpa.
        $matriksLama = $this->bangunMatriksDariDb($kriterias);
        $ahpLama = $spk->hitungBobotAHP($matriksLama);
        $bobotLama = $kriterias->pluck('bobot', 'kode')->all();

        // Simpan matriks perbandingan + bobot baru ke kriterias.
        // Tanpa log per sel: 25 sel AHP + 5 bobot dicatat sebagai SATU
        // baris log ringkasan di bawah (bukan 30 baris).
        ActivityLog::tanpaLog(function () use ($kriterias, $pairwise, $ahp) {
            foreach ($kriterias as $i => $kriteriaA) {
                foreach ($kriterias as $j => $kriteriaB) {
                    PerbandinganAhp::updateOrCreate(
                        ['kriteria_a_id' => $kriteriaA->id, 'kriteria_b_id' => $kriteriaB->id],
                        ['nilai' => $pairwise[$i][$j]]
                    );
                }
                $kriteriaA->update(['bobot' => $ahp['weights'][$i]]);
            }
        });

        // Satu baris log: perbandingan yang berubah + bobot yang berubah.
        $perubahan = [];
        $n = $kriterias->count();
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $lama = (float) $matriksLama[$i][$j];
                $baru = (float) $pairwise[$i][$j];
                if (abs($lama - $baru) > 0.0001) {
                    $perubahan[$kriterias[$i]->kode.' vs '.$kriterias[$j]->kode] = [$lama, $baru];
                }
            }
        }
        foreach ($kriterias as $i => $kriteria) {
            $lama = (float) ($bobotLama[$kriteria->kode] ?? 0);
            $baru = (float) $ahp['weights'][$i];
            if (abs($lama - $baru) > 0.0001) {
                $perubahan['Bobot '.$kriteria->kode] = [$lama, $baru];
            }
        }
        if ($perubahan !== []) {
            $crLama = SpkService::bulatkan($ahpLama['cr']);
            $crBaru = SpkService::bulatkan($ahp['cr']);
            ActivityLog::catat(
                'ubah',
                'AHP',
                'Mengubah perbandingan AHP — CR '.number_format($crLama, 4, ',', '.').' → '.number_format($crBaru, 4, ',', '.').'; bobot dan ranking dihitung ulang.',
                $perubahan,
            );
        }

        // Hitung ulang ranking dan refresh snapshot hasil_perhitungans.
        $this->refreshHasilPerhitungan();

        $pesan = 'Perbandingan AHP berhasil diperbarui. Bobot dan ranking dihitung ulang.';
        if (! $ahp['konsisten']) {
            $pesan .= ' Bobot belum layak dipakai untuk ranking (CR > 0,10).';
        }

        return redirect()->route('ahp.index')
            ->with($ahp['konsisten'] ? 'sukses' : 'peringatan', $pesan);
    }

    /**
     * Matriks perbandingan kanonik (pecahan eksak) dari tabel
     * perbandingan_ahp. Hanya segitiga atas tersimpan yang dipakai;
     * segitiga bawah = kebalikan eksak, jadi 1/(1/3) = 3,0000 —
     * bukan 1/0,3333 = 3,0003. Sel yang belum ada dianggap 1
     * (sama penting).
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Kriteria>  $kriterias
     * @return array<int, array<int, float>>
     */
    protected function bangunMatriksDariDb($kriterias): array
    {
        return $this->bangunMatriksKanonikDariDb($kriterias);
    }

    /**
     * Ubah pasangan segitiga atas menjadi kalimat preferensi yang bisa
     * dicetak Blade apa adanya, mis. "C1 Legalitas usaha 3× lebih
     * penting dari C2 Jumlah karyawan" (ikut format Space: pemenang
     * dulu; "sama penting dengan" bila nilai = 1).
     *
     * @param  array<int, array{a: Kriteria, b: Kriteria, nilai: float, i: int, j: int}>  $pasangan
     * @return array<int, string>
     */
    protected function pernyataanPreferensi(array $pasangan): array
    {
        $teks = [];
        foreach ($pasangan as $p) {
            $nilai = (float) $p['nilai'];
            $a = $p['a'];
            $b = $p['b'];
            $ka = $a->kode.' '.$a->nama;
            $kb = $b->kode.' '.$b->nama;
            if (abs($nilai - 1) < 0.001) {
                $teks[] = $ka.' sama penting dengan '.$kb;
            } elseif ($nilai > 1) {
                $teks[] = $ka.' '.$this->formatSkala($nilai).'× lebih penting dari '.$kb;
            } else {
                $teks[] = $kb.' '.$this->formatSkala(1 / $nilai).'× lebih penting dari '.$ka;
            }
        }

        return $teks;
    }

    /**
     * Format skala Saaty: 3 (bukan 3,00), 2,5 (bukan 2,50).
     */
    protected function formatSkala(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 2, ',', ''), '0'), ',');
    }

    /**
     * Daftar pasangan segitiga atas (i < j) beserta nilai saat ini,
     * untuk dirender sebagai 10 pernyataan preferensi di form.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Kriteria>  $kriterias
     * @return array<int, array{a: Kriteria, b: Kriteria, nilai: float, i: int, j: int}>
     */
    protected function pasanganSegitigaAtas($kriterias): array
    {
        $pairwise = $this->bangunMatriksDariDb($kriterias);

        $pasangan = [];
        $n = $kriterias->count();
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $pasangan[] = [
                    'a' => $kriterias[$i],
                    'b' => $kriterias[$j],
                    'nilai' => $pairwise[$i][$j],
                    'i' => $i,
                    'j' => $j,
                ];
            }
        }

        return $pasangan;
    }
}
