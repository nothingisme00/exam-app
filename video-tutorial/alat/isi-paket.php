<?php

// Mengisi paket sampai jumlah soalnya sama dengan target, untuk tangkapan
// "paket sudah lengkap" di video. php video-tutorial/alat/isi-paket.php ID [JUMLAH]
// JUMLAH mengisi sampai sebanyak itu, bukan sampai target.
use App\Models\PaketUjian;
use App\Support\SoalDalamPaket;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$paket = PaketUjian::findOrFail((int) $argv[1]);
$guru = $paket->pembuat ?? App\Models\Pengguna::find($paket->dibuat_oleh);
$kurang = (int) ($argv[2] ?? $paket->jumlah_soal_ditulis) - $paket->soal()->count();
for ($i = 0; $i < $kurang; $i++) {
    $a = 4 + $i;
    $b = 6 + ($i * 3) % 7;
    SoalDalamPaket::tulis($paket, $guru, [
        'jenis' => 'pg',
        'teks' => "Hasil dari {$a} + {$b} × 2 adalah ...",
        'pilihan' => [(string) ($a + 2 * $b), (string) (($a + $b) * 2), (string) ($a + $b), (string) ($a * $b)],
        'kunci' => 0,
    ], rapikan: $i === $kurang - 1);
}
echo $kurang.PHP_EOL;
