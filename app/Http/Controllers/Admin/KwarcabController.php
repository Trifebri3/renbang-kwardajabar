<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KwarcabForm;
use App\Models\KwarcabSubmission;
use App\Models\Periode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KwarcabController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        $availableYears = $periode
            ? range($periode->tahun_mulai, $periode->tahun_selesai)
            : [2025, 2026, 2027, 2028, 2029, 2030];

        $year = (int) $request->query('tahun', 2026);
        if (! in_array($year, $availableYears, true)) {
            $year = $availableYears[0] ?? 2026;
        }

        $submissions = KwarcabSubmission::query()
            ->where('tahun', $year)
            ->get()
            ->groupBy('kwarcab_nama');

        $kwarcabRows = collect(KwarcabForm::KWARCAB_LIST)->map(function (string $nama) use ($submissions): array {
            $rows = $submissions->get($nama, collect());
            $progres = $rows->isNotEmpty() ? (int) round($rows->avg('progres_persen')) : 0;

            return [
                'nama' => $nama,
                'submissions_count' => $rows->count(),
                'gudep' => (int) $rows->max('gudep_count'),
                'kegiatan' => (int) $rows->sum('kegiatan_count'),
                'anggaran_cabang' => (int) $rows->sum('anggaran_cabang'),
                'realisasi_cabang' => (int) $rows->sum('realisasi_cabang'),
                'progres' => $progres,
                'kategori' => $rows->isEmpty() ? 'nihil' : ($progres >= 80 ? 'lumpat' : ($progres >= 50 ? 'lempang' : 'ngorondang')),
            ];
        })->values()->all();

        $forms = KwarcabForm::query()
            ->withCount('submissions')
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $year)
            ->latest('id')
            ->get();

        return response()->json([
            'tahun' => $year,
            'available_years' => $availableYears,
            'kwarcab_list' => KwarcabForm::KWARCAB_LIST,
            'kwarcab_rows' => $kwarcabRows,
            'forms' => $forms,
            'summary' => [
                'total_kwarcab' => count(KwarcabForm::KWARCAB_LIST),
                'kwarcab_terisi' => collect($kwarcabRows)->where('submissions_count', '>', 0)->count(),
                'total_forms' => $forms->count(),
                'total_submissions' => $submissions->flatten(1)->count(),
            ],
        ]);
    }

    public function storeForm(Request $request): JsonResponse
    {
        $periode = Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2040'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kategori' => ['required', 'string', Rule::in(['rencana_program', 'laporan_realisasi', 'angket_survey'])],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.id' => ['required', 'string', 'max:80'],
            'fields.*.label' => ['required', 'string', 'max:255'],
            'fields.*.type' => ['required', 'string', Rule::in(['text', 'textarea', 'number', 'select', 'date', 'email'])],
            'fields.*.required' => ['boolean'],
            'fields.*.options' => ['nullable', 'array'],
            'fields.*.metric_key' => ['nullable', 'string', Rule::in(['gudep_count', 'kegiatan_count', 'anggaran_cabang', 'realisasi_cabang', 'progres_persen'])],
            'is_active' => ['boolean'],
            'send_email_copy' => ['boolean'],
        ]);

        $slug = Str::slug($validated['judul']) . '-' . Str::lower(Str::random(6));

        $form = KwarcabForm::create([
            'periode_id' => $periode?->id,
            'tahun' => $validated['tahun'],
            'slug' => $slug,
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'kategori' => $validated['kategori'],
            'fields' => $validated['fields'],
            'is_active' => $validated['is_active'] ?? true,
            'send_email_copy' => $validated['send_email_copy'] ?? true,
            'created_by' => $request->user()?->id,
        ]);

        $form->loadCount('submissions');

        return response()->json([
            'message' => "Formulir Kwarcab \"{$form->judul}\" berhasil dibuat dengan link publik.",
            'data' => $form,
        ], 201);
    }

    public function updateForm(Request $request, KwarcabForm $form): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'send_email_copy' => ['sometimes', 'boolean'],
            'judul' => ['sometimes', 'string', 'max:255'],
        ]);

        $form->update($validated);
        $form->loadCount('submissions');

        return response()->json([
            'message' => 'Pengaturan formulir berhasil diperbarui.',
            'data' => $form,
        ]);
    }

    public function destroyForm(KwarcabForm $form): JsonResponse
    {
        $judul = $form->judul;
        $form->delete();

        return response()->json([
            'message' => "Formulir \"{$judul}\" berhasil dihapus.",
        ]);
    }

    public function submissions(KwarcabForm $form): JsonResponse
    {
        return response()->json([
            'form' => $form,
            'items' => $form->submissions()->get(),
        ]);
    }
}
