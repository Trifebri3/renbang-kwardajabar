<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluasiLaporanController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $activePeriode = Periode::query()->where('is_active', true)->first();
        $availableYears = $activePeriode
            ? range($activePeriode->tahun_mulai, $activePeriode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $year = (int) $request->query('tahun', 2026);
        if (! in_array($year, $availableYears, true)) {
            $year = $availableYears[0] ?? 2026;
        }

        $programs = RencanaProgram::query()
            ->with('bidang:id,nama')
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->get();

        $reports = $programs->map(fn (RencanaProgram $p) => [
            'kode' => $p->kode,
            'judul' => $p->nama_program,
            'bidang' => $p->bidang?->nama ?? '-',
            'tanggal' => $p->updated_at?->format('d M Y') ?? '-',
            'status' => $p->status === 'Telah Dilaksanakan' ? 'Terverifikasi' : 'Menunggu Review',
        ])->values()->all();

        return response()->json([
            'role' => UserRole::Admin->value,
            'tahun' => $year,
            'available_years' => $availableYears,
            'title' => "Evaluasi & Laporan {$year}",
            'description' => 'Rekapitulasi evaluasi kinerja perencanaan, capaian indikator, dan laporan berkala.',
            'summary' => [
                'total_laporan' => count($reports),
                'terverifikasi' => count(array_filter($reports, fn (array $r) => $r['status'] === 'Terverifikasi')),
                'menunggu_review' => count(array_filter($reports, fn (array $r) => $r['status'] === 'Menunggu Review')),
            ],
            'reports' => $reports,
        ]);
    }
}
