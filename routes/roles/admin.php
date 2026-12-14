<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EvaluasiLaporanController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\PerencanaanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin,super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/monitoring', MonitoringController::class)->name('monitoring');

        Route::get('/perencanaan', [PerencanaanController::class, 'index'])->name('perencanaan');
        Route::get('/perencanaan/template', [PerencanaanController::class, 'downloadTemplate'])->name('perencanaan.template');
        Route::get('/perencanaan/export', [PerencanaanController::class, 'exportExcel'])->name('perencanaan.export');
        Route::post('/perencanaan/import', [PerencanaanController::class, 'importExcel'])->name('perencanaan.import');
        Route::post('/perencanaan/program', [PerencanaanController::class, 'storeProgram'])->name('perencanaan.program.store');
        Route::put('/perencanaan/program/{program}', [PerencanaanController::class, 'updateProgram'])->name('perencanaan.program.update');
        Route::post('/perencanaan/program/{program}/tetapkan', [PerencanaanController::class, 'tetapkanProgram'])->name('perencanaan.program.tetapkan');
        Route::delete('/perencanaan/program/{program}', [PerencanaanController::class, 'destroyProgram'])->name('perencanaan.program.destroy');
        Route::post('/perencanaan/program/{program}/kegiatan', [PerencanaanController::class, 'storeKegiatan'])->name('perencanaan.kegiatan.store');
        Route::put('/perencanaan/kegiatan/{kegiatan}', [PerencanaanController::class, 'updateKegiatan'])->name('perencanaan.kegiatan.update');
        Route::delete('/perencanaan/kegiatan/{kegiatan}', [PerencanaanController::class, 'destroyKegiatan'])->name('perencanaan.kegiatan.destroy');

        Route::get('/evaluasi-laporan', EvaluasiLaporanController::class)->name('evaluasi-laporan');

        Route::get('/operator', [OperatorController::class, 'index'])->name('operator');
        Route::put('/operator/kegiatan/{kegiatan}', [OperatorController::class, 'updateKegiatan'])->name('operator.kegiatan.update');
        Route::get('/operator/template', [OperatorController::class, 'downloadTemplate'])->name('operator.template');
        Route::get('/operator/export', [OperatorController::class, 'exportExcel'])->name('operator.export');
        Route::post('/operator/import', [OperatorController::class, 'importExcel'])->name('operator.import');
    });
