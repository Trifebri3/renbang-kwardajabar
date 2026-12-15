<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EvaluasiLaporanController;
use App\Http\Controllers\Admin\KoordinasiController;
use App\Http\Controllers\Admin\KwarcabController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\PerencanaanController;
use App\Http\Controllers\SuperAdmin\IntelligenceController;
use App\Http\Controllers\SuperAdmin\MonevFinalReportController;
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
        Route::get('/evaluasi-laporan/pdf', [EvaluasiLaporanController::class, 'downloadPdf'])->name('evaluasi-laporan.pdf');

        Route::get('/operator', [OperatorController::class, 'index'])->name('operator');
        Route::match(['put', 'post'], '/operator/kegiatan/{kegiatan}', [OperatorController::class, 'updateKegiatan'])->name('operator.kegiatan.update');
        Route::get('/operator/template', [OperatorController::class, 'downloadTemplate'])->name('operator.template');
        Route::get('/operator/export', [OperatorController::class, 'exportExcel'])->name('operator.export');
        Route::post('/operator/import', [OperatorController::class, 'importExcel'])->name('operator.import');

        Route::get('/koordinasi', [KoordinasiController::class, 'index'])->name('koordinasi.index');
        Route::post('/koordinasi', [KoordinasiController::class, 'store'])->name('koordinasi.store');
        Route::put('/koordinasi/{koordinasi}', [KoordinasiController::class, 'update'])->name('koordinasi.update');
        Route::delete('/koordinasi/{koordinasi}', [KoordinasiController::class, 'destroy'])->name('koordinasi.destroy');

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

        Route::get('/kwarcab', [KwarcabController::class, 'index'])->name('kwarcab.index');
        Route::get('/kwarcab/monitoring', [KwarcabController::class, 'monitoring'])->name('kwarcab.monitoring');
        Route::put('/kwarcab/submissions/{submission}/realisasi', [KwarcabController::class, 'updateRealisasi'])->name('kwarcab.submissions.realisasi');
        Route::post('/kwarcab/forms', [KwarcabController::class, 'storeForm'])->name('kwarcab.forms.store');
        Route::put('/kwarcab/forms/{form}', [KwarcabController::class, 'updateForm'])->name('kwarcab.forms.update');
        Route::delete('/kwarcab/forms/{form}', [KwarcabController::class, 'destroyForm'])->name('kwarcab.forms.destroy');
        Route::get('/kwarcab/forms/{form}/submissions', [KwarcabController::class, 'submissions'])->name('kwarcab.forms.submissions');
    });
