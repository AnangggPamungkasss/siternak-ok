#!/usr/bin/env bash
set -euo pipefail
[[ $(hostname) == VM-42-60-ubuntu ]] || exit 1
main=/etc/ssh/sshd_config
extra=/etc/ssh/sshd_config.d/00-migrasi-ports.conf
fw=/etc/firewalld/services/ssh.xml
grep -Fxq 'Port 2288' "$extra"
if grep -iqE '^[[:space:]]*Port[[:space:]]' "$main"; then exit 1; fi
[[ -z $(command -v firewall-cmd) && ! -e /usr/local/CyberCP ]] || exit 1
if [[ ${1:-check} == check ]]; then echo 'Prasyarat awal sesuai'; exit 0; fi
[[ $1 == prepare && $EUID == 0 ]] || exit 1
umask 077
cd /root/migrasi-vps/migrasi-vps-TkXxKIir
sha256sum -c SHA256SUMS
sshd -t
ufw status verbose
test ! -e "$fw"
dir=$(mktemp -d /root/pra-panel.XXXXXXXX)
echo "Cadangan di $dir"
cp -a "$main" "$extra" "$dir/"
sshd -T > "$dir/sebelum"
grep -Fx 'authenticationmethods publickey' "$dir/sebelum"
grep -Fx 'permitrootlogin no' "$dir/sebelum"
[[ $(grep '^port ' "$dir/sebelum") == 'port 2288' ]]
install -d -m 755 /etc/firewalld/services
printf '%s\n' '<service><short>SSH</short><port protocol="tcp" port="2288"/></service>' > "$dir/ssh.xml"
install -m 644 "$dir/ssh.xml" "$fw"
restore_ssh() {
    cp -a "$dir/sshd_config" "$main"
    cp -a "$dir/00-migrasi-ports.conf" "$extra"
    echo 'Konfigurasi SSH dikembalikan.'
}
trap restore_ssh EXIT
sed -i '1iPort 2288' "$main"
sed -i '/^Port 2288$/d' "$extra"
sshd -t
sshd -T > "$dir/sesudah"
cmp "$dir/sebelum" "$dir/sesudah"
trap - EXIT
echo 'Port 2288 tercantum di berkas utama. Konfigurasi efektif SSH tetap sama.'
echo 'Definisi layanan SSH firewalld disiapkan. UFW tetap aktif jika sebelumnya aktif.'
