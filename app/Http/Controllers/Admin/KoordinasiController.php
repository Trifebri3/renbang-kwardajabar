<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\MonitoringKoordinasi;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KoordinasiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        $tahun = (int) $request->query('tahun', 2026);
        $status = (string) $request->query('status', 'all');

        $query = MonitoringKoordinasi::query()
            ->with(['bidang:id,kode,nama', 'program:id,kode,nama_program', 'kegiatan:id,nama_kegiatan'])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $tahun)
            ->latest('id');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $items = $query->get();

        return response()->json([
            'tahun' => $tahun,
            'summary' => [
                'total' => $items->count(),
                'terbuka' => $items->where('status', 'terbuka')->count(),
                'dalam_proses' => $items->where('status', 'dalam_proses')->count(),
                'selesai' => $items->where('status', 'selesai')->count(),
            ],
            'bidang_options' => $periode
                ? Bidang::query()->where('periode_id', $periode->id)->orderBy('id')->get(['id', 'kode', 'nama'])
                : [],
            'program_options' => $periode
                ? RencanaProgram::query()->where('periode_id', $periode->id)->where('tahun', $tahun)->orderBy('id')->get(['id', 'bidang_id', 'kode', 'nama_program'])
                : [],
            'items' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2040'],
            'bidang_id' => ['nullable', 'integer', 'exists:bidangs,id'],
            'rencana_program_id' => ['nullable', 'integer', 'exists:rencana_programs,id'],
            'rencana_kegiatan_id' => ['nullable', 'integer', 'exists:rencana_kegiatans,id'],
            'kendala' => ['required', 'string', 'max:2000'],
            'catatan_koordinasi' => ['nullable', 'string', 'max:2000'],
            'tindak_lanjut' => ['required', 'string', 'max:2000'],
            'pic' => ['required', 'string', 'max:150'],
            'batas_waktu' => ['nullable', 'date'],
            'status' => ['nullable', 'string', Rule::in(['terbuka', 'dalam_proses', 'selesai'])],
        ]);

        $item = MonitoringKoordinasi::create([
            ...$validated,
            'periode_id' => $periode?->id,
            'status' => $validated['status'] ?? 'terbuka',
            'created_by' => $request->user()?->id,
        ]);

        $item->load(['bidang:id,kode,nama', 'program:id,kode,nama_program']);

        return response()->json([
            'message' => 'Catatan koordinasi & tindak lanjut berhasil disimpan.',
            'data' => $item,
        ], 201);
    }

    public function update(Request $request, MonitoringKoordinasi $koordinasi): JsonResponse
    {
        $validated = $request->validate([
            'bidang_id' => ['nullable', 'integer', 'exists:bidangs,id'],
            'rencana_program_id' => ['nullable', 'integer', 'exists:rencana_programs,id'],
            'kendala' => ['sometimes', 'required', 'string', 'max:2000'],
            'catatan_koordinasi' => ['nullable', 'string', 'max:2000'],
            'tindak_lanjut' => ['sometimes', 'required', 'string', 'max:2000'],
            'pic' => ['sometimes', 'required', 'string', 'max:150'],
            'batas_waktu' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['terbuka', 'dalam_proses', 'selesai'])],
        ]);

        $koordinasi->update($validated);
        $koordinasi->load(['bidang:id,kode,nama', 'program:id,kode,nama_program']);

        return response()->json([
            'message' => 'Status tindak lanjut koordinasi berhasil diperbarui.',
            'data' => $koordinasi,
        ]);
    }

    public function destroy(MonitoringKoordinasi $koordinasi): JsonResponse
    {
        $koordinasi->delete();

        return response()->json([
            'message' => 'Catatan koordinasi berhasil dihapus.',
        ]);
    }
}
