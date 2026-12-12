# Alur Sistem SiTernak-OK

Rancangan ini mengikuti perjalanan satu sapi betina dari pendataan peternak, inseminasi buatan (IB), dan pemantauan kebuntingan hingga kelahiran pedet. Satu peternak bisa memiliki banyak sapi. Setiap sapi memakai satu identitas ternak sepanjang hidupnya, termasuk saat berpindah pemilik.

## Master Peternak — sapi, IB, dan keturunan

Buka satu peternak untuk melihat daftar sapi dan riwayatnya. Tiap sapi menampilkan **status keberadaan** dan **status IB/kebuntingan** secara terpisah. Sapi serta pedet yang sudah dijual tetap tampil di riwayat dengan penanda **Dijual**.

| Contoh | Ringkasan di daftar sapi | Aksi berikutnya |
|---|---|---|
| **Sapi A** | Masih dipelihara · Belum pernah IB | Catat IB ke-1 pada profil sapi ini. |
| **Sapi B** | IB ke-1 tercatat · hasil menunggu pemeriksaan, gagal, atau bunting terkonfirmasi | Buka riwayat IB ke-1 untuk melihat hasil dan kelanjutan pemantauan. |

```mermaid
flowchart TD
    P["Master Peternak"] --> A["Sapi A · Belum pernah IB"]
    P --> B["Sapi B · IB ke-1 tercatat"]
    A --> A1["Catat IB ke-1 pada NIK sapi yang sama"]
    B --> H{"Hasil pemeriksaan IB ke-1"}
    H -->|Belum diperiksa| W["Menunggu hasil pemeriksaan"]
    H -->|Gagal atau tidak bunting| F["Simpan hasil dan catat IB berikutnya jika sapi siap"]
    H -->|Bunting terkonfirmasi| S{"Keberadaan induk"}
    S -->|Dijual| J["Catat penjualan induk dan simpan riwayat IB"]
    S -->|Masih dipelihara| M["Pantau hingga jadwal kelahiran"]
    M --> K{"Hasil konfirmasi kelahiran"}
    K -->|Belum ada laporan| C["Tetap menunggu konfirmasi"]
    K -->|Kelahiran dikonfirmasi| D["Buat data pedet dari IB yang menghasilkan kelahiran"]
    K -->|Kelahiran gagal| G["Catat hasil dan tutup pemantauan"]
    D --> E{"Keberadaan pedet"}
    E -->|Masih dipelihara| N["Tampilkan status pedet dan silsilah"]
    E -->|Dijual| R["Catat penjualan pedet dan pertahankan silsilah"]
```

**Detail pedet.** Tampilkan NIK pedet, tanggal lahir aktual, jenis kelamin, kondisi, dan status keberadaan. Silsilah dimulai dari **induk** (nama dan NIK sapi), **IB yang menghasilkan kelahiran** (nomor dan tanggal IB), serta **identitas pejantan** (kode bull dan kode batch straw yang tercatat). Jika data pejantan kosong, tampilkan **Belum tercatat**.

**Penjualan.** Tanggal dan status penjualan induk dicatat pada data induk. Penjualan pedet dicatat pada data pedet. Jika induk dijual saat bunting dan kelahiran belum diketahui, riwayat IB tetap memuat hasil pemeriksaan terakhir dan status kelahiran ditampilkan sebagai **Belum diketahui**. Kelanjutan pemantauan mengikuti cakupan pemilik baru sebagaimana dirinci pada bagian status sapi.

**Kondisi aplikasi saat ini.** Hubungan peternak–sapi, riwayat IB, penanda sapi keluar, dan hubungan pedet dengan induk serta rekam IB sudah tersedia. Tampilan terpadu dari Master Peternak, aksi IB pertama pada sapi terdaftar, dan status penjualan pedet masih perlu dikembangkan.

## Alur utama

