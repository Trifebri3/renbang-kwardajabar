<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $roleCounts = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return response()->json([
            'role' => UserRole::SuperAdmin->value,
            'role_label' => UserRole::SuperAdmin->label(),
            'title' => 'Dashboard Super Admin',
            'description' => 'Kendali penuh sistem, manajemen pengguna lintas peran, dan konfigurasi platform.',
            'stats' => [
                'total_users' => User::count(),
                'super_admin' => (int) ($roleCounts[UserRole::SuperAdmin->value] ?? 0),
                'admin' => (int) ($roleCounts[UserRole::Admin->value] ?? 0),
                'bidang' => (int) ($roleCounts[UserRole::Bidang->value] ?? 0),
                'pimpinan' => (int) ($roleCounts[UserRole::Pimpinan->value] ?? 0),
                'total_bidang' => Bidang::count(),
                'bidang_aktif' => Bidang::where('is_active', true)->count(),
            ],
            'modules' => [
                ['name' => 'Manajemen Pengguna & Peran', 'status' => 'Aktif'],
                ['name' => 'Audit Log & Keamanan', 'status' => 'Aktif'],
                ['name' => 'Konfigurasi Sistem', 'status' => 'Aktif'],
            ],
            'users' => User::query()
                ->with('bidangs:id,user_id,kode,nama')
                ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 WHEN 'pimpinan' THEN 3 ELSE 4 END")
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role']),
        ]);
    }
}
