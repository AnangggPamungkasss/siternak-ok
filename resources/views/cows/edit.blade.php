@extends('layouts.app')

@section('title', 'Edit Data Sapi - ' . $cow->cow_nik)

@section('content')
<div class="container-narrow stack">

    <div class="flex-between">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-pen-to-square text-warning" aria-hidden="true"></i>
                <span>Edit Data Sapi Betina Induk</span>
            </h1>
            <p class="page-header-sub">Perbarui profil sapi betina, ras, dan lokasi peternak pemilik.</p>
        </div>
        <a href="{{ route('cows.show', $cow->id) }}" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Batal
        </a>
    </div>

    <div class="card card-pad">
        <form action="{{ route('cows.update', $cow->id) }}" method="POST" class="stack-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="edit-cow-nik" class="form-label">NIK Sapi (Tetap)</label>
                <input id="edit-cow-nik" type="text" value="{{ $cow->cow_nik }}" disabled class="form-control font-mono fw-bold text-primary tabular-nums">
            </div>

            <div>
                <label for="edit-cow-name" class="form-label">Nama / Alias Sapi</label>
                <input id="edit-cow-name" type="text" name="name" value="{{ old('name', $cow->name) }}" class="form-control">
            </div>

            <div class="grid-2">
                <div>
                    <label for="edit-cow-breed" class="form-label">Ras / Jenis Sapi <span class="req">*</span></label>
                    <select id="edit-cow-breed" name="breed" required class="form-select">
                        @foreach($breeds ?? \App\Models\Cow::BREEDS as $b)
                            <option value="{{ $b }}" {{ $cow->breed == $b ? 'selected' : '' }}>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit-cow-village" class="form-label">Desa / Kelurahan <span class="req">*</span></label>
                    <select id="edit-cow-village" name="village_id" required class="form-select">
                        @foreach($districts as $d)
                            <optgroup label="Kec. {{ $d->name }}">
                                @foreach($d->villages as $v)
                                    <option value="{{ $v->id }}" {{ $cow->village_id == $v->id ? 'selected' : '' }}>{{ $v->name }} ({{ $v->code }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="cow-health" class="form-label">Kondisi kesehatan</label>
                <select id="cow-health" class="form-select" name="health_status">
                    <option value="">Belum dicatat</option>
                    @foreach(['Sehat', 'Sakit'] as $health)
                        <option @selected(old('health_status', $cow->health_status) === $health)>{{ $health }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit-cow-farmer" class="form-label">Pilih Peternak Pemilik (NIK &amp; Nama Terpisah) <span class="req">*</span></label>
                <select id="edit-cow-farmer" name="farmer_id" required class="form-select">
                    @foreach($farmers as $f)
                        <option value="{{ $f->id }}" {{ $cow->farmer_id == $f->id ? 'selected' : '' }}>
                            {{ $f->name }} ({{ $f->nik ?: 'Tanpa NIK' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <span class="form-label">Status Sapi</span>
                <div class="flex-row" style="gap: 8px;">
                    <span class="badge {{ $cow->isExited() ? 'badge-danger' : 'badge-neutral' }}">{{ $cow->current_status }}</span>
                    @if($cow->isExited() && $cow->exit_reason_details)
                        <span class="text-sm text-muted">{{ $cow->exit_reason_details }}</span>
                    @endif
                </div>
                <p class="form-hint">Status reproduksi diperbarui otomatis dari siklus IB. Untuk mengubah sapi menjadi nonaktif, gunakan menu titik tiga pada daftar sapi.</p>
            </div>

            <div class="flex-row" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--border);">
                <a href="{{ route('cows.show', $cow->id) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Pembaruan</button>
            </div>
        </form>
    </div>

</div>
@endsection
