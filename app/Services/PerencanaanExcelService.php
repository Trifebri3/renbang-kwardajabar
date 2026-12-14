<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerencanaanExcelService
{
    /**
     * @var list<string>
     */
    private const HEADERS = [
        'tahun',
        'kode_bidang',
        'nama_program',
        'sumber_dana',
        'status_program',
        'penanggung_jawab',
        'latar_belakang',
        'nama_kegiatan',
        'waktu',
        'lokasi',
        'wilayah',
        'peserta',
        'anggaran_usulan',
        'bantuan_nphd',
        'catatan_belanja',
        'status_kegiatan',
    ];

    public function downloadTemplate(Periode $periode): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Rencana & Belanja');

        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);

        $firstBidang = Bidang::query()
            ->where('periode_id', $periode->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        $sheet->fromArray([
            $periode->tahun_mulai,
            $firstBidang?->kode ?? 'RENBANG',
            'Contoh Program Kerja (Ubah atau Tambah Baris Baru)',
            'NPHD / Hibah Pemerintah',
            'Direncanakan',
            $firstBidang?->penanggung_jawab ?? '',
            'Latar belakang program (boleh dikosongkan)',
            'Contoh Kegiatan Pelaksanaan',
            'Mei',
            'Sekretariat Kwarda Jabar',
            'Kota Bandung',
            '150 Orang',
            50000000,
            50000000,
            'Rincian belanja NPHD: konsumsi, kit peserta, narasumber',
            'Direncanakan',
        ], null, 'A2');

        foreach (range('A', 'P') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Daftar Kode Bidang & Panduan Pengisian
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan & Daftar Bidang');
        $guide->fromArray(['PANDUAN PENGISIAN TEMPLATE EXCEL PERENCANAAN & BELANJA NPHD'], null, 'A1');
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->fromArray(['1. Anda boleh mengisi FULL (seluruh kolom) atau SEBAGIAN (minimal kolom tahun, kode_bidang, dan nama_program).'], null, 'A2');
        $guide->fromArray(['2. Jika beberapa kegiatan berada dalam 1 program yang sama, ulangi nama_program & kode_bidang yang sama pada baris berikutnya.'], null, 'A3');
        $guide->fromArray(['3. Angka anggaran boleh ditulis angka murni (misal 50000000). Kolom kosong otomatis bernilai 0 / Direncanakan.'], null, 'A4');

        $guide->fromArray(['KODE BIDANG', 'NAMA BIDANG', 'WAKA BIDANG', 'SEKRETARIS / PJ'], null, 'A6');
        $guide->getStyle('A6:D6')->getFont()->setBold(true);

        $bidangs = Bidang::query()
            ->where('periode_id', $periode->id)
            ->orderBy('id')
            ->get(['kode', 'nama', 'waka_bidang', 'penanggung_jawab']);

        $row = 7;
        foreach ($bidangs as $b) {
            $guide->fromArray([$b->kode, $b->nama, $b->waka_bidang, $b->penanggung_jawab], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'D') as $col) {
            $guide->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = "Template_Rencana_NPHD_{$periode->tahun_mulai}_{$periode->tahun_selesai}.xlsx";

        return $this->streamWorkbook($spreadsheet, $filename);
    }

    public function export(Periode $periode, ?int $tahun = null, ?int $bidangId = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Rencana & Belanja');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);

        $programs = RencanaProgram::query()
            ->with(['bidang:id,kode,nama', 'kegiatans'])
            ->where('periode_id', $periode->id)
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->orderBy('tahun')
            ->orderBy('id')
            ->get();

        $rowNum = 2;
        foreach ($programs as $prog) {
            if ($prog->kegiatans->isEmpty()) {
                $sheet->fromArray([
                    $prog->tahun,
                    $prog->bidang?->kode ?? '',
                    $prog->nama_program,
                    $prog->sumber_dana,
                    $prog->status,
                    $prog->penanggung_jawab ?? '',
                    $prog->latar_belakang ?? '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    0,
                    0,
                    '',
                    '',
                ], null, "A{$rowNum}");
                $rowNum++;
                continue;
            }

            foreach ($prog->kegiatans as $keg) {
                $sheet->fromArray([
                    $prog->tahun,
                    $prog->bidang?->kode ?? '',
                    $prog->nama_program,
                    $prog->sumber_dana,
                    $prog->status,
                    $prog->penanggung_jawab ?? '',
                    $prog->latar_belakang ?? '',
                    $keg->nama_kegiatan,
                    $keg->waktu ?? '',
                    $keg->lokasi ?? '',
                    $keg->wilayah ?? '',
                    $keg->peserta ?? '',
                    $keg->anggaran_usulan,
                    $keg->bantuan_nphd,
                    $keg->catatan_belanja ?? '',
                    $keg->status,
                ], null, "A{$rowNum}");
                $rowNum++;
            }
        }

        foreach (range('A', 'P') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $suffix = $tahun ? "_{$tahun}" : '_FULL';
        $filename = "Export_Rencana_NPHD_{$periode->tahun_mulai}_{$periode->tahun_selesai}{$suffix}.xlsx";

        return $this->streamWorkbook($spreadsheet, $filename);
    }

    /**
     * @return array{programs_created: int, kegiatans_created: int, skipped: int}
     */
    public function import(UploadedFile $file, Periode $periode, ?int $defaultTahun = null): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return ['programs_created' => 0, 'kegiatans_created' => 0, 'skipped' => 0];
        }

        $headerRow = array_map(
            fn ($h) => strtolower(str_replace([' ', '-'], '_', trim((string) $h))),
            $rows[0],
        );

        $bidangByCode = Bidang::query()
            ->where('periode_id', $periode->id)
            ->get()
            ->keyBy(fn (Bidang $b) => strtoupper($b->kode));

        $programsCreated = 0;
        $kegiatansCreated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $headerRow, $bidangByCode, $periode, $defaultTahun, &$programsCreated, &$kegiatansCreated, &$skipped): void {
            for ($i = 1; $i < count($rows); $i++) {
                $raw = $rows[$i];
                $assoc = [];
                foreach ($headerRow as $idx => $key) {
                    if ($key !== '') {
                        $assoc[$key] = isset($raw[$idx]) ? trim((string) $raw[$idx]) : '';
                    }
                }

                $namaProgram = $assoc['nama_program'] ?? '';
                $kodeBidang = strtoupper($assoc['kode_bidang'] ?? '');

                if ($namaProgram === '' || $kodeBidang === '' || ! $bidangByCode->has($kodeBidang)) {
                    $skipped++;
                    continue;
                }

                $bidang = $bidangByCode->get($kodeBidang);
                $tahun = (int) ($assoc['tahun'] ?: ($defaultTahun ?? $periode->tahun_mulai));
                if ($tahun < $periode->tahun_mulai || $tahun > $periode->tahun_selesai) {
                    $tahun = $periode->tahun_mulai;
                }

                $program = RencanaProgram::query()
                    ->where('periode_id', $periode->id)
                    ->where('bidang_id', $bidang->id)
                    ->where('tahun', $tahun)
                    ->where('nama_program', $namaProgram)
                    ->first();

                if (! $program) {
                    $seq = RencanaProgram::where('periode_id', $periode->id)
                        ->where('tahun', $tahun)
                        ->count() + 1;

                    $statusProgram = in_array($assoc['status_program'] ?? '', ['Direncanakan', 'Ditetapkan', 'Telah Dilaksanakan'], true)
                        ? $assoc['status_program']
                        : 'Direncanakan';

                    $program = RencanaProgram::create([
                        'periode_id' => $periode->id,
                        'bidang_id' => $bidang->id,
                        'tahun' => $tahun,
                        'kode' => sprintf('%s-%d-%02d', $bidang->kode, $tahun, $seq),
                        'nama_program' => $namaProgram,
                        'sumber_dana' => ($assoc['sumber_dana'] ?? '') !== '' ? $assoc['sumber_dana'] : 'NPHD / Hibah Pemerintah',
                        'status' => $statusProgram,
                        'penanggung_jawab' => ($assoc['penanggung_jawab'] ?? '') !== '' ? $assoc['penanggung_jawab'] : $bidang->penanggung_jawab,
                        'latar_belakang' => ($assoc['latar_belakang'] ?? '') !== '' ? $assoc['latar_belakang'] : null,
                    ]);
                    $programsCreated++;
                }

                $namaKegiatan = $assoc['nama_kegiatan'] ?? '';
                if ($namaKegiatan !== '') {
                    $statusKegiatan = in_array($assoc['status_kegiatan'] ?? '', ['Direncanakan', 'Ditetapkan', 'Selesai'], true)
                        ? $assoc['status_kegiatan']
                        : 'Direncanakan';

                    $program->kegiatans()->create([
                        'nama_kegiatan' => $namaKegiatan,
                        'waktu' => ($assoc['waktu'] ?? '') !== '' ? $assoc['waktu'] : null,
                        'lokasi' => ($assoc['lokasi'] ?? '') !== '' ? $assoc['lokasi'] : null,
                        'wilayah' => ($assoc['wilayah'] ?? '') !== '' ? $assoc['wilayah'] : null,
                        'peserta' => ($assoc['peserta'] ?? '') !== '' ? $assoc['peserta'] : null,
                        'anggaran_usulan' => $this->parseMoney($assoc['anggaran_usulan'] ?? '0'),
                        'bantuan_nphd' => $this->parseMoney($assoc['bantuan_nphd'] ?? '0'),
                        'catatan_belanja' => ($assoc['catatan_belanja'] ?? '') !== '' ? $assoc['catatan_belanja'] : null,
                        'status' => $statusKegiatan,
                    ]);
                    $kegiatansCreated++;
                }
            }
        });

        return [
            'programs_created' => $programsCreated,
            'kegiatans_created' => $kegiatansCreated,
            'skipped' => $skipped,
        ];
    }

    private function parseMoney(string $value): int
    {
        $digits = preg_replace('/[^\d]/', '', $value);

        return $digits !== '' ? (int) $digits : 0;
    }

    private function streamWorkbook(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
