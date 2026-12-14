<?php

use App\Http\Controllers\Api\PublicDataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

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
