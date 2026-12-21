#!/usr/bin/env bash
set -euo pipefail
[[ $(hostname) == VM-42-60-ubuntu && $(id -un) == reizamv ]] || exit 1
conf=/etc/ssh/sshd_config.d/00-00-migrasi-kunci.conf
unit=migrasi-kunci-rollback
policy='PubkeyAuthentication yes
AuthenticationMethods publickey
PasswordAuthentication no
KbdInteractiveAuthentication no'

verify() {
    sudo /usr/sbin/sshd -t || return 1
    local actual setting
    actual=$(sudo /usr/sbin/sshd -T) || return 1
    for setting in 'port 2288' 'permitrootlogin no' 'pubkeyauthentication yes' 'authenticationmethods publickey' 'passwordauthentication no' 'kbdinteractiveauthentication no'; do
        grep -Fx "$setting" <<<"$actual" || return 1
    done
    systemctl is-active --quiet ssh.service
}

case ${1:-check} in
  check)
    hostname
    systemctl is-active ssh.service
    if [[ -e $conf ]]; then echo "Berkas sudah ada"; else echo "Belum diterapkan"; fi
    ;;
  apply)
    sudo -v
    sudo test ! -e "$conf" || { echo "Berkas sudah ada. Periksa status awal."; exit 1; }
    sudo /usr/sbin/sshd -t
    sudo systemd-run --unit="$unit" --on-active=30m /bin/sh -ec 'mv "$1" "$1.disabled" && /usr/sbin/sshd -t && systemctl reload ssh.service' sh "$conf"
    systemctl is-active --quiet "$unit.timer"
    if ! printf '%s\n' "$policy" | sudo tee "$conf" >/dev/null ||
       ! verify || ! sudo systemctl reload ssh.service; then
        echo "Validasi gagal. Memulihkan konfigurasi sebelumnya."
        sudo systemctl start "$unit.service"
        exit 1
    fi
    echo "Uji login dari terminal baru dan jalankan confirm dalam 30 menit."
    ;;
  confirm)
    sudo -v
    sudo test -f "$conf"
    verify
    systemctl is-active --quiet "$unit.timer" || { echo "Timer tidak aktif. Cek ulang."; exit 1; }
    sudo systemctl stop "$unit.timer"
    verify
    echo "SSH khusus kunci aktif. Timer pemulihan dihentikan."
    ;;
  *) exit 2 ;;
esac
