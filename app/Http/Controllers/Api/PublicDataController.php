<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Public Data Layer API for kwardajabar.id.
 * Queries NPHD program & kegiatan data from RENBANG and excludes internal financial amounts.
 */
class PublicDataController extends Controller
{
    public function summary(): JsonResponse
    {
        $bidangs = Schema::hasTable('bidangs')
            ? Bidang::query()->where('is_active', true)->orderBy('kode')->orderBy('id')->pluck('nama')->values()->all()
            : [];

        $nphdPrograms = $this->nphdProgramsQuery()->get();
        $years = $nphdPrograms->pluck('tahun')->map(fn ($y) => (int) $y)->unique()->sort()->values()->all();
        $locations = $this->buildMapLocations();
        $beneficiaries = (int) $nphdPrograms->flatMap->kegiatans->sum('capaian_peserta');

        return response()->json([
            'data' => [
                'bidang_count' => count($bidangs),
                'program_count' => $nphdPrograms->count(),
                'location_count' => count($locations),
                'beneficiaries_count' => $beneficiaries,
                'years' => $years,
                'bidang_list' => $bidangs,
                'program_categories' => [],
                'article_categories' => [],
            ],
        ]);
    }

    public function mapLocations(Request $request): JsonResponse
    {
        $locations = $this->buildMapLocations($request->only([
            'year',
            'bidang',
            'status',
            'q',
        ]));

        return response()->json(['data' => $locations]);
    }

