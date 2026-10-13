@php
    $kode = $exception->getStatusCode();
    // Pesan asli 5xx tidak pernah ditampilkan, karena bisa berisi rincian dalam.
    $isi = $kode === 503 ? 'Sedang perawatan. Coba lagi nanti.' : 'Server bermasalah. Coba lagi nanti.';
@endphp
@include('errors.halaman', ['kode' => $kode, 'isi' => $isi])
