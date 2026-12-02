<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History per periode (setahun sekali) — feedback dosen 2 Des 2026.
     *
     * Sebelum patch ini, aplikasi hanya punya SATU set data: ubah bobot
     * atau data UMKM berarti data lama tertimpa dan tidak bisa dilihat
     * lagi. Setelah patch ini:
     *
     * - Tabel `periodes`: satu baris per tahun (mis. 2026), satu periode
     *   ditandai aktif. Semua halaman (Dashboard, Kriteria, Alternatif,
     *   Matriks, AHP, Perhitungan, Ranking) menampilkan data periode
     *   aktif; halaman Riwayat Periode menampilkan periode-periode lama
     *   (read-only) beserta ringkasannya.
     * - Kolom `periode_id` di 5 tabel domain. Kode kriteria / UMKM yang
     *   tadinya unik global menjadi unik PER PERIODE, supaya periode
     *   baru boleh memakai kode C1–C5 / A1–A60 yang sama.
     * - Backfill: data yang sudah ada dimasukkan ke Periode 2026
     *   ("Periode 2026 — data pendaftar 2025–2026") dan periode itu
     *   dijadikan aktif, jadi database lama tetap jalan tanpa
     *   perubahan data.
     *
     * Migrasi ini sengaja idempotent (aman dijalankan ulang): setiap
     * langkah mengecek dulu apakah tabel/kolom/index-nya sudah ada.
     * Alasannya: database lama bisa berasal dari impor spk_umkm.sql
     * (index unik kode di sana bernama `kode`, bukan
     * `kriterias_kode_unique` seperti hasil `migrate`), dan DDL MySQL
     * tidak transaksional — kalau migrasi gagal di tengah jalan,
     * sebagian perubahan sudah tersimpan.
     */
    public function up(): void
    {
        if (! Schema::hasTable('periodes')) {
            Schema::create('periodes', function (Blueprint $table) {
                $table->id();
                $table->integer('tahun')->unique();
                $table->string('nama')->nullable();
                $table->boolean('aktif')->default(false);
                $table->timestamps();
            });
        }

        // Periode awal untuk data yang sudah ada. Tahun 2026 karena
        // data kanonis berisi pendaftar 2025–2026.
        $periode = DB::table('periodes')->where('tahun', 2026)->first();
        $periodeId = $periode
            ? $periode->id
            : DB::table('periodes')->insertGetId([
                'tahun' => 2026,
                'nama' => 'Periode 2026',
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $tabelDomain = ['kriterias', 'alternatifs', 'matriks_keputusan', 'perbandingan_ahp', 'hasil_perhitungans'];
        foreach ($tabelDomain as $tabel) {
            if (! Schema::hasColumn($tabel, 'periode_id')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->foreignId('periode_id')->nullable()->after('id')
                        ->constrained('periodes')->cascadeOnDelete();
                });
            }
            DB::table($tabel)->whereNull('periode_id')->update(['periode_id' => $periodeId]);
        }

        // Kode unik PER PERIODE (bukan lagi unik global), supaya
        // periode baru boleh memakai kode yang sama. Nama index unik
        // lama berbeda tergantung asal database: `kriterias_kode_unique`
        // kalau tabel dibuat `migrate`, `kode` kalau dibuat impor
        // spk_umkm.sql (UNIQUE inline). Hapus yang mana pun yang ada.
        $this->gantiUniqueKode('kriterias');
        $this->gantiUniqueKode('alternatifs');
    }

    /**
     * Ganti unique global pada kolom `kode` menjadi unique komposit
     * (periode_id, kode). Aman dijalankan ulang.
     */
    protected function gantiUniqueKode(string $tabel): void
    {
        $komposit = "{$tabel}_periode_id_kode_unique";

        foreach (["{$tabel}_kode_unique", 'kode'] as $indexLama) {
            if (Schema::hasIndex($tabel, $indexLama)) {
                Schema::table($tabel, function (Blueprint $table) use ($indexLama) {
                    $table->dropUnique($indexLama);
                });
            }
        }

        if (! Schema::hasIndex($tabel, $komposit)) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->unique(['periode_id', 'kode']);
            });
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        foreach (['kriterias', 'alternatifs'] as $tabel) {
            $komposit = "{$tabel}_periode_id_kode_unique";
            if (Schema::hasIndex($tabel, $komposit)) {
                Schema::table($tabel, function (Blueprint $table) use ($komposit) {
                    $table->dropUnique($komposit);
                });
            }
            if (! Schema::hasIndex($tabel, 'kode')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->unique('kode');
                });
            }
        }

        foreach (['hasil_perhitungans', 'perbandingan_ahp', 'matriks_keputusan', 'alternatifs', 'kriterias'] as $tabel) {
            if (Schema::hasColumn($tabel, 'periode_id')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->dropForeign(['periode_id']);
                    $table->dropColumn('periode_id');
                });
            }
        }

        Schema::dropIfExists('periodes');
    }
};
