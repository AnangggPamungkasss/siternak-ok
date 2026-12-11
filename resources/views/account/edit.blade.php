@extends('layouts.app')

@section('title', 'Kelola Akun')

@section('content')
<div class="container-narrow stack">
    <div class="card card-pad stack">
        <div style="border-bottom: 1px solid var(--border); padding-bottom: 12px;">
            <h1 class="page-header-title">
                <i class="fa-solid fa-user-gear text-primary" aria-hidden="true"></i>
                <span>Kelola Akun</span>
            </h1>
            <p class="page-header-sub">Perbarui kata sandi untuk menjaga keamanan akun Anda.</p>
        </div>

        <div class="grid-2">
            <div>
                <div class="form-label">Nama pengguna</div>
                <div class="form-control" aria-readonly="true">{{ $user->name }}</div>
            </div>
            <div>
                <div class="form-label">Email akun</div>
                <div class="form-control" aria-readonly="true">{{ $user->email }}</div>
            </div>
        </div>

        <form action="{{ route('account.update') }}" method="POST" class="stack-sm" autocomplete="off">
            @csrf
            @method('PUT')

            <div>
                <label for="account-password" class="form-label">Kata Sandi Baru</label>
                <input id="account-password" type="password" name="password" minlength="6" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" aria-describedby="password-help password-error">
                <small id="password-help" class="text-muted">Kosongkan jika tidak ingin mengganti kata sandi. Minimal 6 karakter.</small>
                @error('password')
                    <div id="password-error" class="text-danger text-sm" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="account-password-confirmation" class="form-label">Konfirmasi Kata Sandi Baru</label>
                <input id="account-password-confirmation" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" class="form-control">
            </div>

            <div class="flex-row" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--border);">
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span>Perbarui</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
