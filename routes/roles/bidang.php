<?php

use App\Http\Controllers\Bidang\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:bidang'])
    ->prefix('bidang')
    ->name('bidang.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::match(['put', 'post'], '/kegiatan/{kegiatan}', [DashboardController::class, 'updateKegiatan'])->name('kegiatan.update');
    });
