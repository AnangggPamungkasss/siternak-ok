@extends('layouts.app')

@section('title', 'Beranda Utama — SiTernak-OK Gorontalo')

@section('content')
<div class="stack">

    @if(auth()->check())
        @if(auth()->user()->isAdminProvinsi())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Selamat Datang, {{ auth()->user()->name }}</span>
                    <span class="badge badge-success"><i class="fa-solid fa-building-columns"></i> Admin Provinsi Gorontalo</span>
                </h1>
                <p class="page-header-sub">
                    Pusat pengawasan populasi ternak, rekam pelayanan Inseminasi Buatan (IB), dan pemantauan siklus kebuntingan terintegrasi pada seluruh <strong>6 Kabupaten &amp; Kota</strong> di Provinsi Gorontalo.
                </p>
            </div>
            <div class="page-header-actions tabular-nums">
                <span class="badge badge-neutral"><i class="fa-solid fa-cow text-primary"></i> {{ number_format($totalCows) }} Sapi</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-syringe text-info"></i> {{ number_format($totalIb) }} IB</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-baby-carriage text-teal"></i> {{ number_format($totalCalves) }} Pedet</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-user-tie text-warning"></i> {{ number_format($totalInseminators) }} Inseminator</span>
            </div>
        </section>

        @elseif(auth()->user()->isAdminKota())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Selamat Datang, {{ auth()->user()->name }}</span>
                    <span class="badge badge-teal"><i class="fa-solid fa-city"></i> Admin Kota Gorontalo</span>
                </h1>
                <p class="page-header-sub">
                    Sistem manajemen dan pemantauan peternakan wilayah Kota Gorontalo (<strong>9 Kecamatan &amp; 50 Kelurahan</strong>).
                </p>
            </div>
            <div class="page-header-actions tabular-nums">
                <span class="badge badge-neutral"><i class="fa-solid fa-cow text-teal"></i> {{ number_format($totalCows) }} Sapi Kota</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-syringe text-info"></i> {{ number_format($totalIb) }} IB</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-baby-carriage text-primary"></i> {{ number_format($totalCalves) }} Pedet</span>
            </div>
        </section>

        @elseif(auth()->user()->isAdminKabupaten())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Selamat Datang, {{ auth()->user()->name }}</span>
                    <span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Admin {{ auth()->user()->regency->name ?? 'Kabupaten' }}</span>
                </h1>
                <p class="page-header-sub">
                    Panel pengelolaan populasi peternakan Dinas Peternakan dan Kesehatan Hewan <strong>{{ auth()->user()->regency->name ?? 'Kabupaten' }}</strong>.
                </p>
            </div>
            <div class="page-header-actions tabular-nums">
                <span class="badge badge-neutral"><i class="fa-solid fa-cow text-info"></i> {{ number_format($totalCows) }} Sapi</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-syringe text-primary"></i> {{ number_format($totalIb) }} IB</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-users text-warning"></i> {{ number_format($totalFarmers) }} Peternak</span>
            </div>
        </section>

        @elseif(auth()->user()->isOperator())
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Selamat Bertugas, {{ auth()->user()->name }}</span>
                    <span class="badge badge-success"><i class="fa-solid fa-syringe"></i> Inseminator Lapangan</span>
                </h1>
                <p class="page-header-sub">
                    Pusat operasional pencatatan tindakan suntik Inseminasi Buatan (IB), pengecekan kode straw pejantan, dan konfirmasi jadwal milestone kebuntingan sapi.
                </p>
            </div>
            <div class="page-header-actions tabular-nums">
                <span class="badge badge-neutral"><i class="fa-solid fa-syringe text-primary"></i> {{ number_format($totalIb) }} IB Saya</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-cow text-info"></i> {{ number_format($totalCows) }} Sapi Binaan</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-baby-carriage text-teal"></i> {{ number_format($totalCalves) }} Pedet</span>
            </div>
        </section>
        @endif
    @else
        <section class="page-header">
            <div>
                <h1 class="page-header-title">
                    <span>Sistem Pemantauan Kebuntingan Sapi SiTernak-OK</span>
                </h1>
                <p class="page-header-sub">
                    Layanan informasi resmi Dinas Peternakan dan Perkebunan Provinsi Gorontalo untuk memantau siklus kebuntingan sapi betina 3 tahap (Hari ke-30, PKB Hari ke-90, dan Bulan ke-9), rekapitulasi pedet &amp; kelahiran, serta kinerja inseminator.
                </p>
            </div>
            <div class="page-header-actions tabular-nums">
                <span class="badge badge-neutral"><i class="fa-solid fa-cow text-primary"></i> {{ number_format($totalCows) }} Sapi Betina</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-syringe text-info"></i> {{ number_format($totalIb) }} Rekam IB</span>
                <span class="badge badge-neutral"><i class="fa-solid fa-baby-carriage text-teal"></i> {{ number_format($totalCalves) }} Pedet</span>
            </div>
        </section>
    @endif

    @if(auth()->check() && auth()->user()->isAdminProvinsi())
        <section class="stack-sm">
            <div>
                <h2 class="fw-bold" style="font-size: 16px;">Pusat Kontrol &amp; Administrasi Provinsi Gorontalo</h2>
                <p class="text-xs text-muted">Akses langsung ke data master peternak, struktur wilayah 6 Kabupaten/Kota, dan pengawasan sistem se-Provinsi.</p>
            </div>
            <div class="grid-3">
                <div class="card card-pad col-span-2 flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <span class="badge badge-success" style="align-self: flex-start;"><i class="fa-solid fa-chart-line"></i> Pemantauan Utama</span>
                        <h3 class="fw-bold" style="font-size: 15px;">Dashboard Pemantauan Kebuntingan se-Provinsi</h3>
                        <p class="text-xs text-muted">Pantau seluruh antrean konfirmasi milestone 3 hari, filter per Kabupaten/Kota atau petugas inseminator, serta verifikasi status kelahiran pedet secara langsung.</p>
                    </div>
                    <div>
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Buka Dashboard Provinsi</a>
                    </div>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-users text-primary"></i> Data Peternak se-Gorontalo</h3>
                        <p class="text-xs text-muted">Kelola data peternak lengkap dengan NIK KTP (opsional), kontak telepon, dan distribusi lokasi di 6 Kabupaten/Kota.</p>
                    </div>
                    <a href="{{ route('farmers.index') }}" class="btn btn-secondary btn-block">Buka Data Peternak</a>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-map-location-dot text-info"></i> Wilayah Administratif Gorontalo</h3>
                        <p class="text-xs text-muted">Struktur master 6 Kabupaten/Kota, 77 Kecamatan, serta 722 Desa dan Kelurahan di Provinsi Gorontalo.</p>
                    </div>
                    <a href="{{ route('regions.index') }}" class="btn btn-secondary btn-block">Kelola Wilayah Gorontalo</a>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-user-gear text-primary"></i> Kelola Pengguna &amp; Role</h3>
                        <p class="text-xs text-muted">Atur akun Admin Kota/Kabupaten dan Petugas Inseminator Lapangan, perbarui kata sandi, dan atur cakupan wilayah.</p>
                    </div>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-block">Kelola User &amp; Role</a>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-vial text-warning"></i> Database Straw Pejantan</h3>
                        <p class="text-xs text-muted">Katalog bibit straw pejantan unggul (Limosin, Simental, Brahman, PO) dari BBIB Singosari dan BIB Lembang.</p>
                    </div>
                    <a href="{{ route('straws.index') }}" class="btn btn-secondary btn-block">Buka Database Straw</a>
                </div>
            </div>
        </section>

    @elseif(auth()->check() && auth()->user()->isAdminKota())
        <section class="stack-sm">
            <div>
                <h2 class="fw-bold" style="font-size: 16px;">Pusat Kontrol Wilayah Kota Gorontalo</h2>
                <p class="text-xs text-muted">Menu operasional tata kelola peternakan perkotaan (9 Kecamatan &amp; 50 Kelurahan).</p>
            </div>
            <div class="grid-3">
                <div class="card card-pad col-span-2 flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 15px;">Dashboard Sapi Kota Gorontalo</h3>
                        <p class="text-xs text-muted">Pemantauan siklus kebuntingan sapi betina 3 tahap dan pengingat konfirmasi 3 hari di seluruh 9 Kecamatan Kota Gorontalo.</p>
                    </div>
                    <div>
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Buka Dashboard Kota</a>
                    </div>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-map-location-dot text-teal"></i> Kelola 50 Kelurahan Kota</h3>
                        <p class="text-xs text-muted">Data administratif 9 Kecamatan dan 50 Kelurahan resmi Pemerintah Kota Gorontalo.</p>
                    </div>
                    <a href="{{ route('regions.index') }}" class="btn btn-secondary btn-block">Buka 50 Kelurahan</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-users text-primary"></i> Data Peternak Kota Gorontalo</h3>
                        <p class="text-xs text-muted">Daftar peternak sapi per Kelurahan di Kota Gorontalo.</p>
                    </div>
                    <a href="{{ route('farmers.index') }}" class="btn btn-secondary btn-block">Buka Peternak Kota</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-user-gear text-info"></i> Operator &amp; Inseminator Kota</h3>
                        <p class="text-xs text-muted">Kelola akun petugas inseminator lapangan khusus wilayah Kota Gorontalo.</p>
                    </div>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-block">Kelola User Kota</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-file-invoice text-warning"></i> Laporan Kelahiran Pedet</h3>
                        <p class="text-xs text-muted">Rekapitulasi kelahiran pedet perkotaan dengan fitur ekspor PDF dan Excel.</p>
                    </div>
                    <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-block">Buka Laporan Kota</a>
                </div>
            </div>
        </section>

    @elseif(auth()->check() && auth()->user()->isAdminKabupaten())
        <section class="stack-sm">
            <div>
                <h2 class="fw-bold" style="font-size: 16px;">Pusat Kontrol Dinas Peternakan &amp; Keswan {{ auth()->user()->regency->name ?? 'Kabupaten' }}</h2>
                <p class="text-xs text-muted">Manajemen data peternakan, wilayah desa &amp; kecamatan, serta pengawasan inseminator lokal.</p>
            </div>
            <div class="grid-3">
                <div class="card card-pad col-span-2 flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 15px;">Dashboard Sapi {{ auth()->user()->regency->name ?? '' }}</h3>
                        <p class="text-xs text-muted">Pemantauan siklus kebuntingan dan konfirmasi milestone sapi betina di cakupan wilayah {{ auth()->user()->regency->name ?? '' }}.</p>
                    </div>
                    <div>
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Buka Dashboard {{ auth()->user()->regency->name ?? 'Lokal' }}</a>
                    </div>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-users text-primary"></i> Peternak {{ auth()->user()->regency->name ?? 'Lokal' }}</h3>
                        <p class="text-xs text-muted">Kelola data peternak lokal dan distribusi sapi indukan.</p>
                    </div>
                    <a href="{{ route('farmers.index') }}" class="btn btn-secondary btn-block">Data Peternak Lokal</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-user-gear text-teal"></i> Operator &amp; Inseminator Lokal</h3>
                        <p class="text-xs text-muted">Kelola data petugas IB yang bertugas di cakupan wilayah {{ auth()->user()->regency->name ?? '' }}.</p>
                    </div>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-block">Kelola Operator Lokal</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-file-invoice text-warning"></i> Laporan Kelahiran Pedet</h3>
                        <p class="text-xs text-muted">Rekapitulasi kelahiran anak sapi lokal dan ekspor laporan PDF serta Excel.</p>
                    </div>
                    <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-block">Buka Laporan Kelahiran</a>
                </div>
            </div>
        </section>

    @elseif(auth()->check() && auth()->user()->isOperator())
        <section class="stack-sm">
            <div>
                <h2 class="fw-bold" style="font-size: 16px;">Pusat Kerja Operasional Inseminator Lapangan</h2>
                <p class="text-xs text-muted">Pencatatan rekam suntik IB baru, pengecekan straw pejantan, dan pengingat konfirmasi kebuntingan.</p>
            </div>
            <div class="grid-3">
                <div class="card card-pad col-span-2 flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <span class="badge badge-success" style="align-self: flex-start;">Tugas Utama Lapangan</span>
                        <h3 class="fw-bold" style="font-size: 15px;">Pendaftaran IB &amp; Sapi Induk Baru</h3>
                        <p class="text-xs text-muted">Rekam tindakan suntik Inseminasi Buatan (IB) baru pada sapi indukan peternak dengan formulasi NIK otomatis dan jadwal milestone 30, 90, 245, hingga 283 hari.</p>
                    </div>
                    <div>
                        <a href="{{ route('cows.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Input Pendaftaran IB Baru</a>
                    </div>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-bell text-warning"></i> Pengingat Konfirmasi (3 Hari)</h3>
                        <p class="text-xs text-muted">Konfirmasi status kebuntingan (YA / TIDAK) untuk sapi binaan yang memasuki batas 3 hari masa milestone.</p>
                    </div>
                    <a href="{{ route('confirmations.index') }}" class="btn btn-warning btn-block">Buka Konfirmasi</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-vial text-teal"></i> Database Straw Pejantan</h3>
                        <p class="text-xs text-muted">Cari kode straw, jenis ras pejantan, dan produsen semen beku resmi sebelum melakukan inseminasi.</p>
                    </div>
                    <a href="{{ route('straws.index') }}" class="btn btn-secondary btn-block">Lihat Straw Pejantan</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-cow text-info"></i> Direktori Sapi Betina IB</h3>
                        <p class="text-xs text-muted">Lihat riwayat lengkap sapi binaan, catatan siklus kebuntingan, dan silsilah indukan.</p>
                    </div>
                    <a href="{{ route('cows.index') }}" class="btn btn-secondary btn-block">Buka Direktori Sapi</a>
                </div>
                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-baby-carriage text-primary"></i> Data Anak Sapi (Pedet)</h3>
                        <p class="text-xs text-muted">Daftar anak sapi yang lahir dari hasil pelayanan IB dan promosi sapi siap IB.</p>
                    </div>
                    <a href="{{ route('calves.index') }}" class="btn btn-secondary btn-block">Buka Data Pedet</a>
                </div>
            </div>
        </section>

    @else
        <section class="stack-sm">
            <div>
                <h2 class="fw-bold" style="font-size: 16px;">Layanan Informasi &amp; Pemantauan Publik</h2>
                <p class="text-xs text-muted">Pilih menu di bawah untuk memantau data populasi secara langsung (Mode Lihat Publik) atau masuk ke akun petugas.</p>
            </div>
            <div class="grid-3">
                <div class="card card-pad col-span-2 flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <span class="badge badge-success" style="align-self: flex-start;">Akses Publik Terbuka</span>
                        <h3 class="fw-bold" style="font-size: 15px;">Dashboard Pemantauan Kebuntingan &amp; HPL Sapi</h3>
                        <p class="text-xs text-muted">Pantau statistik populasi sapi betina produktif, jadwal milestone kebuntingan 30, 90, dan 245 hari, serta estimasi Hari Perkiraan Lahir (HPL 283 hari) di 6 Kabupaten dan Kota Provinsi Gorontalo.</p>
                    </div>
                    <div>
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Buka Dashboard Pemantauan</a>
                    </div>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-user-shield text-warning"></i> Masuk Akun Petugas &amp; Admin</h3>
                        <p class="text-xs text-muted">Akses khusus Operator Inseminator Lapangan, Admin Kabupaten/Kota, dan Admin Provinsi.</p>
                    </div>
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-block"><i class="fa-solid fa-right-to-bracket"></i> Masuk ke Akun Pengelola</a>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-file-invoice text-teal"></i> Rekapan Kelahiran Bulanan</h3>
                        <p class="text-xs text-muted">Rekapitulasi kelahiran pedet bulanan, metrik CR % dan CvR %, serta unduh laporan PDF dan Excel.</p>
                    </div>
                    <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-block">Lihat Rekapan Kelahiran</a>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-trophy text-warning"></i> Peringkat Kinerja Inseminator</h3>
                        <p class="text-xs text-muted">Daftar capaian petugas inseminator lapangan berdasarkan jumlah pelayanan IB dan tingkat keberhasilan.</p>
                    </div>
                    <a href="{{ route('reports.inseminators') }}" class="btn btn-secondary btn-block">Lihat Peringkat Inseminator</a>
                </div>

                <div class="card card-pad flex-between" style="flex-direction: column; align-items: stretch; gap: 14px;">
                    <div class="stack-xs">
                        <h3 class="fw-bold" style="font-size: 14px;"><i class="fa-solid fa-baby-carriage text-info"></i> Direktori Anak Sapi (Pedet)</h3>
                        <p class="text-xs text-muted">Data anak sapi hasil Inseminasi Buatan lengkap dengan filter ras dan silsilah induk sapi.</p>
                    </div>
                    <a href="{{ route('calves.index') }}" class="btn btn-secondary btn-block">Lihat Data Anak Sapi</a>
                </div>
            </div>
        </section>
    @endif

</div>
@endsection
