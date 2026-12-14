<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

require __DIR__.'/roles/super_admin.php';
require __DIR__.'/roles/admin.php';
require __DIR__.'/roles/bidang.php';
require __DIR__.'/roles/pimpinan.php';
