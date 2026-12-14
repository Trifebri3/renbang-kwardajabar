<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\KwarcabSubmission;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function __invoke(Request $request): JsonResponse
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

        $selectedBidang = (string) $request->query('bidang', 'all');
        $selectedProgram = (string) $request->query('program', 'all');
        $selectedWilayah = (string) $request->query('wilayah', 'all');

        $allItems = $this->itemsFromDatabase($activePeriode?->id, $year);

        $bidangOptions = $activePeriode
            ? Bidang::query()
                ->where('periode_id', $activePeriode->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('nama')
                ->all()
            : [];

        $programOptions = array_values(array_unique(array_column($allItems, 'nama_program')));
        $wilayahSet = [];
        foreach ($allItems as $item) {
            foreach ($item['kegiatan_items'] ?? [] as $k) {
                $w = trim((string) ($k['wilayah'] ?? ''));
                if ($w !== '') {
                    $wilayahSet[$w] = true;
                }
            }
        }
        $wilayahOptions = array_keys($wilayahSet);
        sort($wilayahOptions);

        $filtered = array_values(array_filter($allItems, function (array $item) use ($selectedBidang, $selectedProgram, $selectedWilayah): bool {
            if ($selectedBidang !== 'all' && $item['bidang'] !== $selectedBidang) {
                return false;
            }
            if ($selectedProgram !== 'all' && $item['nama_program'] !== $selectedProgram) {
                return false;
            }
            if ($selectedWilayah !== 'all') {
                $kWilayahs = array_map(fn (array $k) => trim((string) ($k['wilayah'] ?? '')), $item['kegiatan_items'] ?? []);
                if (! in_array($selectedWilayah, $kWilayahs, true)) {
                    return false;
                }
            }

            return true;
        }));

        $count = count($filtered);
        $avgProgress = $count > 0 ? (int) round(array_sum(array_column($filtered, 'progres')) / $count) : 0;
        $totalBudget = array_sum(array_column($filtered, 'anggaran_pagu'));
        $usedBudget = array_sum(array_column($filtered, 'anggaran_serapan'));
        $budgetPct = $totalBudget > 0 ? round(($usedBudget / $totalBudget) * 100, 1) : 0.0;

        $selesaiCount = count(array_filter($filtered, fn (array $i) => $i['status'] === 'Selesai'));
        $berjalanCount = count(array_filter($filtered, fn (array $i) => in_array($i['status'], ['Direncanakan', 'Ditetapkan', 'Berjalan'], true)));
        $perhatianCount = count(array_filter($filtered, fn (array $i) => $i['status'] === 'Perlu Perhatian'));

        // Chart 1: Progres & Penyerapan per Bidang
        $byBidang = [];
        foreach ($filtered as $item) {
            $b = $item['bidang'];
            if (! isset($byBidang[$b])) {
                $byBidang[$b] = ['bidang' => $b, 'short' => $item['bidang_short'], 'progres_sum' => 0, 'count' => 0, 'pagu' => 0, 'serapan' => 0];
            }
            $byBidang[$b]['progres_sum'] += $item['progres'];
            $byBidang[$b]['count']++;
            $byBidang[$b]['pagu'] += $item['anggaran_pagu'];
            $byBidang[$b]['serapan'] += $item['anggaran_serapan'];
        }
        $bidangChart = array_values(array_map(fn (array $row) => [
            'bidang' => $row['bidang'],
            'label' => $row['short'],
            'progres' => $row['count'] > 0 ? (int) round($row['progres_sum'] / $row['count']) : 0,
            'serapan' => $row['pagu'] > 0 ? (int) round(($row['serapan'] / $row['pagu']) * 100) : 0,
        ], $byBidang));

        // Chart 2: Perbandingan Antar Periode (Usulan vs Realisasi dalam Juta Rp)
        $periodComparison = [];
        foreach ($availableYears as $y) {
            $yearItems = $this->itemsFromDatabase($activePeriode?->id, $y);
            $usulanJuta = round(array_sum(array_column($yearItems, 'anggaran_pagu')) / 1_000_000, 1);
            $realisasiJuta = round(array_sum(array_column($yearItems, 'anggaran_serapan')) / 1_000_000, 1);
            $periodComparison[] = [
                'tahun' => $y,
                'usulan_juta' => $usulanJuta,
                'realisasi_juta' => $realisasiJuta,
            ];
        }

        $totalTargetPeserta = array_sum(array_column($filtered, 'target_peserta'));
        $totalCapaianPeserta = array_sum(array_column($filtered, 'capaian_peserta'));
        $pesertaPct = $totalTargetPeserta > 0 ? round(($totalCapaianPeserta / $totalTargetPeserta) * 100, 1) : 0.0;

        $skorKomposit = round(($avgProgress * 0.4) + ($budgetPct * 0.4) + ($pesertaPct * 0.2), 1);
        $ikkCategory = $this->resolveSundaCategory($skorKomposit);
        $serapanCategory = $this->resolveSundaCategory($budgetPct);

        return response()->json([
            'role' => UserRole::Admin->value,
            'tahun' => $year,
            'available_years' => $availableYears,
            'title' => 'Monitoring Terpadu',
            'description' => 'Pantau perkembangan program, kegiatan, penyerapan anggaran NPHD/Hibah, dan kinerja per bidang.',
            'filters' => [
                'bidang' => $bidangOptions,
                'program' => $programOptions,
                'wilayah' => $wilayahOptions,
            ],
            'kpi' => [
                'progres_pelaksanaan' => $avgProgress,
                'selesai' => $selesaiCount,
                'berjalan' => $berjalanCount,
                'perlu_perhatian' => $perhatianCount,
                'penyerapan_persen' => $budgetPct,
                'anggaran_pagu' => $totalBudget,
                'anggaran_serapan' => $usedBudget,
                'anggaran_sisa' => max(0, $totalBudget - $usedBudget),
                'capaian_peserta' => $totalCapaianPeserta,
                'target_peserta' => $totalTargetPeserta,
                'peserta_persen' => $pesertaPct,
                'kualitas_data' => $count > 0 ? 100 : 0,
                'dataset_count' => $count,
                'data_rows' => array_sum(array_column($filtered, 'kegiatan_count')),
            ],
            'ikk' => [
                'skor_komposit' => $skorKomposit,
                'kategori' => $ikkCategory['key'],
                'label' => $ikkCategory['label'],
                'tagline' => $ikkCategory['tagline'],
                'animasi' => $ikkCategory['animasi'],
                'monev_persen' => $avgProgress,
                'serapan_persen' => $budgetPct,
                'serapan_kategori' => $serapanCategory['label'],
                'peserta_persen' => $pesertaPct,
                'total_kegiatan' => array_sum(array_column($filtered, 'kegiatan_count')),
            ],
            'summary' => [
                'total_program' => $count,
                'berjalan' => $berjalanCount,
                'selesai' => $selesaiCount,
                'perlu_perhatian' => $perhatianCount,
            ],
            'charts' => [
                'per_bidang' => $bidangChart,
                'antar_periode' => $periodComparison,
            ],
            'wilayah_stats' => $this->wilayahStats($filtered),
            'kwarcab_stats' => $this->kwarcabStats($year),
            'bidang_performance' => $this->bidangPerformance($allItems, $activePeriode?->id),
            'items' => $filtered,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function itemsFromDatabase(?int $periodeId, int $year): array
    {
        return RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
            ->where('tahun', $year)
            ->orderBy('id')
            ->get()
            ->map(function (RencanaProgram $prog): array {
                $kegiatans = $prog->kegiatans;
                $kCount = $kegiatans->count();
                $avgProg = $kCount > 0 ? (int) round($kegiatans->avg('progres')) : 0;

                $kegiatanItems = $kegiatans->map(function ($k): array {
                    $targetPeserta = $this->parsePesertaCount($k->peserta);

                    return [
                        'nama' => $k->nama_kegiatan,
                        'wilayah' => trim((string) ($k->wilayah ?? '')),
                        'lokasi' => $k->lokasi ?? '-',
                        'waktu' => $k->waktu ?? '-',
                        'peserta_label' => $k->peserta ?? '-',
                        'progres' => (int) ($k->progres ?? 0),
                        'bantuan_nphd' => (int) ($k->bantuan_nphd ?? 0),
                        'realisasi_serap' => (int) ($k->realisasi_serap ?? 0),
                        'target_peserta' => $targetPeserta,
                        'capaian_peserta' => (int) ($k->capaian_peserta ?? 0),
                        'output' => $k->output ?? '-',
                        'outcome' => $k->outcome ?? '-',
                        'dokumentasi_url' => $k->dokumentasi_url,
                    ];
                })->values()->all();

                $uniqueWilayahs = array_values(array_unique(array_filter(array_column($kegiatanItems, 'wilayah'))));
                $wilayahLabel = count($uniqueWilayahs) > 1
                    ? $uniqueWilayahs[0] . ' (+' . (count($uniqueWilayahs) - 1) . ' Kab/Kota)'
                    : ($uniqueWilayahs[0] ?? '');

                return [
                    'kode' => $prog->kode,
                    'nama_program' => $prog->nama_program,
                    'bidang' => $prog->bidang?->nama ?? '-',
                    'bidang_short' => $prog->bidang?->kode ?? '-',
                    'wilayah' => $wilayahLabel,
                    'triwulan' => $kegiatans->first()?->waktu ?? '-',
                    'kegiatan_count' => $kCount,
                    'progres' => $avgProg,
                    'anggaran_pagu' => (int) $kegiatans->sum('bantuan_nphd'),
                    'anggaran_serapan' => (int) $kegiatans->sum('realisasi_serap'),
                    'target_peserta' => array_sum(array_column($kegiatanItems, 'target_peserta')),
                    'capaian_peserta' => array_sum(array_column($kegiatanItems, 'capaian_peserta')),
                    'kualitas_data' => $kCount > 0 ? 100 : 0,
                    'dataset_count' => $kCount > 0 ? 1 : 0,
                    'data_rows' => $kCount,
                    'status' => $prog->status,
                    'kegiatan_items' => $kegiatanItems,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{key: string, label: string, tagline: string, animasi: string}
     */
    private function resolveSundaCategory(float $score): array
    {
        if ($score >= 80) {
            return [
                'key' => 'lumpat',
                'label' => 'LUMPAT',
                'tagline' => 'Melaju Kencang & Target Tercapai',
                'animasi' => '/animasi/lumpat.gif',
            ];
        }

        if ($score >= 50) {
            return [
                'key' => 'lempang',
                'label' => 'LEMPANG',
                'tagline' => 'Stabil Terkendali & Sesuai Rencana',
                'animasi' => '/animasi/lempang.gif',
            ];
        }

        return [
            'key' => 'ngorondang',
            'label' => 'NGORONDANG',
            'tagline' => 'Perlu Akselerasi & Dorongan Segera',
            'animasi' => '/animasi/ngorondang.gif',
        ];
    }

    private function parsePesertaCount(?string $peserta): int
    {
        if (! $peserta) {
            return 0;
        }

        if (preg_match('/(\d[\d.]*)/', $peserta, $matches)) {
            return (int) str_replace('.', '', $matches[1]);
        }

        return 0;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    private function wilayahStats(array $items): array
    {
        $stats = [];
        foreach ($items as $item) {
            $kegiatans = $item['kegiatan_items'] ?? [];
            foreach ($kegiatans as $k) {
                $wilayah = trim((string) ($k['wilayah'] ?? ''));
                if ($wilayah === '') {
                    continue;
                }

                $key = str_replace(['Kab. ', 'Kota '], ['Kabupaten ', 'Kota '], $wilayah);
                if (! isset($stats[$key])) {
                    $stats[$key] = [
                        'nama' => $key,
                        'kegiatan' => 0,
                        'anggaran_pagu' => 0,
                        'anggaran_serapan' => 0,
                        'progres_sum' => 0,
                        'count' => 0,
                        'kegiatan_list' => [],
                    ];
                }

                $stats[$key]['kegiatan']++;
                $stats[$key]['anggaran_pagu'] += (int) ($k['bantuan_nphd'] ?? 0);
                $stats[$key]['anggaran_serapan'] += (int) ($k['realisasi_serap'] ?? 0);
                $stats[$key]['progres_sum'] += (int) ($k['progres'] ?? 0);
                $stats[$key]['count']++;
                $stats[$key]['kegiatan_list'][] = [
                    'nama' => $k['nama'],
                    'program' => $item['nama_program'],
                    'bidang' => $item['bidang'],
                    'lokasi' => $k['lokasi'] ?? '-',
                    'waktu' => $k['waktu'] ?? '-',
                    'peserta_label' => $k['peserta_label'] ?? '-',
                    'target_peserta' => (int) ($k['target_peserta'] ?? 0),
                    'bantuan_nphd' => (int) ($k['bantuan_nphd'] ?? 0),
                    'realisasi_serap' => (int) ($k['realisasi_serap'] ?? 0),
                    'progres' => (int) ($k['progres'] ?? 0),
                ];
            }
        }

        foreach ($stats as $key => $row) {
            $progres = $row['count'] > 0 ? (int) round($row['progres_sum'] / $row['count']) : 0;
            $cat = $this->resolveSundaCategory($progres);
            $stats[$key]['progres'] = $progres;
            $stats[$key]['kategori'] = $cat['key'];
            $stats[$key]['kategori_label'] = $cat['label'];
            unset($stats[$key]['progres_sum'], $stats[$key]['count']);
        }

        return $stats;
    }

    /**
     * Layer Kwarcab: Agregasi data resmi 27 Kwartir Cabang Kab/Kota di Jawa Barat dari form submission.
     *
     * @return array<string, array<string, mixed>>
     */
    private function kwarcabStats(int $year): array
    {
        $grouped = KwarcabSubmission::query()
            ->where('tahun', $year)
            ->get()
            ->groupBy('kwarcab_nama');

        $stats = [];
        foreach ($grouped as $nama => $rows) {
            $progres = (int) round($rows->avg('progres_persen'));
            $cat = $this->resolveSundaCategory($progres);

            $anggaranCabang = (int) $rows->sum('anggaran_cabang');
            $realisasiCabang = (int) $rows->sum('realisasi_cabang');

            $stats[$nama] = [
                'nama' => $nama,
                'kwarcab' => "Kwarcab {$nama}",
                'gudep' => (int) $rows->max('gudep_count'),
                'kegiatan' => (int) $rows->sum('kegiatan_count'),
                'anggaran_cabang' => $anggaranCabang,
                'realisasi_cabang' => $realisasiCabang,
                'anggaran_pagu' => $anggaranCabang,
                'anggaran_serapan' => $realisasiCabang,
                'progres' => $progres,
                'kategori' => $cat['key'],
                'kategori_label' => $cat['label'],
                'submissions_count' => $rows->count(),
            ];
        }

        return $stats;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function bidangPerformance(array $items, ?int $periodeId): array
    {
        $catalog = Bidang::query()
            ->where('is_active', true)
            ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
            ->orderBy('id')
            ->get(['kode', 'nama'])
            ->map(fn (Bidang $b) => ['kode' => $b->kode, 'nama' => $b->nama])
            ->all();

        $grouped = [];
        foreach ($items as $item) {
            $b = $item['bidang'];
            if (! isset($grouped[$b])) {
                $grouped[$b] = [
                    'kegiatan_total' => 0,
                    'kegiatan_selesai' => 0,
                    'pagu' => 0,
                    'serapan' => 0,
                    'progres_sum' => 0,
                    'count' => 0,
                ];
            }

            $grouped[$b]['kegiatan_total'] += $item['kegiatan_count'];
            $grouped[$b]['kegiatan_selesai'] += (int) round($item['kegiatan_count'] * ($item['progres'] / 100));
            $grouped[$b]['pagu'] += $item['anggaran_pagu'];
            $grouped[$b]['serapan'] += $item['anggaran_serapan'];
            $grouped[$b]['progres_sum'] += $item['progres'];
            $grouped[$b]['count']++;
        }

        $result = [];
        foreach ($catalog as $bidang) {
            $g = $grouped[$bidang['nama']] ?? null;

            if (! $g || $g['kegiatan_total'] === 0) {
                $result[] = [
                    'kode' => $bidang['kode'],
                    'nama' => $bidang['nama'],
                    'has_activity' => false,
                    'kegiatan_total' => 0,
                    'kegiatan_selesai' => 0,
                    'monev_persen' => 0,
                    'serapan_persen' => 0,
                    'realisasi' => 0,
                    'skor' => 0,
                    'kategori' => 'nihil',
                    'kategori_label' => 'Belum Ada Kegiatan',
                    'animasi' => null,
                ];
                continue;
            }

            $monevPct = (int) round($g['progres_sum'] / $g['count']);
            $serapanPct = $g['pagu'] > 0 ? round(($g['serapan'] / $g['pagu']) * 100, 1) : 0.0;
            $skor = round(($monevPct * 0.5) + ($serapanPct * 0.5), 1);
            $cat = $this->resolveSundaCategory($skor);

            $result[] = [
                'kode' => $bidang['kode'],
                'nama' => $bidang['nama'],
                'has_activity' => true,
                'kegiatan_total' => $g['kegiatan_total'],
                'kegiatan_selesai' => $g['kegiatan_selesai'],
                'monev_persen' => $monevPct,
                'serapan_persen' => $serapanPct,
                'realisasi' => $g['serapan'],
                'skor' => $skor,
                'kategori' => $cat['key'],
                'kategori_label' => $cat['label'],
                'animasi' => $cat['animasi'],
            ];
        }

        return $result;
    }
}
