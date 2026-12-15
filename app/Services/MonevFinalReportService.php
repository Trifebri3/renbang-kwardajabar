<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\MonitoringKoordinasi;
use App\Models\MonevFinalReport;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Support\Facades\Http;

class MonevFinalReportService
{
    public const DEFAULT_SECTIONS = [
        'show_cover' => true,
        'show_identitas' => true,
        'show_kata_pengantar' => true,
        'show_exec_summary' => true,
        'show_toc' => true,
        'show_bab1' => true,
        'show_bab2' => true,
        'show_bab3' => true,
        'show_bab4' => true,
        'show_bab5' => true,
        'show_bab6' => true,
        'show_bab7' => true,
        'show_lampiran' => true,
    ];

    public function __construct(
        private readonly DataIntelligenceService $intelligenceService,
    ) {}

    /**
     * Build complete MEAL snapshot from DB without fabricating any figure.
     *
     * @return array<string, mixed>
     */
    public function buildSnapshot(?Periode $periode, int $tahun): array
    {
        $base = $this->intelligenceService->consolidate($periode, $tahun);

        $bidangs = Bidang::query()
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->orderBy('id')
            ->get();

        $programs = RencanaProgram::query()
            ->with(['bidang:id,kode,nama,waka_bidang,penanggung_jawab', 'kegiatans'])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $tahun)
            ->orderBy('id')
            ->get();

        $koordinasis = MonitoringKoordinasi::query()
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->where('tahun', $tahun)
            ->get();

        $programsByBidang = $programs->groupBy('bidang_id');
        $koorByBidang = $koordinasis->groupBy('bidang_id');

        $bidangDetails = [];
        $allKegFlat = [];

        foreach ($bidangs as $b) {
            $bProgs = $programsByBidang->get($b->id, collect());
            $bKegs = $bProgs->flatMap(fn (RencanaProgram $p) => $p->kegiatans);
            $bIssues = $koorByBidang->get($b->id, collect());

            $bPagu = (int) $bKegs->sum('bantuan_nphd');
            $bSerap = (int) $bKegs->sum('realisasi_serap');
            $bSerapPct = $bPagu > 0 ? round(($bSerap / $bPagu) * 100, 1) : 0.0;
            $bProgresPct = $bKegs->isNotEmpty() ? round((float) $bKegs->avg('progres'), 1) : 0.0;

            $kegRows = [];
            foreach ($bProgs as $p) {
                foreach ($p->kegiatans as $k) {
                    $kPagu = (int) $k->bantuan_nphd;
                    $kSerap = (int) $k->realisasi_serap;
                    $kSerapPct = $kPagu > 0 ? round(($kSerap / $kPagu) * 100, 1) : 0.0;
                    $row = [
                        'id' => $k->id,
                        'bidang_kode' => $b->kode,
                        'bidang_nama' => $b->nama,
                        'program_kode' => $p->kode,
                        'program_nama' => $p->nama_program,
                        'nama_kegiatan' => $k->nama_kegiatan,
                        'waktu' => $k->waktu ?: 'Belum Tersedia',
                        'lokasi' => $k->lokasi ?: 'Belum Tersedia',
                        'wilayah' => $k->wilayah ?: 'Belum Tersedia',
                        'target_peserta' => $k->peserta ?: 'Belum Tersedia',
                        'capaian_peserta' => (int) $k->capaian_peserta,
                        'pagu' => $kPagu,
                        'realisasi' => $kSerap,
                        'sisa' => max(0, $kPagu - $kSerap),
                        'serapan_persen' => $kSerapPct,
                        'progres' => (int) $k->progres,
                        'output' => trim((string) $k->output) !== '' ? $k->output : 'Belum Tersedia',
                        'outcome' => trim((string) $k->outcome) !== '' ? $k->outcome : 'Belum Tersedia',
                        'status' => $k->status ?: $p->status,
                        'dokumentasi_url' => $k->dokumentasi_url,
                    ];
                    $kegRows[] = $row;
                    $allKegFlat[] = $row;
                }
            }

            $bidangDetails[] = [
                'kode' => $b->kode,
                'nama' => $b->nama,
                'waka_bidang' => $b->waka_bidang ?: 'Belum Tersedia',
                'penanggung_jawab' => $b->penanggung_jawab ?: 'Belum Tersedia',
                'program_count' => $bProgs->count(),
                'kegiatan_count' => $bKegs->count(),
                'pagu' => $bPagu,
                'realisasi' => $bSerap,
                'sisa' => max(0, $bPagu - $bSerap),
                'serapan_persen' => $bSerapPct,
                'progres_persen' => $bProgresPct,
                'output_filled' => $bKegs->filter(fn ($k) => trim((string) $k->output) !== '')->count(),
                'outcome_filled' => $bKegs->filter(fn ($k) => trim((string) $k->outcome) !== '')->count(),
                'kendala' => $bIssues->pluck('kendala')->values()->all(),
                'kegiatans' => $kegRows,
            ];
        }

