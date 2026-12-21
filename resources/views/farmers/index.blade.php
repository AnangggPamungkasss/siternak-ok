@extends('layouts.app')

@section('title', 'Data Pemilik Sapi (Peternak)')

@section('content')
<div class="stack"
     x-data="{ openModal: false, openEditModal: false, editData: { id: '', nik: '', name: '', phone: '', address: '', village_id: '' } }"
     @keydown.escape.window="openModal = false; openEditModal = false">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-users text-primary" aria-hidden="true"></i>
                <span>Data Pemilik Sapi (Peternak)</span>
            </h1>
            <p class="page-header-sub">
                1 peternak dapat memiliki banyak sapi betina. NIK KTP bersifat <strong>opsional</strong> dan tersedia filter khusus untuk pemilik tanpa NIK.
            </p>
        </div>

        @if(auth()->check() && auth()->user()->can('manage-farmers'))
        <div class="page-header-actions">
            <button type="button" @click="openModal = true" class="btn btn-primary">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Tambah Pemilik Sapi</span>
            </button>
        </div>
        @endif
    </div>

    {{-- Ringkasan & Filter Cepat NIK --}}
    <div class="grid-3 tabular-nums">
        <a href="{{ route('farmers.index', array_merge(request()->except('nik_status', 'page'))) }}"
           class="stat-card {{ !$nikStatus ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label">Total Pemilik</span>
                <div class="stat-value">{{ number_format($totalFarmersCount) }}</div>
            </div>
            <div class="stat-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
        </a>
        <a href="{{ route('farmers.index', array_merge(request()->except('page'), ['nik_status' => 'with_nik'])) }}"
           class="stat-card {{ $nikStatus === 'with_nik' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-primary">Memiliki NIK</span>
                <div class="stat-value text-primary">{{ number_format($withNikCount) }}</div>
            </div>
            <div class="stat-icon"><i class="fa-solid fa-id-card" aria-hidden="true"></i></div>
        </a>
        <a href="{{ route('farmers.index', array_merge(request()->except('page'), ['nik_status' => 'without_nik'])) }}"
           class="stat-card {{ $nikStatus === 'without_nik' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-warning">Tanpa NIK</span>
                <div class="stat-value text-warning">{{ number_format($withoutNikCount) }}</div>
            </div>
            <div class="stat-icon" style="color: var(--warning);"><i class="fa-solid fa-user-tag" aria-hidden="true"></i></div>
        </a>
    </div>

    {{-- Bar Pencarian & Filter --}}
    <div class="card card-pad">
        <form data-workspace-filters action="{{ route('farmers.index') }}" method="GET" class="form-grid">
            <input type="text" name="search" value="{{ $search }}" placeholder="{{ $canViewPrivateData ? 'Cari nama pemilik, NIK, atau HP...' : 'Cari nama pemilik...' }}" class="form-control">

            @if(!auth()->check() || !auth()->user()->isAdminKabupaten())
                <select name="regency_id" class="form-select">
                    <option value="">-- Semua Kabupaten/Kota --</option>
                    @foreach($regencies as $reg)
                        <option value="{{ $reg->id }}" {{ $regencyId == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="nik_status" class="form-select">
                <option value="">-- Semua Status NIK --</option>
                <option value="with_nik" {{ $nikStatus === 'with_nik' ? 'selected' : '' }}>Ada NIK KTP</option>
                <option value="without_nik" {{ $nikStatus === 'without_nik' ? 'selected' : '' }}>Tanpa NIK</option>
            </select>

            <div class="flex-row">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('farmers.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="card">
        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($farmers as $farmer)
                <div class="mobile-row stack-sm">
                    <div class="mobile-row-top">
                        <div class="mobile-row-left">
                            @if(auth()->check() && auth()->user()->can('manage-farmers'))
                                <div class="action-menu" data-action-menu>
                                    <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $farmer->name }}">
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </button>
                                    <div class="action-popover" role="menu">
                                        <button type="button" class="action-item action-item-warning" role="menuitem"
                                            @click="editData = @js($farmer->only(['id', 'nik', 'name', 'phone', 'address', 'village_id'])); openEditModal = true">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Pemilik
                                        </button>
                                        <div class="action-divider"></div>
                                        <form action="{{ route('farmers.toggle-status', $farmer->id) }}" method="POST" onsubmit="return confirm('{{ $farmer->is_active ? 'Nonaktifkan' : 'Aktifkan' }} pemilik ini?')">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="action-item {{ $farmer->is_active ? 'action-item-danger' : 'action-item-warning' }}" role="menuitem">
                                                <i class="fa-solid {{ $farmer->is_active ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i> {{ $farmer->is_active ? 'Nonaktifkan Pemilik' : 'Aktifkan Pemilik' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                @can('view-farmer-private-data')
                                    @if($farmer->nik)
                                        <span class="code-chip">{{ $farmer->nik }}</span>
                                    @else
                                        <span class="badge badge-warning">Tanpa NIK</span>
                                    @endif
                                @else
                                    <span class="badge badge-neutral">Data pribadi terlindungi</span>
                                @endcan
                                <div class="fw-bold" style="margin-top: 4px;">{{ $farmer->name }}</div>
                                <span class="badge {{ $farmer->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $farmer->is_active ? 'AKTIF' : 'NONAKTIF' }}</span>
                                <div class="text-xs text-muted">{{ $farmer->regency->name ?? '-' }} &middot; Kec. {{ $farmer->district->name ?? '-' }}</div>
                                @can('view-farmer-private-data')
                                    <div class="text-xs text-muted font-mono tabular-nums" style="margin-top: 2px;">
                                        <i class="fa-solid fa-phone text-primary" aria-hidden="true"></i> {{ $farmer->phone ?? '-' }}
                                    </div>
                                @endcan
                            </div>
                        </div>

                        <span class="badge badge-success tabular-nums">{{ $farmer->cows->count() }} Ekor</span>
                    </div>
                </div>
            @empty
                <div class="card-pad text-center text-muted text-xs">Belum ada data pemilik sapi sesuai filter.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        @if(auth()->check() && auth()->user()->can('manage-farmers'))
                            <th class="col-action">Aksi</th>
                        @endif
                        <th>NIK KTP (Opsional)</th>
                        <th>Nama Pemilik Sapi</th>
                        <th>Status</th>
                        <th>No. Telepon</th>
                        <th>Wilayah</th>
                        <th>Jumlah Sapi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($farmers as $farmer)
                    <tr>
                        @if(auth()->check() && auth()->user()->can('manage-farmers'))
                        <td class="col-action">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $farmer->name }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <button type="button" class="action-item action-item-warning" role="menuitem"
                                        @click="editData = @js($farmer->only(['id', 'nik', 'name', 'phone', 'address', 'village_id'])); openEditModal = true">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Pemilik
                                    </button>
                                    <div class="action-divider"></div>
                                    <form action="{{ route('farmers.toggle-status', $farmer->id) }}" method="POST" onsubmit="return confirm('{{ $farmer->is_active ? 'Nonaktifkan' : 'Aktifkan' }} pemilik ini?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="action-item {{ $farmer->is_active ? 'action-item-danger' : 'action-item-warning' }}" role="menuitem">
                                            <i class="fa-solid {{ $farmer->is_active ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i> {{ $farmer->is_active ? 'Nonaktifkan Pemilik' : 'Aktifkan Pemilik' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                        @endif
                        <td class="font-mono nowrap tabular-nums">
                            @can('view-farmer-private-data')
                                @if($farmer->nik)
                                    <span class="fw-bold text-primary">{{ $farmer->nik }}</span>
                                @else
                                    <span class="badge badge-warning">Tanpa NIK</span>
                                @endif
                            @else
                                <span class="badge badge-neutral">Terlindungi</span>
                            @endcan
                        </td>
                        <td class="fw-bold nowrap">{{ $farmer->name }}</td>
                        <td class="nowrap"><span class="badge {{ $farmer->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $farmer->is_active ? 'AKTIF' : 'NONAKTIF' }}</span></td>
                        <td class="nowrap tabular-nums text-muted">@can('view-farmer-private-data'){{ $farmer->phone ?? '-' }}@else<span class="text-xs">Terlindungi</span>@endcan</td>
                        <td class="text-muted">
                            <strong style="color: var(--text);">{{ $farmer->regency->name ?? '-' }}</strong>,
                            Kec. {{ $farmer->district->name ?? '-' }}
                            ({{ ($farmer->regency && str_contains(strtolower($farmer->regency->name), 'kota')) ? 'Kel.' : 'Desa' }} {{ $farmer->village->name ?? '-' }})
                        </td>
                        <td class="nowrap tabular-nums">
                            <span class="badge badge-success">{{ $farmer->cows->count() }} Ekor</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->check() && auth()->user()->can('manage-farmers') ? 7 : 6 }}" class="text-center text-muted" style="padding: 28px;">Belum ada data pemilik sapi sesuai filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($farmers->hasPages())
            {{ $farmers->links() }}
        @endif
    </div>

    @if(auth()->check() && auth()->user()->can('manage-farmers'))
    {{-- Modal Tambah Pemilik Sapi --}}
    <div x-show="openModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Pemilik Sapi Baru</h2>
                <button @click="openModal = false" type="button" class="modal-close" aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('farmers.store') }}" method="POST"
                  x-data="{
                      matches: [], area: @js($regencyId ?? ''), query: '', failed: false,
                      async lookup() {
                          const term = this.query.trim();
                          const area = this.area;
                          this.matches = [];
                          this.failed = false;
                          if (term.length < 2) return;
                          const url = new URL(@js(route('farmers.search-json')));
                          url.search = new URLSearchParams({q: term, regency_id: area});
                          try {
                              const response = await fetch(url, {headers: {Accept: 'application/json'}});
                              if (!response.ok) throw new Error();
                              const results = await response.json();
                              if (term === this.query.trim() && area === this.area) this.matches = results;
                          } catch {
                              this.failed = true;
                          }
                      }
                  }">
                @csrf
                <div class="modal-body stack-sm">
                    <div>
                        <label for="add-farmer-area" class="form-label">Kabupaten/kota</label>
                        <select id="add-farmer-area" class="form-select" x-model="area" @change="$refs.village.value = ''; $nextTick(() => lookup())">
                            @unless(auth()->user()->isAdminKabupaten())
                                <option value="">Semua kabupaten/kota</option>
                            @endunless
                            @foreach($regencies as $reg)
                                <option value="{{ $reg->id }}">{{ $reg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="add-farmer-name" class="form-label">Nama Lengkap Pemilik <span class="req">*</span></label>
                        <input id="add-farmer-name" x-model="query" @input.debounce.300ms="lookup()" type="text" name="name" required placeholder="Contoh: Ahmad Mohamad" class="form-control">
                    </div>
                    <div>
                        <div x-show="matches.length" aria-live="polite" class="stack-xs">
                            <strong>Peternak terdaftar dengan nama serupa</strong>
                            <template x-for="person in matches" :key="person.id">
                                <a :href="@js(route('farmers.index')) + '?' + new URLSearchParams({search: person.name, regency_id: area})"
                                   x-text="[person.name, person.nik].filter(Boolean).join(' · ')"></a>
                            </template>
                        </div>
                        <p x-show="failed" class="text-danger">Pencarian peternak gagal. Periksa koneksi.</p>
                        <label for="add-farmer-nik" class="form-label">NIK KTP (Opsional, 16 Digit)</label>
                        <input id="add-farmer-nik" type="text" name="nik" maxlength="16" placeholder="Kosongkan jika pemilik belum memiliki NIK" class="form-control font-mono tabular-nums">
                    </div>
                    <div>
                        <label for="add-farmer-phone" class="form-label">No. Telepon / WhatsApp (Opsional)</label>
                        <input id="add-farmer-phone" type="text" name="phone" placeholder="08xxxxxxxxxx" class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="add-farmer-village" class="form-label">Desa / Kelurahan Domisili <span class="req">*</span></label>
                        <select id="add-farmer-village" x-ref="village" name="village_id" required class="form-select">
                            <option value="">-- Pilih Desa/Kelurahan --</option>
                            @foreach($districts as $dist)
                                <optgroup :disabled="area && area != {{ $dist->regency_id }}" x-show="!area || area == {{ $dist->regency_id }}" label="{{ $dist->regency->name ?? '' }} · Kec. {{ $dist->name }}">
                                    @foreach($dist->villages as $v)
                                        <option value="{{ $v->id }}">{{ $v->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="add-farmer-address" class="form-label">Alamat Lengkap (Opsional)</label>
                        <textarea id="add-farmer-address" name="address" rows="2" class="form-textarea"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Pemilik Sapi --}}
    <div x-show="openEditModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openEditModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Edit Data Pemilik Sapi</h2>
                <button @click="openEditModal = false" type="button" class="modal-close" aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'/farmers/' + editData.id" method="POST">
                @csrf @method('PUT')
                <div class="modal-body stack-sm">
                    <div>
                        <label for="edit-farmer-name" class="form-label">Nama Lengkap Pemilik <span class="req">*</span></label>
                        <input id="edit-farmer-name" type="text" name="name" x-model="editData.name" required class="form-control">
                    </div>
                    <div>
                        <label for="edit-farmer-nik" class="form-label">NIK KTP (Opsional, 16 Digit)</label>
                        <input id="edit-farmer-nik" type="text" name="nik" x-model="editData.nik" maxlength="16" placeholder="Boleh dikosongkan" class="form-control font-mono tabular-nums">
                    </div>
                    <div>
                        <label for="edit-farmer-phone" class="form-label">No. Telepon / WhatsApp</label>
                        <input id="edit-farmer-phone" type="text" name="phone" x-model="editData.phone" class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="edit-farmer-village" class="form-label">Desa / Kelurahan <span class="req">*</span></label>
                        <select id="edit-farmer-village" name="village_id" x-model="editData.village_id" required class="form-select">
                            @foreach($districts as $dist)
                                <optgroup label="{{ $dist->regency->name ?? '' }} · Kec. {{ $dist->name }}">
                                    @foreach($dist->villages as $v)
                                        <option value="{{ $v->id }}">{{ $v->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit-farmer-address" class="form-label">Alamat</label>
                        <textarea id="edit-farmer-address" name="address" x-model="editData.address" rows="2" class="form-textarea"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openEditModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
@endsection
