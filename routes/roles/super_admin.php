<?php

use App\Http\Controllers\SuperAdmin\BidangController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\PerencanaanPeriodeController;
use App\Http\Controllers\SuperAdmin\PeriodeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/bidang', [BidangController::class, 'index'])->name('bidang.index');
        Route::post('/bidang', [BidangController::class, 'store'])->name('bidang.store');
        Route::post('/bidang/copy-from-periode', [BidangController::class, 'copyFromPeriode'])->name('bidang.copy');
        Route::get('/bidang/{bidang}', [BidangController::class, 'show'])->name('bidang.show');
        Route::match(['put', 'post'], '/bidang/{bidang}', [BidangController::class, 'update'])->name('bidang.update');
        Route::delete('/bidang/{bidang}', [BidangController::class, 'destroy'])->name('bidang.destroy');
        Route::post('/bidang/{bidang}/sub-bidang', [BidangController::class, 'storeSubBidang'])->name('bidang.sub-bidang.store');
        Route::delete('/bidang/{bidang}/sub-bidang/{subBidang}', [BidangController::class, 'destroySubBidang'])->name('bidang.sub-bidang.destroy');
        Route::post('/bidang/{bidang}/anggota', [BidangController::class, 'storeMember'])->name('bidang.anggota.store');
        Route::delete('/bidang/{bidang}/anggota/{member}', [BidangController::class, 'destroyMember'])->name('bidang.anggota.destroy');
        Route::post('/bidang/{bidang}/akun', [BidangController::class, 'saveAccount'])->name('bidang.akun.save');

        Route::get('/periode', [PeriodeController::class, 'index'])->name('periode.index');
        Route::post('/periode', [PeriodeController::class, 'store'])->name('periode.store');
        Route::put('/periode/{periode}', [PeriodeController::class, 'update'])->name('periode.update');
        Route::post('/periode/{periode}/activate', [PeriodeController::class, 'activate'])->name('periode.activate');
        Route::delete('/periode/{periode}', [PeriodeController::class, 'destroy'])->name('periode.destroy');
        Route::post('/periode/{periode}/renstra', [PeriodeController::class, 'saveRenstra'])->name('periode.renstra.save');

        Route::get('/perencanaan', [PerencanaanPeriodeController::class, 'index'])->name('perencanaan.index');
        Route::get('/perencanaan/template', [PerencanaanPeriodeController::class, 'downloadTemplate'])->name('perencanaan.template');
        Route::get('/perencanaan/export', [PerencanaanPeriodeController::class, 'exportExcel'])->name('perencanaan.export');
        Route::post('/perencanaan/import', [PerencanaanPeriodeController::class, 'importExcel'])->name('perencanaan.import');
        Route::post('/perencanaan/program', [PerencanaanPeriodeController::class, 'storeProgram'])->name('perencanaan.program.store');
        Route::put('/perencanaan/program/{program}', [PerencanaanPeriodeController::class, 'updateProgram'])->name('perencanaan.program.update');
        Route::post('/perencanaan/program/{program}/tetapkan', [PerencanaanPeriodeController::class, 'tetapkanProgram'])->name('perencanaan.program.tetapkan');
        Route::delete('/perencanaan/program/{program}', [PerencanaanPeriodeController::class, 'destroyProgram'])->name('perencanaan.program.destroy');
        Route::post('/perencanaan/program/{program}/kegiatan', [PerencanaanPeriodeController::class, 'storeKegiatan'])->name('perencanaan.kegiatan.store');
        Route::put('/perencanaan/kegiatan/{kegiatan}', [PerencanaanPeriodeController::class, 'updateKegiatan'])->name('perencanaan.kegiatan.update');
        Route::delete('/perencanaan/kegiatan/{kegiatan}', [PerencanaanPeriodeController::class, 'destroyKegiatan'])->name('perencanaan.kegiatan.destroy');
    });
