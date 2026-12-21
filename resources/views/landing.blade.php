@php
    use App\Models\LandingPageSetting;

    $title = $landing?->title ?? LandingPageSetting::DEFAULT_TITLE;
    $description = $landing?->description ?? LandingPageSetting::DEFAULT_DESCRIPTION;
    $banners = ($landing ?? new LandingPageSetting())->banners();
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8f7f1">
    <meta name="description" content="{{ $description }}">
    <title>SiTernak-OK | {{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Public+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=3">
    <script src="{{ asset('js/landing-carousel.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="site-frame header-inner">
            <a class="site-brand" href="{{ route('home') }}">
                <span class="brand-symbol" aria-hidden="true">S<span>.</span></span>
                <span>
                    <strong>SiTernak-OK</strong>
                    <small>Disnakbun Provinsi Gorontalo</small>
                </span>
            </a>

            <nav class="site-nav" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" aria-current="page">Beranda</a>
                <a href="#layanan">Layanan</a>
                <a href="#ringkasan">Ringkasan Data</a>
            </nav>

            <a class="site-button button-outline header-login" href="{{ route('login') }}">Masuk Petugas <span aria-hidden="true">↗</span></a>
        </div>
    </header>

    <main id="konten">
        <div class="site-frame intro">
            @if($landing?->announcement)
                <aside class="notice" aria-label="Pengumuman">
                    <strong>Pengumuman</strong>
                    <span>{{ $landing->announcement }}</span>
                </aside>
            @endif

            <section class="hero" aria-labelledby="judul-beranda" data-carousel>
                <div class="hero-images">
                    @foreach($banners as $banner)
                        <img @class(['hero-image', 'is-active' => $loop->first, 'is-panoramic' => !$loop->first && !$banner['custom_url']]) src="{{ $banner['url'] }}"
                            alt="{{ $banner['alt'] }}" fetchpriority="{{ $loop->first ? 'high' : 'low' }}"
                            @if(!$loop->first) aria-hidden="true" decoding="async" @endif>
                    @endforeach
                </div>
                <div class="hero-copy">
                    <h1 id="judul-beranda">{{ $title }}</h1>
                    <p>{{ $description }}</p>
                    <div class="hero-actions">
                        <a class="site-button button-primary" href="{{ route('dashboard') }}">Buka Dashboard <span aria-hidden="true">→</span></a>
                        <a class="text-link" href="#cek-sapi">Cek status sapi</a>
                        <a class="text-link" href="#layanan">Lihat layanan <span aria-hidden="true">↓</span></a>
                    </div>
                </div>
                <div class="hero-controls" role="group" aria-label="Kontrol slide banner" hidden>
                    <div class="slide-indicators">
                        @foreach($banners as $banner)
                            <button type="button" class="slide-dot" data-slide="{{ $loop->index }}" aria-label="Buka slide {{ $loop->iteration }}"
                                @if($loop->first) aria-current="true" @endif></button>
                        @endforeach
                    </div>
                    <div class="slide-actions">
                        <button type="button" class="slide-button" data-direction="-1" aria-label="Slide sebelumnya">‹</button>
                        <button type="button" class="slide-button" data-direction="1" aria-label="Slide berikutnya">›</button>
                        <button type="button" class="slide-button slide-toggle" data-toggle aria-label="Jeda putar otomatis">Jeda</button>
                    </div>
                </div>
                <span class="screen-reader" data-slide-status aria-live="polite"></span>
            </section>
        </div>

        <section class="site-frame cow-lookup" id="cek-sapi" aria-labelledby="lookup-title">
            <div>
                <h2 id="lookup-title">Cek status sapi</h2>
                <p>Masukkan NIK ternak lengkap sesuai kartu sapi.</p>
            </div>
            <form action="{{ route('cows.public-status') }}#cek-sapi" method="POST">
                @csrf
                <label for="public-cow-nik">NIK ternak</label>
                <div>
                    <input id="public-cow-nik" name="cow_nik" maxlength="80" required autocomplete="off" placeholder="NIK pada kartu sapi">
                    <button class="site-button button-primary" type="submit">Cek status</button>
                </div>
                @if(isset($status))
                    <p role="status">{{ $status }}</p>
                @endif
            </form>
        </section>

        <section id="ringkasan" class="site-frame" aria-labelledby="judul-ringkasan">
            <div class="summary">
                <h2 id="judul-ringkasan">Ringkasan pemantauan</h2>
                <dl>
                    <div><dt>Sapi betina</dt><dd>{{ number_format($totalCows, 0, ',', '.') }}</dd></div>
                    <div><dt>Rekam inseminasi buatan</dt><dd>{{ number_format($totalIb, 0, ',', '.') }}</dd></div>
                    <div><dt>Pedet tercatat</dt><dd>{{ number_format($totalCalves, 0, ',', '.') }}</dd></div>
                </dl>
            </div>
        </section>

        <section id="layanan" class="site-frame services" aria-labelledby="judul-layanan">
            <h2 id="judul-layanan">Layanan publik</h2>
            <div class="service-list">
                <a class="service" href="{{ route('reports.index') }}">
                    <span><strong>Rekap laporan</strong><span class="service-description">Lihat rekap kegiatan inseminasi, kebuntingan, dan kelahiran.</span></span>
                    <span class="service-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="service" href="{{ route('calves.index') }}">
                    <span><strong>Data pedet</strong><span class="service-description">Telusuri kelahiran dan data anak sapi.</span></span>
                    <span class="service-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="service" href="{{ route('reports.inseminators') }}">
                    <span><strong>Kinerja inseminator</strong><span class="service-description">Lihat capaian pelayanan inseminasi buatan.</span></span>
                    <span class="service-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="site-frame footer-inner">
            <div>
                <strong>SiTernak-OK</strong>
                <p>Dinas Peternakan dan Perkebunan Provinsi Gorontalo</p>
            </div>
            <a class="text-link" href="{{ route('login') }}">Akses petugas <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
