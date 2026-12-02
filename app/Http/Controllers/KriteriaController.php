<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RefreshesHasilPerhitungan;
use App\Models\ActivityLog;
use App\Models\Alternatif;
use App\Models\HasilPerhitungan;
use App\Models\Kriteria;
use App\Models\MatriksKeputusan;
use App\Models\PerbandinganAhp;
use App\Models\Periode;
use Database\Seeders\AhpSeeder;
use Database\Seeders\AlternatifSeeder;
use Database\Seeders\HasilPerhitunganSeeder;
use Database\Seeders\KriteriaSeeder;
use Database\Seeders\MatriksSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KriteriaController extends Controller
{
    use RefreshesHasilPerhitungan;

    /**
    /**
     * Toleransi validasi total bobot. Bobot seed (4 desimal) berjumlah
     * 0,9999 karena pembulatan, jadi total tidak boleh disamakan persis
     * dengan 1,00 (== 1.0 akan menolak data seed yang sah).
     */
    public const TOLERANSI_TOTAL_BOBOT = 0.001;

    public function index(Request $request): View
    {
        $kriterias = Kriteria::orderBy('kode')->get();

        // Mode Ubah: ?edit=<id> memuat data kriteria itu ke kartu form
        // inline di bawah tabel. Tanpa ?edit, form dalam mode Tambah.
        $editKriteria = null;
        if ($request->filled('edit')) {
            $editKriteria = Kriteria::find($request->input('edit'));
        }

        return view('kriteria.index', compact('kriterias', 'editKriteria'));
    }

    /**
     * Form Tambah/Ubah kriteria sudah inline di halaman index,
     * jadi route ini hanya mengarahkan ke sana.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('kriteria.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), $this->rules(), $this->messages());
        if ($validator->fails()) {
            return redirect()->route('kriteria.index')
                ->withErrors($validator)->withInput();
        }

        $kriteria = Kriteria::create($validator->validated());

        // Kriteria baru langsung dapat baris perbandingan AHP + bobot
        // AHP dihitung ulang (lihat seedPerbandinganAHP), supaya
        // halaman tidak 500 dan bobot tersimpan tetap konsisten.
        $this->seedPerbandinganAHP($kriteria);

        $this->cekTotalBobot();

        return redirect()->route('kriteria.index')
            ->with('sukses', 'Kriteria berhasil ditambahkan.');
    }

    /**
     * Form Tambah/Ubah kriteria sudah inline di halaman index,
     * jadi route ini hanya mengarahkan ke sana (dengan ?edit=id).
     */
    public function edit(Kriteria $kriteria): RedirectResponse
    {
        return redirect()->route('kriteria.index', ['edit' => $kriteria->id]);
    }

    public function update(Request $request, Kriteria $kriteria): RedirectResponse
    {
        $validator = Validator::make($request->all(), $this->rules($kriteria), $this->messages());
        if ($validator->fails()) {
            return redirect()->route('kriteria.index', ['edit' => $kriteria->id])
                ->withErrors($validator)->withInput();
        }

        $kriteria->update($validator->validated());

        // Validasi total bobot = 1,00 (dengan toleransi pembulatan 4 desimal).
        $total = (float) Kriteria::sum('bobot');
        if (abs($total - 1.0) > self::TOLERANSI_TOTAL_BOBOT) {
            return redirect()->route('kriteria.index', ['edit' => $kriteria->id])
                ->withInput()
                ->withErrors(['bobot' => 'Total bobot harus 1,00. Total saat ini: ' . number_format($total, 4, ',', '.') . '.']);
        }

        return redirect()->route('kriteria.index')
            ->with('sukses', 'Kriteria berhasil diperbarui.');
    }

    public function destroy(Kriteria $kriteria): RedirectResponse
    {
        if (Kriteria::count() <= 1) {
            return back()->withErrors(['hapus' => 'Tidak dapat menghapus kriteria terakhir.']);
        }

        // Matriks keputusan & perbandingan AHP terkait ikut terhapus
        // lewat foreign key cascade di database.
        $kriteria->delete();

        return redirect()->route('kriteria.index')
            ->with('sukses', 'Kriteria berhasil dihapus.');
    }

    /**
     * Reset ke data awal dari file Excel: kosongkan data PERIODE AKTIF
     * saja (BUKAN users, dan BUKAN periode lain — history tahun lalu
     * tetap tersimpan), lalu jalankan ulang 5 seeder terkait. Seeder
     * memakai updateOrCreate sehingga aman dijalankan ulang, dan data
     * baru masuk ke periode aktif lewat hook BelongsToPeriode.
     */
    public function reset(): RedirectResponse
    {
        $tahun = Periode::aktif()?->tahun ?? '';

        // Hapus + seed ulang dibungkus tanpaLog: seeder membuat
        // ratusan baris (60 UMKM, 300 nilai matriks, ...) — dicatat
        // sebagai SATU baris "Reset data", bukan ratusan baris.
        ActivityLog::tanpaLog(function () {
            // Hapus data periode aktif saja (global scope membatasi query
            // ke periode aktif). Urutan aman FK: anak dulu, lalu induk.
            HasilPerhitungan::query()->delete();
            MatriksKeputusan::query()->delete();
            PerbandinganAhp::query()->delete();
            Alternatif::query()->delete();
            Kriteria::query()->delete();

            Artisan::call('db:seed', ['--class' => KriteriaSeeder::class]);
            Artisan::call('db:seed', ['--class' => AlternatifSeeder::class]);
            Artisan::call('db:seed', ['--class' => MatriksSeeder::class]);
            Artisan::call('db:seed', ['--class' => AhpSeeder::class]);
            Artisan::call('db:seed', ['--class' => HasilPerhitunganSeeder::class]);
        });

        ActivityLog::catat(
            'ubah',
            'Data',
            'Reset data Periode '.$tahun.' ke data awal dari file Excel (60 UMKM, 5 kriteria). Periode lain tidak berubah.',
        );

        return redirect()->route('kriteria.index')
            ->with('sukses', 'Data periode '.$tahun.' dikembalikan ke data awal dari file Excel: 60 UMKM dan 5 kriteria. Periode lain tidak berubah.');
    }

    /**
     * Aturan validasi form kriteria (dipakai store + update).
     */
    protected function rules(?Kriteria $kriteria = null): array
    {
        return [
            'kode' => [
                'required', 'string', 'max:10',
                // Kode unik PER PERIODE (bukan global): periode baru
                // boleh memakai kode yang sama dengan periode lama.
                $kriteria
                    ? Rule::unique('kriterias', 'kode')->ignore($kriteria->id)->where('periode_id', Periode::idAktif())
                    : Rule::unique('kriterias', 'kode')->where('periode_id', Periode::idAktif()),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'skala_penilaian' => ['nullable', 'string', 'max:255'],
            'jenis' => ['required', 'in:benefit,cost'],
            'bobot' => ['required', 'numeric', 'between:0,1'],
            'sumber_data' => ['nullable', 'string', 'max:255'],
            'alasan' => ['nullable', 'string'],
        ];
    }

    /**
     * Pesan validasi Bahasa Indonesia.
     */
    protected function messages(): array
    {
        return [
            'kode.required' => 'Kode kriteria wajib diisi.',
            'kode.unique' => 'Kode kriteria sudah dipakai.',
            'nama.required' => 'Nama kriteria wajib diisi.',
            'jenis.required' => 'Jenis kriteria wajib dipilih.',
            'jenis.in' => 'Jenis kriteria harus benefit atau cost.',
            'bobot.required' => 'Bobot wajib diisi.',
            'bobot.numeric' => 'Bobot harus berupa angka.',
            'bobot.between' => 'Bobot harus antara 0 dan 1.',
        ];
    }

    /**
     * Siapkan kriteria baru supaya matriks AHP lengkap dan bobot konsisten.
     *
     * Tanpa ini, tambah kriteria 500 di semua halaman (bug 29 Nov 2026):
     * bangunMatriksKanonikDariDb mencari baris perbandingan untuk
     * kriteria baru dan tidak menemukannya. Perbandingan baru diisi 1
     * (sama penting) terhadap semua kriteria termasuk dirinya sendiri;
     * bobot AHP lalu dihitung ulang dan ditulis ke kolom bobot semua
     * kriteria (pola yang sama seperti AhpController saat perbandingan
     * disimpan). Tanpa penulisan ulang bobot, bobot tersimpan (lama +
     * ketikan user) menyimpang dari bobot AHP sehingga jalur override
     * manual terpicu dengan total bobot > 1,00 dan skor SAW ikut salah.
     * Manager bisa mengubah perbandingan kriteria baru lewat halaman AHP.
     */
    protected function seedPerbandinganAHP(Kriteria $baru): void
    {
        $semua = Kriteria::orderBy('kode')->get();

        foreach ($semua as $lain) {
            PerbandinganAhp::updateOrCreate(
                ['kriteria_a_id' => $baru->id, 'kriteria_b_id' => $lain->id],
                ['nilai' => 1]
            );
            PerbandinganAhp::updateOrCreate(
                ['kriteria_a_id' => $lain->id, 'kriteria_b_id' => $baru->id],
                ['nilai' => 1]
            );
        }

        $ahp = $this->hitungBobotAHPDariDb($semua);
        if ($ahp !== null) {
            // Bobot ditulis ulang dari hasil AHP — dibungkus tanpaLog
            // supaya tidak tercatat 5 baris "Mengubah Kriteria ..."
            // untuk satu aksi "Tambah kriteria" (yang sudah tercatat
            // lewat event created kriteria barunya).
            ActivityLog::tanpaLog(function () use ($semua, $ahp) {
                foreach ($semua as $i => $kriteria) {
                    $kriteria->update(['bobot' => $ahp['weights'][$i]]);
                }
            });
        }

        $this->refreshHasilPerhitungan();
    }

    /**
     * Peringatan (bukan penolakan) bila total bobot menyimpang dari 1,00
     * setelah tambah kriteria. Dipakai saat store; update memakai
     * validasi keras di atas.
     */
    protected function cekTotalBobot(): void
    {
        $total = (float) Kriteria::sum('bobot');
        if (abs($total - 1.0) > self::TOLERANSI_TOTAL_BOBOT) {
            session()->flash('peringatan', 'Total bobot saat ini ' . number_format($total, 4, ',', '.') . '. Total bobot harus 1,00.');
        }
    }
}
