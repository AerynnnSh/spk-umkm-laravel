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
        Schema::create('perbandingan_ahp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_a_id')->constrained('kriterias')->cascadeOnDelete();
            $table->foreignId('kriteria_b_id')->constrained('kriterias')->cascadeOnDelete();
            $table->decimal('nilai', 10, 4);
            $table->unique(['kriteria_a_id', 'kriteria_b_id']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('perbandingan_ahp');
    }
};
