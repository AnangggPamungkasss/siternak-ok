# 🐄 Buku Saku Presentasi & Panduan Logika Kode: SiTernak-OK
### **Dinas Peternakan dan Perkebunan Provinsi Gorontalo**
*(Disusun dengan Bahasa Manusiawi — Mudah Dipahami untuk Presentasi Dinas maupun Rekan Programmer yang Baru Mempelajari Alur Sapi)*

---

## 🎯 1. Apa Itu Web SiTernak-OK? (Versi Singkat)

Bayangkan **SiTernak-OK** seperti **"Buku Pink Posyandu (Buku Kesehatan Ibu & Anak)"**, tapi khusus untuk **Sapi Betina** milik peternak di seluruh **Provinsi Gorontalo (6 Kabupaten/Kota)**.

### Masalah Sebelumnya di Lapangan:
- Petugas lapangan (**Inseminator**) menyuntikkan bibit kehamilan (**Inseminasi Buatan / IB**) ke sapi milik warga, tapi catatannya masih di kertas/Excel terpisah sehingga rawan hilang.
- Petugas dan dinas sering **lupa kapan harus mengecek ulang** sapi tersebut (apakah jadi bunting atau gagal/minta kawin lagi).
- Dinas kesulitan merekap jumlah **sapi yang sedang bunting**, **perkiraan lahir (HPL)**, **pedet (anak sapi) yang sudah lahir**, dan **peringkat kinerja inseminator** secara cepat dan akurat.

### Solusi SiTernak-OK:
1. Petugas cukup mencatat **1 kali Tanggal Suntik IB** lewat HP atau laptop.
2. Sistem otomatis menghitung **3 tahap pemantauan kebuntingan** (Hari ke-30 → Hari ke-90 / PKB → Bulan ke-9 / Kelahiran) lengkap dengan **notifikasi otomatis di semua browser** (Chrome, Firefox, Opera, Edge, Safari — laptop maupun HP).
3. Seluruh data langsung bisa diekspor ke **4 Laporan PDF resmi ber-Kop Dinas** dan **4 file Excel (`.xlsx`)** yang otomatis mengikuti filter.

> **Kalimat Pembuka Saat Presentasi:**
> *"SiTernak-OK adalah sistem pemantauan kebuntingan sapi berbasis web untuk Dinas Peternakan dan Perkebunan Provinsi Gorontalo yang menghubungkan pencatatan Inseminasi Buatan di lapangan, pengingat konfirmasi 3 tahap otomatis lintas browser, hingga pelaporan kelahiran pedet dalam bentuk PDF resmi dan Excel di seluruh 6 Kabupaten/Kota."*

---

## 🧠 2. LOGIKA SAPI & CARA KERJA WEB INI (Penjelasan dari Nol buat Programmer)

Bagian ini khusus dibuat supaya **siapa pun yang mengoding atau menganalisis kode — meski belum pernah belajar peternakan sapi — bisa langsung paham 100% logika sapi dan hubungannya ke kode & database!**

### 2.1 Kamus Istilah Sapi → Arti di Dunia Nyata & di Database

