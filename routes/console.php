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
Schedule::command('ujian:tutup-sesi-lewat')->everyMinute()->withoutOverlapping();

// Tiap menit, untuk sekolah yang mematikan mode pengawas. Ruangnya terbuka
// 10 menit sebelum mulai, jadi tokennya sudah ada sebelum siswa boleh mulai.
// Layar Pengawasan operator ikut membukanya kalau penjadwal mati.
Schedule::command('ujian:buka-ruang-sendiri')->everyMinute()->withoutOverlapping();

// Tanda penjadwal masih hidup, dibaca ujian:pantau-server yang jalan lewat
// baris cron sendiri. Berkas, bukan cache, supaya tetap terbaca saat database mati.
Schedule::call(fn () => touch(KeadaanServer::berkasPenjadwal()))->everyMinute()->name('tanda-penjadwal');

// Cadangan malam ke Telegram, hanya kalau CADANGAN_SANDI diisi. Untuk server
// tanpa rclone. Sesudah cadangan.sh pukul 01.00, jauh dari jam ujian.
Schedule::command('ujian:cadangan-telegram')->dailyAt('01:15')->withoutOverlapping()
    ->when(fn () => filled(config('services.telegram.cadangan_sandi')));

// Ringkasan pagi ke Telegram pemilik aplikasi, sebelum ruang ujian pertama dibuka.
Schedule::command('ujian:ringkasan-server')->dailyAt('06:00');