```mermaid
flowchart TD
    A[Daftarkan peternak dan sapi betina] --> B[Pilih straw dan cek silsilah induk serta pejantan]
    B --> C{Hasil cek silsilah}
    C -->|Kerabat dekat| D[Tahan pasangan dan pilih pejantan lain]
    D --> B
    C -->|Data kurang| E[Verifikasi silsilah atau pilih pejantan lain]
    E --> B
    C -->|Lolos pemeriksaan| F[Catat percobaan IB dan tanggal pelaksanaan]
    F --> G[Pemeriksaan sekitar hari ke-30 dan PKB sekitar hari ke-90]
    G -->|Belum diperiksa| G
    G -->|Tidak bunting atau kehilangan kebuntingan| H[Tutup percobaan dan kosongkan usia kebuntingan aktif]
    H --> I{Sudah tiga percobaan tanpa hasil?}
    I -->|Belum dan dinyatakan siap IB| B
    I -->|Sudah| J[Evaluasi petugas sebelum IB berikutnya]
    J -->|Dinyatakan siap IB lanjutan| B
    G -->|Bunting terkonfirmasi| K[Pantau sampai sekitar bulan ke-9]
    K -->|Kehilangan kebuntingan| H
    G -->|Induk mati atau dijual| L[Catat kejadian pada riwayat induk]
    K -->|Induk mati atau dijual| L
    L -->|Pindah pemilik dalam cakupan| M[Alihkan pemilik dan lanjutkan pemantauan pada tahap yang sama]
    L -->|Mati atau keluar cakupan| N[Akhiri pemantauan dan simpan riwayat]
    K -->|Kelahiran dikonfirmasi| O[Catat kelahiran dan hubungkan pedet dengan induk serta pejantan]
    O --> P[Induk masuk masa pascamelahirkan]
    P -->|Dinyatakan siap untuk siklus baru| B
```

## Percobaan IB dan tahap pemantauan

| Yang dicatat | Alur yang diusulkan |
|---|---|
| **Nomor percobaan IB** | IB ke-1, ke-2, ke-3, dan seterusnya. Nomor naik ketika IB berikutnya benar-benar dilakukan. Simpan tanggal IB, sapi, kode bull, batch straw, dan petugas untuk setiap percobaan. |
| **Tahap pemantauan** | Setiap percobaan mulai dari pemeriksaan awal sekitar hari ke-30, dilanjutkan Pemeriksaan Kebuntingan (PKB) sekitar hari ke-90, lalu persiapan kelahiran sekitar bulan ke-9 jika kebuntingan berlanjut. Jadwal ini merupakan pengingat sistem. |
| **Tidak bunting pada bulan 1–3** | Tutup percobaan dengan hasil **Tidak Bunting** dan tanggal pemeriksaan. Kosongkan usia kebuntingan aktif dan tampilkan `0 bulan` jika layar perlu angka. Bila petugas menyatakan sapi siap kembali, buat IB baru dengan nomor berikutnya dan mulai lagi dari pemeriksaan awal. |
| **Kehilangan kebuntingan** | Jika sebelumnya sudah terkonfirmasi bunting, catat **Kehilangan Kebuntingan** beserta tanggal dan catatan. Tutup pemantauan pada percobaan tersebut. Petugas menentukan kapan sapi siap untuk IB lanjutan. |
| **Belum ada pemeriksaan** | Tampilkan **Menunggu Pemeriksaan** atau **Pemeriksaan Terlambat**. Kalender memicu pengingat. Status **Bunting Terkonfirmasi** mengikuti hasil yang dicatat petugas. |
| **Keputusan setelah tiga percobaan** | Sediakan alur IB ke-1 sampai ke-3 bila percobaan sebelumnya gagal. Jika sapi bunting pada IB pertama atau kedua, lanjutkan pemantauan kehamilannya. Bila tiga percobaan dalam siklus yang sama berakhir tanpa kebuntingan yang berlanjut, tandai **Perlu Evaluasi** sebelum IB ke-4. |

**Contoh.** IB ke-1 diperiksa pada hari ke-30 dan hasilnya tidak bunting. Riwayat tetap menampilkan **IB ke-1 · Tidak Bunting**. Setelah sapi siap, petugas mencatat **IB ke-2**. Pengingat hari ke-30 dan hari ke-90 dihitung dari tanggal IB ke-2. Jika berhasil, petugas memantau kebuntingan sampai kelahiran. Setelah induk dinyatakan siap lagi, siklus reproduksi baru dimulai dan nomor riwayat IB tetap berurutan. Hitungan tiga percobaan untuk evaluasi berlaku dalam satu siklus.