| Istilah di Web | Arti Bahasa Sederhana | Tabel / Kolom di Database |
| :--- | :--- | :--- |
| **Akseptor / Sapi Indukan** | **Sapi betina dewasa** yang akan dibuntingkan. *(Penting: SEMUA sapi di tabel `cows` adalah betina, jadi tidak ada kolom gender di tabel `cows`.)* | Tabel `cows` |
| **IB (Inseminasi Buatan)** | **Kawin suntik** — petugas menyuntikkan bibit sperma beku pejantan ke sapi betina supaya hamil. 1 sapi betina bisa di-IB berkali-kali sepanjang hidupnya (**IB ke-1, IB ke-2, IB ke-3**, dst.). | Tabel `pregnancy_records` (kolom `ib_ke`) |
| **Straw / Identitas Pejantan** | **Sedotan kecil berisi bibit sperma beku** dari sapi jantan unggul (misal Limosin/Simental/Bali). Tiap straw punya **3 identitas**: **Rumpun/Ras** (`breed`/`straw_rumpun`), **Kode Bull** (kode pejantan), dan **Kode Batch** (kode produksi). Bisa pilih dari master atau ketik manual (*custom*). | Tabel `bull_straws` + kolom `straw_*` di `pregnancy_records` |
| **Bunting** | **Hamil**. Lama hamil sapi normalnya sekitar **9 bulan (± 270–283 hari)** sejak tanggal suntik IB. | `pregnancy_records.status` |
| **PKB (Pemeriksaan Kebuntingan)** | **Cek kehamilan pasti** oleh petugas lapangan di sekitar umur **90 hari (3 bulan)** pasca IB untuk memastikan sapinya benar-benar bunting atau kosong. | Tahap 2 (`day90_date`) |
| **HPL** | **Hari Perkiraan Lahir** sapi (hari ke-270 ditambah 1 hari / ± 271 hari dari tanggal IB). | `pregnancy_records.estimated_birth_date` |
| **Pedet** | **Anak sapi** yang baru lahir. Kalau pedetnya **Betina**, nanti bisa diklik **"Tarik ke Sapi Siap IB"** agar otomatis masuk tabel `cows` sebagai calon indukan baru! | Tabel `calves` |
| **CR (Conception Rate %)** | **Persentase keberhasilan bunting**: `(Jumlah Bunting Terkonfirmasi ÷ Total Suntik IB) × 100%`. Makin tinggi CR%, makin jago inseminatornya. | Dihitung di `ReportController` |
| **CvR (Calving Rate %)** | **Persentase keberhasilan melahirkan**: `(Jumlah Melahirkan ÷ Jumlah Bunting Terkonfirmasi) × 100%`. | Dihitung di `ReportController` |

---

### 2.2 Perjalanan Hidup 1 Ekor Sapi di Web Ini (Langkah demi Langkah)

Bayangkan ada warga bernama **Pak Ahmad** yang punya sapi betina bernama **Si Murni**. Begini alur logikanya dari hari pertama sampai melahirkan (atau gagal lalu di-IB ulang):

