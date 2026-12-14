<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use App\Services\PerencanaanExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerencanaanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $activePeriode = Periode::query()
            ->with('renstra')
            ->where('is_active', true)
            ->first()
            ?? Periode::query()->with('renstra')->latest('id')->first();

        $availableYears = $activePeriode
            ? range($activePeriode->tahun_mulai, $activePeriode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $year = (int) $request->query('tahun', 2026);
        if (! in_array($year, $availableYears, true)) {
            $year = $availableYears[0] ?? 2026;
        }

        $bidangId = $request->query('bidang_id', 'all');

        $bidangOptions = $activePeriode
            ? Bidang::query()
                ->where('periode_id', $activePeriode->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'penanggung_jawab', 'waka_bidang'])
            : collect();

        $programsQuery = RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->where('tahun', $year)
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->when($bidangId !== 'all' && is_numeric($bidangId), fn ($q) => $q->where('bidang_id', (int) $bidangId))
            ->orderBy('id');

        $programs = $programsQuery->get()->map(function (RencanaProgram $prog): array {
            $kegiatans = $prog->kegiatans;
            $usulan = $kegiatans->sum('anggaran_usulan');
            $nphd = $kegiatans->sum('bantuan_nphd');

            return [
                'id' => $prog->id,
                'kode' => $prog->kode,
                'bidang_id' => $prog->bidang_id,
                'bidang' => $prog->bidang?->nama ?? '-',
                'bidang_kode' => $prog->bidang?->kode ?? '-',
                'penanggung_jawab' => $prog->penanggung_jawab ?? '-',
                'nama_rencana' => $prog->nama_program,
                'latar_belakang' => $prog->latar_belakang ?? '',
                'sumber_dana' => $prog->sumber_dana,
                'periode' => "Renja {$prog->tahun}",
                'usulan_anggaran' => $usulan,
                'bantuan_nphd' => $nphd,
                'selisih_swadaya' => max(0, $usulan - $nphd),
                'komponen_rab' => $kegiatans->count(),
                'status' => $prog->status,
                'kegiatan_items' => $kegiatans->map(fn (RencanaKegiatan $k) => [
                    'id' => $k->id,
                    'nama' => $k->nama_kegiatan,
                    'waktu' => $k->waktu ?? '-',
                    'lokasi' => $k->lokasi ?? '-',
                    'wilayah' => $k->wilayah ?? '-',
                    'peserta' => $k->peserta ?? '-',
                    'output' => $k->output ?? '-',
                    'outcome' => $k->outcome ?? '-',
                    'anggaran_usulan' => $k->anggaran_usulan,
                    'bantuan_nphd' => $k->bantuan_nphd,
                    'selisih' => max(0, $k->anggaran_usulan - $k->bantuan_nphd),
                    'catatan' => $k->catatan_belanja ?? '-',
                    'status' => $k->status,
                ])->values()->all(),
            ];
        })->values()->all();

        $totalPrograms = count($programs);
        $totalKegiatan = array_sum(array_map(fn (array $p) => count($p['kegiatan_items']), $programs));
        $totalUsulan = array_sum(array_column($programs, 'usulan_anggaran'));
        $totalNphd = array_sum(array_column($programs, 'bantuan_nphd'));
        $ditetapkan = count(array_filter($programs, fn (array $p) => in_array($p['status'], ['Ditetapkan', 'Telah Dilaksanakan'], true)));
        $direncanakan = $totalPrograms - $ditetapkan;

        return response()->json([
            'role' => UserRole::Admin->value,
            'tahun' => $year,
            'available_years' => $availableYears,
            'bidang_options' => $bidangOptions,
            'active_periode' => $activePeriode,
            'title' => 'Perencanaan & Belanja Hibah (NPHD)',
            'description' => 'Penyusunan program kerja, rencana belanja bersumber dari NPHD / Hibah Pemerintah per Bidang dan Tahun.',
            'summary' => [
                'total_rencana' => $totalPrograms,
                'total_kegiatan' => $totalKegiatan,
                'total_usulan' => $totalUsulan,
                'total_nphd' => $totalNphd,
                'komponen_rab' => $totalKegiatan,
                'telah_dilaksanakan' => $ditetapkan,
                'proses' => $direncanakan,
                'disetujui' => $ditetapkan,
                'dalam_penyusunan' => $direncanakan,
            ],
            'items' => $programs,
        ]);
    }

    public function storeProgram(Request $request): JsonResponse
    {
        $activePeriode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->firstOrFail();

        $validated = $request->validate([
            'bidang_id' => [
                'required',
                'integer',
                Rule::exists('bidangs', 'id')->where('periode_id', $activePeriode->id),
            ],
            'tahun' => ['required', 'integer', 'min:'.$activePeriode->tahun_mulai, 'max:'.$activePeriode->tahun_selesai],
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'latar_belakang' => ['nullable', 'string', 'max:2000'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Telah Dilaksanakan'])],
        ]);

        $bidang = Bidang::findOrFail($validated['bidang_id']);
        $nextSeq = RencanaProgram::where('periode_id', $activePeriode->id)
            ->where('tahun', $validated['tahun'])
            ->count() + 1;

        $program = RencanaProgram::create([
            'periode_id' => $activePeriode->id,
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
            'message' => "Program '{$program->nama_program}' berhasil ditambahkan untuk {$bidang->nama} ({$program->tahun}).",
            'data' => $program,
        ], 201);
    }

    public function tetapkanProgram(RencanaProgram $program): JsonResponse
    {
        $program->update(['status' => 'Ditetapkan']);
        $program->kegiatans()->where('status', 'Direncanakan')->update(['status' => 'Ditetapkan']);

        return response()->json([
            'message' => "Program '{$program->nama_program}' telah ditetapkan.",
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
            'output' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:1000'],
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
            'output' => $validated['output'] ?? null,
            'outcome' => $validated['outcome'] ?? null,
            'anggaran_usulan' => $validated['anggaran_usulan'],
            'bantuan_nphd' => $validated['bantuan_nphd'],
            'catatan_belanja' => $validated['catatan_belanja'] ?? null,
            'status' => ($validated['status'] ?? null) ?: 'Direncanakan',
        ]);

        return response()->json([
            'message' => "Rincian kegiatan & belanja '{$kegiatan->nama_kegiatan}' berhasil ditambahkan.",
            'data' => $kegiatan,
        ], 201);
    }

    public function updateProgram(Request $request, RencanaProgram $program): JsonResponse
    {
        $validated = $request->validate([
            'bidang_id' => ['sometimes', 'integer', 'exists:bidangs,id'],
            'tahun' => ['sometimes', 'integer', 'min:2020', 'max:2040'],
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'sumber_dana' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Berjalan', 'Selesai'])],
            'latar_belakang' => ['nullable', 'string', 'max:2000'],
        ]);

        $program->update($validated);

        return response()->json([
            'message' => "Program '{$program->nama_program}' berhasil diperbarui.",
            'data' => $program->fresh(),
        ]);
    }

    public function updateKegiatan(Request $request, RencanaKegiatan $kegiatan): JsonResponse
    {
        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'output' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:1000'],
            'anggaran_usulan' => ['required', 'integer', 'min:0'],
            'bantuan_nphd' => ['required', 'integer', 'min:0'],
            'catatan_belanja' => ['nullable', 'string', 'max:1500'],
            'status' => ['nullable', 'string', Rule::in(['Direncanakan', 'Ditetapkan', 'Berjalan', 'Selesai'])],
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

    public function downloadTemplate(PerencanaanExcelService $excel): StreamedResponse
    {
        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->firstOrFail();

        return $excel->downloadTemplate($periode);
    }

    public function exportExcel(Request $request, PerencanaanExcelService $excel): StreamedResponse
    {
        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->firstOrFail();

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
            'tahun' => ['nullable', 'integer'],
        ]);

        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->firstOrFail();

        $defaultTahun = $request->filled('tahun') && is_numeric($request->input('tahun'))
            ? (int) $request->input('tahun')
            : null;

        $result = $excel->import($request->file('file'), $periode, $defaultTahun);

        return response()->json([
            'message' => "Import selesai: {$result['programs_created']} program baru, {$result['kegiatans_created']} kegiatan ditambahkan ({$result['skipped']} baris dilewati).",
            'result' => $result,
        ]);
    }
}
