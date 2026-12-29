@extends('layouts.app')

@section('title', $selectedCow ? 'Input IB Lanjutan (IB ke-' . $selectedCow->getNextIbNumber() . ')' : 'Input Laporan Inseminasi Buatan (IB)')

@section('content')
@php
    $regenciesPayload = $regencies->map(function ($reg) {
        return [
            'id' => $reg->id,
            'name' => $reg->name,
            'districts' => $reg->districts->map(function ($dist) {
                return [
                    'id' => $dist->id,
                    'name' => $dist->name,
                    'villages' => $dist->villages->map(function ($vil) {
                        return ['id' => $vil->id, 'name' => $vil->name];
                    })->values(),
                ];
            })->values(),
        ];
    })->values();

    $strawsPayload = $straws->map(function ($st) {
        return [
            'id' => $st->id,
            'breed' => $st->breed,
            'kode_bull' => $st->effective_kode_bull,
            'kode_batch' => $st->kode_batch ?? '',
            'producer' => $st->producer ?? '',
            'stock' => (int) $st->stock,
            'label' => $st->display_label,
        ];
    })->values();

    $farmersPayload = $farmers->map(function ($f) {
        return [
            'id' => $f->id,
            'name' => $f->name,
            'nik' => auth()->user()->can('view-farmer-private-data') ? $f->nik : null,
            'regency_id' => $f->regency_id,
            'village' => $f->village?->name,
            'cows_count' => (int) ($f->cows_count ?? $f->cows->count()),
            'cows' => $f->cows->map(function ($c) {
                return [
                    'id' => $c->id,
                    'name' => $c->name ?: $c->cow_nik,
                    'cow_nik' => $c->cow_nik,
                    'breed' => $c->breed,
                    'status' => $c->current_status,
                ];
            })->values(),
        ];
    })->values();

    $defaultRegencyId = old('regency_id', auth()->user()->isAdminKabupaten() ? auth()->user()->regency_id : '');
@endphp

