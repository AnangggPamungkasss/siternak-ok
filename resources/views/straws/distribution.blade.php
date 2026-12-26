@extends('layouts.app')

@section('title', 'Stok distribusi inseminator')
@section('content')
<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-header-title">Stok distribusi inseminator</h1>
            <p class="page-header-sub">Distribusi 2026 dalam dosis. Pemakaian mencakup rekap Excel dan IB yang dicatat menggunakan stok distribusi.</p>
        </div>
        <a href="{{ route('straws.index') }}" class="btn btn-secondary">Master straw</a>
    </div>
    <form class="card card-pad" method="get">
        <label for="recipient">Cari penerima atau wilayah</label>
        <input class="form-control" type="search" id="recipient" name="search" value="{{ $search }}" maxlength="100">
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="card card-pad" style="overflow-x:auto">
        <table class="data-table">
            <thead><tr><th>Wilayah</th><th>Penerima</th><th>Rumpun</th><th>Masuk</th><th>Keluar (rekap)</th><th>Keluar (IB baru)</th><th>Sisa tercatat</th></tr></thead>
            <tbody>
            @forelse($stocks as $stock)
                <tr>
                    <td>{{ $stock->regency ?: 'Belum teridentifikasi' }}</td>
                    <td>{{ $stock->recipient }} @if($stock->recipient_type !== 'perorangan') (wilayah/kegiatan) @endif</td>
                    <td>{{ $stock->breed }}</td><td>{{ $stock->received }}</td><td>{{ $stock->historical_usage }}</td><td>{{ $stock->new_usage }}</td>
                    <td>{{ $stock->received - $stock->historical_usage - $stock->new_usage }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada data yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="text-muted">Saldo negatif menunjukkan pemakaian melebihi penerimaan yang tercatat untuk nama, wilayah, dan rumpun tersebut.</p>
        {{ $stocks->links() }}
    </div>
</div>
@endsection
