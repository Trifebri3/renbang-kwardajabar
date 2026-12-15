<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\MonevFinalReport;
use App\Models\Periode;
use App\Services\MonevFinalReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MonevFinalReportController extends Controller
{
    public function index(Request $request, MonevFinalReportService $service): JsonResponse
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

        $reports = MonevFinalReport::query()
            ->with(['creator:id,name', 'approver:id,name'])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $year)
            ->latest('id')
            ->get();

        $snapshotPreview = $service->buildSnapshot($periode, $year);

        return response()->json([
            'tahun' => $year,
            'available_years' => $availableYears,
            'active_periode' => $periode ? [
                'id' => $periode->id,
                'nama' => $periode->nama,
            ] : null,
            'snapshot' => $snapshotPreview,
            'reports' => $reports,
        ]);
    }

    public function generate(Request $request, MonevFinalReportService $service): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2040'],
            'focus_note' => ['nullable', 'string', 'max:1000'],
            'judul' => ['nullable', 'string', 'max:255'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:120'],
            'penandatangan_nama' => ['nullable', 'string', 'max:150'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:180'],
        ]);

        $periode = Periode::query()->with('renstra')->where('is_active', true)->first()
            ?? Periode::query()->with('renstra')->latest('id')->first();

        $report = $service->generateReport(
            $periode,
            (int) $validated['tahun'],
            $request->user()?->id,
            $validated['focus_note'] ?? null,
            array_filter([
                'judul' => $validated['judul'] ?? null,
                'subjudul' => $validated['subjudul'] ?? null,
                'nomor_dokumen' => $validated['nomor_dokumen'] ?? null,
                'penandatangan_nama' => $validated['penandatangan_nama'] ?? null,
                'penandatangan_jabatan' => $validated['penandatangan_jabatan'] ?? null,
            ]),
        );

        $report->load(['creator:id,name', 'approver:id,name']);

        return response()->json([
            'message' => "Draft Laporan Akhir Monev TA {$report->tahun} berhasil dibuat ({$report->ai_provider}) dan siap diintervensi/disesuaikan.",
            'data' => $report,
        ], 201);
    }

    public function update(Request $request, MonevFinalReport $report): JsonResponse
    {
        $validated = $request->validate([
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'subjudul' => ['sometimes', 'required', 'string', 'max:255'],
            'instansi' => ['sometimes', 'required', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:120'],
            'kota' => ['nullable', 'string', 'max:100'],
            'tanggal_terbit' => ['nullable', 'string', 'max:100'],
            'penandatangan_nama' => ['nullable', 'string', 'max:150'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:180'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'accent_color' => ['nullable', 'string', 'max:20'],
            'kata_pengantar' => ['nullable', 'string'],
            'executive_summary' => ['nullable', 'string'],
            'bab1_pendahuluan' => ['nullable', 'string'],
            'bab2_gambaran_umum' => ['nullable', 'string'],
            'bab3_capaian_kinerja' => ['nullable', 'string'],
            'bab4_realisasi_anggaran' => ['nullable', 'string'],
            'bab5_rekapitulasi' => ['nullable', 'string'],
            'bab6_permasalahan' => ['nullable', 'string'],
            'bab7_kesimpulan' => ['nullable', 'string'],
            'rekomendasi_items' => ['nullable', 'array'],
            'sections_config' => ['nullable', 'array'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'reviewed'])],
        ]);

        $report->update([
            ...$validated,
            'updated_by' => $request->user()?->id,
        ]);

        $report->load(['creator:id,name', 'approver:id,name']);

        return response()->json([
            'message' => 'Perubahan Laporan Akhir Monev berhasil disimpan.',
            'data' => $report,
        ]);
    }

    public function regenerateSection(
        Request $request,
        MonevFinalReport $report,
        MonevFinalReportService $service,
    ): JsonResponse {
        $allowedKeys = [
            'kata_pengantar',
            'executive_summary',
            'bab1_pendahuluan',
            'bab2_gambaran_umum',
            'bab3_capaian_kinerja',
            'bab4_realisasi_anggaran',
            'bab5_rekapitulasi',
            'bab6_permasalahan',
            'bab7_kesimpulan',
        ];

        $validated = $request->validate([
            'section_key' => ['required', 'string', Rule::in($allowedKeys)],
            'instruction' => ['nullable', 'string', 'max:500'],
        ]);

        $content = $service->regenerateSection(
            $report,
            $validated['section_key'],
            $validated['instruction'] ?? null,
        );

        $report->update([
            $validated['section_key'] => $content,
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => "Bagian '{$validated['section_key']}' berhasil diperbarui oleh AI/Engine.",
            'section_key' => $validated['section_key'],
            'content' => $content,
            'data' => $report->fresh(['creator:id,name', 'approver:id,name']),
        ]);
    }

    public function uploadAssets(Request $request, MonevFinalReport $report): JsonResponse
    {
        $request->validate([
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'border_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['nullable', 'boolean'],
            'remove_border' => ['nullable', 'boolean'],
        ]);

        $updates = ['updated_by' => $request->user()?->id];

        if ($request->boolean('remove_cover') && $report->cover_image_path) {
            Storage::disk('public')->delete($report->cover_image_path);
            $updates['cover_image_path'] = null;
        }
        if ($request->boolean('remove_border') && $report->border_image_path) {
            Storage::disk('public')->delete($report->border_image_path);
            $updates['border_image_path'] = null;
        }
        if ($request->hasFile('cover_image')) {
            if ($report->cover_image_path) {
                Storage::disk('public')->delete($report->cover_image_path);
            }
            $updates['cover_image_path'] = $request->file('cover_image')->store('monev-assets', 'public');
        }
        if ($request->hasFile('border_image')) {
            if ($report->border_image_path) {
                Storage::disk('public')->delete($report->border_image_path);
            }
            $updates['border_image_path'] = $request->file('border_image')->store('monev-assets', 'public');
        }

        $report->update($updates);
        $report->load(['creator:id,name', 'approver:id,name']);

        return response()->json([
            'message' => 'Desain Cover & Border Laporan berhasil diperbarui.',
            'data' => $report,
        ]);
    }

    public function approve(Request $request, MonevFinalReport $report): JsonResponse
    {
        $report->update([
            'status' => 'approved',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
            'updated_by' => $request->user()?->id,
        ]);

        $report->load(['creator:id,name', 'approver:id,name']);

        return response()->json([
            'message' => "Laporan Akhir Monev TA {$report->tahun} resmi difinalkan (Approved).",
            'data' => $report,
        ]);
    }

    public function downloadPdf(Request $request, MonevFinalReport $report): Response
    {
        $report->load(['approver:id,name']);

        $logoPath = public_path('logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath))
            : null;

        $coverBase64 = $this->storageImageToBase64($report->cover_image_path);
        $borderBase64 = $this->storageImageToBase64($report->border_image_path);

        $pdf = Pdf::loadView('pdf.monev-final-report', [
            'report' => $report,
            'snapshot' => $report->raw_snapshot ?? [],
            'sections' => array_merge(MonevFinalReportService::DEFAULT_SECTIONS, $report->sections_config ?? []),
            'rekomendasi' => $report->rekomendasi_items ?? [],
            'logoBase64' => $logoBase64,
            'coverBase64' => $coverBase64,
            'borderBase64' => $borderBase64,
        ])->setPaper('a4', 'portrait');

        $filename = "Laporan-Monev-Terintegrasi-TA-{$report->tahun}.pdf";

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    private function storageImageToBase64(?string $relativePath): ?string
    {
        if (! $relativePath || ! Storage::disk('public')->exists($relativePath)) {
            return null;
        }
        $bytes = Storage::disk('public')->get($relativePath);
        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) ?: 'png';
        $mime = $ext === 'jpg' ? 'jpeg' : $ext;

        return "data:image/{$mime};base64," . base64_encode($bytes);
    }
}
