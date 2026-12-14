<?php

namespace App\Http\Controllers\Pimpinan;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'role' => UserRole::Pimpinan->value,
            'role_label' => UserRole::Pimpinan->label(),
            'title' => 'Dashboard Pimpinan',
            'description' => 'Ringkasan eksekutif capaian program, persetujuan strategis, dan monitoring kinerja Kwarda Jawa Barat.',
            'modules' => [
                ['name' => 'Ringkasan Eksekutif', 'status' => 'Siap'],
                ['name' => 'Persetujuan Program Strategis', 'status' => 'Siap'],
                ['name' => 'Monitoring Capaian Kinerja', 'status' => 'Siap'],
            ],
        ]);
    }
}
