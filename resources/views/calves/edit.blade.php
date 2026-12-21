@extends('layouts.app')

@section('title', 'Edit Data Anak Sapi')

@section('content')
<div class="container-narrow stack">

    <div>
        <a href="{{ route('calves.index') }}" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Batal &amp; Kembali</span>
        </a>
    </div>

    <div class="card card-pad stack">
        <div style="border-bottom: 1px solid var(--border); padding-bottom: 12px;">
            <h1 class="page-header-title">
                <i class="fa-solid fa-pen-to-square text-warning" aria-hidden="true"></i>
                <span>Edit Data Anak Sapi (Pedet)</span>
            </h1>
            <p class="page-header-sub">Perbarui informasi NIK, ras, jenis kelamin, tanggal lahir, dan berat lahir anak sapi.</p>
        </div>

        <form action="{{ route('calves.update', $calf->id) }}" method="POST" class="stack-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="edit-calf-nik" class="form-label">NIK / Kode Anak Sapi <span class="req">*</span></label>
                <input id="edit-calf-nik" type="text" name="calf_nik" value="{{ old('calf_nik', $calf->calf_nik) }}" required class="form-control font-mono tabular-nums">
            </div>

            <div>
                <label for="edit-calf-name" class="form-label">Nama Anak Sapi</label>
                <input id="edit-calf-name" type="text" name="name" value="{{ old('name', $calf->name) }}" class="form-control">
            </div>

            <div>
                <label for="edit-calf-breed" class="form-label">Ras / Rumpun Ternak</label>
                <select id="edit-calf-breed" name="breed" class="form-select">
                    <option value="">-- Pilih Ras --</option>
                    @foreach($breeds as $b)
                        <option value="{{ $b }}" {{ old('breed', $calf->breed) === $b ? 'selected' : '' }}>{{ $b }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid-2">
                <div>
                    <label for="edit-calf-gender" class="form-label">Jenis Kelamin <span class="req">*</span></label>
                    <select id="edit-calf-gender" name="gender" required class="form-select">
                        <option value="Jantan" {{ old('gender', $calf->gender) === 'Jantan' ? 'selected' : '' }}>Jantan</option>
                        <option value="Betina" {{ old('gender', $calf->gender) === 'Betina' ? 'selected' : '' }}>Betina</option>
                    </select>
                </div>

                <div>
                    <label for="edit-calf-birthdate" class="form-label">Tanggal Kelahiran <span class="req">*</span></label>
                    <input id="edit-calf-birthdate" type="date" name="birth_date" value="{{ old('birth_date', $calf->birth_date ? $calf->birth_date->format('Y-m-d') : '') }}" required class="form-control tabular-nums">
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label for="edit-calf-weight" class="form-label">Berat Lahir (kg)</label>
                    <input id="edit-calf-weight" type="number" step="0.1" name="birth_weight" value="{{ old('birth_weight', $calf->birth_weight) }}" placeholder="Contoh: 28.5" class="form-control tabular-nums">
                </div>

                <div>
                    <label for="edit-calf-condition" class="form-label">Status pedet saat lahir</label>
                    <select id="edit-calf-condition" name="condition" class="form-select">
                        <option value="Sehat" {{ old('condition', $calf->condition) === 'Sehat' ? 'selected' : '' }}>Hidup · Sehat</option>
                        <option value="Cacat" {{ old('condition', $calf->condition) === 'Cacat' ? 'selected' : '' }}>Hidup · Cacat</option>
                        @unless($calf->is_promoted)
                            <option value="Mati" {{ old('condition', $calf->condition) === 'Mati' ? 'selected' : '' }}>Mati</option>
                        @endunless
                    </select>
                </div>
            </div>

            <div>
                <label for="edit-calf-notes" class="form-label">Catatan Tambahan</label>
                <textarea id="edit-calf-notes" name="notes" rows="3" class="form-textarea">{{ old('notes', $calf->notes) }}</textarea>
            </div>

            <div class="flex-row" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--border);">
                <a href="{{ route('calves.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
