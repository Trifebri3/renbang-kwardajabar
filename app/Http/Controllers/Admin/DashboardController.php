<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'role' => UserRole::Admin->value,
            'role_label' => UserRole::Admin->label(),
            'title' => 'Dashboard Admin (Renbang)',
            'description' => 'Pengelolaan perencanaan, pengembangan program kerja, dan verifikasi usulan bidang.',
            'modules' => [
                ['name' => 'Rencana Kerja & Anggaran', 'status' => 'Siap'],
                ['name' => 'Verifikasi Usulan Bidang', 'status' => 'Siap'],
                ['name' => 'Evaluasi & Pengembangan', 'status' => 'Siap'],
            ],
        ]);
    }
}