        $terlaksana = collect($allKegFlat)->filter(fn ($k) => in_array($k['status'], ['Selesai', 'Berjalan'], true) || $k['progres'] > 0)->count();
        $belumTerlaksana = max(0, count($allKegFlat) - $terlaksana);

        $sortedByProgres = collect($allKegFlat)->sortByDesc('progres')->values();
        $activeBudgetBidangs = collect($bidangDetails)->where('pagu', '>', 0)->sortByDesc('serapan_persen')->values();

        return [
            ...$base,
            'dashboard_summary' => [
                'total_program' => $base['total_program'],
                'total_kegiatan' => $base['total_kegiatan'],
                'total_pagu' => $base['anggaran_pagu'],
                'total_realisasi' => $base['anggaran_serapan'],
                'total_sisa' => $base['anggaran_sisa'],
                'serapan_persen' => $base['serapan_persen'],
                'capaian_kinerja_persen' => $base['progres_fisik_persen'],
                'kegiatan_terlaksana' => $terlaksana,
                'kegiatan_belum_terlaksana' => $belumTerlaksana,
                'kegiatan_dengan_kendala' => ($base['problem_analysis']['detected_count'] ?? 0) + ($base['koordinasi']['terbuka'] ?? 0),
            ],
            'bidang_details' => $bidangDetails,
            'highlights' => [
                'kegiatan_tertinggi' => $sortedByProgres->take(3)->all(),
                'kegiatan_terendah' => $sortedByProgres->reverse()->take(3)->values()->all(),
                'bidang_serapan_tertinggi' => $activeBudgetBidangs->first(),
                'bidang_serapan_terendah' => $activeBudgetBidangs->last(),
            ],
        ];
    }

    /**
     * Generate a full draft MonevFinalReport (AI/LLM or deterministic MEAL engine).
     *
     * @param  array<string, mixed>  $customOptions
     */
    public function generateReport(
        ?Periode $periode,
        int $tahun,
        ?int $userId = null,
        ?string $focusNote = null,
        array $customOptions = [],
    ): MonevFinalReport {
        $snapshot = $this->buildSnapshot($periode, $tahun);
        [$provider, $sections] = $this->synthesizeFull($snapshot, $periode, $focusNote);

        return MonevFinalReport::create([
            'periode_id' => $periode?->id,
            'tahun' => $tahun,
            'judul' => $customOptions['judul'] ?? 'LAPORAN MONITORING DAN EVALUASI',
            'subjudul' => $customOptions['subjudul'] ?? 'Evaluasi Capaian Kinerja, Pelaksanaan Program, dan Realisasi Anggaran',
            'instansi' => $customOptions['instansi'] ?? 'KWARTIR DAERAH GERAKAN PRAMUKA JAWA BARAT',
            'nomor_dokumen' => $customOptions['nomor_dokumen'] ?? null,
            'kota' => $customOptions['kota'] ?? 'Bandung',
            'tanggal_terbit' => $customOptions['tanggal_terbit'] ?? now()->timezone('Asia/Jakarta')->translatedFormat('d F Y'),
            'penandatangan_nama' => $customOptions['penandatangan_nama'] ?? null,
            'penandatangan_jabatan' => $customOptions['penandatangan_jabatan'] ?? 'Ketua Kwartir Daerah Gerakan Pramuka Jawa Barat',
            'ai_provider' => $provider,
            'focus_note' => $focusNote,
            'raw_snapshot' => $snapshot,
            'kata_pengantar' => $sections['kata_pengantar'],
            'executive_summary' => $sections['executive_summary'],
            'bab1_pendahuluan' => $sections['bab1_pendahuluan'],
            'bab2_gambaran_umum' => $sections['bab2_gambaran_umum'],
            'bab3_capaian_kinerja' => $sections['bab3_capaian_kinerja'],
            'bab4_realisasi_anggaran' => $sections['bab4_realisasi_anggaran'],
            'bab5_rekapitulasi' => $sections['bab5_rekapitulasi'],
            'bab6_permasalahan' => $sections['bab6_permasalahan'],
            'bab7_kesimpulan' => $sections['bab7_kesimpulan'],
            'rekomendasi_items' => $sections['rekomendasi_items'],
            'sections_config' => self::DEFAULT_SECTIONS,
            'primary_color' => '#1B4332',
            'accent_color' => '#C59B27',
            'status' => 'draft',
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    /**
     * Regenerate a single chapter with optional user guidance without overwriting other chapters.
     */
    public function regenerateSection(MonevFinalReport $report, string $sectionKey, ?string $instruction = null): string
    {
        $periode = $report->periode_id ? Periode::with('renstra')->find($report->periode_id) : null;
        $snapshot = $this->buildSnapshot($periode, $report->tahun);

        $openaiKey = config('services.openai.key') ?: env('OPENAI_API_KEY');
        $geminiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');

        $prompt = "Anda adalah Senior MEAL Specialist & Government Reporting Consultant untuk Kwarda Gerakan Pramuka Jawa Barat.\n"
            . "Tuliskan ulang HANYA bagian '{$sectionKey}' untuk Laporan Monitoring dan Evaluasi Tahun {$report->tahun}.\n"
            . ($instruction ? "Arahan khusus pengguna: {$instruction}\n" : '')
            . "Aturan wajib: Gunakan HANYA angka dari snapshot JSON. Jangan mengarang angka. Tulis 'Belum Tersedia' jika data kosong. Bahasa Indonesia formal, administratif, dan analitis.\n"
            . 'Snapshot ringkas: ' . json_encode($this->compactSnapshotForPrompt($snapshot), JSON_UNESCAPED_UNICODE)
            . "\nBalas HANYA dalam JSON: {\"content\": \"...\"}";

        if ($openaiKey) {
            try {
                $res = Http::withToken($openaiKey)->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Balas JSON valid dengan key content (string).'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                if ($res->successful()) {
                    $decoded = json_decode((string) $res->json('choices.0.message.content'), true);
                    if (! empty($decoded['content']) && is_string($decoded['content'])) {
                        return $decoded['content'];
                    }
                }
            } catch (\Throwable) {
            }
        }

        if ($geminiKey) {
            try {
                $res = Http::timeout(30)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$geminiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
                if ($res->successful()) {
                    $decoded = json_decode((string) $res->json('candidates.0.content.parts.0.text'), true);
                    if (! empty($decoded['content']) && is_string($decoded['content'])) {
                        return $decoded['content'];
                    }
                }
            } catch (\Throwable) {
            }
        }

        $fallback = $this->buildStructuredMealReport($snapshot, $periode, $instruction ?: $report->focus_note);

        return (string) ($fallback[$sectionKey] ?? $report->{$sectionKey} ?? '');
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function synthesizeFull(array $snapshot, ?Periode $periode, ?string $focusNote): array
    {
        $openaiKey = config('services.openai.key') ?: env('OPENAI_API_KEY');
        $geminiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');

        $compact = $this->compactSnapshotForPrompt($snapshot);
        $visi = $periode?->renstra?->visi ?? 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa';
        $focus = $focusNote ? "Arahan khusus pengelola: {$focusNote}." : '';

        $prompt = <<<PROMPT
Bertindaklah sebagai Senior MEAL Specialist & Government Reporting Consultant untuk Kwartir Daerah Gerakan Pramuka Jawa Barat (Visi: {$visi}). {$focus}
ATURAN WAJIB: Gunakan HANYA angka dan nama dari Snapshot JSON. Jangan mengarang angka, target, atau program fiktif. Tandai data kosong sebagai "Belum Tersedia". Bedakan Persentase Serapan Anggaran = (Realisasi/Pagu)*100% dan Progres Fisik (%).

Snapshot JSON:
{$compact}

Hasilkan JSON valid dengan key persis berikut (bahasa Indonesia formal, analitis, multi-paragraf tiap bab):
- kata_pengantar (string)
- executive_summary (string)
- bab1_pendahuluan (string, mencakup latar belakang, maksud/tujuan, ruang lingkup, metodologi & kerangka pengukuran kinerja)
- bab2_gambaran_umum (string, mencakup profil, 13 bidang, distribusi program, sebaran lokasi, & alokasi anggaran)
- bab3_capaian_kinerja (string, analisis capaian kinerja komparatif antar 13 bidang, output, outcome, & kendala)
- bab4_realisasi_anggaran (string, analisis pagu, realisasi, serapan %, sisa, deviasi, & hubungan serapan vs kinerja)
- bab5_rekapitulasi (string, ringkasan terintegrasi kinerja, anggaran, capaian tertinggi & terendah)
- bab6_permasalahan (string, pengelompokan temuan strategis, manajerial, operasional, administratif, & keuangan)
- bab7_kesimpulan (string, kesimpulan menyeluruh menjawab capaian kinerja, serapan, bidang unggulan, kesenjangan, & faktor penghambat)
- rekomendasi_items (array berisi 5-7 objek dengan key: nomor, temuan, rekomendasi, tindak_lanjut, pj, prioritas, target_waktu)
PROMPT;

        $requiredKeys = [
            'kata_pengantar', 'executive_summary', 'bab1_pendahuluan', 'bab2_gambaran_umum',
            'bab3_capaian_kinerja', 'bab4_realisasi_anggaran', 'bab5_rekapitulasi',
            'bab6_permasalahan', 'bab7_kesimpulan',
        ];

        if ($openaiKey) {
            try {
                $res = Http::withToken($openaiKey)->timeout(45)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Anda menyusun Laporan Monitoring dan Evaluasi Kwarda Jawa Barat dalam JSON valid bahasa Indonesia.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                if ($res->successful()) {
                    $decoded = json_decode((string) $res->json('choices.0.message.content'), true);
                    if ($this->isValidFullPayload($decoded, $requiredKeys)) {
                        return ['openai', $decoded];
                    }
                }
            } catch (\Throwable) {
            }
        }

        if ($geminiKey) {
            try {
                $res = Http::timeout(45)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$geminiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
                if ($res->successful()) {
                    $decoded = json_decode((string) $res->json('candidates.0.content.parts.0.text'), true);
                    if ($this->isValidFullPayload($decoded, $requiredKeys)) {
                        return ['gemini', $decoded];
                    }
                }
            } catch (\Throwable) {
            }
        }

        return ['structured_engine', $this->buildStructuredMealReport($snapshot, $periode, $focusNote)];
    }

    private function isValidFullPayload(mixed $decoded, array $requiredKeys): bool
    {
        if (! is_array($decoded)) {
            return false;
        }
        foreach ($requiredKeys as $k) {
            if (empty($decoded[$k]) || ! is_string($decoded[$k])) {
                return false;
            }
        }
        if (! isset($decoded['rekomendasi_items']) || ! is_array($decoded['rekomendasi_items'])) {
            return false;
        }

        return true;
    }

    private function compactSnapshotForPrompt(array $snapshot): string
    {
        $compact = [
            'tahun' => $snapshot['tahun'],
            'periode_nama' => $snapshot['periode_nama'],
            'dashboard_summary' => $snapshot['dashboard_summary'],
            'bidang_breakdown' => $snapshot['bidang_breakdown'],
            'output_outcome' => [
                'output_pct' => $snapshot['output_outcome']['output_pct'] ?? 0,
                'outcome_pct' => $snapshot['output_outcome']['outcome_pct'] ?? 0,
                'dokumentasi_pct' => $snapshot['output_outcome']['dokumentasi_pct'] ?? 0,
            ],
            'renstra_alignment' => $snapshot['renstra_alignment'] ?? [],
            'problem_analysis' => $snapshot['problem_analysis'] ?? [],
            'koordinasi' => $snapshot['koordinasi'] ?? [],
            'highlights' => $snapshot['highlights'] ?? [],
        ];

        return (string) json_encode($compact, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Deterministic MEAL synthesis grounded 100% in verified database figures.
     *
     * @param  array<string, mixed>  $s
     * @return array<string, mixed>
     */
    private function buildStructuredMealReport(array $s, ?Periode $periode, ?string $focusNote): array
    {
        $tahun = $s['tahun'];
        $ds = $s['dashboard_summary'];
        $paguFmt = 'Rp ' . number_format($ds['total_pagu'], 0, ',', '.');
        $serapFmt = 'Rp ' . number_format($ds['total_realisasi'], 0, ',', '.');
        $sisaFmt = 'Rp ' . number_format($ds['total_sisa'], 0, ',', '.');
        $visi = $periode?->renstra?->visi ?? 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa';

        $outPct = $s['output_outcome']['output_pct'] ?? 0;
        $outcomePct = $s['output_outcome']['outcome_pct'] ?? 0;
        $dokPct = $s['output_outcome']['dokumentasi_pct'] ?? 0;
        $deviasi = $s['deviasi_keuangan_vs_fisik'] ?? 0;
        $ssTerpetakan = $s['renstra_alignment']['sasaran_terpetakan'] ?? 0;
        $ssTotal = $s['renstra_alignment']['total_sasaran'] ?? 5;
        $topBidang = $s['frequency_analysis']['by_bidang'][0]['nama'] ?? 'Belum Tersedia';
        $topBidangCount = $s['frequency_analysis']['by_bidang'][0]['kegiatan_count'] ?? 0;

        $highBidang = $s['highlights']['bidang_serapan_tertinggi'] ?? null;
        $lowBidang = $s['highlights']['bidang_serapan_terendah'] ?? null;
        $highBidangText = $highBidang ? "{$highBidang['nama']} ({$highBidang['serapan_persen']}%)" : 'Belum Tersedia';
        $lowBidangText = $lowBidang ? "{$lowBidang['nama']} ({$lowBidang['serapan_persen']}%)" : 'Belum Tersedia';

        $focusLine = $focusNote ? "Arahan Fokus Evaluasi: {$focusNote}.\n\n" : '';

        return [
            'kata_pengantar' => "Puji syukur kehadirat Tuhan Yang Maha Esa, Laporan Monitoring dan Evaluasi (Monev) Kwartir Daerah Gerakan Pramuka Jawa Barat Tahun Anggaran {$tahun} dapat disusun sebagai instrumen akuntabilitas kinerja program dan realisasi anggaran organisasi.\n\nLaporan ini mengintegrasikan data perencanaan, pelaksanaan kegiatan pada {$s['total_bidang']} bidang/unit pelaksana, pencapaian output dan outcome, serta realisasi serapan hibah NPHD dalam satu dokumen evaluasi yang terukur dan dapat ditelusuri.",

            'executive_summary' => $focusLine
                . "Pada Tahun Anggaran {$tahun} ({$s['periode_nama']}), Kwartir Daerah Gerakan Pramuka Jawa Barat mengelola {$ds['total_program']} program kerja dan {$ds['total_kegiatan']} rincian kegiatan dengan total pagu anggaran sebesar {$paguFmt}.\n\n"
                . "Hingga periode pemantauan ini, realisasi penyerapan anggaran tercatat sebesar {$serapFmt} ({$ds['serapan_persen']}%) dengan saldo sisa anggaran {$sisaFmt}. Sementara itu, rata-rata capaian progres fisik pelaksanaan kegiatan berada pada {$ds['capaian_kinerja_persen']}%, dengan {$ds['kegiatan_terlaksana']} kegiatan telah berjalan/selesai dan {$ds['kegiatan_belum_terlaksana']} kegiatan belum terlaksana.\n\n"
                . "Dari sisi kualitas dampak dan bukti dukung, kelengkapan isian Output tercatat {$outPct}%, Outcome {$outcomePct}%, dan Dokumentasi {$dokPct}%. Seluruh program telah dipetakan ke {$ssTerpetakan} dari {$ssTotal} Sasaran Strategis Renstra (\"{$visi}\").",

            'bab1_pendahuluan' => "1.1 Latar Belakang\nPengelolaan program kerja dan anggaran hibah NPHD di lingkungan Kwarda Jawa Barat menuntut tata kelola yang transparan, akuntabel, dan berbasis bukti. Monitoring dan evaluasi terintegrasi diperlukan untuk memastikan setiap program bidang berjalan selaras dengan Renstra Masa Bakti 2025–2030.\n\n"
                . "1.2 Maksud dan Tujuan\nMenilai tingkat ketercapaian target program/kegiatan, mengukur efektivitas serapan anggaran terhadap pagu, mengidentifikasi kendala operasional, serta merumuskan rekomendasi tindak lanjut bagi pimpinan.\n\n"
                . "1.3 Ruang Lingkup Evaluasi\nMencakup {$s['total_bidang']} bidang/unit pelaksana, {$ds['total_program']} program kerja, dan {$ds['total_kegiatan']} rincian kegiatan pada Tahun Anggaran {$tahun}.\n\n"
                . "1.4 Kerangka Pengukuran Kinerja\nEvaluasi memisahkan secara ketat indikator keuangan (Persentase Serapan = Realisasi Anggaran / Pagu × 100%) dan indikator fisik (Capaian Kinerja = Realisasi / Target × 100%), serta mengaitkannya dengan Output, Outcome, dan 5 Sasaran Strategis Renstra.",

            'bab2_gambaran_umum' => "Kwartir Daerah Gerakan Pramuka Jawa Barat menaungi 27 Kwartir Cabang Kabupaten/Kota dengan struktur pelaksana terdiri atas {$s['total_bidang']} bidang/unit kerja sesuai tata kelola organisasi.\n\n"
                . "Pada Tahun Anggaran {$tahun}, terdapat {$s['bidang_dengan_program']} bidang/unit yang memiliki program aktif dengan total {$ds['total_program']} program dan {$ds['total_kegiatan']} kegiatan. Frekuensi kegiatan terbanyak berada pada {$topBidang} ({$topBidangCount} kegiatan). Total alokasi pagu anggaran tercatat sebesar {$paguFmt}.",

            'bab3_capaian_kinerja' => "Secara agregat, rata-rata capaian progres fisik pelaksanaan kegiatan mencapai {$ds['capaian_kinerja_persen']}%. Sebanyak {$ds['kegiatan_terlaksana']} kegiatan berstatus Berjalan/Selesai dan {$ds['kegiatan_belum_terlaksana']} kegiatan belum terlaksana.\n\n"
                . "Kelengkapan pelaporan substansi menunjukkan Output terisi sebesar {$outPct}%, Outcome sebesar {$outcomePct}%, dan bukti dokumentasi sebesar {$dokPct}%. Rincian capaian per 13 Bidang disajikan secara terstruktur pada tabel rekapitulasi kinerja bidang pada laporan ini.\n\n"
                . "Implikasi manajerial: bidang dengan progres fisik tinggi namun Output/Outcome masih kosong perlu segera melengkapi narasi hasil dan dampak agar kontribusinya terhadap IKU Renstra tercatat secara sahih.",

            'bab4_realisasi_anggaran' => "Total Pagu Anggaran TA {$tahun} adalah {$paguFmt}, dengan Realisasi Serapan sebesar {$serapFmt} ({$ds['serapan_persen']}%) dan Sisa Anggaran sebesar {$sisaFmt}.\n\n"
                . "Berdasarkan data bidang berpagu aktif, persentase serapan tertinggi tercatat pada {$highBidangText}, sedangkan serapan terendah tercatat pada {$lowBidangText}. Deviasi antara persentase serapan keuangan ({$ds['serapan_persen']}%) dan progres fisik ({$ds['capaian_kinerja_persen']}%) sebesar {$deviasi} poin persentase.\n\n"
                . "Interpretasi MEAL: serapan anggaran yang tinggi belum tentu mencerminkan efektivitas penuh apabila tidak diimbangi dengan ketuntasan output fisik dan bukti dokumentasi; sebaliknya, progres fisik yang sudah berjalan dengan serapan rendah mengindikasikan perlunya percepatan pertanggungjawaban administrasi keuangan.",

            'bab5_rekapitulasi' => "Rekapitulasi terintegrasi menyandingkan seluruh {$s['total_bidang']} bidang pelaksana pada dimensi Program, Kegiatan, Pagu, Realisasi, Persentase Serapan, Progres Fisik, serta kelengkapan Output/Outcome. Ringkasan eksekutif dashboard menunjukkan {$ds['total_program']} program, {$ds['total_kegiatan']} kegiatan, serapan {$ds['serapan_persen']}%, dan capaian fisik {$ds['capaian_kinerja_persen']}%. Seluruh angka bersumber langsung dari basis data RENBANG tanpa estimasi fiktif.",

            'bab6_permasalahan' => "Berdasarkan deteksi sistem dan catatan modul Koordinasi & Tindak Lanjut, tercatat {$ds['kegiatan_dengan_kendala']} temuan/kendala aktif ({$s['koordinasi']['terbuka']} kendala koordinasi terbuka, {$s['koordinasi']['dalam_proses']} dalam proses, dan {$s['problem_analysis']['detected_count']} temuan deviasi/kelengkapan data).\n\n"
                . "Pengelompokan Temuan:\n"
                . "• Temuan Strategis: Penyelarasan program ke {$ssTerpetakan}/{$ssTotal} Sasaran Strategis Renstra perlu dijaga agar tidak ada sasaran yang tertinggal.\n"
                . "• Temuan Manajerial: Perlu kedisiplinan pembaruan laporan berkala dari masing-masing bidang pasca-ACC.\n"
                . "• Temuan Operasional: Kegiatan berstatus berjalan/selesai yang belum melampirkan dokumentasi ({$dokPct}% terunggah).\n"
                . "• Temuan Administratif & Keuangan: Deviasi antara progres fisik dan serapan keuangan sebesar {$deviasi} poin persentase.",

            'bab7_kesimpulan' => "Kesimpulan Evaluasi TA {$tahun}:\n"
                . "1. Capaian kinerja fisik rata-rata berada pada {$ds['capaian_kinerja_persen']}% dengan {$ds['kegiatan_terlaksana']} dari {$ds['total_kegiatan']} kegiatan telah berjalan/selesai.\n"
                . "2. Realisasi serapan anggaran mencapai {$serapFmt} ({$ds['serapan_persen']}%) dari total pagu {$paguFmt}, menyisakan {$sisaFmt}.\n"
                . "3. Bidang dengan serapan tertinggi adalah {$highBidangText}, sedangkan perhatian khusus diperlukan pada {$lowBidangText} serta pengisian Output ({$outPct}%) dan Outcome ({$outcomePct}%).\n"
                . "4. Kesenjangan utama terletak pada sinkronisasi waktu antara pelaksanaan fisik di lapangan, penyelesaian SPJ keuangan, dan kelengkapan pelaporan pada sistem.",

            'rekomendasi_items' => [
                [
                    'nomor' => 1,
                    'temuan' => "Kelengkapan Output ({$outPct}%) dan Outcome ({$outcomePct}%) belum mencapai 100%",
                    'rekomendasi' => 'Wajibkan setiap bidang melengkapi Output, Outcome, dan bukti dokumentasi pada form Isi Laporan pasca-kegiatan.',
                    'tindak_lanjut' => 'Verifikasi kelengkapan laporan bidang setiap akhir bulan oleh Tim Renbang/Operator.',
                    'pj' => 'Bidang RENBANG & 13 Bidang',
                    'prioritas' => 'Tinggi',
                    'target_waktu' => 'Triwulan berjalan',
                ],
                [
                    'nomor' => 2,
                    'temuan' => "Deviasi serapan keuangan ({$ds['serapan_persen']}%) vs progres fisik ({$ds['capaian_kinerja_persen']}%) sebesar {$deviasi} poin",
                    'rekomendasi' => 'Sinkronkan jadwal pelaksanaan kegiatan dengan percepatan penyelesaian administrasi/SPJ hibah NPHD.',
                    'tindak_lanjut' => 'Rekonsiliasi rutin antara Bidang Pelaksana, Bendahara/Keuangan, dan RENBANG.',
                    'pj' => 'Sekretariat/Keuangan & Bidang',
                    'prioritas' => 'Tinggi',
                    'target_waktu' => 'Bulanan',
                ],
                [
                    'nomor' => 3,
                    'temuan' => "Terdapat {$s['koordinasi']['terbuka']} kendala koordinasi berstatus terbuka",
                    'rekomendasi' => 'Lakukan rapat tindak lanjut terfokus untuk menyelesaikan hambatan lintas bidang.',
                    'tindak_lanjut' => 'Tetapkan PIC dan batas waktu penyelesaian pada modul Koordinasi RENBANG.',
                    'pj' => 'Waka Bidang Terkait & RENBANG',
                    'prioritas' => 'Sedang',
                    'target_waktu' => 'Sebelum Rakerda / Semesteran',
                ],
                [
                    'nomor' => 4,
                    'temuan' => "Penyelarasan Sasaran Strategis Renstra ({$ssTerpetakan}/{$ssTotal} terpetakan)",
                    'rekomendasi' => 'Gunakan hasil capaian tahun berjalan sebagai baseline penyesuaian Renja tahun berikutnya.',
                    'tindak_lanjut' => 'Arahkan pengajuan Renja tahun depan pada sasaran strategis yang masih memiliki kesenjangan.',
                    'pj' => 'Super Admin & Tim RENBANG',
                    'prioritas' => 'Strategis',
                    'target_waktu' => 'Penyusunan Renja Berikutnya',
                ],
            ],
        ];
    }
}
