<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Daftar Hadir · SiTernak-OK</title>
    <link rel="icon" href="{{ asset('icon-siternak.png') }}">
    @vite('resources/js/attendance.js')
</head>
<body>
    <div id="attendance" data-props="{{ json_encode($props) }}"></div>
    <noscript>Aktifkan JavaScript untuk membuka daftar hadir.</noscript>
</body>
</html>
