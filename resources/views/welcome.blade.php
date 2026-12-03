<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiTernak-OK | Dinas Peternakan dan Perkebunan Provinsi Gorontalo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body class="auth-page">
    <main class="auth-container card card-pad stack">
        <div class="flex-row" style="gap: 14px;">
            <div class="auth-logo" style="margin-bottom: 0;">
                <i class="fa-solid fa-cow" aria-hidden="true"></i>
            </div>
            <div>
                <h1 class="auth-title" style="font-size: 20px;">SiTernak-OK Gorontalo</h1>
                <p class="text-xs fw-bold text-primary" style="text-transform: uppercase;">Dinas Peternakan dan Perkebunan Provinsi Gorontalo</p>
            </div>
        </div>

        <p class="text-sm text-muted">
            Sistem Informasi Pemantauan Inseminasi Buatan (IB), Pemeriksaan Kebuntingan (PKB 30/90/245 Hari), dan Rekapitulasi Kelahiran Pedet terintegrasi untuk 6 Kabupaten dan Kota di Provinsi Gorontalo.
        </p>

        <div class="grid-2">
            <a href="{{ route('home') }}" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>Beranda Utama</span>
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-lg">
                <i class="fa-solid fa-chart-pie text-primary" aria-hidden="true"></i>
                <span>Buka Dashboard</span>
            </a>
        </div>
    </main>
</body>
</html>
