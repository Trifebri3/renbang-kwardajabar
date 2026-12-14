<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use App\Models\User;
use App\Services\OperatorRealisasiExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperatorController extends Controller
{
    public function index(Request $request): JsonResponse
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

        $bidangId = $request->query('bidang_id', 'all');

        $bidangs = Bidang::query()
            ->with('user:id,name,email')
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->orderBy('id')
            ->get();

        $programs = RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->when($activePeriode, fn ($q) => $q->where('periode_id', $activePeriode->id))
            ->where('tahun', $year)
            ->orderBy('id')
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

        $kegiatanRows = [];
        foreach ($programs as $prog) {
            if ($bidangId !== 'all' && is_numeric($bidangId) && (int) $bidangId !== $prog->bidang_id) {
                continue;
            }
            foreach ($prog->kegiatans as $keg) {
                $kegiatanRows[] = [
                    'id' => $keg->id,
                    'bidang_id' => $prog->bidang_id,
                    'kode_bidang' => $prog->bidang?->kode ?? '-',
                    'nama_bidang' => $prog->bidang?->nama ?? '-',
                    'nama_program' => $prog->nama_program,
                    'nama_kegiatan' => $keg->nama_kegiatan,
                    'waktu' => $keg->waktu ?? '-',
                    'lokasi' => $keg->lokasi ?? '-',
                    'wilayah' => $keg->wilayah ?? '-',
                    'peserta' => $keg->peserta ?? '-',
                    'capaian_peserta' => (int) $keg->capaian_peserta,
                    'output' => $keg->output ?? '',
                    'outcome' => $keg->outcome ?? '',
                    'dokumentasi_url' => $keg->dokumentasi_url,
                    'bantuan_nphd' => (int) $keg->bantuan_nphd,
                    'realisasi_serap' => (int) $keg->realisasi_serap,
                    'progres' => (int) $keg->progres,
                    'status' => $keg->status,
                ];
            }
        }

        $totalPrograms = $programs->count();
        $ditetapkanCount = $programs->whereIn('status', ['Ditetapkan', 'Telah Dilaksanakan', 'Selesai'])->count();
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
            'description' => 'Input realisasi, serapan NPHD, progres, dan capaian peserta untuk semua bidang secara langsung atau via Excel.',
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
            'kegiatan_rows' => $kegiatanRows,
        ]);
    }

    public function updateKegiatan(
        Request $request,
        RencanaKegiatan $kegiatan,
        OperatorRealisasiExcelService $excel,
    ): JsonResponse {
        $validated = $request->validate([
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'realisasi_serap' => ['required', 'integer', 'min:0'],
            'progres' => ['required', 'integer', 'min:0', 'max:100'],
            'capaian_peserta' => ['required', 'integer', 'min:0'],
            'output' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:1000'],
            'dokumentasi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'status' => ['nullable', 'string', Rule::in(['Ditetapkan', 'Berjalan', 'Selesai', 'Direncanakan'])],
        ]);

        $status = $validated['status'] ?? null;
        if (! $status) {
            $status = $validated['progres'] >= 100
                ? 'Selesai'
                : ($validated['progres'] > 0 || $validated['realisasi_serap'] > 0 ? 'Berjalan' : 'Ditetapkan');
        }

        $updateData = [
            'realisasi_serap' => $validated['realisasi_serap'],
            'progres' => $validated['progres'],
            'capaian_peserta' => $validated['capaian_peserta'],
            'status' => $status,
        ];

        foreach (['waktu', 'lokasi', 'wilayah', 'peserta', 'output', 'outcome'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }
        if ($request->hasFile('dokumentasi')) {
            $updateData['dokumentasi_path'] = $request->file('dokumentasi')->store('dokumentasi', 'public');
        }

        $kegiatan->update($updateData);

        $excel->syncProgramStatus($kegiatan->rencana_program_id);

        return response()->json([
            'message' => "Realisasi kegiatan \"{$kegiatan->nama_kegiatan}\" berhasil disimpan.",
            'data' => $kegiatan->fresh(),
        ]);
    }

    public function downloadTemplate(Request $request, OperatorRealisasiExcelService $excel): StreamedResponse
    {
        $periode = $this->resolvePeriode();
        $tahun = (int) $request->query('tahun', 2026);
        $bidangId = $request->filled('bidang_id') && $request->query('bidang_id') !== 'all'
            ? (int) $request->query('bidang_id')
            : null;

        return $excel->downloadTemplate($periode, $tahun, $bidangId);
    }

    public function exportExcel(Request $request, OperatorRealisasiExcelService $excel): StreamedResponse
    {
        $periode = $this->resolvePeriode();
        $tahun = (int) $request->query('tahun', 2026);
        $bidangId = $request->filled('bidang_id') && $request->query('bidang_id') !== 'all'
            ? (int) $request->query('bidang_id')
            : null;

        return $excel->exportExcel($periode, $tahun, $bidangId);
    }

    public function importExcel(Request $request, OperatorRealisasiExcelService $excel): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $periode = $this->resolvePeriode();
        $result = $excel->importExcel($request->file('file'), $periode);

        return response()->json([
            'message' => "Import realisasi selesai: {$result['updated']} kegiatan diperbarui ({$result['skipped']} dilewati).",
            'result' => $result,
        ]);
    }

    private function resolvePeriode(): Periode
    {
        return Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->firstOrFail();
    }
}
