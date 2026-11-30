<!DOCTYPE html>
{{-- Warna sekolah ditulis di sini, bukan dipasang Vue sesudah halaman tampil,
     supaya tidak berkedip dari biru ke warna sekolah. Halaman ujian yang
     disimpan service worker ikut membawanya. Mode gelap juga, hanya untuk
     staf, lihat resources/js/tema.js. --}}
@php($gelap = in_array($page['props']['pengguna']['peran'] ?? null, ['operator', 'guru', 'superadmin'], true) && request()->cookie('tema') === 'gelap')
<html lang="id" data-warna="{{ $page['props']['merek']['warna'] }}"{!! $gelap ? ' data-tema="gelap"' : '' !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Chrome tidak menawarkan terjemahan. Soal Bahasa Inggris dulu bisa
         diterjemahkan di tempat tanpa keluar halaman ujian. --}}
    <meta name="google" content="notranslate">
    <title inertia>{{ $page['props']['merek']['aplikasi'] }}</title>
    {{-- Tanpa logo diisi bulatan huruf oleh merek.js. data:, mencegah browser
         meminta favicon.ico yang kosong. --}}
    <link rel="icon" href="{{ $page['props']['merek']['logo'] ?? 'data:,' }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia

    {{-- Pop up memuat, ditampilkan memuat.js. Di luar aplikasi Vue supaya
         tidak ikut dipasang ulang setiap pindah halaman. --}}
    <div class="popup-memuat" role="status">
        <div class="kartu-memuat"><span class="putaran-memuat"></span>Mohon tunggu</div>
    </div>
</body>
</html>
