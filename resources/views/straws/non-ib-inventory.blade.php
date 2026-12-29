@extends('layouts.app')
@section('title', 'Stok barang non-IB')
@section('content')
<header class="page-header"><h1 class="page-header-title">Stok barang non-IB</h1></header>
<nav class="flex-row flex-wrap" aria-label="Jenis barang">
    <a class="btn btn-secondary" href="{{ route('straws.index') }}">Barang IB (straw)</a>
    <a class="btn btn-primary" href="{{ route('straws.non-ib.index') }}" aria-current="page">Barang Non-IB</a>
    @if($user->isAdminProvinsi() || $user->isAdminKabupaten())
        <a class="btn btn-secondary" href="{{ route('straws.proposals') }}">Usulan distribusi</a>
    @endif
</nav>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

@if($canManage)
    <section class="card card-pad stack">
        <h2 class="card-title">Tambah barang non-IB</h2>
        <form method="post" action="{{ route('straws.non-ib.items.store') }}" class="form-grid">
            @csrf
            <label><span class="form-label">Nama barang</span><input class="form-control" name="name" required maxlength="100" value="{{ old('name') }}"></label>
            <label><span class="form-label">Satuan</span><input class="form-control" name="unit" required maxlength="30" placeholder="Contoh: pasang, lembar, liter" value="{{ old('unit') }}"></label>
            <label><span class="form-label">Pencatatan penggunaan</span>
                <select class="form-select" name="usage_mode" required>
                    <option value="per_ib">Saat input IB</option>
                    <option value="manual">Manual / berkala</option>
                </select>
            </label>
            <label><span class="form-label">Stok awal</span><input class="form-control" type="number" name="initial_stock" min="0" max="1000000" step="0.001" value="0"></label>
            <div><button class="btn btn-primary" type="submit">Tambah barang</button></div>
        </form>
    </section>
@endif

<section class="card card-pad stack">
    <h2 class="card-title">{{ $user->isAdminProvinsi() ? 'Barang dan stok gudang provinsi' : 'Saldo perlengkapan' }}</h2>
    @if($items->isEmpty())
        <p class="text-muted">Belum ada barang non-IB.</p>
    @else
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Barang</th><th>Satuan</th><th>Pencatatan penggunaan</th>
                @if($user->isAdminProvinsi())
                    <th>Stok provinsi</th><th>Saldo distribusi</th>@if($canManage)<th>Tambah stok</th>@endif
                @else<th>Lokasi</th><th>Saldo</th>@endif
            </tr></thead>
            <tbody>
            @foreach($items as $item)
                @php
                    $provinceBalance = $provinceBalances->firstWhere('non_ib_item_id', $item->id);
                    $itemBalances = $balances->where('non_ib_item_id', $item->id);
                    $distributedBalances = $itemBalances->where('location_type', '!=', 'province');
                @endphp
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->unit }}</td>
                    <td>{{ $item->usage_mode === 'per_ib' ? 'Saat input IB' : 'Manual / berkala' }}</td>
                    @if($user->isAdminProvinsi())
                        <td>{{ number_format((float) ($provinceBalance?->quantity ?? 0), 3, ',', '.') }} {{ $item->unit }}</td>
                        <td>
                            <strong>{{ number_format((float) $distributedBalances->sum('quantity'), 3, ',', '.') }} {{ $item->unit }}</strong>
                            @foreach($distributedBalances->where('quantity', '>', 0) as $balance)
                                <div class="text-xs text-muted">
                                    {{ $balance->location_type === 'regency' ? ($balance->regency?->name ?? 'Kabupaten/kota') : 'Inseminator '.($balance->user?->name ?? '') }}:
                                    {{ number_format((float) $balance->quantity, 3, ',', '.') }}
                                </div>
                            @endforeach
                        </td>
                        @if($canManage)
                            <td><form method="post" action="{{ route('straws.non-ib.items.restock', $item) }}" class="flex-row">
                                @csrf
                                <input class="form-control" type="number" name="quantity" aria-label="Jumlah stok masuk {{ $item->name }}" min="0.001" step="0.001" required>
                                <button class="btn btn-secondary" type="submit">Catat stok masuk</button>
                            </form></td>
                        @endif
                    @else
                        <td>
                            @forelse($itemBalances->where('quantity', '>', 0) as $balance)
                                <div>{{ $balance->location_type === 'regency' ? ($balance->regency?->name ?? 'Kabupaten/kota') : 'Inseminator '.($balance->user?->name ?? '') }}</div>
                            @empty
                                —
                            @endforelse
                        </td>
                        <td>{{ number_format((float) $itemBalances->sum('quantity'), 3, ',', '.') }} {{ $item->unit }}</td>
                    @endif
                </tr>
                @if($canManage)
                    <tr><td colspan="6">
                        <form method="post" action="{{ route('straws.non-ib.items.update', $item) }}" class="flex-row flex-wrap">
                            @csrf @method('put')
                            <label><span class="form-label">Nama</span><input class="form-control" name="name" required maxlength="100" value="{{ $item->name }}"></label>
                            <label><span class="form-label">Satuan</span><input class="form-control" name="unit" required maxlength="30" value="{{ $item->unit }}"></label>
                            <label><span class="form-label">Pemakaian</span><select class="form-select" name="usage_mode" aria-label="Pencatatan penggunaan">
                                <option value="per_ib" @selected($item->usage_mode === 'per_ib')>Saat input IB</option>
                                <option value="manual" @selected($item->usage_mode === 'manual')>Manual / berkala</option>
                            </select></label>
                            <label><span class="form-label">Status</span><select class="form-select" name="is_active" aria-label="Status barang">
                                <option value="1" @selected($item->is_active)>Aktif</option>
                                <option value="0" @selected(!$item->is_active)>Nonaktif</option>
                            </select></label>
                            <button class="btn btn-secondary" type="submit">Simpan pengaturan</button>
                        </form>
                    </td></tr>
                @endif
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>

