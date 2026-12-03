<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard Inseminator (Data Pelayanan IB Terbanyak) - Dinas Peternakan dan Perkebunan Provinsi Gorontalo</title>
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
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .kpi-table td {
            border: 1px solid #000;
            padding: 7px 10px;
            width: 20%;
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
            padding: 6px 8px;
            font-size: 10.5px;
            vertical-align: middle;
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
        .fw-bold { font-weight: bold; }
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
            <div class="no-print-bar-title">Laporan PDF Leaderboard Inseminator (Data Pelayanan IB Terbanyak) — SiTernak-OK</div>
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
            <h3>LAPORAN LEADERBOARD INSEMINATOR (DATA PELAYANAN IB TERBANYAK)</h3>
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
                        $filterParts[] = 'Periode: Semua Periode';
                    }
                    $filterParts[] = 'Wilayah: ' . ($regencyName ?: 'Seluruh Provinsi Gorontalo');
                    if (!empty($search)) {
                        $filterParts[] = 'Pencarian: "' . $search . '"';
                    }
                @endphp
                {{ implode(' | ', $filterParts) }}
            </p>
        </div>

        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-label">Total Inseminator</div>
                    <div class="kpi-value">{{ number_format($inseminatorRecap->count()) }} Petugas</div>
                    <div class="kpi-sub">Inseminator aktif tercatat</div>
                </td>
                <td>
                    <div class="kpi-label">Total Pelayanan IB</div>
                    <div class="kpi-value">{{ number_format($totalIbAll) }} Ternak</div>
                    <div class="kpi-sub">Seluruh tindakan IB</div>
                </td>
                <td>
                    <div class="kpi-label">Sapi Bunting Positif</div>
                    <div class="kpi-value">{{ number_format($totalBuntingAll) }} Ekor</div>
                    <div class="kpi-sub">Terkonfirmasi bunting</div>
                </td>
                <td>
                    <div class="kpi-label">Pedet Lahir Selesai</div>
                    <div class="kpi-value">{{ number_format($totalMelahirkanAll) }} Ekor</div>
                    <div class="kpi-sub">CvR Rata-rata: {{ $avgCvr }}%</div>
                </td>
                <td>
                    <div class="kpi-label">Rata-rata CR %</div>
                    <div class="kpi-value">{{ $avgCr }}%</div>
                    <div class="kpi-sub">Conception Rate gabungan</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 64px;">Peringkat</th>
                    <th>Nama Inseminator / Petugas</th>
                    <th style="width: 105px;">Total Pelayanan IB</th>
                    <th style="width: 105px;">Sapi Bunting Positif</th>
                    <th style="width: 105px;">Pedet Lahir Selesai</th>
                    <th style="width: 100px;">Tidak Bunting / Gagal</th>
                    <th style="width: 95px;">Conception Rate (CR %)</th>
                    <th style="width: 90px;">Calving Rate (CvR %)</th>
                    <th style="width: 105px;">Status Kinerja</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inseminatorRecap as $index => $row)
                    @php
                        $statusKinerja = $row->cr >= 60 ? 'Sangat Baik' : ($row->cr >= 40 ? 'Cukup' : 'Perlu Evaluasi');
                    @endphp
                    <tr>
                        <td class="text-center fw-bold">#{{ $index + 1 }}</td>
                        <td class="fw-bold">{{ $row->officer_name }}</td>
                        <td class="text-center fw-bold">{{ number_format($row->total_ib) }}</td>
                        <td class="text-center fw-bold">{{ number_format($row->total_bunting) }}</td>
                        <td class="text-center fw-bold">{{ number_format($row->total_melahirkan) }}</td>
                        <td class="text-center">{{ number_format($row->total_gagal) }}</td>
                        <td class="text-center fw-bold">{{ $row->cr }}%</td>
                        <td class="text-center">{{ $row->cvr }}%</td>
                        <td class="text-center">{{ $statusKinerja }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 14px;">Belum ada data inseminator yang sesuai dengan filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if($inseminatorRecap->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">TOTAL / RATA-RATA KESELURUHAN</td>
                    <td class="text-center">{{ number_format($totalIbAll) }}</td>
                    <td class="text-center">{{ number_format($totalBuntingAll) }}</td>
                    <td class="text-center">{{ number_format($totalMelahirkanAll) }}</td>
                    <td class="text-center">{{ number_format($totalGagalAll) }}</td>
                    <td class="text-center">{{ $avgCr }}%</td>
                    <td class="text-center">{{ $avgCvr }}%</td>
                    <td class="text-center">-</td>
                </tr>
            </tfoot>
            @endif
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
