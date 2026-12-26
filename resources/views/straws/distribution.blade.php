@extends('layouts.app')

@section('title', 'Stok dan distribusi straw')
@section('content')
<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-header-title">Stok dan distribusi straw</h1>
            <p class="page-header-sub">Mutasi berjenjang Gudang Provinsi → Kabupaten/Kota → Inseminator. Saldo Excel tanpa identitas bull/batch ditandai sebagai batch belum tercatat.</p>
        </div>
        <a href="{{ route('straws.index') }}" class="btn btn-secondary">Master straw</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if($canTransferToRegency)
        <form action="{{ route('straws.distribution.regency') }}" method="POST" class="card card-pad stack-sm">
            @csrf
            <h2 class="card-title">Salurkan stok provinsi ke kabupaten/kota</h2>
            <div class="grid-2">
                <label class="form-label">Kabupaten/kota tujuan
                    <select name="regency_id" class="form-select" required>
                        <option value="">Pilih wilayah</option>
                        @foreach($regencies as $regency)
                            <option value="{{ $regency->id }}" @selected(old('regency_id') == $regency->id)>{{ $regency->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-label">Rumpun dan bull/batch
                    <select name="stock_item" class="form-select" required>
                        <option value="">Pilih stok tersedia</option>
                        @foreach($transferOptions as $item)
                            <option value="{{ $item->item_key }}" @selected(old('stock_item') === $item->item_key)>
                                {{ $item->breed }} · {{ $item->batch_label }} · {{ number_format($item->quantity) }} dosis
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="form-label">Jumlah dosis
                    <input class="form-control" type="number" name="quantity" min="1" max="1000000" value="{{ old('quantity') }}" required>
                </label>
                <label class="form-label">Catatan
                    <input class="form-control" type="text" name="notes" maxlength="500" value="{{ old('notes') }}">
                </label>
            </div>
            <button class="btn btn-primary" type="submit">Catat penyaluran</button>
        </form>
    @elseif($canTransferToInseminator)
        <form action="{{ route('straws.distribution.inseminator') }}" method="POST" class="card card-pad stack-sm">
            @csrf
            <h2 class="card-title">Salurkan stok kabupaten/kota ke inseminator</h2>
            <div class="grid-2">
                <label class="form-label">Inseminator tujuan
                    <select name="operator_id" class="form-select" required>
                        <option value="">Pilih inseminator</option>
                        @foreach($operators as $operator)
                            <option value="{{ $operator->id }}" @selected(old('operator_id') == $operator->id)>{{ $operator->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-label">Rumpun dan bull/batch
                    <select name="stock_item" class="form-select" required>
                        <option value="">Pilih stok tersedia</option>
                        @foreach($transferOptions as $item)
                            <option value="{{ $item->item_key }}" @selected(old('stock_item') === $item->item_key)>
                                {{ $item->breed }} · {{ $item->batch_label }} · {{ number_format($item->quantity) }} dosis
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="form-label">Jumlah dosis
                    <input class="form-control" type="number" name="quantity" min="1" max="1000000" value="{{ old('quantity') }}" required>
                </label>
                <label class="form-label">Catatan
                    <input class="form-control" type="text" name="notes" maxlength="500" value="{{ old('notes') }}">
                </label>
            </div>
            <button class="btn btn-primary" type="submit">Catat penyaluran</button>
        </form>
    @endif

    <form class="card card-pad" method="get">
        <label for="stock-search">Cari wilayah, rumpun, atau batch</label>
        <input class="form-control" type="search" id="stock-search" name="search" value="{{ $search }}" maxlength="100">
        <button class="btn btn-secondary">Cari</button>
    </form>

    <div class="card card-pad" style="overflow-x:auto">
        <h2 class="card-title">Saldo stok</h2>
        <table class="data-table">
            <thead><tr><th>Lokasi</th><th>Rumpun</th><th>Bull/batch</th><th>Sisa (dosis)</th></tr></thead>
            <tbody>
            @forelse($balances as $balance)
                <tr>
                    <td>{{ $balance->location_label }}</td>
                    <td>{{ $balance->breed }}</td>
                    <td>{{ $balance->batch_label }}</td>
                    <td class="{{ $balance->quantity < 0 ? 'text-danger fw-bold' : '' }}">{{ number_format($balance->quantity) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada saldo stok yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="text-muted">Defisit pada baris impor adalah selisih historis Excel. Transaksi baru tetap ditolak jika saldo sumber tidak mencukupi.</p>
    </div>

    <div class="card card-pad" style="overflow-x:auto">
        <h2 class="card-title">Riwayat transaksi stok</h2>
        <table class="data-table">
            <thead><tr><th>Waktu</th><th>Jenis</th><th>Rumpun / batch</th><th>Jumlah</th><th>Dari</th><th>Ke</th><th>Petugas</th><th>Catatan</th></tr></thead>
            <tbody>
            @forelse($movements as $movement)
                <tr>
                    <td>{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($movement->movement_type)) }}</td>
                    <td>{{ $movement->breed }} · {{ $movement->bull_straw_label }}</td>
                    <td>{{ number_format($movement->quantity) }}</td>
                    <td>{{ $movement->from_label ?: 'Saldo awal' }}</td>
                    <td>{{ $movement->to_label ?: 'Keluar stok' }}</td>
                    <td>{{ $movement->performer?->name ?: 'Impor data' }}</td>
                    <td>{{ $movement->notes }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada transaksi stok.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $movements->links() }}
    </div>
</div>
@endsection
