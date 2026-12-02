<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris = satu perubahan data oleh satu pengguna.
 *
 * Dicatat otomatis (trait LogsActivity) untuk tambah/ubah/hapus
 * Kriteria, Alternatif, User, dan Periode; dan dicatat manual lewat
 * catat() untuk aksi borongan (AHP, matriks, bobot, reset, salin
 * periode) supaya satu aksi tercatat sebagai satu baris.
 */
class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'aksi',
        'fitur',
        'deskripsi',
        'perubahan',
        'periode_id',
    ];

    protected $casts = [
        'perubahan' => 'array',
    ];

    /**
     * Penahan log sementara (counter, bukan boolean, supaya
     * pemanggilan bersarang tetap aman). Dipakai saat satu aksi
     * pengguna menyimpan banyak baris sekaligus (salin periode,
     * reset, simpan AHP/matriks) — baris-baris itu TIDAK dicatat
     * satu per satu; controller mencatat satu ringkasan sebagai gantinya.
     */
    public static int $tahanLog = 0;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /**
     * Catat satu baris log. Diam-diam tidak mencatat bila:
     * - log sedang ditahan (tanpaLog),
     * - tidak ada pengguna login (seeder, console, migrate),
     * - tabel activity_logs belum ada (kode baru, migrate belum jalan).
     */
    public static function catat(
        string $aksi,
        string $fitur,
        string $deskripsi,
        ?array $perubahan = null,
        ?int $periodeId = null,
    ): ?self {
        if (static::$tahanLog > 0) {
            return null;
        }

        $user = auth()->user();
        if (! $user) {
            return null;
        }

        if (! static::tabelAda()) {
            return null;
        }

        return static::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'aksi' => $aksi,
            'fitur' => $fitur,
            'deskripsi' => $deskripsi,
            'perubahan' => $perubahan,
            'periode_id' => $periodeId ?? Periode::idAktif(),
        ]);
    }

    /**
     * Jalankan $cb tanpa mencatat log apa pun di dalamnya.
     */
    public static function tanpaLog(callable $cb): mixed
    {
        static::$tahanLog++;

        try {
            return $cb();
        } finally {
            static::$tahanLog--;
        }
    }

    /**
     * Format satu nilai untuk tampil di log (nilai lama / baru).
     * Angka desimal tampil gaya Indonesia (0,3390), boolean jadi
     * Ya/Tidak, array jadi daftar koma, tanggal jadi tt/bb/tttt.
     */
    public static function formatNilai(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '(kosong)';
        }
        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }
        if (is_array($nilai)) {
            return $nilai === [] ? '(kosong)' : implode(', ', array_map(fn ($v) => static::formatNilai($v), $nilai));
        }
        if (is_numeric($nilai)) {
            $angka = (float) $nilai;
            if (abs($angka - round($angka)) < 0.0000001) {
                return (string) (int) $angka;
            }

            return rtrim(rtrim(number_format($angka, 4, ',', ''), '0'), ',');
        }
        if (is_string($nilai) && preg_match('#^\d{4}-\d{2}-\d{2}$#', $nilai)) {
            return substr($nilai, 8, 2).'/'.substr($nilai, 5, 2).'/'.substr($nilai, 0, 4);
        }
        $teks = (string) $nilai;

        return mb_strlen($teks) > 60 ? mb_substr($teks, 0, 60).'…' : $teks;
    }

    protected static ?bool $tabelAdaCache = null;

    protected static function tabelAda(): bool
    {
        if (static::$tabelAdaCache === null) {
            try {
                static::$tabelAdaCache = Schema::hasTable('activity_logs');
            } catch (\Throwable) {
                static::$tabelAdaCache = false;
            }
        }

        return static::$tabelAdaCache;
    }
}
