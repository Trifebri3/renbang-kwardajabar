<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        @page {
            margin: 22mm 16mm 20mm 16mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.5;
            color: #0f172a;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-cell {
            width: 48px;
            vertical-align: middle;
        }
        .logo-cell img {
            width: 42px;
            height: 42px;
        }
        .org-title {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6b21a8;
            margin: 0;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0;
        }
        .doc-sub {
            font-size: 9px;
            color: #475569;
            margin: 0;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
        }
        .badge-approved { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .badge-reviewed { background: #faf5ff; color: #6b21a8; border-color: #e9d5ff; }
        .badge-draft { background: #fffbeb; color: #b45309; border-color: #fde68a; }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }
        .kpi-card {
            width: 25%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .kpi-val {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
        }
        .kpi-val-purple { color: #6b21a8; }
        .kpi-sub {
            font-size: 8px;
            color: #475569;
            margin-top: 2px;
        }

        .section {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #0f172a;
            background: #f1f5f9;
            border-left: 3px solid #6b21a8;
            padding: 5px 8px;
            margin-bottom: 6px;
        }
        .card-box {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 9px 11px;
            background: #ffffff;
        }

        .bar-track {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }
        .bar-fill-purple {
            height: 8px;
            background: #7e22ce;
        }
        .bar-fill-slate {
            height: 8px;
            background: #0f172a;
        }
        .bar-fill-emerald {
            height: 8px;
            background: #059669;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
        }
        .data-table th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 5px 6px;
            font-size: 8px;
            text-transform: uppercase;
        }
        .data-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .comp-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin: 0 -8px;
        }
        .comp-cell {
            width: 50%;
            vertical-align: top;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            background: #ffffff;
        }
        .comp-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #6b21a8;
            margin-bottom: 4px;
        }
        .comp-body {
            font-size: 8.8px;
            color: #1e293b;
            white-space: pre-line;
        }

        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="footer">
        Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat · {{ $judul }}
    </div>

    <!-- Header -->
    <div class="header">
        <table class="header-table">
            <tr>
                @if($logoBase64)
                    <td class="logo-cell">
                        <img src="{{ $logoBase64 }}" alt="Logo Kwarda Jabar">
                    </td>
                @endif
                <td>
                    <p class="org-title">Bidang Perencanaan dan Pengembangan · Gerakan Pramuka Kwarda Jawa Barat</p>
                    <h1 class="doc-title">{{ $judul }}</h1>
                    <p class="doc-sub">
                        {{ $snapshot['periode_nama'] ?? 'Masa Bakti 2025–2030' }} · Dicetak: {{ now()->format('d M Y H:i') }}
                        @if($approverName)
                            · Disetujui oleh: {{ $approverName }} ({{ $approvedAt }})
                        @endif
                    </p>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="badge badge-{{ $status }}">{{ strtoupper($status) }}</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- 4 Executive KPI Cards -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Bidang &amp; Program</div>
                <div class="kpi-val">{{ $snapshot['bidang_dengan_program'] ?? 0 }} / {{ $snapshot['total_bidang'] ?? 0 }}</div>
                <div class="kpi-sub">{{ $snapshot['total_program'] ?? 0 }} Program · {{ $snapshot['total_kegiatan'] ?? 0 }} Kegiatan</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Pagu Hibah (NPHD)</div>
                <div class="kpi-val">Rp {{ number_format($snapshot['anggaran_pagu'] ?? 0, 0, ',', '.') }}</div>
                <div class="kpi-sub">Sisa: Rp {{ number_format($snapshot['anggaran_sisa'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Serapan Keuangan</div>
                <div class="kpi-val kpi-val-purple">{{ $snapshot['serapan_persen'] ?? 0 }}%</div>
                <div class="kpi-sub">Rp {{ number_format($snapshot['anggaran_serapan'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Progres Fisik / Output</div>
                <div class="kpi-val">{{ $snapshot['progres_fisik_persen'] ?? 0 }}%</div>
                <div class="kpi-sub">{{ $snapshot['kegiatan_selesai'] ?? 0 }}/{{ $snapshot['total_kegiatan'] ?? 0 }} kegiatan selesai</div>
            </td>
        </tr>
    </table>

    <!-- Grafik Statistik Ringkasan Kinerja -->
    <div class="section">
        <div class="section-title">Grafik Statistik: Serapan Keuangan vs Progres Fisik vs Capaian Peserta</div>
        <div class="card-box">
            <table style="width: 100%; border-collapse: collapse; font-size: 8.8px;">
                <tr>
                    <td style="width: 28%; padding: 4px 0; font-weight: bold;">Serapan Anggaran (Keuangan)</td>
                    <td style="width: 58%; padding: 4px 8px;">
                        <div class="bar-track"><div class="bar-fill-purple" style="width: {{ min(100, $snapshot['serapan_persen'] ?? 0) }}%;"></div></div>
                    </td>
                    <td style="width: 14%; text-align: right; font-weight: bold; color: #6b21a8;">{{ $snapshot['serapan_persen'] ?? 0 }}%</td>
                </tr>
                <tr>
                    <td style="padding: 4px 0; font-weight: bold;">Progres Pelaksanaan (Fisik)</td>
                    <td style="padding: 4px 8px;">
                        <div class="bar-track"><div class="bar-fill-slate" style="width: {{ min(100, $snapshot['progres_fisik_persen'] ?? 0) }}%;"></div></div>
                    </td>
                    <td style="text-align: right; font-weight: bold;">{{ $snapshot['progres_fisik_persen'] ?? 0 }}%</td>
                </tr>
                <tr>
                    <td style="padding: 4px 0; font-weight: bold;">Capaian Peserta</td>
                    <td style="padding: 4px 8px;">
                        <div class="bar-track"><div class="bar-fill-emerald" style="width: {{ min(100, $snapshot['peserta_persen'] ?? 0) }}%;"></div></div>
                    </td>
                    <td style="text-align: right; font-weight: bold;">
                        {{ $snapshot['peserta_persen'] ?? 0 }}% ({{ number_format($snapshot['capaian_peserta'] ?? 0, 0, ',', '.') }}/{{ number_format($snapshot['target_peserta'] ?? 0, 0, ',', '.') }})
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Grafik Statistik Pagu, Serapan & Progres per Bidang -->
    <div class="section">
        <div class="section-title">Grafik Statistik &amp; Rincian Kinerja per Bidang</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Kode</th>
                    <th style="width: 30%;">Bidang Pelaksana</th>
                    <th class="text-right" style="width: 16%;">Pagu NPHD</th>
                    <th style="width: 22%;">Grafik Pagu &amp; Serapan</th>
                    <th class="text-right" style="width: 11%;">Serapan</th>
                    <th class="text-right" style="width: 11%;">Fisik</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $maxPagu = max(1, collect($snapshot['bidang_breakdown'] ?? [])->max('pagu') ?? 1);
                @endphp
                @foreach(($snapshot['bidang_breakdown'] ?? []) as $b)
                    @php
                        $paguShare = round((($b['pagu'] ?? 0) / $maxPagu) * 100);
                    @endphp
                    <tr>
                        <td><strong>{{ $b['kode'] }}</strong></td>
                        <td>{{ $b['nama'] }} <span style="color:#64748b;">({{ $b['program_count'] }} prog · {{ $b['kegiatan_count'] }} keg)</span></td>
                        <td class="text-right">Rp {{ number_format($b['pagu'] ?? 0, 0, ',', '.') }}</td>
                        <td>
                            <div class="bar-track" style="height:5px; margin-bottom:2px;"><div class="bar-fill-slate" style="height:5px; width: {{ $paguShare }}%;"></div></div>
                            <div class="bar-track" style="height:5px;"><div class="bar-fill-purple" style="height:5px; width: {{ min(100, $b['serapan_persen'] ?? 0) }}%;"></div></div>
                        </td>
                        <td class="text-right" style="color:#6b21a8; font-weight:bold;">{{ $b['serapan_persen'] ?? 0 }}%</td>
                        <td class="text-right" style="font-weight:bold;">{{ $b['progres_fisik_persen'] ?? 0 }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- 7 Komponen Laporan Resmi -->
    <div class="section">
        <div class="section-title">1. Executive Summary</div>
        <div class="card-box">
            <div class="comp-body">{{ $components['executive_summary'] }}</div>
        </div>
    </div>

    <table class="comp-grid">
        <tr>
            <td class="comp-cell">
                <div class="comp-title">2. Strategic Achievement</div>
                <div class="comp-body">{{ $components['strategic_achievement'] }}</div>
            </td>
            <td class="comp-cell">
                <div class="comp-title">3. Financial Performance</div>
                <div class="comp-body">{{ $components['financial_performance'] }}</div>
            </td>
        </tr>
        <tr>
            <td class="comp-cell">
                <div class="comp-title">4. Program Performance</div>
                <div class="comp-body">{{ $components['program_performance'] }}</div>
            </td>
            <td class="comp-cell">
                <div class="comp-title">5. Challenges &amp; Findings</div>
                <div class="comp-body">{{ $components['challenges_findings'] }}</div>
            </td>
        </tr>
        <tr>
            <td class="comp-cell">
                <div class="comp-title">6. Strategic Recommendations</div>
                <div class="comp-body">{{ $components['strategic_recommendations'] }}</div>
            </td>
            <td class="comp-cell">
                <div class="comp-title">7. Next Year Planning</div>
                <div class="comp-body">{{ $components['next_year_planning'] }}</div>
            </td>
        </tr>
    </table>

    @if(!empty($components['cross_program_analysis']))
        <div class="section" style="margin-top: 8px;">
            <div class="section-title">Sinergi Lintas Program &amp; Bidang</div>
            <div class="card-box">
                <ul style="margin: 0; padding-left: 16px; font-size: 8.8px; color: #1e293b;">
                    @foreach($components['cross_program_analysis'] as $synergy)
                        <li style="margin-bottom: 3px;">{{ $synergy }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if($catatanValidasi)
        <div class="section" style="margin-top: 8px;">
            <div class="section-title">Catatan Validasi &amp; Persetujuan</div>
            <div class="card-box" style="font-size: 8.8px;">
                {{ $catatanValidasi }}
            </div>
        </div>
    @endif
</body>
</html>
