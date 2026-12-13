@extends('layouts.app')

@section('title', 'Hirarki Wilayah Dinas Peternakan & Perkebunan Provinsi Gorontalo')

@section('content')
<div class="stack"
     x-data="{
        openRegModal: false,
        openDistModal: false,
        openVillModal: false,
        openEditRegModal: false,
        openEditDistModal: false,
        openEditVillModal: false,
        editRegData: { id: '', code: '', name: '' },
        editDistData: { id: '', code: '', name: '', regency_name: '' },
        editVillData: { id: '', code: '', name: '', district_name: '' },
        openEditReg(r) {
            this.editRegData = { id: r.id, code: r.code, name: r.name };
            this.openEditRegModal = true;
        },
        openEditDist(d) {
            this.editDistData = { id: d.id, code: d.code, name: d.name, regency_name: d.regency ? d.regency.name : '' };
            this.openEditDistModal = true;
        },
        openEditVill(v, distName) {
            this.editVillData = { id: v.id, code: v.code, name: v.name, district_name: distName };
            this.openEditVillModal = true;
        }
     }"
     @keydown.escape.window="openRegModal = false; openDistModal = false; openVillModal = false; openEditRegModal = false; openEditDistModal = false; openEditVillModal = false">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-map-location-dot text-primary" aria-hidden="true"></i>
                <span>Hirarki Wilayah Dinas Peternakan &amp; Perkebunan Provinsi Gorontalo</span>
            </h1>
            <p class="page-header-sub">Struktur wilayah (Kabupaten/Kota, Kecamatan, hingga Desa/Kelurahan) sebagai acuan NIK dan zonasi populasi ternak.</p>
        </div>

        @if(auth()->check() && auth()->user()->isAdmin())
        <div class="page-header-actions">
            @if(auth()->user()->isAdminProvinsi())
            <button type="button" @click="openRegModal = true" class="btn btn-secondary">+ Tambah Kab/Kota</button>
            @endif
            <button type="button" @click="openDistModal = true" class="btn btn-secondary">+ Tambah Kecamatan</button>
            <button type="button" @click="openVillModal = true" class="btn btn-primary">+ Tambah {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa' }}</button>
        </div>
        @endif
    </div>

    <div data-region-search></div>
    <div class="stack">
        @foreach($regencies as $reg)
        @php
            $isCity = str_contains(strtolower($reg->name), 'kota');
            $regCodeLabel = $isCity ? 'KODE KOTA' : 'KODE KAB';
            $unitLabel = $isCity ? 'Kelurahan' : 'Desa';
        @endphp
        <div class="card card-pad stack-sm" data-area="{{ $reg->name }} {{ $reg->code }}">
            <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                <div class="flex-row flex-wrap">
                    <span class="badge badge-teal font-mono tabular-nums">{{ $regCodeLabel }}: {{ $reg->code }}</span>
                    <h2 class="fw-bold" style="font-size: 16px;">{{ $reg->name }}</h2>
                    @if(auth()->check() && auth()->user()->isAdminProvinsi())
                        <button type="button" @click="openEditReg(@js($reg->only(['id','code','name'])))" aria-label="Edit {{ $reg->name }}" class="btn btn-secondary btn-sm" title="Edit Nama / Kode {{ $reg->name }}">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
                <span class="badge badge-neutral tabular-nums">{{ $reg->districts->count() }} Kecamatan</span>
            </div>

            <div class="grid-3">
                @forelse($reg->districts as $d)
                <div class="sub-box stack-xs" data-district="{{ $d->name }} {{ $d->code }}">
                    <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 6px;">
                        <div class="min-w-0 flex-1">
                            <span class="font-mono text-xs fw-bold text-primary tabular-nums">KEC: {{ $d->code }}</span>
                            <div class="flex-row" style="gap: 6px;">
                                <h3 class="fw-bold text-sm" style="truncate">{{ $d->name }}</h3>
                                @if(auth()->check() && auth()->user()->isAdmin())
                                <button type="button" @click="openEditDist(@js($d->only(['id','code','name']) + ['regency' => ['name' => $reg->name]]))" aria-label="Edit Kecamatan {{ $d->name }}" class="text-muted" style="border:0; background:transparent;" title="Edit Kecamatan {{ $d->name }}">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                </button>
                                @endif
                            </div>
                        </div>
                        <span class="badge badge-neutral tabular-nums">{{ $d->villages->count() }} {{ $unitLabel }}</span>
                    </div>

                    <div class="region-scroll-list stack-xs">
                        @forelse($d->villages as $v)
                        <div class="village-item">
                            <span class="fw-600">{{ $unitLabel }} {{ $v->name }}</span>
                            <div class="flex-row" style="gap: 6px;">
                                <span class="font-mono text-xs text-warning fw-bold tabular-nums">[{{ $v->code }}]</span>
                                @if(auth()->check() && auth()->user()->isAdmin())
                                <button type="button" @click="openEditVill({{ json_encode($v) }}, '{{ addslashes($d->name) }}')" aria-label="Edit {{ $unitLabel }} {{ $v->name }}" class="text-muted" style="border:0; background:transparent;" title="Edit {{ $unitLabel }} {{ $v->name }}">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                </button>
                                @endif
                            </div>
                        </div>
                        @empty
                        <p class="text-xs text-muted">Belum ada {{ strtolower($unitLabel) }}.</p>
                        @endforelse
                    </div>
                </div>
                @empty
                <p class="text-xs text-muted">Belum ada kecamatan terdaftar di wilayah ini.</p>
                @endforelse
            </div>
        </div>
        @endforeach
    </div>

    @if(auth()->check() && auth()->user()->isAdminProvinsi())
    <div x-show="openRegModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openRegModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Kabupaten / Kota Baru</h2>
                <button type="button" @click="openRegModal = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('regions.store-regency') }}" method="POST">
                @csrf
                <div class="modal-body stack-sm">
                    <div>
                        <label for="add-reg-code" class="form-label">Kode Wilayah (misal: 75.02)</label>
                        <input id="add-reg-code" type="text" name="code" required placeholder="75.02" class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="add-reg-name" class="form-label">Nama Kabupaten / Kota</label>
                        <input id="add-reg-name" type="text" name="name" required placeholder="Kabupaten Gorontalo" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openRegModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="openEditRegModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openEditRegModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Edit Data Kabupaten / Kota</h2>
                <button type="button" @click="openEditRegModal = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'/regions/regency/' + editRegData.id" method="POST">
                @csrf @method('PUT')
                <div class="modal-body stack-sm">
                    <div>
                        <label for="edit-reg-code" class="form-label">Kode Wilayah (misal: 75.02)</label>
                        <input id="edit-reg-code" type="text" name="code" x-model="editRegData.code" required class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="edit-reg-name" class="form-label">Nama Kabupaten / Kota</label>
                        <input id="edit-reg-name" type="text" name="name" x-model="editRegData.name" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openEditRegModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Kab/Kota</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div x-show="openDistModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openDistModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Kecamatan Baru</h2>
                <button type="button" @click="openDistModal = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('regions.store-district') }}" method="POST">
                @csrf
                <div class="modal-body stack-sm">
                    <div>
                        <label for="add-dist-reg" class="form-label">Pilih Kabupaten / Kota</label>
                        <select id="add-dist-reg" name="regency_id" required class="form-select">
                            @foreach($regencies as $r)
                            <option value="{{ $r->id }}">{{ $r->code }} - {{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="add-dist-code" class="form-label">Kode Kecamatan (misal: 75.02.01)</label>
                        <input id="add-dist-code" type="text" name="code" required placeholder="75.02.01" class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="add-dist-name" class="form-label">Nama Kecamatan</label>
                        <input id="add-dist-name" type="text" name="name" required placeholder="Limboto" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openDistModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="openEditDistModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openEditDistModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Edit Data Kecamatan</h2>
                <button type="button" @click="openEditDistModal = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'/regions/district/' + editDistData.id" method="POST">
                @csrf @method('PUT')
                <div class="modal-body stack-sm">
                    <div x-show="editDistData.regency_name">
                        <label for="edit-dist-reg" class="form-label">Wilayah Kabupaten / Kota</label>
                        <input id="edit-dist-reg" type="text" x-model="editDistData.regency_name" disabled class="form-control">
                    </div>
                    <div>
                        <label for="edit-dist-code" class="form-label">Kode Kecamatan (misal: 75.02.01)</label>
                        <input id="edit-dist-code" type="text" name="code" x-model="editDistData.code" required class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="edit-dist-name" class="form-label">Nama Kecamatan</label>
                        <input id="edit-dist-name" type="text" name="name" x-model="editDistData.name" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openEditDistModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Kecamatan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="openVillModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openVillModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Tambah {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa / Kelurahan' }} Baru</h2>
                <button type="button" @click="openVillModal = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="{{ route('regions.store-village') }}" method="POST">
                @csrf
                <div class="modal-body stack-sm">
                    <div>
                        <label for="add-vill-dist" class="form-label">Pilih Kecamatan</label>
                        <select id="add-vill-dist" name="district_id" required class="form-select">
                            @foreach($districts as $d)
                            <option value="{{ $d->id }}">{{ $d->code }} - {{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="add-vill-code" class="form-label">Kode {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa' }} (4 digit, misal: 1001 / 2001)</label>
                        <input id="add-vill-code" type="text" name="code" required placeholder="1001" class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="add-vill-name" class="form-label">Nama {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa' }}</label>
                        <input id="add-vill-name" type="text" name="name" required placeholder="Kayubulan / Biawu" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openVillModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="openEditVillModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openEditVillModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Edit Data {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa / Kelurahan' }}</h2>
                <button type="button" @click="openEditVillModal = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="'/regions/village/' + editVillData.id" method="POST">
                @csrf @method('PUT')
                <div class="modal-body stack-sm">
                    <div x-show="editVillData.district_name">
                        <label for="edit-vill-dist" class="form-label">Kecamatan Induk</label>
                        <input id="edit-vill-dist" type="text" x-model="editVillData.district_name" disabled class="form-control">
                    </div>
                    <div>
                        <label for="edit-vill-code" class="form-label">Kode {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa' }} (4 digit, misal: 1001 / 2001)</label>
                        <input id="edit-vill-code" type="text" name="code" x-model="editVillData.code" required class="form-control tabular-nums">
                    </div>
                    <div>
                        <label for="edit-vill-name" class="form-label">Nama {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa' }}</label>
                        <input id="edit-vill-name" type="text" name="name" x-model="editVillData.name" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openEditVillModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-info">Update {{ (auth()->user() && auth()->user()->isAdminKota()) ? 'Kelurahan' : 'Desa' }}</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
