<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaProgram;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperatorController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $activePeriode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        $availableYears = $activePeriode
            ? range($activePeriode->tahun_mulai, $activePeriode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $year = (int) $request->query('tahun', 2026);
        if (! in_array($year, $availableYears, true)) {
            $year = $availableYears[0] ?? 2026;
        }

        $bidangs = Bidang::query()
            ->with('user:id,name,email')
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->orderBy('id')
            ->get();

        $programs = RencanaProgram::query()
            ->with('kegiatans')
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->get();

        $programsByBidang = $programs->groupBy('bidang_id');

        $bidangRows = $bidangs->map(function (Bidang $bidang) use ($programsByBidang): array {
            $bidangPrograms = $programsByBidang->get($bidang->id, collect());
            $kegiatans = $bidangPrograms->flatMap(fn (RencanaProgram $p) => $p->kegiatans);

            return [
                'id' => $bidang->id,
                'kode' => $bidang->kode,
                'nama' => $bidang->nama,
                'waka_bidang' => $bidang->waka_bidang ?? '-',
                'penanggung_jawab' => $bidang->penanggung_jawab ?? '-',
                'is_active' => (bool) $bidang->is_active,
                'has_account' => (bool) $bidang->user,
                'akun_email' => $bidang->user?->email,
                'program_count' => $bidangPrograms->count(),
                'kegiatan_count' => $kegiatans->count(),
                'pagu_nphd' => (int) $kegiatans->sum('bantuan_nphd'),
                'realisasi_serap' => (int) $kegiatans->sum('realisasi_serap'),
            ];
        })->values()->all();

        $totalPrograms = $programs->count();
        $ditetapkanCount = $programs->whereIn('status', ['Ditetapkan', 'Telah Dilaksanakan'])->count();
        $totalKegiatan = $programs->sum(fn (RencanaProgram $p) => $p->kegiatans->count());
        $totalNphd = (int) $programs->sum(fn (RencanaProgram $p) => $p->kegiatans->sum('bantuan_nphd'));
        $totalSerap = (int) $programs->sum(fn (RencanaProgram $p) => $p->kegiatans->sum('realisasi_serap'));

        $roleCounts = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return response()->json([
            'role' => UserRole::Admin->value,
            'tahun' => $year,
            'available_years' => $availableYears,
            'active_periode' => $activePeriode ? [
                'id' => $activePeriode->id,
                'nama' => $activePeriode->nama,
                'tahun_mulai' => $activePeriode->tahun_mulai,
                'tahun_selesai' => $activePeriode->tahun_selesai,
            ] : null,
            'title' => 'Dashboard Operator Renbang',
            'description' => 'Pusat kendali operasional Renbang: kesiapan akun bidang, status program, dan kontrol data NPHD.',
            'summary' => [
                'bidang_total' => $bidangs->count(),
                'bidang_aktif' => $bidangs->where('is_active', true)->count(),
                'bidang_dengan_akun' => $bidangs->filter(fn (Bidang $b) => (bool) $b->user)->count(),
                'total_program' => $totalPrograms,
                'program_ditetapkan' => $ditetapkanCount,
                'program_direncanakan' => $totalPrograms - $ditetapkanCount,
                'total_kegiatan' => $totalKegiatan,
                'total_nphd' => $totalNphd,
                'total_serap' => $totalSerap,
                'total_users' => User::count(),
                'users_by_role' => [
                    'super_admin' => (int) ($roleCounts[UserRole::SuperAdmin->value] ?? 0),
                    'admin' => (int) ($roleCounts[UserRole::Admin->value] ?? 0),
                    'bidang' => (int) ($roleCounts[UserRole::Bidang->value] ?? 0),
                    'pimpinan' => (int) ($roleCounts[UserRole::Pimpinan->value] ?? 0),
                ],
            ],
            'bidang_rows' => $bidangRows,
        ]);
    }
}
