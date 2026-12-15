<?php

namespace App\Support;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

// Template mata pelajaran, permintaan pemilik produk 12 November 2026.
// Polos seperti template lain, lihat TemplatePolos. JURUSAN dan AGAMA kosong
// berarti mapel umum. AGAMA sejak 28 November 2026, karena mapel agama dari
// Excel dulu selalu jadi Umum dan tidak menyaring siswanya. JENJANG sejak 15
// Desember 2026, kosong berarti semua jenjang.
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

        TemplatePolos::kepala($kertas, ['NAMA' => 36, 'KODE' => 12, 'JURUSAN' => 30, 'AGAMA' => 16, 'JENJANG' => 16]);

        // Kode berupa angka tidak berubah jadi bilangan.
        $kertas->getStyle('B2:B'.self::BATAS_BARIS)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        if ($jurusan->isNotEmpty()) {
            TemplatePolos::pilihan($lembar, $kertas, 'Daftar jurusan', $jurusan, 'C', self::BATAS_BARIS);
        }

        TemplatePolos::pilihan($lembar, $kertas, 'Daftar agama', collect(SasaranMapel::AGAMA), 'D', self::BATAS_BARIS);

        TemplatePolos::caraMengisi($lembar, [
            'Cara mengisi',
            'Satu baris satu mata pelajaran, mulai baris 2.',
            'NAMA dan KODE wajib. Kode tidak boleh sama, misalnya MTK.',
            'JURUSAN dan AGAMA kosong berarti mapel umum. Untuk mapel jurusan, pilih dari daftar.',
            'AGAMA untuk mapel agama, pilih dari daftar. Isi JURUSAN atau AGAMA, salah satu saja.',
            'JENJANG kosong berarti semua jenjang. Isi X atau X, XI kalau hanya untuk jenjang itu.',
        ]);

        return $lembar;
    }
}
