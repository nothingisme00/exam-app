<?php

namespace App\Support;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Template mata pelajaran, permintaan pemilik produk 12 November 2026.
// Polos seperti template lain, lihat TemplatePolos. JURUSAN kosong berarti
// mapel umum.
class TemplateMapel
{
    public const NAMA_BERKAS = 'Template_Mapel.xlsx';

    private const BATAS_BARIS = 500;

    // Jurusan dari data kelas sekolah itu, jadi templatenya per sekolah.
    public static function buat(Collection $jurusan): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Mapel');

        TemplatePolos::kepala($kertas, ['NAMA' => 36, 'KODE' => 12, 'JURUSAN' => 30]);

        // Kode berupa angka tidak berubah jadi bilangan.
        $kertas->getStyle('B2:B'.self::BATAS_BARIS)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        if ($jurusan->isNotEmpty()) {
            self::pasangPilihanJurusan($lembar, $kertas, $jurusan);
        }

        TemplatePolos::caraMengisi($lembar, [
            'Cara mengisi',
            'Satu baris satu mata pelajaran, mulai baris 2.',
            'NAMA dan KODE wajib. Kode tidak boleh sama, misalnya MTK.',
            'JURUSAN kosong berarti mapel umum. Untuk mapel jurusan, pilih dari daftar.',
        ]);

        return $lembar;
    }

    // Lembar tersembunyi seperti Daftar kelas di template siswa, karena
    // rumus daftar langsung dibatasi 255 huruf. Tanpa pesan penolakan, jadi
    // jurusan yang salah tetap ditangkap layar periksa dengan nomor barisnya.
    private static function pasangPilihanJurusan(Spreadsheet $lembar, Worksheet $kertas, Collection $jurusan): void
    {
        $daftar = $lembar->createSheet();
        $daftar->setTitle('Daftar jurusan');
        $daftar->fromArray($jurusan->map(fn ($nama) => [$nama])->values()->all());
        $daftar->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $aturan = new DataValidation;
        $aturan->setType(DataValidation::TYPE_LIST);
        $aturan->setAllowBlank(true);
        $aturan->setShowDropDown(true);
        $aturan->setShowErrorMessage(false);
        $aturan->setFormula1("'Daftar jurusan'!\$A\$1:\$A\$".$jurusan->count());

        $kertas->setDataValidation('C2:C'.self::BATAS_BARIS, $aturan);
    }
}
