<?php

namespace App\Http\Controllers\Bidang;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use App\Services\OperatorRealisasiExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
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

        $bidang = Bidang::query()
            ->where('user_id', $user->id)
            ->when($activePeriode, fn ($q) => $q->orderByRaw('CASE WHEN periode_id = ? THEN 0 ELSE 1 END', [$activePeriode->id]))
            ->latest('id')
            ->first();

        if (! $bidang) {
            return response()->json([
                'role' => UserRole::Bidang->value,
                'role_label' => UserRole::Bidang->label(),
                'tahun' => $year,
                'available_years' => $availableYears,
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
                'kode' => $prog->kode,
                'nama_program' => $prog->nama_program,
                'penanggung_jawab' => $prog->penanggung_jawab ?? '-',
                'status' => $prog->status,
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
                    'bantuan_nphd' => (int) $k->bantuan_nphd,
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
