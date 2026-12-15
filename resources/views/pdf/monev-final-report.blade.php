<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report->judul }} · TA {{ $report->tahun }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 22mm 20mm 22mm 22mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #1e293b;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .page-border-overlay {
            position: fixed;
            top: -15mm;
            left: -15mm;
            width: 200mm;
            height: 287mm;
            z-index: -1;
            opacity: 0.22;
        }
        .header-bar {
            position: fixed;
            top: -13mm;
            left: 0;
            right: 0;
            font-size: 7.5pt;
            color: #64748b;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            text-align: right;
        }
        .footer-bar {
            position: fixed;
            bottom: -13mm;
            left: 0;
            right: 0;
            font-size: 7.5pt;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 3px;
        }
        .cover-page {
            page-break-after: always;
            text-align: center;
            padding: 18mm 10mm;
            border: 3px solid {{ $report->primary_color ?: '#1B4332' }};
            min-height: 245mm;
            position: relative;
            background-color: #ffffff;
        }
        .cover-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            opacity: 0.16;
        }
        .cover-content { position: relative; z-index: 2; }
        .cover-banner {
            background: {{ $report->primary_color ?: '#1B4332' }};
            color: #ffffff;
            padding: 12px 16px;
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            border-bottom: 4px solid {{ $report->accent_color ?: '#C59B27' }};
            margin-bottom: 24px;
        }
        .cover-title {
            font-size: 22pt;
            font-weight: bold;
            color: {{ $report->primary_color ?: '#1B4332' }};
            margin: 18px 0 8px 0;
        }
        .cover-subtitle {
            font-size: 11.5pt;
            font-weight: bold;
            color: {{ $report->accent_color ?: '#C59B27' }};
            margin-bottom: 24px;
        }
        .cover-year {
            display: inline-block;
            border: 2px solid {{ $report->accent_color ?: '#C59B27' }};
            color: {{ $report->primary_color ?: '#1B4332' }};
            padding: 6px 22px;
            font-size: 12pt;
            font-weight: bold;
            margin: 16px 0 30px 0;
        }
        .section-break { page-break-before: always; }
        h1.bab-title {
            font-size: 13.5pt;
            color: {{ $report->primary_color ?: '#1B4332' }};
            border-bottom: 2.5px solid {{ $report->accent_color ?: '#C59B27' }};
            padding-bottom: 4px;
            margin-top: 0;
            margin-bottom: 10px;
        }
        h2.sub-title {
            font-size: 10.5pt;
            color: {{ $report->primary_color ?: '#1B4332' }};
            margin-top: 12px;
            margin-bottom: 5px;
        }
        .prose {
            white-space: pre-line;
            text-align: justify;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
            font-size: 8pt;
        }
        th {
            background: {{ $report->primary_color ?: '#1B4332' }};
            color: #ffffff;
            text-align: left;
            padding: 6px 7px;
            font-weight: bold;
            border: 1px solid {{ $report->primary_color ?: '#1B4332' }};
        }
        td {
            padding: 5px 7px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        tr:nth-child(even) td { background: #f8faf9; }
        .num { text-align: right; }
        .ctr { text-align: center; }
        .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 6px 0; }
        .kpi-card {
            background: #f4f7f5;
            border-left: 4px solid {{ $report->accent_color ?: '#C59B27' }};
            border-top: 1px solid #d1dbd5;
            border-right: 1px solid #d1dbd5;
            border-bottom: 1px solid #d1dbd5;
            padding: 7px 10px;
        }
        .kpi-label { font-size: 7.5pt; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 11pt; font-weight: bold; color: {{ $report->primary_color ?: '#1B4332' }}; margin-top: 2px; }
    </style>
</head>
<body>
    @if($borderBase64)
        <img src="{{ $borderBase64 }}" class="page-border-overlay" alt="Border" />
    @endif

    <div class="header-bar">
        {{ $report->judul }} · TA {{ $report->tahun }} · {{ $report->instansi }}
    </div>
    <div class="footer-bar">
        Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat · Status: {{ strtoupper($report->status) }}
    </div>

    {{-- COVER --}}
    @if(!empty($sections['show_cover']))
    <div class="cover-page">
        @if($coverBase64)
            <img src="{{ $coverBase64 }}" class="cover-bg" alt="Cover" />
        @endif
        <div class="cover-content">
            <div class="cover-banner">{{ $report->instansi }}</div>

            @if($logoBase64)
                <div style="margin: 18px 0;">
                    <img src="{{ $logoBase64 }}" style="width: 95px; height: auto;" alt="Logo Kwarda Jabar" />
                </div>
            @endif

            <div class="cover-title">{{ $report->judul }}</div>
            <div class="cover-subtitle">{{ $report->subjudul }}</div>
            <div class="cover-year">TAHUN ANGGARAN {{ $report->tahun }}</div>

            <table class="kpi-grid" style="margin-top: 26px; text-align: left;">
                <tr>
                    <td class="kpi-card">
                        <div class="kpi-label">Total Program / Kegiatan</div>
                        <div class="kpi-val">{{ $snapshot['dashboard_summary']['total_program'] ?? 0 }} Program · {{ $snapshot['dashboard_summary']['total_kegiatan'] ?? 0 }} Kegiatan</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-label">Total Pagu Anggaran</div>
                        <div class="kpi-val">Rp {{ number_format($snapshot['dashboard_summary']['total_pagu'] ?? 0, 0, ',', '.') }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="kpi-card">
                        <div class="kpi-label">Serapan Keuangan</div>
                        <div class="kpi-val">{{ $snapshot['dashboard_summary']['serapan_persen'] ?? 0 }}% (Rp {{ number_format($snapshot['dashboard_summary']['total_realisasi'] ?? 0, 0, ',', '.') }})</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-label">Rata-rata Capaian Kinerja Fisik</div>
                        <div class="kpi-val">{{ $snapshot['dashboard_summary']['capaian_kinerja_persen'] ?? 0 }}%</div>
                    </td>
                </tr>
            </table>

            <div style="margin-top: 40px; font-size: 9.5pt; font-weight: bold; color: {{ $report->primary_color ?: '#1B4332' }};">
                SEKRETARIAT KWARTIR DAERAH GERAKAN PRAMUKA JAWA BARAT<br/>
                {{ strtoupper($report->kota ?: 'Bandung') }} · {{ $report->tanggal_terbit ?: $report->tahun }}
            </div>
        </div>
    </div>
    @endif

    {{-- IDENTITAS DOKUMEN --}}
    @if(!empty($sections['show_identitas']))
    <h1 class="bab-title">IDENTITAS DOKUMEN</h1>
    <table>
        <tr><th style="width: 32%;">Komponen</th><th>Keterangan</th></tr>
        <tr><td>Judul Dokumen</td><td>{{ $report->judul }}</td></tr>
        <tr><td>Subjudul</td><td>{{ $report->subjudul }}</td></tr>
        <tr><td>Instansi</td><td>{{ $report->instansi }}</td></tr>
        <tr><td>Tahun Anggaran</td><td>{{ $report->tahun }} ({{ $snapshot['periode_nama'] ?? 'Masa Bakti 2025–2030' }})</td></tr>
        <tr><td>Nomor Dokumen</td><td>{{ $report->nomor_dokumen ?: 'Belum Tersedia' }}</td></tr>
        <tr><td>Tanggal &amp; Kota Terbit</td><td>{{ $report->kota ?: 'Bandung' }}, {{ $report->tanggal_terbit ?: date('d M Y') }}</td></tr>
        <tr><td>Penandatangan</td><td>{{ $report->penandatangan_nama ?: 'Belum Tersedia' }} ({{ $report->penandatangan_jabatan }})</td></tr>
        <tr><td>Status &amp; Sumber Analisis</td><td>{{ strtoupper($report->status) }} · Engine: {{ $report->ai_provider }}</td></tr>
    </table>
    @endif

    {{-- KATA PENGANTAR --}}
    @if(!empty($sections['show_kata_pengantar']))
    <div class="section-break"></div>
    <h1 class="bab-title">KATA PENGANTAR</h1>
    <div class="prose">{{ $report->kata_pengantar }}</div>
    @endif

    {{-- EXECUTIVE SUMMARY --}}
    @if(!empty($sections['show_exec_summary']))
    <h1 class="bab-title" style="margin-top: 16px;">EXECUTIVE SUMMARY</h1>
    <div class="prose">{{ $report->executive_summary }}</div>
    @endif

    {{-- DAFTAR ISI --}}
    @if(!empty($sections['show_toc']))
    <div class="section-break"></div>
    <h1 class="bab-title">DAFTAR ISI &amp; STRUKTUR LAPORAN</h1>
    <table>
        <tr><th>Bagian</th><th>Judul</th></tr>
        <tr><td>Bagian Awal</td><td>Cover, Identitas Dokumen, Kata Pengantar, Executive Summary</td></tr>
        <tr><td>BAB I</td><td>Pendahuluan (Latar Belakang, Tujuan, Ruang Lingkup, Metodologi &amp; Kerangka Kinerja)</td></tr>
        <tr><td>BAB II</td><td>Gambaran Umum Pelaksanaan Program (13 Bidang, Sebaran &amp; Alokasi Anggaran)</td></tr>
        <tr><td>BAB III</td><td>Analisis Capaian Kinerja (Evaluasi Rinci 13 Bidang, Output &amp; Outcome)</td></tr>
        <tr><td>BAB IV</td><td>Analisis Realisasi dan Serapan Anggaran</td></tr>
        <tr><td>BAB V</td><td>Rekapitulasi Terintegrasi Kinerja dan Anggaran</td></tr>
        <tr><td>BAB VI</td><td>Analisis Permasalahan dan Temuan Monitoring</td></tr>
        <tr><td>BAB VII</td><td>Kesimpulan dan Rekomendasi (Tabel Rekomendasi 7 Kolom)</td></tr>
        <tr><td>Bagian Akhir</td><td>Lampiran Rekapitulasi Data &amp; Daftar Kegiatan</td></tr>
    </table>
    @endif

    {{-- BAB I --}}
    @if(!empty($sections['show_bab1']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB I — PENDAHULUAN</h1>
    <div class="prose">{{ $report->bab1_pendahuluan }}</div>
    @endif

    {{-- BAB II --}}
    @if(!empty($sections['show_bab2']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB II — GAMBARAN UMUM PELAKSANAAN PROGRAM</h1>
    <div class="prose">{{ $report->bab2_gambaran_umum }}</div>
    @endif

    {{-- BAB III --}}
    @if(!empty($sections['show_bab3']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB III — ANALISIS CAPAIAN KINERJA (13 BIDANG)</h1>
    <div class="prose">{{ $report->bab3_capaian_kinerja }}</div>

    @foreach(($snapshot['bidang_details'] ?? []) as $bd)
        <h2 class="sub-title">{{ $bd['kode'] }} · {{ $bd['nama'] }} (Program: {{ $bd['program_count'] }} | Giat: {{ $bd['kegiatan_count'] }})</h2>
        @if(count($bd['kegiatans']) > 0)
        <table>
            <tr>
                <th>Program &amp; Kegiatan</th>
                <th class="num">Pagu (Rp)</th>
                <th class="num">Realisasi (Rp)</th>
                <th class="ctr">Serap %</th>
                <th class="ctr">Fisik %</th>
                <th>Output &amp; Outcome</th>
            </tr>
            @foreach($bd['kegiatans'] as $kg)
            <tr>
                <td><strong>{{ $kg['nama_kegiatan'] }}</strong><br/><span style="color:#64748b;">{{ $kg['program_nama'] }} · {{ $kg['wilayah'] }}</span></td>
                <td class="num">{{ number_format($kg['pagu'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($kg['realisasi'], 0, ',', '.') }}</td>
                <td class="ctr">{{ $kg['serapan_persen'] }}%</td>
                <td class="ctr">{{ $kg['progres'] }}%</td>
                <td><strong>Out:</strong> {{ $kg['output'] }}<br/><strong>Outcome:</strong> {{ $kg['outcome'] }}</td>
            </tr>
            @endforeach
        </table>
        @else
        <p style="font-size:8.5pt; color:#64748b;">Belum Tersedia kegiatan pada bidang ini untuk TA {{ $report->tahun }}.</p>
        @endif
    @endforeach
    @endif

    {{-- BAB IV --}}
    @if(!empty($sections['show_bab4']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB IV — ANALISIS REALISASI DAN SERAPAN ANGGARAN</h1>
    <div class="prose">{{ $report->bab4_realisasi_anggaran }}</div>
    <p style="font-size:8.5pt; background:#f4f7f5; padding:6px 10px; border-left:3px solid {{ $report->accent_color ?: '#C59B27' }};">
        <strong>Formula Perhitungan:</strong> Persentase Serapan Anggaran = (Realisasi Anggaran / Pagu Anggaran) &times; 100% &nbsp;|&nbsp;
        Persentase Capaian Kinerja = (Realisasi Indikator / Target Indikator) &times; 100%.
    </p>
    @endif

    {{-- BAB V --}}
    @if(!empty($sections['show_bab5']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB V — REKAPITULASI TERINTEGRASI KINERJA DAN ANGGARAN</h1>
    <div class="prose">{{ $report->bab5_rekapitulasi }}</div>
    <table>
        <tr>
            <th>Kode</th>
            <th>Nama Bidang / Unit</th>
            <th class="ctr">Prog</th>
            <th class="ctr">Giat</th>
            <th class="num">Pagu (Rp)</th>
            <th class="num">Realisasi (Rp)</th>
            <th class="ctr">Serap %</th>
            <th class="ctr">Fisik %</th>
            <th class="ctr">Out/Outcome</th>
        </tr>
        @foreach(($snapshot['bidang_details'] ?? []) as $bd)
        <tr>
            <td><strong>{{ $bd['kode'] }}</strong></td>
            <td>{{ $bd['nama'] }}</td>
            <td class="ctr">{{ $bd['program_count'] }}</td>
            <td class="ctr">{{ $bd['kegiatan_count'] }}</td>
            <td class="num">{{ number_format($bd['pagu'], 0, ',', '.') }}</td>
            <td class="num">{{ number_format($bd['realisasi'], 0, ',', '.') }}</td>
            <td class="ctr">{{ $bd['serapan_persen'] }}%</td>
            <td class="ctr">{{ $bd['progres_persen'] }}%</td>
            <td class="ctr">{{ $bd['output_filled'] }} / {{ $bd['outcome_filled'] }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- BAB VI --}}
    @if(!empty($sections['show_bab6']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB VI — ANALISIS PERMASALAHAN DAN TEMUAN MONITORING</h1>
    <div class="prose">{{ $report->bab6_permasalahan }}</div>
    @endif

    {{-- BAB VII --}}
    @if(!empty($sections['show_bab7']))
    <div class="section-break"></div>
    <h1 class="bab-title">BAB VII — KESIMPULAN DAN REKOMENDASI</h1>
    <div class="prose">{{ $report->bab7_kesimpulan }}</div>

    <h2 class="sub-title">Matriks Rekomendasi dan Tindak Lanjut</h2>
    <table>
        <tr>
            <th class="ctr" style="width:5%;">No</th>
            <th style="width:18%;">Temuan</th>
            <th style="width:21%;">Rekomendasi</th>
            <th style="width:21%;">Tindak Lanjut</th>
            <th style="width:15%;">Penanggung Jawab</th>
            <th class="ctr" style="width:9%;">Prioritas</th>
            <th style="width:11%;">Target Waktu</th>
        </tr>
        @foreach($rekomendasi as $idx => $rec)
        <tr>
            <td class="ctr">{{ $rec['nomor'] ?? ($idx + 1) }}</td>
            <td>{{ $rec['temuan'] ?? '-' }}</td>
            <td>{{ $rec['rekomendasi'] ?? '-' }}</td>
            <td>{{ $rec['tindak_lanjut'] ?? '-' }}</td>
            <td>{{ $rec['pj'] ?? '-' }}</td>
            <td class="ctr">{{ $rec['prioritas'] ?? '-' }}</td>
            <td>{{ $rec['target_waktu'] ?? '-' }}</td>
        </tr>
        @endforeach
    </table>

    <div style="margin-top: 26px; text-align: right; font-size: 9pt;">
        {{ $report->kota ?: 'Bandung' }}, {{ $report->tanggal_terbit ?: date('d M Y') }}<br/>
        <strong>{{ $report->penandatangan_jabatan }}</strong><br/><br/><br/><br/>
        <strong>{{ $report->penandatangan_nama ?: '( ___________________________________ )' }}</strong>
    </div>
    @endif

    {{-- LAMPIRAN --}}
    @if(!empty($sections['show_lampiran']))
    <div class="section-break"></div>
    <h1 class="bab-title">LAMPIRAN — SUMBER DATA &amp; REKAPITULASI</h1>
    <p style="font-size:8.5pt;">
        Seluruh data pada laporan ini ditarik secara langsung dari basis data sistem RENBANG Kwarda Jawa Barat (Periode: {{ $snapshot['periode_nama'] ?? '-' }}, TA {{ $report->tahun }}).
        Data kosong ditandai sebagai "Belum Tersedia" sesuai standar integritas pelaporan.
    </p>
    @endif
</body>
</html>
