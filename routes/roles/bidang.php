<?php

use App\Http\Controllers\Bidang\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:bidang'])
    ->prefix('bidang')
    ->name('bidang.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/perencanaan/program', [DashboardController::class, 'storeProgram'])->name('perencanaan.program.store');
        Route::put('/perencanaan/program/{program}', [DashboardController::class, 'updateProgram'])->name('perencanaan.program.update');
        Route::post('/perencanaan/program/{program}/kegiatan', [DashboardController::class, 'storeKegiatan'])->name('perencanaan.kegiatan.store');
        Route::put('/perencanaan/kegiatan/{kegiatan}', [DashboardController::class, 'updatePerencanaanKegiatan'])->name('perencanaan.kegiatan.update');
        Route::delete('/perencanaan/kegiatan/{kegiatan}', [DashboardController::class, 'destroyPerencanaanKegiatan'])->name('perencanaan.kegiatan.destroy');
        Route::match(['put', 'post'], '/kegiatan/{kegiatan}', [DashboardController::class, 'updateKegiatan'])->name('kegiatan.update');
    });
