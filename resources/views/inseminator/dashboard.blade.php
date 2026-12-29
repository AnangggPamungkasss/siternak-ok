@extends('layouts.app')

@section('title', 'Input & Riwayat IB — Inseminator')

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
                        return [
                            'id' => $vil->id,
                            'name' => $vil->name,
                        ];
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

@endphp

<div class="container-narrow stack"
     x-data="{
        tab: @js(request()->query('tab') === 'history' || request()->filled('search') || request()->filled('page') ? 'history' : 'input'),
        farmerMode: '{{ old('farmer_mode', 'existing') }}',
        strawMode: '{{ old('straw_mode', 'master') }}',
        regencies: @js($regenciesPayload),
        straws: @js($strawsPayload),
        farmersList: [],
        farmerArea: '',
        farmerSearch: '',
        farmerLookupState: 'idle',
        farmerLookupRequest: 0,
        farmerLookupUrl: @js(route('farmers.search-ib')),
        cowIbUrl: @js(route('cows.create')),
        selectedFarmer: null,
        selectedFarmerId: '{{ old('farmer_id', '') }}',
        selectedRegencyId: '{{ old('regency_id', '') }}',
        selectedDistrictId: '{{ old('district_id', '') }}',
        selectedVillageId: '{{ old('village_id', '') }}',
        selectedStrawId: '{{ old('bull_straw_id', '') }}',
        selectedStrawBreed: '',
        nextIbSelectedStrawId: '',
        nextIbSelectedStrawBreed: '',
        nextIbModalOpen: false,
        nextIbCow: { id: '', name: '', cow_nik: '', farmer_name: '', next_ib: 2 },
        nextIbStrawMode: 'master',
        init() {
            const selected = this.straws.find(s => String(s.id) === String(this.selectedStrawId));
            if (selected) this.selectedStrawBreed = selected.breed;
            if (this.selectedFarmerId && this.farmerMode === 'existing') {
                this.lookupFarmers({ farmer_id: this.selectedFarmerId }, true);
            }
        },
        resetFarmerSearch() {
            this.farmerLookupRequest++;
            this.selectedFarmer = null;
            this.selectedFarmerId = '';
            this.farmerLookupState = 'idle';
            this.farmersList = [];
        },
        searchFarmer() {
            const q = this.farmerSearch.trim();
            if (q.length >= 2) this.lookupFarmers({ q, regency_id: this.farmerArea });
        },
        async lookupFarmers(params, restore = false) {
            const requestNumber = ++this.farmerLookupRequest;
            this.farmerLookupState = 'loading';
            try {
                const url = new URL(this.farmerLookupUrl);
                url.search = new URLSearchParams(params);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('lookup');
                const results = await response.json();
                if (requestNumber !== this.farmerLookupRequest) return;
                this.farmersList = results;
                this.farmerLookupState = results.length ? 'ready' : 'empty';
                if (restore && results.length) this.chooseFarmer(results[0]);
                else if (restore) this.selectedFarmerId = '';
            } catch {
                if (requestNumber === this.farmerLookupRequest) this.farmerLookupState = 'error';
            }
        },
        chooseFarmer(farmer) {
            this.selectedFarmer = farmer;
            this.selectedFarmerId = String(farmer.id);
            this.farmerSearch = farmer.name;
            this.farmersList = [];
            this.farmerLookupState = 'idle';
        },
        get selectedFarmerObj() {
            return this.selectedFarmer;
        },
        get autoCowNamePlaceholder() {
            if (this.farmerMode === 'existing' && this.selectedFarmerObj) {
                return 'Kosong = otomatis ' + this.selectedFarmerObj.name + ' ' + (this.selectedFarmerObj.cows_count + 1);
            }
            return 'Kosong = otomatis [Nama Pemilik] 1';
        },
        get availableDistricts() {
            const reg = this.regencies.find(r => String(r.id) === String(this.selectedRegencyId));
            return reg ? reg.districts : [];
        },
        get availableVillages() {
            const dist = this.availableDistricts.find(d => String(d.id) === String(this.selectedDistrictId));
            return dist ? dist.villages : [];
        },
        get selectedStrawObj() {
            return this.straws.find(s => String(s.id) === String(this.selectedStrawId)) || null;
        },
        get availableStrawBreeds() {
            return [...new Set(this.straws.map(s => s.breed))];
        },
        get availableStraws() {
            return this.straws.filter(s => s.breed === this.selectedStrawBreed);
        },
        get selectedStrawStock() {
            return this.availableStraws.reduce((total, straw) => total + straw.stock, 0);
        },
        get nextIbAvailableStraws() {
            return this.straws.filter(s => s.breed === this.nextIbSelectedStrawBreed);
        },
        openNextIb(cow) {
            this.nextIbCow = cow;
            this.nextIbStrawMode = 'master';
            this.nextIbModalOpen = true;
        }
     }"
     @keydown.escape.window="nextIbModalOpen = false">

    {{-- Header Ringkas Inseminator --}}
    <section class="page-header">
        <div>
            <span class="badge badge-success"><i class="fa-solid fa-syringe"></i> Inseminator Lapangan</span>
            <h1 class="page-header-title" style="margin-top: 6px;">{{ auth()->user()->name }}</h1>
        </div>
        <span class="session-chip tabular-nums">
            <i class="fa-solid fa-stopwatch"></i>
            <span data-operator-countdown class="font-mono fw-bold">{{ auth()->user()->getFormattedRemainingSession() }}</span>
        </span>
    </section>

    <div class="grid-3 tabular-nums">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total IB Saya</span>
                <div class="stat-value">{{ number_format($myTotalIb) }}</div>
            </div>
        </div>
        <div class="stat-card is-highlight">
            <div>
                <span class="stat-label text-primary">Bunting Aktif</span>
                <div class="stat-value text-primary">{{ number_format($myTotalBunting) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <span class="stat-label text-teal">Pedet Lahir</span>
                <div class="stat-value text-teal">{{ number_format($myTotalLahir) }}</div>
            </div>
        </div>
    </div>

    @if(isset($confirmationReminders) && $confirmationReminders->count() > 0)
    <a href="{{ route('confirmations.index') }}" class="alert alert-warning">
        <div class="alert-body">
            <i class="fa-solid fa-bell" style="margin-top: 2px;"></i>
            <div>
                <div class="fw-bold">{{ $confirmationReminders->count() }} Sapi Anda dalam Pemantauan 3 Tahap</div>
                <div class="text-xs">Kontrol kebuntingan dijadwalkan pada Hari ke-90, 180, dan 270 dengan masa tenggang 7 hari.</div>
            </div>
        </div>
        <span class="btn btn-warning btn-sm">Buka &rarr;</span>
    </a>
    @endif

    {{-- Tab Switcher --}}
    <div class="grid-2">
        <button type="button" @click="tab = 'input'" :class="tab === 'input' ? 'btn-primary' : 'btn-secondary'" class="btn btn-lg">
            <i class="fa-solid fa-plus-circle" aria-hidden="true"></i>
            <span>Input Laporan IB</span>
        </button>
        <button type="button" @click="tab = 'history'" :class="tab === 'history' ? 'btn-primary' : 'btn-secondary'" class="btn btn-lg">
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
            <span>Riwayat Saya ({{ $myRecords->total() }})</span>
        </button>
    </div>

    {{-- TAB 1: FORM INPUT LAPORAN IB --}}
    <section x-show="tab === 'input'" class="card card-pad stack">
        <div style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
            <h2 class="card-title"><i class="fa-solid fa-syringe text-primary" aria-hidden="true"></i> Form Input Laporan Inseminasi Buatan (IB)</h2>
            <p class="text-xs text-muted" style="margin-top: 3px;">Bebas pilih wilayah lintas kabupaten &middot; Tanpa upload foto/GPS &middot; Cepat di HP Android.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="alert alert-danger">
                <div class="stack-xs">
                    @foreach($errors->all() as $err)
                        <div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $err }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form action="{{ route('cows.store') }}" method="POST" class="stack"
              @submit="if (farmerMode === 'existing' && !selectedFarmerId) { $event.preventDefault(); $refs.farmerInput.focus(); farmerLookupState = 'choose'; }">
            @csrf
            <input type="hidden" name="redirect_to" value="dashboard">
            <input type="hidden" name="operator_id" value="{{ auth()->id() }}">
            <input type="hidden" name="officer_name" value="{{ auth()->user()->name }}">

            {{-- 1. PEMILIK SAPI --}}
            <div class="form-section stack-sm">
                <div class="flex-between">
                    <p class="text-xs fw-bold" style="text-transform: uppercase;"><i class="fa-solid fa-user text-primary"></i> 1. Pemilik Sapi (Peternak)</p>
                    <div class="segmented-toggle">
                        <button type="button" @click="farmerMode = 'existing'" :class="farmerMode === 'existing' ? 'is-active' : ''" class="segmented-btn">Pilih Terdaftar</button>
                        <button type="button" @click="farmerMode = 'custom'" :class="farmerMode === 'custom' ? 'is-active' : ''" class="segmented-btn">+ Peternak Baru</button>
                    </div>
                    <input type="hidden" name="farmer_mode" :value="farmerMode">
                </div>

                <div x-show="farmerMode === 'existing'" class="stack-xs">
                    <label for="ins-farmer-area" class="form-label">Kabupaten/kota peternak</label>
                    <select id="ins-farmer-area" class="form-select" x-model="farmerArea" @change="resetFarmerSearch(); $nextTick(() => searchFarmer())">
                        <option value="">Semua kabupaten/kota</option>
                        @foreach($regencies as $regency)
                            <option value="{{ $regency->id }}">{{ $regency->name }}</option>
                        @endforeach
                    </select>
                    <label for="ins-farmer-search" class="form-label">Cari peternak, nama sapi, atau NIK sapi</label>
                    <input id="ins-farmer-search" x-ref="farmerInput" type="search" maxlength="100" autocomplete="off" class="form-control"
                           x-model="farmerSearch" @input="resetFarmerSearch()"
                           @input.debounce.300ms="searchFarmer()" placeholder="Ketik setidaknya 2 karakter…" aria-describedby="ins-farmer-search-state">
                    <input type="hidden" name="farmer_id" :value="selectedFarmerId" :disabled="farmerMode !== 'existing'">
                    <div id="ins-farmer-search-state" class="text-xs text-muted" aria-live="polite">
                        <span x-show="farmerLookupState === 'choose'">Pilih salah satu peternak dari hasil pencarian.</span>
                        <span x-show="farmerLookupState === 'loading'">Mencari…</span>
                        <span x-show="farmerLookupState === 'empty'">Hasil kosong. Coba nama lain atau pilih Peternak Baru.</span>
                        <span x-show="farmerLookupState === 'error'">Pencarian gagal. Periksa koneksi dan <button type="button" class="btn btn-secondary btn-sm" @click="selectedFarmerId ? lookupFarmers({ farmer_id: selectedFarmerId }, true) : searchFarmer()">Coba lagi</button>.</span>
                    </div>
                    <ul x-show="farmersList.length && !selectedFarmer" class="stack-xs" x-cloak>
                        <template x-for="farmer in farmersList" :key="farmer.id">
                            <li><button type="button" class="btn btn-secondary btn-block" @click="chooseFarmer(farmer)">
                                <strong x-text="farmer.name"></strong>
                                <span class="text-xs text-muted" x-text="[farmer.village, farmer.cows_count + ' sapi'].filter(Boolean).join(' · ')"></span>
                            </button></li>
                        </template>
                    </ul>

                    <template x-if="selectedFarmerObj">
                        <div class="sub-box stack-xs" style="background: var(--info-soft); border-color: var(--info-border);">
                            <p class="text-xs fw-bold">
                                <i class="fa-solid fa-circle-info text-info"></i>
                                <span x-text="selectedFarmerObj.name"></span> sudah memiliki
                                <strong class="text-primary" x-text="selectedFarmerObj.cows_count + ' ekor sapi'"></strong> terdata.
                                (Sapi baru ini jadi ke-<strong x-text="selectedFarmerObj.cows_count + 1"></strong>)
                            </p>
                            <template x-if="selectedFarmerObj.cows.length > 0">
                                <div class="flex-row flex-wrap">
                                    <template x-for="c in selectedFarmerObj.cows" :key="c.id">
                                        <div class="sub-box stack-xs">
                                            <strong x-text="c.name"></strong>
                                            <span class="text-xs text-muted" x-text="c.nik + ' · ' + c.status"></span>
                                            <a x-show="c.can_receive_next_ib" :href="cowIbUrl + '?cow_id=' + c.id" class="btn btn-secondary btn-sm">Catat IB Lanjutan</a>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <div x-show="farmerMode === 'custom'" x-cloak class="grid-2">
                    <div class="col-span-2">
                        <label for="ins-custom-farmer-name" class="form-label">Nama Pemilik Sapi Baru <span class="req">*</span></label>
                        <input id="ins-custom-farmer-name" type="text" name="custom_farmer_name" value="{{ old('custom_farmer_name') }}" :required="farmerMode === 'custom'" placeholder="Contoh: Pak Rahman Daud" class="form-control">
                    </div>
                    <div>
                        <label for="ins-custom-farmer-nik" class="form-label">NIK KTP (Opsional, 16 Digit)</label>
                        <input id="ins-custom-farmer-nik" type="text" name="custom_farmer_nik" value="{{ old('custom_farmer_nik') }}" maxlength="16" placeholder="Kosongkan jika tidak ada NIK" class="form-control font-mono tabular-nums">
                    </div>
                    <div>
                        <label for="ins-custom-farmer-phone" class="form-label">No. HP / WhatsApp (Opsional)</label>
                        <input id="ins-custom-farmer-phone" type="text" name="custom_farmer_phone" value="{{ old('custom_farmer_phone') }}" placeholder="08xxxxxxxxxx" class="form-control tabular-nums">
                    </div>
                </div>
            </div>

            {{-- 2. LOKASI --}}
            <div class="form-section stack-sm">
                <p class="text-xs fw-bold" style="text-transform: uppercase;">
                    <i class="fa-solid fa-map-location-dot text-primary"></i> 2. Lokasi Pelayanan IB
                </p>
                <div class="grid-3">
                    <div>
                        <label for="ins-regency" class="form-label">Kabupaten/Kota <span class="req">*</span></label>
                        <select id="ins-regency" name="regency_id" x-model="selectedRegencyId" @change="selectedDistrictId = ''; selectedVillageId = ''" required class="form-select">
                            <option value="">-- Pilih Kab/Kota --</option>
                            <template x-for="r in regencies" :key="r.id">
                                <option :value="r.id" x-text="r.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="ins-district" class="form-label">Kecamatan <span class="req">*</span></label>
                        <select id="ins-district" name="district_id" x-model="selectedDistrictId" @change="selectedVillageId = ''" :disabled="!selectedRegencyId" required class="form-select">
                            <option value="">-- Pilih Kecamatan --</option>
                            <template x-for="d in availableDistricts" :key="d.id">
                                <option :value="d.id" x-text="d.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="ins-village" class="form-label">Desa/Kelurahan <span class="req">*</span></label>
                        <select id="ins-village" name="village_id" x-model="selectedVillageId" :disabled="!selectedDistrictId" required class="form-select">
                            <option value="">-- Pilih Desa/Kel --</option>
                            <template x-for="v in availableVillages" :key="v.id">
                                <option :value="v.id" x-text="v.name"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 3. DATA SAPI BETINA --}}
            <div class="form-section stack-sm">
                <p class="text-xs fw-bold" style="text-transform: uppercase;"><i class="fa-solid fa-cow text-primary"></i> 3. Data Sapi Betina (Akseptor)</p>
                <div class="grid-2">
                    <div>
                        <label for="ins-breed" class="form-label">Jenis / Ras Sapi <span class="req">*</span></label>
                        <select id="ins-breed" name="breed" required class="form-select">
                            <option value="">-- Pilih Jenis Sapi --</option>
                            @foreach($breeds as $breed)
                                <option value="{{ $breed }}" {{ old('breed') === $breed ? 'selected' : '' }}>{{ $breed }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ins-cow-name" class="form-label">Nama Panggilan Sapi (Opsional)</label>
                        <input id="ins-cow-name" type="text" name="name" value="{{ old('name') }}" :placeholder="autoCowNamePlaceholder" class="form-control">
                    </div>
                </div>
            </div>

            {{-- 4. TANGGAL INSEMINASI & STRAW --}}
            <div class="form-section form-section-highlight stack-sm">
                <div class="flex-between">
                    <p class="text-xs fw-bold text-primary" style="text-transform: uppercase;"><i class="fa-solid fa-vial"></i> 4. Tanggal Inseminasi &amp; Identitas Pejantan (Straw)</p>
                    <div class="segmented-toggle">
                        <button type="button" @click="strawMode = 'master'" :class="strawMode === 'master' ? 'is-active' : ''" class="segmented-btn">Master Provinsi</button>
                        <button type="button" @click="strawMode = 'custom'" :class="strawMode === 'custom' ? 'is-active' : ''" class="segmented-btn">Input Custom</button>
                    </div>
                <input type="hidden" name="straw_mode" :value="strawMode">
                </div>

                <div>
                    <label for="ins-date" class="form-label">Tanggal Inseminasi <span class="req">*</span></label>
                    <input id="ins-date" type="date" name="insemination_date" value="{{ old('insemination_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="form-control tabular-nums">
                    <p class="form-hint">Bisa pilih tanggal mundur (backdate). Jadwal kontrol Hari ke-90, 180, dan 270 dihitung dari tanggal ini.</p>
                </div>

                @if(auth()->user()?->isOperator() && !auth()->user()->isAdmin())
                    <input type="hidden" name="use_personal_stock" value="1">
                    <p class="form-hint">Stok pribadi inseminator akan berkurang 1 dosis saat IB disimpan.</p>
                @else
                    <label class="form-label"><input type="checkbox" name="use_personal_stock" value="1" @checked(old('use_personal_stock'))> Gunakan 1 dosis dari stok distribusi inseminator yang dipilih</label>
                @endif
                <div x-show="strawMode === 'master'" class="stack-xs">
                    <div>
                        <label for="ins-straw-rumpun" class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                        <select id="ins-straw-rumpun" x-model="selectedStrawBreed" @change="selectedStrawId = ''" class="form-select">
                            <option value="">-- Pilih Rumpun / Lihat Stok --</option>
                            <template x-for="breed in availableStrawBreeds" :key="breed">
                                <option :value="breed" x-text="breed + ' — Stok: ' + straws.filter(s => s.breed === breed).reduce((total, straw) => total + straw.stock, 0)"></option>
                            </template>
                        </select>
                        <p x-show="selectedStrawBreed" class="form-hint" x-text="'Stok tersedia untuk ' + selectedStrawBreed + ': ' + selectedStrawStock + ' straw'"></p>
                    </div>
                    <div>
                        <label for="ins-straw-master" class="form-label">Identitas Pejantan <span class="req">*</span></label>
                        <select id="ins-straw-master" name="bull_straw_id" x-model="selectedStrawId" class="form-select" :disabled="strawMode !== 'master'" :required="strawMode === 'master'">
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

                <div x-show="strawMode === 'custom'" x-cloak class="stack-sm">
                    <div class="grid-3">
                        <div>
                            <label for="ins-straw-rumpun-custom" class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                            <select id="ins-straw-rumpun-custom" name="straw_rumpun" class="form-select" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                                <option value="">-- Pilih Rumpun --</option>
                                @foreach(\App\Services\InseminatorStock::strawBreeds($breeds) as $breed)<option value="{{ $breed }}">{{ $breed }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ins-straw-bull" class="form-label">Kode Bull <span class="req">*</span></label>
                            <input id="ins-straw-bull" type="text" name="straw_kode_bull" value="{{ old('straw_kode_bull') }}" placeholder="Kode asli batang straw (mis: LIM-8890)" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                        </div>
                        <div>
                            <label for="ins-straw-batch" class="form-label">Kode Batch <span class="req">*</span></label>
                            <input id="ins-straw-batch" type="text" name="straw_kode_batch" value="{{ old('straw_kode_batch') }}" placeholder="Mis: B26-014" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                        </div>
                    </div>
                    <div>
                        <label for="ins-straw-producer" class="form-label">Produsen / Balai IB (Opsional)</label>
                        <input id="ins-straw-producer" type="text" name="straw_producer" value="{{ old('straw_producer') }}" placeholder="Contoh: BBIB Singosari / BIB Lembang / Mandiri" class="form-control">
                    </div>
                </div>
            </div>

            @include('straws._ib-supply-usage')

            <button type="submit" class="btn btn-primary btn-lg btn-block">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                <span>Simpan Laporan IB</span>
            </button>
        </form>
    </section>

    {{-- IB LANJUTAN CEPAT --}}
    @if($myCowsForNextIb->count() > 0)
    <section x-show="tab === 'input'" class="card card-pad stack-sm" style="border-color: var(--warning-border); background: var(--warning-soft);">
        <div class="flex-between">
            <h2 class="text-xs fw-bold text-warning" style="text-transform: uppercase;">
                <i class="fa-solid fa-repeat"></i> Sapi Siap IB Lanjutan (IB ke-2, dst.)
            </h2>
            <span class="text-xs fw-bold text-warning tabular-nums">{{ $myCowsForNextIb->count() }} Ekor</span>
        </div>
        <div class="stack-xs">
            @foreach($myCowsForNextIb->take(5) as $readyCow)
                <div class="sub-box flex-between" style="background: var(--bg-surface);">
                    <div class="min-w-0">
                        <div class="fw-bold text-sm">{{ $readyCow->name }} ({{ $readyCow->breed }})</div>
                        <div class="text-xs text-muted">Pemilik: {{ $readyCow->farmer->name ?? '-' }} &middot; {{ $readyCow->regency->name ?? '-' }}</div>
                    </div>
                    <button type="button"
                        @click="openNextIb({ id: {{ $readyCow->id }}, name: '{{ addslashes($readyCow->name) }}', cow_nik: '{{ $readyCow->cow_nik }}', farmer_name: '{{ addslashes($readyCow->farmer->name ?? '-') }}', next_ib: {{ $readyCow->getNextIbNumber() }} })"
                        class="btn btn-warning btn-sm">
                        + IB ke-{{ $readyCow->getNextIbNumber() }}
                    </button>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- TAB 2: RIWAYAT INPUTAN PRIBADI --}}
    <section x-show="tab === 'history'" x-cloak class="stack-sm">
        <form action="{{ route('dashboard') }}" method="GET" class="flex-row">
            <input type="hidden" name="tab" value="history">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama sapi, NIK, atau pemilik..." class="form-control flex-1">
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>

        <div class="stack-sm">
            @forelse($myRecords as $rec)
                @php
                    $cow = $rec->cow;
                    $badge = $rec->status_badge;
                @endphp
                <div class="card card-pad stack-sm">
                    <div class="flex-between">
                        <div class="flex-row min-w-0">
                            <div class="action-menu" data-action-menu>
                                <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $cow->name }}">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="action-popover" role="menu">
                                    <a href="{{ route('cows.show', $cow->id) }}" class="action-item action-item-primary" role="menuitem">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i> Detail Sapi
                                    </a>
                                    @if($cow->canReceiveNextIb())
                                        <button type="button" class="action-item action-item-warning" role="menuitem"
                                            @click="openNextIb({ id: {{ $cow->id }}, name: '{{ addslashes($cow->name) }}', cow_nik: '{{ $cow->cow_nik }}', farmer_name: '{{ addslashes($cow->farmer->name ?? '-') }}', next_ib: {{ $cow->getNextIbNumber() }} })">
                                            <i class="fa-solid fa-repeat" aria-hidden="true"></i> + IB ke-{{ $cow->getNextIbNumber() }}
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div class="min-w-0">
                                <div class="flex-row flex-wrap">
                                    <span class="badge badge-success">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                                    <span class="font-mono text-xs text-muted tabular-nums">{{ $cow->cow_nik }}</span>
                                </div>
                                <div class="fw-bold" style="margin-top: 3px;">
                                    {{ $cow->name }} <span class="text-xs text-muted">({{ $cow->breed }})</span>
                                </div>
                                <div class="text-xs text-muted">
                                    Pemilik: <strong style="color: var(--text);">{{ $cow->farmer->name ?? '-' }}</strong> &middot; {{ $cow->regency->name ?? '-' }}, Kec. {{ $cow->district->name ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <span class="badge {{ $badge['bg'] }}">{{ $badge['label'] }}</span>
                    </div>

                    <div class="grid-2 sub-box text-xs">
                        <div>
                            <span class="text-muted" style="display:block;">Tanggal Inseminasi</span>
                            <strong class="tabular-nums">{{ $rec->insemination_date ? $rec->insemination_date->format('d M Y') : '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-muted" style="display:block;">Identitas Pejantan</span>
                            <strong class="text-primary">{{ $rec->straw_identity_label }}</strong>
                        </div>
                    </div>

                    <div class="text-xs text-muted tabular-nums">Dilaporkan: {{ $rec->created_at ? $rec->created_at->format('d/m/Y H:i') : '-' }}</div>
                </div>
            @empty
                <div class="card card-pad text-center text-xs text-muted">
                    Belum ada riwayat laporan IB Anda. Silakan input pada tab "Input Laporan IB".
                </div>
            @endforelse
        </div>

        @if($myRecords->hasPages())
            <div class="card">{{ $myRecords->links() }}</div>
        @endif
    </section>

    {{-- MODAL INPUT IB LANJUTAN --}}
    <div x-show="nextIbModalOpen" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="nextIbModalOpen = false" class="modal-box">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Input IB Lanjutan (IB ke-<span x-text="nextIbCow.next_ib"></span>)</h2>
                    <p class="text-xs text-muted" x-text="nextIbCow.name + ' · Pemilik: ' + nextIbCow.farmer_name"></p>
                </div>
                <button type="button" @click="nextIbModalOpen = false" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form action="{{ route('pregnancy.store') }}" method="POST">
                @csrf
                <input type="hidden" name="cow_id" :value="nextIbCow.id">
                <input type="hidden" name="operator_id" value="{{ auth()->id() }}">
                <input type="hidden" name="officer_name" value="{{ auth()->user()->name }}">
                <input type="hidden" name="straw_mode" :value="nextIbStrawMode">

                <div class="modal-body stack-sm">
                    <div>
                        <label class="form-label">Tanggal Inseminasi <span class="req">*</span></label>
                        <input type="date" name="insemination_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="form-control tabular-nums">
                    </div>

                    <div class="flex-between">
                        <span class="form-label" style="margin-bottom: 0;">Identitas Pejantan (Straw)</span>
                        <div class="segmented-toggle">
                            <button type="button" @click="nextIbStrawMode = 'master'" :class="nextIbStrawMode === 'master' ? 'is-active' : ''" class="segmented-btn">Master</button>
                            <button type="button" @click="nextIbStrawMode = 'custom'" :class="nextIbStrawMode === 'custom' ? 'is-active' : ''" class="segmented-btn">Custom</button>
                        </div>
                    </div>

                    @if(auth()->user()?->isOperator() && !auth()->user()->isAdmin())
                        <input type="hidden" name="use_personal_stock" value="1">
                        <p class="form-hint">Stok pribadi inseminator akan berkurang 1 dosis saat IB disimpan.</p>
                    @else
                        <label class="form-label"><input type="checkbox" name="use_personal_stock" value="1" @checked(old('use_personal_stock'))> Gunakan 1 dosis dari stok distribusi inseminator yang dipilih</label>
                    @endif
                    <div x-show="nextIbStrawMode === 'master'">
                        <label class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                        <select x-model="nextIbSelectedStrawBreed" @change="nextIbSelectedStrawId = ''" class="form-select">
                            <option value="">-- Pilih Rumpun / Lihat Stok --</option>
                            <template x-for="breed in availableStrawBreeds" :key="breed">
                                <option :value="breed" x-text="breed + ' — Stok: ' + straws.filter(s => s.breed === breed).reduce((total, straw) => total + straw.stock, 0)"></option>
                            </template>
                        </select>
                        <label class="form-label">Identitas Pejantan <span class="req">*</span></label>
                        <select name="bull_straw_id" x-model="nextIbSelectedStrawId" class="form-select" :disabled="nextIbStrawMode !== 'master'" :required="nextIbStrawMode === 'master'">
                            <option value="">-- Pilih Identitas sesuai Rumpun --</option>
                            <template x-for="st in nextIbAvailableStraws" :key="st.id">
                                <option :value="st.id" x-text="st.label + ' (stok: ' + st.stock + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div x-show="nextIbStrawMode === 'custom'" x-cloak class="stack-xs">
                        <div>
                            <label class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                            <select name="straw_rumpun" class="form-select" :disabled="nextIbStrawMode !== 'custom'" :required="nextIbStrawMode === 'custom'">
                                <option value="">-- Pilih Rumpun Pejantan --</option>
                                @foreach(\App\Services\InseminatorStock::strawBreeds($breeds) as $breed)
                                    <option value="{{ $breed }}">{{ $breed }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kode Bull <span class="req">*</span></label>
                            <input type="text" name="straw_kode_bull" placeholder="Kode asli batang straw (mis: LIM-8890)" class="form-control font-mono" :disabled="nextIbStrawMode !== 'custom'" :required="nextIbStrawMode === 'custom'">
                        </div>
                        <div>
                            <label class="form-label">Kode Batch <span class="req">*</span></label>
                            <input type="text" name="straw_kode_batch" placeholder="Kode Batch (mis: B26-014)" class="form-control font-mono" :disabled="nextIbStrawMode !== 'custom'" :required="nextIbStrawMode === 'custom'">
                        </div>
                    </div>
                </div>

                @include('straws._ib-supply-usage')

                <div class="modal-footer">
                    <button type="button" @click="nextIbModalOpen = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan IB Lanjutan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
