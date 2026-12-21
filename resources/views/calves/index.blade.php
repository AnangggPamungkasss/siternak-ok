@extends('layouts.app')

@section('title', 'Data Pedet & Kelahiran Terpadu')

@section('content')
<div class="stack">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-baby-carriage text-primary" aria-hidden="true"></i>
                <span>Data Pedet &amp; Kelahiran</span>
            </h1>
            <p class="page-header-sub">
                Menu terpadu rekapitulasi kelahiran pedet hasil Inseminasi Buatan (IB), promosi pedet betina menjadi akseptor siap IB, serta ekspor Excel (.xlsx) dan PDF.
            </p>
        </div>

        <div class="page-header-actions">
            <a href="{{ route('calves.excel', request()->query()) }}" class="btn btn-primary">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <a href="{{ route('calves.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                <i class="fa-solid fa-file-pdf text-danger" aria-hidden="true"></i>
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    {{-- Statistik Terpadu Pedet & Kelahiran --}}
    <div class="grid-5 tabular-nums">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Pedet Lahir</span>
                <div class="stat-value text-primary">{{ number_format($totalCalvesCount) }}</div>
                <div class="stat-sub">{{ number_format($maleCalvesCount) }} Jantan &middot; {{ number_format($femaleCalvesCount) }} Betina</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Sapi di-IB</span>
                <div class="stat-value">{{ number_format($totalIb) }}</div>
                <div class="stat-sub">Sesuai filter aktif</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Bunting</span>
                <div class="stat-value text-teal">{{ number_format($totalBunting) }}</div>
                <div class="stat-sub">Terkonfirmasi / Melahirkan</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label">Conception Rate (CR)</span>
                <div class="stat-value text-info">{{ $conceptionRate }}%</div>
                <div class="stat-sub">Bunting / Total IB</div>
            </div>
        </div>
        <div class="stat-card col-span-2">
            <div>
                <span class="stat-label">Calving Rate (CVR)</span>
                <div class="stat-value text-warning">{{ $calvingRate }}%</div>
                <div class="stat-sub">Lahir / Bunting</div>
            </div>
        </div>
    </div>

    {{-- Filter Lengkap --}}
    <div class="card card-pad">
        <form data-workspace-filters method="GET" action="{{ route('calves.index') }}" class="form-grid">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari NIK pedet, nama, induk, pemilik..." class="form-control">

            @if(!auth()->check() || !auth()->user()->isAdminKabupaten())
                <select name="regency_id" class="form-select">
                    <option value="">-- Semua Kabupaten/Kota --</option>
                    @foreach($regencies as $reg)
                        <option value="{{ $reg->id }}" {{ $regencyId == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="officer_name" class="form-select">
                <option value="">-- Semua Inseminator --</option>
                @foreach($officers as $off)
                    <option value="{{ $off }}" {{ $officerName == $off ? 'selected' : '' }}>{{ $off }}</option>
                @endforeach
            </select>

            <select name="nik_status" class="form-select">
                <option value="">-- Status NIK Pemilik (Semua) --</option>
                <option value="with_nik" {{ $nikStatus === 'with_nik' ? 'selected' : '' }}>Ada NIK</option>
                <option value="without_nik" {{ $nikStatus === 'without_nik' ? 'selected' : '' }}>Tanpa NIK</option>
            </select>

            <input type="date" name="start_date" value="{{ $startDate }}" title="Dari Tanggal Lahir" class="form-control tabular-nums">
            <input type="date" name="end_date" value="{{ $endDate }}" title="Sampai Tanggal Lahir" class="form-control tabular-nums">

            <div class="grid-2">
                <select name="breed" class="form-select">
                    <option value="">Semua Ras</option>
                    @foreach($breeds as $b)
                        <option value="{{ $b }}" {{ $breedFilter == $b ? 'selected' : '' }}>{{ $b }}</option>
                    @endforeach
                </select>
                <select name="gender" class="form-select">
                    <option value="">Gender</option>
                    <option value="Jantan" {{ $genderFilter == 'Jantan' ? 'selected' : '' }}>Jantan</option>
                    <option value="Betina" {{ $genderFilter == 'Betina' ? 'selected' : '' }}>Betina</option>
                </select>
            </div>

            <div class="flex-row">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('calves.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title tabular-nums">
                <i class="fa-solid fa-list text-primary" aria-hidden="true"></i>
                <span>Daftar Pedet &amp; Kelahiran ({{ $calves->total() }})</span>
            </h2>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($calves as $calf)
            <div class="mobile-row stack-sm">
                <div class="mobile-row-top">
                    <div class="mobile-row-left">
                        <div class="action-menu" data-action-menu>
                            <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $calf->name }}">
                                <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                            </button>
                            <div class="action-popover" role="menu">
                                <a href="{{ route('calves.show', $calf->id) }}" class="action-item action-item-info" role="menuitem">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Pedet
                                </a>
                                @if(auth()->check() && auth()->user()->canOperate())
                                    <a href="{{ route('calves.edit', $calf->id) }}" class="action-item action-item-warning" role="menuitem">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Data
                                    </a>
                                    @if($calf->gender == 'Betina' && $calf->condition !== 'Mati' && !$calf->is_promoted)
                                        <form action="{{ route('calves.promote', $calf->id) }}" method="POST" onsubmit="return confirm('Promosikan pedet betina ini menjadi Sapi Akseptor Siap IB?');">
                                            @csrf
                                            <button type="submit" class="action-item action-item-primary" role="menuitem">
                                                <i class="fa-solid fa-angles-up" aria-hidden="true"></i> Tarik ke Siap IB
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                @if(auth()->check() && auth()->user()->isAdmin())
                                    <div class="action-divider"></div>
                                    <form action="{{ route('calves.destroy', $calf->id) }}" method="POST" onsubmit="return confirm('Hapus data pedet ini?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="action-item action-item-danger" role="menuitem">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Pedet
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="min-w-0 flex-1">
                            <span class="code-chip">{{ $calf->calf_nik }}</span>
                            <div class="fw-bold" style="margin-top: 4px;">
                                {{ $calf->name }} <span class="text-xs text-muted">({{ $calf->breed ?? '-' }})</span>
                            </div>
                            <div class="text-xs text-muted tabular-nums">
                                Lahir: <strong style="color: var(--text);">{{ $calf->birth_date ? \Carbon\Carbon::parse($calf->birth_date)->translatedFormat('d M Y') : '-' }}</strong>
                                &bull; Induk: <strong>{{ $calf->motherCow->name ?? 'Induk Sapi' }}</strong>
                            </div>
                            <div class="text-xs text-muted">
                                Pemilik: {{ $calf->motherCow->farmer->name ?? '-' }} ({{ $calf->motherCow->regency->name ?? '-' }}) &bull; Inseminator: {{ $calf->pregnancyRecord->officer_name ?? '-' }}
                            </div>
                        </div>
                    </div>

                    <span class="badge {{ $calf->gender == 'Jantan' ? 'badge-info' : 'badge-warning' }}">{{ $calf->gender }}</span>
                    <span class="badge {{ $calf->condition === 'Mati' ? 'badge-danger' : 'badge-neutral' }}">{{ $calf->birth_status }}</span>
                </div>
            </div>
            @empty
            <div class="card-pad text-center text-xs text-muted">Belum ada data pedet &amp; kelahiran sesuai filter.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-action">Aksi</th>
                        <th>NIK Pedet</th>
                        <th>Nama Pedet</th>
                        <th>Ras &amp; Gender</th>
                        <th>Tgl Lahir</th>
                        <th>Induk &amp; Pemilik</th>
                        <th>Inseminator</th>
                        <th>Status Promosi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($calves as $calf)
                    <tr>
                        <td class="col-action">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $calf->name }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <a href="{{ route('calves.show', $calf->id) }}" class="action-item action-item-info" role="menuitem">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Pedet
                                    </a>
                                    @if(auth()->check() && auth()->user()->canOperate())
                                        <a href="{{ route('calves.edit', $calf->id) }}" class="action-item action-item-warning" role="menuitem">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Data
                                        </a>
                                        @if($calf->gender == 'Betina' && $calf->condition !== 'Mati' && !$calf->is_promoted)
                                            <form action="{{ route('calves.promote', $calf->id) }}" method="POST" onsubmit="return confirm('Promosikan pedet betina ini menjadi Sapi Akseptor Siap IB?');">
                                                @csrf
                                                <button type="submit" class="action-item action-item-primary" role="menuitem">
                                                    <i class="fa-solid fa-angles-up" aria-hidden="true"></i> Tarik ke Siap IB
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                    @if(auth()->check() && auth()->user()->isAdmin())
                                        <div class="action-divider"></div>
                                        <form action="{{ route('calves.destroy', $calf->id) }}" method="POST" onsubmit="return confirm('Hapus data pedet ini?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="action-item action-item-danger" role="menuitem">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Pedet
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="font-mono fw-bold text-primary tabular-nums">{{ $calf->calf_nik }}</td>
                        <td class="fw-bold">{{ $calf->name }}</td>
                        <td>
                            <span class="fw-600" style="margin-right: 4px;">{{ $calf->breed ?? '-' }}</span>
                            <span class="badge {{ $calf->gender == 'Jantan' ? 'badge-info' : 'badge-warning' }}">{{ $calf->gender }}</span>
                            <span class="badge {{ $calf->condition === 'Mati' ? 'badge-danger' : 'badge-neutral' }}">{{ $calf->birth_status }}</span>
                        </td>
                        <td class="fw-600 tabular-nums">
                            {{ $calf->birth_date ? \Carbon\Carbon::parse($calf->birth_date)->translatedFormat('d M Y') : '-' }}
                        </td>
                        <td>
                            <div class="fw-bold">{{ $calf->motherCow->name ?? 'Induk Sapi' }} <span class="text-xs text-muted font-mono">({{ $calf->motherCow->cow_nik ?? '-' }})</span></div>
                            <div class="text-xs text-muted">
                                {{ $calf->motherCow->farmer->name ?? '-' }}
                                @if($calf->motherCow?->farmer && !$calf->motherCow->farmer->nik)
                                    <span class="badge badge-warning">Tanpa NIK</span>
                                @endif
                                &middot; {{ $calf->motherCow->regency->name ?? '-' }}
                            </div>
                        </td>
                        <td class="fw-600">{{ $calf->pregnancyRecord->officer_name ?? '-' }}</td>
                        <td class="nowrap">
                            @if($calf->is_promoted)
                                <span class="badge badge-success">Promosi Sapi Siap IB</span>
                            @else
                                <span class="badge badge-neutral">Belum Dipromosikan</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding: 28px;">Belum ada data pedet &amp; kelahiran sesuai filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($calves->hasPages())
            {{ $calves->withQueryString()->links() }}
        @endif
    </div>

</div>
@endsection
