<?php

use App\Support\KeadaanServer;
use Illuminate\Support\Facades\Schedule;

// Minggu dini hari, jauh dari jam ujian dan jam guru menulis soal.
Schedule::command('ujian:bersihkan-gambar')->weeklyOn(0, '02:00');

// Sejam sesudah pembersih gambar, masih Minggu dini hari dan masih jauh dari
// jam ujian. Dipisah supaya kalau salah satu lama, yang lain tidak ikut
// tertahan di belakangnya.
Schedule::command('ujian:buang-jawaban-lama')->weeklyOn(0, '03:00');

// Tiap malam, jauh dari jam ujian. Hanya baris yang kedaluwarsa, jadi jeda
// masuk dan pembatas yang masih berlaku tidak tersentuh.
Schedule::command('ujian:bersihkan-cache')->dailyAt('01:30');

// Tiap menit, termasuk di jam ujian. Yang disentuh hanya sesi yang akhir
// tugasnya sudah lewat sejam, jadi sesi yang sedang berjalan tidak pernah
// tertutup di tengah jalan. Sampai 13 November 2026 tiap jam tepat, dan di
// beta ruang yang selesai 15.15 masih berjalan pukul 22.12 karena laptopnya
// sempat mati. Murah, karena perintahnya menyaring di database lebih dulu.
//
// Kunci tumpang tindihnya lepas sendiri sesudah 10 menit, audit 29 November
// 2026. Bawaan Laravel 24 jam, dan proses yang mati paksa di tengah jalan,
// misalnya listrik padam atau jendela penjadwal di laptop ditutup, dulu
// menahan perintah ini sehari penuh tanpa ketahuan pemantau. Tumpang tindih
// aman, karena penutup dan pembuka ruang mengunci barisnya sendiri.
Schedule::command('ujian:tutup-sesi-lewat')->everyMinute()->withoutOverlapping(10);

// Tiap menit, untuk sekolah yang mematikan mode pengawas. Ruangnya terbuka
// 10 menit sebelum mulai, jadi tokennya sudah ada sebelum siswa boleh mulai.
// Layar Pengawasan operator ikut membukanya kalau penjadwal mati.
Schedule::command('ujian:buka-ruang-sendiri')->everyMinute()->withoutOverlapping(10);

// Tanda penjadwal masih hidup, dibaca ujian:pantau-server yang jalan lewat
// baris cron sendiri. Berkas, bukan cache, supaya tetap terbaca saat database mati.
Schedule::call(fn () => touch(KeadaanServer::berkasPenjadwal()))->everyMinute()->name('tanda-penjadwal');

// Cadangan malam ke Telegram, hanya kalau CADANGAN_SANDI diisi. Untuk server
// tanpa rclone. Sesudah cadangan.sh pukul 01.00, jauh dari jam ujian. Kuncinya
// dua jam, supaya cadangan yang mati paksa tidak ikut menahan malam berikutnya.
Schedule::command('ujian:cadangan-telegram')->dailyAt('01:15')->withoutOverlapping(120)
    ->when(fn () => filled(config('services.telegram.cadangan_sandi')));

// Ringkasan pagi ke Telegram pemilik aplikasi, sebelum ruang ujian pertama dibuka.
Schedule::command('ujian:ringkasan-server')->dailyAt('06:00');
