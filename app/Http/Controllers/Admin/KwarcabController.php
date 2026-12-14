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

    public function monitoring(Request $request): JsonResponse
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

        $forms = KwarcabForm::query()
            ->withCount('submissions')
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $year)
            ->orderByRaw("CASE kategori WHEN 'rencana_program' THEN 1 WHEN 'laporan_realisasi' THEN 2 ELSE 3 END")
            ->latest('id')
            ->get();

        $formId = $request->query('form_id');
        $selectedForm = $formId
            ? $forms->firstWhere('id', (int) $formId)
            : $forms->first();

        $submissionsQuery = KwarcabSubmission::query()->where('tahun', $year);
        if ($selectedForm) {
            $submissionsQuery->where('kwarcab_form_id', $selectedForm->id);
        }

        $submissions = $submissionsQuery
            ->orderBy('kwarcab_nama')
            ->latest('id')
            ->get();

        $grouped = $submissions->groupBy('kwarcab_nama');
        $kwarcabStats = [];
        foreach ($grouped as $nama => $rows) {
            $progres = (int) round($rows->avg('progres_persen'));
            $kategori = $progres >= 80 ? 'lumpat' : ($progres >= 50 ? 'lempang' : 'ngorondang');
            $kategoriLabel = $progres >= 80 ? 'Lumpat (≥ 80%)' : ($progres >= 50 ? 'Lempang (50–79%)' : 'Ngorondang (< 50%)');

            $anggaranCabang = (int) $rows->sum('anggaran_cabang');
            $realisasiCabang = (int) $rows->sum('realisasi_cabang');

            $kwarcabStats[$nama] = [
                'nama' => $nama,
                'kwarcab' => "Kwarcab {$nama}",
                'gudep' => (int) $rows->max('gudep_count'),
                'kegiatan' => (int) $rows->sum('kegiatan_count'),
                'anggaran_cabang' => $anggaranCabang,
                'realisasi_cabang' => $realisasiCabang,
                'anggaran_pagu' => $anggaranCabang,
                'anggaran_serapan' => $realisasiCabang,
                'progres' => $progres,
                'kategori' => $kategori,
                'kategori_label' => $kategoriLabel,
                'submissions_count' => $rows->count(),
            ];
        }

        $formattedSubmissions = $submissions->map(function (KwarcabSubmission $s): array {
            $answers = is_array($s->answers) ? $s->answers : [];
            $statusImpl = $answers['_status_implementasi']
                ?? ($s->progres_persen >= 100 ? 'Sudah Terlaksana' : ($s->progres_persen > 0 ? 'Berjalan' : 'Direncanakan'));

            return [
                'id' => $s->id,
                'kwarcab_form_id' => $s->kwarcab_form_id,
                'tahun' => $s->tahun,
                'kwarcab_nama' => $s->kwarcab_nama,
                'nama_pengisi' => $s->nama_pengisi,
                'jabatan_pengisi' => $s->jabatan_pengisi,
                'email_pengisi' => $s->email_pengisi,
                'answers' => $answers,
                'gudep_count' => $s->gudep_count,
                'kegiatan_count' => $s->kegiatan_count,
                'anggaran_cabang' => $s->anggaran_cabang,
                'realisasi_cabang' => $s->realisasi_cabang,
                'progres_persen' => $s->progres_persen,
                'status_implementasi' => $statusImpl,
                'catatan_realisasi' => $answers['_catatan_realisasi'] ?? null,
                'tanggal_realisasi' => $answers['_tanggal_realisasi'] ?? null,
                'created_at' => $s->created_at?->format('d M Y H:i'),
            ];
        })->values()->all();

        $totalAnggaran = $submissions->sum('anggaran_cabang');
        $totalRealisasi = $submissions->sum('realisasi_cabang');

        return response()->json([
            'tahun' => $year,
            'available_years' => $availableYears,
            'forms' => $forms,
            'selected_form' => $selectedForm,
            'kwarcab_list' => KwarcabForm::KWARCAB_LIST,
            'kwarcab_stats' => $kwarcabStats,
            'submissions' => $formattedSubmissions,
            'summary' => [
                'kwarcab_terisi' => $grouped->count(),
                'total_kwarcab' => count(KwarcabForm::KWARCAB_LIST),
                'total_submissions' => $submissions->count(),
                'total_kegiatan' => (int) $submissions->sum('kegiatan_count'),
                'total_anggaran' => (int) $totalAnggaran,
                'total_realisasi' => (int) $totalRealisasi,
                'realisasi_persen' => $totalAnggaran > 0 ? round(($totalRealisasi / $totalAnggaran) * 100, 1) : 0.0,
                'sudah_terlaksana' => collect($formattedSubmissions)->where('status_implementasi', 'Sudah Terlaksana')->count(),
            ],
        ]);
    }

    public function updateRealisasi(Request $request, KwarcabSubmission $submission): JsonResponse
    {
        $validated = $request->validate([
            'status_implementasi' => ['required', 'string', Rule::in(['Direncanakan', 'Berjalan', 'Sudah Terlaksana'])],
            'realisasi_cabang' => ['required', 'integer', 'min:0'],
            'progres_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'catatan_realisasi' => ['nullable', 'string', 'max:2000'],
            'tanggal_realisasi' => ['nullable', 'string', 'max:50'],
        ]);

        $progres = (int) $validated['progres_persen'];
        if ($validated['status_implementasi'] === 'Sudah Terlaksana' && $progres === 0) {
            $progres = 100;
        }

        $answers = is_array($submission->answers) ? $submission->answers : [];
        $answers['_status_implementasi'] = $validated['status_implementasi'];
        $answers['_catatan_realisasi'] = $validated['catatan_realisasi'] ?? null;
        $answers['_tanggal_realisasi'] = $validated['tanggal_realisasi'] ?? now()->format('Y-m-d');
        $answers['_reported_by'] = $request->user()?->name;
        $answers['_reported_at'] = now()->toDateTimeString();

        $submission->update([
            'realisasi_cabang' => (int) $validated['realisasi_cabang'],
            'progres_persen' => $progres,
            'answers' => $answers,
        ]);

        return response()->json([
            'message' => "Realisasi implementasi {$submission->kwarcab_nama} berhasil dilaporkan dan otomatis memperbarui data peta & realisasi.",
            'data' => $submission->fresh(),
        ]);
    }
}
