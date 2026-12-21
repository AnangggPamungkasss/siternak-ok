@extends('layouts.app')

@section('title', 'Notifikasi & Konfirmasi 3 Tahap Kebuntingan')

@section('content')
<div class="stack" x-data="{ showPushModal: false }" @keydown.escape.window="showPushModal = false">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <span>Konfirmasi Kebuntingan dan Kelahiran</span>
                <span class="badge badge-warning tabular-nums">{{ number_format($totalAll) }} Sapi dalam Pemantauan</span>
            </h1>
            <p class="page-header-sub">
                @if(auth()->check() && auth()->user()->isAdminKabupaten())
                    Antrean kontrol khusus wilayah <strong>{{ auth()->user()->regency->name ?? 'Kabupaten/Kota Anda' }}</strong> pada <strong>Hari ke-90</strong>, <strong>Hari ke-180</strong>, dan <strong>Hari ke-270</strong>.
                @elseif(auth()->check() && auth()->user()->isOperator() && !auth()->user()->isAdmin())
                    Pemantauan sapi yang menjadi tanggung jawab Anda. Jadwal kontrol pada hari ke-90, 180, dan 270; jika belum direspons, sistem melanjutkan status setelah masa tenggang 7 hari.
                @else
                    Antrean kontrol 3 tahap seluruh Provinsi Gorontalo (dihitung dari Tanggal Inseminasi). Jika tidak direspons dalam <strong>7 hari</strong>, sistem menganggap kebuntingan berlanjut.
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
                <div class="stat-sub">Antrean dan jadwal 7 hari ke depan</div>
            </div>
        </a>
        <a href="{{ route('confirmations.index', array_merge(request()->except('page'), ['stage' => '1'])) }}"
           class="stat-card {{ $stage === '1' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-info">Pasca IB</span>
                <div class="stat-value text-info">{{ number_format($countStage1) }}</div>
                <div class="stat-sub">Jadwal kontrol: hari ke-90</div>
            </div>
        </a>
        <a href="{{ route('confirmations.index', array_merge(request()->except('page'), ['stage' => '2'])) }}"
           class="stat-card {{ $stage === '2' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-primary">Kebuntingan</span>
                <div class="stat-value text-primary">{{ number_format($countStage2) }}</div>
                <div class="stat-sub">Jadwal kontrol: hari ke-180</div>
            </div>
        </a>
        <a href="{{ route('confirmations.index', array_merge(request()->except('page'), ['stage' => '3'])) }}"
           class="stat-card {{ $stage === '3' ? 'is-highlight' : '' }}">
            <div>
                <span class="stat-label text-warning">Melahirkan dan Pedet</span>
                <div class="stat-value text-warning">{{ number_format($countStage3) }}</div>
                <div class="stat-sub">Jadwal kontrol: hari ke-270 / kelahiran</div>
            </div>
        </a>
    </div>

    {{-- Filter Antrean Konfirmasi --}}
    <div class="card card-pad">
        <form data-workspace-filters method="GET" action="{{ route('confirmations.index') }}" class="form-grid">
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
                    $birthFormHasErrors = (int) old('birth_record_id') === $rec->id && $errors->any();
                    $scheduled = $targetDate && $targetDate->gt($today);
                    $stageThreeOverdue = $rec->status === 'Fase Melahirkan'
                        && $rec->estimated_birth_date
                        && $rec->estimated_birth_date->lt($today);
                @endphp

                @if($cow)
                <div id="confirmation-{{ $rec->id }}" class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 12px;">
                    <div class="stack-sm">
                        <div class="flex-between">
                            <span class="code-chip">{{ $cow->cow_nik }}</span>
                            <div class="flex-row flex-wrap">
                                @if($stageThreeOverdue)
                                    <span class="badge badge-danger">Lewat HPL</span>
                                @elseif($scheduled)
                                    <span class="badge badge-neutral">Akan Datang</span>
                                @elseif($targetDate?->isSameDay($today))
                                    <span class="badge badge-info">Hari Ini</span>
                                @elseif($targetDate?->lt($today))
                                    <span class="badge badge-warning">Lewat Jadwal Kontrol</span>
                                @endif
                                <span class="badge badge-neutral">IB ke-{{ $rec->ib_ke ?? 1 }}</span>
                            </div>
                        </div>

                        <div>
                            <a href="{{ route('cows.show', $cow->id) }}" class="fw-bold" style="font-size: 14px;">
                                {{ $cow->name ?? 'Sapi ' . $cow->cow_nik }}
                                <span class="text-xs text-muted">({{ $cow->breed }})</span>
                            </a>
                            <div class="text-xs fw-bold text-warning" style="margin-top: 2px;">{{ $stageInfo['label'] }}</div>
                            @if($rec->is_auto_advanced)
                                <p class="text-xs text-muted">Tahap diperbarui otomatis oleh sistem.</p>
                            @endif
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
                            @if($scheduled)
                                <span class="text-info fw-bold">Mulai {{ $targetDate->translatedFormat('d M Y') }}</span>
                            @elseif($stageThreeOverdue)
                                <span class="text-danger fw-bold">Lewat HPL &middot; Wajib Konfirmasi</span>
                            @elseif($rec->status === 'Fase Melahirkan')
                                <span class="text-warning fw-bold">Menunggu Konfirmasi Lahir</span>
                            @else
                                <span class="text-warning fw-bold">Batas respons {{ $targetDate?->copy()->addDays(7)->translatedFormat('d M Y') ?? '—' }}</span>
                            @endif
                        </div>

                        @if(auth()->check() && auth()->user()->canOperate())
                            @if($scheduled)
                                <div class="alert alert-info text-xs" style="padding: 8px 10px;">
                                    Konfirmasi tersedia mulai <strong>{{ $targetDate->translatedFormat('d M Y') }}</strong>.
                                </div>
                            @elseif($stageInfo['stage'] === 3)
                                <div x-data="{
                                        showBirthModal: @js($birthFormHasErrors),
                                        focusBirthForm() {
                                            this.$nextTick(() => (this.$refs.birthForm.querySelector('[aria-invalid=true]') || this.$refs.birthDate).focus());
                                        },
                                        closeBirthForm() {
                                            this.showBirthModal = false;
                                            this.$nextTick(() => this.$refs.birthTrigger.focus());
                                        },
                                        keepFocus(event) {
                                            const fields = [...this.$refs.birthForm.querySelectorAll('button, input:not([type=hidden]), select')];
                                            const first = fields[0];
                                            const last = fields[fields.length - 1];
                                            if (event.shiftKey && document.activeElement === first) {
                                                event.preventDefault();
                                                last.focus();
                                            } else if (!event.shiftKey && document.activeElement === last) {
                                                event.preventDefault();
                                                first.focus();
                                            }
                                        }
                                     }" x-init="if (showBirthModal) focusBirthForm()">
                                    <div class="flex-row">
                                        <button type="button" x-ref="birthTrigger" @click="showBirthModal = true; focusBirthForm()" class="btn btn-primary flex-1">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i> Catat Kelahiran
                                        </button>

                                        <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="action" value="birth_no">
                                            <button type="submit" onclick="return confirm('Catat kegagalan kelahiran dan akhiri pemantauan IB ini?')" class="btn btn-danger">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Kelahiran Gagal
                                            </button>
                                        </form>
                                    </div>

                                    <p class="text-xs text-muted">Jika belum ada laporan, biarkan sapi di antrean konfirmasi.</p>

                                    {{-- Modal Pencatatan Kelahiran Pedet --}}
                                    <div x-show="showBirthModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true"
                                         aria-labelledby="birth-title-{{ $rec->id }}" x-ref="birthForm"
                                         @keydown.escape.stop="closeBirthForm()" @keydown.tab="keepFocus($event)">
                                        <div @click.away="closeBirthForm()" class="modal-box modal-box-lg">
                                            <div class="modal-header">
                                                <div>
                                                    <h3 id="birth-title-{{ $rec->id }}" class="modal-title">Konfirmasi Kelahiran Pedet</h3>
                                                    <p class="text-xs text-muted">{{ $cow->name }} ({{ $cow->cow_nik }})</p>
                                                </div>
                                                <button type="button" @click="closeBirthForm()" class="modal-close" aria-label="Tutup">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <form action="{{ route('pregnancy.update-status', $rec->id) }}" method="POST">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="action" value="birth_yes">
                                                <input type="hidden" name="birth_record_id" value="{{ $rec->id }}">
                                                <div class="modal-body stack-sm">
                                                    @if($birthFormHasErrors)
                                                        <ul class="alert alert-danger" role="alert">
                                                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                                        </ul>
                                                    @endif
                                                    <div class="grid-2">
                                                        <div>
                                                            <label for="birth-date-{{ $rec->id }}" class="form-label">Tanggal lahir aktual</label>
                                                            <input type="date" id="birth-date-{{ $rec->id }}" name="actual_birth_date" x-ref="birthDate"
                                                                   value="{{ $birthFormHasErrors ? old('actual_birth_date') : '' }}"
                                                                   min="{{ $rec->insemination_date->toDateString() }}" max="{{ now()->toDateString() }}"
                                                                   aria-invalid="{{ $birthFormHasErrors && $errors->has('actual_birth_date') ? 'true' : 'false' }}" required class="form-control">
                                                        </div>
                                                        <div>
                                                            <label for="calf-name-{{ $rec->id }}" class="form-label">Nama pedet (opsional)</label>
                                                            <input type="text" id="calf-name-{{ $rec->id }}" name="calf_name" maxlength="100"
                                                                   value="{{ $birthFormHasErrors ? old('calf_name') : '' }}" class="form-control">
                                                        </div>
                                                    </div>
                                                    <div class="grid-2">
                                                        <div>
                                                            <label for="calf-gender-{{ $rec->id }}" class="form-label">Jenis kelamin</label>
                                                            <select id="calf-gender-{{ $rec->id }}" name="calf_gender" required class="form-select"
                                                                    aria-invalid="{{ $birthFormHasErrors && $errors->has('calf_gender') ? 'true' : 'false' }}">
                                                                <option value="">Pilih jenis kelamin</option>
                                                                @foreach(['Jantan', 'Betina'] as $gender)
                                                                    <option value="{{ $gender }}" @selected($birthFormHasErrors && old('calf_gender') === $gender)>{{ $gender }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label for="calf-breed-{{ $rec->id }}" class="form-label">Ras pedet</label>
                                                            <select id="calf-breed-{{ $rec->id }}" name="calf_breed" required class="form-select">
                                                                @foreach($breeds as $breed)
                                                                    <option value="{{ $breed }}" @selected(($birthFormHasErrors ? old('calf_breed') : ($rec->straw_rumpun ?: $cow->breed)) === $breed)>{{ $breed }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="grid-2">
                                                        <div>
                                                            <label for="calf-weight-{{ $rec->id }}" class="form-label">Berat lahir (kg, opsional)</label>
                                                            <input type="number" step="0.1" min="0" id="calf-weight-{{ $rec->id }}" name="calf_weight"
                                                                   value="{{ $birthFormHasErrors ? old('calf_weight') : '' }}" class="form-control tabular-nums">
                                                        </div>
                                                        <div>
                                                            <label for="calf-condition-{{ $rec->id }}" class="form-label">Status pedet saat lahir</label>
                                                            <select id="calf-condition-{{ $rec->id }}" name="calf_condition" required class="form-select">
                                                                <option value="">Pilih status lahir</option>
                                                                @foreach(['Sehat', 'Cacat', 'Mati'] as $condition)
                                                                    <option value="{{ $condition }}" @selected($birthFormHasErrors && old('calf_condition') === $condition)>{{ $condition === 'Mati' ? 'Mati' : 'Hidup · '.$condition }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" @click="closeBirthForm()" class="btn btn-secondary">Batal</button>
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
            <p class="text-xs text-muted">Belum ada sapi dalam jadwal kontrol Hari ke-90, 180, atau 270.</p>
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
