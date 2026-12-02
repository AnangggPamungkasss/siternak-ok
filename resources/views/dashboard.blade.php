@extends('layouts.app')

@section('title', 'Dashboard Pemantauan Kebuntingan Sapi')

@section('content')
<div class="stack">

    @if(auth()->check())
        @if(auth()->user()->isAdminProvinsi())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Dinas Peternakan dan Perkebunan Provinsi Gorontalo</span>
                    <span class="badge badge-success"><i class="fa-solid fa-building-columns"></i> Admin Provinsi</span>
                </h1>
                <p class="page-header-sub">
                    Selamat bertugas, <strong>{{ auth()->user()->name }}</strong>. Anda mengawasi seluruh <strong>6 Kabupaten &amp; Kota</strong> di Provinsi Gorontalo (Boalemo, Bone Bolango, Kab. Gorontalo, Gorontalo Utara, Pohuwato, dan Kota Gorontalo).
                </p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('farmers.index') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-users"></i> Data Peternak</a>
                <a href="{{ route('regions.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-map-location-dot"></i> Wilayah</a>
                <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-user-gear"></i> Kelola User</a>
                <a href="{{ route('straws.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-vial"></i> Straw IB</a>
            </div>
        </section>

        @elseif(auth()->user()->isAdminKota())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Pemerintah Kota Gorontalo &bull; Wilayah Perkotaan</span>
                    <span class="badge badge-teal"><i class="fa-solid fa-city"></i> Admin Kota Gorontalo</span>
                </h1>
                <p class="page-header-sub">
                    Selamat bertugas, <strong>{{ auth()->user()->name }}</strong>. Cakupan operasional Anda meliputi <strong>9 Kecamatan &amp; 50 Kelurahan</strong> di Kota Gorontalo.
                </p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('regions.index') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-map-location-dot"></i> 50 Kelurahan Kota</a>
                <a href="{{ route('farmers.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-users"></i> Peternak Kota</a>
                <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-user-gear"></i> User Kota</a>
                <a href="{{ route('straws.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-vial"></i> Straw Pejantan</a>
            </div>
        </section>

        @elseif(auth()->user()->isAdminKabupaten())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Dinas Peternakan &amp; Kesehatan Hewan {{ auth()->user()->regency->name ?? '' }}</span>
                    <span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Admin {{ auth()->user()->regency->name ?? 'Kabupaten' }}</span>
                </h1>
                <p class="page-header-sub">
                    Selamat bertugas, <strong>{{ auth()->user()->name }}</strong>. Anda mengelola data peternakan, inseminator, dan peternak lokal pada cakupan <strong>{{ auth()->user()->regency->name ?? 'Kabupaten Anda' }}</strong>.
                </p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('farmers.index') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-users"></i> Peternak Lokal</a>
                <a href="{{ route('regions.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-map-location-dot"></i> Desa &amp; Kecamatan</a>
                <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-user-gear"></i> Operator Lokal</a>
                <a href="{{ route('straws.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-vial"></i> Straw Pejantan</a>
            </div>
        </section>

        @elseif(auth()->user()->isOperator())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Pusat Operasional Pelayanan IB &amp; Monitoring Kebuntingan</span>
                    <span class="badge badge-success"><i class="fa-solid fa-syringe"></i> Inseminator Lapangan</span>
                </h1>
                <p class="page-header-sub">
                    Selamat bertugas di lapangan, <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->regency->name ?? 'Provinsi Gorontalo' }}). Waktu login dibatasi maksimal <strong>8 jam</strong> dengan dukungan notifikasi peramban ponsel.
                </p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('cows.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Daftar IB Baru</a>
                <button type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.testMobileNotification()" class="btn btn-warning btn-sm"><i class="fa-solid fa-mobile-screen-button"></i> Tes Notifikasi HP</button>
                <a href="{{ route('straws.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-vial"></i> Cek Straw</a>
                <a href="{{ route('reports.inseminators') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-trophy"></i> Leaderboard IB</a>
            </div>
        </section>
        @endif
    @else
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Sistem Pemantauan Kebuntingan Sapi &bull; Disnakbun Provinsi Gorontalo</span>
                    <span class="badge badge-neutral"><i class="fa-solid fa-eye"></i> Akses Publik</span>
                </h1>
                <p class="page-header-sub">
                    Anda sedang melihat statistik populasi dan siklus kebuntingan sapi secara publik. NIK KTP peternak disembunyikan demi privasi. Untuk mencatat tindakan IB, silakan masuk menggunakan akun petugas.
                </p>
            </div>
            <div class="page-header-actions">
                <a href="{{ route('login') }}" class="btn btn-primary"><i class="fa-solid fa-right-to-bracket"></i> Login Petugas / Admin</a>
            </div>
        </section>
    @endif

    @if(isset($confirmationReminders) && $confirmationReminders->count() > 0)
    <section id="reminder-section" class="alert alert-warning">
        <div class="alert-body">
            <i class="fa-solid fa-bell" style="margin-top: 2px; font-size: 16px;" aria-hidden="true"></i>
            <div>
                <div class="fw-bold tabular-nums">Pemantauan 3 Tahap Kebuntingan: {{ $confirmationReminders->count() }} Sapi</div>
                <div class="text-xs">Tahap Pasca IB tampil langsung; evaluasi Tahap 1 dijadwalkan pada Hari ke-30. Buka menu khusus <strong>Konfirmasi</strong> untuk melihat seluruh tahap.</div>
            </div>
        </div>
        <a href="{{ route('confirmations.index') }}" class="btn btn-warning btn-sm">
            <span>Buka Menu Konfirmasi ({{ $confirmationReminders->count() }})</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </section>
    @endif

    {{-- Statistik Ringkas --}}
    <div class="grid-4 tabular-nums">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Sapi di-IB</span>
                <div class="stat-value">{{ $totalIbCount }}</div>
            </div>
            <div class="stat-icon" style="color: var(--info);"><i class="fa-solid fa-syringe" aria-hidden="true"></i></div>
        </div>

        <a href="{{ route('pregnancies.index') }}" class="stat-card is-highlight">
            <div>
                <span class="stat-label text-primary">Total Bunting Aktif</span>
                <div class="stat-value text-primary">{{ $totalActivePregnancies }}</div>
            </div>
            <div class="stat-icon"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></div>
        </a>

        <div class="stat-card">
            <div>
                <span class="stat-label text-warning">Bulan ke-9 (Lahir)</span>
                <div class="stat-value text-warning">{{ $totalReadyToGiveBirth }}</div>
            </div>
            <div class="stat-icon" style="color: var(--warning);"><i class="fa-solid fa-clock" aria-hidden="true"></i></div>
        </div>

        <a href="{{ route('calves.index') }}" class="stat-card">
            <div>
                <span class="stat-label text-teal">Pedet &amp; Kelahiran</span>
                <div class="stat-value text-teal">{{ $totalCalvesBorn }}</div>
            </div>
            <div class="stat-icon" style="color: var(--teal);"><i class="fa-solid fa-baby-carriage" aria-hidden="true"></i></div>
        </a>
    </div>

    @if(isset($breedRecap) && $breedRecap->count() > 0)
    <div class="card card-pad stack-xs">
        <div class="flex-between">
            <span class="text-xs fw-bold text-muted" style="text-transform: uppercase;">
                Rekap Per Jenis / Ras Sapi (Total IB &middot; Bunting &middot; Kelahiran/Pedet)
            </span>
            <a href="{{ route('reports.excel', request()->query()) }}" class="text-xs fw-bold text-primary">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i> Ekspor Rekap Excel (.xlsx)
            </a>
        </div>
        <div class="flex-row flex-wrap tabular-nums">
            @foreach($breedRecap as $br)
                <span class="badge badge-neutral">
                    <strong>{{ $br->breed }}</strong>: IB {{ $br->total_ib }} &middot; <span class="text-primary">Bunting {{ $br->total_bunting }}</span> &middot; <span class="text-teal">Lahir {{ $br->total_lahir }}</span>
                </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter --}}
    <div class="card card-pad">
        <form method="GET" action="{{ route('dashboard') }}" class="form-grid">
            <div>
                <label for="dashboard-search" class="form-label">Cari Sapi / Pemilik</label>
                <input id="dashboard-search" type="text" name="search" value="{{ $search }}" placeholder="NIK Sapi, Nama, atau Pemilik..." class="form-control">
            </div>

            <div>
                <label for="dashboard-regency" class="form-label">Kabupaten / Kota</label>
                <select id="dashboard-regency" name="regency_id" class="form-select" {{ auth()->check() && auth()->user()->isAdminKabupaten() ? 'disabled' : '' }}>
                    <option value="">-- Semua Kabupaten/Kota --</option>
                    @foreach($regencies as $r)
                        <option value="{{ $r->id }}" {{ $regencyId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="dashboard-officer" class="form-label">Petugas Inseminator</label>
                <select id="dashboard-officer" name="officer_name" class="form-select">
                    <option value="">-- Semua Inseminator --</option>
                    @foreach($officers as $off)
                        <option value="{{ $off }}" {{ $officerName == $off ? 'selected' : '' }}>{{ $off }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="dashboard-nik-status" class="form-label">Status NIK Pemilik</label>
                <select id="dashboard-nik-status" name="nik_status" class="form-select">
                    <option value="">-- Semua Pemilik --</option>
                    <option value="with_nik" {{ ($nikStatus ?? '') === 'with_nik' ? 'selected' : '' }}>Pemilik Ada NIK</option>
                    <option value="without_nik" {{ ($nikStatus ?? '') === 'without_nik' ? 'selected' : '' }}>Pemilik Tanpa NIK</option>
                </select>
            </div>

            <div>
                <label for="dashboard-start" class="form-label">Dari Tgl Inseminasi</label>
                <input id="dashboard-start" type="date" name="start_date" value="{{ $startDate ?? '' }}" class="form-control tabular-nums">
            </div>

            <div>
                <label for="dashboard-end" class="form-label">Sampai Tgl Inseminasi</label>
                <input id="dashboard-end" type="date" name="end_date" value="{{ $endDate ?? '' }}" class="form-control tabular-nums">
            </div>

            <div>
                <label for="dashboard-status" class="form-label">Tahap Kebuntingan</label>
                <select id="dashboard-status" name="status" class="form-select">
                    <option value="">-- Semua Tahap --</option>
                    <option value="Pasca IB" {{ $statusFilter == 'Pasca IB' ? 'selected' : '' }}>Tahap 1 &middot; Pasca IB (0-30 Hr)</option>
                    <option value="Bunting (PKB 90 Hari)" {{ $statusFilter == 'Bunting (PKB 90 Hari)' ? 'selected' : '' }}>Tahap 2 &middot; Menunggu PKB 90 Hr</option>
                    <option value="Siap Melahirkan (245 Hari)" {{ $statusFilter == 'Siap Melahirkan (245 Hari)' ? 'selected' : '' }}>Bunting Terkonfirmasi (PKB 90)</option>
                    <option value="Fase Melahirkan" {{ $statusFilter == 'Fase Melahirkan' ? 'selected' : '' }}>Tahap 3 &middot; Bulan ke-9 (Lahir)</option>
                    <option value="Melahirkan (Selesai)" {{ $statusFilter == 'Melahirkan (Selesai)' ? 'selected' : '' }}>Melahirkan (Selesai)</option>
                    <option value="Gagal/Keguguran" {{ $statusFilter == 'Gagal/Keguguran' ? 'selected' : '' }}>Tidak Bunting / Siap IB Ulang</option>
                </select>
            </div>

            <div class="flex-row" style="align-items: flex-end;">
                <button type="submit" class="btn btn-primary flex-1">
                    <i class="fa-solid fa-filter" aria-hidden="true"></i>
                    <span>Terapkan</span>
                </button>
                @if($search || $regencyId || $statusFilter || $officerName || ($nikStatus ?? '') || ($startDate ?? '') || ($endDate ?? ''))
                    <a href="{{ route('dashboard') }}" aria-label="Reset filter" class="btn btn-secondary" title="Reset Filter">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fa-solid fa-list-check text-primary" aria-hidden="true"></i>
                <span>Daftar Pemantauan Kebuntingan, 3 Tahap Milestone &amp; Umur Kebuntingan</span>
            </h2>
            <span class="text-xs text-muted tabular-nums">Menampilkan {{ $records->count() }} dari {{ $records->total() }} Sapi</span>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($records as $rec)
            @php
                $badge = $rec->status_badge;
                $gcalUrl = $rec->getGoogleCalendarUrl();
            @endphp
            <div class="mobile-row stack-sm">
                <div class="mobile-row-top">
                    <div class="mobile-row-left">
                        <div class="action-menu" data-action-menu>
                            <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $rec->cow->name ?? $rec->cow->cow_nik }}">
                                <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                            </button>
                            <div class="action-popover" role="menu">
                                <a href="{{ route('cows.show', $rec->cow->id) }}" class="action-item action-item-primary" role="menuitem">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                </a>
                                <a href="{{ $gcalUrl }}" target="_blank" rel="noopener noreferrer" class="action-item action-item-info" role="menuitem">
                                    <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> + Google Calendar
                                </a>
                                @if(auth()->check() && (auth()->user()->isOperator() || auth()->user()->isAdmin()) && $rec->status !== 'Gagal/Keguguran' && $rec->status !== 'Melahirkan (Selesai)')
                                    <div class="action-divider"></div>
                                    <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST" onsubmit="return confirm('Tandai rekam IB sapi {{ $rec->cow->cow_nik }} GAGAL / KEGUGURAN?')">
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
                            <span class="code-chip">{{ $rec->cow->cow_nik ?? 'N/A' }}</span>
                            <div style="margin-top: 4px;">
                                <a href="{{ route('cows.show', $rec->cow->id) }}" class="fw-bold">
                                    {{ $rec->cow->name ?? 'Sapi ' . $rec->cow->cow_nik }}
                                    <span class="text-xs text-muted">({{ $rec->cow->breed }})</span>
                                </a>
                            </div>
                            <div class="text-xs text-muted">
                                Peternak: <strong style="color: var(--text);">{{ $rec->cow->farmer->name ?? '-' }}</strong>
                                @if(auth()->check() && !auth()->user()->isGuest())
                                    <span class="font-mono">(NIK: {{ $rec->cow->farmer->nik ?? '-' }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-muted">{{ $rec->cow->regency->name ?? '-' }} &bull; Kec. {{ $rec->cow->district->name ?? '-' }}</div>
                        </div>
                    </div>
                    <span class="badge {{ $badge['bg'] }}">{{ $badge['label'] }}</span>
                </div>

                <div class="grid-2 sub-box text-xs tabular-nums">
                    <div>
                        <span class="text-muted" style="display:block;">Tgl IB &amp; Petugas</span>
                        <strong>{{ $rec->insemination_date ? $rec->insemination_date->format('d/m/Y') : '-' }}</strong>
                        <span class="text-muted" style="display:block;">{{ $rec->officer_name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-muted" style="display:block;">Estimasi HPL (283 Hr)</span>
                        <strong class="text-warning">{{ $rec->estimated_birth_date ? $rec->estimated_birth_date->format('d/m/Y') : '-' }}</strong>
                        @if($rec->actual_birth_date)
                            <span class="text-teal fw-bold" style="display:block;">Lahir: {{ $rec->actual_birth_date->format('d/m/Y') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="card-pad text-center text-muted text-xs">Tidak ada data kebuntingan sapi yang cocok.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-action">Aksi</th>
                        <th>NIK Sapi &amp; Wilayah</th>
                        <th>Nama Sapi &amp; Peternak</th>
                        <th>Tgl Inseminasi &amp; IB ke-</th>
                        <th>3 Tahap (30 / 90 / Bln 9)</th>
                        <th>Umur &amp; Estimasi Lahir</th>
                        <th>Fase &amp; Status Milestone</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $rec)
                    @php
                        $badge = $rec->status_badge;
                        $gcalUrl = $rec->getGoogleCalendarUrl();
                    @endphp
                    <tr>
                        <td class="col-action">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $rec->cow->name ?? $rec->cow->cow_nik }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <a href="{{ route('cows.show', $rec->cow->id) }}" class="action-item action-item-primary" role="menuitem">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                    </a>
                                    <a href="{{ $gcalUrl }}" target="_blank" rel="noopener noreferrer" class="action-item action-item-info" role="menuitem">
                                        <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> + Google Calendar
                                    </a>
                                    @if(auth()->check() && (auth()->user()->isOperator() || auth()->user()->isAdmin()) && $rec->status !== 'Gagal/Keguguran' && $rec->status !== 'Melahirkan (Selesai)')
                                        <div class="action-divider"></div>
                                        <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST" onsubmit="return confirm('Tandai rekam IB sapi {{ $rec->cow->cow_nik }} GAGAL / KEGUGURAN?')">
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
                            <span class="code-chip">{{ $rec->cow->cow_nik ?? 'N/A' }}</span>
                            <div class="text-xs text-muted" style="margin-top: 4px;">
                                <strong style="color: var(--text);">{{ $rec->cow->regency->name ?? '-' }}</strong> &bull; Kec. {{ $rec->cow->district->name ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('cows.show', $rec->cow->id) }}" class="fw-bold">
                                {{ $rec->cow->name ?? 'Sapi ' . $rec->cow->cow_nik }}
                                <span class="text-xs text-muted">({{ $rec->cow->breed }})</span>
                            </a>
                            <div class="text-xs text-muted" style="margin-top: 2px;">
                                Peternak: <strong style="color: var(--text);">{{ $rec->cow->farmer->name ?? '-' }}</strong>
                                @if(auth()->check() && !auth()->user()->isGuest())
                                    <span class="font-mono tabular-nums">(NIK: {{ $rec->cow->farmer->nik ?? '-' }})</span>
                                @endif
                            </div>
                        </td>
                        <td class="tabular-nums">
                            <strong>{{ $rec->insemination_date ? $rec->insemination_date->format('d/m/Y') : '-' }}</strong>
                            <span class="badge badge-neutral" style="margin-left: 4px;">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                            <div class="text-xs text-muted" style="margin-top: 2px;">Inseminator: {{ $rec->officer_name ?? '-' }}</div>
                        </td>
                        <td class="text-xs tabular-nums">
                            <div>Tahap 1 (30 Hr): <strong class="text-info">{{ $rec->day30_date ? $rec->day30_date->format('d/m/Y') : '-' }}</strong></div>
                            <div>Tahap 2 (PKB 90): <strong class="text-primary">{{ $rec->day90_date ? $rec->day90_date->format('d/m/Y') : '-' }}</strong></div>
                            <div>Tahap 3 (Bln 9): <strong class="text-warning">{{ ($rec->target_month9_date ?? $rec->estimated_birth_date)?->format('d/m/Y') ?? '-' }}</strong></div>
                        </td>
                        <td class="tabular-nums">
                            <div class="fw-bold text-primary">{{ $rec->pregnancy_age_label }}</div>
                            <div class="text-xs text-warning fw-600">Est: {{ $rec->estimated_birth_date ? $rec->estimated_birth_date->format('d/m/Y') : '-' }}</div>
                            @if($rec->actual_birth_date)
                                <div class="text-xs text-teal fw-bold">Lahir: {{ $rec->actual_birth_date->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="nowrap">
                            <span class="badge {{ $badge['bg'] }}">{{ $badge['label'] }}</span>
                            @if($rec->is_auto_advanced)
                                <div class="text-xs text-warning fw-600" style="margin-top: 3px;">
                                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Auto Lanjut (3 Hari Expired)
                                </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted" style="padding: 32px;">Tidak ada data kebuntingan sapi yang cocok.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            {{ $records->links() }}
        @endif
    </div>

</div>
@endsection