```
[LANGKAH 0: INPUT IB BARU] (CowController@store)
  Petugas pilih Peternak (existing/custom, NIK opsional) + Desa + Straw (master/custom) + Tanggal IB
  └─► Sistem buat 1 baris `cows` (NIK Sapi otomatis + nama otomatis jika kosong)
  └─► Sistem buat 1 baris `pregnancy_records` (`ib_ke = 1`, `status = 'Pasca IB'`)
  └─► Tanggal otomatis dihitung dari `insemination_date`:
        • day30_date            = Tanggal IB + 30 hari   (Tahap 1: Cek Awal)
        • day90_date            = Tanggal IB + 90 hari   (Tahap 2: Cek Hamil / PKB)
        • day270_date           = Tanggal IB + 270 hari  (Tahap 3: Masuk Bulan ke-9)
        • estimated_birth_date  = Tanggal IB + 271 hari  (Tahap 270 Hari + 1 Hari)
        • birth_window_end_date = Tanggal IB + 330 hari  (Batas akhir jendela lahir)
  └─► Jika petugas input TANGGAL MUNDUR (backdate, misal IB dilakukan 4 bulan lalu):
        `checkAndAutoAdvance()` langsung jalan & otomatis meloncatkan status ke tahap yang sesuai umurnya!
        │
        ▼
[TAHAP 1: HARI KE-30 — EVALUASI AWAL] (status DB: 'Pasca IB')
  Kenapa Hari ke-30? Karena sapi normalnya birahi (minta kawin) tiap ~21 hari.
  Jika sampai Hari ke-30 tidak minta kawin lagi, besar kemungkinan mulai bunting!
  ├─► Petugas klik YA (Berlanjut)         ──► status naik ke 'Bunting (PKB 90 Hari)'
  ├─► Petugas lupa klik > 3 hari          ──► AUTO-LANJUT otomatis ke 'Bunting (PKB 90 Hari)' (`is_auto_advanced = true`)
  └─► Petugas klik TIDAK (Birahi/Gagal)   ──► status = 'Gagal/Keguguran' ──► Sapi siap IB KE-2!
        │
        ▼
[TAHAP 2: HARI KE-90 / 3 BULAN — PKB PASTI] (status DB: 'Bunting (PKB 90 Hari)')
  Kenapa Hari ke-90? Pada umur 3 bulan, petugas bisa memeriksa fisik untuk memastikan bunting/kosong.
  ├─► Petugas klik YA (Bunting Pasti)     ──► status naik ke 'Siap Melahirkan (245 Hari)'
  │                                           (di layar web tampil: "Bunting Terkonfirmasi (PKB 90 Hari)")
  ├─► Petugas lupa klik > 3 hari          ──► AUTO-LANJUT otomatis ke Bunting Terkonfirmasi
  └─► Petugas klik TIDAK (Kosong/Gugur)   ──► status = 'Gagal/Keguguran' ──► Sapi siap IB KE-2!
        │
        ▼
[TAHAP 3: BULAN KE-9 / HARI KE-270 s/d HPL] (status DB: 'Fase Melahirkan')
  Begitu umur kebuntingan menyentuh Hari ke-270 (Bulan ke-9), sistem otomatis mengubah status
  menjadi 'Fase Melahirkan' dan memunculkan kartu Konfirmasi Kelahiran di menu Konfirmasi.
  ├─► Petugas klik YA, MELAHIRKAN (`birth_yes`):
  │     (dalam 1 DB::transaction di PregnancyController@updateStatus)
  │     1. `pregnancy_records.status`     = 'Melahirkan (Selesai)'
  │     2. `calves`                       = OTOMATIS buat data anak sapi (Pedet) baru!
  │     3. `cows.current_status`          = 'Pasca Melahirkan' (dan boleh IB lagi untuk periode berikutnya!)
  └─► Petugas klik TIDAK / KEGUGURAN      ──► status = 'Gagal/Keguguran' ──► Sapi siap IB KE-2!
        │
        ▼
[SIKLUS BERULANG — IB KE-2 & PROMOSI PEDET BETINA]
  • IB Lanjutan (`PregnancyController@store`):
      Selama rekam IB terakhir sapi berstatus 'Gagal/Keguguran' atau 'Melahirkan (Selesai)'
      (`Cow::canReceiveNextIb() === true`), petugas cukup buka Detail Sapi (`/cows/{id}`)
      lalu tambah **IB ke-2, IB ke-3, dst.** tanpa menginput ulang data peternak/sapi!
  • Promosi Pedet Betina (`CalfController@promoteToCow`):
      Jika pedet yang lahir di tabel `calves` berjenis kelamin **Betina**, tombol
      **"Tarik ke Sapi Siap IB"** akan membuatkan data indukan baru di tabel `cows`
      dengan NIK baru (`is_promoted = true`, `promoted_cow_id = id sapi baru`).
```

---

### 2.3 Peta Status Database vs Tampilan Web *(Penting Biar Tidak Bingung Saat Baca Kode!)*

Di database MySQL (`pregnancy_records.status`), ada nama kolom enum warisan versi awal, tetapi di layar web ditampilkan dengan label baru yang lebih jelas lewat `PregnancyRecord::getStatusDisplayLabelAttribute()` dan `getStatusBadgeAttribute()` di `app/Models/PregnancyRecord.php`:

