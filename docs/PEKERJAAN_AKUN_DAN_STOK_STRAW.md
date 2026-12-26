# Catatan Pekerjaan Akun dan Stok Straw

**Tanggal:** 26 Desember 2026

## Yang sudah dikerjakan

### Akun inseminator

- Seeder [InseminatorAccountsSeeder](../database/seeders/InseminatorAccountsSeeder.php) membuat akun ber-role `inseminator` untuk 37 penerima perorangan pada data distribusi.
- Email login memakai nama depan, misalnya `guru@siternak.go.id`; jika nama depan bentrok, nama berikutnya ditambahkan agar alamat unik. Domain `siternak.go.id` tetap digunakan.
- Jika seeder menemukan akun lama dengan nama yang sama, email diperbarui pada akun itu tanpa mengganti ID atau kata sandinya.
- Lokasi akun ditentukan dari data wilayah yang tersedia. Jika penerima tercatat di beberapa wilayah atau wilayahnya tidak pasti, lokasi tidak dipaksakan.
- Akun baru memakai pola kata sandi awal dari seeder; ganti kata sandi awal sebelum akun digunakan untuk operasional. Seeder tidak mereset kata sandi akun yang sudah ada.
- Form manajemen user memakai Vue multi-select untuk memberi beberapa role pada satu akun; lokasi kabupaten/kota tetap satu. Admin provinsi dan admin kabupaten/kota tidak dapat dipilih bersamaan, begitu juga Tamu dengan role lain.

### Saldo awal dan riwayat Excel 2026

- Saldo awal gudang provinsi dimuat dari `DASHBOARD SAPRAS`, total **40.754 dosis** untuk berbagai rumpun.
- Rincian distribusi historis sejumlah **21.140 dosis** dimasukkan sebagai mutasi provinsi ke kabupaten/kota atau inseminator.
- Pemakaian IB dengan nama yang cocok persis dengan akun mengurangi saldo akun.
- Sebanyak **6.639 dosis** dari laporan pemakaian tidak cocok dengan nama penerima distribusi. Data ini dicatat sebagai pemakaian historis belum dipetakan, **tanpa mengurangi saldo akun tertentu**. Mutasinya tetap dapat ditinjau oleh admin wilayah/provinsi.
- Data yang tidak mencantumkan identitas bull/batch memakai label **“Batch belum tercatat”**; tidak dibuatkan identitas batch berdasarkan tebakan.

### Transaksi stok

- Migrasi [stok dan mutasi straw](../database/migrations/2026_12_26_000003_create_straw_stock_movements_table.php) membuat tabel saldo per lokasi dan riwayat mutasi.
- Halaman master memakai tampilan Vue master-detail: ringkasan per rumpun dibuka ke batch, saldo yang terlihat menurut cakupan akun, lalu transaksi batch. `bull_straw_id` menjadi penghubung detail; saldo batch yang belum tercatat tetap dipisahkan.
- Total rumpun di master menjumlahkan saldo dalam cakupan pengguna. Untuk Admin Provinsi, angka mencakup gudang, kabupaten/kota, dan inseminator; admin wilayah/inseminator hanya melihat saldo sesuai cakupannya.
- Relasi Eloquent batch, saldo, mutasi, dan rekam IB mendukung navigasi detail. Audit perubahan identitas master tetap terpisah dari riwayat transaksi stok.
- Service [StrawInventory](../app/Services/StrawInventory.php) mendukung alur **Provinsi → Kabupaten/Kota → Inseminator**, pemeriksaan saldo, dan penolakan transaksi jika saldo sumber tidak cukup.
- Halaman [distribusi stok](../resources/views/straws/distribution.blade.php) menyediakan formulir transfer dan menampilkan saldo serta riwayat.
- Saat inseminator mencatat IB, satu dosis diambil dari saldo pribadinya. Mutasi pemakaian dihubungkan dengan rekam IB. Jika stok pribadi batch-nya belum teridentifikasi tetapi bull/batch dipilih pada data IB, riwayat mencatat pilihan tersebut dan menandai bahwa saldo asalnya belum tercatat per batch.
- Penambahan, koreksi, kerusakan, distribusi, dan pemakaian stok batch master dicatat dalam riwayat yang sama.
- [StrawInventorySeeder](../database/seeders/StrawInventorySeeder.php) dipanggil dari `DatabaseSeeder` setelah seeder akun. Pengujian memastikan seeder inventaris dapat dijalankan ulang tanpa menggandakan mutasi atau saldo.

## Verifikasi

Uji transfer 1.000 dosis Bali mencakup masing-masing satu IB Reza dan Ratna di Gorontalo Utara serta satu debit tambahan Reza.

| Lokasi | Saldo setelah distribusi dan pemakaian |
| --- | ---: |
| Gudang Provinsi | 0 |
| Gorontalo Utara | 0 |
| Reza | 98 |
| Kota Gorontalo | 800 |
| Ratna | 99 |

Uji terarah untuk transaksi stok lulus. Pemeriksaan Pint pada file ledger baru dan `git diff --check` juga lulus.

Uji penuh terakhir: **65 lulus, 1 gagal**. Kegagalan ada pada tes daftar sapi keluar, yaitu `test_cow_list_shows_exited_cows_after_active_cows` di [CowDeactivationTest](../tests/Feature/CowDeactivationTest.php), yang mengharapkan teks “Inseminator Terakhir”. Kegagalan ini tidak terkait perubahan stok dan sudah ada pada baseline sebelumnya.

## Verifikasi VPS 26 Desember 2026

Migrasi mutasi, impor inventaris dan 12.642 catatan penggunaan sudah dijalankan di vps-baru. Halaman distribusi berhasil dirender dengan saldo gudang 19.614 dosis. Perbaikan setelah adb0f7e diterapkan langsung di VPS dan tersedia di ruang kerja lokal.

- Saldo awal 40.754 sudah mencakup 1.522 dosis master lama. Tambahan saldo tanpa batch 39.232. Penyaluran dari provinsi 21.140.
- Sisa kabupaten/kota 5.994 dan inseminator 9.143 setelah 6.003 pemakaian yang terpetakan. Sebanyak 6.639 pemakaian perlu pencocokan nama.
- Ada 39 saldo inseminator dan 5 saldo provinsi tanpa batch yang negatif. Setelah memasukkan batch master, selisih provinsi per rumpun adalah Bali −280, Angus −85, Brahman −232, Simental −230, PO −20. Perlu rekonsiliasi bukti penerimaan dan pemakaian.
- Skenario 1.000 dosis hanya dijalankan di database uji. Uji terarah lulus dengan 41 asersi.
