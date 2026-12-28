<!DOCTYPE html>
<html lang="id">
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

    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=6">

    <script>
        (function() {
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite('resources/js/modules.js')
</head>
<body class="st-module">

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

    <div id="st-navigation" x-ignore data-navigation="{{ json_encode(\App\Support\WorkspaceNavigation::forUser(auth()->user())) }}"></div>
    <div class="module-area">
            <main id="main-content" class="app-content stack">
                @if(!auth()->check() || (auth()->user()->isGuest() && !auth()->user()->hasAnyRole(['kabid', 'kepala_dinas'])))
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

    @include('layouts.notifier')
</body>
</html>
