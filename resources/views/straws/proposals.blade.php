@extends('layouts.app')
@section('title', 'Usulan distribusi straw')
@section('content')
<header class="page-header"><h1 class="page-header-title">Usulan distribusi straw</h1></header>
@if($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
@if($user->isAdminKabupaten())
    <form class="card card-pad stack" method="post" action="{{ route('straws.proposals.store') }}"
          x-data="{ lines: @js(array_values((array) old('items', [['operator_id' => '', 'breed' => '', 'quantity' => '']]))) }">
        @csrf
        <h2 class="card-title">Ajukan permintaan kabupaten/kota</h2>
        <div class="grid-2">
            <label><span class="form-label">Nomor surat</span><input class="form-control" name="letter" required maxlength="100" value="{{ old('letter') }}"></label>
            <label><span class="form-label">Tanggal surat</span><input class="form-control" type="date" name="letter_date" required value="{{ old('letter_date', now()->toDateString()) }}"></label>
        </div>
        <template x-for="(line, i) in lines" :key="i">
            <div class="form-section">
                <div class="grid-3">
                    <label><span class="form-label">Inseminator</span><select class="form-select" :name="'items['+i+'][operator_id]'" x-model="line.operator_id" required>
                        <option value="">Pilih penerima</option>
                        @foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach
                    </select></label>
                    <label><span class="form-label">Rumpun straw</span><input class="form-control" list="proposal-breeds" :name="'items['+i+'][breed]'" x-model="line.breed" required maxlength="80"></label>
                    <label><span class="form-label">Permintaan (dosis)</span><input class="form-control" type="number" min="1" max="1000000" :name="'items['+i+'][quantity]'" x-model="line.quantity" required></label>
                </div>
                <button class="btn btn-secondary btn-sm" type="button" x-show="lines.length > 1" @click="lines.splice(i, 1)">Hapus baris</button>
            </div>
        </template>
        <datalist id="proposal-breeds">@foreach($breeds as $breed)<option value="{{ $breed }}">@endforeach</datalist>
        <div class="flex-row flex-wrap">
            <button class="btn btn-secondary" type="button" @click="lines.push({operator_id:'',breed:'',quantity:''})">Tambah baris</button>
            <button class="btn btn-primary">Ajukan usulan</button>
        </div>
    </form>
@endif
@forelse($proposals as $proposal)
    @php
        $verify = $user->isAdminProvinsi() && $user->can('manage-straws') && $proposal->status === 'diajukan';
        $initial = $user->hasRole('kabid') && $proposal->status === 'menunggu_kabid';
        $approve = $user->hasRole('kepala_dinas') && $proposal->status === 'menunggu_kepala_dinas';
        $remaining = $stock->all();
    @endphp
    <article class="card card-pad stack">
        <header>
            <h2 class="card-title">{{ $proposal->regency->name }} · {{ $proposal->letter }}</h2>
            <p>{{ $proposal->letter_date }} · {{ ucfirst(str_replace('_', ' ', $proposal->status)) }}</p>
        </header>
        <form method="post" action="{{ route('straws.proposals.process', $proposal) }}">
            @csrf
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Inseminator</th><th>Rumpun</th><th>Diminta (dosis)</th>@if($verify)<th>Stok provinsi</th>@endif<th>Alokasi (dosis)</th></tr></thead>
                    <tbody>
                    @foreach($proposal->items as $i => $line)
                        <tr>
                            <td>{{ $line['operator'] }}</td><td>{{ $line['breed'] }}</td><td>{{ $line['quantity'] }}</td>
                            @if($verify)
                                @php
                                    $available = $stock->get($line['breed'], 0);
                                    $suggested = min($line['quantity'], $remaining[$line['breed']] ?? 0);
                                    $remaining[$line['breed']] = ($remaining[$line['breed']] ?? 0) - $suggested;
                                @endphp
                                <td>{{ $available }}</td>
                                <td><input aria-label="Alokasi {{ $line['operator'] }} {{ $line['breed'] }}" class="form-control" type="number" name="allocated[{{ $i }}]" min="0" max="{{ min($available, $line['quantity']) }}" required value="{{ $suggested }}"></td>
                            @else
                                <td>{{ $line['allocated'] ?? '—' }}</td>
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
            </details>
        @endif
        <details><summary>Riwayat usulan</summary><ol>
            @foreach($proposal->history as $event)
                <li>{{ $event['label'] }} · {{ $event['actor'] }} · {{ \Carbon\Carbon::parse($event['time'])->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA {{ $event['note'] }}</li>
            @endforeach
        </ol></details>
    </article>
@empty
    <p class="card card-pad text-muted">Belum ada usulan distribusi straw.</p>
@endforelse
{{ $proposals->links() }}
@endsection
