<!DOCTYPE html>
{{-- Warna sekolah ditulis di sini, bukan dipasang Vue sesudah halaman tampil,
     supaya tidak berkedip dari biru ke warna sekolah. Halaman ujian yang
     disimpan service worker ikut membawanya. --}}
<html lang="id" data-warna="{{ $page['props']['merek']['warna'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ $page['props']['merek']['aplikasi'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
