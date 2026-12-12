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

    @if($user->isOperator())
        <section class="card card-pad stack-sm" aria-labelledby="account-whatsapp-title">
            <h2 id="account-whatsapp-title" class="card-title">Pengingat WhatsApp</h2>
            @unless(config('services.whatsapp.enabled') && config('services.whatsapp.provider') === 'gatewa')
                <p class="text-sm text-muted">Pengiriman masih menunggu aktivasi Gatewa oleh pengelola.</p>
            @endunless
            <form action="{{ route('account.whatsapp.update') }}" method="POST" class="stack-sm">
                @csrf @method('PUT')
                <div>
                    <label for="account-whatsapp-phone" class="form-label">Nomor WhatsApp</label>
                    <input id="account-whatsapp-phone" name="phone" type="tel" autocomplete="tel" maxlength="32"
                           value="{{ $errors->whatsapp->any() ? old('phone') : $user->phone }}" class="form-control"
                           @if($errors->whatsapp->has('phone')) aria-invalid="true" aria-describedby="account-whatsapp-phone-error" @endif>
                    @error('phone', 'whatsapp')
                        <p id="account-whatsapp-phone-error" class="text-danger text-sm" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <input type="hidden" name="enabled" value="0">
                <label class="flex-row gap-2">
                    <input type="checkbox" name="enabled" value="1" @checked($errors->whatsapp->any() ? old('enabled') : $user->whatsapp_notifications_enabled)>
                    <span>Saya setuju menerima pengingat jadwal kebuntingan melalui WhatsApp.</span>
                </label>
                <button type="submit" class="btn btn-primary">Simpan Pengaturan WhatsApp</button>
            </form>
        </section>
    @endif
</div>
@endsection
