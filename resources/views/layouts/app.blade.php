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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">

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

    {{-- Toast Notifikasi Peramban --}}
    <div id="mobile-push-toast" role="status" aria-live="polite" class="toast-float hidden">
        <div class="flex-row" style="align-items: flex-start; gap: 12px;">
            <div class="brand-mark" style="flex-shrink: 0;">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex-between" style="gap: 6px;">
                    <span class="text-xs fw-bold" style="color: #7ee787; text-transform: uppercase;">
                        <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i> Notifikasi Peramban
                    </span>
                    <button type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.hideToast()" aria-label="Tutup notifikasi" class="modal-close" style="color: #9ca3af;">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <p id="mobile-push-toast-title" class="fw-bold text-sm" style="color: #fff; margin-top: 2px;">SiTernak-OK Gorontalo</p>
                <p id="mobile-push-toast-body" class="text-xs" style="color: #d1d5db; margin-top: 4px;"></p>
                <div class="flex-row flex-wrap" style="margin-top: 10px;">
                    <button id="mobile-push-toast-perm-btn" type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.requestPermission()" class="btn btn-warning btn-sm hidden">
                        <i class="fa-solid fa-bell" aria-hidden="true"></i>
                        <span>Izinkan Notifikasi Bar HP</span>
                    </button>
                    <a id="mobile-push-toast-link" href="{{ route('dashboard') }}#reminder-section" class="btn btn-primary btn-sm">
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

    @php
        $isPureInseminator = auth()->check() && auth()->user()->isOperator() && !auth()->user()->isAdmin();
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
                    <a href="{{ route('confirmations.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('confirmations.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-bell" aria-hidden="true"></i>
                            <span>Konfirmasi 3 Tahap</span>
                        </span>
                        @if(($navConfirmationCount ?? 0) > 0)
                            <span class="sidebar-count">{{ $navConfirmationCount }}</span>
                        @endif
                    </a>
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
                    <a href="{{ route('confirmations.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('confirmations.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="fa-solid fa-bell" aria-hidden="true"></i>
                            <span>Konfirmasi</span>
                        </span>
                        @if(($navConfirmationCount ?? 0) > 0)
                            <span class="sidebar-count">{{ $navConfirmationCount }}</span>
                        @endif
                    </a>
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
                        <a href="{{ route('users.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                            <span class="sidebar-link-main">
                                <i class="fa-solid fa-user-gear" aria-hidden="true"></i>
                                <span>Kelola Akun &amp; Role</span>
                            </span>
                        </a>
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
                            <button type="submit" class="btn btn-secondary btn-sm" title="Jalankan sinkronisasi otomatis 3 tahap & batas 3 hari">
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
                                        <span class="text-muted fw-600">Status Peramban:</span>
                                        <span id="browser-perm-badge" class="badge badge-success">Mendeteksi...</span>
                                    </div>
                                    <button id="btn-request-perm" type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.requestPermission()" class="btn btn-warning btn-sm btn-block">
                                        <i class="fa-solid fa-bell"></i>
                                        <span>Aktifkan Izin Notifikasi HP</span>
                                    </button>
                                    <button type="button" onclick="window.SiTernakNotifier && window.SiTernakNotifier.testMobileNotification()" class="btn btn-primary btn-sm btn-block">
                                        <i class="fa-solid fa-paper-plane"></i>
                                        <span>Kirim Notifikasi Uji</span>
                                    </button>
                                </div>

                                <div class="stack-xs">
                                    <div class="flex-between text-xs">
                                        <span class="fw-bold text-muted" style="text-transform: uppercase;">Pengingat Konfirmasi (3 Hari)</span>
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
            const IS_OPERATOR = @json(auth()->user()->isOperator());
            const POLL_URL = @json(route('notifications.poll'));
            const SYNC_CRON_URL = @json(route('notifications.sync-cron'));
            const LOGIN_URL = @json(route('login'));
            const DASHBOARD_REMINDER_URL = @json(route('confirmations.index'));
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const INITIAL_REMAINING_SECONDS = @json(auth()->user()->getRemainingSessionSeconds());
            const SERVER_EXPIRES_AT = @json(auth()->user()->getOperatorExpiresAtTimestamp());
            const MAX_OPERATOR_SECONDS = 8 * 3600;

            let clientDeadlineMs = null;
            if (IS_OPERATOR && INITIAL_REMAINING_SECONDS !== null) {
                const clampedInitialSec = Math.max(0, Math.min(MAX_OPERATOR_SECONDS, Number(INITIAL_REMAINING_SECONDS)));
                const storedServerExp = sessionStorage.getItem('siternak_operator_server_exp');
                const storedDeadlineMs = Number(sessionStorage.getItem('siternak_operator_deadline_ms') || 0);

                if (SERVER_EXPIRES_AT && storedServerExp === String(SERVER_EXPIRES_AT) && storedDeadlineMs > Date.now()) {
                    clientDeadlineMs = storedDeadlineMs;
                } else {
                    clientDeadlineMs = Date.now() + (clampedInitialSec * 1000);
                    if (SERVER_EXPIRES_AT) {
                        sessionStorage.setItem('siternak_operator_server_exp', String(SERVER_EXPIRES_AT));
                    }
                    sessionStorage.setItem('siternak_operator_deadline_ms', String(clientDeadlineMs));
                }
            }

            let latestReminders = [];
            let swRegistration = null;
            let toastTimeout = null;
            let warned15Min = false;

            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js?v=3').then(function(reg) {
                    swRegistration = reg;
                }).catch(function() {});
            }

            function playMobileAlertFeedback() {
                try {
                    if ('vibrate' in navigator) {
                        navigator.vibrate([250, 120, 250, 120, 350]);
                    }
                } catch (e) {}

                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) {
                        const ctx = new AudioCtx();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(880, ctx.currentTime);
                        osc.frequency.setValueAtTime(1174.66, ctx.currentTime + 0.12);
                        gain.gain.setValueAtTime(0.08, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.35);
                    }
                } catch (e) {}
            }

            function showInBrowserToast(title, body, targetUrl) {
                const toastEl = document.getElementById('mobile-push-toast');
                const titleEl = document.getElementById('mobile-push-toast-title');
                const bodyEl = document.getElementById('mobile-push-toast-body');
                const linkEl = document.getElementById('mobile-push-toast-link');
                const permBtnEl = document.getElementById('mobile-push-toast-perm-btn');

                if (!toastEl || !titleEl || !bodyEl) return;

                titleEl.textContent = title;
                bodyEl.textContent = body;
                if (linkEl && targetUrl) {
                    linkEl.setAttribute('href', targetUrl);
                }

                if (permBtnEl) {
                    if ('Notification' in window && Notification.permission !== 'granted') {
                        permBtnEl.classList.remove('hidden');
                    } else {
                        permBtnEl.classList.add('hidden');
                    }
                }

                toastEl.classList.remove('hidden');
                if (toastTimeout) clearTimeout(toastTimeout);
                toastTimeout = setTimeout(function() {
                    toastEl.classList.add('hidden');
                }, 11000);
            }

            function hideToast() {
                const toastEl = document.getElementById('mobile-push-toast');
                if (toastEl) toastEl.classList.add('hidden');
            }

            function sendNativeSystemNotification(title, body, url, tag) {
                if (!('Notification' in window) || Notification.permission !== 'granted') {
                    return;
                }

                const uniqueTag = tag || ('siternak-' + Date.now());
                const notifOptions = {
                    body: body,
                    vibrate: [250, 120, 250, 120, 350],
                    tag: uniqueTag,
                    renotify: true,
                    requireInteraction: false,
                    data: { url: url }
                };

                function fallbackWindowNotification() {
                    try {
                        const n = new Notification(title, { body: body, tag: uniqueTag });
                        n.onclick = function() {
                            window.focus();
                            window.location.href = url;
                        };
                    } catch (err) {}
                }

                if (swRegistration && typeof swRegistration.showNotification === 'function') {
                    swRegistration.showNotification(title, notifOptions).catch(function() {
                        fallbackWindowNotification();
                    });
                    return;
                }

                if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.register('/sw.js?v=3').then(function(reg) {
                        swRegistration = reg;
                        if (reg && typeof reg.showNotification === 'function') {
                            return reg.showNotification(title, notifOptions);
                        }
                        return navigator.serviceWorker.ready.then(function(readyReg) {
                            swRegistration = readyReg;
                            return readyReg.showNotification(title, notifOptions);
                        });
                    }).catch(function() {
                        fallbackWindowNotification();
                    });
                } else {
                    fallbackWindowNotification();
                }
            }

            function dispatchUniversalNotification(title, body, targetUrl, tag) {
                const url = targetUrl || DASHBOARD_REMINDER_URL;
                playMobileAlertFeedback();
                showInBrowserToast(title, body, url);
                sendNativeSystemNotification(title, body, url, tag);
            }

            function updatePermissionUI() {
                const badges = document.querySelectorAll('#browser-perm-badge, [data-browser-perm-badge]');
                const requestBtns = document.querySelectorAll('#btn-request-perm, [data-btn-request-perm], #mobile-push-toast-perm-btn');
                const hasNotifApi = ('Notification' in window);
                const perm = hasNotifApi ? Notification.permission : 'unsupported';

                badges.forEach(function(badge) {
                    if (perm === 'granted') {
                        badge.textContent = 'AKTIF';
                        badge.className = 'badge badge-success';
                    } else if (perm === 'denied') {
                        badge.textContent = 'DIBLOKIR BROWSER';
                        badge.className = 'badge badge-danger';
                    } else {
                        badge.textContent = 'SIAP';
                        badge.className = 'badge badge-info';
                    }
                });

                requestBtns.forEach(function(btn) {
                    if (perm === 'granted') {
                        btn.classList.add('hidden');
                    } else {
                        btn.classList.remove('hidden');
                    }
                });
            }

            function requestBrowserPermissionInteractive(onDone) {
                if (!('Notification' in window)) {
                    if (typeof onDone === 'function') onDone('unsupported');
                    return;
                }

                try {
                    const reqResult = Notification.requestPermission(function(cbPerm) {
                        updatePermissionUI();
                        if (typeof onDone === 'function' && (!reqResult || typeof reqResult.then !== 'function')) {
                            onDone(cbPerm);
                        }
                    });

                    if (reqResult && typeof reqResult.then === 'function') {
                        reqResult.then(function(perm) {
                            updatePermissionUI();
                            if (typeof onDone === 'function') onDone(perm);
                        }).catch(function() {
                            if (typeof onDone === 'function') onDone(Notification.permission);
                        });
                    }
                } catch (e) {
                    if (typeof onDone === 'function') onDone(Notification.permission);
                }
            }

            function buildCurrentTestPayload() {
                if (latestReminders.length > 0) {
                    const first = latestReminders[0];
                    const extra = latestReminders.length > 1 ? ' (+' + (latestReminders.length - 1) + ' sapi lainnya)' : '';
                    return {
                        title: 'Pengingat Lapangan: ' + latestReminders.length + ' Sapi Butuh Konfirmasi',
                        body: first.cow_name + ' (' + first.cow_nik + ') masuk tahap ' + first.milestone_label + ' - Peternak: ' + first.farmer_name + extra,
                        url: first.action_url || DASHBOARD_REMINDER_URL,
                        tag: 'siternak-test-' + Date.now()
                    };
                }
                return {
                    title: 'Notifikasi Peramban Ponsel SiTernak-OK Aktif',
                    body: 'Peramban HP Anda siap menerima pengingat konfirmasi kebuntingan sapi selama sesi kerja 8 jam di lapangan.',
                    url: DASHBOARD_REMINDER_URL,
                    tag: 'siternak-test-' + Date.now()
                };
            }

            function requestPermission() {
                requestBrowserPermissionInteractive(function(permission) {
                    const payload = buildCurrentTestPayload();
                    if (permission === 'denied') {
                        dispatchUniversalNotification(
                            'Izin Notifikasi Sistem Diblokir di Browser',
                            'Ketuk ikon Gembok/Pengaturan di sebelah alamat URL atas browser HP Anda, lalu ubah Izin Notifikasi menjadi Izinkan (Allow).',
                            DASHBOARD_REMINDER_URL,
                            'siternak-perm-denied'
                        );
                    } else {
                        dispatchUniversalNotification(payload.title, payload.body, payload.url, payload.tag);
                    }
                });
            }

            function testMobileNotification() {
                const payload = buildCurrentTestPayload();
                if ('Notification' in window && Notification.permission === 'default') {
                    requestBrowserPermissionInteractive(function(permission) {
                        if (permission === 'denied') {
                            dispatchUniversalNotification(
                                'Izin Notifikasi Sistem Diblokir di Browser',
                                'Ketuk ikon Gembok/Pengaturan di sebelah alamat URL atas browser HP Anda, lalu ubah Izin Notifikasi menjadi Izinkan (Allow).',
                                DASHBOARD_REMINDER_URL,
                                'siternak-perm-denied'
                            );
                        } else {
                            dispatchUniversalNotification(payload.title, payload.body, payload.url, payload.tag);
                        }
                    });
                    return;
                }

                if ('Notification' in window && Notification.permission === 'denied') {
                    dispatchUniversalNotification(
                        'Izin Notifikasi Sistem Diblokir di Browser',
                        'Ketuk ikon Gembok/Pengaturan di sebelah alamat URL atas browser HP Anda, lalu ubah Izin Notifikasi menjadi Izinkan (Allow).',
                        DASHBOARD_REMINDER_URL,
                        'siternak-perm-denied'
                    );
                    return;
                }

                dispatchUniversalNotification(payload.title, payload.body, payload.url, payload.tag);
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
                        'Sesi kerja Inseminator 8 jam telah selesai. Silakan login kembali melalui peramban ponsel Anda.',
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
                            const storedServerExp = sessionStorage.getItem('siternak_operator_server_exp');

                            if (!clientDeadlineMs || String(data.session.expires_at_timestamp) !== storedServerExp || Math.abs(newDeadlineMs - clientDeadlineMs) > 5000) {
                                clientDeadlineMs = newDeadlineMs;
                                sessionStorage.setItem('siternak_operator_server_exp', String(data.session.expires_at_timestamp));
                                sessionStorage.setItem('siternak_operator_deadline_ms', String(clientDeadlineMs));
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

                    const reminderStateKey = 'siternak_reminder_stage_state';
                    let previousReminderStates = {};
                    try {
                        previousReminderStates = JSON.parse(sessionStorage.getItem(reminderStateKey) || '{}') || {};
                    } catch (error) {
                        previousReminderStates = {};
                    }
                    const currentReminderStates = {};
                    const newlyDueReminders = latestReminders.filter(function(item) {
                        const state = String(item.stage) + ':' + (item.is_due ? 'due' : 'upcoming');
                        currentReminderStates[String(item.id)] = state;
                        return item.is_due && previousReminderStates[String(item.id)] !== state;
                    });
                    sessionStorage.setItem(reminderStateKey, JSON.stringify(currentReminderStates));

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
                        sessionStorage.setItem('siternak_last_notified_at', String(Date.now()));
                    }

                    const stageTransitions = newlyDueReminders.filter(function(item) {
                        return !newlyAddedRecord || String(item.id) !== String(newlyAddedRecord.id);
                    });
                    if (stageTransitions.length > 0) {
                        const firstDue = stageTransitions[0];
                        const extraDue = stageTransitions.length > 1 ? ' (+' + (stageTransitions.length - 1) + ' sapi lainnya)' : '';
                        const dueStages = Array.from(new Set(stageTransitions.map(function(item) { return item.stage; })))
                            .sort()
                            .map(function(stage) { return 'Tahap ' + stage; })
                            .join(' & ');
                        dispatchUniversalNotification(
                            dueStages + ' Perlu Tindak Lanjut · SiTernak-OK',
                            firstDue.cow_name + ' (' + firstDue.cow_nik + ') memasuki ' + firstDue.milestone_label + extraDue,
                            firstDue.action_url || DASHBOARD_REMINDER_URL,
                            'siternak-stage-due-' + firstDue.id + '-' + firstDue.stage
                        );
                        sessionStorage.setItem('siternak_last_notified_at', String(Date.now()));
                    }

                    const lastNotifiedAt = Number(sessionStorage.getItem('siternak_last_notified_at') || 0);
                    const nowMs = Date.now();
                    const shouldAutoNotify = forceNotify || data.just_logged_in || (latestReminders.length > 0 && (nowMs - lastNotifiedAt > 30 * 60 * 1000));

                    if (!newlyAddedRecord && stageTransitions.length === 0 && shouldAutoNotify && latestReminders.length > 0) {
                        sessionStorage.setItem('siternak_last_notified_at', String(nowMs));
                        const first = latestReminders[0];
                        const extra = latestReminders.length > 1 ? ' (+' + (latestReminders.length - 1) + ' sapi lainnya)' : '';
                        dispatchUniversalNotification(
                            'SiTernak-OK: ' + latestReminders.length + ' Sapi Butuh Konfirmasi',
                            first.cow_name + ' (' + first.cow_nik + ') memasuki jadwal ' + first.milestone_label + ' (Batas 3 Hari)' + extra,
                            first.action_url || DASHBOARD_REMINDER_URL,
                            'siternak-auto-reminder'
                        );
                    } else if (data.just_logged_in && IS_OPERATOR) {
                        dispatchUniversalNotification(
                            'Sesi Lapangan 8 Jam Aktif',
                            'Notifikasi peramban ponsel siap mengirimkan pengingat konfirmasi kebuntingan sapi selama Anda bertugas di lapangan.',
                            DASHBOARD_REMINDER_URL,
                            'siternak-login-welcome'
                        );
                    }
                })
                .catch(function() {});
            }

            function syncCronAndNotify() {
                function runSyncFetch() {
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
                        const payload = buildCurrentTestPayload();
                        dispatchUniversalNotification(payload.title, payload.body, payload.url, payload.tag);
                    })
                    .catch(function() {
                        const payload = buildCurrentTestPayload();
                        dispatchUniversalNotification(payload.title, payload.body, payload.url, payload.tag);
                    });
                }

                if ('Notification' in window && Notification.permission === 'default') {
                    requestBrowserPermissionInteractive(function() {
                        runSyncFetch();
                    });
                } else {
                    runSyncFetch();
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
                if (IS_OPERATOR) {
                    tickOperatorCountdown();
                }
                updatePermissionUI();
                pollServerNotifications(false);

                if ('Notification' in window && Notification.permission === 'default') {
                    const askOnFirstTap = function() {
                        document.removeEventListener('click', askOnFirstTap);
                        if (Notification.permission === 'default') {
                            requestBrowserPermissionInteractive(function(perm) {
                                if (perm === 'granted') {
                                    const payload = buildCurrentTestPayload();
                                    sendNativeSystemNotification(payload.title, payload.body, payload.url, payload.tag);
                                }
                            });
                        }
                    };
                    document.addEventListener('click', askOnFirstTap, { once: true });
                }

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
