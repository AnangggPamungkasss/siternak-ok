# Catatan migrasi VPS Sumopod Tencent

## Posisi terkini — 16 Desember 2026, 18.46 WITA

**Hanya VPS BARU. Jangan mengakses atau mengubah VPS LAMA.** Instalasi panel-migrasi aktif. Dua percobaan kloning CyberPanel dari Gitee gagal. Menunggu sudo untuk sumber-panel.sh prepare. Jangan memulai instalasi kedua.

SSH 2288 aktif pada IPv4 dan IPv6. PermitRootLogin no, MaxAuthTries 3, LoginGraceTime 30, X11Forwarding no. AuthenticationMethods publickey, PasswordAuthentication no, timer migrasi-kunci-rollback inactive. Fail2Ban lolos uji konfigurasi, jail sshd aktif dan mencatat satu blokir. UFW aktif sesudah reboot, deny incoming, allow outgoing, hanya TCP 2288 diizinkan untuk IPv4 dan IPv6. Aturan provider belum dikonfirmasi. Firewall dalam transisi, periksa ulang setelah instalasi. VPS LAMA masih dianggap melayani produksi.

## Bukti dan batas verifikasi

- Kedua VPS memakai Ubuntu 24.04.4 LTS, KVM x86_64, BIOS, ext4, disk 60 GB dan 2 vCPU. VPS BARU terakhir memiliki 36 GB kosong.
- VPS LAMA menjalankan CyberPanel 2.4 build 8, OpenLiteSpeed 1.9.0 pada port 80/443, LS PHP 8.1–8.5, MariaDB 10.11.18, Redis, PowerDNS, email, FTP, Docker, K3s, nghttpx dan layanan FastAPI SSH. Perintah nginx tidak ditemukan di host. Audit juga cron dan layanan systemd khusus saat pemulihan.
- Pengguna menyebut 11 website. Inventaris menunjukkan 12 direktori domain, 12 database aplikasi dan satu virtual host API tambahan. Konfirmasi cakupan sebelum pengalihan.
- SSH publik dari VPS LAMA ke VPS BARU berhasil sebagai ubuntu dengan sudo tanpa prompt. Koneksi privat gagal. Pertahankan jalur transfer ini sampai tersedia pengganti yang sudah diuji. Perubahan kata sandi yang sempat terpapar belum dikonfirmasi.
- Salinan awal via rsync berada di `/root/migrasi-vps/` pada VPS BARU. Folder `home/` berisi sekitar 13 GB dan 261.432 file. Akun ubuntu dan lighthouse dikecualikan. Transfer memakai UID/GID numerik. Periksa pemilik, khususnya reizamv, sebelum pemulihan. Hasil pembandingan checksum rsync seluruh file belum diterima.
- Di `migrasi-vps-TkXxKIir/` dalam direktori tersebut, checksum `database.sql.gz` dan `konfigurasi.tar.gz` cocok. Arsip dapat dibaca. Belum ada uji restore. Dump mencakup database sistem. Arsip memuat /etc, konfigurasi OpenLiteSpeed, CyberPanel dan cron. Pulihkan secara selektif agar akses SSH, jaringan dan kredensial panel baru tetap berfungsi.
- GOWA memakai Docker Compose di `/root/gowa` pada VPS LAMA. Salinan `root/gowa/` di VPS BARU memuat storages dan statics. Arsip `backup-gowa/gowa.tar.gz` lolos gzip -t. Uji pemuatan image dan konsistensi sesi masih tertunda.
- K3s/Zeabur memiliki satu node Ready dan satu NotReady serta beberapa pod gagal. Kebutuhan Zeabur dan datastore aktif belum dikonfirmasi. Belum ada bukti backup lengkap datastore dan token K3s.

## Hasil audit keamanan VPS LAMA

