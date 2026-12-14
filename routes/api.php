<?php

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

require __DIR__.'/roles/super_admin.php';
require __DIR__.'/roles/admin.php';
require __DIR__.'/roles/bidang.php';
require __DIR__.'/roles/pimpinan.php';
