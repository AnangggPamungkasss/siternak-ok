<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Daftar Hadir - {{ $meeting->nama_kegiatan }} - {{ $meeting->tanggal }}</title>
    <style>
        @page { size: A4 portrait; margin: 15mm 14mm 17mm; }
        * { box-sizing: border-box }
        body { margin: 0; background: #eef3f5; color: #111; font: 11pt/1.35 Arial, sans-serif }
        .tools { margin: 20px auto; max-width: 210mm; padding: 18px; background: white; border-radius: 12px; font: 15px/1.45 system-ui; color: #16362e }
        .fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin: 14px 0 }
        label { font-weight: 600 }
        input, button { display: block; font: inherit; min-height: 44px; border-radius: 7px; padding: 8px 12px }
        input { width: 100%; border: 1px solid #94a3b8; margin-top: 4px; font-weight: 400 }
        button { background: #006b52; color: white; border: none; font-weight: 650; cursor: pointer }
        .preview { overflow-x: auto }
        main { width: 210mm; min-height: 297mm; padding: 15mm 14mm; margin: 0 auto 30px; background: white; overflow-wrap: anywhere }
        header { text-align: center; border-bottom: 4px double; padding-bottom: 3mm; font-size: 14pt; font-weight: bold }
        header div { font-size: 17pt }
        h1 { margin: 6mm 0 0; font-size: 14pt; text-align: center; letter-spacing: .4pt }
        .subtitle { text-align: center; font-size: 10pt; margin: 1mm 0 6mm }
        dl { display: grid; grid-template-columns: 36mm 1fr; gap: 1.3mm; margin: 0 0 5mm }
        dd { margin: 0 }
        table { border-collapse: collapse; width: 100%; table-layout: fixed; font-size: 10pt }
        th, td { border: 1px solid #222; padding: 1.6mm }
        th { background: #edf1f0; font-size: 9.5pt }
        td:first-child, td:last-child, .nip { text-align: center }
        .nip { font-size: 9pt; white-space: nowrap }
        th:first-child { width: 9mm }
        th:nth-child(3) { width: 38mm }
        th:nth-child(4) { width: 36mm }
        th:last-child { width: 41mm }
        svg { display: block; width: 34mm; height: 13.6mm; margin: auto }
        time { display: block; font-size: 7.7pt; white-space: nowrap }
        thead { display: table-header-group }
        tr, footer { break-inside: avoid }
        footer { width: 82mm; margin: 8mm 0 0 auto; text-align: center }
        .name { margin-top: 19mm; font-weight: bold; text-decoration: underline }
        @media print {
            body { background: white }
            .tools { display: none }
            .preview { overflow: visible }
            main { width: auto; min-height: 0; padding: 0; margin: 0 }
        }
    </style>
</head>
<body>
@php
    $eventDate = \Illuminate\Support\Carbon::parse($meeting->tanggal)->locale('id')->translatedFormat('l, d F Y');
    $signDate = today()->locale('id')->translatedFormat('d F Y');
@endphp
<form class="tools" id="settings" autocomplete="off">
    <strong>Pengaturan cetak LPJ</strong>
    <div>Isian ini hanya berlaku untuk cetakan ini. Kosongkan nama dan NIP untuk diisi dengan tangan.</div>
    <div class="fields">
        <label>Tempat kegiatan<input data-field="venue" maxlength="255" value="{{ $meeting->lokasi }}"></label>
        <label>Tempat dan tanggal pengesahan<input data-field="signed" maxlength="100" value="Gorontalo, {{ $signDate }}"></label>
        <label>Jabatan<input data-field="role" maxlength="120" value="Penanggung Jawab Kegiatan"></label>
        <label>Nama penanggung jawab<input data-field="name" maxlength="150"></label>
        <label>NIP penanggung jawab<input data-field="nip" inputmode="numeric" pattern="[0-9]{18}" maxlength="18" placeholder="18 angka tanpa spasi"></label>
    </div>
    <p>Pilih kertas A4, orientasi potret, dan nonaktifkan header serta footer browser. Untuk membuat PDF, pilih Simpan sebagai PDF.</p>
    <button type="submit">Cetak / Simpan PDF</button>
</form>
<div class="preview">
    <main>
        <header>
            PEMERINTAH PROVINSI GORONTALO
            <div>DINAS PETERNAKAN DAN PERKEBUNAN</div>
        </header>
        <h1>DAFTAR HADIR KEGIATAN</h1>
        <p class="subtitle">Lampiran Laporan Pertanggungjawaban</p>
        <dl>
            <dt>Nama kegiatan</dt><dd><strong>{{ $meeting->nama_kegiatan }}</strong></dd>
            <dt>Hari, tanggal</dt><dd>{{ $eventDate }}</dd>
            <dt>Tempat</dt><dd id="venue">{{ $meeting->lokasi ?: '.................................................................' }}</dd>
            <dt>Jumlah peserta</dt><dd>{{ $rows->count() }} orang</dd>
        </dl>
        <table aria-label="Daftar hadir peserta">
            <thead>
                <tr><th>No.</th><th>Nama lengkap</th><th>NIP</th><th>Kabupaten/Kota</th><th>Tanda tangan</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->nama }}</td>
                        <td class="nip">{{ $row->nip }}</td>
                        <td>{{ $row->kabupaten }}</td>
                        <td>
                            <svg viewBox="0 0 900 360" fill="none" stroke="#111" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Tanda tangan {{ $row->nama }}">
                                @foreach ($row->strokes as $line)
                                    <polyline points="{{ implode(' ', array_map(fn ($point) => implode(',', $point), $line)) }}" />
                                @endforeach
                            </svg>
                            @if ($row->waktu_ttd)
                                <time>{{ $row->waktu_ttd }}</time>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada peserta yang mengisi daftar hadir.</td></tr>
                @endforelse
            </tbody>
        </table>
        <footer>
            <div id="signed">Gorontalo, {{ $signDate }}</div>
            <div id="role">Penanggung Jawab Kegiatan</div>
            <div class="name" id="name">........................................................</div>
            <div>NIP. <span id="nip">..........................................</span></div>
        </footer>
    </main>
</div>
<script>
    const settings = document.getElementById('settings')
    for (const field of settings.querySelectorAll('[data-field]')) {
        const target = document.getElementById(field.dataset.field)
        const fallback = field.value ? '................................................' : target.textContent
        field.addEventListener('input', () => {
            target.textContent = field.value.trim() || fallback
        })
    }
    settings.addEventListener('submit', event => {
        event.preventDefault()
        window.print()
    })
</script>
</body>
</html>
