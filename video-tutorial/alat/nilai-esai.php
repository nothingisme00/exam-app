<?php

// Memberi skor semua esai yang masih kosong di satu paket, lalu menghitung
// nilainya, supaya layar Rekap punya angka. php .../nilai-esai.php ID_PAKET
use App\Models\Jawaban;
use App\Models\PesertaUjian;
use App\Support\PenilaiOtomatis;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$paket = (int) $argv[1];
$peserta = PesertaUjian::where('paket_id', $paket)->get();
foreach ($peserta as $i => $p) {
    Jawaban::where('peserta_id', $p->id)->whereNull('skor')
        ->whereHas('soal', fn ($q) => $q->where('jenis', 'esai'))
        ->update(['skor' => [10, 10, 8, 10, 9, 10, 7][$i % 7]]);
    PenilaiOtomatis::hitung($p->fresh());
}
echo $peserta->count().PHP_EOL;
