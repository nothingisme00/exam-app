<?php

// Mengatur keadaan siswa di ruang pengawas untuk tangkapan papan pantau.
//   php .../keadaan-pengawas.php SESI pantau|keluar|segar
// pantau: siswa mulai mengerjakan dengan keadaan berbeda beda.
// keluar: Dewi Anggraini keluar halaman dan terkunci.
// segar : kabar terakhir siswa yang mengerjakan diperbarui ke sekarang,
//         supaya tidak ikut terbaca terputus selama tangkapan berjalan.
use App\Models\Jawaban;
use App\Models\PesertaUjian;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$_, $sesi, $mode] = $argv;
$peserta = PesertaUjian::with(['siswa', 'paket'])->where('sesi_id', $sesi)->get()->keyBy(fn ($p) => $p->siswa->nama);

$jawab = function (PesertaUjian $p, int $jumlah) {
    $soal = $p->paket->soal()->orderBy('paket_soal.urutan')->with('pilihan')->get();
    foreach ($soal->take($jumlah) as $s) {
        Jawaban::updateOrCreate(
            ['peserta_id' => $p->id, 'soal_id' => $s->id],
            ['pilihan_ids' => [$s->pilihan->first()->id], 'versi_lokal' => 1],
        );
    }
};

if ($mode === 'pantau') {
    $jumlah = ['Adi Nugroho' => 14, 'Bayu Pratama' => 12, 'Citra Lestari' => 15, 'Dewi Anggraini' => 13,
        'Eka Saputra' => 11, 'Gita Permata' => 10, 'Indah Puspita' => 16, 'Kartika Sari' => 12, 'Lukman Hakim' => 9];
    foreach ($peserta as $nama => $p) {
        if ($nama === 'Joko Susilo' || $nama === 'Hendra Wijaya') {
            continue; // tidak hadir, dan belum masuk
        }
        $mulai = now()->subMinutes(25);
        $p->forceFill([
            'status' => $nama === 'Fajar Hidayat' ? 'dikumpulkan' : 'mengerjakan',
            'mulai_pada' => $mulai,
            'waktu_selesai' => $mulai->copy()->addMinutes(90),
            'dikumpulkan_pada' => $nama === 'Fajar Hidayat' ? now()->subMinutes(2) : null,
            'terakhir_sinkron' => $nama === 'Eka Saputra' ? now()->subMinutes(6) : now(),
            'token_sesi' => str_repeat('a', 32),
            'seed_acak' => random_int(1, 999999),
        ])->save();
        $jawab($p, $jumlah[$nama] ?? 20);
    }
}

if ($mode === 'keluar') {
    $p = $peserta['Dewi Anggraini'];
    $p->forceFill(['terkunci' => true, 'jumlah_keluar' => $p->jumlah_keluar + 1, 'terakhir_sinkron' => now()])->save();
}

foreach ($peserta as $nama => $p) {
    $p->refresh();
    if ($p->status === 'mengerjakan' && $nama !== 'Eka Saputra') {
        $p->forceFill(['terakhir_sinkron' => now()])->save();
    }
}
echo "ok\n";
