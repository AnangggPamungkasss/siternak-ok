#!/usr/bin/env bash
# Inventaris Ubuntu. Tidak membaca isi .env, kunci, atau konfigurasi situs.
set -uo pipefail
export LC_ALL=C
if (( EUID != 0 )); then
    echo "Jalankan sebagai root agar hasil lengkap." >&2
    exit 1
fi
source /etc/os-release
echo "OS: $PRETTY_NAME | $(uname -m) | CPU: $(nproc)"
free -h
df -hT -x tmpfs -x devtmpfs -x squashfs
echo "Mount tambahan di direktori data:"
findmnt -rn -o TARGET,FSTYPE | grep -E '^/(home|var|opt|usr|srv|mnt|data|backup)(/| )' || :
echo "Paket terpasang:"
dpkg-query -W -f='${db:Status-Abbrev} ${Package} ${Version}\n' |
    awk '$1=="ii" && $2~/^(mysql-server|mariadb-server|nginx|openlitespeed|lsphp[0-9]+|php[0-9.]+-fpm|redis-server|supervisor|postfix|dovecot-core|pdns-server|docker.io|docker-ce|rsync)$/'
if [[ -r /usr/local/CyberCP/version.txt ]]; then
    echo "CyberPanel: $(head -c 80 /usr/local/CyberCP/version.txt)"
fi
echo "Layanan aktif:"
systemctl list-units --type=service --state=running --no-legend --plain --no-pager | awk '{print $1}' | sort
echo "Port TCP dan proses (tanpa alamat IP):"
ss -H -lntp | awk '{port=$4; sub(/^.*:/,"",port); split($0,p,"\""); print port,p[2]}' | sort -nu
echo "Ukuran per direktori, tidak melintasi filesystem lain:"
for path in /home /home/backup /var/www /var/lib/mysql /var/lib/redis /var/lib/docker /var/vmail /usr/local/lsws /usr/local/CyberCP /etc/nginx /etc/letsencrypt /etc/supervisor /var/spool/cron /opt /srv; do
    if [[ -d "$path" ]]; then
        nice -n 19 du -shx -- "$path" || echo "Periksa $path secara manual"
    fi
done
echo "Pemeriksaan selesai."
