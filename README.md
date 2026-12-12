# 🐄 SiTernak-OK — Sistem Pemantauan Kebuntingan Sapi
### **Dinas Peternakan dan Perkebunan Provinsi Gorontalo**

Aplikasi sistem informasi berbasis web (**Laravel 12 + MySQL + Vanilla CSS + Alpine.js**) untuk **Dinas Peternakan dan Perkebunan Provinsi Gorontalo** guna memantau siklus kebuntingan sapi betina hasil Inseminasi Buatan (IB) dalam **3 tahap otomatis**, mencatat kelahiran anak sapi (*pedet*), mengelola master Identitas Pejantan (Straw 3 kolom), mengelola data administratif wilayah se-Provinsi Gorontalo (6 Kab/Kota, 77 Kecamatan, 722 Desa/Kelurahan), serta menghasilkan **4 laporan resmi PDF & Excel (`.xlsx`)** yang selalu mengikuti filter aktif.

---

## 📌 Daftar Isi
1. [Fitur Utama](#-fitur-utama)
2. [3 Role Utama & 3 Pintu Login](#-3-role-utama--3-pintu-login)
3. [Logika Siklus Kebuntingan 3 Tahap & IB Berulang](#-logika-siklus-kebuntingan-3-tahap--ib-berulang)
4. [Laporan Resmi PDF & Ekspor Excel (.xlsx)](#-laporan-resmi-pdf--ekspor-excel-xlsx)
5. [Notifikasi Lintas Browser & Sesi Kerja 8 Jam](#-notifikasi-lintas-browser--sesi-kerja-8-jam)
6. [Privasi & Keamanan Data](#-privasi--keamanan-data)
7. [Persyaratan Sistem & Panduan Instalasi (MySQL / XAMPP)](#-persyaratan-sistem--panduan-instalasi-mysql--xampp)
8. [Kredensial Akun Login Demo](#-kredensial-akun-login-demo)
9. [Struktur Folder & Arsitektur Kode](#-struktur-folder--arsitektur-kode)
10. [Pengujian Otomatis (PHPUnit)](#-pengujian-otomatis-phpunit)

---

## 🌟 Fitur Utama

1. **Formulasi NIK Sapi & Penamaan Otomatis**:
   - Format NIK Sapi otomatis berbasis kode wilayah Gorontalo: `[Kode_Kecamatan].[Kode_Desa].[Tahun].[Nomor_Urut_4_Digit]` (Contoh: `75.01.042.2004.26.0001`).
   - Jika nama sapi dikosongkan saat pendaftaran, sistem otomatis menamai `"[Nama Pemilik] 1"`, `"[Nama Pemilik] 2"`, dst.
   - Mendukung **1 peternak memiliki banyak sapi** (`one-to-many`), serta menampilkan daftar & jumlah sapi terdaftar milik peternak saat input IB.

2. **Input Fleksibel Lapangan (Peternak Custom, NIK Opsional, Straw Custom, & Tanggal Mundur)**:
   - **Peternak:** Bisa memilih peternak terdaftar atau mengetik manual peternak baru (*custom*). **NIK KTP bersifat opsional** (`nullable`), dilengkapi filter khusus **"Pemilik Tanpa NIK"**.
   - **Identitas Pejantan / Straw (3 Kolom):** `Rumpun/Ras`, `Kode Bull`, dan `Kode Batch` — bisa memilih dari Master Straw (`/straws`) atau input manual (*custom straw*) untuk stok semen beku lapangan.
   - **Input Tanggal Mundur (*Backdate*):** Admin Kab/Kota maupun Inseminator dapat memasukkan tanggal inseminasi lampau; sistem otomatis menyesuaikan tahap kebuntingannya saat itu juga.

3. **Riwayat IB Berulang (`IB ke-1`, `IB ke-2`, `IB ke-3`, dst.)**:
   - Jika suatu pelayanan IB berstatus **Tidak Bunting / Gagal** atau sudah **Melahirkan (Selesai)**, petugas cukup mencatat **IB Lanjutan** langsung pada profil sapi yang sama (`/cows/{id}`) tanpa perlu menginput ulang data peternak maupun induk sapi.

4. **Menu Terpisah & Terstruktur**:
   - **Konfirmasi 3 Tahap (`/confirmations`):** Antrean konfirmasi khusus Hari ke-30, PKB Hari ke-90, dan Bulan ke-9 (terpisah dari Dashboard).
   - **Data Kebuntingan Sapi Aktif (`/pregnancies`):** Daftar khusus sapi bunting aktif dengan hitung umur kebuntingan otomatis (bulan & hari) dari tanggal IB, sebaran rumpun/ras, serta ekspor PDF & Excel.
   - **Data Pedet & Kelahiran (`/calves`):** Daftar anak sapi yang lahir dilengkapi fitur 1-klik **"Tarik ke Sapi Siap IB"** untuk mempromosikan pedet betina menjadi induk baru di tabel `cows`.
   - **Rekap Laporan (`/reports`) & Leaderboard Inseminator (`/inseminators`):** Analisis total IB, bunting aktif, kelahiran, *Conception Rate* (CR %), dan *Calving Rate* (CvR %).

5. **Antarmuka Ringan Vanilla CSS & Mode Gelap/Terang**:
   - Menggunakan **Vanilla CSS** terpusat di `public/css/app.css` (tanpa Tailwind) + **Alpine.js**, pagination kustom (`resources/views/pagination/`), mode Gelap/Terang, dan tampilan khusus *Mobile-First* untuk Inseminator.

---

## 👥 3 Role Utama & 3 Pintu Login

Halaman `/login` menyediakan **3 tab pintu login** dengan validasi kecocokan role di backend (`AuthController`):

| Pintu Login / Role | Nilai Database (`users`) | Cakupan Data & Hak Akses |
| :--- | :--- | :--- |
| **Role 1 · Admin Provinsi** | `role = 'admin'`, `regency_id = NULL` | Super Admin untuk seluruh **6 Kab/Kota se-Gorontalo**. Mengelola Master Wilayah (Kab/Kota, Kec, Desa/Kel), Master Straw Pejantan, Kelola Akun & Role, Peternak, input IB susulan, dan seluruh laporan provinsi. |
| **Role 2 · Admin Kab/Kota (Recorder Dinas)** | `role = 'admin'`, `regency_id != NULL` | Data otomatis terkunci pada kabupaten/kota akunnya. Dapat mencatat IB susulan (*backdate*), mengonfirmasi 3 tahap, mengelola peternak/operator daerahnya, dan mencetak laporan wilayahnya. |
| **Role 3 · Inseminator (Mobile-First)** | `role = 'operator'` | Antarmuka ringan khusus lapangan (`inseminator/dashboard.blade.php`). Bebas mencatat IB **lintas kabupaten**, melihat riwayat sapi yang ia tangani sendiri, mengonfirmasi 3 tahap, dan dibatasi **sesi kerja 8 jam**. |
| **Mode Lihat Publik (Tanpa Login)** | *(Tidak login)* | Akses *Read-Only* untuk pemantauan publik. NIK KTP peternak otomatis disensor demi privasi data warga. |

> *Catatan Pengembangan:* Selama tahap pengembangan, halaman `/login` menyertakan kotak sementara **Login Cepat (Dev)** (1 klik langsung masuk per tab role) yang ditandai komentar `[SEMENTARA - MODE PENGEMBANGAN]` di `resources/views/auth/login.blade.php` untuk dihapus saat rilis produksi.

---

## ⏰ Logika Siklus Kebuntingan 3 Tahap & IB Berulang

Seluruh perhitungan tahap mengacu pada **`insemination_date`** (Tanggal Suntik IB) di model `App\Models\PregnancyRecord`:

```
[Hari 0] Suntik IB (status: 'Pasca IB', ib_ke = 1, 2, ...)
   │
   ├──► [Tahap 1 · Hari ke-30]  Evaluasi Awal Pasca IB
   │      • Konfirmasi YA (atau lewat 3 hari otomatis lanjut)  ──► status: 'Bunting (PKB 90 Hari)'
   │      • Konfirmasi TIDAK / Minta Kawin Ulang               ──► status: 'Gagal/Keguguran' (Siap IB Ulang)
   │
   ├──► [Tahap 2 · Hari ke-90]  Pemeriksaan Kebuntingan (PKB Pasti / 3 Bulan)
   │      • Konfirmasi YA (atau lewat 3 hari otomatis lanjut)  ──► status: 'Siap Melahirkan (245 Hari)'
   │                                                               (tampil di UI: "Bunting Terkonfirmasi")
   │      • Konfirmasi TIDAK / Kosong                          ──► status: 'Gagal/Keguguran' (Siap IB Ulang)
   │
   └──► [Tahap 3 · Bulan ke-9]  Hari ke-270, lalu HPL pada Hari ke-271 (jendela s/d Hari ke-330)
          • Otomatis masuk status: 'Fase Melahirkan'
          • Konfirmasi MELAHIRKAN ──► status: 'Melahirkan (Selesai)' + otomatis buat data di tabel `calves`
          • Konfirmasi GAGAL      ──► status: 'Gagal/Keguguran' (Siap IB Ulang)
```

> Untuk penjelasan logika sapi yang jauh lebih rinci (kamus istilah peternakan, alur database, dan peta status DB vs tampilan layar), baca **[PANDUAN_PRESENTASI_SITERNAK.md](PANDUAN_PRESENTASI_SITERNAK.md)**.

### Perintah Artisan Scheduler (Cronjob)
```bash
# Pembatasan sesi 8 jam Inseminator & pembaruan antrean notifikasi 3 tahap
php artisan ternak:operator-session-cron

# Pengecekan auto-lanjut 3 hari & masuk Bulan ke-9
php artisan ternak:update-pregnancy-status

# Menjalankan penjadwal otomatis terus-menerus di latar belakang
php artisan schedule:work
```

---

## 📄 Laporan Resmi PDF & Ekspor Excel (`.xlsx`)

Seluruh laporan PDF (format resmi ber-Kop Dinas Peternakan & Perkebunan Provinsi Gorontalo + Tanda Tangan Kepala Dinas **Ir. Ramdhan Pade, M.Si**) dan Excel asli (`.xlsx` via `App\Services\XlsxExportService`) otomatis mengikuti filter aktif:

| Menu | Rute PDF | Rute Excel (`.xlsx`) | Isi Laporan |
| :--- | :--- | :--- | :--- |
| **Data Kebuntingan Sapi Aktif** | `/pregnancies/pdf` | `/pregnancies/excel` | 4 KPI kebuntingan, sebaran rumpun/ras, & daftar sapi bunting aktif + umur bulan |
| **Rekapitulasi Kinerja IB** | `/reports/pdf` | `/reports/excel` | 6 KPI kinerja (CR% & CvR%), Rekap per Ras + Total, Rincian IB, & Rincian Pedet (3 sheet Excel) |
| **Data Pedet & Kelahiran** | `/calves/pdf` | `/calves/excel` | Rincian khusus kelahiran anak sapi (pedet), induk, pemilik, dan wilayah |
| **Leaderboard Inseminator** | `/inseminators/pdf` | `/inseminators/excel` | Peringkat inseminator (IB terbanyak), bunting, pedet, CR%, CvR%, status kinerja & total |

---

## 🔔 Notifikasi Lintas Browser & Sesi Kerja 8 Jam

- **Kompatibel Semua Peramban (Desktop & Ponsel):** Mendukung **Chrome, Firefox, Opera, Edge, Brave, Safari, dan Samsung Internet**.
  - **Desktop:** Memanggil Web Notifications API (`new Notification`) secara langsung dengan ikon lokal `/icon-siternak.png`.
  - **Android / Mobile PWA:** Otomatis *fallback* ke Service Worker (`public/sw.js` v4 → `registration.showNotification`).
  - **Lapisan Jaminan In-App:** Toast melayang di pojok kanan atas, bunyi notifikasi (Web Audio API), dan kilas judul tab (`🔔`) agar tetap terlihat walau pop-up OS diblokir atau dibuka lewat HTTP LAN.
- **Sesi Kerja 8 Jam Inseminator:** Hitung mundur *live* (`08:00:00`), peringatan sisa 15 menit, dan *logout* otomatis lewat *middleware* `OperatorSessionTimeout` & *cronjob* `ternak:operator-session-cron`.
- **Tips Windows 10/11:** Jika status di menu Lonceng sudah **AKTIF (OS & BROWSER)** tetapi pop-up belum muncul di Action Center Windows, pastikan notifikasi browser terkait aktif di `Windows Settings → System → Notifications`.

---

### Pengingat WhatsApp melalui Gatewa

Untuk REST GOWA langsung, isi `WHATSAPP_PROVIDER=gowa`, `GOWA_ENDPOINT=https://api.gatewa.my.id`, `GOWA_DEVICE` sesuai nama instance dan `GOWA_TOKEN` dengan kredensial Basic `username:password` atau nilai token Bearer tanpa awalan. Jalankan `php artisan ternak:send-whatsapp --check=628xxxxxxxxxx` untuk memanggil `/user/check` tanpa mengirim pesan. Pengiriman memakai `/send/message` dan header `X-Device-Id`. Jika konfirmasi tidak diterima, periksa status di Gatewa sebelum mengirim ulang. Aktifkan `WHATSAPP_NOTIFICATIONS_ENABLED=true` hanya setelah pengujian berhasil.

Untuk integrasi melalui server perantara, gunakan konfigurasi Gatewa berikut.

Pengingat tahap 90, 180, dan 270 hari memakai antrean yang sama dengan notifikasi peramban. Inseminator mengaktifkan pengingat dan mengisi nomor WhatsApp dari menu **Kelola Akun**. Tautan pada pesan membuka rekam IB yang bersangkutan setelah petugas masuk.

| Lokasi | Pengaturan |
|---|---|
| Gatewa | Jalankan migrasi dan isi `SITERNAK_NOTIFICATION_TOKEN` serta `SITERNAK_WHATSAPP_DEVICE` dengan ID perangkat GOWA yang telah terhubung. |
| SiTernak | Isi `WHATSAPP_PROVIDER=gatewa`, `WHATSAPP_API_ENDPOINT` dengan URL lengkap `POST /api/integrations/siternak/messages`, dan `WHATSAPP_API_TOKEN` dengan nilai token yang sama. Aktifkan `WHATSAPP_NOTIFICATIONS_ENABLED=true` setelah konfigurasi siap. |

Laravel Scheduler menjalankan `ternak:send-whatsapp` setiap hari pukul 08.00 WITA. Jalankan migrasi `2026_12_12_010000_create_whatsapp_daily_limits_table.php` sebelum mengaktifkan pengiriman. Setiap nomor mendapat maksimal satu percobaan otomatis per hari kalender WITA, termasuk jika terjadi timeout. Pengingat lain menunggu hari berikutnya dan diperiksa kembali kelayakannya. Untuk menguji satu nomor tanpa mengirim antrean, gunakan `php artisan ternak:send-whatsapp --test=628xxxxxxxxxx`. Setiap pemanggilan `--test` mengirim satu pesan uji tanpa batas harian, termasuk saat pengiriman otomatis dinonaktifkan. Pengujian tidak mengurangi kuota pengingat otomatis. Tiap tahap mempunyai satu identitas pengiriman per petugas. Status `sent` berarti Gatewa sudah menerima konfirmasi sukses dari GOWA. Jika hasil pengiriman tidak bisa dipastikan, antrean menandai `unknown` agar pesan tidak terkirim ulang dengan identitas baru.

## 🔒 Privasi & Keamanan Data

- **Sensor NIK Publik:** Pada mode publik (tanpa login), NIK KTP peternak otomatis disensor menjadi format `750201******0001` baik di tampilan web maupun di ekspor PDF/Excel.
- **Pemulihan Otomatis `419 Page Expired`:** Halaman `/login` dikirim dengan header `Cache-Control: no-store`, dilindungi kunci anti-klik ganda, serta dilengkapi *exception handler* di `bootstrap/app.php` yang otomatis menyegarkan token CSRF bila formulir kedaluwarsa.

---

## 🛠️ Persyaratan Sistem & Panduan Instalasi (MySQL / XAMPP)

### Persyaratan Sistem
- **PHP** ≥ 8.2 (dengan ekstensi `pdo_mysql`, `gd`, `zip`)
- **Composer**
- **Node.js & NPM**
- **MySQL / MariaDB (XAMPP)** — nama database: **`siternak_ok`** *(SQLite tidak digunakan lagi)*

### Langkah Instalasi

1. **Clone Repositori & Install Dependensi**:
   ```bash
   git clone https://github.com/AnangggPamungkasss/siternak-ok.git
   cd siternak-ok
   composer install
   npm install
   ```

2. **Nyalakan MySQL di XAMPP & Buat Database**:
   - Buka **XAMPP Control Panel** → klik **Start** pada **MySQL** (dan **Apache** untuk phpMyAdmin).
   - Buka `http://localhost/phpmyadmin` → buat database baru bernama **`siternak_ok`** (`utf8mb4_unicode_ci`).

3. **Setup Environment (`.env`)**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Pastikan bagian database di `.env` mengarah ke MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=siternak_ok
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Isi Struktur & Data Database** *(pilih salah satu cara)*:
   - **Cara A — Migrasi & Seeder Laravel (Direkomendasikan):**
     ```bash
     php artisan migrate:fresh --seed
     ```
   - **Cara B — Import File SQL di phpMyAdmin:**
     Untuk database baru, impor dump dari cadangan privat di phpMyAdmin, lalu jalankan `php artisan migrate --force`. Simpan salinan dump di luar repositori. Untuk database yang sudah berjalan, jalankan migration tanpa impor ulang.

5. **Build Asset & Jalankan Aplikasi**:
   ```bash
   npm run build
   php artisan serve
   ```
   Buka di browser: **`http://127.0.0.1:8000`** *(atau jalankan `SiTernak-OK.exe` untuk peluncur otomatis + Cloudflare HTTPS Tunnel)*.

---

## 🔑 Akun Login

Setelah seeding atau impor dump lama, atur kata sandi dari terminal server. Perintah ini meminta kata sandi secara interaktif dan mencabut sesi database akun tersebut.

```bash
php artisan ternak:reset-password admin@siternak.go.id
```

Untuk pembaruan server, pasang dependensi dari lock file dengan `composer install --no-dev --optimize-autoloader` sebelum `php artisan migrate --force`. Migration memindahkan role lama ke Spatie Laravel Permission. Jalankan Laravel Scheduler setiap menit untuk memperbarui status kebuntingan. Pada server HTTPS, gunakan `APP_DEBUG=false` dan `SESSION_SECURE_COOKIE=true`. Isi `TRUSTED_PROXIES` dengan IP atau CIDR proxy yang memang meneruskan trafik ke Laravel jika server menggunakan reverse proxy.

| Pintu Login | Peran / Jabatan | Email Login | Cakupan Wilayah |
| :--- | :--- | :--- | :--- |
| **Role 1** | **Admin Provinsi Gorontalo** | `admin@siternak.go.id` | Seluruh 6 Kab/Kota se-Gorontalo |
| **Role 2** | **Admin Kab. Gorontalo** | `admin.gorontalo@siternak.go.id` | Kabupaten Gorontalo |
| **Role 2** | **Admin Kota Gorontalo** | `admin.kotagorontalo@siternak.go.id` | Kota Gorontalo (9 Kec, 50 Kelurahan) |
| **Role 2** | **Admin Kab. Boalemo** | `admin.boalemo@siternak.go.id` | Kabupaten Boalemo |
| **Role 3** | **Inseminator (Budi)** | `operator@siternak.go.id` | Lapangan IB (Lintas Kabupaten) |
| **Role 3** | **Inseminator (M. Taufik)** | `operator2@siternak.go.id` | Lapangan IB (Lintas Kabupaten) |
| **Role 3** | **Inseminator (HASMAN ALI)** | `hasman.ali@siternak.go.id` | Lapangan IB (Boalemo / Lintas Kab.) |
| **Role 3** | **Inseminator (YUDI PRASETYO)** | `yudi.prasetyo@siternak.go.id` | Lapangan IB (Boalemo / Lintas Kab.) |
| **Publik** | **Pengunjung / Tamu** | *(Tanpa Login)* | Read-Only (NIK Disensor) |

---

## 📂 Struktur Folder & Arsitektur Kode

```
siternak-ok/
├── app/
│   ├── Console/Commands/
│   │   ├── AutoAdvancePregnancyPhases.php  # Auto-lanjut fase kebuntingan > 3 hari
│   │   ├── OperatorSessionCron.php         # Cron sesi 8 jam Inseminator & pengingat
│   │   ├── ScrapeGorontaloRegions.php      # Scraping data 6 Kab/Kota se-Gorontalo
│   │   └── UpdatePregnancyStatus.php       # Update status kebuntingan berkala
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          # 3 pintu login role, sesi 8 jam, logout & home
│   │   │   ├── BullStrawController.php     # Master Straw Pejantan (Rumpun, Kode Bull, Batch)
│   │   │   ├── CalfController.php          # Data Pedet & promosi pedet betina -> sapi induk
│   │   │   ├── CowController.php           # Data Sapi IB, peternak/straw custom & NIK otomatis
│   │   │   ├── DashboardController.php     # Dashboard Admin & Dashboard ringan Inseminator
│   │   │   ├── FarmerController.php        # Direktori Pemilik Sapi, NIK opsional & pencarian JSON
│   │   │   ├── NotificationController.php  # Halaman Konfirmasi 3 Tahap & API polling notifikasi
│   │   │   ├── PregnancyController.php     # Data Kebuntingan Aktif, IB ke-2+, konfirmasi & PDF/Excel
│   │   │   ├── RegionController.php        # Master Wilayah Administratif (Kab/Kota, Kec, Desa/Kel)
│   │   │   ├── ReportController.php        # Rekap Kinerja, Leaderboard Inseminator & 3 PDF + 2 Excel
│   │   │   └── UserController.php          # Kelola Akun & 3 Role Pengguna
│   │   └── Middleware/
│   │       ├── OperatorSessionTimeout.php  # Proteksi batas login 8 jam Inseminator
│   │       └── RoleMiddleware.php          # Proteksi hak akses berbasis role
│   ├── Models/
│   │   ├── BullStraw.php                   # Model Master Pejantan (Straw)
│   │   ├── Calf.php                        # Model Anak Sapi (Pedet)
│   │   ├── Cow.php                         # Model Sapi Betina, auto-name, & scoping role
│   │   ├── District.php                    # Model Kecamatan
│   │   ├── Farmer.php                      # Model Pemilik Sapi (NIK opsional)
│   │   ├── PregnancyRecord.php             # Inti logika 3 tahap, umur bunting & auto-advance 3 hari
│   │   ├── Regency.php                     # Model Kabupaten / Kota
│   │   ├── User.php                        # Model User, helper 3 role & sisa waktu sesi 8 jam
│   │   └── Village.php                     # Model Desa / Kelurahan
│   └── Services/
│       ├── CattleNikGenerator.php          # Generator NIK Sapi berbasis kode wilayah
│       └── XlsxExportService.php           # Generator file Excel asli (.xlsx) multi-sheet
├── bootstrap/
│   └── app.php                             # Middleware & pemulihan otomatis 419 Page Expired
├── database/
│   ├── data/
│   │   ├── boalemo_inseminations.json      # Data pelayanan IB Kabupaten Boalemo
│   │   └── gorontalo_regions.json          # Data 6 Kab/Kota, 77 Kec, 722 Desa se-Gorontalo
│   ├── migrations/                         # 15 skema tabel database MySQL (siternak_ok)
│   ├── seeders/
│   │   ├── BoalemoInseminationSeeder.php   # Seeder riwayat IB Boalemo
│   │   ├── DatabaseSeeder.php              # Seeder utama (wilayah, user, straw, peternak, sapi)
│   │   └── ReadyToGiveBirthSeeder.php      # Seeder sampel sapi mendekati melahirkan
├── launcher/
│   ├── SiTernakLauncher.cs                 # Peluncur Windows (Web + Cron + Cloudflare HTTPS)
│   └── build-exe.bat                       # Script kompilasi SiTernak-OK.exe
├── public/
│   ├── css/app.css                         # Stylesheet utama Vanilla CSS (Light & Dark Mode)
│   ├── icon-siternak.png                   # Ikon lokal notifikasi & PWA
│   ├── manifest.json                       # Web App Manifest (PWA)
│   └── sw.js                               # Service Worker v4 (notifikasi browser & ponsel)
├── resources/views/                        # Template Blade UI (Vanilla CSS + Alpine.js)
│   ├── auth/login.blade.php                # 3 pintu login role
│   ├── calves/                             # Daftar, detail & edit Pedet
│   ├── confirmations/index.blade.php       # Menu khusus Konfirmasi 3 Tahap
│   ├── cows/                               # Daftar, form input IB, edit & detail sapi
│   ├── farmers/index.blade.php             # Direktori pemilik sapi + filter Tanpa NIK
│   ├── inseminator/dashboard.blade.php     # Dashboard ringan Mobile-First Inseminator
│   ├── layouts/app.blade.php               # Layout utama, sidebar, notifikasi lintas browser
│   ├── pagination/                         # Pagination kustom (default & simple)
│   ├── pregnancies/                        # Data Kebuntingan Aktif + template PDF
│   ├── regions/index.blade.php             # Master Wilayah Administratif
│   ├── reports/                            # Rekap Kinerja, Leaderboard & 3 template PDF
│   ├── straws/index.blade.php              # Master Straw Pejantan
│   ├── users/index.blade.php               # Manajemen Akun & Role
│   ├── dashboard.blade.php                 # Dashboard Admin & Publik
│   └── home.blade.php                      # Landing page adaptif per-role
├── routes/
│   ├── console.php                         # Jadwal Cronjob
│   └── web.php                             # Definisi seluruh rute aplikasi
├── PANDUAN_PRESENTASI_SITERNAK.md          # Buku saku presentasi + penjelasan lengkap logika sapi
└── README.md                               # Dokumentasi teknis aplikasi
```

---

## 🧪 Pengujian Otomatis (PHPUnit)

Jalankan seluruh *automated test* (menggunakan SQLite `:memory:` di `phpunit.xml` agar tidak mengganggu database MySQL `siternak_ok`):

```bash
php artisan test
```

Cakupan pengujian (`tests/Feature/ExampleTest.php`):
- Render seluruh halaman lintas 3 role + publik.
- Alur revisi Disnakbun (peternak custom tanpa NIK, auto-nama sapi, straw custom 3 kolom, tanggal *backdate*, konfirmasi gagal, dan IB ke-2).
- Polling notifikasi operator (Tahap 1, 2, 3 & flag `is_due`).
- Keempat laporan PDF (`/pregnancies/pdf`, `/reports/pdf`, `/calves/pdf`, `/inseminators/pdf`) dan ekspor Excel `.xlsx`.
- Validasi 3 pintu login role (menerima role sesuai & menolak login lintas pintu).

---

*Dikembangkan untuk **Dinas Peternakan dan Perkebunan Provinsi Gorontalo** — SiTernak-OK.*

### Webhook masuk Gatewa

1. Pada server SiTernak, isi `APP_URL` dengan alamat HTTPS publik SiTernak. Isi `GATEWA_WEBHOOK_TOKEN` dengan token acak khusus, terpisah dari `WHATSAPP_API_TOKEN`. Untuk membuat token, jalankan `php -r "echo bin2hex(random_bytes(32));"`.
2. Jalankan `php artisan migrate --path=database/migrations/2026_12_12_000000_create_gatewa_events_table.php`. Bila konfigurasi di-cache, perbarui dengan `php artisan config:cache`.
3. Jalankan `php artisan gatewa:webhook-url`. Salin seluruh URL termasuk `?token=...` ke kolom Webhook URL pada perangkat Gatewa. Batasi akses ke log yang memuat URL dan isi pesan.
4. Kirim WhatsApp dari nomor lain ke perangkat tersebut. Periksa respons HTTP 200 dan baris terbaru di tabel `gatewa_events`. Kolom `payload` menyimpan JSON termasuk `datetime_wib` jika tersedia.

Endpoint `POST /api/webhooks/gatewa` menerima JSON untuk `messages.upsert`, `message`, `message.sent`, `message.failed`, dan `message.ack`. Status hanya tercatat jika diteruskan oleh Gatewa. Setiap tingkat ACK disimpan sekali per perangkat, JID, dan ID pesan. Pesan dari perangkat sendiri diabaikan. Penerimaan webhook tetap aktif ketika pengingat keluar dinonaktifkan.
