<?php

// Catatan pembaruan yang muncul sendiri di layar guru dan operator begitu
// versi baru terpasang, keputusan pemilik produk 19 November 2026. Tidak ada
// yang menulisnya di layar. Setiap perubahan yang terlihat di layar guru atau
// operator menambah satu butir di paling atas, ditulis bersama fiturnya.
//
// Tiap butir: id berupa tanggal pemasangan (akhiran -2 untuk yang kedua di
// hari yang sama), lalu kalimat pendek untuk guru
// dan untuk operator. Peran yang daftarnya kosong tidak dikabari. Kalimatnya
// bahasa sekolah, bukan istilah teknis, satu hal satu kalimat.
//
// Di folder config supaya ikut tersimpan oleh php artisan optimize saat
// dipasang, jadi pesannya terbaca begitu versi baru jalan.
return [
    [
        'id' => '2026-11-19-2',
        'guru' => [
            'Gambar pilihan jawaban tampil di dalam kotak pilihannya. Ketuk gambarnya untuk mengganti.',
            'Kabar pembaruan seperti ini muncul sendiri setiap aplikasi diperbarui.',
        ],
        'operator' => [
            'Kabar pembaruan seperti ini muncul sendiri setiap aplikasi diperbarui.',
        ],
    ],
    [
        'id' => '2026-11-19',
        'guru' => [
            'Pilihan jawaban bisa diberi gambar, juga lewat template Excel di baris A sampai E.',
            'Soal di daftar soal bisa diseret untuk mengubah urutan.',
            'Soal bisa disalin lewat tombol Salin di daftar soal.',
            'Soal yang terlanjur dikeluarkan bisa dikembalikan lewat tombol Urungkan.',
            'Pilihan jawaban yang isinya sama ditandai sebelum disimpan.',
        ],
        'operator' => [
            'Periksa paket menampilkan gambar di pilihan jawaban.',
        ],
    ],
];
