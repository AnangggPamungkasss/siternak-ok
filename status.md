# Status SiTernak-OK

**Diperbarui:** 26 Desember 2026

## Selesai

- Seeder akun inseminator untuk 37 penerima distribusi perorangan; email memakai nama depan dan diperpanjang jika ada bentrok.
- Form manajemen user Vue mendukung multi-role per akun dengan satu cakupan kabupaten/kota.
- Ledger stok berjenjang: gudang provinsi, kabupaten/kota, dan stok pribadi inseminator.
- Impor saldo awal `DASHBOARD SAPRAS` sebanyak 40.754 dosis dan riwayat distribusi sebanyak 21.140 dosis.
- Debit satu dosis saat IB dicatat; mutasi terhubung dengan rekam IB.
- Riwayat untuk 6.639 dosis pemakaian yang belum cocok nama dicatat sebagai belum dipetakan tanpa mengurangi saldo orang tertentu.
- Saldo dan riwayat transaksi tersedia pada halaman distribusi straw.
- Halaman master straw Vue menampilkan ringkasan per rumpun yang dapat dibuka ke batch, saldo per lokasi sesuai role, dan riwayat mutasi berdasarkan relasi `bull_straw_id`.
- Seeder stok diuji idempotent agar dapat dijalankan ulang tanpa menggandakan transaksi.

Rincian pekerjaan: [docs/PEKERJAAN_AKUN_DAN_STOK_STRAW.md](docs/PEKERJAAN_AKUN_DAN_STOK_STRAW.md).

## Verifikasi

- Uji terarah terbaru untuk multi-role, cakupan wilayah, dan alur akun: **9 lulus (80 assertion)**; `npm run build`, Pint, dan `git diff --check` lulus.
- Skenario 1.000 dosis Bali dari provinsi ke Gorontalo Utara dan Kota Gorontalo, lalu ke Reza dan Ratna, lulus. Gorontalo Utara membagi 200 dosis kepada Reza dan Ratna. Setelah satu IB masing-masing dan satu debit tambahan Reza, saldo Reza 98, Ratna 99, Gorontalo Utara 0 dan Kota Gorontalo 800.
- Uji penuh terakhir: **65 lulus, 1 gagal**. Tes daftar sapi keluar masih gagal pada ekspektasi teks “Inseminator Terakhir” (`test_cow_list_shows_exited_cows_after_active_cows`); masalah ini tidak terkait stok dan sudah ada sebelum perubahan ini.
- Pemeriksaan Pint untuk file ledger baru dan `git diff --check` lulus.

## Verifikasi VPS 26 Desember 2026

Migrasi mutasi, impor inventaris dan 12.642 catatan penggunaan sudah dijalankan di vps-baru. Halaman distribusi berhasil dirender dengan saldo gudang 19.614 dosis. Perbaikan setelah adb0f7e diterapkan langsung di VPS dan tersedia di ruang kerja lokal.

- Saldo awal 40.754 sudah mencakup 1.522 dosis master lama. Tambahan saldo tanpa batch 39.232. Penyaluran dari provinsi 21.140.
- Sisa kabupaten/kota 5.994 dan inseminator 9.143 setelah 6.003 pemakaian yang terpetakan. Sebanyak 6.639 pemakaian perlu pencocokan nama.
- Ada 39 saldo inseminator dan 5 saldo provinsi tanpa batch yang negatif. Setelah memasukkan batch master, selisih provinsi per rumpun adalah Bali −280, Angus −85, Brahman −232, Simental −230, PO −20. Perlu rekonsiliasi bukti penerimaan dan pemakaian.
- Skenario 1.000 dosis hanya dijalankan di database uji. Uji terarah lulus dengan 41 asersi.
