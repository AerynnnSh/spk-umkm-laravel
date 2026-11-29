<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('alternatifs', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('jenis_usaha');
            $table->json('marketplace');
            // Kolom tambahan: atribut sumber dari data Excel, diperlukan
            // form Alternatif dan tampilan detail (lihat CONTRACT.md).
            $table->date('tanggal_daftar')->nullable();
            $table->string('legalitas')->nullable();
            $table->integer('jumlah_karyawan')->nullable();
            $table->boolean('facebook')->default(false);
            $table->boolean('instagram')->default(false);
            $table->string('rantai_usaha')->nullable();
            $table->boolean('nasabah_simpanan')->default(false);
            $table->boolean('nasabah_pinjaman')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('alternatifs');
    }
};
