@extends('layouts.app')

@section('title', 'Detail Sapi & Siklus Kebuntingan - ' . $cow->cow_nik)

@section('content')
@php
    $latestRecord = $cow->pregnancyRecords->first();
    $nextIbNum = $cow->getNextIbNumber();
    $canOperate = auth()->check() && auth()->user()->canOperate();
@endphp

<div class="stack">

    <div class="flex-between">
        <a href="{{ route('cows.index') }}" class="btn btn-secondary">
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
            @can('delete', $cow)
            <form action="{{ route('cows.destroy', $cow->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data sapi ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    <span>Hapus</span>
                </button>
            </form>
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
                @if(auth()->check() && !auth()->user()->isGuest())
                <div class="kv-row">
                    <span class="kv-label">NIK Pemilik:</span>
                    <span class="kv-value font-mono tabular-nums">{{ $cow->farmer->nik ?: 'Tanpa NIK' }}</span>
                </div>
                <div class="kv-row">
                    <span class="kv-label">No. HP Pemilik:</span>
                    <span class="kv-value tabular-nums">{{ $cow->farmer->phone ?? '-' }}</span>
                </div>
                @endif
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
                        <p class="text-xs text-muted">Dihitung dari Tanggal Inseminasi &bull; Hari ke-30, PKB Hari ke-90, Bulan ke-9 (Auto-lanjut 3 hari)</p>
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
                    <div class="text-xs fw-bold text-info" style="text-transform: uppercase;">Tahap 1 &middot; Hari ke-30</div>
                    <div class="fw-bold text-info" style="margin-top: 2px;">{{ $latestRecord->day30_date?->format('d M Y') ?? '-' }}</div>
                    <a href="{{ $latestRecord->getGoogleCalendarUrl('30day') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-info fw-600">+ Cal 30 Hr</a>
                </div>
                <div>
                    <div class="text-xs fw-bold text-primary" style="text-transform: uppercase;">Tahap 2 &middot; PKB 90 Hr</div>
                    <div class="fw-bold text-primary" style="margin-top: 2px;">{{ $latestRecord->day90_date?->format('d M Y') ?? '-' }}</div>
                    <a href="{{ $latestRecord->getGoogleCalendarUrl('90day') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-primary fw-600">+ Cal PKB 90 Hr</a>
                </div>
                <div>
                    <div class="text-xs fw-bold text-warning" style="text-transform: uppercase;">Tahap 3 &middot; Bulan ke-9</div>
                    <div class="fw-bold text-warning" style="margin-top: 2px;">{{ ($latestRecord->target_month9_date ?? $latestRecord->estimated_birth_date)?->format('d M Y') ?? '-' }}</div>
                    <a href="{{ $latestRecord->getGoogleCalendarUrl('birth') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-warning fw-bold">+ Cal Kelahiran</a>
                </div>
            </div>

            <div class="sub-box flex-between" style="background: var(--warning-soft); border-color: var(--warning-border);">
                <div class="stack-xs">
                    <div class="text-xs fw-bold text-warning" style="text-transform: uppercase;">
                        Umur Kebuntingan: <span class="text-primary">{{ $latestRecord->pregnancy_age_label }}</span> &middot; Estimasi Lahir (Bulan ke-9):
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
                <span class="badge {{ $calf->gender === 'Jantan' ? 'badge-info' : 'badge-warning' }}">{{ $calf->gender }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="{{ $canOperate ? 'grid-detail' : '' }}">
        @if($canOperate)
        <div class="card card-pad stack-sm" x-data="{ strawMode: 'master' }">
            <div style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                <h2 class="card-title"><i class="fa-solid fa-repeat text-primary" aria-hidden="true"></i> Input IB Lanjutan (IB ke-{{ $nextIbNum }})</h2>
                <p class="text-xs text-muted" style="margin-top: 3px;">Data pemilik &amp; sapi otomatis terisi. Cukup masukkan Tanggal Inseminasi dan Identitas Pejantan terbaru.</p>
            </div>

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

                <div x-show="strawMode === 'master'">
                    <select name="bull_straw_id" class="form-select">
                        <option value="">-- Pilih Master Straw Provinsi --</option>
                        @foreach($straws ?? [] as $st)
                            <option value="{{ $st->id }}">{{ $st->display_label }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="strawMode === 'custom'" x-cloak class="stack-xs">
                    <select name="straw_rumpun" class="form-select">
                        <option value="">-- Pilih Rumpun Pejantan --</option>
                        @foreach($breeds ?? [] as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                    </select>
                    <input type="text" name="straw_kode_bull" placeholder="Kode Bull (mis: LIM-8890)" class="form-control font-mono">
                    <input type="text" name="straw_kode_batch" placeholder="Kode Batch (mis: B26-014)" class="form-control font-mono">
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
