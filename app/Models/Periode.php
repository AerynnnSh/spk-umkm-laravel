<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\SpkService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Periode extends Model
{
    use LogsActivity;

    public function fiturLog(): string
    {
        return 'Periode';
    }

    public function labelLog(): string
    {
        return 'Periode '.$this->tahun;
    }

    public function labelAtributLog(): array
    {
        return [
            'tahun' => 'Tahun',
            'nama' => 'Nama',
            'aktif' => 'Aktif',
        ];
    }

    protected $table = 'periodes';

    protected $fillable = [
        'tahun',
        'nama',
        'aktif',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'aktif' => 'boolean',
    ];

    /**
     * Periode aktif (satu-satunya yang ditampilkan di semua halaman
     * perhitungan). null bila belum ada periode sama sekali.
     */
    public static function aktif(): ?self
    {
        return static::where('aktif', true)->orderByDesc('tahun')->first();
    }

    public static function idAktif(): ?int
    {
        return static::aktif()?->id;
    }

    /**
     * Jadikan periode ini aktif; periode lain dinonaktifkan.
     * Dicatat sebagai SATU baris log ("Mengaktifkan Periode X"),
     * bukan dua baris ubah kolom aktif.
     */
    public function aktifkan(): void
    {
        ActivityLog::tanpaLog(function () {
            DB::transaction(function () {
                static::where('id', '!=', $this->id)->update(['aktif' => false]);
                $this->update(['aktif' => true]);
            });
        });

        ActivityLog::catat(
            'ubah',
            'Periode',
            'Mengaktifkan Periode '.$this->tahun.' — semua halaman menampilkan data periode ini.',
        );
    }

    /**
     * Ringkasan satu periode (dipakai halaman Riwayat + perbandingan
     * antar periode). Dihitung dari data periode itu sendiri — tanpa
     * peduli periode mana yang sedang aktif — jadi history tidak
     * pernah berubah walau periode aktif berganti.
     *
     * @return array{tahun: int, nama: string, jumlah_umkm: int, jumlah_kriteria: int, rata_saw: float, layak: int, rank1_kode: string, rank1_nama: string, rank1_skor: float, cr: float|null, bobot: array<int, float>}
     */
    public function ringkasan(): array
    {
        $tanpaScope = fn ($model) => $model::withoutGlobalScopes();

        $kriterias = $tanpaScope(Kriteria::class)->where('periode_id', $this->id)->orderBy('kode')->get();
        $alternatifs = $tanpaScope(Alternatif::class)->where('periode_id', $this->id)->get();
        $hasil = $tanpaScope(HasilPerhitungan::class)->where('periode_id', $this->id)->get();

        $skor = $hasil->pluck('skor')->map(fn ($s) => (float) $s);
        $rank1 = $hasil->sortBy('peringkat')->first();
        $rank1Alt = $rank1
            ? $tanpaScope(Alternatif::class)->where('id', $rank1->alternatif_id)->first()
            : null;

        // Bobot + CR AHP periode ini (dihitung dari matriks
        // perbandingannya sendiri, bukan dari periode aktif).
        $bobot = [];
        $cr = null;
        if ($kriterias->isNotEmpty()) {
            $nilai = $tanpaScope(PerbandinganAhp::class)
                ->where('periode_id', $this->id)->get()
                ->groupBy(fn ($row) => $row->kriteria_a_id.'-'.$row->kriteria_b_id);
            $atas = [];
            foreach ($kriterias as $i => $a) {
                $atas[$i] = [];
                foreach ($kriterias as $j => $b) {
                    $atas[$i][$j] = (float) ($nilai->get($a->id.'-'.$b->id)?->first()?->nilai ?? 1);
                }
            }
            $ahp = (new SpkService())->hitungBobotAHP(SpkService::bangunMatriksKanonik($atas));
            $bobot = array_values($ahp['weights']);
            $cr = SpkService::bulatkan($ahp['cr']);
        }

        return [
            'tahun' => $this->tahun,
            'nama' => $this->nama ?: 'Periode '.$this->tahun,
            'jumlah_umkm' => $alternatifs->count(),
            'jumlah_kriteria' => $kriterias->count(),
            'rata_saw' => $skor->isNotEmpty() ? round($skor->avg(), 4) : 0.0,
            'layak' => $skor->filter(fn ($s) => $s >= SpkService::AMBANG_LAYAK)->count(),
            'rank1_kode' => $rank1Alt?->kode ?? '-',
            'rank1_nama' => $rank1Alt?->nama ?? '-',
            'rank1_skor' => $rank1 ? (float) $rank1->skor : 0.0,
            'cr' => $cr,
            'bobot' => $bobot,
        ];
    }

    /**
     * Salin seluruh data satu periode ke periode ini (kriteria +
     * perbandingan AHP + UMKM + matriks + hasil). Dipakai saat membuat
     * periode tahun baru: data tahun lalu jadi titik awal, lalu Admin
     * / Manager mengubah yang perlu diubah — history tahun lalu tetap
     * utuh karena yang disalin adalah baris BARU (id baru).
     */
    public function salinDari(self $sumber): array
    {
        $jumlah = ['kriteria' => 0, 'umkm' => 0, 'matriks' => 0, 'perbandingan' => 0, 'hasil' => 0];

        DB::transaction(function () use ($sumber, &$jumlah) {
            $tanpaScope = fn ($model) => $model::withoutGlobalScopes();

            // Kriteria dulu (dipetakan id lama -> id baru).
            $petaKriteria = [];
            foreach ($tanpaScope(Kriteria::class)->where('periode_id', $sumber->id)->orderBy('kode')->get() as $lama) {
                $baru = $lama->replicate();
                $baru->periode_id = $this->id;
                $baru->save();
                $petaKriteria[$lama->id] = $baru->id;
                $jumlah['kriteria']++;
            }

            // Perbandingan AHP (id kriteria dipetakan).
            foreach ($tanpaScope(PerbandinganAhp::class)->where('periode_id', $sumber->id)->get() as $lama) {
                $baru = $lama->replicate();
                $baru->periode_id = $this->id;
                $baru->kriteria_a_id = $petaKriteria[$lama->kriteria_a_id] ?? $lama->kriteria_a_id;
                $baru->kriteria_b_id = $petaKriteria[$lama->kriteria_b_id] ?? $lama->kriteria_b_id;
                $baru->save();
                $jumlah['perbandingan']++;
            }

            // UMKM (dipetakan id lama -> id baru).
            $petaAlternatif = [];
            foreach ($tanpaScope(Alternatif::class)->where('periode_id', $sumber->id)->get() as $lama) {
                $baru = $lama->replicate();
                $baru->periode_id = $this->id;
                $baru->save();
                $petaAlternatif[$lama->id] = $baru->id;
                $jumlah['umkm']++;
            }

            // Matriks keputusan (id UMKM + id kriteria dipetakan).
            foreach ($tanpaScope(MatriksKeputusan::class)->where('periode_id', $sumber->id)->get() as $lama) {
                $baru = $lama->replicate();
                $baru->periode_id = $this->id;
                $baru->alternatif_id = $petaAlternatif[$lama->alternatif_id] ?? $lama->alternatif_id;
                $baru->kriteria_id = $petaKriteria[$lama->kriteria_id] ?? $lama->kriteria_id;
                $baru->save();
                $jumlah['matriks']++;
            }

            // Hasil perhitungan (id UMKM dipetakan).
            foreach ($tanpaScope(HasilPerhitungan::class)->where('periode_id', $sumber->id)->get() as $lama) {
                $baru = $lama->replicate();
                $baru->periode_id = $this->id;
                $baru->alternatif_id = $petaAlternatif[$lama->alternatif_id] ?? $lama->alternatif_id;
                $baru->save();
                $jumlah['hasil']++;
            }
        });

        return $jumlah;
    }
}