| Nilai `status` di Database MySQL | Label yang Tampil di Layar Web | Masuk Menu **"Data Kebuntingan Aktif"**? | Boleh Input **IB Ulang**? |
| :--- | :--- | :---: | :---: |
| `Pasca IB` / `Estimasi 30 Hari` | Pasca IB (Menunggu Cek Hari ke-30) | Belum *(masih evaluasi awal)* | Tidak |
| `Bunting (PKB 90 Hari)` | Lanjut Tahap 1 (Menunggu PKB 90 Hari) | **Ya** | Tidak |
| `Siap Melahirkan (245 Hari)` | Bunting Terkonfirmasi (PKB 90 Hari) | **Ya** | Tidak |
| `Fase Melahirkan` | Bulan ke-9 (Konfirmasi Kelahiran) | **Ya** | Tidak |
| `Melahirkan (Selesai)` | Melahirkan (Selesai) | Tidak *(sudah lahir → masuk Pedet)* | **Ya** |
| `Gagal/Keguguran` | Tidak Bunting / Gagal (Siap IB Ulang) | Tidak *(keluar dari bunting aktif)* | **Ya** |

> **Ringkasan Rumus Hitungan di Kode (`PregnancyRecord.php`):**
> - **Bunting Aktif** (`ACTIVE_PREGNANCY_STATUSES`) = 3 status: `Bunting (PKB 90 Hari)`, `Siap Melahirkan (245 Hari)`, `Fase Melahirkan`.
> - **Umur Kebuntingan Otomatis** (`pregnancy_age_label`) = selisih hari dari `insemination_date` sampai hari ini (atau `actual_birth_date`), dibagi 30 hari → tampil `"X Bulan Y Hari"`.
> - **Jendela Auto-Lanjut 3 Hari** (`checkAndAutoAdvance()`) = dijalankan saat membuka Dashboard / Konfirmasi / Data Kebuntingan **dan** oleh cronjob (`ternak:update-pregnancy-status` & `ternak:operator-session-cron`).

---

### 2.4 Hubungan Relasi Database (Peta Antar Tabel)

```
regencies (6 Kab/Kota)
   └── hasMany ──► districts (77 Kecamatan)
                      └── hasMany ──► villages (722 Desa/Kelurahan)
                                         └── hasMany ──► farmers (Pemilik Sapi, NIK opsional)
                                                            └── hasMany ──► cows (Sapi Betina, 1 pemilik bisa banyak sapi)
                                                                               └── hasMany ──► pregnancy_records (IB ke-1, ke-2, dst.)
                                                                                                  ├── belongsTo ──► users (Inseminator / operator_id)
                                                                                                  ├── belongsTo ──► bull_straws (Master Straw, nullable jika custom)
                                                                                                  └── hasOne/Many ─► calves (Anak Sapi / Pedet)
                                                                                                                        └── (jika Betina & dipromosikan) ──► cows baru!
```

---

### 2.5 Logika Pembatasan Data Per Role (*Data Scoping*)

Biar tidak bingung kenapa jumlah data berbeda saat login dengan akun berbeda:

| Siapa yang Login? | Sapi & IB yang Terlihat | Boleh Input IB? | Boleh Kelola Wilayah / Akun? |
| :--- | :--- | :---: | :---: |
| **Role 1 · Admin Provinsi** (`role=admin`, `regency_id=NULL`) | **Semua** data di 6 Kab/Kota se-Gorontalo | Ya (IB susulan/backdate) | Ya (Semua wilayah, semua akun, Master Straw) |
| **Role 2 · Admin Kab/Kota** (`role=admin`, `regency_id=X`) | **Terkunci** hanya data di `regency_id = X` miliknya | Ya (IB susulan di kab/kotanya) | Kelola peternak & operator di wilayahnya saja |
| **Role 3 · Inseminator** (`role=operator`) | **Hanya** sapi yang `operator_id = user.id` (tapi saat input baru **bebas pilih desa di kabupaten mana pun**) | Ya (Utama, tampilan Mobile-First) | Tidak (lihat Master Straw saja) |
| **Tamu / Publik** *(Belum Login)* | Semua data agregat **Read-Only** + **NIK KTP disensor** | Tidak | Tidak |

---

## 👥 3. Tiga Role Utama & Tiga Pintu Login (`/login`)

