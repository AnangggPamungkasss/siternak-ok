@extends('layouts.app')
@section('title', 'Usulan distribusi straw')
@section('content')
<header class="page-header"><h1 class="page-header-title">Usulan distribusi straw</h1></header>
@if($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
@if($user->isAdminKabupaten())
    <style>
        .st-module .form-section.proposal-line {
            display: grid;
            grid-template-columns: minmax(9rem, .8fr) minmax(0, 1.2fr) minmax(0, 1fr) minmax(10rem, .75fr) auto;
            align-items: end;
            gap: 10px;
            padding: 10px 14px;
        }
        .st-module .stack > .proposal-line + .proposal-line { margin-top: 8px; }
        .proposal-line label { min-width: 0; }
        .proposal-line .remove-line {
            width: 40px;
            height: 46px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--danger);
            font-size: 26px;
            cursor: pointer;
        }
        .proposal-line .remove-line:hover { background: #dc354516; }
        @media (max-width: 900px) {
            .st-module .form-section.proposal-line { grid-template-columns: minmax(0, 1fr) auto; }
            .proposal-line label:nth-child(-n+2) { grid-column: 1 / -1; }
        }
    </style>
    <form class="card card-pad stack" method="post" action="{{ route('straws.proposals.store') }}"
          x-data="{ lines: @js(array_values((array) old('items', [['type' => 'ib', 'operator_id' => '', 'breed' => '', 'supply_id' => '', 'quantity' => '']]))) }">
        @csrf
        <h2 class="card-title">Ajukan permintaan kabupaten/kota</h2>
        <p class="text-muted">Sistem membuat ID saat pengajuan dikirim. Nomor urut berlaku untuk seluruh provinsi dan dimulai dari 001 setiap bulan.</p>
        <template x-for="(line, i) in lines" :key="i">
            <div class="form-section proposal-line">
                <label><span class="form-label">Jenis barang</span><select class="form-select" :name="'items['+i+'][type]'" x-model="line.type" required>
                    <option value="ib">Barang IB (straw)</option>
                    <option value="non_ib">Barang Non-IB</option>
                </select></label>
                <label><span class="form-label">Inseminator</span><select class="form-select" :name="'items['+i+'][operator_id]'" x-model="line.operator_id" required>
                    <option value="">Pilih penerima</option>
                    @foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach
                </select></label>
                <label x-show="line.type === 'ib'"><span class="form-label">Rumpun straw</span><input class="form-control" list="proposal-breeds" :name="'items['+i+'][breed]'" x-model="line.breed" :required="line.type === 'ib'" maxlength="80"></label>
                <label x-show="line.type === 'non_ib'"><span class="form-label">Barang non-IB</span><select class="form-select" :name="'items['+i+'][supply_id]'" x-model="line.supply_id" :required="line.type === 'non_ib'">
                    <option value="">Pilih barang</option>
                    @foreach($supplyItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>@endforeach
                </select></label>
                <label><span class="form-label" x-text="line.type === 'ib' ? 'Permintaan (dosis)' : 'Permintaan (jumlah)'"></span><input class="form-control" type="number" min="0.001" max="1000000" :step="line.type === 'ib' ? '1' : '0.001'" :name="'items['+i+'][quantity]'" x-model="line.quantity" required></label>
                <button type="button" class="remove-line" x-show="lines.length > 1"
                        :aria-label="'Hapus baris ' + (i + 1)" title="Hapus baris"
                        @click="lines.splice(i, 1)">&times;</button>
            </div>
        </template>
        <datalist id="proposal-breeds">@foreach($breeds as $breed)<option value="{{ $breed }}">@endforeach</datalist>
        <div class="flex-row flex-wrap">
            <button class="btn btn-secondary" type="button" @click="lines.push({type:'ib',operator_id:'',breed:'',supply_id:'',quantity:''})">Tambah baris</button>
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
    <button class="btn btn-primary" type="submit">Filter tanggal</button>
    @if(!empty($dateFilters['start_date']) || !empty($dateFilters['end_date']))
        <a class="btn btn-secondary" href="{{ route('straws.proposals') }}">Hapus filter</a>
    @endif
</form>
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
            <span class="badge {{ $proposal->status === 'disetujui' ? 'badge-success' : 'badge-info' }}">{{ ucfirst(str_replace('_', ' ', $proposal->status)) }}</span>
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
            @if($initial || $approve)
                <details><summary>Kembalikan ke provinsi</summary>
                    <form method="post" action="{{ route('straws.proposals.process', $proposal) }}">
                        @csrf
                        <label><span class="form-label">Alasan</span><input class="form-control" name="note" required maxlength="500"></label>
                        <button class="btn btn-secondary" name="action" value="return">Kirim untuk verifikasi ulang</button>
                    </form>
                </article>
            @endif
            <details><summary>Riwayat usulan</summary><ol>
                @foreach($proposal->history as $event)
                    <li>{{ $event['label'] }} · {{ $event['actor'] }} · {{ \Carbon\Carbon::parse($event['time'])->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA {{ $event['note'] }}</li>
                @endforeach
            </ol></details>
        </div>
    </details>
@empty
    <p class="card-pad text-muted">Belum ada usulan distribusi straw.</p>
@endforelse
</section>
{{ $proposals->links() }}
@endsection