    public function programs(Request $request): JsonResponse
    {
        if (! Schema::hasTable('rencana_programs')) {
            return response()->json(['data' => []]);
        }

        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $bidang = $request->input('bidang');
        $status = $request->input('status');
        $search = $request->filled('q') ? mb_strtolower(trim($request->input('q'))) : null;

        $query = $this->nphdProgramsQuery();

        if ($year) {
            $query->where('tahun', $year);
        }

        $programs = $query->orderByDesc('tahun')->orderBy('id')->get()->map(function (RencanaProgram $prog) {
            $firstKegiatan = $prog->kegiatans->first();
            $mappedStatus = $this->normalizeStatus($prog->status, $firstKegiatan?->status, $firstKegiatan?->progres);

            return [
                'id' => $prog->id,
                'title' => $prog->nama_program,
                'bidang' => $prog->bidang?->nama ?? '-',
                'category' => $prog->kode ?? 'NPHD',
                'year' => (int) $prog->tahun,
                'status' => $mappedStatus,
                'description' => $prog->latar_belakang ?? '',
                'location_name' => $firstKegiatan?->lokasi ?: ($firstKegiatan?->wilayah ?: '-'),
                'regency' => $firstKegiatan?->wilayah ?: '-',
                'output_target' => $firstKegiatan?->peserta ?: '-',
            ];
        })->filter(function ($item) use ($bidang, $status, $search) {
            if ($bidang && $item['bidang'] !== $bidang) {
                return false;
            }
            if ($status && $item['status'] !== $status) {
                return false;
            }
            if ($search) {
                $haystack = mb_strtolower($item['title'].' '.$item['bidang'].' '.$item['location_name'].' '.$item['regency']);
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        })->values()->all();

        return response()->json(['data' => $programs]);
    }

    public function agendas(Request $request): JsonResponse
    {
        if (! Schema::hasTable('rencana_kegiatans')) {
            return response()->json(['data' => []]);
        }

        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $status = $request->input('status');

        $kegiatans = $this->nphdKegiatansQuery()
            ->orderBy('id')
            ->get()
            ->map(function (RencanaKegiatan $k) {
                $progYear = (int) ($k->program?->tahun ?? date('Y'));
                $mappedStatus = $this->normalizeStatus($k->status, $k->program?->status, $k->progres);
                $type = match ($mappedStatus) {
                    'Selesai' => 'Realisasi',
                    'Berjalan' => 'Agenda',
                    default => 'Rencana Program',
                };

                return [
                    'id' => $k->id,
                    'year' => $progYear,
                    'type' => $type,
                    'status' => $mappedStatus,
                    'date_label' => $k->waktu ?: (string) $progYear,
                    'title' => $k->nama_kegiatan,
                    'description' => $k->program?->nama_program ?? '',
                    'regency' => $k->wilayah ?: ($k->lokasi ?: '-'),
                    'bidang' => $k->program?->bidang?->nama ?? '-',
                ];
            })
            ->filter(function ($item) use ($year, $status) {
                if ($year && $item['year'] !== $year) {
                    return false;
                }
                if ($status && $item['status'] !== $status) {
                    return false;
                }
                return true;
            })
            ->values()
            ->all();

        return response()->json(['data' => $kegiatans]);
    }

    public function articles(): JsonResponse
    {
        return response()->json(['data' => []]);
    }

    public function article(string $slug): JsonResponse
    {
        return response()->json(['message' => 'Artikel tidak ditemukan.'], 404);
    }

    public function impacts(): JsonResponse
    {
        if (! Schema::hasTable('bidangs') || ! Schema::hasTable('rencana_programs')) {
            return response()->json(['data' => ['highlights' => [], 'by_bidang' => []]]);
        }

        $bidangs = Bidang::query()->where('is_active', true)->orderBy('kode')->get();
        $programs = $this->nphdProgramsQuery()->get();

        $totalBeneficiaries = $programs->sum(fn ($p) => $p->kegiatans->sum('capaian_peserta'));
        $avgCompletion = (int) round($programs->flatMap->kegiatans->avg('progres') ?? 0);

        $byBidang = $bidangs->map(function (Bidang $b) use ($programs) {
            $bidangPrograms = $programs->where('bidang_id', $b->id);
            $kegiatans = $bidangPrograms->flatMap->kegiatans;

            return [
                'bidang' => $b->nama,
                'programs' => $bidangPrograms->count(),
                'completion' => (int) round($kegiatans->avg('progres') ?? 0),
                'beneficiaries' => (int) $kegiatans->sum('capaian_peserta'),
            ];
        })->values()->all();

        return response()->json([
            'data' => [
                'highlights' => [
                    ['label' => 'Capaian Peserta', 'value' => number_format($totalBeneficiaries, 0, ',', '.'), 'note' => 'Total peserta kegiatan'],
                    ['label' => 'Bidang Aktif', 'value' => (string) $bidangs->count(), 'note' => 'Bidang pelaksana Kwarda'],
                    ['label' => 'Program NPHD', 'value' => (string) $programs->count(), 'note' => 'Program terdaftar di RENBANG'],
                    ['label' => 'Rata-rata Progres', 'value' => $avgCompletion.'%', 'note' => 'Capaian pelaksanaan kegiatan'],
                ],
                'by_bidang' => $byBidang,
            ],
        ]);
    }

    public function gallery(): JsonResponse
    {
        return response()->json(['data' => []]);
    }

    public function organization(): JsonResponse
    {
        $bidangs = Schema::hasTable('bidangs')
            ? Bidang::query()->where('is_active', true)->orderBy('kode')->orderBy('id')->pluck('nama')->values()->all()
            : [];

        return response()->json([
            'data' => [
                'name' => 'Kwartir Daerah Gerakan Pramuka Jawa Barat',
                'portal_name' => 'RENBANG Kwarda Jawa Barat',
                'tagline' => 'Satyaku Kudarmakan, Darmaku Kubaktikan.',
                'description' => 'Kwartir Daerah Gerakan Pramuka Jawa Barat membina generasi muda dan menggerakkan pengabdian masyarakat di 27 Kwartir Cabang se-Jawa Barat.',
                'vision' => '',
                'missions' => [],
                'bidang_list' => $bidangs,
            ],
        ]);
    }

    private function nphdProgramsQuery()
    {
        if (! Schema::hasTable('rencana_programs')) {
            return RencanaProgram::query()->whereRaw('1 = 0');
        }

        return RencanaProgram::query()
            ->with(['bidang:id,nama,kode', 'kegiatans' => function ($q) {
                $q->select(['id', 'rencana_program_id', 'nama_kegiatan', 'waktu', 'lokasi', 'wilayah', 'peserta', 'capaian_peserta', 'progres', 'status', 'bantuan_nphd']);
            }])
            ->where(function ($q) {
                $q->where('sumber_dana', 'like', '%NPHD%')
                    ->orWhereHas('kegiatans', fn ($kq) => $kq->where('bantuan_nphd', '>', 0));
            });
    }

    private function nphdKegiatansQuery()
    {
        if (! Schema::hasTable('rencana_kegiatans')) {
            return RencanaKegiatan::query()->whereRaw('1 = 0');
        }

        return RencanaKegiatan::query()
            ->with(['program.bidang:id,nama'])
            ->select(['id', 'rencana_program_id', 'nama_kegiatan', 'waktu', 'lokasi', 'wilayah', 'peserta', 'capaian_peserta', 'progres', 'status', 'bantuan_nphd'])
            ->where(function ($q) {
                $q->where('bantuan_nphd', '>', 0)
                    ->orWhereHas('program', fn ($pq) => $pq->where('sumber_dana', 'like', '%NPHD%'));
            });
    }

    private function buildMapLocations(array $filters = []): array
    {
        if (! Schema::hasTable('rencana_kegiatans')) {
            return [];
        }

        $year = isset($filters['year']) && $filters['year'] !== '' ? (int) $filters['year'] : null;
        $bidang = $filters['bidang'] ?? null;
        $status = $filters['status'] ?? null;
        $search = isset($filters['q']) && $filters['q'] !== '' ? mb_strtolower(trim($filters['q'])) : null;

        $kegiatans = $this->nphdKegiatansQuery()->get();

        $grouped = [];
        foreach ($kegiatans as $k) {
            $wilayah = trim((string) ($k->wilayah ?: $k->lokasi));
            $lokasi = trim((string) ($k->lokasi ?: $k->wilayah));
            if ($wilayah === '' && $lokasi === '') {
                $wilayah = 'Kwarda Jawa Barat (Bandung)';
                $lokasi = 'Sekretariat Kwarda Jawa Barat';
            }

            $coords = $this->resolveJabarCoordinates($wilayah.' '.$lokasi);
            $prog = $k->program;
            $progYear = (int) ($prog?->tahun ?? date('Y'));
            $progBidang = $prog?->bidang?->nama ?? '-';
            $mappedStatus = $this->normalizeStatus($k->status, $prog?->status, $k->progres);

            if ($year && $progYear !== $year) {
                continue;
            }
            if ($bidang && $progBidang !== $bidang) {
                continue;
            }
            if ($status && $mappedStatus !== $status) {
                continue;
            }
            if ($search) {
                $haystack = mb_strtolower($wilayah.' '.$lokasi.' '.$k->nama_kegiatan.' '.($prog?->nama_program ?? '').' '.$progBidang);
                if (! str_contains($haystack, $search)) {
                    continue;
                }
            }

            $key = mb_strtolower($wilayah ?: $lokasi);
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'id' => crc32($key),
                    'name' => $lokasi ?: $wilayah,
                    'district' => $lokasi ?: $wilayah,
                    'regency' => $wilayah ?: $lokasi,
                    'lat' => $coords[0],
                    'lng' => $coords[1],
                    'programs' => [],
                ];
            }

            $grouped[$key]['programs'][] = [
                'id' => $k->id,
                'title' => $prog?->nama_program ? "{$prog->nama_program} — {$k->nama_kegiatan}" : $k->nama_kegiatan,
                'bidang' => $progBidang,
                'category' => $prog?->kode ?? 'NPHD',
                'year' => $progYear,
                'status' => $mappedStatus,
                'description' => $prog?->latar_belakang ?? '',
                'impact' => $k->capaian_peserta ? "{$k->capaian_peserta} peserta tercapai (Progres {$k->progres}%)" : "Sasaran peserta: {$k->peserta}",
                'output_target' => $k->peserta ?: '-',
                'photo' => null,
                'articles' => [],
            ];
        }

