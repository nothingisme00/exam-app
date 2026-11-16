<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Bentuk bersama template siswa, guru, dan mata pelajaran sejak 12 November
// 2026, atas permintaan pemilik produk: lembar data polos dengan judul kolom
// di baris 1 dan isi mulai baris 2, lalu keterangan singkat di lembar kedua
// "Cara mengisi". Template soal guru sengaja tidak ikut.
class TemplatePolos
{
    public const BARIS_MULAI = 2;

    // Template lama berjudul di baris 7 dengan satu baris contoh di
    // bawahnya, dan sekolah mungkin masih menyimpan berkasnya.
    private const BARIS_JUDUL_LAMA = 7;

    public static function kepala(Worksheet $kertas, array $kolom): void
    {
        foreach (array_keys($kolom) as $urut => $judul) {
            $kertas->setCellValue([$urut + 1, 1], $judul);
            $kertas->getColumnDimensionByColumn($urut + 1)->setWidth($kolom[$judul]);
        }

        $kepala = $kertas->getStyle([1, 1, count($kolom), 1]);
        $kepala->getFont()->setBold(true);
        $kepala->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        $kertas->freezePane('A2');
        $kertas->setSelectedCell('A2');
    }

    // Lembar kedua, jadi lembar data tetap yang terbuka lebih dulu.
    public static function caraMengisi(Spreadsheet $lembar, array $baris): void
    {
        $cara = $lembar->createSheet(1);
        $cara->setTitle('Cara mengisi');
        $cara->getColumnDimension('A')->setWidth(90);

        foreach ($baris as $urut => $isi) {
            $cara->setCellValue([1, $urut + 1], $isi);
        }

        $cara->getStyle('A1')->getFont()->setBold(true);
        $lembar->setActiveSheetIndex(0);
    }

    // Daftar pilihan satu kolom, misalnya Daftar kelas. Isinya di lembar
    // tersembunyi karena rumus daftar langsung dibatasi 255 huruf, dan
    // sekolah dengan puluhan kelas melewatinya. Tanpa pesan penolakan, jadi
    // isian lain tetap boleh diketik dan yang salah ditangkap layar periksa
    // dengan nomor barisnya.
    public static function pilihan(Spreadsheet $lembar, Worksheet $kertas, string $judul, Collection $isi, string $kolom, int $batasBaris): void
    {
        $daftar = $lembar->createSheet();
        $daftar->setTitle($judul);
        $daftar->fromArray($isi->map(fn ($nama) => [$nama])->values()->all());
        $daftar->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $aturan = new DataValidation;
        $aturan->setType(DataValidation::TYPE_LIST);
        $aturan->setErrorStyle(DataValidation::STYLE_STOP);
        $aturan->setAllowBlank(true);
        $aturan->setShowDropDown(true);
        $aturan->setShowErrorMessage(false);
        $aturan->setFormula1("'{$judul}'!\$A\$1:\$A\$".$isi->count());

        $kertas->setDataValidation($kolom.'2:'.$kolom.$batasBaris, $aturan);
        $lembar->setActiveSheetIndex(0);
    }

    // Mencari baris judul di 20 baris pertama, lalu nomor kolom tiap judul.
    // Judul dikenali tanpa peduli huruf besar dan tanpa keterangan dalam
    // kurung, jadi JURUSAN (boleh kosong) di template lama tetap JURUSAN.
    public static function baca(Worksheet $kertas, array $wajib, string $sebutan): array
    {
        for ($baris = 1; $baris <= 20; $baris++) {
            $kolom = [];

            foreach ($kertas->rangeToArray("A{$baris}:J{$baris}")[0] as $urut => $judul) {
                $nama = mb_strtoupper(preg_replace('/\s*\(.*\)$/u', '', ImporSiswa::rapikan($judul)));

                if ($nama !== '') {
                    $kolom[$nama] ??= $urut + 1;
                }
            }

            if (array_diff($wajib, array_keys($kolom)) === []) {
                return [
                    'kolom' => $kolom,
                    'mulai' => $baris === self::BARIS_JUDUL_LAMA ? $baris + 2 : $baris + 1,
                ];
            }
        }

        throw ValidationException::withMessages([
            'berkas' => "Berkas ini bukan template {$sebutan}. Unduh templatenya lalu salin isinya ke sana.",
        ]);
    }
}
