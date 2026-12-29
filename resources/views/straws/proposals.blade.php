@extends('layouts.app')
@section('title', 'Usulan distribusi straw')
@section('content')
<header class="page-header"><h1 class="page-header-title">Usulan distribusi straw</h1></header>
@if($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
@if($user->isAdminKabupaten())
    @php
        $emptyProposalRow = [
            'operator_id' => '',
            'breeds' => array_fill(0, $breeds->count(), ''),
            'supplies' => $supplyItems->mapWithKeys(fn ($item) => [$item->id => ''])->all(),
        ];
        $proposalRows = array_values((array) old('operator_rows', [$emptyProposalRow]));
    @endphp
    <style>
        .proposal-matrix-wrap { overflow-x: auto; }
        .proposal-matrix { min-width: max-content; }
        .proposal-matrix th, .proposal-matrix td { white-space: nowrap; vertical-align: middle; }
        .proposal-matrix .operator-select { min-width: 190px; }
        .proposal-matrix .quantity-input { width: 82px; text-align: right; }
        .proposal-matrix .remove-row {
            width: 40px;
            height: 36px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--danger);
            font-size: 22px;
            cursor: pointer;
        }
        .proposal-matrix .remove-row:hover { background: #dc354516; }
        .proposal-matrix th small { display: block; font-weight: 400; }
    </style>
    <form class="card card-pad stack" method="post" action="{{ route('straws.proposals.store') }}"
          x-data="{ rows: @js($proposalRows), newRow() { return @js($emptyProposalRow); } }">
        @csrf
        <h2 class="card-title">Ajukan permintaan kabupaten/kota</h2>
        <p class="text-muted">Sistem membuat ID saat pengajuan dikirim. Nomor urut berlaku untuk seluruh provinsi dan dimulai dari 001 setiap bulan.</p>
        <div class="table-wrap proposal-matrix-wrap">
            <table class="data-table proposal-matrix">
                <thead>
                    <tr>
                        <th>Nama inseminator</th>
                        @foreach($breeds as $breed)<th>{{ $breed }}<small>dosis</small></th>@endforeach
                        @foreach($supplyItems as $item)<th>{{ $item->name }}<small>{{ $item->unit }}</small></th>@endforeach
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                        <tr>
                            <td>
                                <select class="form-select operator-select" :name="'operator_rows['+rowIndex+'][operator_id]'" x-model="row.operator_id" required>
                                    <option value="">Pilih inseminator</option>
                                    @foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach
                                </select>
                            </td>
                            @foreach($breeds as $column => $breed)
                                <td><input class="form-control quantity-input" type="number" min="0" max="1000000" step="1"
                                           :name="'operator_rows['+rowIndex+'][breeds][{{ $column }}]'"
                                           x-model="row.breeds[{{ $column }}]" aria-label="{{ $breed }} (dosis)"></td>
                            @endforeach
                            @foreach($supplyItems as $item)
                                <td><input class="form-control quantity-input" type="number" min="0" max="1000000" step="0.001"
                                           :name="'operator_rows['+rowIndex+'][supplies][{{ $item->id }}]'"
                                           x-model="row.supplies[{{ $item->id }}]" aria-label="{{ $item->name }} ({{ $item->unit }})"></td>
                            @endforeach
                            <td><button type="button" class="remove-row" x-show="rows.length > 1"
                                        :aria-label="'Hapus baris ' + (rowIndex + 1)" title="Hapus baris"
                                        @click="rows.splice(rowIndex, 1)">&times;</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="flex-row flex-wrap">
            <button class="btn btn-secondary" type="button" @click="rows.push(newRow())">Tambah inseminator</button>
            <button class="btn btn-primary">Ajukan usulan</button>
        </div>
    </form>
@endif
<style>
    .proposal-list { container-type: inline-size; }
    .proposal-entry + .proposal-entry { border-top: 1px solid var(--border); }
    .proposal-toggle {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr) 7rem 6rem 13rem 1rem;
        align-items: center;
        width: 100%;
        gap: 8px;
        padding: 9px 14px;
        border: 0;
        background: transparent;
        color: inherit;
        font-size: 14px;
        overflow-wrap: anywhere;
        text-align: left;
        cursor: pointer;
    }
    .proposal-toggle:hover, .proposal-toggle[aria-expanded="true"] { background: var(--bg-subtle); }
    .proposal-toggle:focus-visible { outline: 2px solid var(--primary); outline-offset: -3px; }
    .proposal-entry .badge { justify-self: start; white-space: normal; }
    .proposal-toggle[aria-expanded="true"] > i { transform: rotate(180deg); }
    .proposal-body { padding: 0 14px 10px; }
    .proposal-body .btn, .proposal-body details { margin-top: 10px; }
    .proposal-body ol { padding-left: 20px; overflow-wrap: anywhere; }
    [x-cloak] { display: none !important; }
    @container (max-width: 940px) {
        .proposal-toggle { grid-template-columns: minmax(0, 1fr) auto 1rem; gap: 3px 8px; padding: 8px 10px; }
        .proposal-toggle > strong { grid-column: 1 / 3; }
        .proposal-toggle > i { grid-column: 3; grid-row: 1; }
        .proposal-toggle > time { grid-column: 1; grid-row: 3; }
        .proposal-entry .badge { grid-column: 2 / 4; grid-row: 3; max-width: 9rem; }
        .proposal-entry .dose-total { grid-column: 2 / 4; justify-self: end; }
    }
