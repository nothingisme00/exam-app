<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Template akun guru, hanya NIP dan nama atas keputusan pemilik produk
// 3 Oktober 2026. Mapel dan kelas dipilih guru sendiri saat membuat paket.
class TemplateGuru
{
    public const BARIS_JUDUL = 7;

    public const BARIS_CONTOH = 8;

    public const BARIS_MULAI = 9;

    public const NAMA_BERKAS = 'Template_Guru.xlsx';

    private const BATAS_BARIS = 1500;

    private const KOLOM = ['NO', 'NIP (boleh kosong)', 'NAMA'];

    private const LEBAR = [6, 24, 40];

    public static function buat(): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Guru');

        $petunjuk = [
            'TEMPLATE AKUN GURU',
            'Isi mulai baris '.self::BARIS_MULAI.'. Baris '.self::BARIS_CONTOH.' hanya contoh, boleh dibiarkan.',
            'Satu baris untuk satu guru. Kolom NAMA wajib, NIP boleh kosong untuk guru honorer.',
            'Username dan kata sandi dibuat sistem. Mapel dan kelas dipilih guru sendiri saat membuat soal.',
            'Jangan menambah, memindahkan, atau mengganti nama kolom di baris '.self::BARIS_JUDUL.'.',
        ];

        foreach ($petunjuk as $nomor => $baris) {
            $kertas->setCellValue([1, $nomor + 1], $baris);
        }

        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $kertas->getStyle('A2:A5')->getFont()->getColor()->setRGB('475569');

        self::tulisJudul($kertas);

        $kertas->fromArray(['1', '198701012010011001', 'Budi Santoso'], null, 'A'.self::BARIS_CONTOH);
        $contoh = $kertas->getStyle('A'.self::BARIS_CONTOH.':C'.self::BARIS_CONTOH);
        $contoh->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        $contoh->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');

        $kertas->getStyle('A'.self::BARIS_MULAI.':C'.self::BARIS_MULAI)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');

        // NIP diformat teks supaya delapan belas angkanya tidak dibulatkan Excel.
        $kertas->getStyle('B'.self::BARIS_CONTOH.':B'.self::BATAS_BARIS)
            ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $kertas->setSelectedCell('A'.self::BARIS_MULAI);

        return $lembar;
    }

    private static function tulisJudul(Worksheet $kertas): void
    {
        foreach (self::KOLOM as $nomor => $nama) {
            $kertas->setCellValue([$nomor + 1, self::BARIS_JUDUL], $nama);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth(self::LEBAR[$nomor]);
        }

        $judul = $kertas->getStyle('A'.self::BARIS_JUDUL.':C'.self::BARIS_JUDUL);
        $judul->getFont()->setBold(true);
        $judul->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        $kertas->getStyle('B'.self::BARIS_JUDUL)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');

        $kertas->freezePane('A'.self::BARIS_CONTOH);
    }
}
