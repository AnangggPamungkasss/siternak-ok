<!DOCTYPE html>
<html lang="id" x-data="{ theme: localStorage.getItem('theme') || 'light' }" :class="{ 'dark': theme === 'dark' }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#157347">
    <title>Masuk Aplikasi - SiTernak-OK (Sistem Pemantauan Kebuntingan Sapi)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="auth-page">

    <main id="main-content" class="auth-container stack">

        <div class="auth-header">
            <div class="auth-logo">
                <i class="fa-solid fa-cow" aria-hidden="true"></i>
            </div>
            <h1 class="auth-title">SiTernak<span>-OK</span></h1>
            <p class="text-sm text-muted" style="margin-top: 4px;">Sistem Pemantauan Kebuntingan Sapi &amp; Otomasi 3 Tahap</p>
            <p class="text-xs fw-bold text-primary" style="margin-top: 3px;">Dinas Peternakan dan Perkebunan Provinsi Gorontalo</p>
        </div>

        <div class="card card-pad stack">

            @if($errors->any())
            <div role="alert" class="alert alert-danger">
                <div class="stack-xs">
                    @foreach($errors->all() as $error)
                        <div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $error }}</div>
                    @endforeach
                </div>
            </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="stack-sm">
                @csrf
                <div>
                    <label for="email" class="form-label">Email Akun</label>
                    <div class="input-icon-wrap">
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <input type="email" id="email" name="email" value="{{ old('email', 'admin@siternak.go.id') }}" required autocomplete="email"
                            placeholder="nama@siternak.go.id" class="form-control">
                    </div>
                </div>

                <div>
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="input-icon-wrap">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input type="password" id="password" name="password" value="password" required autocomplete="current-password" class="form-control">
                    </div>
                </div>

                <div class="flex-between text-xs" style="padding-top: 4px;">
                    <label for="remember" class="flex-row" style="gap: 6px;">
                        <input type="checkbox" id="remember" name="remember">
                        <span>Ingat Saya</span>
                    </label>

                    <button @click="theme = (theme === 'light' ? 'dark' : 'light'); localStorage.setItem('theme', theme)" type="button" class="btn btn-secondary btn-sm">
                        <i class="fa-solid" :class="theme === 'dark' ? 'fa-sun text-warning' : 'fa-moon'" aria-hidden="true"></i>
                        <span x-text="theme === 'dark' ? 'Mode Terang' : 'Mode Gelap'"></span>
                    </button>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    <span>Masuk Aplikasi</span>
                </button>
            </form>

            <div class="divider-text">3 Role Utama (Contoh Akun Demo)</div>

            <div class="stack-xs">
                <button type="button" onclick="setCredentials('admin@siternak.go.id', 'password')" class="demo-btn">
                    <span class="demo-btn-role text-primary">Role 1 &middot; Admin Provinsi</span>
                    Seluruh Gorontalo, Master Wilayah &amp; Distribusi Straw
                </button>

                <button type="button" onclick="setCredentials('admin.gorontalo@siternak.go.id', 'password')" class="demo-btn">
                    <span class="demo-btn-role text-info">Role 2 &middot; Admin Kabupaten/Kota (Recorder Dinas)</span>
                    1 Pintu Login &middot; Data otomatis terfilter sesuai Kabupaten/Kota akun
                </button>

                <button type="button" onclick="setCredentials('operator@siternak.go.id', 'password')" class="demo-btn">
                    <span class="demo-btn-role text-warning">Role 3 &middot; Inseminator (Mobile-First)</span>
                    Input laporan IB ringan lintas kabupaten &amp; riwayat pribadi
                </button>
            </div>

            <p class="text-xs text-muted">
                <i class="fa-solid fa-circle-info text-primary" aria-hidden="true"></i>
                Admin Kab/Kota lainnya cukup login di pintu yang sama dengan email daerahnya (contoh: <code class="font-mono">admin.kotagorontalo@siternak.go.id</code> atau <code class="font-mono">admin.boalemo@siternak.go.id</code>, sandi <code class="font-mono">password</code>).
            </p>

            <a href="{{ route('home') }}" class="btn btn-secondary btn-block">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Halaman Utama (Mode Publik)</span>
            </a>

        </div>

    </main>

    <script>
        function setCredentials(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
        }
    </script>
</body>
</html>
