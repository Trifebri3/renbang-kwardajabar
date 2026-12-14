<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\IntelligenceReport;
use App\Models\MonitoringKoordinasi;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Support\Facades\Http;

class DataIntelligenceService
{
    /**
     * Layer 3 Step 1: Consolidate structured data from Planning, Monitoring, and Coordination.
     * Financial absorption (%) and Physical progress (%) are strictly kept separate.
     *
     * @return array<string, mixed>
     */
    public function consolidate(?Periode $periode, int $tahun): array
    {
        $bidangs = Bidang::query()
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->orderBy('id')
            ->get();

        $programs = RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $tahun)
            ->orderBy('id')
            ->get();

        $allKegiatans = $programs->flatMap(fn (RencanaProgram $p) => $p->kegiatans);

        $pagu = (int) $allKegiatans->sum('bantuan_nphd');
        $serapan = (int) $allKegiatans->sum('realisasi_serap');
        $sisa = max(0, $pagu - $serapan);
        $serapanPct = $pagu > 0 ? round(($serapan / $pagu) * 100, 1) : 0.0;

        $kegiatanCount = $allKegiatans->count();
        $progresFisikPct = $kegiatanCount > 0 ? round((float) $allKegiatans->avg('progres'), 1) : 0.0;
        $kegiatanSelesai = $allKegiatans->filter(fn ($k) => $k->status === 'Selesai' || $k->progres >= 100)->count();

        $targetPeserta = 0;
        $capaianPeserta = 0;
        foreach ($allKegiatans as $k) {
            if ($k->peserta && preg_match('/(\d[\d.]*)/', $k->peserta, $m)) {
                $targetPeserta += (int) str_replace('.', '', $m[1]);
            }
            $capaianPeserta += (int) ($k->capaian_peserta ?? 0);
        }
        $pesertaPct = $targetPeserta > 0 ? round(($capaianPeserta / $targetPeserta) * 100, 1) : 0.0;

