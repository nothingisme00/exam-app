<?php

// Menyusun berkas Excel contoh untuk video tutorial pembuatan soal, dari
// template asli App\Support\TemplateSoal supaya bentuknya selalu sama dengan
// yang diunduh guru. Hasilnya di video-tutorial/tangkap/.
//   php video-tutorial/alat/buat-berkas-contoh.php
use App\Support\TemplateSoal;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tujuan = __DIR__.'/../tangkap';

// $soal: daftar blok berisi nama bagian => isi.
$tulis = function (string $jenis, string $nama, array $soal) use ($tujuan) {
    $lembar = TemplateSoal::buat($jenis);
    $kertas = $lembar->getActiveSheet();
    foreach ($soal as $i => $blok) {
        $awal = TemplateSoal::barisBlok($jenis, $i + 1);
        foreach (TemplateSoal::BAGIAN[$jenis] as $urut => $bagian) {
            if (isset($blok[$bagian])) {
                $kertas->setCellValueExplicit([3, $awal + $urut], $blok[$bagian], DataType::TYPE_STRING);
            }
        }
    }
    (new Xlsx($lembar))->save($tujuan.'/'.$nama);
    echo $nama.PHP_EOL;
};

$tulis('pgk', 'Soal_UAS_PG_Kompleks.xlsx', [
    ['SOAL' => 'Manakah yang merupakan bilangan prima?', 'A' => '2', 'B' => '9', 'C' => '11', 'D' => '15', 'E' => '21', 'KUNCI' => 'A,C'],
    ['SOAL' => 'Manakah yang hasilnya 12?', 'A' => '3 × 4', 'B' => '5 + 6', 'C' => '24 : 2', 'D' => '15 - 2', 'KUNCI' => 'A,C'],
    ['SOAL' => 'Manakah yang termasuk bangun datar?', 'A' => 'Persegi', 'B' => 'Kubus', 'C' => 'Lingkaran', 'D' => 'Balok', 'E' => 'Segitiga', 'KUNCI' => 'A,C,E'],
]);

$tulis('esai', 'Soal_UAS_Esai.xlsx', [
    ['SOAL' => 'Jelaskan langkah menyelesaikan persamaan 2x + 6 = 14.'],
    ['SOAL' => 'Sebutkan dua contoh penggunaan perbandingan dalam kehidupan sehari-hari.'],
]);

// Soal kedua sengaja salah: kuncinya E, padahal pilihan E kosong.
$tulis('pg', 'Soal_Ulangan_Perlu_Diperbaiki.xlsx', [
    ['SOAL' => 'Hasil dari 15 + 27 adalah ...', 'A' => '32', 'B' => '42', 'C' => '43', 'D' => '52', 'KUNCI' => 'B'],
    ['SOAL' => 'Hasil dari 8 × 7 adalah ...', 'A' => '54', 'B' => '56', 'C' => '58', 'D' => '64', 'KUNCI' => 'E'],
]);
