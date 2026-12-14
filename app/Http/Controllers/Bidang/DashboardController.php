<?php

namespace App\Http\Controllers\Bidang;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use App\Models\RenjaSubmissionWindow;
use App\Models\User;
use App\Services\OperatorRealisasiExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private function formatWindow(?RenjaSubmissionWindow $window, int $year): array
    {
        return [
            'tahun' => $year,
            'is_open' => (bool) ($window?->is_open ?? false),
            'is_currently_open' => $window ? $window->isCurrentlyOpen() : false,
            'deadline_at' => $window?->deadline_at?->toIso8601String(),
            'deadline_label' => $window?->deadline_at?->timezone('Asia/Jakarta')->format('d M Y H:i') . ($window?->deadline_at ? ' WIB' : ''),
            'catatan' => $window?->catatan ?? '',
        ];
    }

    private function resolveUserBidang(User $user, ?Periode $activePeriode): ?Bidang
    {
        return Bidang::query()
            ->where('user_id', $user->id)
            ->when($activePeriode, fn ($q) => $q->orderByRaw('CASE WHEN periode_id = ? THEN 0 ELSE 1 END', [$activePeriode->id]))
            ->latest('id')
            ->first();
    }

    private function ensureWindowOpen(int $periodeId, int $tahun): ?JsonResponse
    {
        $window = RenjaSubmissionWindow::query()
            ->where('periode_id', $periodeId)
            ->where('tahun', $tahun)
            ->first();

        if (! $window || ! $window->isCurrentlyOpen()) {
            $reason = $window && $window->is_open && $window->deadline_at?->isPast()
                ? "Batas waktu pengajuan Renja Tahun {$tahun} telah berakhir."
                : "Pengajuan Renja Tahun {$tahun} sedang ditutup oleh Super Admin.";

            return response()->json(['message' => $reason], 422);
        }

        return null;
    }

    private function ensureProgramEditableByBidang(?RencanaProgram $program, User $user): ?JsonResponse
    {
        if (! $program) {
            return response()->json(['message' => 'Program tidak ditemukan.'], 404);
        }

        $program->loadMissing('bidang');
        if ((int) $program->bidang?->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Anda tidak berwenang mengubah perencanaan bidang lain.'], 403);
        }

        if ($program->status !== 'Direncanakan') {
            return response()->json([
                'message' => 'Program sudah di-ACC / ditetapkan sehingga perencanaan terkunci. Anda hanya dapat mengisi pelaporan.',
            ], 422);
        }

        return $this->ensureWindowOpen((int) $program->periode_id, (int) $program->tahun);
    }
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $activePeriode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        $availableYears = $activePeriode
            ? range($activePeriode->tahun_mulai, $activePeriode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $year = (int) $request->query('tahun', 2026);
        if (! in_array($year, $availableYears, true)) {
            $year = $availableYears[0] ?? 2026;
        }

        $bidang = $this->resolveUserBidang($user, $activePeriode);

        $window = $activePeriode
            ? RenjaSubmissionWindow::query()
                ->where('periode_id', $activePeriode->id)
                ->where('tahun', $year)
                ->first()
            : null;
        $renjaWindow = $this->formatWindow($window, $year);

        if (! $bidang) {
            return response()->json([
                'role' => UserRole::Bidang->value,
                'role_label' => UserRole::Bidang->label(),
                'tahun' => $year,
                'available_years' => $availableYears,
                'renja_window' => $renjaWindow,
                'bidang' => null,
                'title' => 'Workspace Bidang',
                'description' => 'Akun Anda belum ditautkan ke Bidang manapun. Hubungi Admin atau Super Admin Renbang.',
                'summary' => [
                    'total_program' => 0,
                    'total_kegiatan' => 0,
                    'total_nphd' => 0,
                    'total_serap' => 0,
                    'avg_progres' => 0,
                    'total_peserta' => 0,
                ],
                'programs' => [],
            ]);
        }

        $programs = RencanaProgram::query()
            ->with('kegiatans')
            ->where('bidang_id', $bidang->id)
            ->where('tahun', $year)
            ->orderBy('id')
            ->get();

        $allKegiatans = $programs->flatMap->kegiatans;

        $mappedPrograms = $programs->map(function (RencanaProgram $prog): array {
            return [
                'id' => $prog->id,
                'tahun' => (int) $prog->tahun,
                'kode' => $prog->kode,
                'nama_program' => $prog->nama_program,
                'penanggung_jawab' => $prog->penanggung_jawab ?? '-',
                'latar_belakang' => $prog->latar_belakang ?? '',
                'sumber_dana' => $prog->sumber_dana ?? 'NPHD / Hibah Pemerintah',
                'status' => $prog->status,
                'is_locked' => $prog->status !== 'Direncanakan',
                'anggaran_usulan' => (int) $prog->kegiatans->sum('anggaran_usulan'),
                'bantuan_nphd' => (int) $prog->kegiatans->sum('bantuan_nphd'),
                'realisasi_serap' => (int) $prog->kegiatans->sum('realisasi_serap'),
                'kegiatans' => $prog->kegiatans->map(fn (RencanaKegiatan $k) => [
                    'id' => $k->id,
                    'nama_kegiatan' => $k->nama_kegiatan,
                    'waktu' => $k->waktu ?? '',
                    'lokasi' => $k->lokasi ?? '',
                    'wilayah' => $k->wilayah ?? '',
                    'peserta' => $k->peserta ?? '',
                    'capaian_peserta' => (int) $k->capaian_peserta,
                    'output' => $k->output ?? '',
                    'outcome' => $k->outcome ?? '',
                    'dokumentasi_url' => $k->dokumentasi_url,
                    'anggaran_usulan' => (int) $k->anggaran_usulan,
                    'bantuan_nphd' => (int) $k->bantuan_nphd,
                    'catatan_belanja' => $k->catatan_belanja ?? '',
                    'realisasi_serap' => (int) $k->realisasi_serap,
                    'progres' => (int) $k->progres,
                    'status' => $k->status,
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'role' => UserRole::Bidang->value,
            'role_label' => UserRole::Bidang->label(),
            'tahun' => $year,
            'available_years' => $availableYears,
            'renja_window' => $renjaWindow,
            'bidang' => [
                'id' => $bidang->id,
                'kode' => $bidang->kode,
                'nama' => $bidang->nama,
                'waka_bidang' => $bidang->waka_bidang ?? '-',
                'penanggung_jawab' => $bidang->penanggung_jawab ?? '-',
            ],
            'title' => $bidang->nama,
            'description' => 'Isi pelaporan pelaksanaan kegiatan, penyerapan anggaran, output, outcome, dan dokumentasi agar langsung masuk ke Monitoring Kwarda.',
            'summary' => [
                'total_program' => $programs->count(),
                'total_kegiatan' => $allKegiatans->count(),
                'total_nphd' => (int) $allKegiatans->sum('bantuan_nphd'),
                'total_serap' => (int) $allKegiatans->sum('realisasi_serap'),
                'avg_progres' => $allKegiatans->count() > 0 ? (int) round($allKegiatans->avg('progres')) : 0,
                'total_peserta' => (int) $allKegiatans->sum('capaian_peserta'),
            ],
            'programs' => $mappedPrograms,
        ]);
    }

    public function storeProgram(Request $request): JsonResponse
    {
        $activePeriode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();
        $bidang = $this->resolveUserBidang($request->user(), $activePeriode);

        if (! $bidang) {
            return response()->json([
                'message' => 'Akun Anda belum ditautkan ke Bidang manapun.',
            ], 403);
        }

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'latar_belakang' => ['nullable', 'string', 'max:2000'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
            'nama_kegiatan' => ['nullable', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'output' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:1000'],
            'anggaran_usulan' => ['nullable', 'integer', 'min:0'],
            'bantuan_nphd' => ['nullable', 'integer', 'min:0'],
            'catatan_belanja' => ['nullable', 'string', 'max:500'],
        ]);

        if ($errorResponse = $this->ensureWindowOpen((int) $bidang->periode_id, (int) $validated['tahun'])) {
            return $errorResponse;
        }

        $nextSeq = RencanaProgram::query()
            ->where('periode_id', $bidang->periode_id)
            ->where('tahun', $validated['tahun'])
            ->count() + 1;

        $program = RencanaProgram::create([
            'periode_id' => $bidang->periode_id,
            'bidang_id' => $bidang->id,
            'tahun' => $validated['tahun'],
            'kode' => sprintf('%s-%d-%02d', $bidang->kode, $validated['tahun'], $nextSeq),
            'nama_program' => $validated['nama_program'],
            'penanggung_jawab' => ($validated['penanggung_jawab'] ?? null) ?: $bidang->penanggung_jawab,
            'latar_belakang' => $validated['latar_belakang'] ?? null,
            'sumber_dana' => ($validated['sumber_dana'] ?? null) ?: 'NPHD / Hibah Pemerintah',
            'status' => 'Direncanakan',
        ]);

        if (! empty($validated['nama_kegiatan'])) {
            RencanaKegiatan::create([
                'rencana_program_id' => $program->id,
                'nama_kegiatan' => $validated['nama_kegiatan'],
                'waktu' => $validated['waktu'] ?? null,
                'lokasi' => $validated['lokasi'] ?? null,
                'wilayah' => $validated['wilayah'] ?? null,
                'peserta' => $validated['peserta'] ?? null,
                'output' => $validated['output'] ?? null,
                'outcome' => $validated['outcome'] ?? null,
                'anggaran_usulan' => (int) ($validated['anggaran_usulan'] ?? 0),
                'bantuan_nphd' => (int) ($validated['bantuan_nphd'] ?? 0),
                'catatan_belanja' => $validated['catatan_belanja'] ?? null,
                'realisasi_serap' => 0,
                'progres' => 0,
                'capaian_peserta' => 0,
                'status' => 'Direncanakan',
            ]);
        }

        return response()->json([
            'message' => "Pengajuan Renja \"{$program->nama_program}\" berhasil dikirim untuk direview.",
            'data' => $program->load('kegiatans'),
        ], 201);
    }

    public function updateProgram(Request $request, RencanaProgram $program): JsonResponse
    {
        if ($errorResponse = $this->ensureProgramEditableByBidang($program, $request->user())) {
            return $errorResponse;
        }

        $validated = $request->validate([
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'latar_belakang' => ['nullable', 'string', 'max:2000'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
        ]);

        $program->update([
            'nama_program' => $validated['nama_program'],
            'penanggung_jawab' => $validated['penanggung_jawab'] ?? $program->penanggung_jawab,
            'latar_belakang' => $validated['latar_belakang'] ?? null,
            'sumber_dana' => ($validated['sumber_dana'] ?? null) ?: 'NPHD / Hibah Pemerintah',
        ]);

        return response()->json([
            'message' => "Pengajuan Renja \"{$program->nama_program}\" berhasil diperbarui.",
            'data' => $program->fresh('kegiatans'),
        ]);
    }

    public function storeKegiatan(Request $request, RencanaProgram $program): JsonResponse
    {
        if ($errorResponse = $this->ensureProgramEditableByBidang($program, $request->user())) {
            return $errorResponse;
        }

        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'output' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:1000'],
            'anggaran_usulan' => ['required', 'integer', 'min:0'],
            'bantuan_nphd' => ['nullable', 'integer', 'min:0'],
            'catatan_belanja' => ['nullable', 'string', 'max:500'],
        ]);

        $kegiatan = RencanaKegiatan::create([
            'rencana_program_id' => $program->id,
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'waktu' => $validated['waktu'] ?? null,
            'lokasi' => $validated['lokasi'] ?? null,
            'wilayah' => $validated['wilayah'] ?? null,
            'peserta' => $validated['peserta'] ?? null,
            'output' => $validated['output'] ?? null,
            'outcome' => $validated['outcome'] ?? null,
            'anggaran_usulan' => $validated['anggaran_usulan'],
            'bantuan_nphd' => (int) ($validated['bantuan_nphd'] ?? 0),
            'catatan_belanja' => $validated['catatan_belanja'] ?? null,
            'realisasi_serap' => 0,
            'progres' => 0,
            'capaian_peserta' => 0,
            'status' => 'Direncanakan',
        ]);

        return response()->json([
            'message' => "Kegiatan Renja \"{$kegiatan->nama_kegiatan}\" berhasil ditambahkan.",
            'data' => $kegiatan,
        ], 201);
    }

    public function updatePerencanaanKegiatan(Request $request, RencanaKegiatan $kegiatan): JsonResponse
    {
        $kegiatan->loadMissing('program.bidang');
        if ($errorResponse = $this->ensureProgramEditableByBidang($kegiatan->program, $request->user())) {
            return $errorResponse;
        }

        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:80'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'peserta' => ['nullable', 'string', 'max:80'],
            'output' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:1000'],
            'anggaran_usulan' => ['required', 'integer', 'min:0'],
            'bantuan_nphd' => ['nullable', 'integer', 'min:0'],
            'catatan_belanja' => ['nullable', 'string', 'max:500'],
        ]);

        $kegiatan->update([
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'waktu' => $validated['waktu'] ?? null,
            'lokasi' => $validated['lokasi'] ?? null,
            'wilayah' => $validated['wilayah'] ?? null,
            'peserta' => $validated['peserta'] ?? null,
            'output' => $validated['output'] ?? null,
            'outcome' => $validated['outcome'] ?? null,
            'anggaran_usulan' => $validated['anggaran_usulan'],
            'bantuan_nphd' => (int) ($validated['bantuan_nphd'] ?? $kegiatan->bantuan_nphd),
            'catatan_belanja' => $validated['catatan_belanja'] ?? null,
        ]);

        return response()->json([
            'message' => "Rencana kegiatan \"{$kegiatan->nama_kegiatan}\" berhasil diperbarui.",
            'data' => $kegiatan->fresh(),
        ]);
    }

    public function destroyPerencanaanKegiatan(Request $request, RencanaKegiatan $kegiatan): JsonResponse
    {
        $kegiatan->loadMissing('program.bidang');
        if ($errorResponse = $this->ensureProgramEditableByBidang($kegiatan->program, $request->user())) {
            return $errorResponse;
        }

        $nama = $kegiatan->nama_kegiatan;
        $kegiatan->delete();

        return response()->json([
            'message' => "Rencana kegiatan \"{$nama}\" berhasil dihapus.",
        ]);
    }

    public function updateKegiatan(
        Request $request,
        RencanaKegiatan $kegiatan,
        OperatorRealisasiExcelService $excel,
    ): JsonResponse {
        $kegiatan->loadMissing('program.bidang');
        $ownerUserId = $kegiatan->program?->bidang?->user_id;

        if ((int) $ownerUserId !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak berwenang mengubah kegiatan bidang lain.',
            ], 403);
        }

        if ($kegiatan->program?->status === 'Direncanakan') {
            return response()->json([
                'message' => 'Program belum di-ACC / ditetapkan. Pelaporan hanya terbuka setelah pengajuan Renja di-ACC.',
            ], 422);
        }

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
            'message' => "Pelaporan kegiatan \"{$kegiatan->nama_kegiatan}\" berhasil disimpan dan disinkronkan ke Monitoring.",
            'data' => $kegiatan->fresh(),
        ]);
    }
}
