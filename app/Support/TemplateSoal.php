<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Template Excel untuk guru yang menyusun soal di rumah tanpa internet.
//
// Satu lembar per berkas, bukan tiga lembar dalam satu berkas. Tab di bawah
// layar Excel adalah hal yang paling sering tidak disadari guru, dan soal yang
// diketik di tab yang salah berarti pekerjaan satu malam hilang.
class TemplateSoal
{
    public const BARIS_JUDUL = 7;

    public const BARIS_CONTOH = 8;

    public const BARIS_MULAI = 9;

    public const LEVEL = [
        'pengetahuan' => 'Pengetahuan',
        'aplikasi' => 'Aplikasi',
        'penalaran' => 'Penalaran',
    ];

    public const HURUF = ['A', 'B', 'C', 'D', 'E'];

    private const BATAS_BARIS = 300;

    private const KOLOM = [
        'pgk' => [
            'NO', 'SOAL', 'PILIHAN A', 'PILIHAN B', 'PILIHAN C', 'PILIHAN D', 'PILIHAN E',
            'KUNCI', 'GAMBAR (boleh kosong)', 'MATERI (boleh kosong)', 'LEVEL (boleh kosong)', 'CERITA (boleh kosong)',
        ],
        'pg' => [
            'NO', 'SOAL', 'PILIHAN A', 'PILIHAN B', 'PILIHAN C', 'PILIHAN D', 'PILIHAN E',
            'KUNCI', 'GAMBAR (boleh kosong)', 'MATERI (boleh kosong)', 'LEVEL (boleh kosong)', 'CERITA (boleh kosong)',
        ],
        // Tanpa SKOR MAKSIMAL sejak 12 Oktober 2026, karena skor esai diberi
        // guru sesudah ujian. Berkas lama yang masih memuatnya tetap terbaca,
        // lihat BacaTemplateSoal::geserEsai.
        'esai' => [
            'NO', 'SOAL',
            'GAMBAR (boleh kosong)', 'MATERI (boleh kosong)', 'LEVEL (boleh kosong)', 'CERITA (boleh kosong)',
        ],
    ];

    public const JUDUL_SKOR_LAMA = 'SKOR MAKSIMAL';

    // Kolom pertama yang boleh dikosongkan. Yang dari sini ke kanan diberi
    // latar biru muda supaya guru tahu tanpa membaca petunjuk.
    private const KOLOM_PILIHAN = ['pg' => 9, 'pgk' => 9, 'esai' => 3];

    private const CONTOH = [
        'pgk' => [
            '1', 'Manakah yang termasuk pulau besar di Indonesia?', 'Sumatera', 'Bali', 'Kalimantan',
            'Madura', '', 'A,C', '', 'Geografi Indonesia', 'Aplikasi', '',
        ],
        'pg' => [
            '1', 'Ibu kota Provinsi Sumatera Utara adalah', 'Medan', 'Binjai', 'Pematang Siantar',
            'Tebing Tinggi', '', 'A', '', 'Geografi Indonesia', 'Pengetahuan', '',
        ],
        'esai' => [
            '1', 'Jelaskan tiga dampak letak geografis Indonesia terhadap iklimnya.',
            '', 'Geografi Indonesia', 'Penalaran', '',
        ],
    ];

    public static function namaBerkas(string $jenis): string
    {
        return match ($jenis) {
            'esai' => 'Template_Soal_Esai.xlsx',
            'pgk' => 'Template_Soal_Pilihan_Ganda_Kompleks.xlsx',
            default => 'Template_Soal_Pilihan_Ganda.xlsx',
        };
    }

    public static function buat(string $jenis): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle(match ($jenis) {
            'esai' => 'Soal Esai',
            'pgk' => 'Soal Pilihan Ganda Kompleks',
            default => 'Soal Pilihan Ganda',
        });

        self::tulisPetunjuk($kertas, $jenis);
        self::tulisJudul($kertas, $jenis);
        self::tulisContoh($kertas, $jenis);
        self::siapkanBarisIsian($kertas, $jenis);

        $kertas->setSelectedCell('A'.self::BARIS_MULAI);

