<?php

// Membuka ruang ujian untuk tangkapan layar siswa, lalu mencetak token ruang
// dan username satu siswanya.
//   php .../buka-ruang.php SESI "Nama Siswa"
use App\Models\SesiUjian;
use App\Support\BukaRuang;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$_, $id, $nama] = $argv;
$sesi = SesiUjian::findOrFail($id);
BukaRuang::buka($sesi);
$siswa = $sesi->peserta()->with('siswa')->get()->firstWhere('siswa.nama', $nama)->siswa;

echo json_encode(['token' => $sesi->fresh()->token, 'username' => $siswa->identitas]).PHP_EOL;