        return array_values($grouped);
    }

    private function normalizeStatus(?string $kegiatanStatus, ?string $programStatus, ?int $progres): string
    {
        $raw = mb_strtolower(trim((string) ($kegiatanStatus ?: $programStatus)));
        if (str_contains($raw, 'selesai') || $progres === 100) {
            return 'Selesai';
        }
        if (str_contains($raw, 'berjalan') || str_contains($raw, 'proses') || ($progres !== null && $progres > 0)) {
            return 'Berjalan';
        }
        return 'Rencana';
    }

    private function resolveJabarCoordinates(string $text): array
    {
        $needle = mb_strtolower($text);
        $map = [
            'bandung barat' => [-6.8652, 107.4922],
            'lembang' => [-6.8118, 107.6177],
            'padalarang' => [-6.8442, 107.4792],
            'kota bandung' => [-6.9175, 107.6191],
            'cikutra' => [-6.9025, 107.6389],
            'baleendah' => [-7.0018, 107.6258],
            'soreang' => [-7.0253, 107.5198],
            'bandung' => [-7.0253, 107.5198],
            'kota bekasi' => [-6.2383, 106.9756],
            'cikarang' => [-6.2615, 107.1528],
            'bekasi' => [-6.2383, 106.9756],
            'kota bogor' => [-6.5971, 106.8060],
            'cibinong' => [-6.4816, 106.8540],
            'bogor' => [-6.5971, 106.8060],
            'ciamis' => [-7.3257, 108.3530],
            'cianjur' => [-6.8168, 107.1425],
            'kota cirebon' => [-6.7320, 108.5523],
            'sumber' => [-6.7604, 108.4789],
            'cirebon' => [-6.7320, 108.5523],
            'garut' => [-7.2165, 107.9087],
            'indramayu' => [-6.3276, 108.3249],
            'karawang' => [-6.3227, 107.3376],
            'kuningan' => [-6.9759, 108.4831],
            'majalengka' => [-6.8364, 108.2279],
            'pangandaran' => [-7.6868, 108.6500],
            'purwakarta' => [-6.5569, 107.4439],
            'subang' => [-6.5716, 107.7587],
            'kota sukabumi' => [-6.9175, 106.9271],
            'pelabuhanratu' => [-6.9875, 106.5514],
            'sukabumi' => [-6.9277, 106.9300],
            'jatinangor' => [-6.9276, 107.7720],
            'sumedang' => [-6.8586, 107.9201],
            'kota tasikmalaya' => [-7.3274, 108.2207],
            'singaparna' => [-7.3506, 108.1112],
            'tasikmalaya' => [-7.3274, 108.2207],
            'banjar' => [-7.3698, 108.5321],
            'cimahi' => [-6.8722, 107.5425],
            'depok' => [-6.4025, 106.7942],
        ];

        foreach ($map as $keyword => $coords) {
            if (str_contains($needle, $keyword)) {
                return $coords;
            }
        }

        // Default fallback: Sekretariat Kwarda Jawa Barat (Bandung)
        return [-6.9025, 107.6389];
    }
}
