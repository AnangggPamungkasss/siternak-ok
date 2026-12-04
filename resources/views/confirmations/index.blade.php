@extends('layouts.app')

@section('title', 'Notifikasi & Konfirmasi 3 Tahap Kebuntingan')

@section('content')
<div class="stack" x-data="{ showPushModal: false }" @keydown.escape.window="showPushModal = false">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <span>Notifikasi 3 Tahap Kebuntingan (Auto-Lanjut 3 Hari)</span>
                <span class="badge badge-warning tabular-nums">{{ number_format($totalAll) }} Sapi dalam Pemantauan</span>
            </h1>
            <p class="page-header-sub">
                @if(auth()->check() && auth()->user()->isAdminKabupaten())
                    Antrean konfirmasi khusus wilayah <strong>{{ auth()->user()->regency->name ?? 'Kabupaten/Kota Anda' }}</strong> pada <strong>Hari ke-30</strong>, <strong>PKB Hari ke-90</strong>, dan <strong>Bulan ke-9</strong>.
                @elseif(auth()->check() && auth()->user()->isOperator() && !auth()->user()->isAdmin())
                    Pemantauan khusus sapi yang Anda inseminasi. Tahap Pasca IB tampil langsung; evaluasi kebuntingan dilakukan pada Hari ke-30.
                @else
                    Antrean konfirmasi 3 tahap kebuntingan seluruh Provinsi Gorontalo (dihitung dari Tanggal Inseminasi). Jika tidak direspons dalam <strong>3 hari</strong>, status otomatis berlanjut.
                @endif
            </p>
        </div>

        <div class="page-header-actions">
            <button type="button" @click="showPushModal = true" class="btn btn-warning">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                <span>Notifikasi HP / Peramban</span>
            </button>
        </div>
    </div>

    {{-- Tab Ringkasan Per Tahap --}}
    <div class="grid-4 tabular-nums">
        <a href="{{ route('confirmations.index', request()->except('stage', 'page')) }}"
           class="stat-card {{ !$stage ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label">Semua Tahap</span>
                <div class="stat-value">{{ number_format($totalAll) }}</div>
                <div class="stat-sub">Total antrean aktif</div>
            </div>
        </a>
        <a href="{{ route('confirmations.index', array_merge(request()->except('page'), ['stage' => '1'])) }}"
           class="stat-card {{ $stage === '1' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-info">Tahap 1 &middot; Hari ke-30</span>
                <div class="stat-value text-info">{{ number_format($countStage1) }}</div>
                <div class="stat-sub">Evaluasi Hari ke-30</div>
            </div>
        </a>
        <a href="{{ route('confirmations.index', array_merge(request()->except('page'), ['stage' => '2'])) }}"
           class="stat-card {{ $stage === '2' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-primary">Tahap 2 &middot; PKB 90 Hari</span>
                <div class="stat-value text-primary">{{ number_format($countStage2) }}</div>
                <div class="stat-sub">Pemeriksaan kebuntingan</div>
            </div>
        </a>
        <a href="{{ route('confirmations.index', array_merge(request()->except('page'), ['stage' => '3'])) }}"
           class="stat-card {{ $stage === '3' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-warning">Tahap 3 &middot; Bulan ke-9</span>
                <div class="stat-value text-warning">{{ number_format($countStage3) }}</div>
                <div class="stat-sub">Konfirmasi kelahiran pedet</div>
            </div>
        </a>
    </div>

    {{-- Filter Antrean Konfirmasi --}}
    <div class="card card-pad">
        <form method="GET" action="{{ route('confirmations.index') }}" class="form-grid">
            @if($stage)
                <input type="hidden" name="stage" value="{{ $stage }}">
            @endif

            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama sapi, NIK, atau pemilik..." class="form-control">

            @if(!auth()->check() || !auth()->user()->isAdminKabupaten())
                <select name="regency_id" class="form-select">
                    <option value="">-- Semua Kabupaten/Kota --</option>
                    @foreach($regencies as $reg)
                        <option value="{{ $reg->id }}" {{ $regencyId == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                    @endforeach
                </select>
            @endif

            @if(!auth()->check() || !(auth()->user()->isOperator() && !auth()->user()->isAdmin()))
                <select name="officer_name" class="form-select">
                    <option value="">-- Semua Inseminator --</option>
                    @foreach($officers as $off)
                        <option value="{{ $off }}" {{ $officerName == $off ? 'selected' : '' }}>{{ $off }}</option>
                    @endforeach
                </select>
            @endif

            <div class="flex-row">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('confirmations.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    @if($confirmationReminders->count() > 0)
        <div class="grid-3">
            @foreach($confirmationReminders as $rec)
                @php
                    $cow = $rec->cow;
                    $stageInfo = $rec->reminder_stage_info;
                    $targetDate = $stageInfo['target_date'];
                    $stageOnePending = in_array($rec->status, ['Pasca IB', 'Estimasi 30 Hari'])
                        && $targetDate
                        && \Carbon\Carbon::parse($targetDate)->isFuture();
                    $stageThreeOverdue = $rec->status === 'Fase Melahirkan'
                        && $rec->estimated_birth_date
                        && $rec->estimated_birth_date->isPast();
                @endphp

                @if($cow)
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 12px;">
                    <div class="stack-sm">
                        <div class="flex-between">
                            <span class="code-chip">{{ $cow->cow_nik }}</span>
                            <span class="badge badge-warning">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                        </div>

                        <div>
                            <a href="{{ route('cows.show', $cow->id) }}" class="fw-bold" style="font-size: 14px;">
                                {{ $cow->name ?? 'Sapi ' . $cow->cow_nik }}
                                <span class="text-xs text-muted">({{ $cow->breed }})</span>
                            </a>
                            <div class="text-xs fw-bold text-warning" style="margin-top: 2px;">{{ $stageInfo['label'] }}</div>
                        </div>

                        <div class="sub-box">
                            <div class="kv-row">
                                <span class="kv-label">Pemilik:</span>
                                <span class="kv-value">{{ $cow->farmer->name ?? '-' }}</span>
                            </div>
                            <div class="kv-row">
                                <span class="kv-label">Wilayah:</span>
                                <span class="kv-value">{{ $cow->regency->name ?? '-' }} &middot; Kec. {{ $cow->district->name ?? '-' }}</span>
                            </div>
                            <div class="kv-row">
                                <span class="kv-label">Inseminator:</span>
                                <span class="kv-value text-primary">{{ $rec->officer_name ?? '-' }}</span>
                            </div>
                            <div class="kv-row tabular-nums">
                                <span class="kv-label">Tgl Konfirmasi:</span>
                                <span class="kv-value">{{ $targetDate ? \Carbon\Carbon::parse($targetDate)->format('d M Y') : '-' }}</span>
                            </div>
                            <div class="kv-row tabular-nums">
                                <span class="kv-label">Estimasi Lahir:</span>
                                <span class="kv-value text-warning font-mono">{{ $rec->estimated_birth_date ? $rec->estimated_birth_date->format('d M Y') : '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="stack-xs" style="padding-top: 8px; border-top: 1px solid var(--border);">
                        <div class="flex-between text-xs">
                            <a href="{{ $rec->getGoogleCalendarUrl() }}" target="_blank" rel="noopener noreferrer" class="text-info fw-bold">
                                <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> + Google Calendar
                            </a>
                            @if($stageOnePending)
                                <span class="text-info fw-bold">Menunggu Hari ke-30</span>
                            @elseif($stageThreeOverdue)
                                <span class="text-danger fw-bold">Lewat HPL &middot; Wajib Konfirmasi</span>
                            @elseif($rec->status === 'Fase Melahirkan')
                                <span class="text-warning fw-bold">Menunggu Konfirmasi Lahir</span>
                            @else
                                <span class="text-warning fw-bold">Auto-Lanjut 3 Hari</span>
                            @endif
                        </div>

                        @if(auth()->check() && auth()->user()->canOperate())
                            @if($stageOnePending)
                                <div class="alert alert-info text-xs" style="padding: 8px 10px;">
                                    Pemantauan Pasca IB aktif. Evaluasi Tahap 1 dijadwalkan pada <strong>{{ \Carbon\Carbon::parse($targetDate)->format('d M Y') }}</strong>; tombol konfirmasi tersedia saat tanggal tersebut tiba.
                                </div>
                            @elseif($rec->status === 'Fase Melahirkan')
                                <div x-data="{
                                        showBirthModal: false,
                                        calfName: 'Pedet {{ addslashes($cow->name ?? 'Sapi') }} 1',
                                        calfGender: 'Jantan',
                                        calfBreed: '{{ addslashes($rec->straw_rumpun ?: ($cow->breed ?? 'Limosin')) }}',
                                        calfWeight: '30',
                                        calfCondition: 'Sehat'
                                     }" @keydown.escape.window="showBirthModal = false">
                                    <div class="flex-row">
                                        <button type="button" @click="showBirthModal = true" class="btn btn-primary flex-1">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i> YA (Melahirkan)
                                        </button>

                                        <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="action" value="birth_no">
                                            <button type="submit" onclick="return confirm('Tandai sapi gagal melahirkan / tidak bunting?')" class="btn btn-danger">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> TIDAK
                                            </button>
                                        </form>
                                    </div>

                                    {{-- Modal Pencatatan Kelahiran Pedet --}}
                                    <div x-show="showBirthModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
                                        <div @click.away="showBirthModal = false" class="modal-box modal-box-lg">
                                            <div class="modal-header">
                                                <div>
                                                    <h3 class="modal-title">Konfirmasi Kelahiran Pedet</h3>
                                                    <p class="text-xs text-muted">{{ $cow->name }} ({{ $cow->cow_nik }})</p>
                                                </div>
                                                <button type="button" @click="showBirthModal = false" class="modal-close" aria-label="Tutup">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="action" value="birth_yes">
                                                <div class="modal-body stack-sm">
                                                    <div>
                                                        <label class="form-label">Nama Pedet</label>
                                                        <input type="text" name="calf_name" x-model="calfName" required class="form-control">
                                                    </div>
                                                    <div class="grid-2">
                                                        <div>
                                                            <label class="form-label">Jenis Kelamin</label>
                                                            <select name="calf_gender" x-model="calfGender" required class="form-select">
                                                                <option value="Jantan">Jantan</option>
                                                                <option value="Betina">Betina</option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label class="form-label">Ras Pedet</label>
                                                            <select name="calf_breed" x-model="calfBreed" required class="form-select">
                                                                @foreach($breeds as $breed)
                                                                    <option value="{{ $breed }}">{{ $breed }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="grid-2">
                                                        <div>
                                                            <label class="form-label">Berat Lahir (kg)</label>
                                                            <input type="number" step="0.1" min="0" name="calf_weight" x-model="calfWeight" class="form-control tabular-nums">
                                                        </div>
                                                        <div>
                                                            <label class="form-label">Kondisi</label>
                                                            <select name="calf_condition" x-model="calfCondition" class="form-select">
                                                                <option value="Sehat">Sehat</option>
                                                                <option value="Cacat">Cacat</option>
                                                                <option value="Mati">Mati</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" @click="showBirthModal = false" class="btn btn-secondary">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Simpan Kelahiran</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="grid-2">
                                    <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="action" value="confirm_yes">
                                        <button type="submit" class="btn btn-primary btn-block">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i> YA (Bunting)
                                        </button>
                                    </form>
                                    <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="action" value="confirm_no">
                                        <button type="submit" onclick="return confirm('Konfirmasi TIDAK (Tidak Bunting / Siap IB ke-2)?')" class="btn btn-danger btn-block">
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i> TIDAK
                                        </button>
                                    </form>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
                @endif
            @endforeach
        </div>

        @if($confirmationReminders->hasPages())
            <div class="card">{{ $confirmationReminders->links() }}</div>
        @endif
    @else
        <div class="card card-pad text-center stack-xs" style="padding: 36px;">
            <div><i class="fa-solid fa-circle-check text-primary" style="font-size: 30px;" aria-hidden="true"></i></div>
            <h2 class="fw-bold" style="font-size: 15px;">Tidak Ada Antrean Konfirmasi Saat Ini</h2>
            <p class="text-xs text-muted">Belum ada sapi dalam pemantauan Pasca IB atau jadwal konfirmasi Hari ke-30, PKB Hari ke-90, maupun Bulan ke-9.</p>
        </div>
    @endif

    {{-- Modal Pengaturan Notifikasi Browser & Ponsel --}}
    <div x-show="showPushModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="showPushModal = false" class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fa-solid fa-bell text-primary"></i> Pengaturan Notifikasi Browser &amp; HP</h3>
                <button @click="showPushModal = false" type="button" class="modal-close" aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="modal-body stack-sm">
                <div class="sub-box stack-xs">
                    <div class="flex-between text-xs">
                        <span class="fw-600 text-muted">Peramban Terdeteksi:</span>
                        <strong data-browser-name class="text-primary">Mendeteksi...</strong>
                    </div>
                    <div class="flex-between text-xs">
                        <span class="fw-600 text-muted">Status Notifikasi:</span>
                        <span data-browser-perm-badge class="badge badge-info">Mendeteksi...</span>
                    </div>
                    <p data-browser-perm-hint class="text-xs text-muted" style="line-height: 1.45;">
                        Klik <strong>Aktifkan Izin Notifikasi</strong> lalu pilih <em>Izinkan (Allow)</em> pada pop-up browser Anda (Chrome, Firefox, Opera, Edge, Safari).
                    </p>
                </div>
                <button data-btn-request-perm type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.requestPermission()" class="btn btn-warning btn-block">
                    <i class="fa-solid fa-bell" aria-hidden="true"></i>
                    <span>Aktifkan Izin Notifikasi Browser / OS</span>
                </button>
                <button type="button" @click="showPushModal = false; window.SiTernakNotifier && window.SiTernakNotifier.syncCronAndNotify()" class="btn btn-primary btn-block">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>Kirim Uji Notifikasi Sekarang</span>
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
