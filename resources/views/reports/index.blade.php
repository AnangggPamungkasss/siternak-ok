@extends('layouts.app')

@section('title', 'Rekapitulasi Kinerja IB, Kebuntingan & Kelahiran')

@section('content')
<div class="stack">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-file-excel text-primary" aria-hidden="true"></i>
                <span>Rekapitulasi Kinerja IB, Kebuntingan &amp; Kelahiran</span>
            </h1>
            <p class="page-header-sub">
                Rekap total sapi di-IB, total bunting, dan total kelahiran/pedet per ras sapi. Output ekspor Excel (.xlsx) &amp; PDF otomatis mengikuti filter aktif.
            </p>
        </div>

        <div class="page-header-actions">
            <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-primary">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <a href="{{ route('reports.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="btn btn-danger">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    {{-- Angka Rekap Utama --}}
    <div class="grid-5 tabular-nums">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Sapi di-IB</span>
                <div class="stat-value">{{ number_format($totalIb) }}</div>
                <div class="stat-sub">Pelayanan IB tercatat</div>
            </div>
        </div>
        <div class="stat-card is-highlight">
            <div>
                <span class="stat-label text-primary">Total Bunting</span>
                <div class="stat-value text-primary">{{ number_format($totalActiveBunting) }}</div>
                <div class="stat-sub">Terkonfirmasi: {{ number_format($totalConfirmedBunting) }} (CR {{ $conceptionRate }}%)</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label text-teal">Total Kelahiran / Pedet</span>
                <div class="stat-value text-teal">{{ number_format(count($bornCalves)) }}</div>
                <div class="stat-sub">CvR {{ $calvingRate }}%</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label text-info">Pedet Jantan</span>
                <div class="stat-value text-info">{{ number_format($maleCalvesCount) }}</div>
                <div class="stat-sub">Ekor lahir</div>
            </div>
        </div>
        <div class="stat-card col-span-2">
            <div>
                <span class="stat-label text-warning">Pedet Betina</span>
                <div class="stat-value text-warning">{{ number_format($femaleCalvesCount) }}</div>
                <div class="stat-sub">Calon akseptor baru</div>
            </div>
        </div>
    </div>

    {{-- Filter Lengkap --}}
    <div class="card card-pad">
        <form data-workspace-filters method="GET" action="{{ route('reports.index') }}" class="form-grid">
            @if(!auth()->check() || !auth()->user()->isAdminKabupaten())
                <div>
                    <label for="rep-regency" class="form-label">Kabupaten/Kota</label>
                    <select id="rep-regency" name="regency_id" class="form-select">
                        <option value="">-- Semua Kabupaten/Kota --</option>
                        @foreach($regencies as $reg)
                            <option value="{{ $reg->id }}" {{ $regencyId == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="rep-officer" class="form-label">Petugas Inseminator</label>
                <select id="rep-officer" name="officer_name" class="form-select">
                    <option value="">-- Semua Inseminator --</option>
                    @foreach($officers as $ins)
                        <option value="{{ $ins }}" {{ $officerName == $ins ? 'selected' : '' }}>{{ $ins }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rep-nik-status" class="form-label">Status NIK Pemilik</label>
                <select id="rep-nik-status" name="nik_status" class="form-select">
                    <option value="">-- Semua Pemilik --</option>
                    <option value="with_nik" {{ $nikStatus === 'with_nik' ? 'selected' : '' }}>Ada NIK KTP</option>
                    <option value="without_nik" {{ $nikStatus === 'without_nik' ? 'selected' : '' }}>Tanpa NIK</option>
                </select>
            </div>

            <div>
                <label for="rep-breed" class="form-label">Jenis / Ras Sapi</label>
                <select id="rep-breed" name="breed" class="form-select">
                    <option value="">-- Semua Ras --</option>
                    @foreach($breeds as $b)
                        <option value="{{ $b }}" {{ $breedFilter == $b ? 'selected' : '' }}>{{ $b }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rep-start" class="form-label">Periode Dari Tanggal</label>
                <input id="rep-start" type="date" name="start_date" value="{{ $startDate }}" class="form-control tabular-nums">
            </div>

            <div>
                <label for="rep-end" class="form-label">Sampai Tanggal</label>
                <input id="rep-end" type="date" name="end_date" value="{{ $endDate }}" class="form-control tabular-nums">
            </div>

            <div class="col-span-2 flex-row" style="align-items: flex-end;">
                <button type="submit" class="btn btn-primary flex-1">Terapkan Filter Rekap</button>
                <a href="{{ route('reports.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Rekapitulasi Rinci Per Ras/Jenis Sapi --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fa-solid fa-table-list text-primary" aria-hidden="true"></i>
                <span>Rekapitulasi Per Jenis / Ras Sapi (Total IB, Bunting &amp; Kelahiran)</span>
            </h2>
        </div>

        <div class="table-wrap">
            <table class="data-table tabular-nums">
                <thead>
                    <tr>
                        <th>Jenis / Ras Sapi</th>
                        <th class="text-center">Total Sapi di-IB</th>
                        <th class="text-center">Bunting Aktif</th>
                        <th class="text-center">Kelahiran / Pedet</th>
                        <th class="text-center">Tidak Bunting / Gagal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($breedRecap as $row)
                    <tr>
                        <td class="fw-bold">{{ $row->breed }}</td>
                        <td class="text-center fw-bold">{{ number_format($row->total_ib) }}</td>
                        <td class="text-center fw-bold text-primary">{{ number_format($row->total_bunting) }}</td>
                        <td class="text-center fw-bold text-teal">{{ number_format($row->total_lahir) }}</td>
                        <td class="text-center fw-600 text-danger">{{ number_format($row->total_gagal) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted" style="padding: 24px;">Belum ada data rekap untuk filter ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rincian Kelahiran Pedet --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title tabular-nums">
                <i class="fa-solid fa-baby-carriage text-primary" aria-hidden="true"></i>
                <span>Rincian Data Kelahiran Pedet ({{ count($bornCalves) }})</span>
            </h2>
            <a href="{{ route('calves.index', request()->query()) }}" class="text-xs fw-bold text-primary">
                Buka Menu Pedet &amp; Kelahiran &rarr;
            </a>
        </div>

        <div class="mobile-list">
            @forelse($bornCalves as $calf)
                <div class="mobile-row stack-xs">
                    <div class="flex-between">
                        <div class="min-w-0">
                            <span class="font-mono fw-bold text-primary text-xs">{{ $calf->calf_nik }}</span>
                            <div class="fw-bold">{{ $calf->name }}</div>
                        </div>
                        <span class="badge {{ $calf->gender == 'Jantan' ? 'badge-info' : 'badge-warning' }}">
                            {{ $calf->gender }} ({{ $calf->breed ?? '-' }})
                        </span>
                    </div>
                    <div class="text-xs text-muted">
                        Lahir: {{ $calf->birth_date ? \Carbon\Carbon::parse($calf->birth_date)->translatedFormat('d M Y') : '-' }} &middot; Pemilik: {{ $calf->motherCow->farmer->name ?? '-' }} &middot; Inseminator: {{ $calf->pregnancyRecord->officer_name ?? '-' }}
                    </div>
                </div>
            @empty
                <div class="card-pad text-center text-muted text-xs">Belum ada data kelahiran pedet sesuai filter.</div>
            @endforelse
        </div>

        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIK Pedet</th>
                        <th>Nama Pedet</th>
                        <th>Ras &amp; Gender</th>
                        <th>Tanggal Lahir</th>
                        <th>Induk &amp; Pemilik</th>
                        <th>Inseminator</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bornCalves as $calf)
                    <tr>
                        <td class="font-mono fw-bold text-primary">{{ $calf->calf_nik }}</td>
                        <td class="fw-bold">{{ $calf->name }}</td>
                        <td>{{ $calf->breed ?? '-' }} &middot; <strong>{{ $calf->gender }}</strong></td>
                        <td class="tabular-nums">{{ $calf->birth_date ? \Carbon\Carbon::parse($calf->birth_date)->translatedFormat('d M Y') : '-' }}</td>
                        <td>
                            <strong>{{ $calf->motherCow->name ?? '-' }}</strong> &middot; {{ $calf->motherCow->farmer->name ?? '-' }} ({{ $calf->motherCow->regency->name ?? '-' }})
                        </td>
                        <td class="fw-600">{{ $calf->pregnancyRecord->officer_name ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 28px;">Belum ada data kelahiran pedet sesuai filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
