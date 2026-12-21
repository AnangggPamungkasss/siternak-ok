#!/usr/bin/env bash
set -euo pipefail
[[ $(hostname) == VM-42-60-ubuntu && -d /sys/class/net/eth0 ]] || exit 1
keys=(net.ipv4.conf.{all,default,eth0}.send_redirects net.ipv6.conf.eth0.accept_redirects)
conf=/etc/sysctl.d/99-siternak-redirects.conf
backup=/root/backup-hardening/redirects-before.conf
sysctl "${keys[@]}"
case ${1:-check} in
  check) exit 0 ;;
  apply)
    sudo -v
    sudo test ! -e "$conf"
    sudo install -d -m 700 /root/backup-hardening
    sysctl "${keys[@]}" | sudo tee "$backup" >/dev/null
    printf '%s = 0\n' "${keys[@]}" | sudo tee "$conf" >/dev/null
    if ! sudo sysctl -p "$conf"; then
        sudo mv "$conf" "$backup.failed"
        sudo sysctl -p "$backup"
        exit 1
    fi
    for key in "${keys[@]}"; do
        [[ $(sysctl -n "$key") == 0 ]] || exit 1
    done
    echo "Empat nilai redirect terverifikasi 0."
    ;;
  rollback)
    sudo test -f "$backup"
    sudo mv "$conf" "$backup.disabled"
    sudo sysctl -p "$backup"
    ;;
  *) exit 2 ;;
esac
sysctl net.ipv4.ip_forward net.ipv4.conf.all.rp_filter
systemctl is-active ssh.socket fail2ban
