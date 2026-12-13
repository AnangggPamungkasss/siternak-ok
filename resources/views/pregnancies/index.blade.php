@extends('layouts.app')

@section('title', 'Data Kebuntingan Sapi Aktif')

@section('content')
<div class="stack">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-heart-pulse text-primary" aria-hidden="true"></i>
                <span>Data Kebuntingan Sapi Aktif</span>
            </h1>
            <p class="page-header-sub">
                Daftar khusus sapi betina yang sedang bunting, dilengkapi umur kebuntingan otomatis (bulan) dari Tanggal Inseminasi, identitas pejantan, dan filter pemilik tanpa NIK.
            </p>
        </div>

        <div class="page-header-actions">
            <a href="{{ route('pregnancies.excel', request()->query()) }}" class="btn btn-primary">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <a href="{{ route('pregnancies.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="btn btn-danger">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    {{-- Ringkasan Angka Kebuntingan --}}
    <div class="grid-4 tabular-nums">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Sapi Bunting</span>
                <div class="stat-value text-primary">{{ number_format($totalBunting) }}</div>
                <div class="stat-sub">Sedang dalam siklus kebuntingan</div>
            </div>
            <div class="stat-icon"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label">Kebuntingan</span>
                <div class="stat-value text-info">{{ number_format($totalTahapPkb90) }}</div>
                <div class="stat-sub">Masa respons 7 hari</div>
            </div>
            <div class="stat-icon" style="color: var(--info);"><i class="fa-solid fa-clock" aria-hidden="true"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label">Melahirkan dan Pedet</span>
                <div class="stat-value text-teal">{{ number_format($totalTerkonfirmasi) }}</div>
                <div class="stat-sub">Konfirmasi melahirkan</div>
            </div>
            <div class="stat-icon" style="color: var(--teal);"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label">Fase Konfirmasi Kelahiran</span>
                <div class="stat-value text-warning">{{ number_format($totalBulan9) }}</div>
                <div class="stat-sub">Konfirmasi kelahiran</div>
            </div>
            <div class="stat-icon" style="color: var(--warning);"><i class="fa-solid fa-baby-carriage" aria-hidden="true"></i></div>
        </div>
    </div>

    {{-- Rincian Per Rumpun Pejantan / Ras --}}
    @if($breedSummary->count() > 0)
    <div class="card card-pad stack-xs">
        <div class="text-xs fw-bold text-muted" style="text-transform: uppercase;">
            Sebaran Rumpun / Ras Sapi Bunting Aktif
        </div>
        <div class="flex-row flex-wrap tabular-nums">
            @foreach($breedSummary as $breedName => $count)
                <span class="badge badge-success">
                    {{ $breedName }}: <strong>{{ $count }}</strong> ekor
                </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter Data Kebuntingan --}}
    <div class="card card-pad">
        <form data-workspace-filters action="{{ route('pregnancies.index') }}" method="GET" class="form-grid">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama sapi, NIK, kode bull, pemilik..." class="form-control">

            @if(!auth()->check() || !auth()->user()->isAdminKabupaten())
                <select name="regency_id" class="form-select">
                    <option value="">-- Semua Kabupaten/Kota --</option>
                    @foreach($regencies as $reg)
                        <option value="{{ $reg->id }}" {{ $regencyId == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                    @endforeach
                </select>
            @endif

            @if(!auth()->check() || !(auth()->user()->isOperator() && !auth()->user()->isAdmin()))
                <select name="officer_name" class="form-select">
                    <option value="">-- Semua Inseminator --</option>
                    @foreach($officers as $off)
                        <option value="{{ $off }}" {{ $officerName == $off ? 'selected' : '' }}>{{ $off }}</option>
                    @endforeach
                </select>
            @endif

            <select name="breed" class="form-select">
                <option value="">-- Semua Rumpun / Ras --</option>
                @foreach($breeds as $b)
                    <option value="{{ $b }}" {{ $breedFilter == $b ? 'selected' : '' }}>{{ $b }}</option>
                @endforeach
            </select>

            <select name="nik_status" class="form-select">
                <option value="">-- Status NIK Pemilik (Semua) --</option>
                <option value="with_nik" {{ $nikStatus === 'with_nik' ? 'selected' : '' }}>Pemilik Memiliki NIK</option>
                <option value="without_nik" {{ $nikStatus === 'without_nik' ? 'selected' : '' }}>Pemilik Tanpa NIK</option>
            </select>

            <input type="date" name="start_date" value="{{ $startDate }}" title="Dari Tanggal Inseminasi" class="form-control tabular-nums">
            <input type="date" name="end_date" value="{{ $endDate }}" title="Sampai Tanggal Inseminasi" class="form-control tabular-nums">

            <div class="flex-row">
                <button type="submit" class="btn btn-primary flex-1">Terapkan Filter</button>
                <a href="{{ route('pregnancies.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="card">
        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($pregnancies as $rec)
                @php $cow = $rec->cow; $farmer = $cow?->farmer; @endphp
                <div class="mobile-row stack-sm">
                    <div class="mobile-row-top">
                        <div class="mobile-row-left">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $cow->name }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <a href="{{ route('cows.show', $cow->id) }}" class="action-item action-item-primary" role="menuitem">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                    </a>
                                    <a href="{{ $rec->getGoogleCalendarUrl() }}" target="_blank" rel="noopener noreferrer" class="action-item action-item-info" role="menuitem">
                                        <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> + Google Calendar
                                    </a>
                                    @if(auth()->check() && auth()->user()->canOperate())
                                        <div class="action-divider"></div>
                                        <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST" onsubmit="return confirm('Tandai rekam IB sapi {{ $cow->cow_nik }} GAGAL / KEGUGURAN?')">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="action" value="confirm_no">
                                            <button type="submit" class="action-item action-item-danger" role="menuitem">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Tandai Gagal
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <div class="min-w-0 flex-1">
                                <span class="badge badge-success">Umur: {{ $rec->pregnancy_age_label }}</span>
                                <span class="font-mono text-xs text-muted" style="margin-left: 4px;">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                                <div class="fw-bold" style="margin-top: 4px;">
                                    {{ $cow->name }} <span class="text-xs text-muted">({{ $cow->breed }})</span>
                                </div>
                                <div class="text-xs text-muted">
                                    Pemilik: <strong style="color: var(--text);">{{ $farmer->name ?? '-' }}</strong>
                                    @if(!$farmer?->nik)
                                        <span class="badge badge-warning">Tanpa NIK</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid-2 sub-box text-xs">
                        <div>
                            <span class="text-muted" style="display:block;">Pejantan (Straw)</span>
                            <strong>{{ $rec->straw_identity_label }}</strong>
                        </div>
                        <div>
                            <span class="text-muted" style="display:block;">Lokasi</span>
                            <strong>{{ $cow->regency->name ?? '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-muted" style="display:block;">Tgl Inseminasi</span>
                            <strong class="tabular-nums">{{ $rec->insemination_date?->format('d M Y') ?? '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-muted" style="display:block;">Inseminator</span>
                            <strong class="text-primary">{{ $rec->officer_name ?? '-' }}</strong>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card-pad text-center text-xs text-muted">Belum ada data sapi bunting aktif sesuai filter.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-action">Aksi</th>
                        <th>NIK / Nama Sapi Indukan</th>
                        <th>Rumpun Betina</th>
                        <th>Umur Kebuntingan</th>
                        <th>Identitas Pejantan (Straw)</th>
                        <th>Pemilik &amp; Status NIK</th>
                        <th>Lokasi</th>
                        <th>Inseminator</th>
                        <th>Status Tahap</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pregnancies as $rec)
                        @php $cow = $rec->cow; $farmer = $cow?->farmer; $badge = $rec->status_badge; @endphp
                        <tr>
                            <td class="col-action">
                                <div class="action-menu" data-action-menu>
                                    <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $cow->name }}">
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </button>
                                    <div class="action-popover" role="menu">
                                        <a href="{{ route('cows.show', $cow->id) }}" class="action-item action-item-primary" role="menuitem">
                                            <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                        </a>
                                        <a href="{{ $rec->getGoogleCalendarUrl() }}" target="_blank" rel="noopener noreferrer" class="action-item action-item-info" role="menuitem">
                                            <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> + Google Calendar
                                        </a>
                                        @if(auth()->check() && auth()->user()->canOperate())
                                            <div class="action-divider"></div>
                                            <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST" onsubmit="return confirm('Tandai rekam IB sapi {{ $cow->cow_nik }} GAGAL / KEGUGURAN?')">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="action" value="confirm_no">
                                                <button type="submit" class="action-item action-item-danger" role="menuitem">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i> Tandai Gagal
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold">{{ $cow->name }}</div>
                                <span class="font-mono text-xs text-primary tabular-nums">{{ $cow->cow_nik }}</span>
                                <span class="badge badge-neutral" style="margin-left: 4px;">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                            </td>
                            <td>
                                <span class="badge badge-neutral">{{ $cow->breed ?? '-' }}</span>
                            </td>
                            <td class="tabular-nums nowrap">
                                <span class="badge badge-success">{{ $rec->pregnancy_age_label }}</span>
                                <div class="text-xs text-muted" style="margin-top: 3px;">IB: {{ $rec->insemination_date?->format('d M Y') ?? '-' }}</div>
                            </td>
                            <td>
                                <div class="fw-bold">{{ $rec->straw_rumpun ?: ($cow->breed ?? '-') }}</div>
                                <div class="font-mono text-xs text-muted">
                                    Bull: {{ $rec->straw_kode_bull ?: ($rec->semen_code ?: '-') }}
                                    @if($rec->straw_kode_batch) &middot; Batch: {{ $rec->straw_kode_batch }} @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold">{{ $farmer->name ?? '-' }}</div>
                                @if($farmer && $farmer->nik)
                                    <span class="font-mono text-xs text-muted tabular-nums">
                                        {{ (auth()->check() && !auth()->user()->isGuest()) ? $farmer->nik : 'Disembunyikan' }}
                                    </span>
                                @else
                                    <span class="badge badge-warning" style="margin-top: 2px;">Tanpa NIK</span>
                                @endif
                            </td>
                            <td class="text-muted">
                                <strong style="color: var(--text); display: block;">{{ $cow->regency->name ?? '-' }}</strong>
                                <span class="text-xs">Kec. {{ $cow->district->name ?? '-' }}, {{ $cow->village->name ?? '-' }}</span>
                            </td>
                            <td class="fw-600">{{ $rec->officer_name ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $badge['bg'] }}">{{ $badge['label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted" style="padding: 28px;">Belum ada data sapi bunting aktif sesuai filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pregnancies->hasPages())
            {{ $pregnancies->links() }}
        @endif
    </div>

</div>
@endsection
