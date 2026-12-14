<?php

namespace App\Services;

use App\Models\KwarcabSubmission;
use App\Models\MonitoringKoordinasi;
use App\Models\RencanaProgram;
use Illuminate\Support\Collection;
use Symfony\Component\Process\Process;

class PythonAnalyticsService
{
    /**
     * @param  Collection<int, RencanaProgram>  $programs
     * @param  list<array<string, mixed>>  $trendByYear
     * @return array<string, mixed>
     */
    public function analyze(int $year, Collection $programs, array $trendByYear, ?int $kwarcabFormId = null): array
    {
        $programPayload = $programs->map(function (RencanaProgram $p): array {
            $kegiatans = $p->kegiatans;

            return [
                'kode' => $p->kode,
                'bidang_kode' => $p->bidang?->kode ?? '-',
                'bidang' => $p->bidang?->nama ?? '-',
                'nama_program' => $p->nama_program,
                'latar_belakang' => $p->latar_belakang ?? '',
                'pagu' => (int) $kegiatans->sum('bantuan_nphd'),
                'serapan' => (int) $kegiatans->sum('realisasi_serap'),
                'progres' => $kegiatans->isNotEmpty() ? (int) round($kegiatans->avg('progres')) : 0,
                'kegiatan_count' => $kegiatans->count(),
                'kegiatan_selesai' => $kegiatans->where('progres', '>=', 100)->count(),
                'wilayahs' => $kegiatans->pluck('wilayah')->filter()->unique()->values()->all(),
            ];
        })->values()->all();

        $koordinasiPayload = MonitoringKoordinasi::query()
            ->where('tahun', $year)
            ->get(['judul', 'kendala', 'tindak_lanjut', 'status'])
            ->map(fn (MonitoringKoordinasi $k) => [
                'judul' => $k->judul,
                'kendala' => $k->kendala,
                'tindak_lanjut' => $k->tindak_lanjut,
                'status' => $k->status,
            ])
            ->values()
            ->all();

        $kwarcabPayload = KwarcabSubmission::query()
            ->with('form:id,fields')
            ->where('tahun', $year)
            ->when($kwarcabFormId, fn ($q) => $q->where('kwarcab_form_id', $kwarcabFormId))
            ->get(['id', 'kwarcab_form_id', 'kwarcab_nama', 'anggaran_cabang', 'realisasi_cabang', 'progres_persen', 'answers'])
            ->map(function (KwarcabSubmission $s): array {
                $answers = is_array($s->answers) ? $s->answers : [];
                $fields = is_array($s->form?->fields) ? $s->form->fields : [];
                $kendalaKeys = collect($fields)
                    ->filter(fn ($f) => preg_match('/kendala|hambatan|tantangan|masalah|kesulitan|harapan|dukungan|saran/i', (string) ($f['label'] ?? '')))
                    ->pluck('id')
                    ->all();

                $kendalaTexts = collect($kendalaKeys)
                    ->map(fn ($key) => $answers[$key] ?? null)
                    ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                    ->implode(' ');

                if (! empty($answers['_catatan_realisasi']) && is_string($answers['_catatan_realisasi'])) {
                    $kendalaTexts = trim($kendalaTexts . ' ' . $answers['_catatan_realisasi']);
                }

                $flatTexts = collect($answers)
                    ->reject(fn ($v, $k) => str_starts_with((string) $k, '_'))
                    ->filter(fn ($v) => is_string($v) || is_numeric($v))
                    ->map(fn ($v) => (string) $v)
                    ->implode(' ');

                return [
                    'kwarcab_nama' => $s->kwarcab_nama,
                    'anggaran_cabang' => (int) $s->anggaran_cabang,
                    'realisasi_cabang' => (int) $s->realisasi_cabang,
                    'progres_persen' => (int) $s->progres_persen,
                    'kendala_teks' => $kendalaTexts,
                    'teks' => $flatTexts,
                ];
            })
            ->values()
            ->all();

        $inputJson = json_encode([
            'tahun' => $year,
            'programs' => $programPayload,
            'koordinasi' => $koordinasiPayload,
            'kwarcab_submissions' => $kwarcabPayload,
            'trend_by_year' => $trendByYear,
        ], JSON_UNESCAPED_UNICODE);

        $scriptPath = base_path('scripts/iopms_analytics.py');

        if (file_exists($scriptPath) && is_string($inputJson)) {
            foreach (['python3', 'python'] as $binary) {
                try {
                    $process = new Process([$binary, $scriptPath]);
                    $process->setInput($inputJson);
                    $process->setTimeout(10);
                    $process->run();

                    if ($process->isSuccessful()) {
                        $decoded = json_decode(trim($process->getOutput()), true);
                        if (is_array($decoded) && ! isset($decoded['error'])) {
                            return $decoded;
                        }
                    }
                } catch (\Throwable) {
                    // Try next binary
                }
            }
        }

        return [
            'engine' => 'php-fallback',
            'nlp_sentiment' => [
                'score' => 0,
                'label' => 'Netral / Stabil',
                'positif_count' => 0,
                'negatif_count' => 0,
                'kata_positif' => [],
                'kata_risiko' => [],
                'top_topics' => [],
                'penjelasan_mudah' => 'Mesin Python belum dijalankan pada lingkungan ini; menampilkan ringkasan standar.',
            ],
            'forecast' => [
                'metode' => 'Proyeksi Dasar',
                'target_tahun' => $year + 1,
                'prediksi_serapan_persen' => 0,
                'prediksi_progres_persen' => 0,
                'arah_tren' => 'Stabil',
                'penjelasan_mudah' => 'Proyeksi tahun berikutnya menunggu data historis dan runtime Python.',
            ],
            'efficiency_anomalies' => [
                'rata_efisiensi' => 0,
                'bidang_paling_efisien' => null,
                'anomali' => [],
                'penjelasan_mudah' => 'Belum ada anomali yang terdeteksi.',
            ],
            'systems_thinking' => [
                'program_serupa' => [],
                'causal_loops' => [],
                'penjelasan_mudah' => 'Analisis kemiripan program membutuhkan runtime Python.',
            ],
            'kwarcab_analytics' => [
                'total_kwarcab_melapor' => count($kwarcabPayload),
                'total_jawaban' => count($kwarcabPayload),
                'kendala_terbesar' => [],
                'nlp_sentiment' => [
                    'score' => 0,
                    'label' => 'Netral / Stabil',
                    'top_topics' => [],
                    'penjelasan_mudah' => 'Menunggu runtime Python untuk analisis sentimen Kwarcab.',
                ],
                'klaster_sinergi' => [],
                'penjelasan_mudah' => 'Menunggu runtime Python untuk analisis isian Kwarcab.',
            ],
        ];
    }
}
