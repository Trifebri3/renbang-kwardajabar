<?php

use App\Http\Controllers\Api\PublicDataController;
use App\Http\Controllers\PublicKwarcabFormController;
use App\Http\Controllers\SuperAdmin\ImpersonationController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    $user = $request->user();
    $impersonatorId = $request->hasSession() ? $request->session()->get('impersonator_id') : null;
    $impersonator = $impersonatorId ? User::find($impersonatorId, ['id', 'name', 'email']) : null;

    return response()->json([
        ...$user->toArray(),
        'impersonating' => (bool) $impersonator,
        'impersonator' => $impersonator,
    ]);
});

Route::middleware(['auth:sanctum'])->post('/impersonate/leave', [ImpersonationController::class, 'leave'])
    ->name('impersonate.leave');

Route::get('/public/forms/{slug}', [PublicKwarcabFormController::class, 'show'])->name('public.forms.show');
Route::post('/public/forms/{slug}/submit', [PublicKwarcabFormController::class, 'submit'])->name('public.forms.submit');

Route::prefix('public')->group(function () {
    Route::get('/summary', [PublicDataController::class, 'summary']);
    Route::get('/map-locations', [PublicDataController::class, 'mapLocations']);
    Route::get('/programs', [PublicDataController::class, 'programs']);
    Route::get('/agendas', [PublicDataController::class, 'agendas']);
    Route::get('/articles', [PublicDataController::class, 'articles']);
    Route::get('/articles/{slug}', [PublicDataController::class, 'article']);
    Route::get('/impacts', [PublicDataController::class, 'impacts']);
    Route::get('/gallery', [PublicDataController::class, 'gallery']);
    Route::get('/organization', [PublicDataController::class, 'organization']);
});

require __DIR__.'/roles/super_admin.php';
require __DIR__.'/roles/admin.php';
require __DIR__.'/roles/bidang.php';
require __DIR__.'/roles/pimpinan.php';
