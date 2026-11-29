<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Nasabah simpanan/pinjaman: boolean (hanya BRI = true) -> string
     * BRI/BANK LAIN/BELUM (Space). Boolean tidak bisa membedakan BANK
     * LAIN dari BELUM, jadi 16 sel BANK LAIN tampil 'BELUM'.
     * Konversi data lama dijaga: hanya '1'/'0' yang diubah; nilai
     * string yang sudah benar (mis. 'BANK LAIN' dari re-import .sql)
     * dibiarkan apa adanya.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE alternatifs MODIFY nasabah_simpanan VARCHAR(20) NULL");
        DB::statement("ALTER TABLE alternatifs MODIFY nasabah_pinjaman VARCHAR(20) NULL");
        DB::statement("UPDATE alternatifs SET nasabah_simpanan = CASE nasabah_simpanan WHEN '1' THEN 'BRI' WHEN '0' THEN 'BELUM' ELSE nasabah_simpanan END");
        DB::statement("UPDATE alternatifs SET nasabah_pinjaman = CASE nasabah_pinjaman WHEN '1' THEN 'BRI' WHEN '0' THEN 'BELUM' ELSE nasabah_pinjaman END");
    }

    /**
     * Batalkan migrasi (boolean tidak bisa menyimpan BANK LAIN).
     */
    public function down(): void
    {
        DB::statement("UPDATE alternatifs SET nasabah_simpanan = CASE nasabah_simpanan WHEN 'BRI' THEN '1' ELSE '0' END");
        DB::statement("UPDATE alternatifs SET nasabah_pinjaman = CASE nasabah_pinjaman WHEN 'BRI' THEN '1' ELSE '0' END");
        DB::statement("ALTER TABLE alternatifs MODIFY nasabah_simpanan TINYINT(1) NOT NULL DEFAULT 0");
        DB::statement("ALTER TABLE alternatifs MODIFY nasabah_pinjaman TINYINT(1) NOT NULL DEFAULT 0");
    }
};
