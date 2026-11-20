<?php

// Catatan pembaruan yang muncul sendiri di layar guru dan operator begitu
// versi baru terpasang, keputusan pemilik produk 19 November 2026. Tidak ada
// yang menulisnya di layar. Setiap perubahan yang terlihat di layar guru atau
// operator menambah satu butir di paling atas, ditulis bersama fiturnya.
//
// Tiap butir: id berupa tanggal pemasangan (akhiran -2 untuk yang kedua di
// hari yang sama), lalu daftar halaman kartu untuk guru dan untuk operator.
// Peran yang daftarnya kosong tidak dikabari. Satu halaman satu hal baru:
// ikon (nama di Komponen/Ikon.vue, bawaannya lonceng), judul pendek, dan isi
// satu atau dua kalimat bahasa sekolah, bukan istilah teknis.
//
// Di folder config supaya ikut tersimpan oleh php artisan optimize saat
// dipasang, jadi pesannya terbaca begitu versi baru jalan.
return [
    [
        'id' => '2026-11-20',
        'guru' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau lebih ringkas',
                'isi' => 'Mapel, ruang, jam, dan token kini ada di satu kartu di atas, lengkap dengan langkah 1 sampai 3. Siswa bernomor dan bisa dicari namanya.',
            ],
            [
                'ikon' => 'centang',
                'judul' => 'Daftar hadir lebih cepat',
                'isi' => 'Tekan Belum dicentang untuk melihat siswa yang belum ada. Jumlah hadir dan tombol Buka sesi sekarang di bawah layar.',
            ],
        ],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau lebih ringkas',
                'isi' => 'Mapel, ruang, jam, dan token kini ada di satu kartu di atas, lengkap dengan langkah 1 sampai 3. Siswa bernomor dan bisa dicari namanya.',
            ],
        ],
    ],
    [
        'id' => '2026-11-19-3',
        'guru' => [
            [
                'ikon' => 'salin',
                'judul' => 'Soal tidak tersimpan dua kali',
                'isi' => 'Soal yang isinya sama persis dengan soal di paket ini tidak disimpan lagi, juga saat sinyal lemah atau berkas Excel terunggah dua kali.',
            ],
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar pembaruan per halaman',
                'isi' => 'Kabar seperti ini sekarang dibaca satu per satu. Tekan Berikutnya untuk lanjut.',
            ],
        ],
        'operator' => [
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar pembaruan per halaman',
                'isi' => 'Kabar seperti ini sekarang dibaca satu per satu. Tekan Berikutnya untuk lanjut.',
            ],
        ],
    ],
    [
        'id' => '2026-11-19-2',
        'guru' => [
            [
                'ikon' => 'gambar',
                'judul' => 'Gambar langsung di pilihan jawaban',
                'isi' => 'Gambar kini tampil di dalam kotak pilihan, jadi soal lebih mudah dibaca. Ketuk gambarnya untuk mengganti.',
            ],
        ],
        'operator' => [
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar setiap ada pembaruan',
                'isi' => 'Kabar seperti ini muncul sendiri setiap aplikasi diperbarui.',
            ],
        ],
    ],
    [
        'id' => '2026-11-19',
        'guru' => [
            ['ikon' => 'gambar', 'judul' => 'Gambar di pilihan jawaban', 'isi' => 'Pilihan jawaban bisa diberi gambar, juga lewat template Excel di baris A sampai E.'],
            ['ikon' => 'geser', 'judul' => 'Seret untuk mengurutkan', 'isi' => 'Soal di daftar soal bisa diseret untuk mengubah urutan.'],
            ['ikon' => 'salin', 'judul' => 'Salin soal', 'isi' => 'Soal bisa disalin lewat tombol Salin di daftar soal.'],
            ['ikon' => 'ulang', 'judul' => 'Urungkan', 'isi' => 'Soal yang terlanjur dikeluarkan bisa dikembalikan lewat tombol Urungkan.'],
            ['ikon' => 'centang', 'judul' => 'Pilihan kembar ditandai', 'isi' => 'Pilihan jawaban yang isinya sama ditandai sebelum disimpan.'],
        ],
        'operator' => [
            ['ikon' => 'gambar', 'judul' => 'Gambar di Periksa paket', 'isi' => 'Periksa paket menampilkan gambar di pilihan jawaban.'],
        ],
    ],
];
