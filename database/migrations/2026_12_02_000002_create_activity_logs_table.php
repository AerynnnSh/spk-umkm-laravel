<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log aktivitas (audit trail) — permintaan Lian 2 Des 2026.
     *
     * Setiap perubahan data (tambah / ubah / hapus) di semua fitur
     * dicatat: siapa pelakunya, kapan, di fitur apa, data apa yang
     * diubah, dan nilai lama → nilai baru. Dicatat otomatis oleh
     * trait LogsActivity (model Kriteria, Alternatif, User, Periode)
     * dan oleh controller untuk aksi borongan (perbandingan AHP,
     * matriks, bobot manual, reset, salin periode) supaya satu aksi
     * pengguna tercatat sebagai SATU baris log, bukan ratusan baris.
     *
     * Yang TIDAK dicatat: pembacaan halaman, login/logout, dan
     * hitung ulang skor (hasil_perhitungans dihitung ulang tiap
     * halaman dibuka — itu bukan perubahan data oleh pengguna).
     */
    public function up(): void
    {
        if (Schema::hasTable('activity_logs')) {
            return;
        }

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name');
            $table->string('aksi', 20); // tambah | ubah | hapus
            $table->string('fitur', 50); // Kriteria | Alternatif | Matriks | AHP | Bobot | Periode | User | Data
            $table->text('deskripsi');
            $table->json('perubahan')->nullable(); // {field: [lama, baru]}
            $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
