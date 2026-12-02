<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use App\Services\SpkService;
use Illuminate\View\View;

class PrioritasController extends Controller
{
    /**
     * Prioritas Pembinaan: UMKM yang Perlu Pembinaan (skor SAW di
     * bawah ambang Layak 0,70), diurutkan dari skor TERENDAH — yang
     * paling rendah skornya, paling dulu dibina.
     *
     * Ranking SAW TIDAK berubah: peringkat 1 tetap skor tertinggi
     * (A19 Geprek Semangat 0,9269). Daftar ini hanya membalik
     * urutan untuk yang Perlu Pembinaan, dan status Layak / Perlu
     * Pembinaan tetap dipakai seperti biasa.
     */
    public function index(): View
    {
        $data = (new PerhitunganController)->indexData();
        $ranking = $data['ranking']; // urut peringkat (skor tertinggi dulu)

        $prioritas = collect($ranking)
            ->filter(fn ($row) => ! ($row['layak'] ?? false))
            ->sortBy(fn ($row) => $row['skor'])
            ->values()
            ->map(function ($row, $i) {
                $row['prioritas'] = $i + 1;

                return $row;
            })
            ->all();

        return view('prioritas.index', [
            'prioritas' => $prioritas,
            'jumlahUmkm' => count($ranking),
            'jumlahLayak' => collect($ranking)->where('layak', true)->count(),
            'rank1' => $ranking[0] ?? null,
            'ambang' => SpkService::AMBANG_LAYAK,
            'periodeAktif' => Periode::aktif(),
        ]);
    }
}
