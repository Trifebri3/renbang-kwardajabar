<?php

namespace App\Http\Controllers\Bidang;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'role' => UserRole::Bidang->value,
            'role_label' => UserRole::Bidang->label(),
            'title' => 'Dashboard Bidang',
            'description' => 'Penyusunan usulan program kerja bidang, pelaporan kegiatan, dan pemantauan realisasi.',
            'modules' => [
                ['name' => 'Usulan Program Bidang', 'status' => 'Siap'],
                ['name' => 'Laporan Pelaksanaan Kegiatan', 'status' => 'Siap'],
                ['name' => 'Status Verifikasi Renbang', 'status' => 'Siap'],
            ],
        ]);
    }
}
