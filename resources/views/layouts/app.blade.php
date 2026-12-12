<!DOCTYPE html>
<html lang="id" x-data="{ theme: localStorage.getItem('theme') || 'light' }" :class="{ 'dark': theme === 'dark' }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#157347">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SiTernak-OK">
    <link rel="manifest" href="/manifest.json">
    <title>@yield('title', 'Dashboard') - SiTernak-OK (Dinas Peternakan & Perkebunan Prov. Gorontalo)</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=6">

    <script>
        (function() {
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
</head>
<body x-data="{ sidebarOpen: false, notifDropdownOpen: false }"
      @keydown.escape.window="sidebarOpen = false; notifDropdownOpen = false">

    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    {{-- Toast notifikasi konfirmasi hanya untuk petugas. --}}
    @if(auth()->check() && auth()->user()->canOperate())
    <div id="mobile-push-toast" role="status" aria-live="polite" class="toast-float hidden">
        <div class="flex-row" style="align-items: flex-start; gap: 12px;">
            <div class="brand-mark" style="flex-shrink: 0;">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex-between" style="gap: 6px;">
                    <span class="text-xs fw-bold" style="color: #7ee787; text-transform: uppercase;">
                        <i class="fa-solid fa-bell" aria-hidden="true"></i> Notifikasi SiTernak-OK
                    </span>
                    <button type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.hideToast()" aria-label="Tutup notifikasi" class="modal-close" style="color: #9ca3af;">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <p id="mobile-push-toast-title" class="fw-bold text-sm" style="color: #fff; margin-top: 2px;">SiTernak-OK Gorontalo</p>
                <p id="mobile-push-toast-body" class="text-xs" style="color: #d1d5db; margin-top: 4px;"></p>
                <div id="mobile-push-toast-channel" class="notif-channel-pill hidden"></div>
                <div class="flex-row flex-wrap" style="margin-top: 10px;">
                    <button id="mobile-push-toast-perm-btn" type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.requestPermission()" class="btn btn-warning btn-sm hidden">
                        <i class="fa-solid fa-bell" aria-hidden="true"></i>
                        <span>Aktifkan Notifikasi Browser/OS</span>
                    </button>
                    <a id="mobile-push-toast-link" href="{{ route('confirmations.index') }}" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                        <span>Buka &amp; Konfirmasi</span>
                    </a>
                    <button type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.hideToast()" class="btn btn-secondary btn-sm">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    @php
        $isPureInseminator = auth()->check() && auth()->user()->isOperator() && !auth()->user()->isAdmin();
        $canAccessConfirmations = auth()->check() && auth()->user()->canOperate();
    @endphp

    <div class="app-shell">
        {{-- Backdrop Mobile Sidebar --}}
        <div class="sidebar-backdrop" :class="{ 'is-open': sidebarOpen }" @click="sidebarOpen = false" aria-hidden="true"></div>

        {{-- NAVBAR KIRI TETAP (MENGIKUTI SCROLL KE BAWAH) --}}
        <aside class="app-sidebar" :class="{ 'is-open': sidebarOpen }" aria-label="Navigasi Utama">
            <div class="sidebar-brand">
                <a href="{{ route('home') }}" class="sidebar-brand-link" @click="sidebarOpen = false">
                    <div class="brand-mark">
                        <i class="fa-solid fa-cow" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="brand-title">SiTernak<span>-OK</span></div>
                        <div class="brand-sub">Disnakbun Prov. Gorontalo</div>
                    </div>
                </a>
                <button type="button" class="sidebar-close-btn" @click="sidebarOpen = false" aria-label="Tutup menu">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                @if($isPureInseminator)
                    <div class="sidebar-section-label">Menu Inseminator</div>
                    <a href="{{ route('dashboard') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-syringe" aria-hidden="true"></i>
                            <span>Input &amp; Riwayat IB</span>
                        </span>
                    </a>
                    @if($canAccessConfirmations)
                        <a href="{{ route('confirmations.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('confirmations.*') ? 'is-active' : '' }}">
                            <span class="sidebar-link-main">
                                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                                <span>Konfirmasi 3 Tahap</span>
                            </span>
                            @if(($navConfirmationCount ?? 0) > 0)
                                <span class="sidebar-count">{{ $navConfirmationCount }}</span>
                            @endif
                        </a>
                    @endif
                    <a href="{{ route('pregnancies.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('pregnancies.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                            <span>Data Kebuntingan</span>
                        </span>
                    </a>
                    <a href="{{ route('calves.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('calves.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-baby-carriage" aria-hidden="true"></i>
                            <span>Pedet &amp; Kelahiran</span>
                        </span>
                    </a>
                    <a href="{{ route('straws.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('straws.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-vial" aria-hidden="true"></i>
                            <span>Straw Pejantan</span>
                        </span>
                    </a>
                @else
                    <div class="sidebar-section-label">Menu Utama</div>
                    <a href="{{ route('home') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('home') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-house" aria-hidden="true"></i>
                            <span>Utama</span>
                        </span>
                    </a>
                    <a href="{{ route('dashboard') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                            <span>Dashboard</span>
                        </span>
                    </a>
                    @if($canAccessConfirmations)
                        <a href="{{ route('confirmations.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('confirmations.*') ? 'is-active' : '' }}">
                            <span class="sidebar-link-main">
                                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                                <span>Konfirmasi</span>
                            </span>
                            @if(($navConfirmationCount ?? 0) > 0)
                                <span class="sidebar-count">{{ $navConfirmationCount }}</span>
                            @endif
                        </a>
                    @endif
                    <a href="{{ route('cows.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('cows.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-cow" aria-hidden="true"></i>
                            <span>Sapi IB</span>
                        </span>
                    </a>
                    <a href="{{ route('pregnancies.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('pregnancies.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                            <span>Kebuntingan</span>
                        </span>
                    </a>
                    <a href="{{ route('calves.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('calves.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-baby-carriage" aria-hidden="true"></i>
                            <span>Pedet &amp; Lahir</span>
                        </span>
                    </a>
                    <a href="{{ route('reports.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('reports.index') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                            <span>Rekap Laporan</span>
                        </span>
                    </a>
                    <a href="{{ route('reports.inseminators') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('reports.inseminators') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                            <span>Inseminator</span>
                        </span>
                    </a>

                    @if(auth()->check() && auth()->user()->isAdmin())
                        <div class="sidebar-section-label">Data Master</div>
                        <a href="{{ route('farmers.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('farmers.*') ? 'is-active' : '' }}">
                            <span class="sidebar-link-main">
                                <i class="fa-solid fa-users" aria-hidden="true"></i>
                                <span>Pemilik Sapi</span>
                            </span>
                        </a>
                        <a href="{{ route('straws.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('straws.*') ? 'is-active' : '' }}">
                            <span class="sidebar-link-main">
                                <i class="fa-solid fa-vial" aria-hidden="true"></i>
                                <span>Master Straw</span>
                            </span>
                        </a>
                        @if(auth()->user()->isAdminProvinsi())
                            <a href="{{ route('regions.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('regions.*') ? 'is-active' : '' }}">
                                <span class="sidebar-link-main">
                                    <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                                    <span>Wilayah Administratif</span>
                                </span>
                            </a>
                        @endif
                        @can('manage-users')
                            <a href="{{ route('users.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                                <span class="sidebar-link-main">
                                    <i class="fa-solid fa-user-gear" aria-hidden="true"></i>
                                    <span>Kelola Akun &amp; Role</span>
                                </span>
                            </a>
                        @endcan
                        @if(auth()->user()->isAdminProvinsi())
                            <div class="sidebar-section-label">Pengaturan</div>
                            <a href="{{ route('settings.landing.edit') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('settings.landing.*') ? 'is-active' : '' }}">
                                <span class="sidebar-link-main">
                                    <i class="fa-solid fa-image" aria-hidden="true"></i>
                                    <span>Landing Page</span>
                                </span>
                            </a>
                        @endif
                    @else
                        <div class="sidebar-section-label">Referensi</div>
                        <a href="{{ route('farmers.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('farmers.*') ? 'is-active' : '' }}">
                            <span class="sidebar-link-main">
                                <i class="fa-solid fa-users" aria-hidden="true"></i>
                                <span>Pemilik Sapi</span>
                            </span>
                        </a>
                    @endif
                @endif
            </nav>

            <div class="sidebar-footer">
                @if(auth()->check() && !auth()->user()->isGuest())
                    <div class="sidebar-user-box">
                        <div class="sidebar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                        <div class="sidebar-user-meta">
                            <div class="sidebar-user-name" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</div>
                            <div class="sidebar-user-role">{{ auth()->user()->getRoleBadgeText() }}</div>
                        </div>
                    </div>
                    <a href="{{ route('account.edit') }}" @click="sidebarOpen = false" class="btn btn-secondary btn-sm btn-block {{ request()->routeIs('account.*') ? 'is-active' : '' }}" style="margin-bottom: 8px;">
                        <i class="fa-solid fa-user-gear" aria-hidden="true"></i>
                        <span>Kelola Akun</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm btn-block">
                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                            <span>Keluar Akun</span>
                        </button>
                    </form>
                @else
                    <div class="text-xs text-muted">Akses Publik (Read-Only)</div>
                    <a href="{{ route('login') }}" class="btn btn-primary btn-sm btn-block">
                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                        <span>Masuk Akun</span>
                    </a>
                @endif
            </div>
        </aside>

        {{-- AREA KONTEN UTAMA --}}
        <div class="app-main-wrap">
            <header class="app-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" @click="sidebarOpen = true" aria-label="Buka menu navigasi">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                        <span>Menu</span>
                    </button>
                    <span class="topbar-title-dot" aria-hidden="true"></span>
                    <span class="topbar-title">@yield('title', 'Pemantauan Kebuntingan Sapi')</span>
                </div>

                <div class="topbar-actions">
                    @if(auth()->check() && auth()->user()->canOperate())
                        @if(auth()->user()->isOperator())
                            <div class="session-chip" title="Batas waktu login Inseminator maksimal 8 jam">
                                <i class="fa-solid fa-stopwatch" aria-hidden="true"></i>
                                <span>Sesi:</span>
                                <span data-operator-countdown class="font-mono fw-bold">{{ auth()->user()->getFormattedRemainingSession() }}</span>
                            </div>
                        @endif

                        <form action="{{ route('pregnancy.trigger-cron') }}" method="POST" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm" title="Jalankan sinkronisasi kontrol 90/180/270 hari & masa tenggang 7 hari">
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                <span>Sinkron 3 Tahap</span>
                            </button>
                        </form>

                        <a href="{{ route('cows.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>{{ auth()->user()->isAdmin() ? 'Input IB Susulan' : 'Input Laporan IB' }}</span>
                        </a>
                    @endif

                    @if(auth()->check() && !auth()->user()->isGuest())
                        <div style="position: relative;" @click.away="notifDropdownOpen = false">
                            <button @click="notifDropdownOpen = !notifDropdownOpen" :aria-expanded="notifDropdownOpen.toString()" type="button"
                                class="icon-btn" aria-label="Notifikasi Peramban Ponsel dan Status Sesi" title="Notifikasi & Pengingat">
                                <i class="fa-solid fa-bell text-warning" aria-hidden="true"></i>
                                <span id="header-notif-badge" class="notif-badge hidden">0</span>
                            </button>

                            <div x-show="notifDropdownOpen" x-cloak class="notif-dropdown stack-sm">
                                <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                                    <div class="flex-row">
                                        <span class="badge badge-warning"><i class="fa-solid fa-mobile-screen-button"></i></span>
                                        <div>
                                            <div class="fw-bold text-sm">Notifikasi Peramban</div>
                                            <div class="text-xs text-muted">Pengingat Konfirmasi Lapangan</div>
                                        </div>
                                    </div>
                                    <button @click="notifDropdownOpen = false" type="button" aria-label="Tutup panel notifikasi" class="modal-close">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                </div>

                                @if(auth()->user()->isOperator())
                                    <div class="sub-box stack-xs" style="background: var(--primary-soft); border-color: var(--primary-border);">
                                        <div class="flex-between text-xs">
                                            <span class="fw-bold text-primary"><i class="fa-solid fa-clock"></i> Sesi Inseminator (8 Jam)</span>
                                            <span data-operator-countdown class="code-chip">{{ auth()->user()->getFormattedRemainingSession() }}</span>
                                        </div>
                                        <div class="progress-track">
                                            <div id="operator-session-progress" class="progress-fill" style="width: 100%;"></div>
                                        </div>
                                        <div class="flex-between text-xs text-muted">
                                            <span>Login: <strong id="operator-login-time">-</strong></span>
                                            <span>Berakhir: <strong id="operator-expire-time">-</strong></span>
                                        </div>
                                    </div>
                                @endif

                                <div class="sub-box stack-xs">
                                    <div class="flex-between text-xs">
                                        <span class="text-muted fw-600">Peramban:</span>
                                        <strong data-browser-name class="text-primary">Mendeteksi...</strong>
                                    </div>
                                    <div class="flex-between text-xs">
                                        <span class="text-muted fw-600">Status Notifikasi:</span>
                                        <span id="browser-perm-badge" data-browser-perm-badge class="badge badge-info">Mendeteksi...</span>
                                    </div>
                                    <p data-browser-perm-hint class="text-xs text-muted" style="line-height: 1.4;">
                                        Klik tombol di bawah agar pop-up notifikasi tampil di Chrome, Firefox, Opera, Edge, Safari, &amp; HP.
                                    </p>
                                    <button id="btn-request-perm" data-btn-request-perm type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.requestPermission()" class="btn btn-warning btn-sm btn-block">
                                        <i class="fa-solid fa-bell"></i>
                                        <span>Aktifkan Izin Notifikasi Browser</span>
                                    </button>
                                    <button type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.testMobileNotification()" class="btn btn-primary btn-sm btn-block">
                                        <i class="fa-solid fa-paper-plane"></i>
                                        <span>Kirim Notifikasi Uji</span>
                                    </button>
                                </div>

                                <div class="stack-xs">
                                    <div class="flex-between text-xs">
                                        <span class="fw-bold text-muted" style="text-transform: uppercase;">Pengingat Kontrol (90/180/270 Hari)</span>
                                        <span id="dropdown-reminder-count" class="fw-bold text-primary tabular-nums">0 Sapi</span>
                                    </div>
                                    <div id="dropdown-reminder-list" class="stack-xs" style="max-height: 210px; overflow-y: auto;">
                                        <p class="text-xs text-muted text-center" style="padding: 10px 0;">Memuat data pengingat...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <button @click="theme = (theme === 'light' ? 'dark' : 'light'); localStorage.setItem('theme', theme)" type="button"
                        class="icon-btn" aria-label="Ganti Mode Terang atau Gelap" title="Ganti Mode Terang / Gelap">
                        <i class="fa-solid" :class="theme === 'dark' ? 'fa-sun text-warning' : 'fa-moon'" aria-hidden="true"></i>
                    </button>
                </div>
            </header>

            <main id="main-content" class="app-content stack">
                @if(!auth()->check() || auth()->user()->isGuest())
                    <div class="alert alert-info">
                        <div class="alert-body">
                            <i class="fa-solid fa-eye" style="margin-top: 2px;" aria-hidden="true"></i>
                            <span>Anda mengakses dalam <strong>Mode Lihat Publik (Read-Only)</strong>. Untuk menambah atau mengonfirmasi data, silakan masuk ke akun Pengelola.</span>
                        </div>
                        <a href="{{ route('login') }}" class="btn btn-info btn-sm">Masuk Akun</a>
                    </div>
                @endif

                @if(session('success'))
                    <div role="status" class="alert alert-success">
                        <div class="alert-body">
                            <i class="fa-solid fa-circle-check" style="margin-top: 2px;" aria-hidden="true"></i>
                            <div>
                                <div class="fw-bold">Berhasil disimpan</div>
                                <div>{{ session('success') }}</div>
                            </div>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div role="alert" class="alert alert-danger">
                        <div class="alert-body">
                            <i class="fa-solid fa-triangle-exclamation" style="margin-top: 2px;" aria-hidden="true"></i>
                            <div>
                                <div class="fw-bold">Perhatian</div>
                                <div>{{ session('error') }}</div>
                            </div>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="app-footer">
                <div class="app-footer-inner">
                    <span>&copy; {{ date('Y') }} Dinas Peternakan dan Perkebunan Provinsi Gorontalo &mdash; SiTernak-OK</span>
                    <span class="text-primary fw-600">
                        <i class="fa-solid fa-circle" style="font-size: 8px; margin-right: 4px;" aria-hidden="true"></i> Layanan Aktif
                    </span>
                </div>
            </footer>
        </div>
    </div>

    {{-- Script: Flatpickr + 3-Dot Action Menu Popup (Hover & Click) --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof flatpickr !== 'undefined') {
                flatpickr.localize(flatpickr.l10ns.id);
                flatpickr("input[type=date]", {
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "d F Y",
                    allowInput: true,
                });
            }

            // 3-Dot Action Popover Controller (opens on hover AND/OR click, never clipped by table overflow)
            (function initActionMenus() {
                let activeMenu = null;
                let closeTimer = null;

                function positionPopover(menu) {
                    const trigger = menu.querySelector('.action-trigger');
                    const popover = menu.querySelector('.action-popover');
                    if (!trigger || !popover) return;

                    const rect = trigger.getBoundingClientRect();
                    popover.style.visibility = 'hidden';
                    popover.classList.add('is-open');

                    const popW = popover.offsetWidth || 195;
                    const popH = popover.offsetHeight || 120;
                    const vw = window.innerWidth;
                    const vh = window.innerHeight;

                    // Place to the right of the 3-dot icon, or flip left if insufficient space
                    let left = rect.right + 6;
                    if (left + popW > vw - 10) {
                        left = Math.max(10, rect.left - popW - 6);
                    }

                    // Align near top / slightly above trigger; flip above if near bottom edge
                    let top = rect.top - 4;
                    if (top + popH > vh - 10) {
                        top = Math.max(10, rect.bottom - popH);
                    }

                    popover.style.left = left + 'px';
                    popover.style.top = top + 'px';
                    popover.style.visibility = 'visible';
                }

                function openMenu(menu, pinned) {
                    if (closeTimer) {
                        clearTimeout(closeTimer);
                        closeTimer = null;
                    }
                    if (activeMenu && activeMenu !== menu) {
                        closeMenu(activeMenu);
                    }
                    activeMenu = menu;
                    menu.dataset.pinned = pinned ? '1' : (menu.dataset.pinned || '0');
                    menu.classList.add('is-open');
                    const trigger = menu.querySelector('.action-trigger');
                    if (trigger) trigger.setAttribute('aria-expanded', 'true');
                    positionPopover(menu);
                }

                function closeMenu(menu) {
                    if (!menu) return;
                    menu.classList.remove('is-open');
                    menu.dataset.pinned = '0';
                    const trigger = menu.querySelector('.action-trigger');
                    const popover = menu.querySelector('.action-popover');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                    if (popover) popover.classList.remove('is-open');
                    if (activeMenu === menu) activeMenu = null;
                }

                function scheduleClose(menu) {
                    if (menu.dataset.pinned === '1') return;
                    if (closeTimer) clearTimeout(closeTimer);
                    closeTimer = setTimeout(function() {
                        closeMenu(menu);
                    }, 180);
                }

                document.querySelectorAll('[data-action-menu]').forEach(function(menu) {
                    const trigger = menu.querySelector('.action-trigger');
                    const popover = menu.querySelector('.action-popover');
                    if (!trigger || !popover) return;

                    trigger.addEventListener('mouseenter', function() {
                        openMenu(menu, false);
                    });

                    trigger.addEventListener('mouseleave', function() {
                        scheduleClose(menu);
                    });

                    popover.addEventListener('mouseenter', function() {
                        if (closeTimer) {
                            clearTimeout(closeTimer);
                            closeTimer = null;
                        }
                    });

                    popover.addEventListener('mouseleave', function() {
                        scheduleClose(menu);
                    });

                    trigger.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const isCurrentlyPinnedOpen = menu.classList.contains('is-open') && menu.dataset.pinned === '1';
                        if (isCurrentlyPinnedOpen) {
                            closeMenu(menu);
                        } else {
                            openMenu(menu, true);
                        }
                    });
                });

                document.addEventListener('click', function(e) {
                    if (activeMenu && !activeMenu.contains(e.target)) {
                        closeMenu(activeMenu);
                    }
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && activeMenu) {
                        closeMenu(activeMenu);
                    }
                });

                window.addEventListener('scroll', function() {
                    if (activeMenu) {
                        if (activeMenu.dataset.pinned === '1') {
                            positionPopover(activeMenu);
                        } else {
                            closeMenu(activeMenu);
                        }
                    }
                }, true);
            })();
        });
    </script>

    @if(auth()->check() && !auth()->user()->isGuest())
    <script>
        (function() {
            const CURRENT_USER_ID = @json(auth()->id());
            const IS_OPERATOR = @json(auth()->user()->isOperator());
            const POLL_URL = @json(route('notifications.poll'));
            const STAGE_ACK_BASE_URL = @json(url('/notifications/stage'));
            const SYNC_CRON_URL = @json(route('notifications.sync-cron'));
            const LOGIN_URL = @json(route('login'));
            const DASHBOARD_REMINDER_URL = @json(route('confirmations.index'));
            const NOTIF_ICON_URL = '/icon-siternak.png';
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const INITIAL_REMAINING_SECONDS = @json(auth()->user()->getRemainingSessionSeconds());
            const SERVER_EXPIRES_AT = @json(auth()->user()->getOperatorExpiresAtTimestamp());
            const MAX_OPERATOR_SECONDS = 8 * 3600;
            const STORAGE_PREFIX = 'siternak_u' + String(CURRENT_USER_ID) + '_';
            const IS_SECURE_CONTEXT = Boolean(
                window.isSecureContext ||
                location.protocol === 'https:' ||
                location.hostname === 'localhost' ||
                location.hostname === '127.0.0.1' ||
                location.hostname === '[::1]'
            );

            function detectBrowserName() {
                const ua = navigator.userAgent || '';
                if (ua.indexOf('OPR/') !== -1 || ua.indexOf('Opera') !== -1) return 'Opera';
                if (ua.indexOf('Edg/') !== -1 || ua.indexOf('EdgA/') !== -1 || ua.indexOf('EdgiOS/') !== -1) return 'Microsoft Edge';
                if (ua.indexOf('SamsungBrowser/') !== -1) return 'Samsung Internet';
                if (ua.indexOf('Firefox/') !== -1 || ua.indexOf('FxiOS/') !== -1) return 'Mozilla Firefox';
                if (navigator.brave && typeof navigator.brave.isBrave === 'function') return 'Brave';
                if (ua.indexOf('Chrome/') !== -1 || ua.indexOf('CriOS/') !== -1) return 'Google Chrome';
                if (ua.indexOf('Safari/') !== -1) return 'Safari';
                return 'Peramban Web';
            }
            const BROWSER_NAME = detectBrowserName();

            let clientDeadlineMs = null;
            if (IS_OPERATOR && INITIAL_REMAINING_SECONDS !== null) {
                const clampedInitialSec = Math.max(0, Math.min(MAX_OPERATOR_SECONDS, Number(INITIAL_REMAINING_SECONDS)));
                const storedServerExp = sessionStorage.getItem(STORAGE_PREFIX + 'operator_server_exp');
                const storedDeadlineMs = Number(sessionStorage.getItem(STORAGE_PREFIX + 'operator_deadline_ms') || 0);

                if (SERVER_EXPIRES_AT && storedServerExp === String(SERVER_EXPIRES_AT) && storedDeadlineMs > Date.now()) {
                    clientDeadlineMs = storedDeadlineMs;
                } else {
                    clientDeadlineMs = Date.now() + (clampedInitialSec * 1000);
                    if (SERVER_EXPIRES_AT) {
                        sessionStorage.setItem(STORAGE_PREFIX + 'operator_server_exp', String(SERVER_EXPIRES_AT));
                    }
                    sessionStorage.setItem(STORAGE_PREFIX + 'operator_deadline_ms', String(clientDeadlineMs));
                }
            }

            let latestReminders = [];
            let swRegistration = null;
            let toastTimeout = null;
            let titleFlashTimer = null;
            let originalDocTitle = document.title;
            let warned15Min = false;
            let sharedAudioCtx = null;

            function ensureAudioUnlocked() {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return null;
                    if (!sharedAudioCtx) {
                        sharedAudioCtx = new AudioCtx();
                    }
                    if (sharedAudioCtx.state === 'suspended') {
                        sharedAudioCtx.resume().catch(function() {});
                    }
                    return sharedAudioCtx;
                } catch (e) {
                    return null;
                }
            }

            document.addEventListener('pointerdown', ensureAudioUnlocked, { passive: true });
            document.addEventListener('keydown', ensureAudioUnlocked, { passive: true });

            if ('serviceWorker' in navigator && IS_SECURE_CONTEXT) {
                navigator.serviceWorker.register('/sw.js?v=4').then(function(reg) {
                    swRegistration = reg;
                }).catch(function() {});
            }

            function playMobileAlertFeedback() {
                try {
                    if ('vibrate' in navigator) {
                        navigator.vibrate([220, 100, 220]);
                    }
                } catch (e) {}

                try {
                    const ctx = ensureAudioUnlocked();
                    if (!ctx) return;
                    const startTone = function() {
                        const now = ctx.currentTime;
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(880, now);
                        osc.frequency.setValueAtTime(1174.66, now + 0.12);
                        gain.gain.setValueAtTime(0.08, now);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.36);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.36);
                    };
                    if (ctx.state === 'suspended') {
                        ctx.resume().then(startTone).catch(function() {});
                    } else {
                        startTone();
                    }
                } catch (e) {}
            }

            function flashDocumentTitle(alertTitle) {
                if (titleFlashTimer) {
                    clearInterval(titleFlashTimer);
                    titleFlashTimer = null;
                }
                let tick = 0;
                const prefix = '🔔 ' + (alertTitle || 'Pengingat SiTernak-OK');
                titleFlashTimer = setInterval(function() {
                    document.title = (tick % 2 === 0) ? prefix : originalDocTitle;
                    tick++;
                    if (tick >= 8 || !document.hidden) {
                        clearInterval(titleFlashTimer);
                        titleFlashTimer = null;
                        document.title = originalDocTitle;
                    }
                }, 1100);
            }

            document.addEventListener('visibilitychange', function() {
                if (!document.hidden && titleFlashTimer) {
                    clearInterval(titleFlashTimer);
                    titleFlashTimer = null;
                    document.title = originalDocTitle;
                }
            });

            function showInBrowserToast(title, body, targetUrl, channelLabel) {
                const toastEl = document.getElementById('mobile-push-toast');
                const titleEl = document.getElementById('mobile-push-toast-title');
                const bodyEl = document.getElementById('mobile-push-toast-body');
                const linkEl = document.getElementById('mobile-push-toast-link');
                const permBtnEl = document.getElementById('mobile-push-toast-perm-btn');
                const channelEl = document.getElementById('mobile-push-toast-channel');

                if (!toastEl || !titleEl || !bodyEl) return;

                titleEl.textContent = title;
                bodyEl.textContent = body;
                if (linkEl && targetUrl) {
                    linkEl.setAttribute('href', targetUrl);
                }

                if (channelEl) {
                    if (channelLabel) {
                        channelEl.textContent = channelLabel;
                        channelEl.classList.remove('hidden');
                    } else {
                        channelEl.classList.add('hidden');
                    }
                }

                if (permBtnEl) {
                    if ('Notification' in window && IS_SECURE_CONTEXT && Notification.permission !== 'granted') {
                        permBtnEl.classList.remove('hidden');
                    } else {
                        permBtnEl.classList.add('hidden');
                    }
                }

                toastEl.classList.remove('hidden');
                if (toastTimeout) clearTimeout(toastTimeout);
                toastTimeout = setTimeout(function() {
                    toastEl.classList.add('hidden');
                }, 12000);
            }

            function hideToast() {
                const toastEl = document.getElementById('mobile-push-toast');
                if (toastEl) toastEl.classList.add('hidden');
            }

            function sendNativeSystemNotification(title, body, url, tag, onResult) {
                const report = function(status) {
                    if (typeof onResult === 'function') onResult(status);
                };

                if (!('Notification' in window)) {
                    report('unsupported');
                    return;
                }
                if (!IS_SECURE_CONTEXT) {
                    report('insecure');
                    return;
                }
                if (Notification.permission !== 'granted') {
                    report(Notification.permission);
                    return;
                }

                const uniqueTag = tag || ('siternak-' + Date.now());
                const desktopOptions = {
                    body: body,
                    icon: NOTIF_ICON_URL,
                    tag: uniqueTag
                };

                function fallbackServiceWorkerNotification() {
                    if (!('serviceWorker' in navigator)) {
                        report('failed');
                        return;
                    }

                    const swPromise = navigator.serviceWorker.getRegistration().then(function(existing) {
                        if (!existing) {
                            return navigator.serviceWorker.register('/sw.js?v=4');
                        }
                        return existing;
                    }).then(function() {
                        return navigator.serviceWorker.ready;
                    });

                    swPromise.then(function(readyReg) {
                        swRegistration = readyReg;
                        const swOptions = {
                            body: body,
                            icon: NOTIF_ICON_URL,
                            badge: NOTIF_ICON_URL,
                            tag: uniqueTag,
                            data: { url: url }
                        };
                        if ('vibrate' in navigator) {
                            swOptions.vibrate = [220, 100, 220];
                        }
                        return readyReg.showNotification(title, swOptions).then(function() {
                            report('sent_sw');
                        });
                    }).catch(function() {
                        report('failed');
                    });
                }

                // Desktop Chrome, Firefox, Opera, Edge, Brave, Safari -> panggil new Notification() langsung (sinkron & stabil)
                // Android Chrome / Opera Mobile / Samsung Internet -> otomatis fallback ke ServiceWorker ready.showNotification()
                try {
                    const nativeNotif = new Notification(title, desktopOptions);
                    let errored = false;
                    nativeNotif.onerror = function() {
                        if (errored) return;
                        errored = true;
                        fallbackServiceWorkerNotification();
                    };
                    nativeNotif.onclick = function() {
                        try { window.focus(); } catch (e) {}
                        if (url) window.location.href = url;
                        try { nativeNotif.close(); } catch (e) {}
                    };
                    report('sent_native');
                } catch (err) {
                    fallbackServiceWorkerNotification();
                }
            }

            function dispatchUniversalNotification(title, body, targetUrl, tag) {
                const url = targetUrl || DASHBOARD_REMINDER_URL;
                playMobileAlertFeedback();
                flashDocumentTitle(title);

                const defaultLabel = ('Notification' in window && IS_SECURE_CONTEXT && Notification.permission === 'granted')
                    ? ('Pop-up Sistem ' + BROWSER_NAME + ' + In-App Aktif')
                    : ('Notifikasi Dalam Peramban (' + BROWSER_NAME + ')');

                showInBrowserToast(title, body, url, defaultLabel);

                sendNativeSystemNotification(title, body, url, tag, function(status) {
                    const channelEl = document.getElementById('mobile-push-toast-channel');
                    if (!channelEl) return;
                    if (status === 'sent_native' || status === 'sent_sw') {
                        channelEl.textContent = 'Terkirim ke Pop-up Sistem (' + BROWSER_NAME + ') & In-App';
                    } else if (status === 'denied') {
                        channelEl.textContent = 'In-App Aktif · Pop-up Sistem diblokir di ' + BROWSER_NAME;
                    } else if (status === 'default') {
                        channelEl.textContent = 'In-App Aktif · Klik "Aktifkan Notifikasi Browser/OS" untuk pop-up sistem';
                    } else if (status === 'insecure') {
                        channelEl.textContent = 'In-App Aktif · Buka lewat localhost / HTTPS untuk pop-up OS';
                    }
                });
            }

            function updatePermissionUI() {
                const browserNameEls = document.querySelectorAll('[data-browser-name]');
                const badges = document.querySelectorAll('#browser-perm-badge, [data-browser-perm-badge]');
                const hints = document.querySelectorAll('[data-browser-perm-hint]');
                const requestBtns = document.querySelectorAll('#btn-request-perm, [data-btn-request-perm], #mobile-push-toast-perm-btn');

                browserNameEls.forEach(function(el) {
                    el.textContent = BROWSER_NAME;
                });

                const hasNotifApi = ('Notification' in window);
                const perm = !hasNotifApi
                    ? 'unsupported'
                    : (!IS_SECURE_CONTEXT ? 'insecure' : Notification.permission);

                badges.forEach(function(badge) {
                    if (perm === 'granted') {
                        badge.textContent = 'AKTIF (OS & BROWSER)';
                        badge.className = 'badge badge-success';
                    } else if (perm === 'denied') {
                        badge.textContent = 'DIBLOKIR BROWSER';
                        badge.className = 'badge badge-danger';
                    } else if (perm === 'default') {
                        badge.textContent = 'BELUM DIIZINKAN';
                        badge.className = 'badge badge-warning';
                    } else if (perm === 'insecure') {
                        badge.textContent = 'MODE HTTP (IN-APP)';
                        badge.className = 'badge badge-info';
                    } else {
                        badge.textContent = 'MODE IN-APP';
                        badge.className = 'badge badge-info';
                    }
                });

                hints.forEach(function(hint) {
                    if (perm === 'granted') {
                        hint.innerHTML = 'Izin <strong>' + BROWSER_NAME + '</strong> sudah aktif. Jika pop-up Windows belum muncul, cek <em>Settings &rarr; System &rarr; Notifications</em> (pastikan <strong>' + BROWSER_NAME + '</strong> aktif &amp; Do Not Disturb nonaktif).';
                    } else if (perm === 'denied') {
                        hint.innerHTML = 'Notifikasi diblokir di <strong>' + BROWSER_NAME + '</strong>. Klik ikon <strong>Gembok / Pengaturan</strong> di samping kiri kolom alamat URL &rarr; ubah <strong>Notifications / Notifikasi</strong> menjadi <strong>Allow / Izinkan</strong>, lalu refresh.';
                    } else if (perm === 'insecure') {
                        hint.innerHTML = 'Notifikasi dalam peramban tetap bekerja. Untuk pop-up sistem OS/HP, buka aplikasi melalui <strong>http://127.0.0.1:8000</strong>, <strong>http://localhost:8000</strong>, atau link <strong>HTTPS</strong>.';
                    } else if (perm === 'unsupported') {
                        hint.innerHTML = 'Peramban ini menggunakan <strong>Notifikasi Dalam Peramban (In-App + Suara)</strong> secara otomatis.';
                    } else {
                        hint.innerHTML = 'Klik <strong>Aktifkan Izin Notifikasi Browser</strong> lalu pilih <em>Allow / Izinkan</em> pada pop-up <strong>' + BROWSER_NAME + '</strong>.';
                    }
                });

                requestBtns.forEach(function(btn) {
                    if (perm === 'granted' || perm === 'unsupported' || perm === 'insecure') {
                        btn.classList.add('hidden');
                    } else {
                        btn.classList.remove('hidden');
                    }
                });
            }

            function requestBrowserPermissionInteractive(onDone) {
                let finished = false;
                const finish = function(result) {
                    if (finished) return;
                    finished = true;
                    updatePermissionUI();
                    if (typeof onDone === 'function') onDone(result);
                };

                if (!('Notification' in window)) {
                    finish('unsupported');
                    return;
                }
                if (!IS_SECURE_CONTEXT) {
                    finish('insecure');
                    return;
                }
                if (Notification.permission === 'granted' || Notification.permission === 'denied') {
                    finish(Notification.permission);
                    return;
                }

                try {
                    const reqResult = Notification.requestPermission(function(cbPerm) {
                        finish(cbPerm);
                    });

                    if (reqResult && typeof reqResult.then === 'function') {
                        reqResult.then(function(perm) {
                            finish(perm);
                        }).catch(function() {
                            finish(Notification.permission);
                        });
                    }
                } catch (e) {
                    finish(Notification.permission);
                }
            }

            function buildCurrentTestPayload() {
                if (latestReminders.length > 0) {
                    const first = latestReminders[0];
                    const extra = latestReminders.length > 1 ? ' (+' + (latestReminders.length - 1) + ' sapi lainnya)' : '';
                    return {
                        title: 'Pengingat SiTernak-OK: ' + latestReminders.length + ' Sapi Butuh Konfirmasi',
                        body: first.cow_name + ' (' + first.cow_nik + ') masuk ' + first.milestone_label + ' · Pemilik: ' + first.farmer_name + extra,
                        url: first.action_url || DASHBOARD_REMINDER_URL,
                        tag: 'siternak-test-' + Date.now()
                    };
                }
                return {
                    title: 'Notifikasi ' + BROWSER_NAME + ' SiTernak-OK Aktif',
                    body: 'Peramban ' + BROWSER_NAME + ' Anda siap menerima pengingat konfirmasi kebuntingan sapi 3 tahap.',
                    url: DASHBOARD_REMINDER_URL,
                    tag: 'siternak-test-' + Date.now()
                };
            }

            function handlePermissionOutcome(permission, payload) {
                if (permission === 'denied') {
                    dispatchUniversalNotification(
                        'Izin Notifikasi Diblokir di ' + BROWSER_NAME,
                        'Klik ikon Gembok/Pengaturan di sebelah kiri alamat URL ' + BROWSER_NAME + ', ubah Notifikasi ke Izinkan (Allow), lalu muat ulang halaman.',
                        DASHBOARD_REMINDER_URL,
                        'siternak-perm-denied'
                    );
                } else {
                    dispatchUniversalNotification(payload.title, payload.body, payload.url, payload.tag);
                }
            }

            function requestPermission() {
                ensureAudioUnlocked();
                const payload = buildCurrentTestPayload();
                requestBrowserPermissionInteractive(function(permission) {
                    handlePermissionOutcome(permission, payload);
                });
            }

            function testMobileNotification() {
                ensureAudioUnlocked();
                const payload = buildCurrentTestPayload();
                if ('Notification' in window && IS_SECURE_CONTEXT && Notification.permission === 'default') {
                    requestBrowserPermissionInteractive(function(permission) {
                        handlePermissionOutcome(permission, payload);
                    });
                    return;
                }
                handlePermissionOutcome(('Notification' in window && IS_SECURE_CONTEXT) ? Notification.permission : 'inapp', payload);
            }

            function renderDropdownReminders(reminders) {
                const badgeEl = document.getElementById('header-notif-badge');
                const countEl = document.getElementById('dropdown-reminder-count');
                const listEl = document.getElementById('dropdown-reminder-list');

                if (badgeEl) {
                    if (reminders.length > 0) {
                        badgeEl.textContent = reminders.length;
                        badgeEl.classList.remove('hidden');
                    } else {
                        badgeEl.classList.add('hidden');
                    }
                }

                if (countEl) {
                    countEl.textContent = reminders.length + ' Sapi';
                }

                if (!listEl) return;

                if (reminders.length === 0) {
                    listEl.innerHTML = '<div class="sub-box text-center text-xs text-muted">Belum ada sapi dalam pemantauan Pasca IB atau jadwal konfirmasi saat ini.</div>';
                    return;
                }

                listEl.innerHTML = reminders.map(function(item) {
                    return '<a href="' + (item.action_url || DASHBOARD_REMINDER_URL) + '" class="sub-box" style="display:block;">' +
                        '<div class="flex-between">' +
                            '<span class="font-mono text-xs fw-bold text-primary">' + item.cow_nik + '</span>' +
                            '<span class="badge badge-warning">' + item.milestone_label + '</span>' +
                        '</div>' +
                        '<div class="fw-bold text-sm" style="margin-top:4px;">' + item.cow_name + ' (' + item.farmer_name + ')</div>' +
                        '<div class="flex-between text-xs text-muted" style="margin-top:2px;">' +
                            '<span>' + item.location + '</span>' +
                            '<span class="text-primary fw-bold">Lihat Tahap</span>' +
                        '</div>' +
                    '</a>';
                }).join('');
            }

            function formatDuration(totalSeconds) {
                const sec = Math.max(0, Math.floor(totalSeconds));
                const h = String(Math.floor(sec / 3600)).padStart(2, '0');
                const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                return h + ':' + m + ':' + s;
            }

            function tickOperatorCountdown() {
                if (!IS_OPERATOR || !clientDeadlineMs) return;

                const remaining = Math.max(0, Math.min(MAX_OPERATOR_SECONDS, Math.floor((clientDeadlineMs - Date.now()) / 1000)));
                const formatted = formatDuration(remaining);

                document.querySelectorAll('[data-operator-countdown]').forEach(function(el) {
                    el.textContent = formatted;
                    if (remaining <= 900) {
                        el.classList.add('text-danger');
                    }
                });

                const progressEl = document.getElementById('operator-session-progress');
                if (progressEl) {
                    const pct = Math.min(100, Math.max(0, (remaining / MAX_OPERATOR_SECONDS) * 100));
                    progressEl.style.width = pct.toFixed(1) + '%';
                }

                if (remaining > 0 && remaining <= 900 && !warned15Min) {
                    warned15Min = true;
                    dispatchUniversalNotification(
                        'Sesi Login 8 Jam Tersisa 15 Menit',
                        'Waktu kerja lapangan Anda akan segera berakhir. Pastikan seluruh konfirmasi IB telah disimpan.',
                        DASHBOARD_REMINDER_URL,
                        'siternak-session-warn'
                    );
                }

                if (remaining <= 0) {
                    dispatchUniversalNotification(
                        'Batas Waktu Login 8 Jam Berakhir',
                        'Sesi kerja Inseminator 8 jam telah selesai. Silakan login kembali melalui peramban Anda.',
                        LOGIN_URL,
                        'siternak-session-expired'
                    );
                    setTimeout(function() {
                        window.location.href = LOGIN_URL;
                    }, 1500);
                }
            }

            function pollServerNotifications(forceNotify) {
                fetch(POLL_URL, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                })
                .then(function(res) {
                    if (res.status === 401) {
                        window.location.href = LOGIN_URL;
                        return null;
                    }
                    return res.json();
                })
                .then(function(data) {
                    if (!data) return;
                    if (!data.authenticated || data.expired) {
                        window.location.href = LOGIN_URL;
                        return;
                    }

                    if (data.session && data.session.is_operator) {
                        if (typeof data.session.remaining_seconds === 'number') {
                            const serverRemSec = Math.max(0, Math.min(MAX_OPERATOR_SECONDS, Number(data.session.remaining_seconds)));
                            const newDeadlineMs = Date.now() + (serverRemSec * 1000);
                            const storedServerExp = sessionStorage.getItem(STORAGE_PREFIX + 'operator_server_exp');

                            if (!clientDeadlineMs || String(data.session.expires_at_timestamp) !== storedServerExp || Math.abs(newDeadlineMs - clientDeadlineMs) > 5000) {
                                clientDeadlineMs = newDeadlineMs;
                                sessionStorage.setItem(STORAGE_PREFIX + 'operator_server_exp', String(data.session.expires_at_timestamp));
                                sessionStorage.setItem(STORAGE_PREFIX + 'operator_deadline_ms', String(clientDeadlineMs));
                            }
                        }
                        const loginTimeEl = document.getElementById('operator-login-time');
                        const expireTimeEl = document.getElementById('operator-expire-time');
                        if (loginTimeEl) loginTimeEl.textContent = data.session.login_at_formatted;
                        if (expireTimeEl) expireTimeEl.textContent = data.session.expires_at_formatted;
                        tickOperatorCountdown();
                    }

                    latestReminders = Array.isArray(data.reminders) ? data.reminders : [];
                    renderDropdownReminders(latestReminders);

                    const notifiedStagesKey = STORAGE_PREFIX + 'notified_pregnancy_stages';
                    let notifiedStages = {};
                    try {
                        notifiedStages = JSON.parse(localStorage.getItem(notifiedStagesKey) || '{}') || {};
                    } catch (error) {
                        notifiedStages = {};
                    }
                    const pendingStageNotifications = Array.isArray(data.pending_stage_notifications)
                        ? data.pending_stage_notifications
                        : [];
                    const pendingStageKeys = new Set(pendingStageNotifications.map(function(item) {
                        return String(item.pregnancy_record_id) + ':' + String(item.stage);
                    }));
                    const newlyDueReminders = latestReminders.filter(function(item) {
                        const key = String(item.id) + ':' + String(item.stage);
                        return item.is_due && !pendingStageKeys.has(key) && !notifiedStages[key];
                    });

                    if (pendingStageNotifications.length > 0) {
                        const firstPending = pendingStageNotifications[0];
                        const payload = firstPending.payload || {};
                        const stageNames = { 1: 'Pasca IB', 2: 'Kebuntingan', 3: 'Melahirkan dan Pedet' };
                        const stageName = stageNames[Number(firstPending.stage)] || 'Pemantauan Kebuntingan';
                        const additional = pendingStageNotifications.length > 1
                            ? ' (+' + (pendingStageNotifications.length - 1) + ' jadwal lainnya)'
                            : '';
                        dispatchUniversalNotification(
                            stageName + ' · Perlu Tindak Lanjut · SiTernak-OK',
                            (payload.body || 'Ada jadwal kontrol kebuntingan yang perlu ditindaklanjuti.') + additional,
                            payload.url || DASHBOARD_REMINDER_URL,
                            'siternak-stage-outbox-' + firstPending.id
                        );

                        pendingStageNotifications.forEach(function(item) {
                            const key = String(item.pregnancy_record_id) + ':' + String(item.stage);
                            notifiedStages[key] = Date.now();
                            fetch(STAGE_ACK_BASE_URL + '/' + encodeURIComponent(item.id) + '/ack', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': CSRF_TOKEN,
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            }).catch(function() {});
                        });
                        localStorage.setItem(notifiedStagesKey, JSON.stringify(notifiedStages));
                    }

                    const newlyAddedRecord = latestReminders.find(function(item) { return item.is_new; });
                    if (newlyAddedRecord) {
                        const targetDate = newlyAddedRecord.target_date && newlyAddedRecord.target_date !== '-'
                            ? (newlyAddedRecord.stage === 1 ? ' Evaluasi awal dijadwalkan ' : ' Jadwal tahap berikutnya: ') + newlyAddedRecord.target_date + '.'
                            : '';
                        dispatchUniversalNotification(
                            'Laporan IB Baru Tersimpan · ' + newlyAddedRecord.milestone_label,
                            newlyAddedRecord.cow_name + ' (' + newlyAddedRecord.cow_nik + ') masuk pemantauan ' + newlyAddedRecord.milestone_label + '.' + targetDate,
                            newlyAddedRecord.action_url || DASHBOARD_REMINDER_URL,
                            'siternak-ib-created-' + newlyAddedRecord.id
                        );
                    }

                    const stageTransitions = newlyDueReminders.filter(function(item) {
                        return !newlyAddedRecord || String(item.id) !== String(newlyAddedRecord.id);
                    });
                    if (stageTransitions.length > 0) {
                        const firstDue = stageTransitions[0];
                        const extraDue = stageTransitions.length > 1 ? ' (+' + (stageTransitions.length - 1) + ' sapi lainnya)' : '';
                        const dueStages = Array.from(new Set(stageTransitions.map(function(item) { return item.milestone_label; })))
                            .join(' & ');
                        dispatchUniversalNotification(
                            dueStages + ' Perlu Tindak Lanjut · SiTernak-OK',
                            firstDue.cow_name + ' (' + firstDue.cow_nik + ') memasuki ' + firstDue.milestone_label + extraDue,
                            firstDue.action_url || DASHBOARD_REMINDER_URL,
                            'siternak-stage-due-' + firstDue.id + '-' + firstDue.stage
                        );
                        stageTransitions.forEach(function(item) {
                            notifiedStages[String(item.id) + ':' + String(item.stage)] = Date.now();
                            if (item.notification_event_id) {
                                fetch(STAGE_ACK_BASE_URL + '/' + encodeURIComponent(item.notification_event_id) + '/ack', {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': CSRF_TOKEN,
                                        'X-Requested-With': 'XMLHttpRequest'
                                    }
                                }).catch(function() {});
                            }
                        });
                        localStorage.setItem(notifiedStagesKey, JSON.stringify(notifiedStages));
                    }

                    if (!newlyAddedRecord && stageTransitions.length === 0 && data.just_logged_in && IS_OPERATOR) {
                        dispatchUniversalNotification(
                            'Sesi Lapangan 8 Jam Aktif',
                            'Notifikasi ' + BROWSER_NAME + ' siap mengirimkan pengingat konfirmasi kebuntingan sapi selama Anda bertugas.',
                            DASHBOARD_REMINDER_URL,
                            'siternak-login-welcome'
                        );
                    }
                })
                .catch(function() {});
            }

            function syncCronAndNotify() {
                ensureAudioUnlocked();

                function sendNowAndSync() {
                    const immediatePayload = buildCurrentTestPayload();
                    dispatchUniversalNotification(immediatePayload.title, immediatePayload.body, immediatePayload.url, immediatePayload.tag);

                    fetch(SYNC_CRON_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(data) {
                        if (data && Array.isArray(data.reminders)) {
                            latestReminders = data.reminders;
                            renderDropdownReminders(latestReminders);
                        }
                    })
                    .catch(function() {});
                }

                // Panggil requestPermission secara SINKRON di dalam event klik (syarat wajib Chrome/Firefox/Safari/Opera)
                if ('Notification' in window && IS_SECURE_CONTEXT && Notification.permission === 'default') {
                    requestBrowserPermissionInteractive(function(permission) {
                        if (permission === 'denied') {
                            handlePermissionOutcome('denied', buildCurrentTestPayload());
                        } else {
                            sendNowAndSync();
                        }
                    });
                } else {
                    sendNowAndSync();
                }
            }

            window.SiTernakNotifier = {
                requestPermission: requestPermission,
                testMobileNotification: testMobileNotification,
                syncCronAndNotify: syncCronAndNotify,
                hideToast: hideToast,
                poll: pollServerNotifications
            };

            if (IS_OPERATOR) {
                tickOperatorCountdown();
            }

            document.addEventListener('DOMContentLoaded', function() {
                originalDocTitle = document.title;
                if (IS_OPERATOR) {
                    tickOperatorCountdown();
                }
                updatePermissionUI();
                pollServerNotifications(false);

                if (IS_OPERATOR) {
                    setInterval(tickOperatorCountdown, 1000);
                }
                setInterval(function() {
                    pollServerNotifications(false);
                }, 60000);
            });
        })();
    </script>
    @endif
</body>
</html>