        $koordinasis = MonitoringKoordinasi::query()
            ->with(['bidang:id,kode,nama', 'program:id,nama_program'])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $tahun)
            ->latest('id')
            ->get();

        $programsByBidang = $programs->groupBy('bidang_id');
        $issuesByBidang = $koordinasis->groupBy('bidang_id');

        $bidangBreakdown = $bidangs->map(function (Bidang $b) use ($programsByBidang, $issuesByBidang): array {
            $bProgs = $programsByBidang->get($b->id, collect());
            $bKegs = $bProgs->flatMap(fn (RencanaProgram $p) => $p->kegiatans);
            $bPagu = (int) $bKegs->sum('bantuan_nphd');
            $bSerap = (int) $bKegs->sum('realisasi_serap');
            $bIssues = $issuesByBidang->get($b->id, collect());

            return [
                'bidang_id' => $b->id,
                'kode' => $b->kode,
                'nama' => $b->nama,
                'program_count' => $bProgs->count(),
                'kegiatan_count' => $bKegs->count(),
                'pagu' => $bPagu,
                'serapan' => $bSerap,
                'serapan_persen' => $bPagu > 0 ? round(($bSerap / $bPagu) * 100, 1) : 0.0,
                'progres_fisik_persen' => $bKegs->isNotEmpty() ? round((float) $bKegs->avg('progres'), 1) : 0.0,
                'open_issues' => $bIssues->where('status', '!=', 'selesai')->count(),
            ];
        })->values()->all();

        $years = $periode ? range($periode->tahun_mulai, $periode->tahun_selesai) : [2025, 2026, 2027, 2028, 2029, 2030];
        $trendByYear = [];
        foreach ($years as $y) {
            $yProgs = RencanaProgram::query()
                ->with('kegiatans')
                ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
                ->where('tahun', $y)
                ->get();
            $yKegs = $yProgs->flatMap(fn (RencanaProgram $p) => $p->kegiatans);
            $yPagu = (int) $yKegs->sum('bantuan_nphd');
            $ySerap = (int) $yKegs->sum('realisasi_serap');
            $trendByYear[] = [
                'tahun' => $y,
                'programs' => $yProgs->count(),
                'kegiatans' => $yKegs->count(),
                'pagu' => $yPagu,
                'serapan' => $ySerap,
                'serapan_persen' => $yPagu > 0 ? round(($ySerap / $yPagu) * 100, 1) : 0.0,
                'progres_fisik_persen' => $yKegs->isNotEmpty() ? round((float) $yKegs->avg('progres'), 1) : 0.0,
            ];
        }

        $outputOutcome = $this->buildOutputOutcomeAnalysis($programs);
        $frequencyAnalysis = $this->buildFrequencyAnalysis($programs, $bidangBreakdown);
        $performanceMatrix = $this->buildPerformanceMatrix($bidangBreakdown);
        $problemAnalysis = $this->buildProblemAnalysis($programs, $koordinasis, $bidangBreakdown);
        $renstraAlignment = $this->buildRenstraAlignment($periode, $programs);

        return [
            'periode_nama' => $periode?->nama ?? 'Masa Bakti 2025–2030',
            'tahun' => $tahun,
            'total_bidang' => $bidangs->count(),
            'bidang_dengan_program' => collect($bidangBreakdown)->where('program_count', '>', 0)->count(),
            'total_program' => $programs->count(),
            'program_selesai' => $programs->where('status', 'Selesai')->count(),
            'program_berjalan' => $programs->where('status', 'Berjalan')->count(),
            'program_ditetapkan' => $programs->whereIn('status', ['Ditetapkan', 'Telah Dilaksanakan'])->count(),
            'total_kegiatan' => $kegiatanCount,
            'kegiatan_selesai' => $kegiatanSelesai,
            'kegiatan_belum_selesai' => max(0, $kegiatanCount - $kegiatanSelesai),
            'anggaran_pagu' => $pagu,
            'anggaran_serapan' => $serapan,
            'anggaran_sisa' => $sisa,
            'serapan_persen' => $serapanPct,
            'progres_fisik_persen' => $progresFisikPct,
            'deviasi_keuangan_vs_fisik' => round($serapanPct - $progresFisikPct, 1),
            'target_peserta' => $targetPeserta,
            'capaian_peserta' => $capaianPeserta,
            'peserta_persen' => $pesertaPct,
            'koordinasi' => [
                'total' => $koordinasis->count(),
                'terbuka' => $koordinasis->where('status', 'terbuka')->count(),
                'dalam_proses' => $koordinasis->where('status', 'dalam_proses')->count(),
                'selesai' => $koordinasis->where('status', 'selesai')->count(),
                'items' => $koordinasis->take(10)->map(fn (MonitoringKoordinasi $c) => [
                    'bidang' => $c->bidang?->kode ?? 'UMUM',
                    'program' => $c->program?->nama_program ?? '-',
                    'kendala' => $c->kendala,
                    'tindak_lanjut' => $c->tindak_lanjut,
                    'pic' => $c->pic,
                    'status' => $c->status,
                ])->values()->all(),
            ],
            'bidang_breakdown' => $bidangBreakdown,
            'trend_by_year' => $trendByYear,
            'output_outcome' => $outputOutcome,
            'frequency_analysis' => $frequencyAnalysis,
            'performance_matrix' => $performanceMatrix,
            'problem_analysis' => $problemAnalysis,
            'renstra_alignment' => $renstraAlignment,
        ];
    }

    /**
     * Map programs & activities onto Renstra Sasaran Strategis (SS-1..SS-5) so all metrics & recommendations point to Renstra goals.
     *
     * @param  \Illuminate\Support\Collection<int, RencanaProgram>  $programs
     * @return array<string, mixed>
     */
    private function buildRenstraAlignment(?Periode $periode, $programs): array
    {
        $renstra = $periode?->renstra;
        $defaultSasaran = [
            ['kode' => 'SS-1', 'judul' => 'Karakter Pancawaluya', 'pilar' => 'Pilar 1: Pendidikan & Karakter', 'iku' => '% anggota dengan penerapan nilai Pancawaluya'],
            ['kode' => 'SS-2', 'judul' => 'Kualitas Pendidikan & SDM', 'pilar' => 'Pilar 1: Pendidikan & Karakter', 'iku' => 'Jumlah anggota muda & dewasa lulus diklat'],
            ['kode' => 'SS-3', 'judul' => 'Kapasitas Kelembagaan', 'pilar' => 'Pilar 2: Kelembagaan & Tata Kelola', 'iku' => '% Gudep terakreditasi & tata kelola Kwartir'],
            ['kode' => 'SS-4', 'judul' => 'Pengabdian & Kebencanaan', 'pilar' => 'Pilar 3: Pengabdian & Lingkungan', 'iku' => 'Jumlah relawan terlatih & program pengabdian'],
            ['kode' => 'SS-5', 'judul' => 'Kemandirian & Digitalisasi', 'pilar' => 'Pilar 4: Digital, Inovasi & Kemitraan', 'iku' => '% data tervalidasi, kemitraan & akuntabilitas'],
        ];

        $rawSasaran = is_array($renstra?->sasaran_strategis) && count($renstra->sasaran_strategis) > 0
            ? $renstra->sasaran_strategis
            : $defaultSasaran;

        $buckets = [];
        foreach ($rawSasaran as $idx => $ss) {
            $kode = $ss['kode'] ?? ('SS-' . ($idx + 1));
            $buckets[$kode] = [
                'kode' => $kode,
                'judul' => $ss['judul'] ?? $kode,
                'pilar' => $ss['pilar'] ?? '-',
                'iku' => $ss['iku'] ?? '-',
                'program_count' => 0,
                'kegiatan_count' => 0,
                'pagu' => 0,
                'serapan' => 0,
                'progres_sum' => 0,
                'output_filled_count' => 0,
                'outcome_filled_count' => 0,
                'capaian_peserta' => 0,
                'bidangs' => [],
            ];
        }

        foreach ($programs as $prog) {
            $ssKode = $this->resolveSasaranStrategisKode($prog, array_keys($buckets));
            if (! isset($buckets[$ssKode])) {
                $ssKode = array_key_first($buckets);
            }
            if (! $ssKode) {
                continue;
            }

            $bKode = $prog->bidang?->kode ?? '-';
            $buckets[$ssKode]['program_count']++;
            $buckets[$ssKode]['bidangs'][$bKode] = true;

            foreach ($prog->kegiatans as $k) {
                $buckets[$ssKode]['kegiatan_count']++;
                $buckets[$ssKode]['pagu'] += (int) $k->bantuan_nphd;
                $buckets[$ssKode]['serapan'] += (int) $k->realisasi_serap;
                $buckets[$ssKode]['progres_sum'] += (int) $k->progres;
                $buckets[$ssKode]['capaian_peserta'] += (int) $k->capaian_peserta;
                if (trim((string) $k->output) !== '') {
                    $buckets[$ssKode]['output_filled_count']++;
                }
                if (trim((string) $k->outcome) !== '') {
                    $buckets[$ssKode]['outcome_filled_count']++;
                }
            }
        }

        $bySasaran = [];
        $gapSasaran = [];
        $recommendations = [];

        foreach ($buckets as $b) {
            $pagu = $b['pagu'];
            $serapan = $b['serapan'];
            $kegCount = $b['kegiatan_count'];
            $serapanPct = $pagu > 0 ? round(($serapan / $pagu) * 100, 1) : 0.0;
            $fisikPct = $kegCount > 0 ? round($b['progres_sum'] / $kegCount, 1) : 0.0;

            if ($b['program_count'] === 0) {
                $status = 'Belum Terpetakan';
                $gapSasaran[] = "{$b['kode']} ({$b['judul']})";
                $recommendations[] = "Tambahkan atau petakan program/kegiatan pada {$b['kode']} ({$b['judul']}) agar IKU \"{$b['iku']}\" terpenuhi.";
            } elseif ($fisikPct >= 70 && $serapanPct >= 50) {
                $status = 'Tercapai / Kuat';
            } elseif ($fisikPct > 0 || $serapanPct > 0) {
                $status = 'Berjalan';
                if ($serapanPct < 50 || $fisikPct < 50) {
                    $recommendations[] = "Akselerasi realisasi & pelaporan Output/Outcome pada {$b['kode']} ({$b['judul']}) yang saat ini mencatat fisik {$fisikPct}% dan serapan {$serapanPct}%.";
                }
            } else {
                $status = 'Belum Terealisasi';
                $gapSasaran[] = "{$b['kode']} ({$b['judul']})";
                $recommendations[] = "Segera dorong pelaksanaan & input laporan {$b['kode']} ({$b['judul']}) yang masih 0% realisasi untuk mendukung IKU \"{$b['iku']}\".";
            }

            $bySasaran[] = [
                'kode' => $b['kode'],
                'judul' => $b['judul'],
                'pilar' => $b['pilar'],
                'iku' => $b['iku'],
                'program_count' => $b['program_count'],
                'kegiatan_count' => $kegCount,
                'pagu' => $pagu,
                'serapan' => $serapan,
                'serapan_persen' => $serapanPct,
                'progres_fisik_persen' => $fisikPct,
                'output_filled_count' => $b['output_filled_count'],
                'outcome_filled_count' => $b['outcome_filled_count'],
                'capaian_peserta' => $b['capaian_peserta'],
                'contributing_bidangs' => array_keys($b['bidangs']),
                'status_kontribusi' => $status,
            ];
        }

        if ($recommendations === []) {
            $recommendations[] = 'Seluruh Sasaran Strategis Renstra (SS-1 s.d. SS-5) berjalan baik; pertahankan konsistensi pelaporan Output/Outcome dan bukti dukung.';
        }

        return [
            'judul' => $renstra?->judul ?? 'Rencana Strategis Gerakan Pramuka Kwarda Jawa Barat 2025–2030',
            'visi' => $renstra?->visi ?? 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa',
            'tagline' => $renstra?->tagline ?? 'Pramuka Jabar Istimewa',
            'total_sasaran' => count($bySasaran),
            'sasaran_terpetakan' => collect($bySasaran)->where('program_count', '>', 0)->count(),
            'sasaran_gap' => $gapSasaran,
            'by_sasaran' => $bySasaran,
            'rekomendasi_renstra' => array_slice($recommendations, 0, 5),
        ];
    }

    /**
     * @param  list<string>  $availableCodes
     */
    private function resolveSasaranStrategisKode(RencanaProgram $prog, array $availableCodes): string
    {
        $bidangKode = strtoupper((string) ($prog->bidang?->kode ?? ''));
        $text = strtolower($prog->nama_program . ' ' . $prog->kegiatans->pluck('nama_kegiatan')->implode(' '));

        if (str_contains($text, 'pancawaluya') || str_contains($text, 'karakter') || str_contains($text, 'bela negara')) {
            return in_array('SS-1', $availableCodes, true) ? 'SS-1' : ($availableCodes[0] ?? 'SS-1');
        }
        if (str_contains($bidangKode, 'ABDIMAS') || str_contains($text, 'bencana') || str_contains($text, 'sigap') || str_contains($text, 'lingkungan') || str_contains($text, 'bakti')) {
            return in_array('SS-4', $availableCodes, true) ? 'SS-4' : ($availableCodes[0] ?? 'SS-1');
        }
        if (str_contains($bidangKode, 'HUMAS') || str_contains($bidangKode, 'PUSDATIN') || str_contains($bidangKode, 'EKOKRAF') || str_contains($bidangKode, 'KERMA') || str_contains($bidangKode, 'ASET') || str_contains($bidangKode, 'WASBANG') || str_contains($text, 'digital') || str_contains($text, 'kemitraan') || str_contains($text, 'audit')) {
            return in_array('SS-5', $availableCodes, true) ? 'SS-5' : ($availableCodes[0] ?? 'SS-1');
        }
        if (str_contains($bidangKode, 'BINAMUDA') || str_contains($bidangKode, 'BINAWASA') || str_contains($bidangKode, 'PUSDIKLAT') || str_contains($text, 'diklat') || str_contains($text, 'bimtek') || str_contains($text, 'kursus')) {
            return in_array('SS-2', $availableCodes, true) ? 'SS-2' : ($availableCodes[0] ?? 'SS-1');
        }
        if (str_contains($bidangKode, 'ORG') || str_contains($bidangKode, 'LITBANG') || str_contains($bidangKode, 'RENBANG') || str_contains($text, 'akreditasi') || str_contains($text, 'rakerda') || str_contains($text, 'kelembagaan')) {
            return in_array('SS-3', $availableCodes, true) ? 'SS-3' : ($availableCodes[0] ?? 'SS-1');
        }

        return $availableCodes[0] ?? 'SS-1';
    }

    /**
     * @param  \Illuminate\Support\Collection<int, RencanaProgram>  $programs
     * @return array<string, mixed>
     */
    private function buildOutputOutcomeAnalysis($programs): array
    {
        $all = $programs->flatMap(function (RencanaProgram $p) {
            return $p->kegiatans->map(fn ($k) => ['program' => $p, 'kegiatan' => $k]);
        });

        $total = $all->count();
        $withOutput = $all->filter(fn ($item) => trim((string) $item['kegiatan']->output) !== '');
        $withOutcome = $all->filter(fn ($item) => trim((string) $item['kegiatan']->outcome) !== '');
        $withDocs = $all->filter(fn ($item) => ! empty($item['kegiatan']->dokumentasi_path));

        $highlights = $all
            ->filter(fn ($item) => trim((string) $item['kegiatan']->output) !== '' || trim((string) $item['kegiatan']->outcome) !== '')
            ->take(12)
            ->map(function ($item): array {
                $p = $item['program'];
                $k = $item['kegiatan'];

                return [
                    'id' => $k->id,
                    'bidang_kode' => $p->bidang?->kode ?? '-',
                    'program' => $p->nama_program,
                    'kegiatan' => $k->nama_kegiatan,
                    'wilayah' => $k->wilayah ?: '-',
                    'output' => $k->output ?: '-',
                    'outcome' => $k->outcome ?: '-',
                    'progres' => (int) $k->progres,
                    'pagu' => (int) $k->bantuan_nphd,
                    'serapan' => (int) $k->realisasi_serap,
                    'dokumentasi_url' => $k->dokumentasi_url,
                ];
            })
            ->values()
            ->all();

        $missing = $all
            ->filter(fn ($item) => trim((string) $item['kegiatan']->output) === '' || trim((string) $item['kegiatan']->outcome) === '')
            ->take(10)
            ->map(function ($item): array {
                $p = $item['program'];
                $k = $item['kegiatan'];

                return [
                    'id' => $k->id,
                    'bidang_kode' => $p->bidang?->kode ?? '-',
                    'kegiatan' => $k->nama_kegiatan,
                    'status' => $k->status,
                    'missing_output' => trim((string) $k->output) === '',
                    'missing_outcome' => trim((string) $k->outcome) === '',
                ];
            })
            ->values()
            ->all();

        return [
            'total_kegiatan' => $total,
            'with_output_count' => $withOutput->count(),
            'with_outcome_count' => $withOutcome->count(),
            'with_dokumentasi_count' => $withDocs->count(),
            'output_pct' => $total > 0 ? round(($withOutput->count() / $total) * 100, 1) : 0.0,
            'outcome_pct' => $total > 0 ? round(($withOutcome->count() / $total) * 100, 1) : 0.0,
            'dokumentasi_pct' => $total > 0 ? round(($withDocs->count() / $total) * 100, 1) : 0.0,
            'highlights' => $highlights,
            'missing_items' => $missing,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, RencanaProgram>  $programs
     * @param  array<int, array<string, mixed>>  $bidangBreakdown
     * @return array<string, mixed>
     */
    private function buildFrequencyAnalysis($programs, array $bidangBreakdown): array
    {
        $allKegiatans = $programs->flatMap(fn (RencanaProgram $p) => $p->kegiatans);

        $byBidang = collect($bidangBreakdown)
            ->filter(fn (array $b) => $b['kegiatan_count'] > 0)
            ->sortByDesc('kegiatan_count')
            ->values()
            ->all();

        $resolver = app(JabarGeoResolver::class);
        $wilayahCounts = [];
        foreach ($allKegiatans as $k) {
            $rawW = trim((string) $k->wilayah);
            $rawL = trim((string) $k->lokasi);
            if ($rawW === '' && $rawL === '') {
                $names = ['Belum Ditentukan'];
            } else {
                $names = array_map(
                    fn ($loc) => $loc['regency'],
                    $resolver->extractLocations($rawW, $rawL),
                );
            }

            foreach ($names as $name) {
                if (! isset($wilayahCounts[$name])) {
                    $wilayahCounts[$name] = [
                        'wilayah' => $name,
                        'kegiatan_count' => 0,
                        'pagu' => 0,
                        'serapan' => 0,
                    ];
                }
                $wilayahCounts[$name]['kegiatan_count']++;
                $wilayahCounts[$name]['pagu'] += (int) $k->bantuan_nphd;
                $wilayahCounts[$name]['serapan'] += (int) $k->realisasi_serap;
            }
        }
        usort($wilayahCounts, fn ($a, $b) => $b['kegiatan_count'] <=> $a['kegiatan_count']);
        $byWilayah = array_slice(array_values($wilayahCounts), 0, 10);

        $months = [
            'Januari' => 0, 'Februari' => 0, 'Maret' => 0, 'April' => 0,
            'Mei' => 0, 'Juni' => 0, 'Juli' => 0, 'Agustus' => 0,
            'September' => 0, 'Oktober' => 0, 'November' => 0, 'Desember' => 0,
        ];
        $otherMonthCount = 0;

        foreach ($allKegiatans as $k) {
            $waktu = strtolower((string) $k->waktu);
            $matched = false;
            foreach ($months as $monthName => $cnt) {
                if ($waktu !== '' && str_contains($waktu, strtolower($monthName))) {
                    $months[$monthName]++;
                    $matched = true;
                }
            }
            if (! $matched) {
                $otherMonthCount++;
            }
        }

        $byBulan = collect($months)
            ->map(fn ($count, $bulan) => ['bulan' => $bulan, 'count' => $count])
            ->values()
            ->all();
        if ($otherMonthCount > 0) {
            $byBulan[] = ['bulan' => 'Lainnya / Fleksibel', 'count' => $otherMonthCount];
        }

        $byStatus = $allKegiatans
            ->groupBy(fn ($k) => $k->status ?: 'Direncanakan')
            ->map(fn ($items, $status) => ['status' => $status, 'count' => $items->count()])
            ->sortByDesc('count')
            ->values()
            ->all();

        $themeRules = [
            'Pelatihan / Bimtek / Diklat' => ['bimtek', 'pelatihan', 'diklat', 'kmd', 'kml', 'kpd', 'kpl', 'pembekalan', 'workshop', 'kursus'],
            'Rapat / Rakerda / Koordinasi' => ['rapat', 'rakerda', 'rakor', 'koordinasi', 'musppanitera', 'sidpar'],
            'Pembinaan / Penguatan Kapasitas' => ['pembinaan', 'penguatan', 'kapasitas', 'pengembangan', 'akselerasi', 'internalisasi'],
            'Lomba / Festival / Peringatan' => ['peringatan', 'hari pramuka', 'lomba', 'festival', 'raimuna', 'jambore', 'kemah', 'giat'],
            'Monitoring / Evaluasi / Akreditasi' => ['monitoring', 'evaluasi', 'monev', 'akreditasi', 'audit', 'pengawasan'],
            'Penghargaan / Apresiasi' => ['penghargaan', 'tanda', 'apresiasi', 'anugerah'],
            'Sosialisasi / Publikasi / Digital' => ['sosialisasi', 'publikasi', 'media', 'humas', 'digital', 'sistem', 'website'],
            'Bakti / Kebencanaan / Abdimas' => ['abdimas', 'sigap', 'bencana', 'bakti', 'lingkungan', 'sosial'],
        ];

        $topThemes = [];
        foreach ($themeRules as $label => $keywords) {
            $count = $allKegiatans->filter(function ($k) use ($keywords) {
                $text = strtolower($k->nama_kegiatan . ' ' . ($k->output ?? ''));
                foreach ($keywords as $kw) {
                    if (str_contains($text, $kw)) {
                        return true;
                    }
                }

                return false;
            })->count();

            if ($count > 0) {
                $topThemes[] = ['tema' => $label, 'count' => $count];
            }
        }
        usort($topThemes, fn ($a, $b) => $b['count'] <=> $a['count']);

        return [
            'by_bidang' => $byBidang,
            'by_wilayah' => $byWilayah,
            'by_bulan' => $byBulan,
            'by_status' => $byStatus,
            'top_themes' => array_slice($topThemes, 0, 8),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $bidangBreakdown
     * @return array<string, mixed>
     */
    private function buildPerformanceMatrix(array $bidangBreakdown): array
    {
        $rows = [];
        $summary = [
            'Optimal' => 0,
            'Fisik Cepat' => 0,
            'Serapan Tinggi' => 0,
            'Perlu Akselerasi' => 0,
        ];

        foreach ($bidangBreakdown as $b) {
            if (($b['program_count'] ?? 0) === 0 && ($b['kegiatan_count'] ?? 0) === 0) {
                continue;
            }

            $serap = (float) ($b['serapan_persen'] ?? 0);
            $fisik = (float) ($b['progres_fisik_persen'] ?? 0);

            if ($serap >= 50 && $fisik >= 50) {
                $quadrant = 'Optimal';
            } elseif ($fisik >= 50 && $serap < 50) {
                $quadrant = 'Fisik Cepat';
            } elseif ($serap >= 50 && $fisik < 50) {
                $quadrant = 'Serapan Tinggi';
            } else {
                $quadrant = 'Perlu Akselerasi';
            }

            $summary[$quadrant]++;
            $rows[] = [
                'kode' => $b['kode'],
                'nama' => $b['nama'],
                'program_count' => $b['program_count'],
                'kegiatan_count' => $b['kegiatan_count'],
                'pagu' => $b['pagu'],
                'serapan' => $b['serapan'],
                'serapan_persen' => $serap,
                'progres_fisik_persen' => $fisik,
                'deviasi' => round($serap - $fisik, 1),
                'open_issues' => $b['open_issues'],
                'quadrant' => $quadrant,
            ];
        }

        return [
            'quadrant_summary' => $summary,
            'rows' => $rows,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, RencanaProgram>  $programs
     * @param  \Illuminate\Support\Collection<int, MonitoringKoordinasi>  $koordinasis
     * @param  array<int, array<string, mixed>>  $bidangBreakdown
     * @return array<string, mixed>
     */
    private function buildProblemAnalysis($programs, $koordinasis, array $bidangBreakdown): array
    {
        $detectedIssues = [];

        foreach ($programs as $p) {
            $bidangKode = $p->bidang?->kode ?? '-';
            foreach ($p->kegiatans as $k) {
                $pagu = (int) $k->bantuan_nphd;
                $serap = (int) $k->realisasi_serap;
                $progres = (int) $k->progres;

                if ($progres >= 50 && $pagu > 0 && $serap === 0) {
                    $detectedIssues[] = [
                        'kategori' => 'Deviasi Keuangan',
                        'severity' => 'high',
                        'bidang' => $bidangKode,
                        'kegiatan' => $k->nama_kegiatan,
                        'detail' => "Progres fisik {$progres}%, tetapi serapan anggaran masih Rp 0.",
                    ];
                } elseif ($serap > 0 && $progres === 0) {
                    $detectedIssues[] = [
                        'kategori' => 'Deviasi Fisik',
                        'severity' => 'high',
                        'bidang' => $bidangKode,
                        'kegiatan' => $k->nama_kegiatan,
                        'detail' => 'Anggaran sudah terserap, tetapi progres fisik masih 0%.',
                    ];
                }

                if (in_array($k->status, ['Berjalan', 'Selesai'], true) && (trim((string) $k->output) === '' || trim((string) $k->outcome) === '')) {
                    $detectedIssues[] = [
                        'kategori' => 'Output/Outcome Kosong',
                        'severity' => 'medium',
                        'bidang' => $bidangKode,
                        'kegiatan' => $k->nama_kegiatan,
                        'detail' => "Status sudah {$k->status}, namun kolom Output/Outcome belum dilengkapi.",
                    ];
                }
            }
        }

        $zeroSerapanBidang = collect($bidangBreakdown)
            ->filter(fn (array $b) => $b['program_count'] > 0 && $b['pagu'] > 0 && $b['serapan'] === 0)
            ->pluck('kode')
            ->values()
            ->all();

        $issuesByBidang = $koordinasis
            ->groupBy(fn (MonitoringKoordinasi $c) => $c->bidang?->kode ?? 'UMUM')
            ->map(fn ($items, $kode) => [
                'bidang' => $kode,
                'total' => $items->count(),
                'terbuka' => $items->where('status', 'terbuka')->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'detected_count' => count($detectedIssues),
            'detected_items' => array_slice($detectedIssues, 0, 12),
            'zero_serapan_bidangs' => $zeroSerapanBidang,
            'koordinasi_by_bidang' => $issuesByBidang,
        ];
    }

    /**
     * Layer 3 Step 2: Run AI/LLM Processing (or deterministic structured engine if no API key).
     */
    public function generateReport(
        ?Periode $periode,
        int $tahun,
        ?int $userId = null,
        ?string $focusNote = null,
    ): IntelligenceReport {
        $snapshot = $this->consolidate($periode, $tahun);

        [$provider, $analysis] = $this->synthesizeWithLlmOrEngine($snapshot, $periode, $focusNote);

        return IntelligenceReport::create([
            'periode_id' => $periode?->id,
            'tahun' => $tahun,
            'judul' => "Annual Performance Report · TA {$tahun}",
            'ai_provider' => $provider,
            'raw_snapshot' => $snapshot,
            'executive_summary' => $analysis['executive_summary'],
            'strategic_achievement' => $analysis['strategic_achievement'],
            'financial_performance' => $analysis['financial_performance'],
            'program_performance' => $analysis['program_performance'],
            'challenges_findings' => $analysis['challenges_findings'],
            'strategic_recommendations' => $analysis['strategic_recommendations'],
            'next_year_planning' => $analysis['next_year_planning'],
            'cross_program_analysis' => $analysis['cross_program_analysis'],
            'trend_analysis' => $snapshot['trend_by_year'],
            'status' => 'draft',
            'created_by' => $userId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function synthesizeWithLlmOrEngine(array $snapshot, ?Periode $periode, ?string $focusNote): array
    {
        $geminiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        $openaiKey = config('services.openai.key') ?: env('OPENAI_API_KEY');

        if ($openaiKey) {
            $llmResult = $this->callOpenAi($openaiKey, $snapshot, $periode, $focusNote);
            if ($llmResult !== null) {
                return ['openai', $llmResult];
            }
        }

        if ($geminiKey) {
            $llmResult = $this->callGemini($geminiKey, $snapshot, $periode, $focusNote);
            if ($llmResult !== null) {
                return ['gemini', $llmResult];
            }
        }

        return ['structured_engine', $this->buildStructuredSynthesis($snapshot, $periode, $focusNote)];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>|null
     */
    private function callOpenAi(string $apiKey, array $snapshot, ?Periode $periode, ?string $focusNote): ?array
    {
        try {
            $prompt = $this->buildPrompt($snapshot, $periode, $focusNote);
            $response = Http::withToken($apiKey)
                ->timeout(25)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Anda adalah analis perencanaan & evaluasi Kwarda Pramuka Jawa Barat. Gunakan HANYA angka dari snapshot JSON. Balas dalam JSON valid bahasa Indonesia.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = json_decode((string) $content, true);

            return $this->validateLlmPayload($decoded);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>|null
     */
    private function callGemini(string $apiKey, array $snapshot, ?Periode $periode, ?string $focusNote): ?array
    {
        try {
            $prompt = $this->buildPrompt($snapshot, $periode, $focusNote);
            $response = Http::timeout(25)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $content = $response->json('candidates.0.content.parts.0.text');
            $decoded = json_decode((string) $content, true);

            return $this->validateLlmPayload($decoded);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function buildPrompt(array $snapshot, ?Periode $periode, ?string $focusNote): string
    {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE);
        $visi = $periode?->renstra?->visi ?? 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa';
        $focus = $focusNote ? "Fokus tambahan pengelola: {$focusNote}." : '';

        return <<<PROMPT
Analisis data terstruktur Kwarda Jawa Barat (Visi: {$visi}). {$focus}
Prinsip wajib: Jangan ubah angka sumber. Bedakan antara serapan keuangan (%) dan progres fisik (%).
Snapshot JSON: {$json}

Hasilkan JSON dengan key persis berikut:
- executive_summary (string, 2-3 kalimat ringkasan eksekutif)
- strategic_achievement (string, ketercapaian sasaran Renstra)
- financial_performance (string, analisis serapan anggaran & sisa efisiensi)
- program_performance (string, capaian fisik, kegiatan selesai vs belum, dan peserta)
- challenges_findings (string, deviasi dan temuan koordinasi tindak lanjut)
- strategic_recommendations (string, rekomendasi tindak lanjut operasional & lintas bidang)
- next_year_planning (string, masukan konkret untuk perencanaan tahun berikutnya)
- cross_program_analysis (array berisi 3 string potensi sinergi lintas bidang)
PROMPT;
    }

    /**
     * @param  mixed  $decoded
     * @return array<string, mixed>|null
     */
    private function validateLlmPayload(mixed $decoded): ?array
    {
        if (! is_array($decoded)) {
            return null;
        }

        $required = [
            'executive_summary',
            'strategic_achievement',
            'financial_performance',
            'program_performance',
            'challenges_findings',
            'strategic_recommendations',
            'next_year_planning',
        ];

        foreach ($required as $key) {
            if (empty($decoded[$key]) || ! is_string($decoded[$key])) {
                return null;
            }
        }

        return [
            ...array_intersect_key($decoded, array_flip($required)),
            'cross_program_analysis' => is_array($decoded['cross_program_analysis'] ?? null)
                ? array_values($decoded['cross_program_analysis'])
                : [],
        ];
    }

    /**
     * Deterministic structured analytical synthesis referencing exact DB metrics.
     *
     * @param  array<string, mixed>  $s
     * @return array<string, mixed>
     */
    private function buildStructuredSynthesis(array $s, ?Periode $periode, ?string $focusNote): array
    {
        $tahun = $s['tahun'];
        $paguFmt = 'Rp ' . number_format($s['anggaran_pagu'], 0, ',', '.');
        $serapFmt = 'Rp ' . number_format($s['anggaran_serapan'], 0, ',', '.');
        $sisaFmt = 'Rp ' . number_format($s['anggaran_sisa'], 0, ',', '.');
        $visi = $periode?->renstra?->visi ?? 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa';

        $activeBidangs = collect($s['bidang_breakdown'])->where('program_count', '>', 0);
        $zeroAbsorptionBidangs = $activeBidangs->where('serapan', 0)->pluck('kode')->implode(', ');
        $deviasi = $s['deviasi_keuangan_vs_fisik'];
        $outPct = $s['output_outcome']['output_pct'] ?? 0;
        $outcomePct = $s['output_outcome']['outcome_pct'] ?? 0;
        $topBidang = $s['frequency_analysis']['by_bidang'][0] ?? null;
        $topTheme = $s['frequency_analysis']['top_themes'][0] ?? null;
        $detectedCount = $s['problem_analysis']['detected_count'] ?? 0;

        $renstraSummary = $s['renstra_alignment'] ?? [];
        $ssTerpetakan = $renstraSummary['sasaran_terpetakan'] ?? 0;
        $ssTotal = $renstraSummary['total_sasaran'] ?? 5;
        $renstraRecs = $renstraSummary['rekomendasi_renstra'] ?? [];

        $focusPrefix = $focusNote ? "Catatan fokus analisis: {$focusNote}. " : '';

        return [
            'executive_summary' => "{$focusPrefix}Pada Tahun Anggaran {$tahun} ({$s['periode_nama']}), Kwarda Jawa Barat mengelola {$s['total_program']} program kerja dan {$s['total_kegiatan']} rincian kegiatan dengan total pagu NPHD {$paguFmt}. Realisasi penyerapan anggaran tercatat {$serapFmt} ({$s['serapan_persen']}%), rata-rata progres fisik berada di {$s['progres_fisik_persen']}%, dengan kelengkapan Output {$outPct}% dan Outcome {$outcomePct}%, yang berkontribusi pada {$ssTerpetakan} dari {$ssTotal} Sasaran Strategis Renstra.",
            'strategic_achievement' => "Seluruh perencanaan TA {$tahun} diselaraskan dengan visi Renstra \"{$visi}\" melalui {$s['bidang_dengan_program']} dari {$s['total_bidang']} bidang pelaksana aktif dan memetakan {$ssTerpetakan}/{$ssTotal} Sasaran Strategis (SS-1 s.d. SS-5). Saat ini {$s['program_selesai']} program berstatus Selesai, {$s['program_berjalan']} program Berjalan, dan {$s['program_ditetapkan']} program Ditetapkan. " . ($topBidang ? "Frekuensi kegiatan terbanyak berada pada {$topBidang['nama']} ({$topBidang['kegiatan_count']} kegiatan)." : ''),
            'financial_performance' => "Dari total plafon hibah NPHD sebesar {$paguFmt}, serapan keuangan mencapai {$serapFmt} ({$s['serapan_persen']}%) dengan saldo sisa {$sisaFmt}. Bidang yang belum mencatat serapan realisasi di sistem: " . ($zeroAbsorptionBidangs ?: 'Tidak ada (seluruh bidang aktif sudah memiliki serapan)') . '.',
            'program_performance' => "Capaian fisik/output mencatat {$s['kegiatan_selesai']} dari {$s['total_kegiatan']} kegiatan telah tuntas ({$s['kegiatan_belum_selesai']} kegiatan belum selesai). Capaian peserta terdata {$s['capaian_peserta']} dari target {$s['target_peserta']} orang ({$s['peserta_persen']}%). Kelengkapan dokumentasi Output tercatat {$outPct}% dan Outcome {$outcomePct}%" . ($topTheme ? ", dengan tema kegiatan paling sering berupa {$topTheme['tema']} ({$topTheme['count']} kegiatan)." : '.'),
            'challenges_findings' => "Deviasi antara serapan keuangan ({$s['serapan_persen']}%) dan progres fisik ({$s['progres_fisik_persen']}%) sebesar {$deviasi} poin persentase. Sistem mendeteksi {$detectedCount} temuan data (deviasi serapan/fisik atau Output/Outcome belum terisi), dan modul Koordinasi mencatat {$s['koordinasi']['total']} isu ({$s['koordinasi']['terbuka']} terbuka, {$s['koordinasi']['dalam_proses']} dalam proses, {$s['koordinasi']['selesai']} selesai).",
            'strategic_recommendations' => "Arah rekomendasi pencapaian Renstra: 1) " . ($renstraRecs[0] ?? 'Akselerasi input laporan realisasi, Output, dan Outcome bidang.') . " 2) Prioritaskan penyelesaian {$s['koordinasi']['terbuka']} kendala berstatus terbuka sebelum evaluasi semester. 3) " . ($renstraRecs[1] ?? 'Pastikan setiap kegiatan NPHD memiliki bukti dukung dan keterkaitan IKU Renstra.'),
            'next_year_planning' => 'Gunakan baseline realisasi TA ' . $tahun . ' dan peta kontribusi Sasaran Strategis Renstra (SS-1 s.d. SS-5) sebagai dasar penyesuaian pagu indikatif serta fokus Renja tahun berikutnya agar seluruh IKU Renstra tercapai merata.',
            'cross_program_analysis' => [
                'Sinergi Bidang BINAMUDA, BINAWASA, dan PUSDIKLATDA/ORG dalam sinkronisasi kalender diklat dan akreditasi Gugus Depan.',
                'Integrasi pelaporan kegiatan ABDIMAS (Pramuka SIGAP/GEMBBIRA) dengan HUMASDIG/Pusdatin untuk validasi data peserta Jawa Barat.',
                'Penguatan kontrol keuangan RENBANG/Sekretariat bersama WASBANG & EKOKRAF untuk percepatan pelaporan hibah NPHD.',
            ],
        ];
    }
}
