<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\IntelligenceReport;
use App\Models\Periode;
use App\Services\DataIntelligenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class IntelligenceController extends Controller
{
    public function index(Request $request, DataIntelligenceService $service): JsonResponse
    {
        $periode = Periode::query()->with('renstra')->where('is_active', true)->first()
            ?? Periode::query()->with('renstra')->latest('id')->first();

        $availableYears = $periode
            ? range($periode->tahun_mulai, $periode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $year = (int) $request->query('tahun', 2026);
        if (! in_array($year, $availableYears, true)) {
            $year = $availableYears[0] ?? 2026;
        }

        $consolidation = $service->consolidate($periode, $year);

        $reports = IntelligenceReport::query()
            ->with(['creator:id,name', 'reviewer:id,name', 'approver:id,name'])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $year)
            ->latest('id')
            ->get();

        return response()->json([
            'tahun' => $year,
            'available_years' => $availableYears,
            'active_periode' => $periode ? [
                'id' => $periode->id,
                'nama' => $periode->nama,
            ] : null,
            'consolidation' => $consolidation,
            'reports' => $reports,
        ]);
    }

    public function generate(Request $request, DataIntelligenceService $service): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2040'],
            'focus_note' => ['nullable', 'string', 'max:500'],
        ]);

        $periode = Periode::query()->with('renstra')->where('is_active', true)->first()
            ?? Periode::query()->with('renstra')->latest('id')->first();

        $report = $service->generateReport(
            $periode,
            (int) $validated['tahun'],
            $request->user()?->id,
            $validated['focus_note'] ?? null,
        );

        $report->load(['creator:id,name', 'reviewer:id,name', 'approver:id,name']);

        return response()->json([
            'message' => "Analisis Data Intelligence TA {$report->tahun} berhasil dibuat (status: Draft) dan siap ditinjau.",
            'data' => $report,
        ], 201);
    }

    public function update(Request $request, IntelligenceReport $report): JsonResponse
    {
        $validated = $request->validate([
            'judul' => ['sometimes', 'string', 'max:255'],
            'executive_summary' => ['required', 'string'],
            'strategic_achievement' => ['required', 'string'],
            'financial_performance' => ['required', 'string'],
            'program_performance' => ['required', 'string'],
            'challenges_findings' => ['required', 'string'],
            'strategic_recommendations' => ['required', 'string'],
            'next_year_planning' => ['required', 'string'],
            'catatan_validasi' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'reviewed'])],
        ]);

        $report->update([
            ...$validated,
            'status' => $validated['status'] ?? 'reviewed',
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ]);

        $report->load(['creator:id,name', 'reviewer:id,name', 'approver:id,name']);

        return response()->json([
            'message' => 'Hasil analisis berhasil direview & diperbarui.',
            'data' => $report,
        ]);
    }

    public function approve(Request $request, IntelligenceReport $report): JsonResponse
    {
        $validated = $request->validate([
            'catatan_validasi' => ['nullable', 'string', 'max:2000'],
        ]);

        $report->update([
            'status' => 'approved',
            'catatan_validasi' => $validated['catatan_validasi'] ?? $report->catatan_validasi,
            'reviewed_by' => $report->reviewed_by ?? $request->user()?->id,
            'reviewed_at' => $report->reviewed_at ?? now(),
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        $report->load(['creator:id,name', 'reviewer:id,name', 'approver:id,name']);

        return response()->json([
            'message' => "Laporan TA {$report->tahun} resmi disetujui (Approved) dan dipublikasikan ke Dashboard Evaluasi.",
            'data' => $report,
        ]);
    }

    public function downloadPdf(Request $request, IntelligenceReport $report): Response
    {
        $report->load(['approver:id,name']);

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

        $filename = "Annual-Performance-Report-TA-{$report->tahun}.pdf";

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }
}
