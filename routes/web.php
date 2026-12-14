<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalatamaController as AdminGalatamaController;
use App\Http\Controllers\Admin\JackpotController as AdminJackpotController;
use App\Http\Controllers\Admin\LapakController as AdminLapakController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\ReservasiController as AdminReservasiController;
use App\Http\Controllers\GalatamaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LapakController;
use App\Http\Controllers\ReservasiController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/reservasi/tanggal-terisi', [ReservasiController::class, 'bookedDates'])->name('reservasi.booked-dates');
Route::post('/reservasi', [ReservasiController::class, 'store'])->name('reservasi.store');
Route::get('/guncang-40-lapak', [LapakController::class, 'index'])->name('lapak.index');
Route::get('/galatama', [GalatamaController::class, 'index'])->name('galatama.index');
Route::get('/galatama/live', [GalatamaController::class, 'live'])->name('galatama.live');

Route::prefix('admin')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/galatama', [AdminGalatamaController::class, 'index'])->name('admin.galatama.index');
        Route::post('/galatama', [AdminGalatamaController::class, 'store'])->name('admin.galatama.store');
        Route::post('/galatama/reset', [AdminGalatamaController::class, 'reset'])->name('admin.galatama.reset');
        Route::delete('/galatama/{tangkapan}', [AdminGalatamaController::class, 'destroy'])->name('admin.galatama.destroy');
        Route::get('/jackpot', [AdminJackpotController::class, 'index'])->name('admin.jackpot.index');
        Route::put('/jackpot', [AdminJackpotController::class, 'update'])->name('admin.jackpot.update');
        Route::get('/lapak', [AdminLapakController::class, 'index'])->name('admin.lapak.index');
        Route::post('/lapak/guncang', [AdminLapakController::class, 'guncang'])->name('admin.lapak.guncang');
        Route::post('/lapak/reset', [AdminLapakController::class, 'reset'])->name('admin.lapak.reset');
        Route::patch('/lapak/{lapak}', [AdminLapakController::class, 'update'])->name('admin.lapak.update');
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('admin.laporan.index');
        Route::get('/laporan/word', [AdminLaporanController::class, 'word'])->name('admin.laporan.word');
        Route::patch('/reservasi/{reservasi}', [AdminReservasiController::class, 'update'])->name('admin.reservasi.update');
        Route::delete('/reservasi/{reservasi}', [AdminReservasiController::class, 'destroy'])->name('admin.reservasi.destroy');
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    });
});
