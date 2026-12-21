#!/usr/bin/env bash
set -euo pipefail
export LC_ALL=C
if [[ $(hostname) != VM-42-60-ubuntu || $(id -un) != reizamv ]]; then
    echo "Hentikan. Gunakan akun reizamv di VPS BARU."
    exit 1
fi
source /etc/os-release
[[ $ID == ubuntu && $VERSION_ID == 24.04 ]] || exit 1

check_access() {
    sudo /usr/sbin/sshd -t
    sudo /usr/sbin/sshd -T | grep -E '^(port|permitrootlogin) '
    ss -lnt 'sport = :2288'
    [[ -n $(ss -H -lnt 'sport = :2288') ]]
    local rules
    rules=$(sudo env LC_ALL=C ufw status verbose)
    printf '%s\n' "$rules"
    if ! grep -q '^Status: active' <<< "$rules" ||
       ! grep -Eq '^2288/tcp[[:space:]]+ALLOW' <<< "$rules"; then
        echo "Periksa UFW dan izin TCP 2288 sebelum melanjutkan."
        return 1
    fi
    sudo fail2ban-client status sshd | grep -E 'Status for|Currently banned'
}

sudo -v
check_access
if [[ ${1:-} == --check ]]; then exit 0; fi
sudo apt-get --error-on=any update
sudo apt-get --with-new-pkgs --no-remove upgrade
check_access
sudo dpkg --audit
if [[ -f /run/reboot-required ]]; then
    echo "Reboot diperlukan. Belum dijalankan."
else
    echo "Tidak ada permintaan reboot."
fi
echo "Pemeriksaan selesai."