Halaman `/login` memiliki **3 tab pintu login** langsung di bagian atas kartu login dengan validasi kecocokan role di backend (`AuthController@login`):

1. **Role 1 · Admin Provinsi** (`admin@siternak.go.id`) — Super Admin seluruh Provinsi Gorontalo.
2. **Role 2 · Admin Kabupaten/Kota (Recorder Dinas)** (`admin.gorontalo@siternak.go.id`, `admin.kotagorontalo@siternak.go.id`, `admin.boalemo@siternak.go.id`) — Data otomatis terfilter sesuai Kabupaten/Kota akun, bisa mencatat IB susulan.
3. **Role 3 · Inseminator (Mobile-First)** (`operator@siternak.go.id`, `operator2@siternak.go.id`, `hasman.ali@siternak.go.id`, `yudi.prasetyo@siternak.go.id`) — Tampilan lapangan ringan, input IB lintas kabupaten, dan batas sesi kerja **8 jam** dengan hitung mundur otomatis.

*(Jika akun mencoba masuk melalui tab role yang salah, sistem otomatis menolak dan memberi tahu pintu role mana yang sesuai. Selama fase pengembangan tersedia tombol **Login Cepat (Dev)** 1-klik yang akan dihapus saat sistem sudah fix/produksi.)*

---

## 🌟 4. Fitur Andalan untuk Presentasi

1. **NIK Sapi & Nama Sapi Otomatis**: NIK otomatis berbasis kode wilayah Gorontalo; nama sapi otomatis `"[Nama Pemilik] 1"` jika dikosongkan.
2. **Input Lapangan Fleksibel**: Peternak existing/custom, **NIK KTP opsional** (+ filter "Pemilik Tanpa NIK"), Straw master/custom 3 kolom (`Rumpun`, `Kode Bull`, `Kode Batch`), dan dukungan input tanggal mundur (*backdate*).
3. **Otomasi 3 Tahap & Auto-Lanjut 3 Hari**: Hari ke-30 → PKB Hari ke-90 → Bulan ke-9, plus dukungan **IB Berulang (`IB ke-2, ke-3, dst.`)** pada sapi yang sama.
4. **Menu Khusus Terpisah**: Dashboard, **Konfirmasi 3 Tahap** (`/confirmations`), **Data Kebuntingan Aktif** (`/pregnancies`), **Pedet & Kelahiran** (`/calves`), **Rekap Laporan** (`/reports`), dan **Leaderboard Inseminator** (`/inseminators`).
5. **4 Laporan Resmi PDF Ber-Kop Dinas & 4 Ekspor Excel Asli (`.xlsx`)**:
   - **Data Kebuntingan Sapi Aktif** (`/pregnancies/pdf` & `/pregnancies/excel`)
   - **Rekapitulasi Kinerja IB, Kebuntingan & Kelahiran** (`/reports/pdf` & `/reports/excel` 3 sheet)
   - **Data Pedet & Kelahiran** (`/calves/pdf` & `/calves/excel`)
   - **Leaderboard Inseminator** (`/inseminators/pdf` & `/inseminators/excel`)
6. **Notifikasi Lintas Semua Browser (Desktop & Ponsel)**: Bekerja di Chrome, Firefox, Opera, Edge, Brave, Safari, dan HP (pop-up sistem OS + Service Worker `sw.js` v4 + toast in-app + bunyi + kilas judul tab) serta batas sesi kerja **8 jam** untuk Inseminator.
7. **Promosi Pedet Betina ("Tarik ke Sapi Siap IB")**: 1 klik mengubah anak sapi betina menjadi calon indukan dewasa di tabel `cows`.
8. **Privasi Publik (Sensor NIK KTP Otomatis)**: Pengunjung tanpa login hanya melihat NIK tersensor (`750201******0001`), termasuk pada file PDF & Excel.

---

## 🎮 5. Daftar Controller & Tugasnya (`app/Http/Controllers/`)

