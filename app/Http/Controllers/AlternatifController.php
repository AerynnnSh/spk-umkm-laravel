<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\MatriksKeputusan;
use App\Models\Periode;
use App\Services\SpkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AlternatifController extends Controller
{
    use RefreshesHasilPerhitungan;
    /**
     * Pilihan marketplace pada form (checkbox).
     */
    public const MARKETPLACE_PILIHAN = [
        'Shopee',
        'Tokopedia',
        'TikTok Shop',
        'Lazada',
        'Bukalapak',
        'Blibli',
    ];

    public function index(Request $request): View
    {
        // Skor + peringkat SAW dihitung ulang agar kolom Skor/Peringkat
        // di Blade selalu konsisten dengan data matriks saat ini.
        $data = $this->refreshHasilPerhitungan();
        $kriterias = $data['kriterias'];
        $scores = $data['scores'];
        $ranking = $data['ranking'];

        $query = Alternatif::query();

        // Nama input pencarian di Blade adalah "search".
        $search = (string) $request->input('search', '');
        if ($request->filled('search')) {
            $cari = $search;
            $query->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kode', 'like', "%{$cari}%");
            });
        }

        $filterJenis = $request->filled('jenis_usaha')
            ? (string) $request->input('jenis_usaha')
            : null;
        if ($filterJenis !== null) {
            $query->where('jenis_usaha', $filterJenis);
        }

        // Urutan numerik berdasarkan kode (A1, A2, ..., A10, ...),
        // bukan leksikografis (A1, A10, A11, ..., A2).
        // SEMUA baris ditampilkan dalam satu tabel scroll (seperti Space):
        // tanpa pagination agar hitungan "Menampilkan X dari Y" konsisten
        // dan pencarian/filter tetap bekerja di server.
        $alternatifs = $query->orderByRaw('CAST(SUBSTRING(kode, 2) AS UNSIGNED)')->get();

        // Tempel skor + peringkat pada tiap model agar Blade bisa memakai
        // $alt->skor dan $alt->peringkat (bukan atribut model asli).
        // Skor TAMPIL (4 desimal) dari trait — bukan skor mentah.
        $alternatifs->transform(function ($alt) use ($scores, $ranking) {
            $alt->setAttribute('skor', $scores[$alt->id] ?? 0.0);
            $alt->setAttribute('peringkat', $ranking[$alt->id] ?? null);

            return $alt;
        });

        $jenisUsaha = Alternatif::distinct()->orderBy('jenis_usaha')->pluck('jenis_usaha');

        // Matriks keputusan 2D: $matriks[$altId][$kritId] => nilai.
        $matriks = [];
        foreach (MatriksKeputusan::all() as $row) {
            $matriks[$row->alternatif_id][$row->kriteria_id] = (float) $row->nilai;
        }

        $totalUmkm = Alternatif::count();

        return view('alternatif.index', compact('alternatifs', 'jenisUsaha', 'kriterias', 'matriks', 'search', 'filterJenis', 'totalUmkm'));
    }

    public function create(): View
    {
        return view('alternatif.create', [
            'marketplacePilihan' => self::MARKETPLACE_PILIHAN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAlternatif($request);

        $alternatif = Alternatif::create($validated);

        $this->simpanNilaiMatriks($alternatif, $validated);

        return redirect()->route('alternatif.index')
            ->with('sukses', 'UMKM berhasil ditambahkan.');
    }

    /**
     * Drill-down: kontribusi C1-C5 satu UMKM terhadap skor SAW-nya.
     */
    public function show(Alternatif $alternatif): View
    {
        $data = $this->refreshHasilPerhitungan();
        $scores = $data['scores'];
        $ranking = $data['ranking'];

        // Kontribusi tampil per kriteria (kode, nama, mentah, maks,
        // ternormalisasi, bobot, kontribusi) dari trait — dihitung dari
        // bobot AHP presisi penuh, jadi jumlah kontribusi tampil =
        // skor tampil (kecuali residu 0,0001, mis. A56).
        $kontribusi = $data['kontribusi'][$alternatif->id] ?? [];

        // $skor TAMPIL (4 desimal, bukan mentah) dan $peringkat
        // (int|null) — bukan model HasilPerhitungan, agar Blade bisa
        // mencetaknya langsung.
        $skor = $scores[$alternatif->id] ?? 0.0;
        $peringkat = $ranking[$alternatif->id] ?? null;
        $totalUmkm = Alternatif::count();

        return view('alternatif.show', compact('alternatif', 'kontribusi', 'skor', 'peringkat', 'totalUmkm'));
    }

    public function edit(Alternatif $alternatif): View
    {
        // Marketplace di luar 6 pilihan baku dikembalikan sebagai teks
        // "marketplace_lainnya" agar form edit menampilkannya lagi
        // (saat simpan, teks itu digabung ke kolom marketplace).
        $marketplace = is_array($alternatif->marketplace) ? $alternatif->marketplace : [];
        $lainnya = array_values(array_diff($marketplace, self::MARKETPLACE_PILIHAN));
        $alternatif->setAttribute('marketplace_lainnya', implode(', ', $lainnya));

        return view('alternatif.edit', [
            'alternatif' => $alternatif,
            'marketplacePilihan' => self::MARKETPLACE_PILIHAN,
        ]);
    }

    public function update(Request $request, Alternatif $alternatif): RedirectResponse
    {
        $validated = $this->validateAlternatif($request, $alternatif);

        $alternatif->update($validated);

        $this->simpanNilaiMatriks($alternatif, $validated);

        return redirect()->route('alternatif.index')
            ->with('sukses', 'UMKM berhasil diperbarui.');
    }

    public function destroy(Alternatif $alternatif): RedirectResponse
    {
        if (Alternatif::count() <= 1) {
            return back()->withErrors(['hapus' => 'Tidak dapat menghapus UMKM terakhir.']);
        }

        // Matriks keputusan & hasil perhitungan terkait ikut terhapus
        // lewat foreign key cascade di database.
        $alternatif->delete();

        return redirect()->route('alternatif.index')
            ->with('sukses', 'UMKM berhasil dihapus.');
    }

    /**
     * Validasi form alternatif + normalisasi field sumber menjadi
     * nilai matriks C1-C5 (disimpan di $validated['matriks']).
     */
    protected function validateAlternatif(Request $request, ?Alternatif $alternatif = null): array
    {
        // Tanggal daftar di form berupa teks tt/bb/tttt (Space). Konversi
        // ke Y-m-d sebelum validasi; format lain ditolak dengan pesan
        // yang sama seperti Space (boleh dikosongkan).
        $tglRaw = trim((string) $request->input('tanggal_daftar', ''));
        if ($tglRaw !== '') {
            if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $tglRaw, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $request->merge(['tanggal_daftar' => sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1])]);
            } else {
                throw ValidationException::withMessages([
                    'tanggal_daftar' => 'Format tanggal harus tt/bb/tttt, contoh 01/12/2026. Perbaiki tanggal atau kosongkan kolom ini.',
                ]);
            }
        }

        $data = $request->validate([
            'kode' => [
                'required', 'string', 'max:10',
                // Kode unik PER PERIODE (bukan global): periode baru
                // boleh memakai kode yang sama dengan periode lama.
                $alternatif
                    ? Rule::unique('alternatifs', 'kode')->ignore($alternatif->id)->where('periode_id', Periode::idAktif())
                    : Rule::unique('alternatifs', 'kode')->where('periode_id', Periode::idAktif()),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_usaha' => ['required', 'string', 'max:255'],
            'jenis_usaha_lainnya' => ['nullable', 'string', 'max:255'],
            'tanggal_daftar' => ['nullable', 'date'],
            'legalitas' => ['nullable', 'string', 'max:255'],
            'jumlah_karyawan' => ['nullable', 'integer', 'min:0'],
            'facebook' => ['nullable', 'boolean'],
            'instagram' => ['nullable', 'boolean'],
            'marketplace' => ['nullable', 'array'],
            'marketplace.*' => ['string', 'max:255'],
            'marketplace_lainnya' => ['nullable', 'string', 'max:255'],
            'rantai_usaha' => ['nullable', 'string', 'max:255'],
            'nasabah_simpanan' => ['nullable', 'in:BRI,BANK LAIN,BELUM'],
            'nasabah_pinjaman' => ['nullable', 'in:BRI,BANK LAIN,BELUM'],
        ], [
            'kode.required' => 'Kode UMKM wajib diisi.',
            'kode.unique' => 'Kode UMKM sudah dipakai.',
            'nama.required' => 'Nama UMKM wajib diisi.',
            'jenis_usaha.required' => 'Jenis usaha wajib diisi.',
            'jumlah_karyawan.min' => 'Jumlah karyawan tidak boleh negatif.',
        ]);

        // Jenis usaha LAINNYA -> teks bebas wajib.
        if (strtoupper((string) ($data['jenis_usaha'] ?? '')) === 'LAINNYA') {
            if (empty($data['jenis_usaha_lainnya'])) {
                throw ValidationException::withMessages([
                    'jenis_usaha_lainnya' => 'Jenis usaha lainnya wajib diisi.',
                ]);
            }
            $data['jenis_usaha'] = $data['jenis_usaha_lainnya'];
        }
        unset($data['jenis_usaha_lainnya']);

        // Marketplace: gabung checkbox + teks bebas (dipisah koma).
        $marketplace = $data['marketplace'] ?? [];
        if (! empty($data['marketplace_lainnya'])) {
            $tambahan = array_map('trim', explode(',', $data['marketplace_lainnya']));
            $marketplace = array_values(array_unique(array_merge($marketplace, array_filter($tambahan))));
        }
        unset($data['marketplace_lainnya']);
        $data['marketplace'] = $marketplace;

        // Hitung nilai matriks C1-C5 dari field sumber.
        $data['matriks'] = $this->hitungNilaiMatriks($data);

        return $data;
    }

    /**
     * Konversi field sumber menjadi nilai matriks sesuai skala kriteria.
     *
     * C1 legalitas: BELUM=1, NPWP / IJIN USAHA=2, IRT=3, HALAL=4.
     * C2 jumlah karyawan: angka asli.
     * C3 pemasaran digital: facebook + instagram + (marketplace bernama ? 1 : 0).
     * C4 rantai usaha: RESELLER / LAINNYA=1, SUPPLIER=2, PRODUKSI=3.
     * C5 status nasabah BRI: (simpanan BRI ? 1 : 0) + (pinjaman BRI ? 1 : 0).
     *
     * @return array<string, float> dipetakan per kode kriteria (C1..C5).
     */
    protected function hitungNilaiMatriks(array $data): array
    {
        $legalitas = strtoupper((string) ($data['legalitas'] ?? ''));
        $c1 = match ($legalitas) {
            'HALAL' => 4,
            'IRT' => 3,
            'NPWP', 'IJIN USAHA' => 2,
            default => 1,
        };

        $c2 = (int) ($data['jumlah_karyawan'] ?? 0);

        $marketplaceBernama = count(array_filter(
            $data['marketplace'] ?? [],
            fn ($m) => strtoupper((string) $m) !== 'LAINNYA'
        )) > 0;
        $c3 = (int) ! empty($data['facebook'])
            + (int) ! empty($data['instagram'])
            + (int) $marketplaceBernama;

        $rantai = strtoupper((string) ($data['rantai_usaha'] ?? ''));
        $c4 = match ($rantai) {
            'PRODUKSI' => 3,
            'SUPPLIER' => 2,
            default => 1,
        };

        $c5 = (int) (strtoupper((string) ($data['nasabah_simpanan'] ?? '')) === 'BRI')
            + (int) (strtoupper((string) ($data['nasabah_pinjaman'] ?? '')) === 'BRI');

        return ['C1' => (float) $c1, 'C2' => (float) $c2, 'C3' => (float) $c3, 'C4' => (float) $c4, 'C5' => (float) $c5];
    }

    /**
     * Simpan (upsert) nilai matriks C1-C5 untuk satu alternatif.
     * Hanya kriteria yang masih ada di database yang disimpan.
     */
    protected function simpanNilaiMatriks(Alternatif $alternatif, array $data): void
    {
        $kriterias = Kriteria::orderBy('kode')->get();

        foreach ($kriterias as $kriteria) {
            if (! array_key_exists($kriteria->kode, $data['matriks'])) {
                continue;
            }

            MatriksKeputusan::updateOrCreate(
                ['alternatif_id' => $alternatif->id, 'kriteria_id' => $kriteria->id],
                ['nilai' => $data['matriks'][$kriteria->kode]]
            );
        }
    }
}
