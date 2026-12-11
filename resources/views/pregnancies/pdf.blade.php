<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Data Kebuntingan Sapi Aktif - Dinas Peternakan dan Perkebunan Provinsi Gorontalo</title>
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
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-table td {
            border: 1px solid #000;
            padding: 7px 10px;
            width: 25%;
            vertical-align: top;
            background: #f8fafc;
        }
        .summary-label {
            font-size: 9.5px;
            text-transform: uppercase;
            font-weight: bold;
            color: #334155;
        }
        .summary-value {
            font-size: 16px;
            font-weight: bold;
            margin-top: 2px;
        }
        .summary-sub {
            font-size: 9.5px;
            color: #475569;
            margin-top: 1px;
        }
        .breed-box {
            border: 1px solid #000;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 10px;
            background: #fff;
        }
        .breed-box strong {
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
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
            <div class="no-print-bar-title">Laporan PDF Data Kebuntingan Sapi Aktif — SiTernak-OK</div>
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
            <h3>LAPORAN DATA KEBUNTINGAN SAPI AKTIF</h3>
            <p>
                @php
                    $filterParts = [];
                    if (!empty($startDate) && !empty($endDate)) {
                        $filterParts[] = 'Periode IB: ' . \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y');
                    } elseif (!empty($startDate)) {
                        $filterParts[] = 'Mulai Tanggal IB: ' . \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y');
                    } elseif (!empty($endDate)) {
                        $filterParts[] = 'Sampai Tanggal IB: ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y');
                    } else {
                        $filterParts[] = 'Periode: Semua Data Aktif';
                    }
                    $filterParts[] = 'Wilayah: ' . ($regencyName ?: 'Seluruh Provinsi Gorontalo');
                    if (!empty($officerName)) {
                        $filterParts[] = 'Inseminator: ' . $officerName;
                    }
                    if (!empty($breedFilter)) {
                        $filterParts[] = 'Rumpun/Ras: ' . $breedFilter;
                    }
                    if ($nikStatus === 'with_nik') {
                        $filterParts[] = 'Status NIK: Pemilik Memiliki NIK';
                    } elseif ($nikStatus === 'without_nik') {
                        $filterParts[] = 'Status NIK: Pemilik Tanpa NIK';
                    }
                    if (!empty($search)) {
                        $filterParts[] = 'Pencarian: "' . $search . '"';
                    }
                @endphp
                {{ implode(' | ', $filterParts) }}
            </p>
        </div>

        <table class="summary-table">
            <tr>
                <td>
                    <div class="summary-label">Total Sapi Bunting Aktif</div>
                    <div class="summary-value">{{ number_format($totalBunting) }} Ekor</div>
                    <div class="summary-sub">Sedang dalam siklus kebuntingan</div>
                </td>
                <td>
                    <div class="summary-label">Menunggu Kontrol 180 Hari</div>
                    <div class="summary-value">{{ number_format($totalTahapPkb90) }} Ekor</div>
                    <div class="summary-sub">Pasca IB &rarr; Kebuntingan</div>
                </td>
                <td>
                    <div class="summary-label">Bunting Terkonfirmasi</div>
                    <div class="summary-value">{{ number_format($totalTerkonfirmasi) }} Ekor</div>
                    <div class="summary-sub">Kontrol Kebuntingan Hari ke-180</div>
                </td>
                <td>
                    <div class="summary-label">Melahirkan dan Pedet</div>
                    <div class="summary-value">{{ number_format($totalBulan9) }} Ekor</div>
                    <div class="summary-sub">Konfirmasi kelahiran</div>
                </td>
            </tr>
        </table>

        @if($breedSummary->count() > 0)
        <div class="breed-box">
            <strong>Sebaran Rumpun / Ras Sapi Bunting Aktif:</strong>
            @php
                $breedChunks = [];
                foreach ($breedSummary as $bName => $bCount) {
                    $breedChunks[] = $bName . ': ' . number_format($bCount) . ' ekor';
                }
            @endphp
            {{ implode(' | ', $breedChunks) }}
        </div>
        @endif

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th>NIK / Nama Sapi Indukan</th>
                    <th style="width: 72px;">Rumpun Betina</th>
                    <th style="width: 82px;">Tgl IB &amp; Umur</th>
                    <th>Identitas Pejantan (Straw)</th>
                    <th>Pemilik &amp; NIK</th>
                    <th>Wilayah</th>
                    <th>Inseminator</th>
                    <th style="width: 72px;">Est. Lahir (HPL)</th>
                    <th style="width: 118px;">Status Tahap</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $index => $rec)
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
                        <td>
                            <span class="fw-bold">{{ $cow?->name ?? '-' }}</span>
                            <span class="sub-line mono">{{ $cow?->cow_nik ?? '-' }} &middot; IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                        </td>
                        <td>{{ $cow?->breed ?? '-' }}</td>
                        <td class="text-center">
                            <span class="fw-bold">{{ $rec->pregnancy_age_label }}</span>
                            <span class="sub-line">{{ $rec->insemination_date ? $rec->insemination_date->format('d/m/Y') : '-' }}</span>
                        </td>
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
                        <td class="text-center">
                            {{ $rec->estimated_birth_date ? $rec->estimated_birth_date->format('d/m/Y') : '-' }}
                        </td>
                        <td>{{ $rec->status_display_label }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 14px;">Tidak ada data kebuntingan sapi aktif sesuai filter yang dipilih.</td>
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