@if($user->isAdminKabupaten())
    <section class="card card-pad stack">
        <h2 class="card-title">Salurkan stok ke inseminator</h2>
        <form method="post" action="{{ route('straws.non-ib.transfer') }}" class="form-grid">
            @csrf
            <label><span class="form-label">Inseminator</span><select class="form-select" name="operator_id" required>
                <option value="">Pilih penerima</option>
                @foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach
            </select></label>
            <label><span class="form-label">Barang</span><select class="form-select" name="non_ib_item_id" required>
                <option value="">Pilih barang</option>
                @foreach($items->where('is_active', true) as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>@endforeach
            </select></label>
            <label><span class="form-label">Jumlah</span><input class="form-control" type="number" name="quantity" min="0.001" max="1000000" step="0.001" required></label>
            <div><button class="btn btn-primary" type="submit">Salurkan barang</button></div>
        </form>
    </section>
@endif

@if($user->isOperator())
    @php
        $manualItems = $items->where('usage_mode', 'manual')->where('is_active', true);
    @endphp
    @if($manualItems->isNotEmpty())
        <section class="card card-pad stack">
            <h2 class="card-title">Catat pemakaian berkala</h2>
            <p class="text-muted">Gunakan untuk pemakaian barang yang tidak dicatat pada setiap input IB, seperti N2.</p>
            <form method="post" action="{{ route('straws.non-ib.usage') }}" class="form-grid">
                @csrf
                <label><span class="form-label">Barang</span><select class="form-select" name="non_ib_item_id" required>
                    <option value="">Pilih barang</option>
                    @foreach($manualItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>@endforeach
                </select></label>
                <label><span class="form-label">Jumlah dipakai</span><input class="form-control" type="number" name="quantity" min="0.001" max="1000000" step="0.001" required></label>
                <label><span class="form-label">Catatan / periode</span><input class="form-control" name="notes" maxlength="500" placeholder="Contoh: pengisian N2 dua mingguan"></label>
                <div><button class="btn btn-primary" type="submit">Catat pemakaian</button></div>
            </form>
        </section>
    @endif
@endif

<section class="card card-pad stack">
    <h2 class="card-title">Riwayat stok dan pemakaian</h2>
    @if($movements->isEmpty())
        <p class="text-muted">Belum ada transaksi barang non-IB.</p>
    @else
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Tanggal</th><th>Barang</th><th>Transaksi</th><th>Dari</th><th>Ke</th><th>Jumlah</th><th>Petugas</th></tr></thead>
            <tbody>@foreach($movements as $movement)
                <tr>
                    <td>{{ $movement->created_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</td>
                    <td>{{ $movement->item->name }}</td>
                    <td>{{ $movement->movement_type === 'usage' ? 'Pemakaian' : ($movement->movement_type === 'restock' ? 'Stok masuk' : 'Distribusi') }}</td>
                    <td>{{ $movement->from_label ?? '—' }}</td><td>{{ $movement->to_label ?? '—' }}</td>
                    <td>{{ number_format((float) $movement->quantity, 3, ',', '.') }} {{ $movement->item->unit }}</td>
                    <td>{{ $movement->performer?->name ?? '—' }}</td>
                </tr>
            @endforeach</tbody>
        </table></div>
    @endif
</section>
@endsection
