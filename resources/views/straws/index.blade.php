@extends('layouts.app')

@section('title', 'Master Identitas Pejantan (Straw) — Distribusi Provinsi')

@section('content')
@php
    $canManageStraws = auth()->check() && auth()->user()->isAdminProvinsi();
    $strawDetails = $straws->map(fn ($st) => [
        'id' => $st->id,
        'breed' => $st->breed,
        'kode_bull' => $st->effective_kode_bull,
        'kode_batch' => $st->kode_batch,
        'bull_name' => $st->bull_name,
        'producer' => $st->producer,
        'stock' => (int) $st->stock,
        'is_active' => (bool) $st->is_active,
        'notes' => $st->notes,
    ])->values();
@endphp
<div class="stack"
     x-data="{ openAddModal: false, openEditModal: false, openDetailModal: false, detailBreed: '', detailStraws: [], strawDetails: @js($strawDetails), editStraw: { id: '', breed: '', kode_bull: '', kode_batch: '', bull_name: '', producer: '', stock: 0, stockToAdd: '', is_active: true, notes: '' }, openDetail(breed) { this.detailBreed = breed; this.detailStraws = this.strawDetails.filter(s => s.breed === breed); this.openDetailModal = true; } }"
     @keydown.escape.window="openAddModal = false; openEditModal = false; openDetailModal = false">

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

    @if($errors->hasAny(['stock', 'stock_to_add']))
        <div class="alert alert-danger" role="alert">{{ $errors->first('stock') ?: $errors->first('stock_to_add') }}</div>
    @endif

    <div class="card">
        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($breedStocks as $breedStock)
                <div class="mobile-row stack-sm">
                    <div class="mobile-row-top">
                        <div class="mobile-row-left">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $breedStock->breed }}">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <button type="button" class="action-item action-item-info" role="menuitem" @click="openDetail('{{ addslashes($breedStock->breed) }}')">
                                        <i class="fa-solid fa-list"></i> Detail Straw
                                    </button>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="badge badge-teal">Rumpun</span>
                                <div class="fw-bold" style="margin-top: 4px;">{{ $breedStock->breed }}</div>
                            </div>
                        </div>
                        <span class="badge {{ (int) $breedStock->total_stock > 0 ? 'badge-success' : 'badge-neutral' }}">
                            Stok tersedia {{ number_format((int) $breedStock->total_stock) }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="card-pad text-center text-xs text-muted">Belum ada master straw pejantan terdaftar.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop Ringkasan Per Rumpun --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-action">Aksi</th>
                        <th>Rumpun</th>
                        <th>Stok tersedia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($breedStocks as $breedStock)
                    <tr>
                        <td class="col-action">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $breedStock->breed }}">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <button type="button" class="action-item action-item-info" role="menuitem" @click="openDetail('{{ addslashes($breedStock->breed) }}')">
                                        <i class="fa-solid fa-list"></i> Detail Straw
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="fw-bold text-teal">{{ $breedStock->breed }}</td>
                        <td>
                            <span class="badge {{ (int) $breedStock->total_stock > 0 ? 'badge-success' : 'badge-neutral' }}">
                                {{ number_format((int) $breedStock->total_stock) }} Straw
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted" style="padding: 28px;">Belum ada master straw pejantan terdaftar.</td>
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
                    <div>
                        <label for="straw-initial-stock" class="form-label">Jumlah stok awal <span class="req">*</span></label>
                        <input id="straw-initial-stock" name="stock" type="number" min="0" step="1" max="4294967295" value="{{ old('stock', 1) }}" required class="form-control">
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
                    <div>
                        <label for="straw-stock-to-add" class="form-label">Tambah stok</label>
                        <input id="straw-stock-to-add" name="stock_to_add" x-model="editStraw.stockToAdd" type="number" min="0" step="1" max="4294967295" placeholder="0" class="form-control">
                        <p class="form-hint" x-text="'Stok saat ini: ' + editStraw.stock + ' unit'"></p>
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

    {{-- Modal Detail Straw Per Rumpun --}}
    <div x-show="openDetailModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openDetailModal = false" class="modal-box" style="max-width: 760px;">
            <div class="modal-header">
                <h2 class="modal-title" x-text="'Detail Straw — ' + detailBreed"></h2>
                <button type="button" @click="openDetailModal = false" class="modal-close" aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama / Kode Bull</th>
                                <th>Kode Batch</th>
                                <th>Produsen</th>
                                <th>Stok</th>
                                <th>Status</th>
                                @if($canManageStraws)<th>Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="st in detailStraws" :key="st.id">
                                <tr>
                                    <td>
                                        <strong x-text="st.bull_name"></strong>
                                        <div class="text-xs font-mono text-primary" x-text="st.kode_bull"></div>
                                    </td>
                                    <td class="font-mono" x-text="st.kode_batch || '-' "></td>
                                    <td class="text-muted" x-text="st.producer || 'BBIB Singosari'"></td>
                                    <td class="tabular-nums" x-text="st.stock"></td>
                                    <td><span class="badge" :class="st.stock > 0 && st.is_active ? 'badge-success' : 'badge-neutral'" x-text="st.stock === 0 ? 'Habis' : (st.is_active ? 'Aktif' : 'Nonaktif')"></span></td>
                                    @if($canManageStraws)
                                    <td>
                                        <button type="button" class="btn btn-secondary btn-sm" @click="editStraw = { id: st.id, breed: st.breed, kode_bull: st.kode_bull, kode_batch: st.kode_batch || '', bull_name: st.bull_name, producer: st.producer || '', stock: st.stock, stockToAdd: '', is_active: st.is_active, notes: st.notes || '' }; openDetailModal = false; openEditModal = true">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </button>
                                    </td>
                                    @endif
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="openDetailModal = false" class="btn btn-secondary">Tutup</button>
            </div>
        </div>
    </div>

</div>
@endsection
