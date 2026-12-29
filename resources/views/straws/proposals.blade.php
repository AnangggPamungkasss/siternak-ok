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
            'breeds' => array_fill(0, $breeds->count(), 0),
            'supplies' => $supplyItems->mapWithKeys(fn ($item) => [$item->id => 0])->all(),
            'collapsed' => false,
        ];
        $proposalRows = array_values((array) old('operator_rows', [$emptyProposalRow]));
        $operatorNames = $operators->mapWithKeys(fn ($operator) => [$operator->id => $operator->name])->all();
        $supplyNames = $supplyItems->mapWithKeys(fn ($item) => [$item->id => $item->name])->all();
    @endphp
    <style>
        .proposal-cards { gap: 12px; }
        .proposal-operator-card {
            border: 1px solid var(--border);
            border-left: 4px solid var(--primary);
            border-radius: 14px;
            padding: 14px;
            background: var(--surface, #fff);
        }
        .proposal-card-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }
        .proposal-card-heading strong { display: block; }
        .proposal-card-actions { display: flex; align-items: center; gap: 4px; }
        .proposal-card-icon {
            display: inline-grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
        }
        .proposal-card-icon:hover { background: var(--bg-subtle); color: var(--primary); }
        .proposal-card-icon:disabled { opacity: .45; cursor: not-allowed; }
        .proposal-card-icon.remove { color: var(--danger); }
        .proposal-card-summary {
            margin: 5px 0 0;
            color: var(--text-muted);
            font-size: 13px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 60ch;
        }
        .proposal-operator-select { margin-bottom: 14px; }
        .proposal-needs-title { margin: 0 0 10px; font-size: 14px; font-weight: 700; }
        .proposal-quantity-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        .proposal-quantity { min-width: 0; }
        .proposal-quantity-label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .proposal-stepper {
            display: flex;
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface, #fff);
        }
        .proposal-stepper button {
            flex: 0 0 36px;
            height: 42px;
            border: 0;
            background: var(--bg-subtle);
            color: var(--text-muted);
            cursor: pointer;
        }
        .proposal-stepper button:disabled { opacity: .45; cursor: not-allowed; }
        .proposal-stepper input {
            width: 100%;
            min-width: 0;
            height: 42px;
            padding: 0 4px;
            border: 0;
            border-radius: 0;
            text-align: center;
        }
        .proposal-stepper input:focus { outline: 2px solid var(--primary); outline-offset: -2px; }
        .proposal-add-row {
            width: 100%;
            min-height: 46px;
            border: 1px dashed var(--primary);
            border-radius: 12px;
            background: transparent;
            color: var(--primary);
            font-weight: 700;
            cursor: pointer;
        }
        .proposal-form-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }
        .proposal-action-buttons { display: flex; gap: 8px; }
        .proposal-form-actions .btn { min-height: 44px; }
        @media (min-width: 600px) and (max-width: 1023px) {
            .proposal-quantity-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 599px) {
            .proposal-quantity-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px 8px; }
            .proposal-operator-card { padding: 12px; }
            .proposal-operator-select { margin-bottom: 12px; }
            .proposal-form-actions {
                position: sticky;
                bottom: 0;
                z-index: 20;
                flex-direction: column;
                align-items: stretch;
                margin: 0 -16px -16px;
                padding: 10px 16px max(10px, env(safe-area-inset-bottom));
                border-top: 1px solid var(--border);
                background: var(--surface, #fff);
                box-shadow: 0 -6px 18px #102a2012;
            }
            .proposal-action-buttons { display: grid; grid-template-columns: .8fr 1.2fr; }
            .proposal-action-buttons .btn { width: 100%; }
        }
        @media (max-width: 360px) {
            .proposal-stepper button { flex-basis: 30px; }
            .proposal-quantity-label { font-size: 11px; }
        }
    </style>
    <form class="card card-pad stack" method="post" action="{{ route('straws.proposals.store') }}"
          x-data="{
              rows: @js($proposalRows),
              breedNames: @js($breeds->values()),
              operatorNames: @js($operatorNames),
              supplyNames: @js($supplyNames),
              newRow() { return @js($emptyProposalRow); },
              operatorName(id) { return this.operatorNames[id] || 'Pilih inseminator'; },
              operatorCount() { return this.rows.filter(row => row.operator_id).length; },
              copyPreviousNeeds(rowIndex) {
                  const previous = this.rows[rowIndex - 1];
                  const current = this.rows[rowIndex];
                  current.breeds = [...previous.breeds];
                  current.supplies = {...previous.supplies};
              },
              summary(row) {
                  const entries = [];
                  (row.breeds || []).forEach((quantity, index) => {
                      if (Number(quantity) > 0) entries.push(`${this.breedNames[index]} (${quantity})`);
                  });
                  Object.entries(row.supplies || {}).forEach(([id, quantity]) => {
                      if (Number(quantity) > 0) entries.push(`${this.supplyNames[id]} (${quantity})`);
                  });
                  return entries.length ? entries.join(', ') : 'Belum ada jumlah';
              },
              adjust(value, direction, step) {
                  return Math.max(0, Number(((Number(value) || 0) + direction * step).toFixed(3)));
              }
          }">
        @csrf
        <h2 class="card-title">Ajukan permintaan kabupaten/kota</h2>
        <p class="text-muted">Sistem membuat ID saat pengajuan dikirim. Nomor urut berlaku untuk seluruh provinsi dan dimulai dari 001 setiap bulan.</p>
        <div class="stack proposal-cards">
            <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                <article class="proposal-operator-card">
                    <header class="proposal-card-heading">
                        <div>
                            <strong x-text="'Inseminator #' + (rowIndex + 1) + ': ' + operatorName(row.operator_id)"></strong>
                            <p class="proposal-card-summary" x-show="row.collapsed" x-text="summary(row)"></p>
                        </div>
                        <div class="proposal-card-actions">
                            <button type="button" class="proposal-card-icon remove" x-show="rows.length > 1"
                                    :aria-label="'Hapus inseminator ' + (rowIndex + 1)" title="Hapus inseminator"
                                    @click="rows.splice(rowIndex, 1)">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="proposal-card-icon"
                                    :aria-expanded="!row.collapsed"
                                    :disabled="!row.operator_id"
                                    :aria-label="row.collapsed ? 'Buka rincian inseminator' : 'Tutup rincian inseminator'"
                                    @click="row.collapsed = !row.collapsed">
                                <i class="fa-solid" :class="row.collapsed ? 'fa-chevron-down' : 'fa-chevron-up'" aria-hidden="true"></i>
                            </button>
                        </div>
                    </header>
                    <div x-show="!row.collapsed">
                        <label class="proposal-operator-select">
                            <span class="form-label">Nama inseminator</span>
                            <select class="form-select" :name="'operator_rows['+rowIndex+'][operator_id]'" x-model="row.operator_id" required>
                                <option value="">Pilih inseminator</option>
                                @foreach($operators as $operator)
                                    <option value="{{ $operator->id }}"
                                            :disabled="rows.some((other, otherIndex) => otherIndex !== rowIndex && String(other.operator_id) === '{{ $operator->id }}')">
                                        {{ $operator->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <button x-show="rowIndex > 0" type="button" class="btn btn-secondary"
                                @click="copyPreviousNeeds(rowIndex)">
                            <i class="fa-solid fa-copy" aria-hidden="true"></i> Salin kebutuhan kartu sebelumnya
                        </button>
                        <h3 class="proposal-needs-title"><i class="fa-solid fa-cube" aria-hidden="true"></i> Kebutuhan sarana & semen</h3>
                        <div class="proposal-quantity-grid">
                            @foreach($breeds as $column => $breed)
                                <label class="proposal-quantity">
                                    <span class="proposal-quantity-label">{{ $breed }}</span>
                                    <div class="proposal-stepper">
                                        <button type="button" aria-label="Kurangi dosis {{ $breed }}"
                                                :disabled="Number(row.breeds[{{ $column }}] || 0) <= 0"
                                                @click="row.breeds[{{ $column }}] = adjust(row.breeds[{{ $column }}], -1, 1)">
                                            <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                        </button>
                                        <input type="number" min="0" max="1000000" step="1"
                                               :name="'operator_rows['+rowIndex+'][breeds][{{ $column }}]'"
                                               x-model.number="row.breeds[{{ $column }}]" aria-label="{{ $breed }} (dosis)">
                                        <button type="button" aria-label="Tambah dosis {{ $breed }}"
                                                @click="row.breeds[{{ $column }}] = adjust(row.breeds[{{ $column }}], 1, 1)">
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </label>
                            @endforeach
                            @foreach($supplyItems as $item)
                                <label class="proposal-quantity">
                                    <span class="proposal-quantity-label">{{ $item->name }} <small>({{ $item->unit }})</small></span>
                                    <div class="proposal-stepper">
                                        <button type="button" aria-label="Kurangi {{ $item->name }}"
                                                :disabled="Number(row.supplies[{{ $item->id }}] || 0) <= 0"
                                                @click="row.supplies[{{ $item->id }}] = adjust(row.supplies[{{ $item->id }}], -1, 0.001)">
                                            <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                        </button>
                                        <input type="number" min="0" max="1000000" step="0.001"
                                               :name="'operator_rows['+rowIndex+'][supplies][{{ $item->id }}]'"
                                               x-model.number="row.supplies[{{ $item->id }}]"
                                               aria-label="{{ $item->name }} ({{ $item->unit }})">
                                        <button type="button" aria-label="Tambah {{ $item->name }}"
                                                @click="row.supplies[{{ $item->id }}] = adjust(row.supplies[{{ $item->id }}], 1, 0.001)">
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </article>
            </template>
        </div>
        <button class="proposal-add-row" type="button" @click="rows.push(newRow())">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah inseminator / baris baru
        </button>
        <div class="proposal-form-actions">
            <span class="proposal-total">Total: <strong x-text="operatorCount()"></strong> inseminator</span>
            <div class="proposal-action-buttons">
                <a class="btn btn-secondary" href="{{ route('straws.proposals') }}"
                   onclick="return confirm('Buang isian usulan yang belum disimpan?')">Batal</a>
                <button class="btn btn-primary" type="submit">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Semua
                </button>
            </div>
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
