<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\IntelligenceReport;
use App\Models\KwarcabForm;
use App\Models\KwarcabSubmission;
use App\Models\MonitoringKoordinasi;
use App\Models\Periode;
use App\Models\RencanaProgram;
use App\Services\DataIntelligenceService;
use App\Services\PythonAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EvaluasiLaporanController extends Controller
{
    public function __invoke(Request $request, DataIntelligenceService $intelligence, PythonAnalyticsService $pythonAnalytics): JsonResponse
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
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->get();

        $approvedReport = IntelligenceReport::query()
            ->with(['creator:id,name', 'reviewer:id,name', 'approver:id,name'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->where('status', 'approved')
            ->latest('approved_at')
            ->first();

        $latestReport = $approvedReport ?? IntelligenceReport::query()
            ->with(['creator:id,name', 'reviewer:id,name', 'approver:id,name'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->latest('id')
            ->first();

        $statusLabel = match ($latestReport?->status) {
            'approved' => 'Disetujui · Data Tervalidasi',
            'reviewed' => 'Dalam Review · Menunggu Persetujuan',
            'draft' => 'Draft Tersimpan · Menunggu Review',
            default => 'Menunggu Persetujuan Manajemen',
        };

        $consolidated = $approvedReport?->raw_snapshot ?? $intelligence->consolidate($activePeriode, $year);

        $serapanPct = (float) ($consolidated['serapan_persen'] ?? 0);
        $fisikPct = (float) ($consolidated['progres_fisik_persen'] ?? 0);
        $pesertaPct = (float) ($consolidated['peserta_persen'] ?? 0);
        $kpiAchievement = round(($fisikPct * 0.4) + ($serapanPct * 0.4) + ($pesertaPct * 0.2), 1);

        $kwarcabTerisi = KwarcabSubmission::query()
            ->where('tahun', $year)
            ->distinct('kwarcab_nama')
            ->count('kwarcab_nama');

        $koordinasiTotal = MonitoringKoordinasi::query()->where('tahun', $year)->count();
        $koordinasiSelesai = MonitoringKoordinasi::query()->where('tahun', $year)->where('status', 'selesai')->count();

        $reports = $programs->map(fn (RencanaProgram $p) => [
            'kode' => $p->kode,
            'bidang_kode' => $p->bidang?->kode ?? '-',
            'judul' => $p->nama_program,
            'bidang' => $p->bidang?->nama ?? '-',
            'tanggal' => $p->updated_at?->format('d M Y') ?? '-',
            'pagu' => (int) $p->kegiatans->sum('bantuan_nphd'),
            'serapan' => (int) $p->kegiatans->sum('realisasi_serap'),
            'progres' => $p->kegiatans->isNotEmpty() ? (int) round($p->kegiatans->avg('progres')) : 0,
            'status' => in_array($p->status, ['Selesai', 'Telah Dilaksanakan'], true) ? 'Terverifikasi' : 'Menunggu Review',
        ])->values()->all();

        $auditTrail = IntelligenceReport::query()
            ->with(['creator:id,name', 'reviewer:id,name', 'approver:id,name'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (IntelligenceReport $r) => [
                'id' => $r->id,
                'judul' => $r->judul,
                'status' => $r->status,
                'ai_provider' => $r->ai_provider,
                'creator' => $r->creator?->name ?? 'Sistem',
                'reviewer' => $r->reviewer?->name,
                'approver' => $r->approver?->name,
                'created_at' => $r->created_at?->format('d M Y H:i'),
                'reviewed_at' => $r->reviewed_at?->format('d M Y H:i'),
                'approved_at' => $r->approved_at?->format('d M Y H:i'),
                'catatan_validasi' => $r->catatan_validasi,
            ])
            ->values()
            ->all();

        $kwarcabForms = KwarcabForm::query()
            ->withCount('submissions')
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->orderByRaw("CASE kategori WHEN 'rencana_program' THEN 1 WHEN 'laporan_realisasi' THEN 2 ELSE 3 END")
            ->latest('id')
            ->get();

        $requestedFormId = $request->query('form_id') ? (int) $request->query('form_id') : null;
        $selectedKwarcabForm = $requestedFormId
            ? $kwarcabForms->firstWhere('id', $requestedFormId)
            : $kwarcabForms->first();

        $kwarcabSubs = KwarcabSubmission::query()
            ->with('form:id,fields')
            ->where('tahun', $year)
            ->when($selectedKwarcabForm, fn ($q) => $q->where('kwarcab_form_id', $selectedKwarcabForm->id))
            ->orderBy('kwarcab_nama')
            ->latest('id')
            ->get();

        $kwarcabAnggaran = (int) $kwarcabSubs->sum('anggaran_cabang');
        $kwarcabRealisasi = (int) $kwarcabSubs->sum('realisasi_cabang');
        $kwarcabRows = $kwarcabSubs->map(function (KwarcabSubmission $s): array {
            $answers = is_array($s->answers) ? $s->answers : [];
            $fields = is_array($s->form?->fields) ? $s->form->fields : [];
            $kendalaKeys = collect($fields)
                ->filter(fn ($f) => preg_match('/kendala|hambatan|tantangan|masalah|kesulitan|harapan|dukungan|saran/i', (string) ($f['label'] ?? '')))
                ->pluck('id')
                ->all();
            $kendalaRingkas = collect($kendalaKeys)
                ->map(fn ($key) => $answers[$key] ?? null)
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->implode(' · ');

            $statusImpl = $answers['_status_implementasi']
                ?? ($s->progres_persen >= 100 ? 'Sudah Terlaksana' : ($s->realisasi_cabang > 0 ? 'Sudah Dilaporkan' : 'Terisi'));

            return [
                'id' => $s->id,
                'kwarcab_nama' => $s->kwarcab_nama,
                'nama_pengisi' => $s->nama_pengisi,
                'jabatan_pengisi' => $s->jabatan_pengisi,
                'kegiatan_count' => $s->kegiatan_count,
                'anggaran_cabang' => $s->anggaran_cabang,
                'realisasi_cabang' => $s->realisasi_cabang,
                'status_implementasi' => $statusImpl,
                'kendala_ringkas' => $kendalaRingkas ?: '-',
            ];
        })->values()->all();

        $dataScience = $pythonAnalytics->analyze($year, $programs, $consolidated['trend_by_year'] ?? [], $selectedKwarcabForm?->id);

        return response()->json([
            'role' => UserRole::Admin->value,
            'tahun' => $year,
            'available_years' => $availableYears,
            'title' => "Evaluasi & Laporan Kinerja Organisasi ({$year})",
            'description' => 'Integrated Organizational Performance Management System (IOPMS) · Satu Organisasi, Satu Sistem Data, Satu Dashboard Kinerja.',
            'summary' => [
                'total_laporan' => count($reports),
                'terverifikasi' => count(array_filter($reports, fn (array $r) => $r['status'] === 'Terverifikasi')),
                'menunggu_review' => count(array_filter($reports, fn (array $r) => $r['status'] === 'Menunggu Review')),
            ],
            'annual_review' => [
                'is_approved' => (bool) $approvedReport,
                'has_report' => (bool) $latestReport,
                'workflow_status' => $latestReport?->status ?? 'draft',
                'status' => $statusLabel,
                'approved_by' => $approvedReport?->approver?->name,
                'approved_at' => $approvedReport?->approved_at?->format('d M Y H:i'),
                'reviewed_by' => $latestReport?->reviewer?->name,
                'reviewed_at' => $latestReport?->reviewed_at?->format('d M Y H:i'),
                'catatan_validasi' => $latestReport?->catatan_validasi,
                'bidang_dievaluasi' => $consolidated['bidang_dengan_program'] ?? 0,
                'program_dievaluasi' => $consolidated['total_program'] ?? 0,
                'total_kegiatan' => $consolidated['total_kegiatan'] ?? 0,
                'kegiatan_selesai' => $consolidated['kegiatan_selesai'] ?? 0,
                'anggaran_pagu' => $consolidated['anggaran_pagu'] ?? 0,
                'anggaran_serapan' => $consolidated['anggaran_serapan'] ?? 0,
                'anggaran_sisa' => $consolidated['anggaran_sisa'] ?? 0,
                'kpi_achievement' => $kpiAchievement,
                'rata_rata_ketercapaian' => $fisikPct,
                'penyerapan_anggaran' => $serapanPct,
                'deviasi_keuangan_vs_fisik' => $consolidated['deviasi_keuangan_vs_fisik'] ?? 0,
                'peserta_persen' => $pesertaPct,
                'capaian_peserta' => $consolidated['capaian_peserta'] ?? 0,
                'target_peserta' => $consolidated['target_peserta'] ?? 0,
                'kwarcab_terisi' => $kwarcabTerisi,
                'koordinasi_total' => $koordinasiTotal,
                'koordinasi_selesai' => $koordinasiSelesai,
                'bidang_chart' => $consolidated['bidang_breakdown'] ?? [],
                'trend_by_year' => $consolidated['trend_by_year'] ?? [],
                'five_questions' => [
                    'planned' => ($consolidated['total_program'] ?? 0) . ' Program & ' . ($consolidated['total_kegiatan'] ?? 0) . ' Kegiatan (Pagu Rp ' . number_format($consolidated['anggaran_pagu'] ?? 0, 0, ',', '.') . ')',
                    'achieved' => "{$fisikPct}% progres fisik (" . ($consolidated['kegiatan_selesai'] ?? 0) . '/' . ($consolidated['total_kegiatan'] ?? 0) . " kegiatan selesai) · Skor KPI {$kpiAchievement}%",
                    'spent' => 'Rp ' . number_format($consolidated['anggaran_serapan'] ?? 0, 0, ',', '.') . " ({$serapanPct}% terserap) · Sisa Rp " . number_format($consolidated['anggaran_sisa'] ?? 0, 0, ',', '.'),
                    'impact' => number_format($consolidated['capaian_peserta'] ?? 0, 0, ',', '.') . '/' . number_format($consolidated['target_peserta'] ?? 0, 0, ',', '.') . " peserta ({$pesertaPct}%) · {$kwarcabTerisi}/27 Kwarcab melapor",
                    'improve_next' => $latestReport?->strategic_recommendations ?? 'Lengkapi pelaporan realisasi bidang dan tindak lanjuti isu koordinasi terbuka sebelum evaluasi semester.',
                ],
                'components' => $latestReport ? [
                    'executive_summary' => $latestReport->executive_summary,
                    'strategic_achievement' => $latestReport->strategic_achievement,
                    'financial_performance' => $latestReport->financial_performance,
                    'program_performance' => $latestReport->program_performance,
                    'challenges_findings' => $latestReport->challenges_findings,
                    'strategic_recommendations' => $latestReport->strategic_recommendations,
                    'next_year_planning' => $latestReport->next_year_planning,
                    'cross_program_analysis' => $latestReport->cross_program_analysis ?? [],
                ] : null,
            ],
            'audit_trail' => $auditTrail,
            'data_science' => $dataScience,
            'kwarcab_evaluation' => [
                'forms' => $kwarcabForms,
                'selected_form' => $selectedKwarcabForm,
                'summary' => [
                    'total_kwarcab' => count(KwarcabForm::KWARCAB_LIST),
                    'kwarcab_terisi' => $kwarcabSubs->pluck('kwarcab_nama')->unique()->count(),
                    'total_submissions' => $kwarcabSubs->count(),
                    'total_kegiatan' => (int) $kwarcabSubs->sum('kegiatan_count'),
                    'total_anggaran' => $kwarcabAnggaran,
                    'total_realisasi' => $kwarcabRealisasi,
                    'realisasi_persen' => $kwarcabAnggaran > 0 ? round(($kwarcabRealisasi / $kwarcabAnggaran) * 100, 1) : 0.0,
                ],
                'rows' => $kwarcabRows,
                'analytics' => $dataScience['kwarcab_analytics'] ?? null,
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

        $latestReport = $approvedReport ?? IntelligenceReport::query()
            ->with(['approver:id,name'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->latest('id')
            ->first();

        $report = $latestReport ?? $intelligence->generateReport($activePeriode, $year, $request->user()?->id);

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

        $filename = "Annual-Performance-Report-TA-{$year}.pdf";

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }
}
