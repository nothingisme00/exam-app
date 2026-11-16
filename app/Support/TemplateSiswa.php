<?php

namespace App\Support;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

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

        // ROMBEL sejak 16 November 2026, huruf atau nomor kelas paralel.
        TemplatePolos::kepala($kertas, ['NISN' => 16, 'NAMA' => 40, 'KELAS' => 18, 'JURUSAN' => 20, 'ROMBEL' => 10, 'AGAMA' => 16]);

        // NISN diformat teks supaya nol di depannya tidak dibuang Excel.
        $kertas->getStyle('A2:A'.self::BATAS_BARIS)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        TemplatePolos::caraMengisi($lembar, [
            'Cara mengisi',
            'Satu baris satu siswa, mulai baris 2. Semua kelas boleh dalam satu berkas.',
            'NISN, NAMA, dan KELAS wajib. JURUSAN dan AGAMA boleh kosong.',
            'KELAS boleh jenjang saja. X dengan JURUSAN DKV masuk kelas X DKV. Kelas yang belum ada dibuat otomatis.',
            'ROMBEL boleh kosong. Isi A, B, atau 1, 2 kalau jurusannya punya beberapa kelas.',
            'Username dan kata sandi dibuat sistem.',
        ]);

        // Sesudah Cara mengisi, supaya lembar yang terlihat tetap Siswa lalu
        // Cara mengisi. Nama kelas baru tetap boleh diketik, karena kelas yang
        // belum ada ikut dibuat saat impor.
        if ($namaKelas->isNotEmpty()) {
            TemplatePolos::pilihan($lembar, $kertas, 'Daftar kelas', $namaKelas, 'C', self::BATAS_BARIS);
        }

        TemplatePolos::pilihan($lembar, $kertas, 'Daftar agama', collect(SasaranMapel::AGAMA), 'F', self::BATAS_BARIS);

        return $lembar;
    }
}
