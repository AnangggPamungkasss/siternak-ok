@extends('layouts.app')

@section('title', 'Pengaturan Landing Page')

@section('content')
<div class="stack">
    <header class="page-header">
        <div>
            <h1 class="page-header-title">Pengaturan Landing Page</h1>
            <p class="page-header-sub">Perubahan tampil di beranda publik setelah disimpan.</p>
        </div>
        <a href="{{ route('home', ['preview' => 1]) }}" class="btn btn-secondary">Lihat beranda publik</a>
    </header>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('settings.landing.update') }}" method="POST" enctype="multipart/form-data" class="stack">
        @csrf
        @method('PUT')

        <div class="landing-settings-grid">
            <section class="card card-pad stack" aria-labelledby="landing-copy-heading">
                <h2 id="landing-copy-heading" class="landing-section-title">Konten beranda</h2>
                <div class="form-group">
                    <label for="landing-heading" class="form-label">Judul</label>
                    <input id="landing-heading" name="title" class="form-control" maxlength="120" required value="{{ old('title', $settings->title ?? \App\Models\LandingPageSetting::DEFAULT_TITLE) }}">
                </div>
                <div class="form-group">
                    <label for="landing-description" class="form-label">Deskripsi</label>
                    <textarea id="landing-description" name="description" class="form-textarea" maxlength="500" rows="4" required>{{ old('description', $settings->description ?? \App\Models\LandingPageSetting::DEFAULT_DESCRIPTION) }}</textarea>
                </div>
                <div class="form-group">
                    <label for="landing-announcement" class="form-label">Pengumuman (opsional)</label>
                    <textarea id="landing-announcement" name="announcement" class="form-textarea" maxlength="250" rows="3">{{ old('announcement', $settings->announcement) }}</textarea>
                </div>
            </section>

            <section class="card card-pad stack" aria-labelledby="landing-banner-heading">
                <h2 id="landing-banner-heading" class="landing-section-title">Gambar banner</h2>
                @foreach($settings->banners() as $slot => $banner)
                    @php
                        $imageName = $slot === 1 ? 'hero_image' : "slides[$slot][image]";
                        $altName = $slot === 1 ? 'hero_alt' : "slides[$slot][alt]";
                        $removeName = $slot === 1 ? 'remove_image' : "slides[$slot][remove]";
                        $altKey = $slot === 1 ? 'hero_alt' : "slides.$slot.alt";
                        $removeKey = $slot === 1 ? 'remove_image' : "slides.$slot.remove";
                    @endphp
                    <details class="landing-slide-setting" data-banner-slot @if($loop->first) open @endif>
                        <summary>Slide {{ $slot }}</summary>
                        <div class="stack">
                            <div class="landing-banner-preview">
                                <img data-preview src="{{ $banner['url'] }}" data-saved-url="{{ $banner['url'] }}"
                                    data-default-url="{{ $banner['default_url'] }}" alt="Pratinjau gambar slide {{ $slot }}">
                            </div>
                            <div class="form-group">
                                <label for="landing-image-{{ $slot }}" class="form-label">Unggah gambar</label>
                                <input id="landing-image-{{ $slot }}" name="{{ $imageName }}" type="file" class="form-control"
                                    data-image accept="image/jpeg,image/png,image/webp" aria-describedby="landing-banner-help">
                            </div>
                            <div class="form-group">
                                <label for="landing-alt-{{ $slot }}" class="form-label">Deskripsi gambar (opsional)</label>
                                <input id="landing-alt-{{ $slot }}" name="{{ $altName }}" class="form-control" maxlength="160"
                                    value="{{ old($altKey, $banner['custom_alt']) }}">
                            </div>
                            @if($banner['custom_url'])
                                <label class="flex-row">
                                    <input name="{{ $removeName }}" type="checkbox" value="1" data-remove @checked(old($removeKey))>
                                    Gunakan kembali foto bawaan
                                </label>
                            @endif
                        </div>
                    </details>
                @endforeach
                <p id="landing-banner-help" class="text-xs text-muted">JPG, PNG, atau WebP. Maksimal 2 MB dan 4000 × 4000 piksel per gambar.</p>
            </section>
        </div>

        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
    </form>
</div>

<script>
    document.querySelectorAll('[data-banner-slot]').forEach(slot => {
        const input = slot.querySelector('[data-image]');
        const remove = slot.querySelector('[data-remove]');
        const preview = slot.querySelector('[data-preview]');
        let objectUrl;

        function updatePreview() {
            if (objectUrl) URL.revokeObjectURL(objectUrl);

            input.disabled = Boolean(remove?.checked);
            const file = input.disabled ? null : input.files[0];
            objectUrl = file ? URL.createObjectURL(file) : null;
            preview.src = input.disabled ? preview.dataset.defaultUrl : (objectUrl ?? preview.dataset.savedUrl);
        }

        input.addEventListener('change', updatePreview);
        remove?.addEventListener('change', updatePreview);
        updatePreview();
    });
</script>
@endsection