        return $lembar;
    }

    private static function tulisPetunjuk(Worksheet $kertas, string $jenis): void
    {
        $wajib = $jenis === 'esai'
            ? 'Kolom NO dan SOAL wajib diisi.'
            : 'Kolom NO, SOAL, PILIHAN A, PILIHAN B, dan KUNCI wajib diisi.';

        if ($jenis === 'pgk') {
            $wajib .= ' Jawaban benar boleh lebih dari satu, tulis hurufnya dipisah koma, contohnya A,C,E.';
        }

        $petunjuk = [
            match ($jenis) {
                'esai' => 'TEMPLATE SOAL ESAI',
                'pgk' => 'TEMPLATE SOAL PILIHAN GANDA KOMPLEKS',
                default => 'TEMPLATE SOAL PILIHAN GANDA',
            },
            'Isi mulai baris '.self::BARIS_MULAI.'. Baris '.self::BARIS_CONTOH.' hanya contoh, boleh dibiarkan.',
            $wajib,
            'Kolom berlatar biru muda boleh dikosongkan. Soal yang CERITA-nya sama persis jadi satu kelompok.',
            'Soal bergambar: tulis nama berkasnya di kolom GAMBAR, lalu unggah gambarnya bersama berkas ini.',
            'Jangan menambah, memindahkan, atau mengganti nama kolom di baris '.self::BARIS_JUDUL.'.',
        ];

        foreach ($petunjuk as $nomor => $baris) {
            $kertas->setCellValue([1, $nomor + 1], $baris);
        }

        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $kertas->getStyle('A2:A6')->getFont()->getColor()->setRGB('475569');
    }

    private static function tulisJudul(Worksheet $kertas, string $jenis): void
    {
        $kolom = self::KOLOM[$jenis];

        foreach ($kolom as $nomor => $nama) {
            $kertas->setCellValue([$nomor + 1, self::BARIS_JUDUL], $nama);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($nomor === 1 || str_starts_with($nama, 'CERITA') ? 52 : 18);
        }

        $kertas->getColumnDimensionByColumn(1)->setWidth(6);

        $akhir = self::huruf(count($kolom));
        $judul = $kertas->getStyle('A'.self::BARIS_JUDUL.':'.$akhir.self::BARIS_JUDUL);
        $judul->getFont()->setBold(true);
        $judul->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $judul->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);

        $kertas->getStyle(self::huruf(self::KOLOM_PILIHAN[$jenis]).self::BARIS_JUDUL.':'.$akhir.self::BARIS_JUDUL)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');

        $kertas->freezePane('A'.self::BARIS_CONTOH);
    }

    private static function tulisContoh(Worksheet $kertas, string $jenis): void
    {
        foreach (self::CONTOH[$jenis] as $nomor => $nilai) {
            $kertas->setCellValue([$nomor + 1, self::BARIS_CONTOH], $nilai);
        }

        $akhir = self::huruf(count(self::KOLOM[$jenis]));
        $contoh = $kertas->getStyle('A'.self::BARIS_CONTOH.':'.$akhir.self::BARIS_CONTOH);
        $contoh->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        $contoh->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
    }

    private static function siapkanBarisIsian(Worksheet $kertas, string $jenis): void
    {
        $akhir = self::huruf(count(self::KOLOM[$jenis]));

        $kertas->getStyle('A'.self::BARIS_MULAI.':'.$akhir.self::BARIS_MULAI)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');

        $kertas->getStyle('B'.self::BARIS_MULAI.':B'.self::BATAS_BARIS)
            ->getAlignment()->setWrapText(true);
        $kertas->getStyle($akhir.self::BARIS_MULAI.':'.$akhir.self::BATAS_BARIS)
            ->getAlignment()->setWrapText(true);

        if ($jenis === 'pg') {
            self::pasangDaftar($kertas, 'H', self::HURUF, 'Pilih satu huruf A sampai E.');
        }

        // LEVEL tepat di kiri CERITA, kolom paling kanan.
        self::pasangDaftar($kertas, self::huruf(count(self::KOLOM[$jenis]) - 1), array_values(self::LEVEL), 'Boleh dikosongkan.');
    }

    private static function pasangDaftar(Worksheet $kertas, string $kolom, array $isi, string $pesan): void
    {
        for ($baris = self::BARIS_MULAI; $baris <= self::BATAS_BARIS; $baris++) {
            $aturan = $kertas->getCell($kolom.$baris)->getDataValidation();
            $aturan->setType(DataValidation::TYPE_LIST);
            $aturan->setErrorStyle(DataValidation::STYLE_STOP);
            $aturan->setAllowBlank(true);
            $aturan->setShowDropDown(true);
            $aturan->setShowErrorMessage(true);
            $aturan->setErrorTitle('Isian belum sesuai');
            $aturan->setError($pesan);
            $aturan->setFormula1('"'.implode(',', $isi).'"');
        }
    }

    private static function huruf(int $nomor): string
    {
        return Coordinate::stringFromColumnIndex($nomor);
    }
}
