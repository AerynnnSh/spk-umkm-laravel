<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use App\Models\ActivityLog;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\MatriksKeputusan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatriksController extends Controller
{
    use RefreshesHasilPerhitungan;

    /**
     * Skala yang diizinkan per kode kriteria (data kanonis).
     * Kriteria baru (di luar C1-C5) memakai aturan generik: nilai >= 0.
     *
     * @var array<string, array{min: float, max: float|null}>
     */
    public const SKALA = [
        'C1' => ['min' => 1, 'max' => 4],
        'C2' => ['min' => 0, 'max' => null],
        'C3' => ['min' => 0, 'max' => 3],
        'C4' => ['min' => 1, 'max' => 3],
        'C5' => ['min' => 0, 'max' => 2],
    ];

    public function index(Request $request): View
    {
        $kriterias = Kriteria::orderBy('kode')->get();
        $search = (string) $request->input('search', '');

        // Urutan numerik berdasarkan kode (A1, A2, ..., A10, ...),
        // bukan leksikografis (A1, A10, A11, ..., A2).
        $query = Alternatif::orderByRaw('CAST(SUBSTRING(kode, 2) AS UNSIGNED)');
        if ($request->filled('search')) {
            $cari = $search;
            $query->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kode', 'like', "%{$cari}%");
            });
        }
        $alternatifs = $query->get();
        $totalBaris = Alternatif::count();

        // Matriks keputusan 2D: $matriks[$altId][$kritId] => nilai,
        // sesuai yang dibaca Blade (input matriks[alt_id][krit_id]).
        $semuaMatriks = MatriksKeputusan::all();
        $matriks = [];
        foreach ($semuaMatriks as $row) {
            $matriks[$row->alternatif_id][$row->kriteria_id] = (float) $row->nilai;
        }

        // Maks/Min per kriteria (baris tfoot) — dihitung dari SEMUA
        // baris, bukan hanya hasil pencarian (seperti Space).
        $perKriteria = $semuaMatriks->groupBy('kriteria_id');
        $maks = [];
        $mins = [];
        foreach ($kriterias as $k) {
            $vals = ($perKriteria[$k->id] ?? collect())->map(fn ($r) => (float) $r->nilai);
            $maks[$k->id] = $vals->isNotEmpty() ? $vals->max() : 0;
            $mins[$k->id] = $vals->isNotEmpty() ? $vals->min() : 0;
        }

        return view('matriks.index', compact('kriterias', 'alternatifs', 'matriks', 'maks', 'mins', 'search', 'totalBaris'));
    }

    /**
     * Simpan bobot manual dari kartu "Bobot kriteria (W)" (Admin saja).
     * Input angka tampil koma desimal seperti Space ("0,3390") dan
     * dinormalisasi ke titik sebelum validasi. Total bobot harus 1,00
     * dalam toleransi 0,001; bila tidak, perubahan TIDAK disimpan.
     */
    public function updateBobot(Request $request): RedirectResponse
    {
        $kriterias = Kriteria::orderBy('kode')->get();
        $input = $request->input('bobot', []);
        $nilai = [];

        foreach ($kriterias as $k) {
            $mentah = str_replace(',', '.', trim((string) ($input[$k->id] ?? '')));
            if ($mentah === '' || ! is_numeric($mentah)) {
                return back()->withInput()
                    ->withErrors(['bobot' => 'Bobot '.$k->kode.' tidak valid: harus berupa angka 0 sampai 1.']);
            }
            $v = (float) $mentah;
            if ($v < 0 || $v > 1) {
                return back()->withInput()
                    ->withErrors(['bobot' => 'Bobot '.$k->kode.' tidak valid: nilai harus antara 0 dan 1. Perbaiki nilai '.$k->kode.', perubahan tidak disimpan.']);
            }
            $nilai[$k->id] = $v;
        }

        $total = array_sum($nilai);
        if (abs($total - 1.0) > 0.001) {
            return back()->withInput()
                ->withErrors(['bobot' => 'Total bobot harus sama dengan 1,00 (total sekarang '.number_format($total, 4, ',', '.').', selisih '.number_format(abs($total - 1.0), 4, ',', '.').'). Ubah nilai bobot atau tekan tombol Seimbangkan ke total 1,00, lalu coba lagi. Perubahan tidak disimpan.']);
        }

        // Nilai lama dicatat SEBELUM simpan (sesudah simpan, getOriginal
        // sudah berisi nilai baru). Simpan dibungkus tanpaLog supaya
        // tidak tercatat 5 baris "Mengubah Kriteria ..." — satu baris
        // ringkasan di bawah sudah cukup.
        $bobotLama = $kriterias->pluck('bobot', 'id')->all();
        ActivityLog::tanpaLog(function () use ($kriterias, $nilai) {
            foreach ($kriterias as $k) {
                $k->update(['bobot' => $nilai[$k->id]]);
            }
        });

        // Satu baris log: bobot yang berubah (bukan satu baris per kriteria).
        $perubahan = [];
        foreach ($kriterias as $k) {
            $lama = (float) ($bobotLama[$k->id] ?? 0);
            $baru = (float) $nilai[$k->id];
            if (abs($lama - $baru) > 0.0001) {
                $perubahan['Bobot '.$k->kode] = [$lama, $baru];
            }
        }
        if ($perubahan !== []) {
            ActivityLog::catat(
                'ubah',
                'Bobot',
                'Mengubah bobot manual — skor SAW dan ranking dihitung ulang.',
                $perubahan,
            );
        }

        $this->refreshHasilPerhitungan();

        return redirect()->route('matriks.index')
            ->with('sukses', 'Bobot manual berhasil disimpan. Skor SAW dan ranking dihitung ulang.');
    }

    public function update(Request $request): RedirectResponse
    {
        $kriterias = Kriteria::orderBy('kode')->get();
        $alternatifs = Alternatif::all();

        // Bangun aturan validasi per sel: matriks[<alternatif_id>][<kriteria_id>].
        // Nama input ini harus sama dengan name="matriks[...][...]" di Blade.
        $rules = [];
        $messages = [];
        foreach ($alternatifs as $alt) {
            foreach ($kriterias as $kriteria) {
                $key = "matriks.{$alt->id}.{$kriteria->id}";
                $skala = self::SKALA[$kriteria->kode] ?? ['min' => 0, 'max' => null];

                $rule = ['required', 'numeric', 'min:' . $skala['min']];
                if ($skala['max'] !== null) {
                    $rule[] = 'max:' . $skala['max'];
                }
                $rules[$key] = $rule;

                $label = "{$alt->kode} - {$kriteria->kode}";
                $messages["{$key}.required"] = "Nilai {$label} wajib diisi.";
                $messages["{$key}.numeric"] = "Nilai {$label} harus berupa angka.";
                $messages["{$key}.min"] = "Nilai {$label} minimal {$skala['min']}.";
                if ($skala['max'] !== null) {
                    $messages["{$key}.max"] = "Nilai {$label} maksimal {$skala['max']}.";
                }
            }
        }

        $validated = $request->validate($rules, $messages);

        // Nilai lama per sel (untuk log): kunci "alternatifId-kriteriaId".
        $petaAlt = $alternatifs->pluck('kode', 'id')->all();
        $petaKrit = $kriterias->pluck('kode', 'id')->all();
        $lama = [];
        foreach (MatriksKeputusan::all() as $row) {
            $lama[$row->alternatif_id.'-'.$row->kriteria_id] = (float) $row->nilai;
        }

        foreach ($validated['matriks'] as $alternatifId => $perKriteria) {
            foreach ($perKriteria as $kriteriaId => $nilai) {
                MatriksKeputusan::updateOrCreate(
                    ['alternatif_id' => $alternatifId, 'kriteria_id' => $kriteriaId],
                    ['nilai' => $nilai]
                );
            }
        }

        // Satu baris log: sel yang berubah (bukan satu baris per sel).
        $perubahan = [];
        foreach ($validated['matriks'] as $alternatifId => $perKriteria) {
            foreach ($perKriteria as $kriteriaId => $nilai) {
                $nilaiLama = $lama[$alternatifId.'-'.$kriteriaId] ?? null;
                if ($nilaiLama === null || abs($nilaiLama - (float) $nilai) > 0.0001) {
                    $perubahan[($petaAlt[$alternatifId] ?? $alternatifId).' × '.($petaKrit[$kriteriaId] ?? $kriteriaId)] = [$nilaiLama, (float) $nilai];
                }
            }
        }
        if ($perubahan !== []) {
            $jumlah = count($perubahan);
            $tampil = array_slice($perubahan, 0, 100, true);
            ActivityLog::catat(
                'ubah',
                'Matriks',
                'Mengubah nilai matriks — '.$jumlah.' sel berubah'.($jumlah > 100 ? ' (ditampilkan 100 pertama)' : '').'.',
                $tampil,
            );
        }

        return redirect()->route('matriks.index')
            ->with('sukses', 'Nilai matriks berhasil diperbarui.');
    }
}
