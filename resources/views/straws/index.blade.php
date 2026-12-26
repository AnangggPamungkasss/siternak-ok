@extends('layouts.app')

@section('title', 'Master Identitas Pejantan (Straw) — Distribusi Provinsi')

@section('content')
@php
    $canManageStraws = auth()->user()?->isAdminProvinsi() && auth()->user()->can('manage-straws');
    $restockStraw = $errors->restock->any() ? $straws->firstWhere('id', (int) old('restock_straw_id')) : null;
    $restockState = $restockStraw ? [
        'url' => route('straws.restock', $restockStraw),
        'label' => $restockStraw->display_label,
        'stock' => $restockStraw->stock,
        'addition' => old('stock_to_add'),
    ] : null;
@endphp
<div class="stack"
     x-data="{
         openAddModal: false, openEditModal: false, editStraw: {},
         restock: @js($restockState), restockTrigger: null,
         openRestock(data, trigger) {
             this.restockTrigger = trigger;
             this.restock = { ...data, addition: '' };
             this.$nextTick(() => this.$refs.stockInput.focus());
         },
         closeRestock() {
             this.restock = null;
             this.$nextTick(() => this.restockTrigger?.focus());
         }
     }" x-init="if (restock) $nextTick(() => $refs.stockInput.focus())"
     @keydown.escape.window="openAddModal = false; openEditModal = false; if (restock) closeRestock()">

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
            <a href="{{ route('straws.distribution') }}" class="btn btn-secondary">Stok distribusi inseminator</a>
            @if($canManageStraws)
                <a href="{{ route('straws.audits') }}" class="btn btn-secondary">Audit stok</a>
                <button type="button" @click="openAddModal = true" class="btn btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Tambah Master Straw</span>
                </button>
            @else
                <span class="badge badge-neutral">Dikelola Admin Provinsi (Mode Baca)</span>
            @endif
        </div>
    </div>

    @if($errors->damage->any())
        <div class="alert alert-danger" role="alert">{{ $errors->damage->first() }}</div>
    @endif
    @if($errors->hasAny(['stock', 'stock_to_add', 'original_stock']))
        <div class="alert alert-danger" role="alert">{{ $errors->first('stock') ?: $errors->first('stock_to_add') ?: $errors->first('original_stock') }}</div>
    @endif

    <form method="GET" action="{{ route('straws.index') }}" class="card card-pad stack-xs">
        <label for="straw-search" class="form-label">Cari kode bull, kode batch, atau rumpun</label>
        <div class="flex-row flex-wrap">
            <input id="straw-search" name="search" type="search" value="{{ $search }}" maxlength="100"
                   placeholder="Contoh: LIM-8890 atau B26-014" class="form-control flex-1">
            <button type="submit" class="btn btn-primary">Cari Straw</button>
            @if($search !== '')<a href="{{ route('straws.index') }}" class="btn btn-secondary">Hapus Pencarian</a>@endif
        </div>
    </form>

    @if($breedStocks->isNotEmpty())
        <details class="card card-pad">
            <summary class="fw-bold">Ringkasan stok tersedia per rumpun</summary>
            <div class="flex-row flex-wrap" style="margin-top: 8px;">
                @foreach($breedStocks as $breedStock)
                    <span class="badge badge-neutral">{{ $breedStock->breed }} · {{ number_format((int) $breedStock->total_stock) }} unit</span>
                @endforeach
            </div>
        </details>
    @endif

    <div class="grid-3">
        @forelse($straws as $straw)
            @php
                $editData = [
                    'url' => route('straws.update', $straw), 'breed' => $straw->breed,
                    'kode_bull' => $straw->effective_kode_bull, 'kode_batch' => $straw->kode_batch,
                    'bull_name' => $straw->bull_name, 'producer' => $straw->producer,
                    'stock' => $straw->stock, 'finalStock' => '', 'notes' => $straw->notes,
                ];
                $restockData = [
                    'url' => route('straws.restock', $straw), 'label' => $straw->display_label, 'stock' => $straw->stock,
                ];
            @endphp
            <article class="card card-pad stack-sm">
                <div class="flex-between flex-wrap">
                    <h2 class="card-title">{{ $straw->breed }} · {{ $straw->effective_kode_bull }}</h2>
                    <span class="badge {{ $straw->stock > 0 && $straw->is_active ? 'badge-success' : 'badge-neutral' }}">
                        {{ $straw->stock === 0 ? 'Habis' : number_format($straw->stock) . ' unit' }}
                    </span>
                </div>
                <div class="text-sm">
                    <div>Batch {{ $straw->kode_batch ?: '—' }} @if(!$straw->is_active && $straw->stock > 0) · Nonaktif @endif</div>
                    <div class="text-muted">{{ $straw->bull_name }} · {{ $straw->producer ?: '—' }}</div>
                </div>
                @if($canManageStraws)
                    <div class="flex-row flex-wrap">
                        <button type="button" class="btn btn-primary btn-sm"
                                @click="openRestock(@js($restockData), $event.currentTarget)"
                                aria-label="Tambah stok {{ $straw->effective_kode_bull }} batch {{ $straw->kode_batch ?: 'tanpa kode' }}">Tambah Stok</button>
                        <button type="button" class="btn btn-secondary btn-sm"
                                @click="editStraw = @js($editData); openEditModal = true"
                                aria-label="Edit {{ $straw->effective_kode_bull }} batch {{ $straw->kode_batch ?: 'tanpa kode' }}">Edit</button>
                        <a class="btn btn-secondary btn-sm" href="{{ route('straws.audits', ['batch' => $straw->id]) }}">Riwayat</a>
                    </div>
                    @if($straw->is_active && $straw->stock > 0)
                        <details>
                            <summary class="text-sm fw-bold">Catat straw rusak</summary>
                            <form action="{{ route('straws.damage', $straw) }}" method="POST" enctype="multipart/form-data" class="stack-sm">
                                @csrf
                                <input type="hidden" name="original_stock" value="{{ $straw->stock }}">
                                <label class="form-label">Jumlah rusak (unit)
                                    <input class="form-control" type="number" name="quantity" min="1" max="{{ $straw->stock }}" step="1" required>
                                </label>
                                <label class="form-label">Keterangan kerusakan
                                    <textarea class="form-control" name="reason" maxlength="500" required></textarea>
                                </label>
                                <label class="form-label">Foto bukti (JPG, PNG, WebP hingga 5 MB)
                                    <input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                                </label>
                                <button type="submit" class="btn btn-primary">Simpan dan kurangi stok</button>
                            </form>
                        </details>
                    @endif
                @endif
            </article>
        @empty
            <p class="card card-pad">{{ $search !== '' ? 'Straw tidak ditemukan. Coba kode bull atau batch lain.' : 'Belum ada master straw.' }}</p>
        @endforelse
    </div>
    @if($straws->hasPages())
        <div class="card">{{ $straws->links() }}</div>
    @endif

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
            <form :action="editStraw.url" method="POST">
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
                        <label for="straw-notes" class="form-label">Catatan (opsional)</label>
                        <textarea id="straw-notes" name="notes" x-model="editStraw.notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div>
                        <label for="straw-final-stock" class="form-label">Stok akhir (unit)</label>
                        <input type="hidden" name="original_stock" :value="editStraw.stock">
                        <input id="straw-final-stock" name="stock" x-model="editStraw.finalStock" type="number" min="0" step="1" max="4294967295"
                               :placeholder="editStraw.stock" aria-describedby="straw-stock-hint" class="form-control">
                        <p id="straw-stock-hint" class="form-hint">
                            Stok saat ini <strong x-text="editStraw.stock"></strong> unit.
                            Isi jumlah yang benar atau kosongkan jika stok sudah sesuai.
                        </p>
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

    @if($canManageStraws)
        <div x-show="restock" x-cloak class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="restock-title">
            <div class="modal-box" @click.away="if (restock) closeRestock()"
                 @keydown.tab="
                    const { closeStock, saveStock } = $refs;
                    if ($event.shiftKey && document.activeElement === closeStock) { $event.preventDefault(); saveStock.focus(); }
                    if (!$event.shiftKey && document.activeElement === saveStock) { $event.preventDefault(); closeStock.focus(); }
                 ">
                <div class="modal-header">
                    <h2 id="restock-title" class="modal-title">Tambah Stok Straw</h2>
                    <button type="button" x-ref="closeStock" @click="closeRestock()" class="modal-close" aria-label="Tutup">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <form :action="restock?.url" method="POST">
                    @csrf @method('PATCH')
                    <div class="modal-body stack-sm">
                        <p class="fw-bold" x-text="restock?.label"></p>
                        <p class="text-sm text-muted" x-text="'Stok saat ini: ' + (restock?.stock ?? 0) + ' unit'"></p>
                        <div>
                            <label for="restock-quantity" class="form-label">Jumlah unit yang ditambahkan</label>
                            <input id="restock-quantity" x-ref="stockInput" :value="restock?.addition ?? ''" name="stock_to_add"
                                   type="number" min="1" max="4294967295" step="1" required class="form-control"
                                   @if($errors->restock->has('stock_to_add')) aria-invalid="true" aria-describedby="restock-error" @endif>
                            @error('stock_to_add', 'restock')
                                <p id="restock-error" x-show="restock?.url === @js($restockState['url'] ?? null)" class="text-danger text-sm" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" @click="closeRestock()">Batal</button>
                        <button type="submit" x-ref="saveStock" class="btn btn-primary">Simpan Tambahan Stok</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
@endsection
