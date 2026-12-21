#!/usr/bin/env bash
set -euo pipefail
[[ $(hostname) == VM-42-60-ubuntu && -d /sys/class/net/eth0 ]] || exit 1
[[ ! -e /usr/local/CyberCP && ! -e /usr/local/lsws ]] || { echo "Periksa instalasi yang sudah ada."; exit 1; }
grep -Fxq 'Port 2288' /etc/ssh/sshd_config
grep -q 'port="2288"' /etc/firewalld/services/ssh.xml
systemctl is-active --quiet ssh.socket
systemctl is-active --quiet fail2ban
download() { curl -4fsSL --retry 2 --max-time 90 --proto '=https' --proto-redir '=https' "$1"; }
version=$(download https://cyberpanel.net/version.txt | python3 -c 'import json,sys; d=json.load(sys.stdin); print(str(d["version"])+"."+str(d["build"]))')
[[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]
echo "CyberPanel stabil $version"
url='https://cyberpanel.sh/?dl&Ubuntu'
if [[ ${1:-check} == check ]]; then
    download "$url" | bash -n
    echo "Pemeriksaan awal selesai"
    exit 0
fi
[[ $1 == install && $EUID == 0 ]] || exit 1
dir=/root/panel-migrasi
[[ ! -e $dir ]] || { echo "Direktori instalasi sudah ada. Periksa status sebelum melanjutkan."; exit 1; }
cd /root/migrasi-vps/migrasi-vps-TkXxKIir
sha256sum -c SHA256SUMS
sshd -t
sshd -T | grep -Fx 'authenticationmethods publickey'
sshd -T | grep -Fx 'permitrootlogin no'
umask 077
mkdir "$dir"
cd "$dir"
download "$url" > cyberpanel.sh
bash -n cyberpanel.sh
grep -q 'CP_ADMIN_PASSWORD_FILE' cyberpanel.sh
openssl rand -hex 20 > admin.pass
printf '%s\n' "$version" > target-version
cat > guard.nft <<'NFT'
table inet migrasi_panel {
  chain masuk {
    type filter hook input priority -10; policy accept;
    iifname "eth0" ct state established,related accept
    iifname "eth0" tcp dport 2288 accept
    iifname "eth0" udp dport { 68, 546 } accept
    iifname "eth0" meta l4proto { tcp, udp } drop
  }
}
NFT
nft -c -f guard.nft
nft -f guard.nft
cat > run.sh <<'RUN'
#!/bin/bash
set -eu
cd /root/panel-migrasi
exec >>install.log 2>&1
export HOME=/root CP_ADMIN_PASSWORD_FILE=/root/panel-migrasi/admin.pass
umask 022
bash ./cyberpanel.sh -v ols -a -p r -b "$(cat target-version)"
test -s /usr/local/CyberCP/version.txt
sshd -t
systemctl is-active --quiet lscpd
systemctl is-active --quiet lshttpd
RUN
systemd-run --unit=panel-migrasi --property=Type=exec --working-directory="$dir" /bin/bash "$dir/run.sh"
echo "Instalasi dimulai. Jangan reboot. Periksa systemctl show panel-migrasi -p ActiveState -p Result -p ExecMainStatus"
