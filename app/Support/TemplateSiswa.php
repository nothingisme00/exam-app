<?php

namespace App\Support;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Template impor siswa satu sekolah. Dibuat ulang setiap diunduh karena kolom
// KELAS menawarkan daftar kelas tahun ajaran aktif sekolah itu. Daftarnya
// hanya saran, bukan pembatas, karena kelas yang belum ada ikut dibuat saat
// impor. Jenjangnya dibaca dari awal nama kelas, jadi tidak ada kolom tingkat.
// Bentuknya polos sejak 12 November 2026, lihat TemplatePolos.
class TemplateSiswa
{
    public const NAMA_BERKAS = 'Template_Siswa.xlsx';

    private const BATAS_BARIS = 1500;

    public static function buat(Collection $namaKelas): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Siswa');

        TemplatePolos::kepala($kertas, ['NISN' => 16, 'NAMA' => 40, 'KELAS' => 18, 'JURUSAN' => 20, 'AGAMA' => 16]);

        // NISN diformat teks supaya nol di depannya tidak dibuang Excel.
        $kertas->getStyle('A2:A'.self::BATAS_BARIS)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        TemplatePolos::caraMengisi($lembar, [
            'Cara mengisi',
            'Satu baris satu siswa, mulai baris 2. Semua kelas boleh dalam satu berkas.',
            'NISN, NAMA, dan KELAS wajib. JURUSAN dan AGAMA boleh kosong.',
            'Nama kelas diawali jenjang, misalnya X TKJ 1, XI DKV 2, atau 7A. Kelas yang belum ada dibuat otomatis.',
            'JURUSAN dan AGAMA ditulis per siswa, karena satu kelas boleh berisi beberapa jurusan.',
            'Username dan kata sandi dibuat sistem.',
        ]);

        // Sesudah Cara mengisi, supaya lembar yang terlihat tetap Siswa lalu
        // Cara mengisi.
        if ($namaKelas->isNotEmpty()) {
            self::pasangPilihan($lembar, $kertas, 'Daftar kelas', $namaKelas, 'C');
        }

        self::pasangPilihan($lembar, $kertas, 'Daftar agama', collect(SasaranMapel::AGAMA), 'E');
        $lembar->setActiveSheetIndex(0);

        return $lembar;
    }

    // Daftar ditaruh di lembar tersembunyi karena rumus daftar langsung
    // dibatasi 255 huruf, dan sekolah dengan puluhan kelas melewatinya. Tanpa
    // pesan penolakan, jadi nama kelas baru tetap boleh diketik, dan agama
    // yang salah ketik ditangkap layar periksa.
    private static function pasangPilihan(Spreadsheet $lembar, Worksheet $kertas, string $judul, Collection $isi, string $kolom): void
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

        $kertas->setDataValidation($kolom.'2:'.$kolom.self::BATAS_BARIS, $aturan);
    }
}
