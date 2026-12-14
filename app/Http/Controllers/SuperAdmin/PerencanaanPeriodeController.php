<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use App\Models\RenjaSubmissionWindow;
use App\Services\PerencanaanExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerencanaanPeriodeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $periodes = Periode::query()
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_mulai')
            ->get(['id', 'nama', 'tahun_mulai', 'tahun_selesai', 'is_active']);

        $selectedPeriodeId = $request->filled('periode_id')
            ? (int) $request->query('periode_id')
            : ($periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);

        $selectedPeriode = $periodes->firstWhere('id', $selectedPeriodeId);

        $availableYears = $selectedPeriode
            ? range($selectedPeriode->tahun_mulai, $selectedPeriode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $yearFilter = $request->query('tahun', 'all');
        $bidangFilter = $request->query('bidang_id', 'all');

        $bidangOptions = $selectedPeriodeId
            ? Bidang::query()
                ->where('periode_id', $selectedPeriodeId)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'penanggung_jawab'])
            : collect();

        $programsQuery = RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->when($selectedPeriodeId, fn ($q) => $q->where('periode_id', $selectedPeriodeId))
            ->when($yearFilter !== 'all' && is_numeric($yearFilter), fn ($q) => $q->where('tahun', (int) $yearFilter))
            ->when($bidangFilter !== 'all' && is_numeric($bidangFilter), fn ($q) => $q->where('bidang_id', (int) $bidangFilter))
            ->orderBy('tahun')
            ->orderBy('id');

        $programs = $programsQuery->get()->map(function (RencanaProgram $prog): array {
            $kegiatans = $prog->kegiatans;
            $usulan = (int) $kegiatans->sum('anggaran_usulan');
            $nphd = (int) $kegiatans->sum('bantuan_nphd');

            return [
                'id' => $prog->id,
                'periode_id' => $prog->periode_id,
                'bidang_id' => $prog->bidang_id,
                'tahun' => $prog->tahun,
                'kode' => $prog->kode,
                'bidang' => $prog->bidang?->nama ?? '-',
                'bidang_kode' => $prog->bidang?->kode ?? '-',
                'nama_program' => $prog->nama_program,
                'penanggung_jawab' => $prog->penanggung_jawab ?? '-',
                'latar_belakang' => $prog->latar_belakang ?? '',
                'sumber_dana' => $prog->sumber_dana,
                'status' => $prog->status,
                'usulan_anggaran' => $usulan,
                'bantuan_nphd' => $nphd,
                'kegiatan_items' => $kegiatans->map(fn (RencanaKegiatan $k) => [
                    'id' => $k->id,
                    'nama_kegiatan' => $k->nama_kegiatan,
                    'waktu' => $k->waktu ?? '',
                    'lokasi' => $k->lokasi ?? '',
                    'wilayah' => $k->wilayah ?? '',
                    'peserta' => $k->peserta ?? '',
                    'anggaran_usulan' => $k->anggaran_usulan,
                    'bantuan_nphd' => $k->bantuan_nphd,
                    'catatan_belanja' => $k->catatan_belanja ?? '',
                    'status' => $k->status,
                ])->values()->all(),
            ];
        })->values()->all();

        $windowsByYear = $selectedPeriodeId
            ? RenjaSubmissionWindow::query()
                ->where('periode_id', $selectedPeriodeId)
                ->get()
                ->keyBy('tahun')
            : collect();

        $renjaWindows = collect($availableYears)->map(function (int $yr) use ($windowsByYear): array {
            /** @var RenjaSubmissionWindow|null $w */
            $w = $windowsByYear->get($yr);
            return [
                'tahun' => $yr,
                'is_open' => (bool) ($w?->is_open ?? false),
                'is_currently_open' => $w ? $w->isCurrentlyOpen() : false,
                'deadline_at' => $w?->deadline_at?->format('Y-m-d\TH:i'),
                'deadline_label' => $w?->deadline_at?->translatedFormat('d M Y, H:i'),
                'catatan' => $w?->catatan ?? '',
            ];
        })->values()->all();

        return response()->json([
            'periodes' => $periodes,
            'selected_periode_id' => $selectedPeriodeId,
            'available_years' => $availableYears,
            'bidang_options' => $bidangOptions,
            'renja_windows' => $renjaWindows,
            'summary' => [
                'total_program' => count($programs),
                'total_kegiatan' => array_sum(array_map(fn (array $p) => count($p['kegiatan_items']), $programs)),
                'total_usulan' => array_sum(array_column($programs, 'usulan_anggaran')),
                'total_nphd' => array_sum(array_column($programs, 'bantuan_nphd')),
            ],
            'items' => $programs,
        ]);
    }

    public function saveRenjaWindow(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode_id' => ['required', 'integer', 'exists:periodes,id'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'is_open' => ['required', 'boolean'],
            'deadline_at' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $window = RenjaSubmissionWindow::updateOrCreate(
            [
                'periode_id' => $validated['periode_id'],
                'tahun' => $validated['tahun'],
            ],
            [
                'is_open' => $validated['is_open'],
                'deadline_at' => $validated['deadline_at'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'opened_by' => $request->user()?->id,
            ],
        );

        $statusLabel = $window->isCurrentlyOpen() ? 'dibuka' : 'ditutup';

        return response()->json([
            'message' => "Pengajuan Renja Tahun {$window->tahun} berhasil {$statusLabel}.",
            'data' => $window,
        ]);
    }

    public function storeProgram(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode_id' => ['required', 'integer', 'exists:periodes,id'],
            'bidang_id' => [
                'required',
                'integer',
                Rule::exists('bidangs', 'id')->where('periode_id', $request->input('periode_id')),
            ],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'latar_belakang' => ['nullable', 'string', 'max:2000'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Telah Dilaksanakan'])],
        ]);

        $bidang = Bidang::findOrFail($validated['bidang_id']);
        $nextSeq = RencanaProgram::where('periode_id', $validated['periode_id'])
            ->where('tahun', $validated['tahun'])
            ->count() + 1;

        $program = RencanaProgram::create([
            'periode_id' => $validated['periode_id'],
            'bidang_id' => $bidang->id,
            'tahun' => $validated['tahun'],
            'kode' => sprintf('%s-%d-%02d', $bidang->kode, $validated['tahun'], $nextSeq),
            'nama_program' => $validated['nama_program'],
            'penanggung_jawab' => ($validated['penanggung_jawab'] ?? null) ?: $bidang->penanggung_jawab,
            'latar_belakang' => $validated['latar_belakang'] ?? null,
            'sumber_dana' => ($validated['sumber_dana'] ?? null) ?: 'NPHD / Hibah Pemerintah',
            'status' => ($validated['status'] ?? null) ?: 'Direncanakan',
        ]);

        return response()->json([
            'message' => "Program '{$program->nama_program}' berhasil dibuat.",
            'data' => $program,
        ], 201);
    }

    public function updateProgram(Request $request, RencanaProgram $program): JsonResponse
    {
        $validated = $request->validate([
            'bidang_id' => [
                'required',
                'integer',
                Rule::exists('bidangs', 'id')->where('periode_id', $program->periode_id),
            ],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'latar_belakang' => ['nullable', 'string', 'max:2000'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Telah Dilaksanakan'])],
        ]);

        $program->update([
            'bidang_id' => $validated['bidang_id'],
            'tahun' => $validated['tahun'],
            'nama_program' => $validated['nama_program'],
            'penanggung_jawab' => $validated['penanggung_jawab'] ?? $program->penanggung_jawab,
            'latar_belakang' => $validated['latar_belakang'] ?? null,
            'sumber_dana' => ($validated['sumber_dana'] ?? null) ?: 'NPHD / Hibah Pemerintah',
            'status' => ($validated['status'] ?? null) ?: $program->status,
        ]);

        return response()->json([
            'message' => "Program '{$program->nama_program}' berhasil diperbarui.",
            'data' => $program->fresh(),
        ]);
    }

    public function tetapkanProgram(RencanaProgram $program): JsonResponse
    {
        $program->update(['status' => 'Ditetapkan']);
        $program->kegiatans()->where('status', 'Direncanakan')->update(['status' => 'Ditetapkan']);

        return response()->json([
            'message' => "Program '{$program->nama_program}' berhasil ditetapkan.",
            'data' => $program->fresh(),
        ]);
    }

    public function destroyProgram(RencanaProgram $program): JsonResponse
    {
        $nama = $program->nama_program;
        $program->delete();

        return response()->json([
            'message' => "Program '{$nama}' berhasil dihapus.",
        ]);
    }

    public function storeKegiatan(Request $request, RencanaProgram $program): JsonResponse
    {
        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'anggaran_usulan' => ['required', 'integer', 'min:0'],
            'bantuan_nphd' => ['required', 'integer', 'min:0'],
            'catatan_belanja' => ['nullable', 'string', 'max:1500'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Selesai'])],
        ]);

        $kegiatan = $program->kegiatans()->create([
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'waktu' => $validated['waktu'] ?? null,
            'lokasi' => $validated['lokasi'] ?? null,
            'wilayah' => $validated['wilayah'] ?? null,
            'peserta' => $validated['peserta'] ?? null,
            'anggaran_usulan' => $validated['anggaran_usulan'],
            'bantuan_nphd' => $validated['bantuan_nphd'],
            'catatan_belanja' => $validated['catatan_belanja'] ?? null,
            'status' => ($validated['status'] ?? null) ?: 'Direncanakan',
        ]);

        return response()->json([
            'message' => "Kegiatan & belanja '{$kegiatan->nama_kegiatan}' berhasil ditambahkan.",
            'data' => $kegiatan,
        ], 201);
    }

    public function updateKegiatan(Request $request, RencanaKegiatan $kegiatan): JsonResponse
    {
        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'anggaran_usulan' => ['required', 'integer', 'min:0'],
            'bantuan_nphd' => ['required', 'integer', 'min:0'],
            'catatan_belanja' => ['nullable', 'string', 'max:1500'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Selesai'])],
        ]);

        $kegiatan->update($validated);

        return response()->json([
            'message' => "Kegiatan '{$kegiatan->nama_kegiatan}' berhasil diperbarui.",
            'data' => $kegiatan->fresh(),
        ]);
    }

    public function destroyKegiatan(RencanaKegiatan $kegiatan): JsonResponse
    {
        $nama = $kegiatan->nama_kegiatan;
        $kegiatan->delete();

        return response()->json([
            'message' => "Kegiatan '{$nama}' berhasil dihapus.",
        ]);
    }

    public function downloadTemplate(Request $request, PerencanaanExcelService $excel): StreamedResponse
    {
        $periode = $this->resolvePeriode($request);

        return $excel->downloadTemplate($periode);
    }

    public function exportExcel(Request $request, PerencanaanExcelService $excel): StreamedResponse
    {
        $periode = $this->resolvePeriode($request);
        $tahun = $request->filled('tahun') && is_numeric($request->query('tahun'))
            ? (int) $request->query('tahun')
            : null;
        $bidangId = $request->filled('bidang_id') && is_numeric($request->query('bidang_id'))
            ? (int) $request->query('bidang_id')
            : null;

        return $excel->export($periode, $tahun, $bidangId);
    }

    public function importExcel(Request $request, PerencanaanExcelService $excel): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'periode_id' => ['nullable', 'integer', 'exists:periodes,id'],
            'tahun' => ['nullable', 'integer'],
        ]);

        $periode = $this->resolvePeriode($request);
        $defaultTahun = $request->filled('tahun') && is_numeric($request->input('tahun'))
            ? (int) $request->input('tahun')
            : null;

        $result = $excel->import($request->file('file'), $periode, $defaultTahun);

        return response()->json([
            'message' => "Import selesai: {$result['programs_created']} program baru, {$result['kegiatans_created']} kegiatan ditambahkan ({$result['skipped']} baris dilewati).",
            'result' => $result,
        ]);
    }

    private function resolvePeriode(Request $request): Periode
    {
        if ($request->filled('periode_id')) {
            return Periode::findOrFail((int) $request->input('periode_id'));
        }

        return Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->firstOrFail();
    }
}
