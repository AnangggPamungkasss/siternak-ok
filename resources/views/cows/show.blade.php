@extends('layouts.app')

@section('title', 'Detail Sapi & Siklus Kebuntingan - ' . $cow->cow_nik)

@section('content')
@php
    $latestRecord = $cow->pregnancyRecords->first();
    $nextIbNum = $cow->getNextIbNumber();
    $canOperate = auth()->check() && auth()->user()->canOperate();

    $strawsPayload = collect($straws ?? [])->map(fn ($st) => [
        'id' => $st->id,
        'breed' => $st->breed,
        'kode_bull' => $st->effective_kode_bull,
        'kode_batch' => $st->kode_batch ?? '',
        'producer' => $st->producer ?? '',
        'label' => $st->display_label,
        'stock' => (int) $st->stock,
    ])->values();
@endphp

<div class="stack">

    <div class="flex-between">
        <a href="{{ route('cows.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Daftar Sapi</span>
        </a>

        @if($canOperate)
        <div class="flex-row flex-wrap">
            @if($cow->canReceiveNextIb())
                <a href="{{ route('cows.create', ['cow_id' => $cow->id]) }}" class="btn btn-primary">
                    <i class="fa-solid fa-repeat" aria-hidden="true"></i>
                    <span>Input IB Lanjutan (IB ke-{{ $nextIbNum }})</span>
                </a>
            @endif
            @can('update', $cow)
            <a href="{{ route('cows.edit', $cow->id) }}" class="btn btn-warning">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                <span>Edit Sapi</span>
            </a>
            @endcan
        </div>
        @endif
    </div>

    <div class="grid-detail">
        {{-- Kartu Identitas Sapi --}}
        <div class="card card-pad stack-sm">
            <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                <div class="flex-row">
                    <div class="brand-mark" style="width: 32px; height: 32px; font-size: 14px;">
                        <i class="fa-solid fa-cow" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h1 class="fw-bold text-sm" style="text-transform: uppercase;">Kartu Ternak Akseptor</h1>
                        <p class="text-xs fw-bold text-primary">Disnakbun Prov. Gorontalo</p>
                    </div>
                </div>
                <span class="badge badge-success font-mono">BETINA</span>
            </div>

            <div class="text-center stack-xs" style="padding: 8px 0;">
                <div style="display: inline-block; padding: 6px; background: #fff; border: 1px solid var(--border); border-radius: var(--radius);">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data={{ urlencode($cow->cow_nik) }}"
                        alt="QR Code NIK {{ $cow->cow_nik }}" width="112" height="112" style="display: block;">
                </div>
                <div>
                    <div class="text-xs text-muted fw-bold" style="text-transform: uppercase;">NIK Ternak Sapi</div>
                    <span class="code-chip" style="font-size: 13px; margin-top: 3px;">{{ $cow->cow_nik }}</span>
                </div>
            </div>

            <div style="border-top: 1px solid var(--border); padding-top: 8px;">
                @if($cow->isExited())
                <div class="alert alert-warning text-xs">
                    Sapi keluar dari pemantauan: <strong>{{ $cow->current_status }}</strong>
                    @if($cow->exit_date) pada {{ $cow->exit_date->format('d M Y') }} @endif.
                    Riwayat IB tetap tersimpan.
                </div>
                @endif
                <div class="kv-row">
                    <span class="kv-label">Kesehatan:</span>
                    <span class="kv-value">{{ $cow->health_status ?? 'Belum dicatat' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Nama Sapi:</span>
                    <span class="kv-value">{{ $cow->name ?? 'Sapi ' . $cow->cow_nik }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Jenis / Ras:</span>
                    <span class="kv-value text-primary">{{ $cow->breed }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">Pemilik Sapi:</span>
                    <span class="kv-value">{{ $cow->farmer->name ?? '-' }}</span>
                </div>
                @can('view-farmer-private-data')
                <div class="kv-row">
                    <span class="kv-label">NIK Pemilik:</span>
                    <span class="kv-value font-mono tabular-nums">{{ $cow->farmer->nik ?: 'Tanpa NIK' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">No. HP Pemilik:</span>
                    @can('view-farmer-private-data')<span class="kv-value tabular-nums">{{ $cow->farmer->phone ?? '-' }}</span>@else<span class="kv-value">Data pribadi terlindungi</span>@endcan
                </div>
                @endcan
                <div class="kv-row">
                    <span class="kv-label">Wilayah:</span>
                    <span class="kv-value">{{ $cow->regency->name ?? '-' }}, Kec. {{ $cow->district->name ?? '-' }}, {{ ($cow->regency && str_contains(strtolower($cow->regency->name), 'kota')) ? 'Kel.' : 'Desa' }} {{ $cow->village->name ?? '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Milestone 3 Tahap Kebuntingan --}}
        <div class="card card-pad stack">
            <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 12px;">
                <div class="flex-row">
                    <span class="badge badge-warning"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="fw-bold" style="font-size: 14.5px;">Pemantauan Kebuntingan 3 Tahap</h2>
                        <p class="text-xs text-muted">Dihitung dari Tanggal Inseminasi &bull; Hari ke-90, 180, dan 270 (masa respons 7 hari)</p>
                    </div>
                </div>

                @if($latestRecord)
                    @php $badge = $latestRecord->status_badge; @endphp
                    <span class="badge {{ $badge['bg'] }}">IB ke-{{ $latestRecord->ib_ke ?? 1 }} &middot; {{ $badge['label'] }}</span>
                @else
                    <span class="badge badge-neutral">Belum Ada Riwayat IB</span>
                @endif
            </div>

            @if($latestRecord)
            <div class="grid-4 sub-box tabular-nums">
                <div>
                    <div class="text-xs fw-bold text-muted" style="text-transform: uppercase;">Tanggal Inseminasi</div>
                    <div class="fw-bold" style="margin-top: 2px;">{{ $latestRecord->insemination_date->format('d M Y') }}</div>
                    <div class="text-xs text-muted">Dilaporkan: {{ $latestRecord->created_at?->format('d/m/Y') ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-xs fw-bold text-info" style="text-transform: uppercase;">Pasca IB &middot; Kontrol (90 Hari)</div>
                    <div class="fw-bold text-info" style="margin-top: 2px;">{{ $latestRecord->day90_date?->format('d M Y') ?? '-' }}</div>
                    <a href="{{ $latestRecord->getGoogleCalendarUrl('90day') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-info fw-600">+ Cal 90 Hari</a>
                </div>
                <div>
                    <div class="text-xs fw-bold text-primary" style="text-transform: uppercase;">Kebuntingan &middot; Kontrol (180 Hari)</div>
                    <div class="fw-bold text-primary" style="margin-top: 2px;">{{ $latestRecord->day180_date?->format('d M Y') ?? '-' }}</div>
                    <a href="{{ $latestRecord->getGoogleCalendarUrl('180day') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-primary fw-600">+ Cal 180 Hari</a>
                </div>
                <div>
                    <div class="text-xs fw-bold text-warning" style="text-transform: uppercase;">Melahirkan dan Pedet &middot; Konfirmasi (270 Hari)</div>
                    <div class="fw-bold text-warning" style="margin-top: 2px;">{{ $latestRecord->day270_date?->format('d M Y') ?? '-' }}</div>
                    <a href="{{ $latestRecord->getGoogleCalendarUrl('birth') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-warning fw-bold">+ Cal Kelahiran</a>
                </div>
            </div>

            <div class="sub-box flex-between" style="background: var(--warning-soft); border-color: var(--warning-border);">
                <div class="stack-xs">
                    <div class="text-xs fw-bold text-warning" style="text-transform: uppercase;">
                        Umur Kebuntingan: <span class="text-primary">{{ $latestRecord->pregnancy_age_label }}</span> &middot; Estimasi Lahir:
                    </div>
                    <div class="fw-bold text-warning tabular-nums" style="font-size: 18px;">{{ $latestRecord->estimated_birth_date->format('d M Y') }}</div>
                    <div class="text-xs text-muted">
                        Inseminator: <strong style="color: var(--text);">{{ $latestRecord->officer_name ?? '-' }}</strong>
                        &bull; Pejantan: <strong class="text-teal font-mono">{{ $latestRecord->straw_identity_label }}</strong>
                    </div>
                </div>

                <div class="flex-row flex-wrap">
                    @if($canOperate && !in_array($latestRecord->status, ['Gagal/Keguguran', 'Melahirkan (Selesai)']))
                        @if(in_array($latestRecord->status, ['Pasca IB', 'Estimasi 30 Hari', 'Bunting (PKB 90 Hari)']))
                        <form action="{{ route('pregnancy.update-status', $latestRecord->id) }}" method="POST">
                            @csrf @method('PUT')
                            <input type="hidden" name="action" value="confirm_yes">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                <span>Konfirmasi Bunting / Lanjut</span>
                            </button>
                        </form>
                        @endif

                        <form action="{{ route('pregnancy.update-status', $latestRecord->id) }}" method="POST" onsubmit="return confirm('Tandai rekam IB ini Tidak Bunting / Gagal? Sapi akan siap masuk alur IB ke-{{ $nextIbNum }}.')">
                            @csrf @method('PUT')
                            <input type="hidden" name="action" value="confirm_no">
                            <button type="submit" class="btn btn-danger">
                                <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                                <span>Tidak Bunting / Gagal</span>
                            </button>
                        </form>
                    @elseif($canOperate && $cow->canReceiveNextIb())
                        <a href="{{ route('cows.create', ['cow_id' => $cow->id]) }}" class="btn btn-primary">
                            <i class="fa-solid fa-repeat" aria-hidden="true"></i>
                            <span>Input IB ke-{{ $nextIbNum }} Sekarang</span>
                        </a>
                    @endif
                </div>
            </div>
            @else
            <div class="text-center text-muted" style="padding: 28px;">
                <i class="fa-solid fa-cow" style="font-size: 28px; display: block; margin-bottom: 6px;" aria-hidden="true"></i>
                <p class="fw-600">Sapi betina ini belum memiliki rekam kebuntingan aktif.</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Data Pedet Lahir --}}
    @if($cow->calves->count() > 0)
    <div class="card card-pad stack-sm">
        <div style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
            <h2 class="card-title"><i class="fa-solid fa-baby-carriage text-teal" aria-hidden="true"></i> Data Pedet yang Dilahirkan Induk Ini</h2>
        </div>

        <div class="grid-2">
            @foreach($cow->calves as $calf)
            <div class="sub-box flex-between">
                <div>
                    <span class="code-chip">{{ $calf->calf_nik }}</span>
                    <div class="fw-bold" style="margin-top: 4px;">{{ $calf->name ?? 'Pedet' }}</div>
                    <div class="text-xs text-muted tabular-nums">Lahir: <strong style="color: var(--text);">{{ $calf->birth_date?->format('d M Y') ?? '-' }}</strong> &middot; Ras: {{ $calf->breed ?? '-' }}</div>
                </div>
                <span class="badge {{ $calf->gender === 'Jantan' ? 'badge-info' : 'badge-warning' }}">{{ $calf->gender }} · {{ $calf->birth_status }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    @error('bull_straw_id')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <div class="{{ $canOperate ? 'grid-detail' : '' }}">
                        @if($canOperate && $cow->canReceiveNextIb())
        <div class="card card-pad stack-sm" x-data="{ strawMode: 'master', selectedStrawBreed: '', selectedStrawId: '', straws: @js($strawsPayload), get availableStrawBreeds() { return [...new Set(this.straws.map(s => s.breed))]; }, get availableStraws() { return this.straws.filter(s => s.breed === this.selectedStrawBreed); }, get selectedStrawStock() { return this.availableStraws.reduce((total, straw) => total + straw.stock, 0); }, get selectedStrawObj() { return this.straws.find(s => String(s.id) === String(this.selectedStrawId)) || null; } }">
            <div style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                <h2 class="card-title"><i class="fa-solid fa-repeat text-primary" aria-hidden="true"></i> Input IB Lanjutan (IB ke-{{ $nextIbNum }})</h2>
                <p class="text-xs text-muted" style="margin-top: 3px;">Data IB sebelumnya tetap tersimpan. Periksa straw sebelumnya sebelum memasukkan Tanggal Inseminasi dan straw terbaru.</p>
            </div>

            @if($cow->pregnancyRecords->first())
                <div class="alert alert-info text-xs">
                    Straw IB sebelumnya (IB ke-{{ $cow->pregnancyRecords->first()->ib_ke ?? 1 }}):
                    <strong>{{ $cow->pregnancyRecords->first()->straw_identity_label }}</strong>
                    &middot; Petugas: <strong>{{ $cow->pregnancyRecords->first()->officer_name ?? '-' }}</strong>
                </div>
            @endif

            <form action="{{ route('pregnancy.store') }}" method="POST" class="stack-sm">
                @csrf
                <input type="hidden" name="cow_id" value="{{ $cow->id }}">
                <input type="hidden" name="straw_mode" :value="strawMode">

                <div>
                    <label for="show-ib-date" class="form-label">Tanggal Inseminasi <span class="req">*</span></label>
                    <input id="show-ib-date" type="date" name="insemination_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="form-control tabular-nums">
                </div>

                <div class="flex-between">
                    <span class="form-label" style="margin-bottom: 0;">Identitas Pejantan</span>
                    <div class="segmented-toggle">
                        <button type="button" @click="strawMode = 'master'" :class="strawMode === 'master' ? 'is-active' : ''" class="segmented-btn">Master</button>
                        <button type="button" @click="strawMode = 'custom'" :class="strawMode === 'custom' ? 'is-active' : ''" class="segmented-btn">Custom</button>
                    </div>
                </div>

                @if(auth()->user()?->isOperator() && !auth()->user()->isAdmin())
                    <input type="hidden" name="use_personal_stock" value="1">
                    <p class="form-hint">Stok pribadi inseminator akan berkurang 1 dosis saat IB disimpan.</p>
                @else
                    <label class="form-label"><input type="checkbox" name="use_personal_stock" value="1" @checked(old('use_personal_stock'))> Gunakan 1 dosis dari stok distribusi inseminator yang dipilih</label>
                @endif
                <div x-show="strawMode === 'master'" class="stack-xs">
                    <label class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                    <select x-model="selectedStrawBreed" @change="selectedStrawId = ''" class="form-select">
                        <option value="">-- Pilih Rumpun / Lihat Stok --</option>
                        <template x-for="breed in availableStrawBreeds" :key="breed">
                            <option :value="breed" x-text="breed + ' — Stok: ' + straws.filter(s => s.breed === breed).reduce((total, straw) => total + straw.stock, 0)"></option>
                        </template>
                    </select>
                    <p x-show="selectedStrawBreed" class="form-hint" x-text="'Stok tersedia untuk ' + selectedStrawBreed + ': ' + selectedStrawStock + ' straw'"></p>

                    <label class="form-label">Identitas Pejantan <span class="req">*</span></label>
                    <select name="bull_straw_id" x-model="selectedStrawId" class="form-select" :disabled="strawMode !== 'master'" :required="strawMode === 'master'">
                        <option value="">-- Pilih Identitas sesuai Rumpun --</option>
                        <template x-for="st in availableStraws" :key="st.id">
                            <option :value="st.id" x-text="st.label + ' (stok: ' + st.stock + ')'"></option>
                        </template>
                    </select>
                    <template x-if="selectedStrawObj">
                        <div class="grid-3 sub-box text-xs">
                            <div><span class="text-muted" style="display:block;">Kode Bull</span><strong class="font-mono" x-text="selectedStrawObj.kode_bull"></strong></div>
                            <div><span class="text-muted" style="display:block;">Kode Batch</span><strong class="font-mono" x-text="selectedStrawObj.kode_batch || '-'"></strong></div>
                            <div><span class="text-muted" style="display:block;">Produsen</span><strong x-text="selectedStrawObj.producer || 'BBIB Singosari'"></strong></div>
                        </div>
                    </template>
                </div>

                <div x-show="strawMode === 'custom'" x-cloak class="stack-xs">
                    <div>
                        <label class="form-label">Rumpun Pejantan <span class="req">*</span></label>
                        <select name="straw_rumpun" class="form-select" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                            <option value="">-- Pilih Rumpun Pejantan --</option>
                            @foreach(\App\Services\InseminatorStock::strawBreeds($breeds ?? []) as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Kode Bull <span class="req">*</span></label>
                        <input type="text" name="straw_kode_bull" placeholder="Kode asli batang straw (mis: LIM-8890)" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                    </div>
                    <div>
                        <label class="form-label">Kode Batch <span class="req">*</span></label>
                        <input type="text" name="straw_kode_batch" placeholder="Kode Batch (mis: B26-014)" class="form-control font-mono" :disabled="strawMode !== 'custom'" :required="strawMode === 'custom'">
                    </div>
                </div>

                <div>
                    <label for="show-officer-name" class="form-label">Petugas Inseminator</label>
                    @if(auth()->user()->isAdmin())
                        <select name="operator_id" class="form-select">
                            <option value="">-- Pilih Inseminator --</option>
                            @foreach($inseminators ?? [] as $ins)
                                <option value="{{ $ins->id }}">{{ $ins->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="show-officer-name" type="text" value="{{ auth()->user()->name }}" readonly class="form-control fw-bold">
                        <input type="hidden" name="operator_id" value="{{ auth()->id() }}">
                        <input type="hidden" name="officer_name" value="{{ auth()->user()->name }}">
                    @endif
                </div>

                <div>
                    <label for="show-ib-notes" class="form-label">Catatan</label>
                    <textarea id="show-ib-notes" name="notes" rows="2" placeholder="Catatan IB lanjutan..." class="form-textarea"></textarea>
                </div>

                @include('straws._ib-supply-usage')

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Simpan IB ke-{{ $nextIbNum }}</span>
                </button>
            </form>
        </div>
        @endif

        <div class="card card-pad stack-sm">
            <div style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                <h2 class="card-title"><i class="fa-solid fa-clock-rotate-left text-primary" aria-hidden="true"></i> Riwayat Inseminasi &amp; Kebuntingan ({{ $cow->pregnancyRecords->count() }} Kali IB)</h2>
            </div>

            <div class="stack-sm">
                @forelse($cow->pregnancyRecords as $rec)
                <div class="sub-box flex-between">
                    <div class="stack-xs">
                        <div class="flex-row flex-wrap tabular-nums">
                            <span class="badge badge-success">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                            <span class="fw-bold">Tgl Inseminasi: {{ $rec->insemination_date->format('d M Y') }}</span>
                            <span class="text-xs text-muted">Dilaporkan: {{ $rec->created_at?->format('d/m/Y') ?? '-' }}</span>
                        </div>
                        <div class="text-xs text-muted">
                            Inseminator: <strong style="color: var(--text);">{{ $rec->officer_name ?? '-' }}</strong>
                            &bull; Pejantan: <strong class="text-teal font-mono">{{ $rec->straw_identity_label }}</strong>
                        </div>
                        @if($rec->notes)
                            <div class="text-xs text-muted" style="font-style: italic;">"{{ $rec->notes }}"</div>
                        @endif
                    </div>

                    @php $badge = $rec->status_badge; @endphp
                    <span class="badge {{ $badge['bg'] }}">{{ $badge['label'] }}</span>
                </div>
                @empty
                <p class="text-center text-xs text-muted" style="padding: 20px;">Belum ada riwayat Inseminasi Buatan pada sapi ini.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
