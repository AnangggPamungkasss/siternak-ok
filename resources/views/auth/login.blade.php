@php
    $allowedRoles = ['admin_provinsi', 'admin_kabupaten', 'inseminator'];
    $initialRole = old('login_role', request()->query('role', 'admin_provinsi'));
    if (!in_array($initialRole, $allowedRoles, true)) {
        $initialRole = 'admin_provinsi';
    }
@endphp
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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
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

        <div class="card card-pad stack"
             x-data="{
                 role: '{{ $initialRole }}',
                 showPassword: false,
                 isSubmitting: false,
                 portals: {
                     admin_provinsi: {
                         fullTitle: 'Role 1 · Admin Provinsi',
                         desc: 'Akses seluruh Provinsi Gorontalo, Master Wilayah, Manajemen Akun & Distribusi Straw.',
                         placeholder: 'admin@siternak.go.id',
                         btnLabel: 'Masuk sebagai Admin Provinsi',
                         btnClass: 'btn-primary',
                         bannerClass: 'is-primary',
                         icon: 'fa-building-shield',
                         quickAccounts: [
                             { label: 'Admin Provinsi Gorontalo', email: 'admin@siternak.go.id', password: 'password' }
                         ]
                     },
                     admin_kabupaten: {
                         fullTitle: 'Role 2 · Admin Kabupaten/Kota (Recorder Dinas)',
                         desc: 'Data otomatis terfilter sesuai Kabupaten/Kota akun & dapat input IB susulan.',
                         placeholder: 'admin.gorontalo@siternak.go.id',
                         btnLabel: 'Masuk sebagai Admin Kab/Kota',
                         btnClass: 'btn-info',
                         bannerClass: 'is-info',
                         icon: 'fa-landmark',
                         quickAccounts: [
                             { label: 'Admin Kab. Gorontalo', email: 'admin.gorontalo@siternak.go.id', password: 'password' },
                             { label: 'Admin Kota Gorontalo', email: 'admin.kotagorontalo@siternak.go.id', password: 'password' },
                             { label: 'Admin Kab. Boalemo', email: 'admin.boalemo@siternak.go.id', password: 'password' }
                         ]
                     },
                     inseminator: {
                         fullTitle: 'Role 3 · Inseminator (Mobile-First)',
                         desc: 'Input laporan IB lintas kabupaten, konfirmasi 3 tahap & riwayat pribadi (sesi kerja 8 jam).',
                         placeholder: 'operator@siternak.go.id',
                         btnLabel: 'Masuk sebagai Inseminator',
                         btnClass: 'btn-auth-warning',
                         bannerClass: 'is-warning',
                         icon: 'fa-syringe',
                         quickAccounts: [
                             { label: 'Budi (Inseminator)', email: 'operator@siternak.go.id', password: 'password' },
                             { label: 'M. Taufik (Inseminator)', email: 'operator2@siternak.go.id', password: 'password' },
                             { label: 'HASMAN ALI (Boalemo)', email: 'hasman.ali@siternak.go.id', password: 'password' },
                             { label: 'YUDI PRASETYO (Boalemo)', email: 'yudi.prasetyo@siternak.go.id', password: 'password' }
                         ]
                     }
                 },
                 get activePortal() {
                     return this.portals[this.role] || this.portals.admin_provinsi;
                 },
                 quickLogin(account) {
                     if (this.isSubmitting) return;
                     this.isSubmitting = true;
                     this.$refs.emailInput.value = account.email;
                     this.$refs.passwordInput.value = account.password;
                     this.$nextTick(() => this.$refs.loginForm.submit());
                 }
             }">

            {{-- 3 Tempat Pilihan Login Role --}}
            <div class="stack-xs">
                <div class="auth-role-tabs" role="tablist" aria-label="Pilih Pintu Login Role">
                    <button type="button"
                            role="tab"
                            :aria-selected="role === 'admin_provinsi'"
                            @click="role = 'admin_provinsi'"
                            class="auth-role-tab"
                            :class="{ 'is-active-primary': role === 'admin_provinsi' }">
                        <span class="auth-role-tab-kicker">
                            <i class="fa-solid fa-building-shield" aria-hidden="true"></i>
                            <span>Role 1</span>
                        </span>
                        <span class="auth-role-tab-title">Admin Provinsi</span>
                        <span class="auth-role-tab-sub">Prov. Gorontalo</span>
                    </button>

                    <button type="button"
                            role="tab"
                            :aria-selected="role === 'admin_kabupaten'"
                            @click="role = 'admin_kabupaten'"
                            class="auth-role-tab"
                            :class="{ 'is-active-info': role === 'admin_kabupaten' }">
                        <span class="auth-role-tab-kicker">
                            <i class="fa-solid fa-landmark" aria-hidden="true"></i>
                            <span>Role 2</span>
                        </span>
                        <span class="auth-role-tab-title">Admin Kab/Kota</span>
                        <span class="auth-role-tab-sub">Recorder Dinas</span>
                    </button>

                    <button type="button"
                            role="tab"
                            :aria-selected="role === 'inseminator'"
                            @click="role = 'inseminator'"
                            class="auth-role-tab"
                            :class="{ 'is-active-warning': role === 'inseminator' }">
                        <span class="auth-role-tab-kicker">
                            <i class="fa-solid fa-syringe" aria-hidden="true"></i>
                            <span>Role 3</span>
                        </span>
                        <span class="auth-role-tab-title">Inseminator</span>
                        <span class="auth-role-tab-sub">Mobile-First</span>
                    </button>
                </div>

                <div class="auth-role-banner" :class="activePortal.bannerClass">
                    <i class="fa-solid" :class="activePortal.icon" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold" x-text="activePortal.fullTitle"></div>
                        <div class="text-xs" style="opacity: 0.9;" x-text="activePortal.desc"></div>
                    </div>
                </div>
            </div>

            @if(session('error'))
            <div role="alert" class="alert alert-danger">
                <div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ session('error') }}</div>
            </div>
            @endif

            @if(session('success'))
            <div role="status" class="alert alert-success">
                <div><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</div>
            </div>
            @endif

            @if($errors->any())
            <div role="alert" class="alert alert-danger">
                <div class="stack-xs">
                    @foreach($errors->all() as $error)
                        <div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $error }}</div>
                    @endforeach
                </div>
            </div>
            @endif

            <form x-ref="loginForm" action="{{ route('login') }}" method="POST" class="stack-sm" @submit="if (isSubmitting) { $event.preventDefault(); } else { isSubmitting = true; }">
                @csrf
                <input type="hidden" name="login_role" :value="role">

                <div>
                    <label for="email" class="form-label">Email Akun</label>
                    <div class="input-icon-wrap">
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <input type="email"
                               x-ref="emailInput"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email"
                               :placeholder="activePortal.placeholder"
                               class="form-control">
                    </div>
                </div>

                <div>
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="input-icon-wrap input-password-wrap">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input :type="showPassword ? 'text' : 'password'"
                               x-ref="passwordInput"
                               id="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="form-control">
                        <button type="button"
                                class="password-toggle-btn"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                            <i class="fa-solid" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                        </button>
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

                <button type="submit" class="btn btn-lg btn-block" :class="activePortal.btnClass" :disabled="isSubmitting">
                    <i class="fa-solid" :class="isSubmitting ? 'fa-spinner fa-spin' : 'fa-right-to-bracket'" aria-hidden="true"></i>
                    <span x-text="isSubmitting ? 'Memproses login...' : activePortal.btnLabel">Masuk Aplikasi</span>
                </button>
            </form>

            {{-- [SEMENTARA - MODE PENGEMBANGAN] Tombol Login Cepat per Role (hapus saat sistem sudah fix) --}}
            <div class="dev-quick-box">
                <div class="dev-quick-header">
                    <span><i class="fa-solid fa-bolt text-warning" aria-hidden="true"></i> Login Cepat (Dev)</span>
                    <span>1 Klik Langsung Masuk</span>
                </div>
                <div class="dev-quick-list" :class="{ 'is-single': activePortal.quickAccounts.length === 1 }">
                    <template x-for="acc in activePortal.quickAccounts" :key="acc.email">
                        <button type="button" @click="quickLogin(acc)" class="dev-quick-btn" :disabled="isSubmitting">
                            <span class="min-w-0">
                                <span class="dev-quick-btn-name" x-text="acc.label"></span>
                                <span class="dev-quick-btn-email" x-text="acc.email"></span>
                            </span>
                            <i class="fa-solid fa-arrow-right-to-bracket text-muted" aria-hidden="true"></i>
                        </button>
                    </template>
                </div>
            </div>
            {{-- [/SEMENTARA - MODE PENGEMBANGAN] --}}

            <a href="{{ route('home') }}" class="btn btn-secondary btn-block">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Halaman Utama (Mode Publik)</span>
            </a>

        </div>

    </main>

    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