| No | Nama Controller | Ibarat Bagian Apa? | Tugas Utamanya di Kode |
| :-: | :--- | :--- | :--- |
| **1** | `AuthController.php` | **Pintu Masuk & Keamanan** | Halaman depan (`/home`), validasi **3 pintu login role**, aktifkan sesi 8 jam Inseminator, anti-cache `/login`, dan logout. |
| **2** | `DashboardController.php` | **Papan Informasi Utama** | Menampilkan Dashboard statistik untuk Admin/Publik **atau** tampilan ringan *Mobile-First* (`inseminator/dashboard.blade.php`) khusus untuk Inseminator. |
| **3** | `CowController.php` | **Pendaftaran Sapi & IB ke-1** | Direktori sapi betina, input IB baru (peternak existing/custom, straw master/custom, NIK & nama otomatis), kartu detail + QR, edit & hapus sapi. |
| **4** | `PregnancyController.php` | **Inti Kebuntingan & Konfirmasi** | Menu **Data Kebuntingan Aktif** (`/pregnancies`) + ekspor **PDF & Excel**, input **IB Lanjutan (IB ke-2+)**, proses tombol **YA / TIDAK / MELAHIRKAN**, dan trigger sinkronisasi 3 tahap. |
| **5** | `NotificationController.php` | **Pusat Konfirmasi & Notifikasi** | Halaman khusus **Konfirmasi 3 Tahap** (`/confirmations`) dengan tab tahap & pagination, plus endpoint JSON `/notifications/poll` & `/notifications/sync-cron`. |
| **6** | `CalfController.php` | **Data Pedet & Promosi Induk** | Halaman **Data Pedet & Kelahiran** (`/calves`), detail, edit, hapus pedet, dan fitur **"Tarik ke Sapi Siap IB"** untuk pedet betina. |
| **7** | `ReportController.php` | **Laporan PDF, Excel & Ranking** | Halaman **Rekapitulasi Kinerja** (`/reports`), **Leaderboard Inseminator** (`/inseminators`), serta seluruh ekspor **PDF** (`/reports/pdf`, `/calves/pdf`, `/inseminators/pdf`) dan **Excel `.xlsx`**. |
| **8** | `BullStrawController.php` | **Gudang Master Straw** | CRUD katalog bibit pejantan (`code`, `kode_bull`, `kode_batch`, `bull_name`, `breed`, `producer`, status aktif). |
| **9** | `FarmerController.php` | **Data Pemilik Sapi** | CRUD data peternak (NIK opsional + filter Tanpa NIK) serta endpoint pencarian JSON (`/farmers/search-json`) untuk form input IB. |
| **10** | `RegionController.php` | **Master Wilayah Gorontalo** | CRUD **6 Kabupaten/Kota, 77 Kecamatan, dan 722 Desa/Kelurahan** (khusus Admin Provinsi). |
| **11** | `UserController.php` | **Manajemen Akun & Role** | CRUD akun Admin Provinsi, Admin Kab/Kota, dan Inseminator. |

---

## 🗄️ 6. Isi Database MySQL (`siternak_ok` di phpMyAdmin)

### 📍 Lokasi & Koneksi Database Aktif
- **Jenis Database:** **MySQL / MariaDB (XAMPP)** — **SQLite (`database.sqlite`) sudah dihapus dan tidak digunakan lagi**, sehingga data yang tampil di web (`http://127.0.0.1:8000`) **sama persis 100%** dengan yang terlihat di phpMyAdmin (`http://localhost/phpmyadmin` → **`siternak_ok`**).
- **Konfigurasi di `.env`:** `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=siternak_ok`, `DB_USERNAME=root`, `DB_PASSWORD=`.
- **File Backup / Import SQL Terbaru:** `database/siternak_ok.sql`.

### 📋 10 Tabel Inti Aplikasi di `siternak_ok`

