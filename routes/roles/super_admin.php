<?php

use App\Http\Controllers\Admin\KoordinasiController;
use App\Http\Controllers\SuperAdmin\BidangController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\ImpersonationController;
use App\Http\Controllers\SuperAdmin\IntelligenceController;
use App\Http\Controllers\SuperAdmin\ItToolsController;
use App\Http\Controllers\SuperAdmin\MonevFinalReportController;
use App\Http\Controllers\SuperAdmin\PerencanaanPeriodeController;
use App\Http\Controllers\SuperAdmin\PeriodeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('impersonate.start');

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
        Route::post('/perencanaan/renja-window', [PerencanaanPeriodeController::class, 'saveRenjaWindow'])->name('perencanaan.renja-window');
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

        Route::get('/intelligence', [IntelligenceController::class, 'index'])->name('intelligence.index');
        Route::post('/intelligence/generate', [IntelligenceController::class, 'generate'])->name('intelligence.generate');
        Route::put('/intelligence/{report}', [IntelligenceController::class, 'update'])->name('intelligence.update');
        Route::post('/intelligence/{report}/approve', [IntelligenceController::class, 'approve'])->name('intelligence.approve');
        Route::get('/intelligence/{report}/pdf', [IntelligenceController::class, 'downloadPdf'])->name('intelligence.pdf');

        Route::get('/laporan-akhir', [MonevFinalReportController::class, 'index'])->name('laporan-akhir.index');
        Route::post('/laporan-akhir/generate', [MonevFinalReportController::class, 'generate'])->name('laporan-akhir.generate');
        Route::put('/laporan-akhir/{report}', [MonevFinalReportController::class, 'update'])->name('laporan-akhir.update');
        Route::post('/laporan-akhir/{report}/regenerate-section', [MonevFinalReportController::class, 'regenerateSection'])->name('laporan-akhir.regenerate-section');
        Route::post('/laporan-akhir/{report}/assets', [MonevFinalReportController::class, 'uploadAssets'])->name('laporan-akhir.assets');
        Route::post('/laporan-akhir/{report}/approve', [MonevFinalReportController::class, 'approve'])->name('laporan-akhir.approve');
        Route::get('/laporan-akhir/{report}/pdf', [MonevFinalReportController::class, 'downloadPdf'])->name('laporan-akhir.pdf');

        Route::get('/koordinasi', [KoordinasiController::class, 'index'])->name('koordinasi.index');
        Route::post('/koordinasi', [KoordinasiController::class, 'store'])->name('koordinasi.store');
        Route::put('/koordinasi/{koordinasi}', [KoordinasiController::class, 'update'])->name('koordinasi.update');
        Route::delete('/koordinasi/{koordinasi}', [KoordinasiController::class, 'destroy'])->name('koordinasi.destroy');

        Route::get('/it-tools/status', [ItToolsController::class, 'status'])->name('it-tools.status');
        Route::post('/it-tools/unlock', [ItToolsController::class, 'unlock'])->name('it-tools.unlock');
        Route::post('/it-tools/lock', [ItToolsController::class, 'lock'])->name('it-tools.lock');
        Route::get('/it-tools', [ItToolsController::class, 'index'])->name('it-tools.index');
        Route::post('/it-tools/clear-logs', [ItToolsController::class, 'clearLogs'])->name('it-tools.clear-logs');
    });
