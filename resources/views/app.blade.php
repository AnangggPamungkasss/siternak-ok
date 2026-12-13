<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard · SiTernak-OK</title>
    <link rel="icon" href="{{ asset('icon-siternak.png') }}">
    @vite('resources/js/dashboard.js')
    @inertiaHead
</head>
<body>
    @inertia
    <noscript><a href="{{ route('dashboard', ['classic' => 1]) }}">Buka tampilan klasik</a></noscript>
    <aside role="status" id="mobile-push-toast" class="hidden">
        <strong id="mobile-push-toast-title"></strong>
        <p id="mobile-push-toast-body"></p>
        <small id="mobile-push-toast-channel"></small>
        <a id="mobile-push-toast-link" href="{{ route('confirmations.index') }}">Buka konfirmasi</a>
        <button onclick="window.SiTernakNotifier.hideToast()">Tutup</button>
    </aside>
    @include('layouts.notifier')
</body>
</html>