- Hanya root memiliki UID 0. Sandi root terkunci dan SSH root dilarang. reizamv memakai UID 1003, GID 1004, shell sh dan sudo penuh dengan sandi. ubuntu punya sudo tanpa sandi. Jangan salin aturan sudo lama.
- SSH lama menggunakan 2288, mengizinkan sandi dan kunci. StrictModes aktif. Direktori .ssh reizamv bermode 775 dan authorized_keys 664. Gunakan 700 dan 600 untuk kunci yang diverifikasi pemiliknya di tujuan.
- Fail2Ban enabled tetapi failed. Penyebab belum diketahui. SSHGuard, firewalld, AppArmor dan unattended-upgrades aktif. MariaDB dan Redis pada loopback. ModSecurity global off.
- Zona public mengizinkan antara lain TCP 7080, 8090, 3001 dan 8888 tanpa pembatasan sumber. Akses dari internet belum dikonfirmasi. Tinjau aturan provider dan publikasi Docker. Jangan salin firewall lama utuh.

## Urutan berikutnya

1. Pantau panel-migrasi.service dan periksa hasil instalasi. Log serta kredensial di /root/panel-migrasi hanya untuk root. Jangan salin ke chat. Cek versi, layanan, SSH, Fail2Ban, firewall provider dan firewalld. Aturan sementara nft inet migrasi_panel tidak persisten. Jangan reboot atau menghapus aturan sementara sebelum firewall permanen diverifikasi.
2. Simulasi rsync sebelumnya berhasil. Tunda sinkronisasi aktual yang memerlukan akses dari sumber sesuai arahan pengguna. Jangan ubah server lama. Cabut kunci tujuan hanya setelah migrasi selesai.
   Cadangan SSH sebelum penyesuaian panel di /root/pra-panel.uWsiXofj.
3. Pasang CyberPanel setelah tahap keamanan. Periksa ulang SSH dan firewall sesudah instalasi. Pulihkan akun, aplikasi, database dan konfigurasi layanan secara selektif. Uji situs sebelum perubahan DNS.
4. Periksa kuota transfer, jadwalkan penghentian penulisan, sinkronkan perubahan terakhir dan buat dump database final. Hindari dua instance GOWA atau penjadwal aktif bersamaan. Verifikasi layanan, alihkan DNS dan pertahankan server lama untuk pemulihan.

## Riwayat

