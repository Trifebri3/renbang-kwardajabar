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

        $focusPrefix = $focusNote ? "Catatan fokus analisis: {$focusNote}. " : '';

        return [
            'executive_summary' => "{$focusPrefix}Pada Tahun Anggaran {$tahun} ({$s['periode_nama']}), Kwarda Jawa Barat mengelola {$s['total_program']} program kerja dan {$s['total_kegiatan']} rincian kegiatan dengan total pagu NPHD {$paguFmt}. Realisasi penyerapan anggaran tercatat {$serapFmt} ({$s['serapan_persen']}%), sedangkan rata-rata progres fisik pelaksanaan kegiatan berada di {$s['progres_fisik_persen']}%.",
            'strategic_achievement' => "Seluruh perencanaan TA {$tahun} diselaraskan dengan visi Renstra \"{$visi}\" melalui {$s['bidang_dengan_program']} dari {$s['total_bidang']} bidang pelaksana aktif. Saat ini {$s['program_selesai']} program berstatus Selesai, {$s['program_berjalan']} program Berjalan, dan {$s['program_ditetapkan']} program Ditetapkan menunggu pelaporan berkala.",
            'financial_performance' => "Dari total plafon hibah NPHD sebesar {$paguFmt}, serapan keuangan mencapai {$serapFmt} ({$s['serapan_persen']}%) dengan saldo sisa {$sisaFmt}. Bidang yang belum mencatat serapan realisasi di sistem: " . ($zeroAbsorptionBidangs ?: 'Tidak ada (seluruh bidang aktif sudah memiliki serapan)') . '.',
            'program_performance' => "Capaian fisik/output mencatat {$s['kegiatan_selesai']} dari {$s['total_kegiatan']} kegiatan telah tuntas ({$s['kegiatan_belum_selesai']} kegiatan belum selesai). Capaian peserta terdata {$s['capaian_peserta']} dari target {$s['target_peserta']} orang ({$s['peserta_persen']}%).",
            'challenges_findings' => "Deviasi antara serapan keuangan ({$s['serapan_persen']}%) dan progres fisik ({$s['progres_fisik_persen']}%) sebesar {$deviasi} poin persentase. Pada modul Koordinasi & Tindak Lanjut tercatat {$s['koordinasi']['total']} isu ({$s['koordinasi']['terbuka']} terbuka, {$s['koordinasi']['dalam_proses']} dalam proses, {$s['koordinasi']['selesai']} selesai).",
            'strategic_recommendations' => "1) Akselerasi input laporan realisasi & bukti dukung melalui Mode Operator atau akun masing-masing bidang. 2) Prioritaskan penyelesaian {$s['koordinasi']['terbuka']} kendala berstatus terbuka sebelum evaluasi semester. 3) Jaga pemisahan pencatatan serapan keuangan dengan capaian output fisik pada tiap Rakerda.",
            'next_year_planning' => 'Gunakan baseline realisasi TA ' . $tahun . ' dan daftar kegiatan yang mengalami deviasi sebagai dasar penyesuaian pagu indikatif serta jadwal pelaksanaan Renja tahun berikutnya agar penyerapan lebih merata sejak Triwulan I.',
            'cross_program_analysis' => [
                'Sinergi Bidang BINAMUDA, BINAWASA, dan PUSDIKLATDA/ORG dalam sinkronisasi kalender diklat dan akreditasi Gugus Depan.',
                'Integrasi pelaporan kegiatan ABDIMAS (Pramuka SIGAP/GEMBBIRA) dengan HUMASDIG/Pusdatin untuk validasi data peserta Jawa Barat.',
                'Penguatan kontrol keuangan RENBANG/Sekretariat bersama WASBANG & EKOKRAF untuk percepatan pelaporan hibah NPHD.',
            ],
        ];
    }
}
