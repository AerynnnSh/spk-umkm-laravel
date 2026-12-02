<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alternatif;
use App\Models\HasilPerhitungan;
use App\Models\Kriteria;
use App\Models\Periode;
use App\Services\SpkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    /**
     * Riwayat periode: daftar semua periode (tahun terbaru dulu)
     * beserta ringkasannya — jumlah UMKM, rata-rata skor SAW, jumlah
     * Layak, peringkat 1, dan CR AHP. Dipakai untuk membandingkan
     * hasil antar tahun. Semua peran boleh melihat (read-only).
     */
    public function index(): View
    {
        $periodes = Periode::orderByDesc('tahun')->get()->map(function (Periode $periode) {
            $periode->ringkasan_data = $periode->ringkasan();

            return $periode;
        });

        return view('periode.index', [
            'periodes' => $periodes,
            'periodeAktif' => Periode::aktif(),
        ]);
    }

    /**
     * Rincian satu periode (read-only): ringkasan + tabel ranking
     * lengkap periode itu + bobot AHP periode itu.
     *
     * Catatan: baris ranking di sini TIDAK ditautkan ke halaman
     * Detail UMKM — halaman detail hanya bisa menampilkan UMKM
     * periode aktif (route-model binding memakai global scope).
     */
    public function show(Periode $periode): View
    {
        $ringkasan = $periode->ringkasan();

        $kriterias = Kriteria::withoutGlobalScopes()
            ->where('periode_id', $periode->id)->orderBy('kode')->get();
        $alternatifs = Alternatif::withoutGlobalScopes()
            ->where('periode_id', $periode->id)->get()->keyBy('id');
        $hasil = HasilPerhitungan::withoutGlobalScopes()
            ->where('periode_id', $periode->id)->orderBy('peringkat')->get();

        $ranking = $hasil->map(function ($row) use ($alternatifs) {
            $alt = $alternatifs->get($row->alternatif_id);

            return [
                'peringkat' => $row->peringkat,
                'kode' => $alt?->kode ?? '-',
                'nama' => $alt?->nama ?? '-',
                'jenis_usaha' => $alt?->jenis_usaha ?? '-',
                'skor' => (float) $row->skor,
                'layak' => (float) $row->skor >= SpkService::AMBANG_LAYAK,
            ];
        })->all();

        $bobot = [];
        foreach ($kriterias as $j => $kriteria) {
            $bobot[] = [
                'kode' => $kriteria->kode,
                'nama' => $kriteria->nama,
                'bobot' => $ringkasan['bobot'][$j] ?? (float) $kriteria->bobot,
            ];
        }

        return view('periode.show', [
            'periode' => $periode,
            'ringkasan' => $ringkasan,
            'ranking' => $ranking,
            'bobot' => $bobot,
            'isAktif' => Periode::idAktif() === $periode->id,
        ]);
    }

    /**
     * Buat periode tahun baru (Admin saja). Opsi "salin dari periode":
     * seluruh data periode sumber disalin sebagai titik awal — data
     * sumber tetap utuh. Bila tidak disalin, periode baru mulai
     * kosong (Admin mengisi kriteria + UMKM seperti biasa).
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100', 'unique:periodes,tahun'],
            'nama' => ['nullable', 'string', 'max:255'],
            'salin_dari' => ['nullable', 'integer', 'exists:periodes,id'],
            'jadikan_aktif' => ['nullable', 'boolean'],
        ], [
            'tahun.required' => 'Tahun periode wajib diisi.',
            'tahun.unique' => 'Periode tahun tersebut sudah ada.',
            'tahun.min' => 'Tahun periode tidak valid.',
            'tahun.max' => 'Tahun periode tidak valid.',
        ]);

        $periode = Periode::create([
            'tahun' => $validated['tahun'],
            'nama' => $validated['nama'] ?: 'Periode '.$validated['tahun'],
            'aktif' => false,
        ]);

        $pesan = 'Periode '.$periode->tahun.' berhasil dibuat.';
        if (! empty($validated['salin_dari'])) {
            $sumber = Periode::find($validated['salin_dari']);
            // Salin dibungkus tanpaLog: ratusan baris disalin (60 UMKM,
            // 300 nilai matriks, ...) — dicatat sebagai SATU baris
            // "Menyalin data", bukan ratusan baris "Menambah ...".
            $jumlah = ActivityLog::tanpaLog(fn () => $periode->salinDari($sumber));
            $pesan .= ' Disalin dari Periode '.$sumber->tahun.': '.$jumlah['umkm'].' UMKM, '.$jumlah['kriteria'].' kriteria, '.$jumlah['matriks'].' nilai matriks, '.$jumlah['perbandingan'].' perbandingan AHP.';
            ActivityLog::catat(
                'tambah',
                'Periode',
                'Menyalin data Periode '.$sumber->tahun.' ke Periode '.$periode->tahun.' ('.$jumlah['umkm'].' UMKM, '.$jumlah['kriteria'].' kriteria, '.$jumlah['matriks'].' nilai matriks, '.$jumlah['perbandingan'].' perbandingan AHP).',
                null,
                $periode->id,
            );
        }

        if (! empty($validated['jadikan_aktif'])) {
            $periode->aktifkan();
            $pesan .= ' Periode '.$periode->tahun.' sekarang aktif — semua halaman menampilkan data periode ini.';
        } else {
            $pesan .= ' Periode ini belum aktif; aktifkan lewat tombol "Aktifkan" bila sudah siap dipakai.';
        }

        return redirect()->route('periode.index')->with('sukses', $pesan);
    }

    /**
     * Jadikan satu periode sebagai periode aktif (Admin saja).
     * Semua halaman langsung menampilkan data periode itu; data
     * periode sebelumnya TIDAK hilang — tetap bisa dilihat di Riwayat.
     */
    public function aktifkan(Periode $periode): RedirectResponse
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        $periode->aktifkan();

        return redirect()->route('periode.index')
            ->with('sukses', 'Periode '.$periode->tahun.' sekarang aktif. Semua halaman menampilkan data periode ini.');
    }
}
