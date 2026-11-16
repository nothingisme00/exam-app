<?php

// Pembantu tangkapan video tutorial pembuatan soal.
//   php .../soal-lengkap.php budi            : nomor akun Budi
//   php .../soal-lengkap.php sandi-budi      : kata sandi Budi kembali ke pantaibaru58
//   php .../soal-lengkap.php kembalikan ID   : paket dikembalikan operator dengan catatan
use App\Models\PaketUjian;
use App\Models\Pengguna;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$budi = Pengguna::where('identitas', 'budi')->firstOrFail();

match ($argv[1]) {
    'budi' => print $budi->id.PHP_EOL,
    'sandi-budi' => $budi->forceFill(['kata_sandi' => 'pantaibaru58', 'kata_sandi_kartu' => 'pantaibaru58'])->save(),
    'kembalikan' => PaketUjian::findOrFail((int) $argv[2])->forceFill([
        'status' => 'draf',
        'catatan_panitia' => 'Soal nomor 3 kuncinya kurang tepat. Mohon diperiksa lagi lalu kirim ulang.',
    ])->save(),
};