</style>
<form class="card card-pad flex-row flex-wrap" method="get" action="{{ route('straws.proposals') }}">
    <label><span class="form-label">Dari tanggal pengajuan</span><input class="form-control" type="date" name="start_date" value="{{ $dateFilters['start_date'] ?? '' }}"></label>
    <label><span class="form-label">Sampai tanggal pengajuan</span><input class="form-control" type="date" name="end_date" value="{{ $dateFilters['end_date'] ?? '' }}"></label>
    @if($selectedRegencyId)<input type="hidden" name="regency_id" value="{{ $selectedRegencyId }}">@endif
    <button class="btn btn-primary" type="submit">Filter tanggal</button>
    @if(!empty($dateFilters['start_date']) || !empty($dateFilters['end_date']) || $selectedRegencyId)
        <a class="btn btn-secondary" href="{{ route('straws.proposals') }}">Hapus filter</a>
    @endif
</form>
@if($user->isAdminProvinsi())
    <style>
        .proposal-regency-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
            gap: 12px;
        }
        .proposal-regency-card {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 14px;
            color: inherit;
            text-decoration: none;
            transition: border-color .15s ease, background-color .15s ease;
        }
        .proposal-regency-card:hover, .proposal-regency-card[aria-current="true"] {
            border-color: var(--primary);
            background: var(--bg-subtle);
        }
        .proposal-regency-card .proposal-count { color: var(--text-muted); font-size: 13px; }
    </style>
    @if($regencyCards->isNotEmpty())
        <section class="card card-pad stack" aria-label="Kabupaten/kota dengan pengajuan">
            <h2 class="card-title">Pengajuan per kabupaten/kota</h2>
            <div class="proposal-regency-grid">
                @foreach($regencyCards as $card)
                    <a class="proposal-regency-card"
                       href="{{ route('straws.proposals', array_merge(array_filter($dateFilters), ['regency_id' => $card['id']])) }}"
                       @if($selectedRegencyId === $card['id']) aria-current="true" @endif>
                        <strong>{{ $card['name'] }}</strong>
                        <span class="proposal-count">{{ $card['proposal_count'] }} pengajuan</span>
                        <span class="text-muted">Klik untuk membaca daftar usulan</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endif
