<?php

// Catatan pembaruan yang muncul sendiri di layar guru dan operator begitu
// versi baru terpasang, keputusan pemilik produk 19 November 2026. Tidak ada
// yang menulisnya di layar. Setiap perubahan yang terlihat di layar guru atau
// operator menambah satu butir di paling atas, ditulis bersama fiturnya.
//
// Tiap butir:
// - id: tanggal pemasangan, akhiran -2 untuk yang kedua di hari yang sama.
// - versi: angka belakang naik satu tiap butir baru (1.3 lalu 1.4). Angka
//   depan hanya naik untuk perubahan besar atas keputusan pemilik produk.
// - guru dan operator: daftar halaman kartu. Peran yang daftarnya kosong
//   tidak dikabari.
//
// Satu halaman satu hal baru: ikon (nama di Komponen/Ikon.vue, bawaannya
// lonceng), judul paling banyak lima kata, lalu isi 1 sampai 3 poin. Tiap poin
// satu frasa pendek tanpa titik di akhir, menyebut apa yang berubah dan di
// mana, dalam bahasa sekolah. PesanPembaruanTest menjaga panjangnya.
//
// Di folder config supaya ikut tersimpan oleh php artisan optimize saat
// dipasang, jadi pesannya terbaca begitu versi baru jalan.
return [
    [
        'id' => '2026-12-15-5',
        'versi' => '2.03',
        'guru' => [
            [
                'ikon' => 'kelas',
                'judul' => 'Kelas langsung sesuai jurusan',
                'isi' => [
                    'Pilih jurusan di Paket baru, kelas lain tidak tampil',
                    'Kelas yang dilepas tidak tercentang lagi sendiri',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-15-4',
        'versi' => '2.02',
        'guru' => [
            [
                'ikon' => 'mapel',
                'judul' => 'Mapel sesuai jenjang',
                'isi' => [
                    'Daftar mapel hanya berisi mapel kelas yang dipilih',
                    'Berlaku di Paket baru dan Ambil buku nilai',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'mapel',
                'judul' => 'Mapel punya jenjang kelas',
                'isi' => [
                    'Ketuk X, XI, atau XII di daftar Mata pelajaran',
                    'Langsung tersimpan tanpa membuka Ubah',
                    'Template Excel mapel mendapat kolom JENJANG',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-15-3',
        'versi' => '2.01',
        'guru' => [
            [
                'ikon' => 'paket',
                'judul' => 'Paket baru lebih jelas',
                'isi' => [
                    'Jumlah kelas dan siswa tertulis di tiap jurusan',
                    'Ringkasan paket selalu terlihat di samping',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-15-2',
        'versi' => '2.00',
        'guru' => [
            [
                'ikon' => 'beranda',
                'judul' => 'Tampilan seragam di semua halaman',
                'isi' => [
                    'Saringan dan cari kini di dalam kotak daftar',
                    'Daftar panjang dibagi per halaman',
                    'Rekap nilai lebih terang dan rapi',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'beranda',
                'judul' => 'Tampilan seragam di semua halaman',
                'isi' => [
                    'Saringan dan cari kini di dalam kotak daftar',
                    'Daftar panjang dibagi per halaman',
                    'Letak menu tertulis di atas judul halaman',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-15',
        'versi' => '1.99',
        'guru' => [
            [
                'ikon' => 'lanjut',
                'judul' => 'Gerak lebih halus',
                'isi' => [
                    'Pindah halaman memudar halus',
                    'Tombol sedikit mengecil saat ditekan',
                    'Baris daftar meluncur saat disaring',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'paket',
                'judul' => 'Paket soal baru',
                'isi' => [
                    'Satu daftar dengan saring cepat dan urutan',
                    'Paket yang perlu diperhatikan paling atas',
                    'Soal melebihi kuota bertanda kuning',
                ],
            ],
            [
                'ikon' => 'lanjut',
                'judul' => 'Gerak lebih halus',
                'isi' => [
                    'Pindah halaman memudar halus',
                    'Tombol sedikit mengecil saat ditekan',
                    'Baris daftar meluncur saat disaring',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-14',
        'versi' => '1.98',
        'guru' => [
            [
                'ikon' => 'menu',
                'judul' => 'Menu samping baru',
                'isi' => [
                    'Menu putih dengan logo sekolah di atas',
                    'Ketuk nama Anda di bawah untuk Akun saya',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'beranda',
                'judul' => 'Beranda baru',
                'isi' => [
                    'Alur kerja ujian berjajar enam langkah',
                    'Empat angka utama bisa diketuk',
                    'Tabel paket bisa dicari dan dipilah jenjang',
                ],
            ],
            [
                'ikon' => 'menu',
                'judul' => 'Menu samping baru',
                'isi' => [
                    'Semua kelompok menu selalu terbuka',
                    'Pemantauan ujian pindah ke Manajemen ujian',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-13-2',
        'versi' => '1.97',
        'guru' => [
            [
                'ikon' => 'centang',
                'judul' => 'Nilai PG kompleks lebih jelas',
                'isi' => [
                    'Ketuk Cara menilai saat menulis soal',
                    'Lembar jawaban menulis asal skornya',
                    'Rekap memisah benar, sebagian, dan salah',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-13',
        'versi' => '1.96',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Benar dan salah per tipe soal',
                'isi' => [
                    'Rekap nilai memisah PG, PG kompleks, PG kategori',
                    'Esai ditulis jumlah skornya',
                    'Ikut di cetak daftar nilai dan Excel',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Benar dan salah per tipe soal',
                'isi' => [
                    'Daftar nilai per mapel memisah tiap tipe soal',
                    'Esai ditulis jumlah skornya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-10',
        'versi' => '1.95',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cadangan',
                'judul' => 'Menu Cadangan data',
                'isi' => [
                    'Unduh seluruh data sekolah berkata sandi',
                    'Pulihkan di server ini atau server baru',
                    'Ada di menu Pengaturan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-09-3',
        'versi' => '1.94',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'unduh',
                'judul' => 'Zip dipilah per folder',
                'isi' => [
                    'Folder Umum, tiap jurusan, dan Agama',
                    'Sekolah tanpa jurusan tetap satu folder',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-09-2',
        'versi' => '1.93',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'unduh',
                'judul' => 'Unduh zip per mapel',
                'isi' => [
                    'Satu PDF daftar nilai tiap mapel',
                    'Tombol wali kelas dan per mapel dipisah',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-09',
        'versi' => '1.92',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak semua mapel',
                'isi' => [
                    'Tombol baru di kartu jenjang Hasil ujian',
                    'Daftar nilai semua mapel dalam satu PDF',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-08-4',
        'versi' => '1.91',
        'guru' => [
            [
                'ikon' => 'beranda',
                'judul' => 'Beranda baru',
                'isi' => [
                    'Tugas yang perlu dikerjakan paling atas',
                    'Enam langkah ujian dan rekap per kelas',
                    'Pintasan cepat dan aktivitas terbaru di kanan',
                ],
            ],
            [
                'ikon' => 'hasil',
                'judul' => 'KKM tiap paket',
                'isi' => [
                    'Isi KKM saat membuat paket atau di Rekap nilai',
                    'Beranda menyebut siswa di bawah KKM',
                ],
            ],
            [
                'ikon' => 'unggah',
                'judul' => 'Rilis nilai lebih jelas',
                'isi' => [
                    'Kartu rilis menyebut jumlah siswa dan rata-rata',
                    'Bisa langsung dirilis dari beranda',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-08-3',
        'versi' => '1.90',
        'guru' => [
            [
                'ikon' => 'paket',
                'judul' => 'Daftar lebih rapi',
                'isi' => [
                    'Paket ujian, Hasil, dan Nilai punya kotak Filter',
                    'Cari paket atau buku nilai di atas daftar',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'paket',
                'judul' => 'Semua daftar seragam',
                'isi' => [
                    'Paket soal, Pengumpulan soal, Rapor, Wali kelas',
                    'Kotak Filter, cari, dan jumlah di tiap daftar',
                    'Kelompok menu tertulis di atas judul halaman',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-08-2',
        'versi' => '1.89',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'siswa',
                'judul' => 'Halaman Siswa baru',
                'isi' => [
                    'Saring kelas, jenjang, jurusan, dan agama',
                    'Cari siswa lewat nama, NISN, atau username',
                    'Hapus dan kata sandi baru di tombol titik tiga',
                ],
            ],
            [
                'ikon' => 'guru',
                'judul' => 'Halaman Guru ikut baru',
                'isi' => [
                    'Saring wali kelas, mapel, dan status di atas',
                    'Cari guru di atas tabel',
                ],
            ],
            [
                'ikon' => 'mapel',
                'judul' => 'Mata pelajaran ikut baru',
                'isi' => [
                    'Saring umum, jurusan, dan agama',
                    'Cari mapel lewat nama atau kode',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-08',
        'versi' => '1.88',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'unduh',
                'judul' => 'Unduh data siswa',
                'isi' => [
                    'Tombol baru di menu Siswa',
                    'Semua siswa beserta username dan kata sandi',
                    'Saring per jenjang, jurusan, dan kelas di Excel',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-07-2',
        'versi' => '1.87',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak nilai seperti guru',
                'isi' => [
                    'Cetak di baris mapel sama dengan lembar guru',
                    'Unduh memberi Excel rekap nilai yang sama',
                    'Bisa dicetak walau esai belum dikoreksi',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-07',
        'versi' => '1.86',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Susulan per jenjang',
                'isi' => [
                    'Ketuk Kelas X, semua siswa yang tidak datang terpilih',
                    'Satu token, siswa langsung lanjut ke ujian berikutnya',
                    'Jam selesai susulan bisa diatur sendiri',
                ],
            ],
            [
                'ikon' => 'salin',
                'judul' => 'Salin rekap susulan',
                'isi' => [
                    'Satu tombol per jenjang di Jadwal susulan',
                    'Siap ditempel di WhatsApp',
                ],
            ],
            [
                'ikon' => 'kelas',
                'judul' => 'Ruang susulan per jenjang',
                'isi' => [
                    'Pilih satu ruang atau satu ruang per jenjang',
                    'Tiap ruang punya token dan pengawas sendiri',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-06-3',
        'versi' => '1.85',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Susulan beberapa ujian',
                'isi' => [
                    'Centang beberapa ujian untuk satu ruang susulan',
                    'Ujian dipilah per jenjang lewat tombol X, XI, XII',
                    'Jam selesai ikut ujian yang paling lama',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-06-2',
        'versi' => '1.84',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Rekap nilai bisa diurutkan',
                'isi' => [
                    'Tekan judul kolom Nama, Waktu, atau Nilai',
                    'Di HP lewat kotak Urutkan',
                ],
            ],
            [
                'ikon' => 'ubah',
                'judul' => 'Analisis soal lebih ringkas',
                'isi' => [
                    'Papan nomor soal berwarna menurut keadaannya',
                    'Ketuk nomor untuk melihat rincian soalnya',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-06',
        'versi' => '1.83',
        'guru' => [
            [
                'ikon' => 'menu',
                'judul' => 'Menu biru muda',
                'isi' => [
                    'Menu samping kini berwarna biru muda',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'menu',
                'judul' => 'Menu lebih rapi',
                'isi' => [
                    'Menu samping kini berwarna biru muda',
                    'Ketuk Data master atau Laporan untuk membuka isinya',
                    'Nama menu: Paket soal, Pemantauan ujian, dan lainnya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-05',
        'versi' => '1.82',
        'guru' => [
            [
                'ikon' => 'mapel',
                'judul' => 'Pilih jurusan dulu',
                'isi' => [
                    'Tombol Mapel untuk di Paket baru',
                    'Daftar mapel hanya jurusan terpilih',
                    'Jurusan tanpa siswa memudar',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-04-6',
        'versi' => '1.81',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Rekap nilai baru',
                'isi' => [
                    'Ringkasan berangka di atas tabel',
                    'Kelas dipilih dalam satu kotak',
                    'Kolom Salah di samping Benar',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-04-5',
        'versi' => '1.80',
        'guru' => [
            [
                'ikon' => 'beranda',
                'judul' => 'Beranda baru',
                'isi' => [
                    'Kemajuan paket dari soal sampai nilai dirilis',
                    'Langkah berikutnya di kanan atas',
                    'Kalender satu baris per ujian',
                ],
            ],
            [
                'ikon' => 'menu',
                'judul' => 'Menu biru tua',
                'isi' => [
                    'Menu samping berwarna biru tua',
                    'Ketuk ubin sekolah untuk buka tutup menu',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'menu',
                'judul' => 'Menu biru tua',
                'isi' => [
                    'Menu samping berwarna biru tua',
                    'Ketuk ubin sekolah untuk buka tutup menu',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-04-4',
        'versi' => '1.79',
        'guru' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Kolom Salah di daftar nilai',
                'isi' => [
                    'Cetak daftar nilai menulis jumlah salah',
                    'Soal yang dikosongkan ikut dihitung salah',
                    'Kolom Keterangan diganti Waktu',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-04-3',
        'versi' => '1.78',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Tabel rekap lebih ringkas',
                'isi' => [
                    'Satu siswa satu baris, ketuk untuk lihat jawaban',
                    'Kelas dipilih lewat deret nama kelas',
                    'Pengumpul ujian pindah ke Lihat jawaban',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-04-2',
        'versi' => '1.77',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Rekap nilai per kelas',
                'isi' => [
                    'Satu tabel untuk satu kelas, urut nomor absen',
                    'Pindah kelas lewat Sebelumnya dan Berikutnya',
                    'Rata rata tiap kelas tertulis di atas tabel',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-04',
        'versi' => '1.76',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Link pengawas lebih jelas',
                'isi' => [
                    'Pengawas memilih ruang lalu kelas di dalamnya',
                    'Kelas yang dibagi bernomor, misalnya X LAYKES A (2)',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-03-4',
        'versi' => '1.75',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Menu Hasil ujian',
                'isi' => [
                    'Nilai seluruh sekolah dalam satu berkas Excel',
                    'Unduh atau cetak per jenjang dan per mapel',
                    'Hasil ujian berkop sekolah bisa dicetak sebagai PDF',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-03-3',
        'versi' => '1.74',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'geser',
                'judul' => 'Pindah ruang siswa',
                'isi' => [
                    'Ada di tombol Bantu siswa yang mengerjakan',
                    'Siswa lanjut tanpa token baru',
                    'Ruang teman sekelasnya ditawarkan paling atas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-03-2',
        'versi' => '1.73',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'menu',
                'judul' => 'Menu lebih ringkas',
                'isi' => [
                    'Menu disusun menurut urutan kerja',
                    'Ketuk judul kelompok untuk membuka isinya',
                    'Papan pantau ruang kini bernama Hari ujian',
                ],
            ],
            [
                'ikon' => 'paket',
                'judul' => 'Periksa paket beruntun',
                'isi' => [
                    'Setujui langsung membuka paket berikutnya',
                    'Tombol Jadwalkan memilih paketnya sendiri',
                    'Tombol Alur kerja langsung ke tindakannya',
                ],
            ],
            [
                'ikon' => 'sesi',
                'judul' => 'Susulan sekali isi',
                'isi' => [
                    'Siswa yang tidak datang sudah tercentang',
                    'Tulis ruang dan jam, lalu simpan',
                    'Cetak daftar hadir langsung dari Hari ujian',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-03',
        'versi' => '1.72',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pesan',
                'judul' => 'Pesan ke pengawas',
                'isi' => [
                    'Tombol Kirim pesan di Papan pantau ruang',
                    'Ke satu ruang atau semua yang sedang dijaga',
                    'Terlihat ruang mana yang sudah membaca',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-02-3',
        'versi' => '1.71',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Rilis nilai lebih dekat',
                'isi' => [
                    'Tombol Rilis juga di Rekap nilai',
                    'Muncul sesudah esai terakhir dikoreksi',
                    'Beranda langsung membuka rekap paketnya',
                ],
            ],
            [
                'ikon' => 'peringatan',
                'judul' => 'Kunci salah diingatkan',
                'isi' => [
                    'Rilis menyebut soal yang mungkin salah kunci',
                    'Tombol Periksa soal membuka Analisis soal',
                    'Daftar Hasil bertanda Siap dirilis',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-12-02-2',
        'versi' => '1.70',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau lebih cepat',
                'isi' => [
                    'Angka ruang diperbarui tiap 5 detik',
                    'Semua siswa hari ini ikut lebih cepat',
                    'Tidak perlu memuat ulang halaman',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-02',
        'versi' => '1.69',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau berupa tabel',
                'isi' => [
                    'Kelas ke bawah, jam ke samping, per jenjang',
                    'Ketuk kotak untuk token dan tombol ruang',
                    'Jenjang bertitik merah ada siswa perlu ditolong',
                ],
            ],
            [
                'ikon' => 'sesi',
                'judul' => 'Pengawas pindah ruang',
                'isi' => [
                    'Link bersama memilih mapel, bukan jam',
                    'Sesudah Tutup sesi langsung pilih ruang berikutnya',
                    'Papan pantau ruang campur dipilah per mapel',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01-7',
        'versi' => '1.68',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Ikut ruang kelasnya',
                'isi' => [
                    'Ujian agama di jam yang sama ikut ruang kelasnya',
                    'Ikut terbagi kalau kelasnya dibagi dua ruang',
                    'Absen pengawas hanya menulis kelas ruang itu',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01-6',
        'versi' => '1.67',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kelas',
                'judul' => 'Bagi kelas yang terjadwal',
                'isi' => [
                    'Tombol Bagi kelas di rincian jadwal',
                    'Absen sesudah batas pindah ke ruang lain',
                    'Semua jadwal yang belum dimulai ikut',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01-5',
        'versi' => '1.66',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak absen pengawas',
                'isi' => [
                    'Tombol di tiap hari pada Jadwal ujian',
                    'Waktu, kelas, dan ruang terisi sendiri',
                    'Nama, mapel, dan tanda tangan diisi pengawas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01-4',
        'versi' => '1.65',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak kartu siswa terpilih',
                'isi' => [
                    'Centang siswa di menu Siswa',
                    'Tekan Cetak kartu di bilah bawah',
                    'Cocok untuk kartu yang hilang',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01-3',
        'versi' => '1.64',
        'guru' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Layar pengawas lebih jelas',
                'isi' => [
                    'Kumpulkan sekarang pindah paling bawah',
                    'Jam daftar hadir dan token tertulis terpisah',
                    'Ulangan hari ini bertombol Buka token',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Kumpulkan sekarang di bawah',
                'isi' => [
                    'Pindah ke paling bawah lembar Bantu',
                    'Guru diingatkan tidak bisa membatalkannya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01-2',
        'versi' => '1.63',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak per jenjang',
                'isi' => [
                    'Daftar hadir bisa dicetak per jenjang',
                    'Tab Hari pindah ke hari ujian lain',
                    'Cetak semua kartu bisa per jenjang',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-12-01',
        'versi' => '1.62',
        'guru' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Tutup sesi menunggu jamnya',
                'isi' => [
                    'Tombol Tutup sesi hidup sesudah siswa terakhir selesai',
                    'Jam hidupnya tertulis di bawah tombol',
                    'Papan pantau tetap terbuka sampai ruang ditutup',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-11-30-8',
        'versi' => '1.61',
        'guru' => [
            [
                'ikon' => 'ulang',
                'judul' => 'Buka kembali lebih adil',
                'isi' => [
                    'Waktu yang dipakai tanpa sinyal tidak dikembalikan',
                    'HP yang mati tetap mendapat sisa waktunya',
                ],
            ],
            [
                'ikon' => 'gembok',
                'judul' => 'Keluar saat terputus terkunci',
                'isi' => [
                    'Keluar halaman saat sinyal mati tetap mengunci soal',
                    'Alarm berbunyi begitu HP siswa tersambung lagi',
                ],
            ],
            [
                'ikon' => 'ponsel',
                'judul' => 'Layar HP tetap menyala',
                'isi' => [
                    'Layar HP siswa dan pengawas tidak mati sendiri',
                    'Siswa diberi tahu kalau HP-nya tidak bisa',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'ulang',
                'judul' => 'Buka kembali lebih adil',
                'isi' => [
                    'Waktu yang dipakai tanpa sinyal tidak dikembalikan',
                    'HP yang mati tetap mendapat sisa waktunya',
                ],
            ],
            [
                'ikon' => 'gembok',
                'judul' => 'Keluar saat terputus terkunci',
                'isi' => [
                    'Keluar halaman saat sinyal mati tetap mengunci soal',
                    'Alarm berbunyi begitu HP siswa tersambung lagi',
                ],
            ],
            [
                'ikon' => 'ponsel',
                'judul' => 'Layar HP tetap menyala',
                'isi' => [
                    'Layar HP siswa dan pengawas tidak mati sendiri',
                    'Siswa diberi tahu kalau HP-nya tidak bisa',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30-7',
        'versi' => '1.60',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'setoran',
                'judul' => 'Durasi ujian bisa disusulkan',
                'isi' => [
                    'Terapkan ikut mengubah paket yang sudah dijadwalkan',
                    'Asal ruangnya belum dibuka',
                    'Jam selesai ruang ikut menyesuaikan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30-6',
        'versi' => '1.59',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Simpan jadwal lebih jelas',
                'isi' => [
                    'Tombol hidup kalau ruang atau jam diubah',
                    'Jadwal sudah tersimpan sejak Jadwalkan ujian',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30-5',
        'versi' => '1.58',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'simulasi',
                'judul' => 'Pulihkan ruang simulasi',
                'isi' => [
                    'Tab Gladi menandai ruang yang ditutup lebih awal',
                    'Tombol Pulihkan ruang di tiap ruang latihan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30-4',
        'versi' => '1.57',
        'guru' => [
            [
                'ikon' => 'gembok',
                'judul' => 'Jendela melayang terkunci',
                'isi' => [
                    'Jendela melayang dan layar dibelah mengunci soal',
                    'Teks soal tidak bisa disalin atau dicari',
                    'Periksa layar HP siswa sebelum Izinkan lanjut',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'gembok',
                'judul' => 'Jendela melayang terkunci',
                'isi' => [
                    'Jendela melayang dan layar dibelah mengunci soal',
                    'Teks soal tidak bisa disalin atau dicari',
                    'Periksa layar HP siswa sebelum Izinkan lanjut',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30-3',
        'versi' => '1.56',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Pulihkan ruang',
                'isi' => [
                    'Ruang yang ditutup lebih awal ditandai kuning',
                    'Tombol Pulihkan ruang di beranda Pengawasan',
                    'Pengawas yang salah ruang bisa dilepas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30-2',
        'versi' => '1.55',
        'guru' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Nomor daftar hadir',
                'isi' => [
                    'Nomor ikut baris buku absen kelas',
                    'Sama di kertas dan di HP pengawas',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Nomor daftar hadir',
                'isi' => [
                    'Nomor ikut baris buku absen kelas',
                    'Ruang kedua kelas yang dibagi melanjutkan nomornya',
                    'Sama di kertas dan di HP pengawas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-30',
        'versi' => '1.54',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'simulasi',
                'judul' => 'Simulasi lebih sederhana',
                'isi' => [
                    'Tiap kelas satu ruang dan satu link pengawas',
                    'Jam selesai simulasi bisa diatur',
                    'Simulasi lama berubah sesudah Ulangi ujian',
                ],
            ],
            [
                'ikon' => 'kelas',
                'judul' => 'Urutan kelas dan ruang',
                'isi' => [
                    'Kelas X dulu, lalu XI dan XII',
                    'Ruang bisa diurutkan di Pengawasan dan simulasi',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-8',
        'versi' => '1.53',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Ruang ujian lebih tepat',
                'isi' => [
                    'Jadwal susulan tidak lagi memecah ruang kelas',
                    'Alamat sekolah boleh dua baris di Pengaturan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-7',
        'versi' => '1.52',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian lebih ringkas',
                'isi' => [
                    'Pilih jenjang lewat tombol X, XI, XII',
                    'Lama ujian di bawah jam mulai dan selesai',
                    'Nama ruang cukup di rincian jadwal',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-6',
        'versi' => '1.51',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian per kelas',
                'isi' => [
                    'Tiap kelas satu baris, tiap jam satu kolom',
                    'Titik kuning untuk ruang tanpa pengawas',
                    'Kata Sesi diganti jam mulainya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-5',
        'versi' => '1.50',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kelas',
                'judul' => 'Pindah ruang lebih cepat',
                'isi' => [
                    'Ketuk kelas, lalu tekan Pindahkan',
                    'Ruang kelas lain dipilah per jenjang',
                    'Di laptop kelas juga bisa diseret',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-4',
        'versi' => '1.49',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian per jenjang',
                'isi' => [
                    'Satu tabel sesi untuk tiap jenjang',
                    'Mapel paralel bertitik warna, jeda ikut tertulis',
                    'Batalkan ada di tiap baris sesi',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-3',
        'versi' => '1.48',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian per mapel',
                'isi' => [
                    'Tiap mapel satu baris di kartu hari',
                    'Ketuk mapelnya untuk melihat ruang',
                    'Ruang campur menyebut mapel yang bersamanya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29-2',
        'versi' => '1.47',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'siswa',
                'judul' => 'Daftar hadir ikut agama siswa',
                'isi' => [
                    'Agama atau jurusan diubah, jadwalnya ikut pindah',
                    'Masuk ruang teman sekelas yang seagama',
                    'Kabar kuning kalau ujian penggantinya belum ada',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-29',
        'versi' => '1.46',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian lebih lega',
                'isi' => [
                    'Memenuhi layar laptop dan monitor besar',
                    'Satu kartu per hari, buka untuk melihat ruang',
                    'Satu sesi satu kotak, bertanda agama tiap ruang',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-14',
        'versi' => '1.45',
        'guru' => [
            [
                'ikon' => 'ponsel',
                'judul' => 'Tampilan HP lebih rapi',
                'isi' => [
                    'Judul paket panjang tidak terpotong lagi',
                    'Rekap nilai jadi kartu di layar sedang',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'ponsel',
                'judul' => 'Tampilan HP lebih rapi',
                'isi' => [
                    'Judul dan nama siswa tidak terpotong lagi',
                    'Tombol kecil lebih mudah diketuk',
                ],
            ],
            [
                'ikon' => 'paket',
                'judul' => 'Tabel tidak meluap',
                'isi' => [
                    'Paket, setoran, dan guru jadi kartu bila sempit',
                    'Juga saat menu samping terbuka di laptop',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-13',
        'versi' => '1.44',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'simulasi',
                'judul' => 'Kelas simulasi per jenjang',
                'isi' => ['Pilihan kelas dipilah Kelas X, XI, XII', 'Centang satu jenjang sekaligus'],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-12',
        'versi' => '1.43',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Ruang kelas teringat',
                'isi' => [
                    'Ruang tiap kelas dari jadwal terakhirnya',
                    'Tidak perlu diatur ulang tiap mapel',
                ],
            ],
            [
                'ikon' => 'cetak',
                'judul' => 'Logo daftar hadir ditukar',
                'isi' => ['Logo kedua di kiri, logo sekolah di kanan'],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-11',
        'versi' => '1.42',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian lebih jelas',
                'isi' => [
                    'Kolom Kelas, Ruang, dan Siswa dipisah',
                    'Ruang berisi dua kelas menyebut keduanya',
                    'Cari jadwal lewat nama kelas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-10',
        'versi' => '1.41',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Kop daftar hadir baru',
                'isi' => [
                    'Kop memuat ujian, tahun pelajaran, dan alamat',
                    'Alamat sekolah diisi di Pengaturan',
                    'Ruang tercetak tebal',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-9',
        'versi' => '1.40',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Ruang baru per jenjang',
                'isi' => ['Ruang kelas lain dipilah lewat tombol X, XI, XII'],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-8',
        'versi' => '1.39',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'mapel',
                'judul' => 'Mapel agama lebih jelas',
                'isi' => [
                    'Excel mapel punya kolom AGAMA',
                    'Mapel agama yang masih Umum bertanda kuning',
                ],
            ],
            [
                'ikon' => 'siswa',
                'judul' => 'Agama siswa yang kosong',
                'isi' => [
                    'Beranda menyebut siswa yang agamanya kosong',
                    'Isi lewat unggah ulang Excel siswa',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-7',
        'versi' => '1.38',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Ujian dipilah per kelompok',
                'isi' => [
                    'Jadwalkan ujian memilah mapel Umum, Jurusan, Agama',
                    'Mapel jurusan menyebut jurusannya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-6',
        'versi' => '1.37',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Daftar hadir menyebut kelas',
                'isi' => [
                    'Kelas di ruang itu tertulis di bawah Ruang',
                    'Tetap muat 40 siswa selembar',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-5',
        'versi' => '1.36',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Pembagian ruang lebih mudah',
                'isi' => [
                    'Seret kelas ke ruang, atau Tambah kelas',
                    'Tombol x mengeluarkan kelas dari ruang',
                    'Urungkan dan Ulangi untuk membatalkan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-4',
        'versi' => '1.35',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'geser',
                'judul' => 'Seret kelas ke ruang',
                'isi' => [
                    'Pembagian ruang cukup diseret',
                    'Di HP ketuk kelas lalu pilih ruang',
                    'Nama ruang diganti langsung di kotaknya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-3',
        'versi' => '1.34',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Ruang campur jenjang',
                'isi' => [
                    'Pilih ruang jenjang lain di Jadwalkan ujian',
                    'Ruang yang sudah terjadwal bisa digabung',
                    'Jam selesai ikut ujian terlama',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28-2',
        'versi' => '1.33',
        'guru' => [
            [
                'ikon' => 'paket',
                'judul' => 'Nama paket lebih jelas',
                'isi' => [
                    'Mapel jurusan menyebut jurusannya',
                    'Paket sebagian kelas menyebut kelasnya',
                    'Nama yang Anda ketik sendiri tetap',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'paket',
                'judul' => 'Nama paket lebih jelas',
                'isi' => [
                    'Paket DPK tiap jurusan tidak lagi sama',
                    'Paket sebagian kelas menyebut kelasnya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-28',
        'versi' => '1.32',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'simulasi',
                'judul' => 'Simulasi lebih lengkap',
                'isi' => [
                    'Tab Gladi memantau tiap ruang',
                    'Laporan gladi bisa dicetak',
                    'Akun latihan untuk tiap guru',
                ],
            ],
            [
                'ikon' => 'gambar',
                'judul' => 'Soal latihan lebih beragam',
                'isi' => [
                    'Soal cerita bergambar dan pecahan',
                    'Pilihan jawaban bergambar',
                    'Lembar jawaban dipegang wali kelas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27-7',
        'versi' => '1.31',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Pilih ujian per jenjang',
                'isi' => [
                    'Tombol X, XI, XII di Jadwalkan ujian',
                    'Satu baris per mapel, lebih ringkas',
                    'Paket yang sudah dijadwalkan bertanda Terjadwal',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27-6',
        'versi' => '1.30',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Ujian tanpa pengawas',
                'isi' => [
                    'Sakelar baru di Pengaturan',
                    'Ruang terbuka sendiri 10 menit sebelum mulai',
                    'Salin semua token untuk grup WA guru',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27-5',
        'versi' => '1.29',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Batalkan ujian sekaligus',
                'isi' => [
                    'Tombol Batalkan di tiap sesi Jadwal ujian',
                    'Semua ruang ujian itu batal sekaligus',
                    'Siswa mapel lain di ruang itu tetap',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27-4',
        'versi' => '1.28',
        'guru' => [
            [
                'ikon' => 'bulan',
                'judul' => 'Mode gelap',
                'isi' => [
                    'Tombol bulan di pojok kanan atas',
                    'Abu lembut, tidak gelap pekat',
                    'Pilihan diingat di perangkat ini',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'bulan',
                'judul' => 'Mode gelap',
                'isi' => [
                    'Tombol bulan di pojok kanan atas',
                    'Abu lembut, tidak gelap pekat',
                    'Pilihan diingat di perangkat ini',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27-3',
        'versi' => '1.27',
        'guru' => [
            [
                'ikon' => 'tampilan',
                'judul' => 'Tampilan baru lebih lega',
                'isi' => [
                    'Menu samping kini putih',
                    'Judul halaman di kiri dan lebih besar',
                    'Kartu lebih bulat dan rapi',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'tampilan',
                'judul' => 'Tampilan baru lebih lega',
                'isi' => [
                    'Menu samping kini putih',
                    'Judul halaman di kiri dan lebih besar',
                    'Kartu lebih bulat dan rapi',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27-2',
        'versi' => '1.26',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kelas',
                'judul' => 'Satu kelas di dua ruang',
                'isi' => [
                    'Tombol Bagi kelas di Jadwalkan ujian',
                    'Absen 1 sampai separuh di ruang pertama',
                    'Tiap ruang punya token dan pengawas sendiri',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-27',
        'versi' => '1.25',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Daftar hadir lebih rapi',
                'isi' => [
                    'Kolom Username diganti NISN',
                    'Nama kelas dan nama siswa tercetak satu baris',
                    'Jam ujian ditulis 10:15 - 11:00',
                ],
            ],
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian lebih rapi',
                'isi' => [
                    'Ruang dikelompokkan per sesi tiap hari',
                    'Hari dan sesi yang sudah lewat terlipat',
                    'Cari ruang dan saring yang belum ada pengawas',
                ],
            ],
            [
                'ikon' => 'pantau',
                'judul' => 'Link pengawas bersama',
                'isi' => [
                    'Ada di atas halaman Jadwal ujian',
                    'Bisa disalin ke grup WA sebelum hari ujian',
                ],
            ],
            [
                'ikon' => 'kelas',
                'judul' => 'Nama ruang gabungan',
                'isi' => [
                    'Ruang gabungan bernama X FARMASI A + X FARMASI B',
                    'Nama yang diganti lewat Ganti nama ruang tetap dipakai',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-25',
        'versi' => '1.24',
        'guru' => [
            [
                'ikon' => 'hasil',
                'judul' => 'Rilis nilai menunggu susulan',
                'isi' => [
                    'Nilai bisa dirilis sesudah semua ruang ditutup',
                    'Siswa susulan dirilis lewat tombol Rilis yang sama',
                ],
            ],
            [
                'ikon' => 'nilai',
                'judul' => 'Buku nilai hanya ulangan Anda',
                'isi' => [
                    'Ulangan harian guru lain tidak masuk buku nilai Anda',
                    'Kolom ulangan guru lain yang terlanjur ada bisa dihapus',
                ],
            ],
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ulangan tanpa bentrok',
                'isi' => [
                    'Kelas yang sudah punya jadwal di jam itu ditolak',
                    'Siswa yang ada ujian lain di jam itu ditolak',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Tidak ada ujian ganda',
                'isi' => [
                    'Siswa yang sudah ikut UTS atau UAS mapel itu dilewati',
                    'Walaupun paketnya berbeda',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-23-2',
        'versi' => '1.23',
        'guru' => [
            [
                'ikon' => 'nilai',
                'judul' => 'Poin menurut tipe soal',
                'isi' => [
                    'PG kompleks bernilai paling besar, PG kategori paling kecil',
                    'Nilai maksimal siswa tetap 100',
                    'Rinciannya di kartu Penilaian halaman paket',
                ],
            ],
            [
                'ikon' => 'siswa',
                'judul' => 'Campuran soal yang sama',
                'isi' => [
                    'Tiap siswa mendapat jumlah tiap tipe soal yang sama',
                    'Soalnya tetap diundi berbeda per siswa',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'nilai',
                'judul' => 'Poin menurut tipe soal',
                'isi' => [
                    'PG kompleks bernilai paling besar, PG kategori paling kecil',
                    'Poin ikut berubah saat jumlah soal diubah',
                    'Rinciannya di Periksa paket, nilai maksimal 100',
                ],
            ],
            [
                'ikon' => 'siswa',
                'judul' => 'Campuran soal yang sama',
                'isi' => [
                    'Tiap siswa mendapat jumlah tiap tipe soal yang sama',
                    'Soalnya tetap diundi berbeda per siswa',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-23',
        'versi' => '1.22',
        'guru' => [
            [
                'ikon' => 'centang',
                'judul' => 'Tanda Disetujui',
                'isi' => [
                    'Paket yang dikunci operator bertanda Disetujui',
                    'Terlihat di Beranda dan Paket ujian',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'centang',
                'judul' => 'Tanda Disetujui',
                'isi' => [
                    'Paket yang sudah dikunci bertanda Disetujui',
                    'Terlihat di Paket ujian dan Setoran soal',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-22-5',
        'versi' => '1.21',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak semua kartu',
                'isi' => [
                    'Tombol baru di halaman Siswa dan Simulasi',
                    'Tiap kelas mulai di lembar baru',
                ],
            ],
            [
                'ikon' => 'salin',
                'judul' => 'Link pengawas lebih ringkas',
                'isi' => [
                    'Satu baris per ruang di halaman Simulasi',
                    'Salin semua link untuk grup WA pengawas',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-22-4',
        'versi' => '1.20',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kartu',
                'judul' => 'Simulasi dari siswa asli',
                'isi' => [
                    'Centang kelas asli yang ikut simulasi',
                    'Nama dan NISN asli, akun khusus latihan',
                    'Kartu berjudul simulasi dan bertanda air',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-22-3',
        'versi' => '1.19',
        'guru' => [
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar paket dikembalikan',
                'isi' => [
                    'Muncul sekali begitu operator mengembalikan',
                    'Berisi catatan operator kalau ada',
                    'Tombol Perbaiki paket langsung ke paketnya',
                ],
            ],
            [
                'ikon' => 'paket',
                'judul' => 'Tipe soal dari operator',
                'isi' => [
                    'Hanya tipe yang dicentang operator yang bisa ditulis',
                    'Tiap tipe wajib ada satu soal sebelum Kirim',
                    'Berlaku untuk paket baru',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'setoran',
                'judul' => 'Tipe soal di ketentuan',
                'isi' => [
                    'Centang tipe soal di Setoran soal',
                    'Guru hanya bisa menulis tipe yang dicentang',
                    'Berlaku untuk paket yang dibuat sesudahnya',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-22-2',
        'versi' => '1.18',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'simulasi',
                'judul' => 'Simulasi punya menu sendiri',
                'isi' => [
                    'Menu Simulasi di Data induk',
                    'Sesi 1 dan Sesi 2 sudah terjadwal',
                    'Dua ruang, durasi, dan akun operator latihan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-22',
        'versi' => '1.17',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Cetak daftar hadir sekaligus',
                'isi' => [
                    'Semua ruang satu hari dari Jadwal ujian',
                    'Satu ruang semua hari dari rinci jadwal',
                    'Cetak sebelum ujian supaya siswa tanda tangan',
                ],
            ],
            [
                'ikon' => 'lonceng',
                'judul' => 'Pita siswa tidak hadir',
                'isi' => [
                    'Muncul 15 menit sesudah ujian mulai',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-10',
        'versi' => '1.16',
        'guru' => [
            [
                'ikon' => 'ponsel',
                'judul' => 'Huruf di HP siswa',
                'isi' => [
                    'Lembar jawaban menyebut huruf di HP siswa',
                    'Membantu saat siswa protes nilai',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-11-21-9',
        'versi' => '1.15',
        'guru' => [
            [
                'ikon' => 'paket',
                'judul' => 'Soal berhenti di target',
                'isi' => [
                    'Nomor soal berhenti di target dari operator',
                    'Soal yang sudah ada tetap bisa diubah',
                    'Bank dan Excel ditolak kalau melebihi target',
                ],
            ],
            [
                'ikon' => 'centang',
                'judul' => 'Membuka soal lebih aman',
                'isi' => [
                    'Membuka nomor soal tidak langsung mengubahnya',
                    'Simpan perubahan hidup kalau ada yang diubah',
                    'Pindah nomor mengingatkan untuk menyimpan',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'cetak',
                'judul' => 'Hitungan kertas lebih rinci',
                'isi' => [
                    'Lembar soal dan lembar jawaban dipisah',
                    'Persen kertas yang sudah terhemat',
                    'Setara rim dan jumlah siswa di beranda',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-8',
        'versi' => '1.14',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwal ujian lebih teliti',
                'isi' => [
                    'Siswa yang sudah ujian tidak terjadwal dua kali',
                    'Ruang atau siswa yang jamnya bertumpuk ditolak',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-7',
        'versi' => '1.13',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'sesi',
                'judul' => 'Jadwalkan ujian lebih ringkas',
                'isi' => [
                    'Ruang tiap kelas dipilih dari dropdown di tabel',
                    'Daftar siswa dilipat per kelas',
                    'Ringkasan dan tombol Jadwalkan di kanan layar laptop',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-6',
        'versi' => '1.12',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kelas',
                'judul' => 'Ruang ujian per kelas',
                'isi' => [
                    'Jadwalkan ujian sekali untuk semua kelas',
                    'Gabung kelas lewat centang di dropdown ruang',
                    'Nama ruang bisa diganti, misalnya Lab Komputer',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-5',
        'versi' => '1.11',
        'guru' => [
            [
                'ikon' => 'paket',
                'judul' => 'Mapel paket bisa diubah',
                'isi' => [
                    'Tombol Ubah di atas halaman paket',
                    'Hanya selama paket belum dikirim',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-11-21-4',
        'versi' => '1.10',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kartu',
                'judul' => 'Kartu ujian lebih lega',
                'isi' => [
                    'QR di kiri bawah, sejajar tanda tangan',
                    'Pesan sekolah tidak lagi dicetak di kartu',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-3',
        'versi' => '1.9',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'paket',
                'judul' => 'Paket terbaru di atas',
                'isi' => [
                    'Setoran soal, Paket ujian, dan beranda',
                    'Urut dari paket yang paling baru dibuat',
                    'Judul kolom tetap bisa diketuk untuk mengurutkan',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21-2',
        'versi' => '1.8',
        'guru' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Buka sesi 10 menit sebelum',
                'isi' => [
                    'Buka sesi baru bisa ditekan 10 menit sebelum mulai',
                    'Daftar hadir tetap bisa dicentang lebih awal',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Buka sesi 10 menit sebelum',
                'isi' => [
                    'Buka sesi baru bisa ditekan 10 menit sebelum mulai',
                    'Berlaku di beranda Pengawasan dan papan pantau',
                    'Siswa tetap mulai tepat di jam ujian',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-21',
        'versi' => '1.7',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau lebih andal',
                'isi' => [
                    'Papan tetap menyegar walau wifi tersendat',
                    'Kotak alarm hanya untuk pengawas ruang',
                    'Tandai hadir hilang sesudah jam ujian ruang selesai',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-20-4',
        'versi' => '1.6',
        'guru' => [],
        'operator' => [
            [
                'ikon' => 'kartu',
                'judul' => 'QR di kartu ujian',
                'isi' => [
                    'Siswa memindai QR untuk membuka layar masuk',
                    'Username dan kata sandi tetap diketik siswa',
                    'Huruf dan QR kartu lebih besar, tanpa garis putus',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-20-3',
        'versi' => '1.5',
        'guru' => [
            [
                'ikon' => 'paket',
                'judul' => 'Kirim sesudah tenggat',
                'isi' => [
                    'Paket tetap bisa dikirim walau tenggat lewat',
                    'Paket itu bertanda Terlambat',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'paket',
                'judul' => 'Tanda paket terlambat',
                'isi' => [
                    'Lencana Terlambat untuk paket yang dikirim sesudah tenggat',
                    'Tampil di Setoran soal, Paket ujian, dan Beranda',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-20-2',
        'versi' => '1.4',
        'guru' => [
            [
                'ikon' => 'centang',
                'judul' => 'Tombol Kirim lebih jelas',
                'isi' => [
                    'Alasan Kirim belum bisa ditekan tertulis di bawah',
                    'Kabar kalau jaringan putus saat mengirim paket',
                ],
            ],
        ],
        'operator' => [],
    ],
    [
        'id' => '2026-11-20',
        'versi' => '1.3',
        'guru' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau lebih ringkas',
                'isi' => [
                    'Info sesi, token, dan langkah kerja dalam satu kartu',
                    'Daftar siswa bernomor dan bisa dicari',
                ],
            ],
            [
                'ikon' => 'centang',
                'judul' => 'Daftar hadir lebih cepat',
                'isi' => [
                    'Saringan Belum dicentang untuk siswa yang belum ada',
                    'Jumlah hadir dan tombol Buka sesi di bawah layar',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'pantau',
                'judul' => 'Papan pantau lebih ringkas',
                'isi' => [
                    'Info sesi, token, dan langkah kerja dalam satu kartu',
                    'Daftar siswa bernomor dan bisa dicari',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-19-3',
        'versi' => '1.2',
        'guru' => [
            [
                'ikon' => 'salin',
                'judul' => 'Tidak ada lagi soal ganda',
                'isi' => [
                    'Soal yang sama persis tidak disimpan ulang',
                    'Berlaku saat sinyal lemah, impor Excel, dan bank soal',
                ],
            ],
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar pembaruan per halaman',
                'isi' => [
                    'Tiap pembaruan dirangkum per halaman',
                    'Dilengkapi nomor versi dan tanggal',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar pembaruan per halaman',
                'isi' => [
                    'Tiap pembaruan dirangkum per halaman',
                    'Dilengkapi nomor versi dan tanggal',
                ],
            ],
        ],
    ],
    [
        'id' => '2026-11-19-2',
        'versi' => '1.1',
        'guru' => [
            [
                'ikon' => 'gambar',
                'judul' => 'Gambar di dalam pilihan',
                'isi' => [
                    'Gambar pilihan jawaban tampil di kotaknya',
                    'Ketuk gambar untuk mengganti',
                ],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'lonceng',
                'judul' => 'Kabar pembaruan otomatis',
                'isi' => ['Muncul setiap kali aplikasi diperbarui'],
            ],
        ],
    ],
    [
        'id' => '2026-11-19',
        'versi' => '1.0',
        'guru' => [
            [
                'ikon' => 'gambar',
                'judul' => 'Gambar di pilihan jawaban',
                'isi' => [
                    'Pilihan jawaban bisa diberi gambar',
                    'Juga lewat template Excel di baris A sampai E',
                ],
            ],
            [
                'ikon' => 'geser',
                'judul' => 'Daftar soal lebih praktis',
                'isi' => [
                    'Seret soal untuk mengubah urutan',
                    'Salin soal lewat tombol Salin',
                    'Urungkan soal yang terlanjur dikeluarkan',
                ],
            ],
            [
                'ikon' => 'centang',
                'judul' => 'Pilihan kembar ditandai',
                'isi' => ['Pilihan yang isinya sama ditandai sebelum disimpan'],
            ],
        ],
        'operator' => [
            [
                'ikon' => 'gambar',
                'judul' => 'Gambar di Periksa paket',
                'isi' => ['Gambar pilihan jawaban tampil saat memeriksa paket'],
            ],
        ],
    ],
];
