<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AhpController;
use App\Http\Controllers\AlternatifController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KriteriaController;
use App\Http\Controllers\MatriksController;
use App\Http\Controllers\PerhitunganController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\PrioritasController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route Autentikasi
|--------------------------------------------------------------------------
| Tidak ada route register / sign-up: akun hanya dibuat Admin dari dalam
| dashboard (atau disiapkan di database / seeder).
*/

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Kriteria: lihat semua peran; CRUD hanya Admin
    Route::get('/kriteria', [KriteriaController::class, 'index'])->name('kriteria.index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/kriteria/create', [KriteriaController::class, 'create'])->name('kriteria.create');
        Route::post('/kriteria', [KriteriaController::class, 'store'])->name('kriteria.store');
        Route::post('/kriteria/reset', [KriteriaController::class, 'reset'])->name('kriteria.reset');
        Route::get('/kriteria/{kriteria}/edit', [KriteriaController::class, 'edit'])->name('kriteria.edit');
        Route::put('/kriteria/{kriteria}', [KriteriaController::class, 'update'])->name('kriteria.update');
        Route::delete('/kriteria/{kriteria}', [KriteriaController::class, 'destroy'])->name('kriteria.destroy');
    });

    // Alternatif (UMKM): lihat + drill-down semua peran; CRUD hanya Admin.
    // Catatan: route /alternatif/create HARUS didaftarkan sebelum
    // /alternatif/{alternatif} agar "create" tidak ditangkap sebagai kode UMKM.
    Route::get('/alternatif', [AlternatifController::class, 'index'])->name('alternatif.index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/alternatif/create', [AlternatifController::class, 'create'])->name('alternatif.create');
        Route::post('/alternatif', [AlternatifController::class, 'store'])->name('alternatif.store');
        Route::get('/alternatif/{alternatif}/edit', [AlternatifController::class, 'edit'])->name('alternatif.edit');
        Route::put('/alternatif/{alternatif}', [AlternatifController::class, 'update'])->name('alternatif.update');
        Route::delete('/alternatif/{alternatif}', [AlternatifController::class, 'destroy'])->name('alternatif.destroy');
    });
    Route::get('/alternatif/{alternatif}', [AlternatifController::class, 'show'])->name('alternatif.show');

    // Matriks keputusan: lihat semua peran; ubah nilai + bobot hanya Admin
    Route::get('/matriks', [MatriksController::class, 'index'])->name('matriks.index');
    Route::put('/matriks', [MatriksController::class, 'update'])->name('matriks.update')
        ->middleware('role:admin');
    Route::post('/matriks/bobot', [MatriksController::class, 'updateBobot'])->name('matriks.bobot')
        ->middleware('role:admin');

    // AHP: lihat semua peran; ubah perbandingan HANYA Manager
    // (Admin melihat tabel read-only, ikut perilaku Space).
    Route::get('/ahp', [AhpController::class, 'index'])->name('ahp.index');
    Route::put('/ahp', [AhpController::class, 'update'])->name('ahp.update')
        ->middleware('role:manager');

    // Perhitungan & ranking: lihat semua peran
    Route::get('/perhitungan', [PerhitunganController::class, 'index'])->name('perhitungan.index');
    Route::get('/perhitungan/export-csv', [PerhitunganController::class, 'exportCsv'])->name('perhitungan.exportCsv');
    Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');

    // Prioritas Pembinaan: UMKM Perlu Pembinaan (skor < 0,70),
    // diurutkan dari skor terendah. Lihat semua peran; ranking SAW
    // dan status Layak / Perlu Pembinaan tidak berubah.
    Route::get('/prioritas-pembinaan', [PrioritasController::class, 'index'])->name('prioritas.index');

    // Riwayat Periode (history tahunan): lihat semua peran (read-only);
    // buat periode baru + ganti periode aktif hanya Admin.
    Route::get('/periode', [PeriodeController::class, 'index'])->name('periode.index');
    Route::get('/periode/{periode}', [PeriodeController::class, 'show'])->name('periode.show');
    Route::middleware('role:admin')->group(function () {
        Route::post('/periode', [PeriodeController::class, 'store'])->name('periode.store');
        Route::post('/periode/{periode}/aktifkan', [PeriodeController::class, 'aktifkan'])->name('periode.aktifkan');
    });

    // Kelola pengguna + riwayat aktivitas: hanya Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/aktivitas', [ActivityLogController::class, 'index'])->name('aktivitas.index');
    });

});
