<?php

namespace App\Support;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Template impor siswa satu sekolah. Dibuat ulang setiap diunduh karena kolom
// KELAS menawarkan daftar kelas tahun ajaran aktif sekolah itu. Daftarnya
// hanya saran, bukan pembatas, karena kelas yang belum ada ikut dibuat saat
// impor. Jenjangnya dibaca dari awal nama kelas, jadi tidak ada kolom tingkat.
// Sengaja hanya lima kolom supaya TU atau operator Dapodik bisa mengisinya
// tanpa penjelasan, keputusan pemilik produk 3 Oktober 2026.
class TemplateSiswa
{
    public const BARIS_JUDUL = 7;

    public const BARIS_CONTOH = 8;

    public const BARIS_MULAI = 9;

    public const NAMA_BERKAS = 'Template_Siswa.xlsx';

    private const BATAS_BARIS = 1500;

    private const KOLOM = ['NO', 'NISN', 'NAMA', 'KELAS', 'JURUSAN (boleh kosong)'];

    private const LEBAR = [6, 16, 40, 18, 30];

    public static function buat(Collection $namaKelas): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Siswa');

        self::tulisPetunjuk($kertas);
        self::tulisJudul($kertas);
        self::tulisContoh($kertas, $namaKelas->first() ?? 'X TKJ 1');
        self::siapkanBarisIsian($lembar, $kertas, $namaKelas);

        $kertas->setSelectedCell('A'.self::BARIS_MULAI);

        return $lembar;
    }

    private static function tulisPetunjuk(Worksheet $kertas): void
    {
        $petunjuk = [
            'TEMPLATE DATA SISWA',
            'Isi mulai baris '.self::BARIS_MULAI.'. Baris '.self::BARIS_CONTOH.' hanya contoh, boleh dibiarkan.',
            'Kolom NISN, NAMA, dan KELAS wajib diisi. Satu baris untuk satu siswa, semua kelas dalam satu berkas.',
            'Nama kelas diawali jenjang, misalnya X TKJ 1, XI DKV 2, atau 7A. Kelas yang belum ada dibuat otomatis.',
            'Username dan kata sandi siswa dibuat sistem. Kolom berlatar biru muda boleh dikosongkan.',
            'Jangan menambah, memindahkan, atau mengganti nama kolom di baris '.self::BARIS_JUDUL.'.',
        ];

        foreach ($petunjuk as $nomor => $baris) {
            $kertas->setCellValue([1, $nomor + 1], $baris);
        }

        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $kertas->getStyle('A2:A6')->getFont()->getColor()->setRGB('475569');
    }

    private static function tulisJudul(Worksheet $kertas): void
    {
        foreach (self::KOLOM as $nomor => $nama) {
            $kertas->setCellValue([$nomor + 1, self::BARIS_JUDUL], $nama);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth(self::LEBAR[$nomor]);
        }

        $judul = $kertas->getStyle('A'.self::BARIS_JUDUL.':E'.self::BARIS_JUDUL);
        $judul->getFont()->setBold(true);
        $judul->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $judul->getAlignment()->setWrapText(true);

        $kertas->getStyle('E'.self::BARIS_JUDUL)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');

        $kertas->freezePane('A'.self::BARIS_CONTOH);
    }

    private static function tulisContoh(Worksheet $kertas, string $kelas): void
    {
        $kertas->fromArray(['1', '0051234567', 'Siti Rahma', $kelas, 'Teknik Komputer dan Jaringan'], null, 'A'.self::BARIS_CONTOH);

        $contoh = $kertas->getStyle('A'.self::BARIS_CONTOH.':E'.self::BARIS_CONTOH);
        $contoh->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        $contoh->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
    }

    // NISN diformat teks supaya nol di depannya tidak dibuang Excel. Daftar
    // kelas ditaruh di lembar tersembunyi karena rumus daftar langsung dibatasi
    // 255 huruf, dan sekolah dengan puluhan kelas melewatinya.
    private static function siapkanBarisIsian(Spreadsheet $lembar, Worksheet $kertas, Collection $namaKelas): void
    {
        $kertas->getStyle('A'.self::BARIS_MULAI.':E'.self::BARIS_MULAI)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');

        $kertas->getStyle('B'.self::BARIS_CONTOH.':B'.self::BATAS_BARIS)
            ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        if ($namaKelas->isEmpty()) {
            return;
        }

        $daftar = $lembar->createSheet();
        $daftar->setTitle('Daftar kelas');
        $daftar->fromArray($namaKelas->map(fn ($nama) => [$nama])->all());
        $daftar->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        // Tanpa pesan penolakan, jadi nama kelas baru tetap boleh diketik.
        $kertas->setDataValidation(
            'D'.self::BARIS_MULAI.':D'.self::BATAS_BARIS,
            self::daftar("'Daftar kelas'!\$A\$1:\$A\$".$namaKelas->count()),
        );
    }

    private static function daftar(string $rumus): DataValidation
    {
        $aturan = new DataValidation;
        $aturan->setType(DataValidation::TYPE_LIST);
        $aturan->setErrorStyle(DataValidation::STYLE_STOP);
        $aturan->setAllowBlank(true);
        $aturan->setShowDropDown(true);
        $aturan->setShowErrorMessage(false);
        $aturan->setFormula1($rumus);

        return $aturan;
    }
}