| No | Nama Tabel | Bahasa Sederhananya | Isi Utama |
| :-: | :--- | :--- | :--- |
| **1** | `users` | **Akun Pengguna (3 Role)** | Nama, email, password, `role` (`admin`/`operator`), `regency_id` (`NULL` = Provinsi, terisi = Kab/Kota), `phone`, `last_login_at`, `login_expires_at` (batas 8 jam Inseminator). |
| **2** | `regencies` | **Kabupaten & Kota** | Kode & nama **6 Kabupaten/Kota** Provinsi Gorontalo. |
| **3** | `districts` | **Kecamatan** | Kode & nama **77 Kecamatan** terhubung ke `regency_id`. |
| **4** | `villages` | **Desa & Kelurahan** | Kode & nama **722 Desa/Kelurahan** terhubung ke `district_id` (dasar NIK Sapi otomatis). |
| **5** | `farmers` | **Pemilik Sapi (Peternak)** | `nik` (opsional/nullable), `name`, `phone`, `address`, dan wilayah (`regency_id`, `district_id`, `village_id`). |
| **6** | `bull_straws` | **Master Straw Pejantan** | `code`, `kode_bull`, `kode_batch`, `bull_name`, `breed` (rumpun), `producer`, `is_active`. |
| **7** | `cows` | **Sapi Betina Indukan** | `cow_nik` (otomatis), `name`, `breed`, `birth_date`, `farmer_id`, lokasi wilayah, `current_status`. |
| **8** | `pregnancy_records` | **Rekam IB & Kebuntingan (Inti!)** | `cow_id`, `operator_id`, `ib_ke`, identitas straw (`bull_straw_id`, `straw_rumpun`, `straw_kode_bull`, `straw_kode_batch`, `is_custom_straw`), `insemination_date`, `day30_date`, `day90_date`, `day270_date`, `estimated_birth_date`, `actual_birth_date`, `status`, `is_auto_advanced`. |
| **9** | `calves` | **Anak Sapi (Pedet)** | `pregnancy_record_id`, `cow_id`, `calf_nik`, `name`, `breed`, `gender` (`Jantan`/`Betina`), `birth_date`, `birth_weight`, `condition`, `is_promoted`, `promoted_cow_id`. |
| **10** | `sessions` | **Sesi Login Aktif** | Menyimpan sesi login browser (dibersihkan otomatis oleh cron bila sesi 8 jam Inseminator habis). |

> *Catatan phpMyAdmin:* Tabel tambahan `migrations`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs` adalah tabel bawaan Laravel — tidak perlu diubah manual.

---

## 💡 7. Alur Demo Singkat Saat Presentasi ke Dinas

1. **Mulai dari Halaman Utama (`/`) tanpa login (Mode Publik):** Tunjukkan transparansi statistik Provinsi Gorontalo sekaligus keamanan privasi (**NIK KTP peternak otomatis disensor**).
2. **Buka `/login` — tunjukkan 3 Pintu Login Role:**
   - **Login Role 3 · Inseminator (`operator@siternak.go.id`):** Tunjukkan tampilan ringan Mobile-First, hitung mundur sesi **8 jam**, input IB baru (peternak custom tanpa NIK, nama sapi otomatis, straw custom 3 kolom), menu **Konfirmasi 3 Tahap**, serta tombol **Lonceng → Kirim Notifikasi Uji**.
   - **Login Role 2 · Admin Kab/Kota (`admin.boalemo@siternak.go.id`):** Tunjukkan bahwa seluruh data otomatis terfilter khusus **Kabupaten Boalemo** dan Admin Kab/Kota tetap bisa input IB susulan (*backdate*).
   - **Login Role 1 · Admin Provinsi (`admin@siternak.go.id`):** Tunjukkan pengawasan 6 Kab/Kota, cetak **4 Laporan PDF resmi ber-Kop & Tanda Tangan Kepala Dinas** (`/pregnancies/pdf`, `/reports/pdf`, `/calves/pdf`, `/inseminators/pdf`) serta ekspor **Excel (`.xlsx`)**.