<section class="card proposal-list" aria-label="Daftar usulan distribusi" x-data="{ openProposal: null }">
@forelse($proposals as $proposal)
    @php
        $verify = $user->isAdminProvinsi() && $user->can('manage-straws') && $proposal->status === 'diajukan';
        $initial = $user->hasRole('kabid') && $proposal->status === 'menunggu_kabid';
        $approve = $user->hasRole('kepala_dinas') && $proposal->status === 'menunggu_kepala_dinas';
        $remaining = $stock->all();
    @endphp
    <article class="proposal-entry">
        <button type="button" class="proposal-toggle"
                :aria-expanded="openProposal === {{ $proposal->id }}"
                aria-controls="proposal-body-{{ $proposal->id }}"
                @click="openProposal = openProposal === {{ $proposal->id }} ? null : {{ $proposal->id }}">
            <strong>{{ $proposal->regency->name }}</strong>
            <span>{{ preg_match('/^IB-[0-9]{8}-[0-9]{3,}$/', $proposal->letter) ? 'ID pengajuan' : 'Referensi' }} {{ $proposal->letter }}</span>
            <time datetime="{{ $proposal->letter_date }}">{{ \Carbon\Carbon::parse($proposal->letter_date)->locale('id')->translatedFormat('d M Y') }}</time>
            <span class="dose-total" title="Jumlah baris pengajuan">{{ count($proposal->items) }} baris</span>
            <span class="badge {{ $proposal->status === 'disetujui' ? 'badge-success' : ($proposal->status === 'dibatalkan' ? 'badge-danger' : 'badge-info') }}">{{ ucfirst(str_replace('_', ' ', $proposal->status)) }}</span>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
        </button>
        <div id="proposal-body-{{ $proposal->id }}" class="proposal-body" x-cloak
             x-show="openProposal === {{ $proposal->id }}">
            <form method="post" action="{{ route('straws.proposals.process', $proposal) }}">
                @csrf
                @php
                    $supplyRemaining = $supplyStock->all();
                @endphp
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Inseminator</th><th>Barang</th><th>Diminta</th>@if($verify)<th>Stok provinsi</th>@endif<th>Alokasi</th></tr></thead>
                        <tbody>
                        @foreach($proposal->items as $i => $line)
                            @php
                                $isSupply = ($line['type'] ?? 'ib') === 'non_ib';
                            @endphp
                            <tr>
                                <td>{{ $line['operator'] }}</td>
                                <td>{{ $isSupply ? $line['item'] : 'Straw · '.$line['breed'] }}</td>
                                <td>{{ number_format((float) $line['quantity'], $isSupply ? 3 : 0, ',', '.') }} {{ $isSupply ? $line['unit'] : 'dosis' }}</td>
                                @if($verify)
                                    @php
                                        $key = $isSupply ? $line['supply_id'] : $line['breed'];
                                        $available = $isSupply ? $supplyStock->get($key, 0) : $stock->get($key, 0);
                                        $remainingStock = $isSupply ? ($supplyRemaining[$key] ?? 0) : ($remaining[$key] ?? 0);
                                        $suggested = min((float) $line['quantity'], $remainingStock);
                                        if ($isSupply) {
                                            $supplyRemaining[$key] = $remainingStock - $suggested;
                                        } else {
                                            $remaining[$key] = $remainingStock - $suggested;
                                        }
                                    @endphp
                                    <td>{{ $available }}</td>
                                    <td><input aria-label="Alokasi {{ $line['operator'] }} {{ $isSupply ? $line['item'] : $line['breed'] }}" class="form-control" type="number" name="allocated[{{ $i }}]" min="0" max="{{ min($available, $line['quantity']) }}" step="{{ $isSupply ? '0.001' : '1' }}" required value="{{ $suggested }}"></td>
                                @else
                                    <td>{{ isset($line['allocated']) ? number_format((float) $line['allocated'], $isSupply ? 3 : 0, ',', '.').' '.($isSupply ? $line['unit'] : 'dosis') : '—' }}</td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($verify)<button class="btn btn-primary" name="action" value="verify">Verifikasi dan teruskan ke Kabid</button>@endif
                @if($initial)<button class="btn btn-primary" name="action" value="initial">Paraf Kabid</button>@endif
                @if($approve)<button class="btn btn-primary" name="action" value="approve">Setujui dan salurkan ke kabupaten/kota</button>@endif
            </form>
            @if($user->isAdminKabupaten() && (int) $proposal->regency_id === (int) $user->regency_id && $proposal->status === 'diajukan')
                <form method="post" action="{{ route('straws.proposals.cancel', $proposal) }}"
                      onsubmit="return confirm('Batalkan usulan ini? Tindakan ini tidak dapat dibatalkan.')">
                    @csrf
                    <button class="btn btn-secondary" type="submit">Batalkan usulan</button>
                </form>
            @endif
            @if($initial || $approve)
                <details><summary>Kembalikan ke provinsi</summary>
                    <form method="post" action="{{ route('straws.proposals.process', $proposal) }}">
                        @csrf
                        <label><span class="form-label">Alasan</span><input class="form-control" name="note" required maxlength="500"></label>
                        <button class="btn btn-secondary" name="action" value="return">Kirim untuk verifikasi ulang</button>
                    </form>
                </details>
            @endif
            <details><summary>Riwayat usulan</summary><ol>
                @foreach($proposal->history as $event)
                    <li>{{ $event['label'] }} · {{ $event['actor'] }} · {{ \Carbon\Carbon::parse($event['time'])->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA {{ $event['note'] }}</li>
                @endforeach
            </ol></details>
        </div>
    </article>
@empty
    <p class="card-pad text-muted">Belum ada usulan distribusi straw.</p>
@endforelse
</section>
{{ $proposals->links() }}
@endsection
