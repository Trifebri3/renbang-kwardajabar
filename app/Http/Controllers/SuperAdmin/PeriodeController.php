<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PeriodeController extends Controller
{
    public function index(): JsonResponse
    {
        $periodes = Periode::query()
            ->with('renstra')
            ->withCount('bidangs')
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_mulai')
            ->get();

        return response()->json([
            'items' => $periodes,
            'active_periode' => $periodes->firstWhere('is_active', true),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tahun_mulai' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tahun_selesai' => ['required', 'integer', 'gte:tahun_mulai', 'max:2100'],
            'ketua_kwarda' => ['nullable', 'string', 'max:255'],
            'sk_nomor' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $periode = DB::transaction(function () use ($validated): Periode {
            if (! empty($validated['is_active'])) {
                Periode::query()->update(['is_active' => false]);
            }

            return Periode::create($validated);
        });

        $periode->load('renstra');

        return response()->json([
            'message' => "Periode '{$periode->nama}' berhasil dibuat.",
            'data' => $periode,
        ], 201);
    }

    public function update(Request $request, Periode $periode): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tahun_mulai' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tahun_selesai' => ['required', 'integer', 'gte:tahun_mulai', 'max:2100'],
            'ketua_kwarda' => ['nullable', 'string', 'max:255'],
            'sk_nomor' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($periode, $validated): void {
            if (! empty($validated['is_active'])) {
                Periode::query()->where('id', '!=', $periode->id)->update(['is_active' => false]);
            }

            $periode->update($validated);
        });

        $periode->load('renstra');

        return response()->json([
            'message' => "Periode '{$periode->nama}' berhasil diperbarui.",
            'data' => $periode,
        ]);
    }

    public function activate(Periode $periode): JsonResponse
    {
        DB::transaction(function () use ($periode): void {
            Periode::query()->update(['is_active' => false]);
            $periode->update(['is_active' => true]);
        });

        $periode->load('renstra');

        return response()->json([
            'message' => "Periode '{$periode->nama}' ditetapkan sebagai acuan aktif.",
            'data' => $periode,
        ]);
    }

    public function destroy(Periode $periode): JsonResponse
    {
        if ($periode->renstra?->dokumen_path) {
            Storage::disk('public')->delete($periode->renstra->dokumen_path);
        }

        $nama = $periode->nama;
        $periode->delete();

        return response()->json([
            'message' => "Periode '{$nama}' berhasil dihapus.",
        ]);
    }

    public function saveRenstra(Request $request, Periode $periode): JsonResponse
    {
        foreach (['misi', 'tujuan', 'sasaran_strategis', 'isu_strategis', 'pilar_strategi'] as $jsonField) {
            if ($request->has($jsonField) && is_string($request->input($jsonField))) {
                $decoded = json_decode($request->input($jsonField), true);
                if (is_array($decoded)) {
                    $request->merge([$jsonField => $decoded]);
                }
            }
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'visi' => ['required', 'string', 'max:2000'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'misi' => ['nullable', 'array'],
            'tujuan' => ['nullable', 'array'],
            'sasaran_strategis' => ['nullable', 'array'],
            'isu_strategis' => ['nullable', 'array'],
            'pilar_strategi' => ['nullable', 'array'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        unset($validated['dokumen']);

        if ($request->hasFile('dokumen')) {
            if ($periode->renstra?->dokumen_path) {
                Storage::disk('public')->delete($periode->renstra->dokumen_path);
            }
            $validated['dokumen_path'] = $request->file('dokumen')->store('renstra/dokumen', 'public');
        }

        $renstra = $periode->renstra()->updateOrCreate(
            ['periode_id' => $periode->id],
            $validated,
        );

        $periode->load('renstra');

        return response()->json([
            'message' => "Rencana Strategis '{$renstra->judul}' berhasil disimpan sebagai acuan {$periode->nama}.",
            'data' => $periode,
        ]);
    }
}