<div class="container-medium stack">

    @if($errors->any())
        <div role="alert" class="alert alert-danger">
            <div class="stack-xs">
                @foreach($errors->all() as $error)
                    <div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $error }}</div>
                @endforeach
            </div>
        </div>
    @endif

    @if($selectedCow)
        <div class="card card-pad stack"
             x-data="{ strawMode: '{{ old('straw_mode', 'master') }}', selectedStrawBreed: '', selectedStrawId: '{{ old('bull_straw_id', '') }}', straws: @js($strawsPayload), init() { const selected = this.straws.find(s => String(s.id) === String(this.selectedStrawId)); if (selected) this.selectedStrawBreed = selected.breed; }, get availableStrawBreeds() { return [...new Set(this.straws.map(s => s.breed))]; }, get availableStraws() { return this.straws.filter(s => s.breed === this.selectedStrawBreed); }, get selectedStrawStock() { return this.availableStraws.reduce((total, straw) => total + straw.stock, 0); }, get selectedStrawObj() { return this.straws.find(s => String(s.id) === String(this.selectedStrawId)) || null; } }">
            <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 14px;">
                <div>
                    <span class="badge badge-warning"><i class="fa-solid fa-repeat" aria-hidden="true"></i> IB Lanjutan &middot; IB ke-{{ $selectedCow->getNextIbNumber() }}</span>
                    <h1 class="fw-bold" style="font-size: 18px; margin-top: 6px;">{{ $selectedCow->name }} ({{ $selectedCow->breed }})</h1>
                    <p class="text-xs text-muted" style="margin-top: 2px;">
                        NIK Sapi: <strong class="font-mono text-primary">{{ $selectedCow->cow_nik }}</strong>
                        &middot; Pemilik: <strong>{{ $selectedCow->farmer->name ?? '-' }}</strong>
                        &middot; {{ $selectedCow->regency->name ?? '-' }}, Kec. {{ $selectedCow->district->name ?? '-' }}
                    </p>
                </div>
                <a href="{{ route('cows.show', $selectedCow->id) }}" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Detail Sapi
                </a>
            </div>

            @if($selectedCow->pregnancyRecords->first())
                <div class="alert alert-info text-xs">
                    Riwayat terakhir — IB ke-{{ $selectedCow->pregnancyRecords->first()->ib_ke ?? 1 }}:
                    Straw <strong>{{ $selectedCow->pregnancyRecords->first()->straw_identity_label }}</strong>
                    &middot; Petugas sebelumnya <strong>{{ $selectedCow->pregnancyRecords->first()->officer_name ?? '-' }}</strong>
                    &middot; {{ $selectedCow->pregnancyRecords->first()->insemination_date?->format('d/m/Y') ?? '-' }}
                </div>
            @endif

            <form action="{{ route('pregnancy.store') }}" method="POST" class="stack-sm">
                @csrf
                <input type="hidden" name="cow_id" value="{{ $selectedCow->id }}">
                <input type="hidden" name="straw_mode" :value="strawMode">

                <div class="grid-2">
                    <div>
                        <label for="next-ib-date" class="form-label">Tanggal Inseminasi <span class="req">*</span></label>
                        <input id="next-ib-date" type="date" name="insemination_date" value="{{ old('insemination_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="form-control tabular-nums">
                        <p class="form-hint">Mendukung tanggal mundur (backdate).</p>
                    </div>

                    @if(auth()->user()->isAdmin())
                    <div>
                        <label for="next-ib-operator" class="form-label">Petugas Inseminator</label>
                        <select id="next-ib-operator" name="operator_id" class="form-select">
                            <option value="">-- Pilih Inseminator --</option>
                            @foreach($operators as $op)
                                <option value="{{ $op->id }}" {{ old('operator_id') == $op->id ? 'selected' : '' }}>{{ $op->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @else
                        <input type="hidden" name="operator_id" value="{{ auth()->id() }}">
                        <input type="hidden" name="officer_name" value="{{ auth()->user()->name }}">
                    @endif
                </div>

                <div class="form-section form-section-highlight stack-sm">
                    <div class="flex-between">
                        <span class="text-xs fw-bold text-primary" style="text-transform: uppercase;">
                            Identitas Pejantan (Straw) &mdash; Rumpun, Kode Bull, Kode Batch
                        </span>
                        <div class="segmented-toggle">
                            <button type="button" @click="strawMode = 'master'" :class="strawMode === 'master' ? 'is-active' : ''" class="segmented-btn">Master Provinsi</button>
                            <button type="button" @click="strawMode = 'custom'" :class="strawMode === 'custom' ? 'is-active' : ''" class="segmented-btn">Input Custom</button>
                        </div>
                    </div>

                    @if(auth()->user()?->isOperator() && !auth()->user()->isAdmin())
                        <input type="hidden" name="use_personal_stock" value="1">
                        <p class="form-hint">Stok pribadi inseminator akan berkurang 1 dosis saat IB disimpan.</p>
                    @else
                        <label class="form-label"><input type="checkbox" name="use_personal_stock" value="1" @checked(old('use_personal_stock'))> Gunakan 1 dosis dari stok distribusi inseminator yang dipilih</label>
                    @endif
                    <div x-show="strawMode === 'master'" class="stack-xs">
                        <div>
                            <label for="create-straw-rumpun" class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                            <select id="create-straw-rumpun" x-model="selectedStrawBreed" @change="selectedStrawId = ''" class="form-select">
                                <option value="">-- Pilih Rumpun / Lihat Stok --</option>
                                <template x-for="breed in availableStrawBreeds" :key="breed">
                                    <option :value="breed" x-text="breed + ' — Stok: ' + straws.filter(s => s.breed === breed).reduce((total, straw) => total + straw.stock, 0)"></option>
                                </template>
                            </select>
                            <p x-show="selectedStrawBreed" class="form-hint" x-text="'Stok tersedia untuk ' + selectedStrawBreed + ': ' + selectedStrawStock + ' straw'"></p>
                        </div>
                        <div>
                            <label for="create-straw-master" class="form-label">Identitas Pejantan <span class="req">*</span></label>
                            <select id="create-straw-master" name="bull_straw_id" x-model="selectedStrawId" class="form-select" :disabled="strawMode !== 'master'" :required="strawMode === 'master'">
                                <option value="">-- Pilih Identitas sesuai Rumpun --</option>
                                <template x-for="st in availableStraws" :key="st.id">
                                    <option :value="st.id" x-text="st.label + ' (stok: ' + st.stock + ')'"></option>
                                </template>
                            </select>
                        </div>
                        <template x-if="selectedStrawObj">
                            <div class="grid-3 sub-box text-xs">
                                <div><span class="text-muted" style="display:block;">Rumpun</span><strong x-text="selectedStrawObj.breed"></strong></div>
                                <div><span class="text-muted" style="display:block;">Kode Bull</span><strong class="font-mono text-primary" x-text="selectedStrawObj.kode_bull"></strong></div>
                                <div><span class="text-muted" style="display:block;">Kode Batch</span><strong class="font-mono" x-text="selectedStrawObj.kode_batch || '-' "></strong></div>
                            </div>
                        </template>
                    </div>

                    <div x-show="strawMode === 'custom'" x-cloak class="grid-3">
                        <div>
                            <label class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                            <select name="straw_rumpun" class="form-select" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                                <option value="">-- Pilih Rumpun --</option>
                                @foreach(\App\Services\InseminatorStock::strawBreeds($breeds) as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kode Bull <span class="req">*</span></label>
                            <input type="text" name="straw_kode_bull" placeholder="Kode asli batang straw (mis: LIM-8890)" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                        </div>
                        <div>
                            <label class="form-label">Kode Batch <span class="req">*</span></label>
                            <input type="text" name="straw_kode_batch" placeholder="Contoh: B26-014" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="next-ib-notes" class="form-label">Catatan Tambahan (Opsional)</label>
                    <textarea id="next-ib-notes" name="notes" rows="2" placeholder="Catatan kondisi sapi saat IB lanjutan..." class="form-textarea"></textarea>
                </div>

                @include('straws._ib-supply-usage')

                <div class="flex-row" style="justify-content: flex-end;">
                    <a href="{{ route('cows.show', $selectedCow->id) }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan IB ke-{{ $selectedCow->getNextIbNumber() }}</button>
                </div>
            </form>
        </div>

    @else
        <div class="card card-pad stack"
             x-data="{
                farmerMode: '{{ old('farmer_mode', 'existing') }}',
                strawMode: '{{ old('straw_mode', 'master') }}',
                regencies: @js($regenciesPayload),
                straws: @js($strawsPayload),
                farmersList: @js($farmersPayload),
                farmerSearch: '',
                farmerArea: @js(old('farmer_area', $defaultRegencyId)),
                get matchingFarmers() {
                    const term = this.farmerSearch.trim().toLowerCase();
                    return this.farmersList.filter(f =>
                        (!this.farmerArea || String(f.regency_id) === String(this.farmerArea))
                        && [f.name, f.nik, f.village].some(value => value?.toLowerCase().includes(term))
                    );
                },
                selectedFarmerId: '{{ old('farmer_id', '') }}',
                selectedRegencyId: '{{ $defaultRegencyId }}',
                selectedDistrictId: '{{ old('district_id', '') }}',
                selectedVillageId: '{{ old('village_id', '') }}',
                selectedStrawId: '{{ old('bull_straw_id', '') }}',
                selectedStrawBreed: '',
                autoNikPreview: 'Pilih Desa/Kelurahan...',
                get selectedFarmerObj() {
                    return this.farmersList.find(f => String(f.id) === String(this.selectedFarmerId)) || null;
                },
                get autoCowNamePlaceholder() {
                    if (this.farmerMode === 'existing' && this.selectedFarmerObj) {
                        return 'Jika kosong otomatis: ' + this.selectedFarmerObj.name + ' ' + (this.selectedFarmerObj.cows_count + 1);
                    }
                    return 'Jika kosong otomatis: [Nama Pemilik] 1';
                },
                get availableDistricts() {
                    const reg = this.regencies.find(r => String(r.id) === String(this.selectedRegencyId));
                    return reg ? reg.districts : [];
                },
                get availableVillages() {
                    const dist = this.availableDistricts.find(d => String(d.id) === String(this.selectedDistrictId));
                    return dist ? dist.villages : [];
                },
                init() {
                    this.selectedStrawBreed = this.selectedStrawObj?.breed || '';
                },
                get availableStrawBreeds() {
                    return [...new Set(this.straws.map(straw => straw.breed))];
                },
                get availableStraws() {
                    return this.straws.filter(straw => straw.breed === this.selectedStrawBreed);
                },
                get selectedStrawStock() {
                    return this.availableStraws.reduce((total, straw) => total + straw.stock, 0);
                },
                get selectedStrawObj() {
                    return this.straws.find(s => String(s.id) === String(this.selectedStrawId)) || null;
                },
                fetchAutoNik() {
                    if (!this.selectedVillageId) { this.autoNikPreview = 'Pilih Desa/Kelurahan...'; return; }
                    fetch('/cows-auto-nik?village_id=' + this.selectedVillageId)
                        .then(r => r.json())
                        .then(d => { if (d.nik) this.autoNikPreview = d.nik; })
                        .catch(() => {});
                }
             }">

            <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 14px;">
                <div>
                    <h1 class="page-header-title">
                        <i class="fa-solid fa-syringe text-primary" aria-hidden="true"></i>
                        <span>{{ auth()->user()->isAdmin() ? 'Input Laporan IB Susulan (Backdate)' : 'Input Laporan Inseminasi Buatan (IB)' }}</span>
                    </h1>
                    <p class="page-header-sub">
                        @if(auth()->user()->isAdminKabupaten())
                            Mode Recorder Dinas ({{ auth()->user()->regency->name ?? 'Kabupaten/Kota' }}) &mdash; Input laporan IB susulan bagi inseminator yang mencatat manual.
                        @elseif(auth()->user()->isAdminProvinsi())
                            Mode Admin Provinsi &mdash; Dapat menginput laporan IB susulan untuk seluruh wilayah Gorontalo.
                        @else
                            Mode Inseminator &mdash; Bebas memilih Kabupaten, Kecamatan, dan Desa lintas wilayah.
                        @endif
                    </p>
                </div>
                <div class="sub-box" style="background: var(--primary-soft); border-color: var(--primary-border);">
                    <span class="text-xs fw-bold text-primary" style="display: block; text-transform: uppercase;">NIK Sapi Otomatis</span>
                    <span class="font-mono fw-bold text-primary" style="font-size: 14px;" x-text="autoNikPreview"></span>
                </div>
            </div>

            <form action="{{ route('cows.store') }}" method="POST" class="stack" data-ib-form>
                @csrf
                <div data-ib-steps data-expanded="{{ $errors->any() ? 1 : 0 }}"></div>
                <input type="hidden" name="farmer_mode" :value="farmerMode">
                <input type="hidden" name="straw_mode" :value="strawMode">

                {{-- 1. WILAYAH --}}
                <div class="form-section stack-sm">
                    <h2 class="text-xs fw-bold" style="text-transform: uppercase;">1. Lokasi Wilayah Pelayanan IB</h2>
                    <div class="grid-3">
                        <div>
                            <label for="create-regency" class="form-label">Kabupaten/Kota <span class="req">*</span></label>
                            <select id="create-regency" name="regency_id" x-model="selectedRegencyId" @change="farmerArea = $event.target.value; selectedFarmerId = ''; selectedDistrictId = ''; selectedVillageId = ''; autoNikPreview = 'Pilih Desa/Kelurahan...'" required class="form-select">
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                                <template x-for="r in regencies" :key="r.id">
                                    <option :value="r.id" x-text="r.name"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label for="create-district" class="form-label">Kecamatan <span class="req">*</span></label>
                            <select id="create-district" name="district_id" x-model="selectedDistrictId" @change="selectedVillageId = ''; autoNikPreview = 'Pilih Desa/Kelurahan...'" :disabled="!selectedRegencyId" required class="form-select">
                                <option value="">-- Pilih Kecamatan --</option>
                                <template x-for="d in availableDistricts" :key="d.id">
                                    <option :value="d.id" x-text="d.name"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label for="create-village" class="form-label">Desa/Kelurahan <span class="req">*</span></label>
                            <select id="create-village" name="village_id" x-model="selectedVillageId" @change="fetchAutoNik()" :disabled="!selectedDistrictId" required class="form-select">
                                <option value="">-- Pilih Desa/Kelurahan --</option>
                                <template x-for="v in availableVillages" :key="v.id">
                                    <option :value="v.id" x-text="v.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- 2. PEMILIK SAPI --}}
                <div class="form-section stack-sm">
                    <div class="flex-between">
                        <h2 class="text-xs fw-bold" style="text-transform: uppercase;">2. Data Pemilik Sapi (Peternak)</h2>
                        <div class="segmented-toggle">
                            <button type="button" @click="farmerMode = 'existing'" :class="farmerMode === 'existing' ? 'is-active' : ''" class="segmented-btn">Pilih Terdaftar</button>
                            <button type="button" @click="farmerMode = 'custom'" :class="farmerMode === 'custom' ? 'is-active' : ''" class="segmented-btn">+ Ketik Manual (Custom)</button>
                        </div>
                    </div>

                    <div x-show="farmerMode === 'existing'" class="stack-xs">
                        <div class="grid-2">
                            <div>
                                <label class="form-label" for="farmer-area">Kabupaten/kota peternak</label>
                                <select id="farmer-area" class="form-select" name="farmer_area" x-model="farmerArea" @change="selectedFarmerId = ''">
                                    @unless(auth()->user()->isAdminKabupaten())
                                        <option value="">Semua kabupaten/kota</option>
                                    @endunless
                                    @foreach($regencies as $regency)
                                        <option value="{{ $regency->id }}">{{ $regency->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="farmer-search" class="form-label">Cari peternak</label>
                                <input id="farmer-search" type="search" class="form-control" x-model="farmerSearch"
                                       @input="selectedFarmerId = ''" placeholder="{{ auth()->user()->can('view-farmer-private-data') ? 'Nama, desa atau NIK' : 'Nama atau desa' }}">
                            </div>
                        </div>
                        <div>
                            <label for="create-farmer-id" class="form-label">Pilih Pemilik Sapi <span class="req">*</span></label>
                            <select id="create-farmer-id" name="farmer_id" x-model="selectedFarmerId" :disabled="farmerMode !== 'existing'" required class="form-select">
                                <option value="">-- Pilih Peternak Terdaftar --</option>
                                <template x-for="f in matchingFarmers" :key="f.id">
                                    <option :value="f.id" :selected="String(f.id) === String(selectedFarmerId)"
                                            x-text="[f.name, f.village, f.nik, f.cows_count + ' ekor'].filter(Boolean).join(' · ')"></option>
                                </template>
                            </select>
                            <p class="form-hint" aria-live="polite" x-text="matchingFarmers.length + ' peternak ditemukan'"></p>
                        </div>

                        <template x-if="selectedFarmerObj">
                            <div class="sub-box stack-xs" style="background: var(--info-soft); border-color: var(--info-border);">
                                <div class="flex-between text-xs">
                                    <span class="fw-bold">
                                        <i class="fa-solid fa-circle-info text-info" aria-hidden="true"></i>
                                        Pemilik <span x-text="selectedFarmerObj.name"></span> sudah memiliki
                                        <span class="badge badge-neutral tabular-nums" x-text="selectedFarmerObj.cows_count + ' ekor sapi'"></span>
                                        terdata di sistem.
                                    </span>
                                    <span class="fw-600 text-muted">
                                        Input ini akan menjadi sapi ke-<strong x-text="selectedFarmerObj.cows_count + 1"></strong>
                                    </span>
                                </div>

                                <template x-if="selectedFarmerObj.cows.length > 0">
                                    <div class="stack-xs" style="padding-top: 6px; border-top: 1px solid var(--border);">
                                        <div class="text-xs fw-bold text-muted" style="text-transform: uppercase;">
                                            Daftar Sapi Terdata Milik Peternak Ini (Klik jika ingin IB Lanjutan / IB ke-2):
                                        </div>
                                        <div class="flex-row flex-wrap">
                                            <template x-for="c in selectedFarmerObj.cows" :key="c.id">
                                                <a :href="'/cows-create?cow_id=' + c.id" class="badge badge-neutral" title="Klik untuk input IB Lanjutan pada sapi ini">
                                                    <i class="fa-solid fa-cow text-primary" aria-hidden="true"></i>
                                                    <strong x-text="c.name"></strong>
                                                    <span class="text-muted" x-text="'(' + c.breed + ' · ' + c.status + ')'"></span>
                                                </a>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div x-show="farmerMode === 'custom'" x-cloak class="grid-3">
                        <div>
                            <label for="create-custom-farmer-name" class="form-label">Nama Pemilik Baru <span class="req">*</span></label>
                            <input id="create-custom-farmer-name" type="text" name="custom_farmer_name" value="{{ old('custom_farmer_name') }}" :required="farmerMode === 'custom'" placeholder="Nama lengkap peternak" class="form-control">
                        </div>
                        <div>
                            <label for="create-custom-farmer-nik" class="form-label">NIK KTP (Opsional)</label>
                            <input id="create-custom-farmer-nik" type="text" name="custom_farmer_nik" value="{{ old('custom_farmer_nik') }}" maxlength="16" placeholder="16 digit (boleh kosong)" class="form-control font-mono tabular-nums">
                        </div>
                        <div>
                            <label for="create-custom-farmer-phone" class="form-label">No. HP / WhatsApp (Opsional)</label>
                            <input id="create-custom-farmer-phone" type="text" name="custom_farmer_phone" value="{{ old('custom_farmer_phone') }}" placeholder="08xxxxxxxxxx" class="form-control tabular-nums">
                        </div>
                    </div>
                </div>

                {{-- 3. DATA SAPI BETINA --}}
                <div class="form-section stack-sm">
                    <h2 class="text-xs fw-bold" style="text-transform: uppercase;">3. Data Sapi Betina (Akseptor)</h2>
                    <div class="grid-2">
                        <div>
                            <label for="create-breed" class="form-label">Jenis / Ras Sapi <span class="req">*</span></label>
                            <select id="create-breed" name="breed" required class="form-select">
                                <option value="">-- Pilih Jenis / Ras Sapi --</option>
                                @foreach($breeds as $breed)
                                    <option value="{{ $breed }}" {{ old('breed') === $breed ? 'selected' : '' }}>{{ $breed }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="create-cow-name" class="form-label">Nama Panggilan Sapi (Opsional)</label>
                            <input id="create-cow-name" type="text" name="name" value="{{ old('name') }}" :placeholder="autoCowNamePlaceholder" class="form-control">
                        </div>
                    </div>
                </div>

                {{-- 4. TANGGAL INSEMINASI & STRAW --}}
                <div class="form-section form-section-highlight stack-sm">
                    <div class="flex-between">
                        <h2 class="text-xs fw-bold text-primary" style="text-transform: uppercase;">4. Tanggal Inseminasi &amp; Identitas Pejantan (Straw)</h2>
                        <div class="segmented-toggle">
                            <button type="button" @click="strawMode = 'master'" :class="strawMode === 'master' ? 'is-active' : ''" class="segmented-btn">Master Provinsi</button>
                            <button type="button" @click="strawMode = 'custom'" :class="strawMode === 'custom' ? 'is-active' : ''" class="segmented-btn">Input Custom</button>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div>
                            <label for="create-ib-date" class="form-label">Tanggal Inseminasi <span class="req">*</span></label>
                            <input id="create-ib-date" type="date" name="insemination_date" value="{{ old('insemination_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="form-control tabular-nums">
                            <p class="form-hint">Boleh mundur (backdate). Jadwal kontrol Hari ke-90, 180, dan 270 dihitung dari tanggal ini.</p>
                        </div>

                        <div>
                            <label for="create-operator-id" class="form-label">Petugas Inseminator</label>
                            @if(auth()->user()->isAdmin())
                                <select id="create-operator-id" name="operator_id" class="form-select">
                                    <option value="">-- Pilih Inseminator Pelaksana --</option>
                                    @foreach($operators as $op)
                                        <option value="{{ $op->id }}" {{ old('operator_id') == $op->id ? 'selected' : '' }}>{{ $op->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="officer_name" value="{{ old('officer_name') }}" placeholder="Atau ketik nama inseminator manual (opsional)" class="form-control" style="margin-top: 8px;">
                            @else
                                <input type="hidden" name="operator_id" value="{{ auth()->id() }}">
                                <input type="text" name="officer_name" value="{{ auth()->user()->name }}" readonly class="form-control fw-bold">
                            @endif
                        </div>
                    </div>

                    @if(auth()->user()?->isOperator() && !auth()->user()->isAdmin())
                        <input type="hidden" name="use_personal_stock" value="1">
                        <p class="form-hint">Stok pribadi inseminator akan berkurang 1 dosis saat IB disimpan.</p>
                    @else
                        <label class="form-label"><input type="checkbox" name="use_personal_stock" value="1" @checked(old('use_personal_stock'))> Gunakan 1 dosis dari stok distribusi inseminator yang dipilih</label>
                    @endif
                    <div x-show="strawMode === 'master'" class="stack-xs">
                        <div>
                            <label for="create-straw-rumpun" class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                            <select id="create-straw-rumpun" x-model="selectedStrawBreed" @change="selectedStrawId = ''" class="form-select">
                                <option value="">-- Pilih Rumpun / Lihat Stok --</option>
                                <template x-for="breed in availableStrawBreeds" :key="breed">
                                    <option :value="breed" x-text="breed + ' — Stok: ' + straws.filter(s => s.breed === breed).reduce((total, straw) => total + straw.stock, 0)"></option>
                                </template>
                            </select>
                            <p x-show="selectedStrawBreed" class="form-hint" x-text="'Stok tersedia untuk ' + selectedStrawBreed + ': ' + selectedStrawStock + ' straw'">
                            </p>
                        </div>
                        <div>
                            <label for="create-straw-master" class="form-label">Identitas Pejantan <span class="req">*</span></label>
                            <select id="create-straw-master" name="bull_straw_id" x-model="selectedStrawId" class="form-select" :disabled="strawMode !== 'master'" :required="strawMode === 'master'">
                                <option value="">-- Pilih Identitas sesuai Rumpun --</option>
                                <template x-for="st in availableStraws" :key="st.id">
                                    <option :value="st.id" x-text="st.label + ' (stok: ' + st.stock + ')'"></option>
                                </template>
                            </select>
                        </div>
                        <template x-if="selectedStrawObj">
                            <div class="grid-3 sub-box text-xs">
                                <div><span class="text-muted" style="display:block;">Rumpun</span><strong x-text="selectedStrawObj.breed"></strong></div>
                                <div><span class="text-muted" style="display:block;">Kode Bull</span><strong class="font-mono text-primary" x-text="selectedStrawObj.kode_bull"></strong></div>
                                <div><span class="text-muted" style="display:block;">Kode Batch</span><strong class="font-mono" x-text="selectedStrawObj.kode_batch || '-'"></strong></div>
                            </div>
                        </template>
                    </div>

                    <div x-show="strawMode === 'custom'" x-cloak class="stack-sm">
                        <div class="grid-3">
                            <div>
                                <label class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                                <select name="straw_rumpun" class="form-select" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                                    <option value="">-- Pilih Rumpun --</option>
                                    @foreach(\App\Services\InseminatorStock::strawBreeds($breeds) as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Kode Bull <span class="req">*</span></label>
                                <input type="text" name="straw_kode_bull" value="{{ old('straw_kode_bull') }}" placeholder="Kode asli batang straw (mis: LIM-8890)" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                            </div>
                            <div>
                                <label class="form-label">Kode Batch <span class="req">*</span></label>
                                <input type="text" name="straw_kode_batch" value="{{ old('straw_kode_batch') }}" placeholder="Contoh: B26-014" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Produsen / Balai IB (Opsional)</label>
                            <input type="text" name="straw_producer" value="{{ old('straw_producer') }}" placeholder="Contoh: BBIB Singosari / BIB Lembang / Stok Lama" class="form-control">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="create-notes" class="form-label">Catatan (Opsional)</label>
                    <textarea id="create-notes" name="notes" rows="2" placeholder="Catatan kondisi sapi atau keterangan tambahan..." class="form-textarea">{{ old('notes') }}</textarea>
                </div>

                @include('straws._ib-supply-usage')

                <div class="flex-row" style="justify-content: flex-end;">
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Simpan Laporan IB</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

</div>
@endsection