- 2026-12-16 WITA — Inventaris kedua VPS, koneksi SSH publik, transfer awal dan pemeriksaan arsip di tujuan telah dilaporkan pengguna. Belum ada pengalihan produksi yang dikonfirmasi.
- 2026-12-16 15.07 WITA — Prioritas berubah ke audit keamanan VPS LAMA sebelum hardening VPS BARU dan instalasi CyberPanel. Catatan berkelanjutan dibuat atas permintaan pengguna.
- 2026-12-16 15.10 WITA — Audit VPS LAMA diterima. Langkah admin VPS BARU dan diagnosis Fail2Ban lama disarankan. Belum ada bukti eksekusi. Jangan ubah akses ubuntu, port SSH atau firewall sebelum verifikasi.
- 2026-12-16 15.13 WITA — Pengguna mengonfirmasi pembuatan reizamv dan hak sudo di VPS BARU. Uji akses terpisah dan pemeriksaan UFW serta status sandi root disarankan. Hasil belum diterima.
- 2026-12-16 15.15 WITA — Pengguna menetapkan penggantian port 22 dengan 2288 sebagai bagian hardening. Pemeriksaan ssh.socket dan port disarankan. Perubahan belum dijalankan.
- 2026-12-16 15.17 WITA — Akses admin, status sandi root, UFW dan socket terkonfirmasi di VPS BARU. Konfigurasi dua port dan uji akses admin serta rsync disarankan. Belum ada hasil untuk 2288.
- 2026-12-16 15.36 WITA — VPS BARU lolos sshd -t, kedua port LISTEN. Peringatan cp -n tidak menghentikan proses. Pertahankan 22 sampai dua uji eksternal 2288 berhasil.
- 2026-12-16 15.38 WITA — sudo -i dijalankan di VPS LAMA. Kedua uji 2288 ke VPS BARU masih tertunda. Disarankan rsync dari sesi lama dan SSH dengan sudo langsung dari PowerShell baru.
- 2026-12-16 15.41 WITA — VPS LAMA berhasil menjalankan rsync --list-only melalui ubuntu dan sudo whoami melalui reizamv ke VPS BARU pada 2288. Tes TCP lokal berhasil. Autentikasi langsung dari PowerShell disarankan sebelum menutup 22. Belum ada perubahan SSH tambahan.
- 2026-12-16 15.42 WITA — Login langsung dan sudo -i berhasil. Penutupan listener 22, larangan SSH root dan Fail2Ban di VPS BARU disarankan. Hasil belum diterima.
- 2026-12-16 15.44 WITA — Disarankan login sekali via sandi di PowerShell, cek SSH dan batalkan timer hanya setelah sudo berhasil serta konfigurasi final terverifikasi.
- 2026-12-16 15.46 WITA — Hasil SSH 2288 saja dan PermitRootLogin no milik VPS LAMA. Disarankan uji langsung dari PowerShell dan pembatalan timer bersyarat pada VPS BARU.
- 2026-12-16 15.48 WITA — Pemeriksaan hostname mencegah perubahan di VPS LAMA. ssh -G membuktikan HostName lokal mengganti tujuan. Uji SSH langsung dari PowerShell dengan -F none dan verifikasi fingerprint disarankan. Konfigurasi lokal belum diubah.
- 2026-12-16 15.50 WITA — Pengguna berhasil sudo -i di VPS BARU. Disarankan pemeriksaan sesi 2288 dan pembatalan timer hanya bila konfigurasi dan listener sesuai. Belum ada hasil timer atau Fail2Ban.
- 2026-12-16 15.54 WITA — Pemeriksaan di VPS BARU mengonfirmasi dua port, SSH root masih diizinkan dan timer lama tidak aktif. Perubahan SSH dengan timer baru dan aktivasi Fail2Ban disarankan, belum terverifikasi.
- 2026-12-16 15.57 WITA — Pengguna memverifikasi satu port SSH 2288, login SSH root dinonaktifkan, timer inactive, jail sshd aktif dengan satu blokir tercatat. Pembuatan dan uji kunci admin dari Windows disarankan, belum dijalankan.
- 2026-12-16 16.00 WITA — Pengguna membuat dan memasang kunci Ed25519, lalu berhasil masuk ke VPS BARU dengan autentikasi sandi dimatikan di sisi klien. Hostname terkonfirmasi. Disarankan menyelesaikan sudo, memeriksa identitas dan status UFW. Belum ada perubahan autentikasi global.
- 2026-12-16 16.02 WITA — Sudo dari sesi kunci berhasil. UFW terpasang tetapi inactive, firewalld tidak terlihat di paket, jail sshd aktif. Aktivasi UFW sementara disarankan, belum terverifikasi.
- 2026-12-16 16.26 WITA — ufw insert 1 menghasilkan Invalid position setelah timer pertama dibuat. Koreksi dengan allow tanpa nomor dan timer baru disarankan. Belum ada hasil percobaan kedua.
- 2026-12-16 16.27 WITA — Percobaan kedua mencapai akhir skrip. Jail sshd merespons, timer dilaporkan aktif. Tes lokal TCP 2288 berhasil. Belum ada hasil autentikasi ulang dan pembatalan timer.
- 2026-12-16 17.30 WITA — Pengguna mengonfirmasi UFW dan timer v2 inactive, jail sshd merespons tanpa blokir aktif. Aktivasi ulang bertimer dan pengujian dua jalur disarankan. Belum ada hasil v3.
- 2026-12-16 17.32 WITA — Timer v3 tidak dimuat, perintah ufw tidak ditemukan dan Fail2Ban failed pada VPS LAMA. Belum ada bukti perubahan firewall VPS BARU. Disarankan SSH dengan pengecekan hostname dan penghentian timer bersyarat.
- 2026-12-16 17.34 WITA — Konfigurasi SSH Windows dicadangkan di config.bak-20261216-173419. HostName global dibatasi ke alias dan alamat masing-masing VPS. Login alias baru sukses. Timer v3 not-found, Fail2Ban active, UFW ENABLED=yes. sudo tanpa prompt tidak tersedia untuk reizamv. Pemeriksaan runtime oleh pengguna disarankan.
- 2026-12-16 17.36 WITA — SSH alias baru sukses. UFW ENABLED=yes, Fail2Ban aktif, timer v3 inactive. Simulasi APT mengusulkan 269 pembaruan, 27 paket baru, 0 dihapus termasuk pembaruan OpenSSH dan kernel. Skrip dikirim ke akun admin dan lolos bash -n. Verifikasi runtime UFW dan eksekusi pembaruan masih memerlukan sudo pengguna.
- 2026-12-16 17.41 WITA — Tangkapan layar menunjukkan dialog console-setup. Pilihan otomatis disarankan, belum ada konfirmasi penerapan.
- 2026-12-16 17.43 WITA — APT mencatat akhir transaksi, dpkg --audit bersih. SSH baru berhasil, /run/sshd root 0755, ssh.socket, ssh.service dan Fail2Ban aktif. Kernel berjalan 6.8.0-138, target boot 6.8.0-155. Pemeriksaan sudo dan reboot bersyarat disarankan, belum dikonfirmasi.
- 2026-12-16 17.46 WITA — Pengguna mengonfirmasi reboot, SSH, UFW dan jail sshd. Login langsung memverifikasi kernel, AppArmor, Fail2Ban dan empat nilai redirect masih 1. Skrip check sukses, apply belum dijalankan.
- 2026-12-16 17.47 WITA — Pengguna menerapkan redirects. Verifikasi SSH mandiri menunjukkan empat nilai 0 dan rrsync tersedia. Perintah pemasangan kunci terbatas dan dry-run disarankan, belum dijalankan. Akses sandi global belum diubah.
- 2026-12-16 17.51 WITA — Fingerprint kunci publik cocok dengan hasil VPS LAMA. Skrip VPS BARU lolos bash -n dan mode check. Simulasi lokal rrsync di direktori sementara sukses. Otorisasi sudo dan transfer antarserver melalui kunci belum diuji.
- 2026-12-16 17.55 WITA — Pengguna melaporkan simulasi rsync sukses, total ukuran 163.976.314 byte untuk berkas yang akan dikirim. SSH admin publickey berhasil diuji. Skrip ssh-kunci-saja.sh tersedia di VPS BARU, bash -n dan check sukses. Pengaturan aktif terakhir masih mengizinkan login sandi. Apply dan confirm belum dijalankan.
- 2026-12-16 18.11 WITA — Pengguna meminta pekerjaan hanya di VPS BARU. Skrip SSH diperbaiki sebelum eksekusi. Alur apply, confirm dan pemulihan diuji dengan simulasi lokal di direktori sementara. PowerShell interaktif dibuka untuk sudo. Ubuntu 24.04.5, ruang tersedia 35 GB, panel belum terpasang.
- 2026-12-16 18.12 WITA — Proses PowerShell sebelumnya sudah tidak ditemukan. VPS BARU melaporkan Belum diterapkan dan timer inactive. Disarankan memakai PowerShell yang terlihat oleh pengguna dengan dua koneksi SSH berurutan.
- 2026-12-16 18.15 WITA — Konfirmasi pengguna dan uji login kunci baru sukses, timer inactive. Skrip pra-panel.sh dikirim, bash -n serta check sukses. Prepare belum dijalankan. Panel belum dipasang dan tidak ada koneksi ke VPS LAMA.
- 2026-12-16 18.16 WITA — Metadata resmi, versi stable dan v3.0.22 cocok saat dicek dari VPS BARU. Installer mengambil versi dari cyberpanel.net/version.txt. Panel belum terpasang. Jangan menimpa kode atau database panel 3.0 dengan salinan 2.4 secara langsung.
- 2026-12-16 18.18 WITA — Pengguna mengonfirmasi dua checksum OK, konfigurasi efektif SSH sama. Port utama 2288 dan ssh.xml sudah diverifikasi. Skrip instalasi lolos bash -n dan check tanpa sudo. Belum ada perubahan firewall atau instalasi dari skrip tersebut.
- 2026-12-16 18.36 WITA — Pengguna memulai instalasi. Checksum valid, SSH kunci aktif dan unit sementara berjalan. APT dan proses unduh terlihat, panel belum terverifikasi.
- 2026-12-16 18.46 WITA — Cabang v3.0.22 pada GitHub dan Gitee cocok. Salinan uji GitHub dan git fsck sukses. Skrip sumber-panel.sh dikirim dan mode check diuji. Pengalihan sementara satu URL melalui Git root beserta pembersihan otomatis belum dikonfirmasi. Cek panel-sumber-sementara dan log percobaan.