Pemeriksaan kebuntingan mengandalkan hasil pemeriksaan, dan kebuntingan sapi umumnya berlangsung sekitar sembilan bulan. Tiga percobaan dipakai sebagai titik evaluasi dalam rancangan ini. [University of Wisconsin Extension](https://livestock.extension.wisc.edu/articles/determining-cattle-pregnancy-status/) · [Merck Veterinary Manual](https://www.merckvetmanual.com/management-and-nutrition/management-of-reproduction-cattle/embryo-transfer-in-cattle)

## Status sapi saat dipantau

Status kepemilikan dan keberadaan sapi disimpan terpisah dari hasil reproduksi. Dengan begitu, sapi bisa tercatat **Dijual** pada riwayat pemilik lama dan tetap **Bunting** pada riwayat reproduksinya.

| Kejadian | Dampak pada pemantauan dan laporan |
|---|---|
| **Mati** | Catat tanggal, petugas, dan keterangan. Hentikan pengingat serta tutup pemantauan aktif dengan alasan **Induk Mati**. Simpan hasil pemeriksaan terakhir beserta riwayat IB. |
| **Dijual ke peternak yang tercatat** | Catat tanggal dan pemilik lama serta pemilik baru. Pertahankan identitas sapi dan percobaan IB yang sedang berjalan. Pemantauan berlanjut dari tahap yang sama di bawah pemilik baru. |
| **Dijual keluar cakupan** | Catat tanggal dan alasan **Keluar Pemantauan**. Hentikan pengingat untuk pemilik lama. Simpan status kebuntingan terakhir sebagai riwayat. |
| **Melahirkan** | Simpan tanggal dan hasil kelahiran. Hubungkan pedet dengan identitas induk, percobaan IB, dan pejantan. Ubah status induk menjadi **Pascamelahirkan** sampai petugas menyatakan siap untuk siklus berikutnya. |

Laporan memisahkan **Tidak Bunting**, **Kehilangan Kebuntingan**, **Induk Mati**, **Dijual/Keluar Pemantauan**, dan **Melahirkan**. Penjualan dan kematian induk dilaporkan sebagai kejadian tersendiri agar angka kegagalan IB bisa ditelusuri.

## Kode bull dan pemeriksaan silsilah

1. **Kenali pejantan.** `Kode bull` merujuk pada identitas pejantan di master data. `Kode batch` merujuk pada produksi straw. Dua straw dengan batch berbeda bisa berasal dari pejantan yang sama. Jika kode katalog bisa berulang antarpenyedia, petakan kode beserta penyedianya ke satu identitas pejantan di sistem.
2. **Simpan garis induk dan pejantan.** Pedet menyimpan hubungan ke induk dan pejantan dari IB yang menghasilkan kelahirannya. Simpan rujukan ayah dan ibu untuk sapi yang silsilahnya diketahui. Saat pedet betina masuk kelompok indukan, silsilahnya tetap ikut terbawa.
3. **Periksa sebelum mencatat IB.** Bandingkan leluhur induk dengan leluhur pejantan dari straw yang dipilih. Contohnya, jika data menunjukkan pejantan itu adalah ayah dari sapi betina yang akan di-IB, tampilkan peringatan dan minta petugas memilih pejantan lain. Untuk hubungan lain, aturan mengenai kedalaman silsilah dan tindakan atas peringatan perlu disepakati dengan penanggung jawab teknis.
4. **Tampilkan tingkat kepastian.** Tampilkan hasil seperti **Kerabat dekat terdeteksi**, **Kerabat dekat tidak ditemukan pada data yang diperiksa**, atau **Data silsilah belum lengkap**. Pada kasus data kurang, petugas bisa melengkapi identitas atau memilih straw lain sebelum mencatat hasil verifikasi.

Perkawinan antarternak berkerabat dapat menurunkan performa reproduksi. Penilaian dari silsilah bergantung pada kedalaman dan kelengkapan data kedua jalur. Peringatan di SiTernak menunjukkan hubungan yang tercatat dan tidak memberi persentase peluang gagal IB. [BREEDPLAN, Managing Inbreeding Within a Seedstock Beef Breeding Enterprise](https://breedplan.une.edu.au/media/eq3mdjjt/managinginbreeding.pdf)

## Hubungan dengan aplikasi sekarang

| Fitur | Kondisi |
|---|---|
| Peternak, sapi, percobaan IB berulang, kode bull, dan pedet | Sudah tercatat di aplikasi. Penomoran IB mengikuti riwayat tiap sapi. Lihat [model sapi](app/Models/Cow.php#L103) dan [pencatatan hasil kebuntingan](app/Http/Controllers/PregnancyController.php#L374). |
| Tahap pemantauan berdasarkan jadwal | Sudah ada. Kode saat ini bisa memajukan tahap otomatis. Aturan **bunting terkonfirmasi hanya dari hasil pemeriksaan** pada rancangan ini memerlukan perubahan logika. Lihat [model kebuntingan](app/Models/PregnancyRecord.php#L277). |
| Pemisahan hasil IB gagal dan kehilangan kebuntingan, evaluasi setelah tiga percobaan, serta status dijual dan mati | Bagian pengembangan dari rancangan ini. Alur perlu menyimpan kejadian, petugas pencatat, dan akibatnya terhadap pengingat serta laporan. |
| Pemeriksaan kerabat dekat sebelum IB | Master straw dan kode bull sudah ada. Penyimpanan silsilah dua jalur dan pemeriksaan kerabat sebelum IB merupakan bagian pengembangan. Lihat [model straw](app/Models/BullStraw.php). |
