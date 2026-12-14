<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\IntelligenceReport;
use App\Models\Periode;
use App\Models\RencanaProgram;
use App\Services\DataIntelligenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EvaluasiLaporanController extends Controller
{
    public function __invoke(Request $request, DataIntelligenceService $intelligence): JsonResponse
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

        $programs = RencanaProgram::query()
            ->with(['bidang:id,nama', 'kegiatans'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->get();

        $approvedReport = IntelligenceReport::query()
            ->with(['reviewer:id,name', 'approver:id,name'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->where('status', 'approved')
            ->latest('approved_at')
            ->first();

        $consolidated = $approvedReport?->raw_snapshot ?? $intelligence->consolidate($activePeriode, $year);

        $reports = $programs->map(fn (RencanaProgram $p) => [
            'kode' => $p->kode,
            'judul' => $p->nama_program,
            'bidang' => $p->bidang?->nama ?? '-',
            'tanggal' => $p->updated_at?->format('d M Y') ?? '-',
            'progres' => $p->kegiatans->isNotEmpty() ? (int) round($p->kegiatans->avg('progres')) : 0,
            'status' => in_array($p->status, ['Selesai', 'Telah Dilaksanakan'], true) ? 'Terverifikasi' : 'Menunggu Review',
        ])->values()->all();

        return response()->json([
            'role' => UserRole::Admin->value,
            'tahun' => $year,
            'available_years' => $availableYears,
            'title' => "Evaluasi & Laporan {$year}",
            'description' => 'Organizational Performance Review: menyajikan hasil analisis tervalidasi dan laporan tahunan resmi.',
            'summary' => [
                'total_laporan' => count($reports),
                'terverifikasi' => count(array_filter($reports, fn (array $r) => $r['status'] === 'Terverifikasi')),
                'menunggu_review' => count(array_filter($reports, fn (array $r) => $r['status'] === 'Menunggu Review')),
            ],
            'annual_review' => [
                'is_approved' => (bool) $approvedReport,
                'status' => $approvedReport ? 'Approved · Validated Data' : 'Menunggu Validasi Super Admin',
                'approved_by' => $approvedReport?->approver?->name,
                'approved_at' => $approvedReport?->approved_at?->format('d M Y H:i'),
                'bidang_dievaluasi' => $consolidated['bidang_dengan_program'] ?? 0,
                'program_dievaluasi' => $consolidated['total_program'] ?? 0,
                'total_kegiatan' => $consolidated['total_kegiatan'] ?? 0,
                'kegiatan_selesai' => $consolidated['kegiatan_selesai'] ?? 0,
                'anggaran_pagu' => $consolidated['anggaran_pagu'] ?? 0,
                'anggaran_serapan' => $consolidated['anggaran_serapan'] ?? 0,
                'anggaran_sisa' => $consolidated['anggaran_sisa'] ?? 0,
                'rata_rata_ketercapaian' => $consolidated['progres_fisik_persen'] ?? 0,
                'penyerapan_anggaran' => $consolidated['serapan_persen'] ?? 0,
                'deviasi_keuangan_vs_fisik' => $consolidated['deviasi_keuangan_vs_fisik'] ?? 0,
                'peserta_persen' => $consolidated['peserta_persen'] ?? 0,
                'capaian_peserta' => $consolidated['capaian_peserta'] ?? 0,
                'target_peserta' => $consolidated['target_peserta'] ?? 0,
                'bidang_chart' => $consolidated['bidang_breakdown'] ?? [],
                'trend_by_year' => $consolidated['trend_by_year'] ?? [],
                'components' => $approvedReport ? [
                    'executive_summary' => $approvedReport->executive_summary,
                    'strategic_achievement' => $approvedReport->strategic_achievement,
                    'financial_performance' => $approvedReport->financial_performance,
                    'program_performance' => $approvedReport->program_performance,
                    'challenges_findings' => $approvedReport->challenges_findings,
                    'strategic_recommendations' => $approvedReport->strategic_recommendations,
                    'next_year_planning' => $approvedReport->next_year_planning,
                    'cross_program_analysis' => $approvedReport->cross_program_analysis ?? [],
                ] : null,
            ],
            'reports' => $reports,
        ]);
    }

    public function downloadPdf(Request $request, DataIntelligenceService $intelligence): Response
    {
        $activePeriode = Periode::query()->with('renstra')->where('is_active', true)->first()
            ?? Periode::query()->with('renstra')->latest('id')->first();

        $year = (int) $request->query('tahun', 2026);

        $approvedReport = IntelligenceReport::query()
            ->with(['approver:id,name'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->where('status', 'approved')
            ->latest('approved_at')
            ->first();

        $report = $approvedReport ?? $intelligence->generateReport($activePeriode, $year, $request->user()?->id);

        $logoPath = public_path('logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.annual-report', [
            'judul' => $report->judul,
            'status' => $report->status,
            'snapshot' => $report->raw_snapshot ?? [],
            'approverName' => $report->approver?->name,
            'approvedAt' => $report->approved_at?->format('d M Y H:i'),
            'catatanValidasi' => $report->catatan_validasi,
            'logoBase64' => $logoBase64,
            'components' => [
                'executive_summary' => $report->executive_summary,
                'strategic_achievement' => $report->strategic_achievement,
                'financial_performance' => $report->financial_performance,
                'program_performance' => $report->program_performance,
                'challenges_findings' => $report->challenges_findings,
                'strategic_recommendations' => $report->strategic_recommendations,
                'next_year_planning' => $report->next_year_planning,
                'cross_program_analysis' => $report->cross_program_analysis ?? [],
            ],
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Annual-Performance-Report-TA-{$year}.pdf");
    }
}
