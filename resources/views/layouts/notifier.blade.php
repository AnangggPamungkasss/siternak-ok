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
                window.dispatchEvent(new CustomEvent('siternak:reminders', { detail: reminders }));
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
