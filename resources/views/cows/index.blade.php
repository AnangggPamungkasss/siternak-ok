@extends('layouts.app')

@section('title', 'Data Sapi Betina (Akseptor IB)')

@section('content')
<div class="stack">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-cow text-primary" aria-hidden="true"></i>
                <span>Populasi Sapi Betina {{ auth()->check() && auth()->user()->isOperator() && !auth()->user()->isAdmin() ? 'IB Saya' : '(Akseptor IB)' }}</span>
            </h1>
            <p class="page-header-sub">
                @if(auth()->check() && auth()->user()->isOperator() && !auth()->user()->isAdmin())
                    Menampilkan seluruh sapi betina yang pernah Anda inseminasi (lintas kabupaten).
                @else
                    Daftar sapi betina akseptor yang dipantau siklus kebuntingannya, mendukung IB berulang (IB ke-2, dst.) dan filter pemilik tanpa NIK.
                @endif
            </p>
        </div>

        @if(auth()->check() && auth()->user()->canOperate())
        <div class="page-header-actions">
            <a href="{{ route('cows.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>{{ auth()->user()->isAdmin() ? 'Input IB Susulan' : 'Input Laporan IB' }}</span>
            </a>
        </div>
        @endif
    </div>

    <div class="card card-pad">
        <form data-workspace-filters method="GET" action="{{ route('cows.index') }}" class="form-grid-5">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari NIK Sapi, Nama Sapi, Pemilik..." class="form-control">

            @if(!auth()->check() || !auth()->user()->isAdminKabupaten())
                <select name="regency_id" class="form-select">
                    <option value="">-- Semua Kabupaten/Kota --</option>
                    @foreach($regencies as $reg)
                        <option value="{{ $reg->id }}" {{ $regencyId == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="breed" class="form-select">
                <option value="">-- Semua Jenis Sapi --</option>
                @foreach($breeds as $b)
                    <option value="{{ $b }}" {{ $breedFilter == $b ? 'selected' : '' }}>{{ $b }}</option>
                @endforeach
            </select>

            <select name="nik_status" class="form-select">
                <option value="">-- Status NIK Pemilik --</option>
                <option value="with_nik" {{ $nikStatus === 'with_nik' ? 'selected' : '' }}>Pemilik Ada NIK</option>
                <option value="without_nik" {{ $nikStatus === 'without_nik' ? 'selected' : '' }}>Pemilik Tanpa NIK</option>
            </select>

            <div class="flex-row">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('cows.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="card">
        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($cows as $cow)
            @php
                $latestIb = $cow->pregnancyRecords->first();
                $inseminatorName = $latestIb?->officer_name ?: ($latestIb?->operator?->name ?? '-');
                $badgeClass = match($cow->current_status) {
                    'Bunting', 'Bunting (PKB 90 Hari)' => 'badge-success',
                    'Pasca IB' => 'badge-info',
                    'Siap Melahirkan', 'Mendekati Melahirkan' => 'badge-warning',
                    'Pasca Melahirkan' => 'badge-teal',
                    'Dijual', 'Mati', 'Dipotong', 'Dicuri', 'Lainnya' => 'badge-danger',
                    default => 'badge-neutral',
                };
            @endphp
            <div class="mobile-row stack-sm {{ $cow->isExited() ? 'is-exited-row' : '' }}">
                <div class="mobile-row-top">
                    <div class="mobile-row-left">
                        <div class="action-menu" data-action-menu>
                            <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi sapi {{ $cow->name ?? $cow->cow_nik }}">
                                <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                            </button>
                            <div class="action-popover" role="menu">
                                <a href="{{ route('cows.show', ['id' => $cow->id] + request()->query()) }}" class="action-item action-item-primary" role="menuitem">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                </a>
                                @if(auth()->check() && auth()->user()->canOperate())
                                    @if($cow->canReceiveNextIb())
                                        <a href="{{ route('cows.create', ['cow_id' => $cow->id]) }}" class="action-item action-item-info" role="menuitem">
                                            <i class="fa-solid fa-repeat" aria-hidden="true"></i> + IB ke-{{ $cow->getNextIbNumber() }}
                                        </a>
                                    @endif
                                    @can('update', $cow)
                                    <a href="{{ route('cows.edit', $cow->id) }}" class="action-item action-item-warning" role="menuitem">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Data
                                    </a>
                                    @if(!$cow->isExited())
                                    <button type="button" class="action-item action-item-danger" role="menuitem" data-deactivate-cow data-deactivate-url="{{ route('cows.deactivate', $cow->id) }}" data-cow-name="{{ $cow->name ?? $cow->cow_nik }}">
                                        <i class="fa-solid fa-circle-minus" aria-hidden="true"></i> Nonaktifkan Sapi
                                    </button>
                                    @endif
                                    @endcan
                                @endif
                            </div>
                        </div>

                        <div class="min-w-0 flex-1">
                            <span class="code-chip">{{ $cow->cow_nik }}</span>
                            <div style="margin-top: 5px;">
                                <a href="{{ route('cows.show', ['id' => $cow->id] + request()->query()) }}" class="fw-bold">
                                    {{ $cow->name ?? 'Sapi ' . $cow->cow_nik }}
                                    <span class="text-primary text-xs">({{ $cow->breed }})</span>
                                </a>
                            </div>
                            <p class="text-xs text-muted" style="margin-top: 2px;">
                                Pemilik: <strong style="color: var(--text);">{{ $cow->farmer->name ?? '-' }}</strong>
                                @can('view-farmer-private-data')
                                    @if($cow->farmer && !$cow->farmer->nik)
                                        <span class="badge badge-warning">Tanpa NIK</span>
                                    @endif
                                @endcan
                            </p>
                            <p class="text-xs text-muted" style="margin-top: 2px;">
                                {{ $cow->regency->name ?? '-' }} &bull; Kec. {{ $cow->district->name ?? '-' }} &middot; Total IB: {{ $cow->pregnancyRecords->count() }}x
                            </p>
                            <p class="text-xs text-muted" style="margin-top: 2px;">
                                Inseminator: <strong style="color: var(--text);">{{ $inseminatorName }}</strong>
                            </p>
                        </div>
                    </div>
                    <span class="badge {{ $badgeClass }}">{{ $cow->current_status }}</span>
                    @if(!$cow->isExited() && $cow->health_status)
                        <span class="badge {{ $cow->health_status === 'Sakit' ? 'badge-danger' : 'badge-success' }}">{{ $cow->health_status }}</span>
                    @endif
                </div>
            </div>
            @empty
            <div class="card-pad text-center text-muted text-xs">Belum ada data sapi betina sesuai filter.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Menu Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-action">Aksi</th>
                        <th>NIK Sapi &amp; Nama</th>
                        <th>Jenis / Ras</th>
                        <th>Pemilik &amp; Status NIK</th>
                        <th>Inseminator</th>
                        <th>Wilayah</th>
                        <th>Riwayat IB &amp; Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cows as $cow)
                    @php
                        $latestIb = $cow->pregnancyRecords->first();
                        $inseminatorName = $latestIb?->officer_name ?: ($latestIb?->operator?->name ?? '-');
                        $badgeClass = match($cow->current_status) {
                            'Bunting', 'Bunting (PKB 90 Hari)' => 'badge-success',
                            'Pasca IB' => 'badge-info',
                            'Siap Melahirkan', 'Mendekati Melahirkan' => 'badge-warning',
                            'Pasca Melahirkan' => 'badge-teal',
                            'Dijual', 'Mati', 'Dipotong', 'Dicuri', 'Lainnya' => 'badge-danger',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <tr class="{{ $cow->isExited() ? 'is-exited-row' : '' }}">
                        <td class="col-action">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $cow->name ?? $cow->cow_nik }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <a href="{{ route('cows.show', ['id' => $cow->id] + request()->query()) }}" class="action-item action-item-primary" role="menuitem">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                    </a>
                                    @if(auth()->check() && auth()->user()->canOperate())
                                        @if($cow->canReceiveNextIb())
                                            <a href="{{ route('cows.create', ['cow_id' => $cow->id]) }}" class="action-item action-item-info" role="menuitem">
                                                <i class="fa-solid fa-repeat" aria-hidden="true"></i> + IB ke-{{ $cow->getNextIbNumber() }}
                                            </a>
                                        @endif
                                        @can('update', $cow)
                                        <a href="{{ route('cows.edit', $cow->id) }}" class="action-item action-item-warning" role="menuitem">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Data
                                        </a>
                                        @if(!$cow->isExited())
                                        <button type="button" class="action-item action-item-danger" role="menuitem" data-deactivate-cow data-deactivate-url="{{ route('cows.deactivate', $cow->id) }}" data-cow-name="{{ $cow->name ?? $cow->cow_nik }}">
                                            <i class="fa-solid fa-circle-minus" aria-hidden="true"></i> Nonaktifkan Sapi
                                        </button>
                                        @endif
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('cows.show', ['id' => $cow->id] + request()->query()) }}" class="fw-bold" style="display:block;">
                                {{ $cow->name ?? 'Sapi ' . $cow->cow_nik }}
                            </a>
                            <span class="code-chip" style="margin-top: 3px;">{{ $cow->cow_nik }}</span>
                        </td>
                        <td class="fw-600">{{ $cow->breed }}</td>
                        <td>
                            <div class="fw-bold">{{ $cow->farmer->name ?? '-' }}</div>
                            @can('view-farmer-private-data')
                                @if($cow->farmer && $cow->farmer->nik)
                                    <div class="text-xs text-muted font-mono tabular-nums">NIK: {{ $cow->farmer->nik }}</div>
                                @else
                                    <span class="badge badge-warning" style="margin-top: 2px;">Tanpa NIK</span>
                                @endif
                            @endcan
                        </td>
                        <td>{{ $inseminatorName }}</td>
                        <td class="text-muted">
                            <strong style="color: var(--text);">{{ $cow->regency->name ?? '-' }}</strong>
                            <div class="text-xs">Kec. {{ $cow->district->name ?? '-' }}, {{ ($cow->regency && str_contains(strtolower($cow->regency->name), 'kota')) ? 'Kel.' : 'Desa' }} {{ $cow->village->name ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="badge badge-neutral" style="margin-right: 4px;">{{ $cow->pregnancyRecords->count() }}x IB</span>
                            <span class="badge {{ $badgeClass }}">{{ $cow->current_status }}</span>
                            @if(!$cow->isExited() && $cow->health_status)
                                <span class="badge {{ $cow->health_status === 'Sakit' ? 'badge-danger' : 'badge-success' }}">{{ $cow->health_status }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted" style="padding: 28px;">Belum ada data sapi betina sesuai filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cows->hasPages())
            {{ $cows->links() }}
        @endif
    </div>

</div>

<dialog class="deactivate-dialog" id="deactivate-cow-dialog" aria-labelledby="deactivate-dialog-title">
    <form method="POST" id="deactivate-cow-form" class="stack-sm">
        @csrf
        <h2 id="deactivate-dialog-title">Nonaktifkan Sapi</h2>
        <p class="text-sm text-muted" id="deactivate-cow-name"></p>
        <div>
            <label for="exit-reason" class="form-label">Alasan <span class="req">*</span></label>
            <select id="exit-reason" name="exit_reason" required class="form-select">
                <option value="">-- Pilih alasan --</option>
                <option value="Dijual">Dijual</option>
                <option value="Mati">Mati</option>
                <option value="Dicuri">Dicuri</option>
                <option value="Dipotong">Dipotong</option>
                <option value="Lainnya">Lainnya</option>
            </select>
        </div>
        <div id="exit-reason-details-wrap" hidden>
            <label for="exit-reason-details" class="form-label">Jelaskan alasan lainnya <span class="req">*</span></label>
            <textarea id="exit-reason-details" name="exit_reason_details" maxlength="500" class="form-textarea" placeholder="Tuliskan alasan penonaktifan"></textarea>
        </div>
        <div class="flex-row" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--border);">
            <button type="button" class="btn btn-secondary" data-close-deactivate>Batal</button>
            <button type="submit" class="btn btn-danger">Kirim</button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dialog = document.getElementById('deactivate-cow-dialog');
        const form = document.getElementById('deactivate-cow-form');
        const reason = document.getElementById('exit-reason');
        const detailsWrap = document.getElementById('exit-reason-details-wrap');
        const details = document.getElementById('exit-reason-details');

        document.querySelectorAll('[data-deactivate-cow]').forEach(function (button) {
            button.addEventListener('click', function () {
                form.action = button.dataset.deactivateUrl;
                document.getElementById('deactivate-cow-name').textContent = button.dataset.cowName;
                form.reset();
                detailsWrap.hidden = true;
                details.required = false;
                dialog.showModal();
            });
        });

        reason.addEventListener('change', function () {
            const needsDetails = reason.value === 'Lainnya';
            detailsWrap.hidden = !needsDetails;
            details.required = needsDetails;
        });

        document.querySelector('[data-close-deactivate]').addEventListener('click', function () {
            dialog.close();
        });
    });
</script>
@endsection
