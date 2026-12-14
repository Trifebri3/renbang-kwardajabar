<?php

namespace App\Services;

use App\Models\Periode;
use App\Models\RencanaKegiatan;
use App\Models\RencanaProgram;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperatorRealisasiExcelService
{
    /**
     * @var list<string>
     */
    private const HEADERS = [
        'id_kegiatan',
        'tahun',
        'kode_bidang',
        'nama_bidang',
        'nama_program',
        'nama_kegiatan',
        'bantuan_nphd',
        'target_peserta',
        'realisasi_serap',
        'progres',
        'capaian_peserta',
        'status',
    ];

    public function downloadTemplate(Periode $periode, int $tahun, ?int $bidangId = null): StreamedResponse
    {
        return $this->buildWorkbook($periode, $tahun, $bidangId, true);
    }

    public function exportExcel(Periode $periode, int $tahun, ?int $bidangId = null): StreamedResponse
    {
        return $this->buildWorkbook($periode, $tahun, $bidangId, false);
    }

    private function buildWorkbook(Periode $periode, int $tahun, ?int $bidangId, bool $isTemplate): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Realisasi NPHD');

        $headers = $isTemplate
            ? self::HEADERS
            : [...self::HEADERS, 'serapan_persen'];

        $sheet->fromArray($headers, null, 'A1');
        $lastCol = $isTemplate ? 'L' : 'M';
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A1:{$lastCol}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('3B0764');

        $programs = RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->where('periode_id', $periode->id)
            ->where('tahun', $tahun)
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->orderBy('id')
            ->get();

        $rowNum = 2;
        foreach ($programs as $prog) {
            foreach ($prog->kegiatans as $keg) {
                $pagu = (int) $keg->bantuan_nphd;
                $serap = (int) $keg->realisasi_serap;
                $serapPct = $pagu > 0 ? round(($serap / $pagu) * 100, 1) : 0.0;

                $row = [
                    $keg->id,
                    $prog->tahun,
                    $prog->bidang?->kode ?? '-',
                    $prog->bidang?->nama ?? '-',
                    $prog->nama_program,
                    $keg->nama_kegiatan,
                    $pagu,
                    $keg->peserta ?? '-',
                    $serap,
                    (int) $keg->progres,
                    (int) $keg->capaian_peserta,
                    $keg->status,
                ];

                if (! $isTemplate) {
                    $row[] = $serapPct;
                }

                $sheet->fromArray($row, null, "A{$rowNum}");
                $rowNum++;
            }
        }

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Panduan Pengisian
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan Pengisian');
        $guide->fromArray([
            ['PANDUAN PENGISIAN REALISASI NPHD (OPERATOR RENBANG)'],
            ['Periode', $periode->nama],
            ['Tahun Anggaran', $tahun],
            [''],
            ['Kolom yang Diisi Operator:', 'Keterangan'],
            ['realisasi_serap', 'Nominal anggaran NPHD yang sudah terserap (angka rupiah tanpa titik/koma, misal: 50000000)'],
            ['progres', 'Persentase progres pelaksanaan kegiatan (angka bulat 0 sampai 100)'],
            ['capaian_peserta', 'Jumlah peserta terealisasi / hadir (angka bulat, misal: 120)'],
            ['status', 'Pilih salah satu: Ditetapkan | Berjalan | Selesai (kosongkan untuk otomatis dari progres)'],
            [''],
            ['Catatan:', 'Anda dapat mengisi sebagian baris atau seluruh bidang sekaligus. Jangan mengubah kolom id_kegiatan.'],
        ], null, 'A1');
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->getStyle('A5:B5')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setAutoSize(true);
        $guide->getColumnDimension('B')->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        $prefix = $isTemplate ? 'template-realisasi-nphd' : 'export-realisasi-nphd';
        $fileName = "{$prefix}-{$tahun}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{updated: int, skipped: int}
     */
    public function importExcel(UploadedFile $file, Periode $periode): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return ['updated' => 0, 'skipped' => 0];
        }

        $rawHeaders = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            $rows[0],
        );
        $headerIndex = array_flip($rawHeaders);

        $updated = 0;
        $skipped = 0;
        $affectedProgramIds = [];

        DB::transaction(function () use ($rows, $headerIndex, $periode, &$updated, &$skipped, &$affectedProgramIds): void {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $get = function (string $key) use ($row, $headerIndex): string {
                    if (! isset($headerIndex[$key])) {
                        return '';
                    }

                    return trim((string) ($row[$headerIndex[$key]] ?? ''));
                };

                $idRaw = $get('id_kegiatan');
                $kegiatan = null;

                if ($idRaw !== '' && is_numeric($idRaw)) {
                    $kegiatan = RencanaKegiatan::query()
                        ->whereHas('program', fn ($q) => $q->where('periode_id', $periode->id))
                        ->find((int) $idRaw);
                }

                if (! $kegiatan) {
                    $tahun = (int) $get('tahun');
                    $kodeBidang = strtoupper($get('kode_bidang'));
                    $namaKegiatan = $get('nama_kegiatan');

                    if ($tahun > 0 && $kodeBidang !== '' && $namaKegiatan !== '') {
                        $kegiatan = RencanaKegiatan::query()
                            ->where('nama_kegiatan', $namaKegiatan)
                            ->whereHas('program', fn ($q) => $q
                                ->where('periode_id', $periode->id)
                                ->where('tahun', $tahun)
                                ->whereHas('bidang', fn ($bq) => $bq->where('kode', $kodeBidang)))
                            ->first();
                    }
                }

                if (! $kegiatan) {
                    $skipped++;
                    continue;
                }

                $serapRaw = $get('realisasi_serap');
                $progresRaw = $get('progres');
                $pesertaRaw = $get('capaian_peserta');
                $statusRaw = $get('status');

                $serap = $serapRaw !== '' ? max(0, (int) preg_replace('/[^\d]/', '', $serapRaw)) : $kegiatan->realisasi_serap;
                $progres = $progresRaw !== '' ? max(0, min(100, (int) preg_replace('/[^\d]/', '', $progresRaw))) : $kegiatan->progres;
                $capaianPeserta = $pesertaRaw !== '' ? max(0, (int) preg_replace('/[^\d]/', '', $pesertaRaw)) : $kegiatan->capaian_peserta;

                $status = $this->resolveStatus($statusRaw, $progres, $serap);

                $kegiatan->update([
                    'realisasi_serap' => $serap,
                    'progres' => $progres,
                    'capaian_peserta' => $capaianPeserta,
                    'status' => $status,
                ]);

                $affectedProgramIds[$kegiatan->rencana_program_id] = true;
                $updated++;
            }

            foreach (array_keys($affectedProgramIds) as $programId) {
                $this->syncProgramStatus((int) $programId);
            }
        });

        return [
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    public function syncProgramStatus(int $programId): void
    {
        $program = RencanaProgram::query()->with('kegiatans')->find($programId);
        if (! $program || $program->kegiatans->isEmpty()) {
            return;
        }

        $kegiatans = $program->kegiatans;
        $allSelesai = $kegiatans->every(fn (RencanaKegiatan $k) => $k->status === 'Selesai' || $k->progres >= 100);
        $anyActive = $kegiatans->contains(fn (RencanaKegiatan $k) => $k->progres > 0 || $k->realisasi_serap > 0 || $k->status === 'Berjalan');

        $program->update([
            'status' => $allSelesai ? 'Selesai' : ($anyActive ? 'Berjalan' : 'Ditetapkan'),
        ]);
    }

    private function resolveStatus(string $statusRaw, int $progres, int $serap): string
    {
        $allowed = ['Ditetapkan', 'Berjalan', 'Selesai', 'Direncanakan'];
        foreach ($allowed as $valid) {
            if (strcasecmp($statusRaw, $valid) === 0) {
                return $valid;
            }
        }

        if ($progres >= 100) {
            return 'Selesai';
        }
        if ($progres > 0 || $serap > 0) {
            return 'Berjalan';
        }

        return 'Ditetapkan';
    }
}
