@extends('layouts.app')

@section('title', 'Master Identitas Pejantan (Straw) — Distribusi Provinsi')

@section('content')
@php
    $canManageStraws = auth()->check() && auth()->user()->isAdminProvinsi();
@endphp
<div class="stack"
     x-data="{ openAddModal: false, openEditModal: false, editStraw: { id: '', breed: '', kode_bull: '', kode_batch: '', bull_name: '', producer: '', is_active: true, notes: '' } }"
     @keydown.escape.window="openAddModal = false; openEditModal = false">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-vial text-teal" aria-hidden="true"></i>
                <span>Master Identitas Pejantan (Straw Semen Beku)</span>
            </h1>
            <p class="page-header-sub">
                Distribusi resmi Admin Provinsi Gorontalo dengan 3 kolom identitas utama: <strong>Rumpun</strong>, <strong>Kode Bull</strong>, dan <strong>Kode Batch</strong> (+ Produsen / Balai IB).
            </p>
        </div>

        <div class="page-header-actions">
            @if($canManageStraws)
                <button type="button" @click="openAddModal = true" class="btn btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Tambah Master Straw</span>
                </button>
            @else
                <span class="badge badge-neutral">Dikelola Admin Provinsi (Mode Baca)</span>
            @endif
        </div>
    </div>

    <div class="card">
        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($straws as $st)
                <div class="mobile-row stack-sm">
                    <div class="mobile-row-top">
                        <div class="mobile-row-left">
                            @if($canManageStraws)
                                <div class="action-menu" data-action-menu>
                                    <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi straw {{ $st->bull_name }}">
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </button>
                                    <div class="action-popover" role="menu">
                                        <button type="button" class="action-item action-item-warning" role="menuitem"
                                            @click="editStraw = { id: {{ $st->id }}, breed: '{{ addslashes($st->breed) }}', kode_bull: '{{ addslashes($st->effective_kode_bull) }}', kode_batch: '{{ addslashes($st->kode_batch ?? '') }}', bull_name: '{{ addslashes($st->bull_name) }}', producer: '{{ addslashes($st->producer ?? '') }}', is_active: {{ $st->is_active ? 'true' : 'false' }}, notes: '{{ addslashes($st->notes ?? '') }}' }; openEditModal = true">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Straw
                                        </button>
                                        <div class="action-divider"></div>
                                        <form action="{{ route('straws.destroy', $st->id) }}" method="POST" onsubmit="return confirm('Hapus straw ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="action-item action-item-danger" role="menuitem">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Straw
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <span class="badge badge-teal">{{ $st->breed }}</span>
                                <div class="fw-bold" style="margin-top: 4px;">{{ $st->bull_name }}</div>
                                <div class="text-xs text-muted">{{ $st->producer ?: 'BBIB Singosari' }}</div>
                            </div>
                        </div>
                        <span class="badge {{ $st->is_active ? 'badge-success' : 'badge-neutral' }}">
                            {{ $st->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="grid-2 sub-box text-xs">
                        <div>
                            <span class="text-muted" style="display:block;">Kode Bull</span>
                            <strong class="font-mono text-primary">{{ $st->effective_kode_bull }}</strong>
                        </div>
                        <div>
                            <span class="text-muted" style="display:block;">Kode Batch</span>
                            <strong class="font-mono">{{ $st->kode_batch ?: '-' }}</strong>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card-pad text-center text-xs text-muted">Belum ada master straw pejantan terdaftar.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        @if($canManageStraws)
                            <th class="col-action">Aksi</th>
                        @endif
                        <th>Rumpun</th>
                        <th>Kode Bull</th>
                        <th>Kode Batch</th>
                        <th>Nama Pejantan</th>
                        <th>Produsen / Sumber</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($straws as $st)
                    <tr>
                        @if($canManageStraws)
                        <td class="col-action">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $st->bull_name }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <button type="button" class="action-item action-item-warning" role="menuitem"
                                        @click="editStraw = { id: {{ $st->id }}, breed: '{{ addslashes($st->breed) }}', kode_bull: '{{ addslashes($st->effective_kode_bull) }}', kode_batch: '{{ addslashes($st->kode_batch ?? '') }}', bull_name: '{{ addslashes($st->bull_name) }}', producer: '{{ addslashes($st->producer ?? '') }}', is_active: {{ $st->is_active ? 'true' : 'false' }}, notes: '{{ addslashes($st->notes ?? '') }}' }; openEditModal = true">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Straw
                                    </button>
                                    <div class="action-divider"></div>
                                    <form action="{{ route('straws.destroy', $st->id) }}" method="POST" onsubmit="return confirm('Hapus straw ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="action-item action-item-danger" role="menuitem">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Straw
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                        @endif
                        <td class="fw-bold text-teal">{{ $st->breed }}</td>
                        <td class="font-mono fw-bold text-primary">{{ $st->effective_kode_bull }}</td>
                        <td class="font-mono text-muted">{{ $st->kode_batch ?: '-' }}</td>
                        <td class="fw-bold">{{ $st->bull_name }}</td>
                        <td class="text-muted">{{ $st->producer ?: 'BBIB Singosari' }}</td>
                        <td>
                            <span class="badge {{ $st->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $st->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canManageStraws ? 7 : 6 }}" class="text-center text-muted" style="padding: 28px;">Belum ada master straw pejantan terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($canManageStraws)
    {{-- Modal Tambah Master Straw --}}
    <div x-show="openAddModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openAddModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Master Identitas Pejantan</h2>
                <button type="button" @click="openAddModal = false" class="modal-close" aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('straws.store') }}" method="POST">
                @csrf
                <div class="modal-body stack-sm">
                    <div>
                        <label class="form-label">1. Rumpun Pejantan <span class="req">*</span></label>
                        <select name="breed" required class="form-select">
                            @foreach($breeds as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label class="form-label">2. Kode Bull <span class="req">*</span></label>
                            <input type="text" name="kode_bull" required placeholder="LIM-8890" class="form-control font-mono">
                        </div>
                        <div>
                            <label class="form-label">3. Kode Batch</label>
                            <input type="text" name="kode_batch" placeholder="B26-014" class="form-control font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Nama Pejantan (Opsional)</label>
                        <input type="text" name="bull_name" placeholder="Mis: Bima Limosin Super" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Produsen / Balai IB (Opsional)</label>
                        <input type="text" name="producer" value="BBIB Singosari" placeholder="BBIB Singosari / BIB Lembang" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openAddModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Straw</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Master Straw --}}
    <div x-show="openEditModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openEditModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Edit Master Identitas Pejantan</h2>
                <button type="button" @click="openEditModal = false" class="modal-close" aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'/straws/' + editStraw.id" method="POST">
                @csrf @method('PUT')
                <div class="modal-body stack-sm">
                    <div>
                        <label class="form-label">1. Rumpun Pejantan <span class="req">*</span></label>
                        <select name="breed" x-model="editStraw.breed" required class="form-select">
                            @foreach($breeds as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label class="form-label">2. Kode Bull <span class="req">*</span></label>
                            <input type="text" name="kode_bull" x-model="editStraw.kode_bull" required class="form-control font-mono">
                        </div>
                        <div>
                            <label class="form-label">3. Kode Batch</label>
                            <input type="text" name="kode_batch" x-model="editStraw.kode_batch" class="form-control font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Nama Pejantan</label>
                        <input type="text" name="bull_name" x-model="editStraw.bull_name" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Produsen / Balai IB</label>
                        <input type="text" name="producer" x-model="editStraw.producer" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openEditModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Straw</button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
@endsection
