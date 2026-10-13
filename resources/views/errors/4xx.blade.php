@php
    $kode = $exception->getStatusCode();
    // Pesan asli hanya untuk 409, satu satunya yang ditulis aplikasi sendiri.
    // Pesan 404 bawaan Laravel menyebut nama model, jadi tidak pernah ditampilkan.
    $isi = match (true) {
        $kode === 409 && $exception->getMessage() !== '' => $exception->getMessage(),
        $kode === 403 => 'Anda tidak punya akses ke halaman ini.',
        $kode === 404 => 'Halaman tidak ditemukan.',
        $kode === 419 => 'Halaman kedaluwarsa. Coba lagi.',
        $kode === 429 => 'Terlalu sering. Tunggu sebentar.',
        default => 'Permintaan tidak bisa diproses.',
    };
@endphp
@include('errors.halaman', ['kode' => $kode, 'isi' => $isi])
