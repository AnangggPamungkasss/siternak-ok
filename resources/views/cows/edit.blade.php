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
                <label for="edit-cow-status" class="form-label">Status Sapi <span class="req">*</span></label>
                <select id="edit-cow-status" name="current_status" required class="form-select">
                    <option value="Tidak Bunting" {{ $cow->current_status == 'Tidak Bunting' ? 'selected' : '' }}>Tidak Bunting</option>
                    <option value="Pasca IB" {{ $cow->current_status == 'Pasca IB' ? 'selected' : '' }}>Pasca IB</option>
                    <option value="Bunting (PKB 90 Hari)" {{ $cow->current_status == 'Bunting (PKB 90 Hari)' ? 'selected' : '' }}>Bunting (PKB 90 Hari)</option>
                    <option value="Siap Melahirkan" {{ $cow->current_status == 'Siap Melahirkan' ? 'selected' : '' }}>Siap Melahirkan (245 Hari)</option>
                    <option value="Mendekati Melahirkan" {{ $cow->current_status == 'Mendekati Melahirkan' ? 'selected' : '' }}>Mendekati Melahirkan</option>
                    <option value="Pasca Melahirkan" {{ $cow->current_status == 'Pasca Melahirkan' ? 'selected' : '' }}>Pasca Melahirkan</option>
                    <option value="Dijual" {{ $cow->current_status == 'Dijual' ? 'selected' : '' }}>Dijual — keluar dari pemantauan</option>
                    <option value="Mati" {{ $cow->current_status == 'Mati' ? 'selected' : '' }}>Mati — keluar dari pemantauan</option>
                    <option value="Dipotong" {{ $cow->current_status == 'Dipotong' ? 'selected' : '' }}>Dipotong — keluar dari pemantauan</option>
                </select>
                <p class="form-hint">Status keluar menghentikan pemantauan tanpa menghapus sapi, riwayat IB, atau data klaim.</p>
            </div>

            <div class="flex-row" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--border);">
                <a href="{{ route('cows.show', $cow->id) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Pembaruan</button>
            </div>
        </form>
    </div>

</div>
@endsection
