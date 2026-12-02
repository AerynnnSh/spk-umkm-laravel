<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Riwayat aktivitas (audit trail): siapa mengubah apa, kapan,
     * dan nilai lama → nilai baru. Hanya Admin.
     *
     * Filter: fitur, aksi, periode, dan pencarian bebas (deskripsi
     * atau nama pelaku). Terbaru dulu, 25 baris per halaman.
     */
    public function index(Request $request): View
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        $query = ActivityLog::with(['user', 'periode'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('fitur')) {
            $query->where('fitur', $request->input('fitur'));
        }
        if ($request->filled('aksi')) {
            $query->where('aksi', $request->input('aksi'));
        }
        if ($request->filled('periode')) {
            $query->where('periode_id', (int) $request->input('periode'));
        }
        if ($request->filled('q')) {
            $cari = (string) $request->input('q');
            $query->where(function ($q) use ($cari) {
                $q->where('deskripsi', 'like', "%{$cari}%")
                    ->orWhere('user_name', 'like', "%{$cari}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('aktivitas.index', [
            'logs' => $logs,
            'fiturList' => ['Kriteria', 'Alternatif', 'Matriks', 'AHP', 'Bobot', 'Periode', 'User', 'Data'],
            'aksiList' => ['tambah', 'ubah', 'hapus'],
            'periodes' => Periode::orderByDesc('tahun')->get(),
            'filter' => [
                'fitur' => (string) $request->input('fitur', ''),
                'aksi' => (string) $request->input('aksi', ''),
                'periode' => (string) $request->input('periode', ''),
                'q' => (string) $request->input('q', ''),
            ],
        ]);
    }
}
