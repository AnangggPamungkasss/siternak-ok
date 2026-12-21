<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Kinerja IB, Kebuntingan &amp; Kelahiran - Dinas Peternakan dan Perkebunan Provinsi Gorontalo</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 18px 22px;
            font-variant-numeric: tabular-nums;
        }
        .no-print-bar {
            margin-bottom: 18px;
            background: #0f172a;
            padding: 12px 16px;
            border-radius: 8px;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .no-print-bar-title {
            font-size: 13px;
            font-weight: 700;
        }
        .no-print-bar-sub {
            font-size: 11px;
            color: #cbd5e1;
            margin-top: 2px;
        }
        .btn-print {
            background: #157347;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            font-family: system-ui, -apple-system, sans-serif;
            white-space: nowrap;
        }
        .btn-print:hover {
            background: #115c39;
        }
        .kop-header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .kop-header h2 {
            margin: 0;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .kop-header h1 {
            margin: 2px 0;
            font-size: 17px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .kop-header p {
            margin: 2px 0 0 0;
            font-size: 10.5px;
            font-style: italic;
        }
        .title-section {
            text-align: center;
            margin-bottom: 14px;
        }
        .title-section h3 {
            margin: 0;
            text-transform: uppercase;
            font-size: 13.5px;
            text-decoration: underline;
        }
        .title-section p {
            margin: 4px 0 0 0;
            font-size: 10.5px;
        }
        .section-heading {
            font-size: 11.5px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 14px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #000;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .kpi-table td {
            border: 1px solid #000;
            padding: 7px 9px;
            width: 16.66%;
            vertical-align: top;
            background: #f8fafc;
        }
        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            font-weight: bold;
            color: #334155;
        }
        .kpi-value {
            font-size: 15px;
            font-weight: bold;
            margin-top: 2px;
        }
        .kpi-sub {
            font-size: 9px;
            color: #475569;
            margin-top: 1px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #000;
            padding: 5px 6px;
            font-size: 10px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #eceff1;
            text-align: center;
            text-transform: uppercase;
            font-weight: bold;
        }
        .data-table tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mono { font-family: 'Courier New', Courier, monospace; }
        .fw-bold { font-weight: bold; }
        .sub-line {
            display: block;
            font-size: 9px;
            color: #333;
            margin-top: 2px;
        }
        .signature-section {
            width: 100%;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .signature-box {
            text-align: center;
            width: 260px;
            float: right;
            font-size: 11px;
        }
        .signature-box p {
            margin: 2px 0;
        }
        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="no-print no-print-bar">
        <div>
            <div class="no-print-bar-title">Laporan PDF Rekapitulasi Kinerja IB, Kebuntingan &amp; Kelahiran — SiTernak-OK</div>
            <div class="no-print-bar-sub">Gunakan orientasi Landscape (A4) saat mencetak atau menyimpan sebagai PDF.</div>
        </div>
        <button type="button" onclick="window.print()" class="btn-print">
            Cetak / Download PDF
        </button>
    </div>

    <header class="kop-header">
        <h2>PEMERINTAH PROVINSI GORONTALO</h2>
        <h1>DINAS PETERNAKAN DAN PERKEBUNAN</h1>
        <p>Kompleks Perkantoran Blok Plan Ayula, Provinsi Gorontalo &middot; Telp. (0435) 821900 &middot; Email: disnakbun@gorontaloprov.go.id</p>
    </header>

    <main>
        <div class="title-section">
            <h3>LAPORAN REKAPITULASI KINERJA IB, KEBUNTINGAN &amp; KELAHIRAN</h3>
            <p>
                @php
                    $filterParts = [];
                    if (!empty($startDate) && !empty($endDate)) {
                        $filterParts[] = 'Periode: ' . \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y');
                    } elseif (!empty($startDate)) {
                        $filterParts[] = 'Mulai Tanggal: ' . \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y');
                    } elseif (!empty($endDate)) {
                        $filterParts[] = 'Sampai Tanggal: ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y');
                    } else {
                        $filterParts[] = 'Periode: Semua Periode';
                    }
                    $filterParts[] = 'Wilayah: ' . ($regencyName ?: 'Seluruh Provinsi Gorontalo');
                    if (!empty($officerName)) {
                        $filterParts[] = 'Inseminator: ' . $officerName;
                    }
                    if (!empty($breedFilter)) {
                        $filterParts[] = 'Ras: ' . $breedFilter;
                    }
                    if (!empty($calfGender)) {
                        $filterParts[] = 'Gender Pedet: ' . $calfGender;
                    }
                    if ($nikStatus === 'with_nik') {
                        $filterParts[] = 'Status NIK: Ada NIK KTP';
                    } elseif ($nikStatus === 'without_nik') {
                        $filterParts[] = 'Status NIK: Tanpa NIK';
                    }
                @endphp
                {{ implode(' | ', $filterParts) }}
            </p>
        </div>

        {{-- Ringkasan Angka Kinerja Utama --}}
        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-label">Total Sapi di-IB</div>
                    <div class="kpi-value">{{ number_format($totalIb) }}</div>
                    <div class="kpi-sub">Pelayanan IB tercatat</div>
                </td>
                <td>
                    <div class="kpi-label">Total Bunting Aktif</div>
                    <div class="kpi-value">{{ number_format($totalActiveBunting) }}</div>
                    <div class="kpi-sub">Terkonfirmasi: {{ number_format($totalConfirmedBunting) }} (CR {{ $conceptionRate }}%)</div>
                </td>
                <td>
                    <div class="kpi-label">Total Kelahiran / Pedet</div>
                    <div class="kpi-value">{{ number_format($bornCalves->count()) }}</div>
                    <div class="kpi-sub">Selesai lahir: {{ number_format($totalMelahirkan) }} (CvR {{ $calvingRate }}%)</div>
                </td>
                <td>
                    <div class="kpi-label">Pedet Jantan</div>
                    <div class="kpi-value">{{ number_format($maleCalvesCount) }}</div>
                    <div class="kpi-sub">Ekor lahir</div>
                </td>
                <td>
                    <div class="kpi-label">Pedet Betina</div>
                    <div class="kpi-value">{{ number_format($femaleCalvesCount) }}</div>
                    <div class="kpi-sub">Calon akseptor baru</div>
                </td>
                <td>
                    <div class="kpi-label">Tidak Bunting / Gagal</div>
                    <div class="kpi-value">{{ number_format($totalGagal) }}</div>
                    <div class="kpi-sub">Siap IB ulang</div>
                </td>
            </tr>
        </table>

        {{-- Bagian A: Rekapitulasi Per Jenis / Ras Sapi --}}
        <div class="section-heading">A. Rekapitulasi Per Jenis / Ras Sapi (Total IB, Kebuntingan &amp; Kelahiran)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 32px;">No</th>
                    <th>Jenis / Ras Sapi</th>
                    <th style="width: 110px;">Total Sapi di-IB</th>
                    <th style="width: 110px;">Bunting Aktif</th>
                    <th style="width: 120px;">Kelahiran / Pedet</th>
                    <th style="width: 120px;">Tidak Bunting / Gagal</th>
                    <th style="width: 100px;">Conception Rate</th>
                </tr>
            </thead>
            <tbody>
                @forelse($breedRecap as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $row->breed }}</td>
                    <td class="text-center fw-bold">{{ number_format($row->total_ib) }}</td>
                    <td class="text-center fw-bold">{{ number_format($row->total_bunting) }}</td>
                    <td class="text-center fw-bold">{{ number_format($row->total_lahir) }}</td>
                    <td class="text-center">{{ number_format($row->total_gagal) }}</td>
                    <td class="text-center fw-bold">{{ $row->cr }}%</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 12px;">Belum ada data rekapitulasi kinerja untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
            @if($breedRecap->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">TOTAL KESELURUHAN</td>
                    <td class="text-center">{{ number_format($totalIb) }}</td>
                    <td class="text-center">{{ number_format($totalActiveBunting) }}</td>
                    <td class="text-center">{{ number_format($totalMelahirkan) }}</td>
                    <td class="text-center">{{ number_format($totalGagal) }}</td>
                    <td class="text-center">{{ $conceptionRate }}%</td>
                </tr>
            </tfoot>
            @endif
        </table>

        {{-- Bagian B: Rincian Pelayanan IB & Kebuntingan --}}
        <div class="section-heading">B. Rincian Pelayanan Inseminasi Buatan (IB) &amp; Kebuntingan ({{ number_format($pregnancyRecords->count()) }} Rekam)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 72px;">Tgl IB &amp; Ke-</th>
                    <th>NIK / Nama Sapi Indukan</th>
                    <th style="width: 72px;">Rumpun Betina</th>
                    <th>Identitas Pejantan (Straw)</th>
                    <th>Pemilik &amp; NIK</th>
                    <th>Wilayah</th>
                    <th>Inseminator</th>
                    <th style="width: 80px;">Umur Kebuntingan</th>
                    <th style="width: 115px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pregnancyRecords as $index => $rec)
                    @php
                        $cow = $rec->cow;
                        $farmer = $cow?->farmer;
                        $nikDisplay = 'Tanpa NIK';
                        if ($farmer && $farmer->nik) {
                            $nikDisplay = $isPublic
                                ? 'Disembunyikan'
                                : $farmer->nik;
                        }
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-center">
                            <span class="fw-bold">{{ $rec->insemination_date ? $rec->insemination_date->format('d/m/Y') : '-' }}</span>
                            <span class="sub-line">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                        </td>
                        <td>
                            <span class="fw-bold">{{ $cow?->name ?? '-' }}</span>
                            <span class="sub-line mono">{{ $cow?->cow_nik ?? '-' }}</span>
                        </td>
                        <td>{{ $cow?->breed ?? '-' }}</td>
                        <td>
                            <span class="fw-bold">{{ $rec->straw_rumpun ?: ($cow?->breed ?? '-') }}</span>
                            <span class="sub-line mono">
                                Bull: {{ $rec->straw_kode_bull ?: ($rec->semen_code ?: '-') }}
                                @if($rec->straw_kode_batch) | Batch: {{ $rec->straw_kode_batch }} @endif
                            </span>
                        </td>
                        <td>
                            <span class="fw-bold">{{ $farmer?->name ?? '-' }}</span>
                            <span class="sub-line mono">{{ $nikDisplay }}</span>
                        </td>
                        <td>
                            <span class="fw-bold">{{ $cow?->regency?->name ?? '-' }}</span>
                            <span class="sub-line">Kec. {{ $cow?->district?->name ?? '-' }}, {{ $cow?->village?->name ?? '-' }}</span>
                        </td>
                        <td>{{ $rec->officer_name ?? '-' }}</td>
                        <td class="text-center">{{ $rec->pregnancy_age_label }}</td>
                        <td>{{ $rec->status_display_label }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 12px;">Belum ada data pelayanan IB sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Bagian C: Rincian Kelahiran Pedet --}}
        <div class="section-heading">C. Rincian Kelahiran Anak Sapi / Pedet ({{ number_format($bornCalves->count()) }} Ekor)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th>NIK Pedet</th>
                    <th>Nama &amp; Ras Pedet</th>
                    <th style="width: 72px;">Jenis Kelamin</th>
                    <th style="width: 72px;">Tgl Lahir</th>
                    <th>Induk &amp; Pemilik</th>
                    <th>Wilayah</th>
                    <th>Inseminator</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bornCalves as $idx => $calf)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="mono fw-bold">{{ $calf->calf_nik }}</td>
                        <td>
                            <span class="fw-bold">{{ $calf->name }}</span>
                            <span class="sub-line">{{ $calf->breed ?? '-' }} &middot; {{ $calf->birth_status }} {{ $calf->condition === 'Mati' ? '' : $calf->condition }}</span>
                        </td>
                        <td class="text-center fw-bold">{{ $calf->gender }}</td>
                        <td class="text-center">{{ $calf->birth_date ? \Carbon\Carbon::parse($calf->birth_date)->format('d/m/Y') : '-' }}</td>
                        <td>
                            <span class="fw-bold">{{ $calf->motherCow?->name ?? '-' }}</span>
                            <span class="sub-line">Pemilik: {{ $calf->motherCow?->farmer?->name ?? '-' }}</span>
                        </td>
                        <td>{{ $calf->motherCow?->regency?->name ?? '-' }}, Kec. {{ $calf->motherCow?->district?->name ?? '-' }}</td>
                        <td>{{ $calf->pregnancyRecord?->officer_name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 12px;">Belum ada data kelahiran pedet sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="signature-section clearfix">
            <div class="signature-box">
                <p>Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                <p>Kepala Dinas Peternakan dan Perkebunan<br>Provinsi Gorontalo,</p>
                <div style="height: 56px;"></div>
                <p style="text-decoration: underline; font-weight: bold;">Ir. Ramdhan Pade, M.Si</p>
                <p>NIP. 19691115 200212 1 008</p>
            </div>
        </div>
    </main>

</body>
</html>
