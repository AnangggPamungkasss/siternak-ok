@extends('layouts.app')

@section('title', 'Detail Anak Sapi - ' . $calf->calf_nik)

@section('content')
<div class="container-medium stack">

    <div class="flex-between">
        <a href="{{ route('calves.index') }}" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Data Anak Sapi</span>
        </a>

        @can('update', $calf)
            <a href="{{ route('calves.edit', $calf->id) }}" class="btn btn-warning">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                <span>Edit Data</span>
            </a>
        @endcan
    </div>

    <div class="card card-pad stack">
        <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 14px;">
            <div class="flex-row" style="gap: 14px;">
                <div class="brand-mark" style="width: 46px; height: 46px; font-size: 20px;">
                    <i class="fa-solid fa-baby-carriage" aria-hidden="true"></i>
                </div>
                <div>
                    <h1 class="page-header-title">
                        <span>{{ $calf->name ?? 'Anak Sapi' }}</span>
                        <span class="badge {{ $calf->gender === 'Jantan' ? 'badge-info' : 'badge-warning' }}">{{ $calf->gender }}</span>
                    </h1>
                    <p class="text-xs text-muted font-mono tabular-nums" style="margin-top: 3px;">
                        NIK: <strong class="text-primary">{{ $calf->calf_nik }}</strong>
                    </p>
                </div>
            </div>

            @if($calf->is_promoted)
                <div class="sub-box flex-row" style="background: var(--primary-soft); border-color: var(--primary-border);">
                    <i class="fa-solid fa-circle-check text-primary" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold text-xs">Sudah Dipromosikan</div>
                        <a href="{{ route('cows.show', $calf->promoted_cow_id) }}" class="text-xs text-primary fw-600">Lihat Profil Sapi Siap IB</a>
                    </div>
                </div>
            @elseif($calf->gender === 'Betina' && $calf->condition !== 'Mati' && auth()->user()?->can('update', $calf))
                <form action="{{ route('calves.promote', $calf->id) }}" method="POST" onsubmit="return confirm('Promosikan anak sapi betina ini menjadi Sapi Siap IB dewasa?')">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        <span>Tarik Data ke Sapi Siap IB</span>
                    </button>
                </form>
            @endif
        </div>

        <div class="grid-2">
            <div class="sub-box stack-xs">
                <h2 class="text-xs fw-bold text-primary" style="text-transform: uppercase;">
                    <i class="fa-solid fa-cake-candles" aria-hidden="true"></i> Informasi Kelahiran
                </h2>
                <div class="kv-row tabular-nums">
                    <span class="kv-label">Tanggal Lahir:</span>
                    <span class="kv-value">{{ $calf->birth_date ? $calf->birth_date->format('d F Y') : '-' }}</span>
                </div>
                <div class="kv-row tabular-nums">
                    <span class="kv-label">Berat Lahir:</span>
                    <span class="kv-value text-primary">{{ $calf->birth_weight ? $calf->birth_weight . ' kg' : '-' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Ras / Rumpun:</span>
                    <span class="kv-value">{{ $calf->breed ?? ($calf->motherCow->breed ?? 'Limosin') }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Kondisi Lahir:</span>
                    <span class="kv-value">{{ $calf->condition === 'Mati' ? 'Mati' : $calf->birth_status.' · '.$calf->condition }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Catatan Tambahan:</span>
                    <span class="kv-value">{{ $calf->notes ?? '-' }}</span>
                </div>
            </div>

            <div class="sub-box stack-xs">
                <h2 class="text-xs fw-bold text-primary" style="text-transform: uppercase;">
                    <i class="fa-solid fa-dna" aria-hidden="true"></i> Silsilah &amp; Induk Utama
                </h2>
                <div class="kv-row">
                    <span class="kv-label">Induk Sapi:</span>
                    <span class="kv-value">
                        <a href="{{ route('cows.show', $calf->motherCow->id ?? 0) }}" class="text-primary tabular-nums">
                            {{ $calf->motherCow->name ?? '-' }} ({{ $calf->motherCow->cow_nik ?? '-' }})
                        </a>
                    </span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Pemilik / Peternak:</span>
                    <span class="kv-value">{{ $calf->motherCow->farmer->name ?? '-' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">No. HP:</span>
                    <span class="kv-value tabular-nums">
                        @can('view-farmer-private-data')
                        @if(!empty($calf->motherCow->farmer->phone))
                            <a href="tel:{{ $calf->motherCow->farmer->phone }}" class="text-primary">
                                <i class="fa-solid fa-phone" aria-hidden="true"></i> {{ $calf->motherCow->farmer->phone }}
                            </a>
                        @else
                            -
                        @endif
                        @else
                            Data pribadi terlindungi
                        @endcan
                    </span>
                </div>
                @can('view-farmer-private-data')
                <div class="kv-row">
                    <span class="kv-label">NIK Peternak:</span>
                    <span class="kv-value text-warning font-mono tabular-nums">{{ $calf->motherCow->farmer->nik ?? '-' }}</span>
                </div>
                @endcan
                <div class="kv-row">
                    <span class="kv-label">Kode Straw Pejantan:</span>
                    <span class="kv-value text-teal font-mono">{{ $calf->pregnancyRecord->semen_code ?? '-' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Petugas Inseminator:</span>
                    <span class="kv-value">{{ $calf->pregnancyRecord->officer_name ?? '-' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Lokasi Wilayah:</span>
                    <span class="kv-value">{{ $calf->motherCow->regency->name ?? '-' }}, Kec. {{ $calf->motherCow->district->name ?? '-' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Alamat Lengkap:</span>
                    <span class="kv-value">{{ auth()->user()?->can('update', $calf) ? ($calf->motherCow->farmer->address ?? '-') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
