<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom skala_penilaian (teks skala dari sheet Kriteria, seperti
     * yang ditampilkan Space di tabel Kriteria) + backfill 5 nilai
     * kanonis agar database yang sudah ada ikut sama dengan Space.
     */
    public function up(): void
    {
        Schema::table('kriterias', function (Blueprint $table) {
            $table->string('skala_penilaian')->nullable()->after('nama');
        });

        $skala = [
            'C1' => '1 = belum ada · 2 = izin usaha / NPWP · 3 = PIRT (IRT) · 4 = Halal',
            'C2' => 'Angka asli (orang)',
            'C3' => '0–3 = jumlah kanal yang dimiliki (Facebook, Instagram, marketplace bernama)',
            'C4' => '1 = reseller / lainnya · 2 = supplier · 3 = produksi',
            'C5' => '0–2 = jumlah status nasabah BRI (simpanan, pinjaman)',
        ];
        foreach ($skala as $kode => $nilai) {
            DB::table('kriterias')->where('kode', $kode)->update(['skala_penilaian' => $nilai]);
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('kriterias', function (Blueprint $table) {
            $table->dropColumn('skala_penilaian');
        });
    }
};
