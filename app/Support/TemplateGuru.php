<?php

namespace App\Support;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// Template akun guru. Mapel dan kelas yang diajar dipilih guru sendiri saat
// membuat paket, dan kolom NIP dibuang 3 Oktober 2026 atas keputusan pemilik
// produk karena guru sekolah swasta kebanyakan tidak punya NIP. Bentuknya
// polos sejak 12 November 2026, lihat TemplatePolos.
//
// WALI KELAS sejak 16 November 2026, keputusan pemilik produk, supaya wali
// kelas tidak perlu diatur satu kelas sekali sesudah impor. Daftar kelasnya
// dari tahun ajaran aktif, jadi templatenya per sekolah.
class TemplateGuru
{
    public const NAMA_BERKAS = 'Template_Guru.xlsx';

    private const BATAS_BARIS = 500;

    public static function buat(Collection $namaKelas): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Guru');

        TemplatePolos::kepala($kertas, ['NAMA' => 40, 'WALI KELAS' => 20]);

        TemplatePolos::caraMengisi($lembar, [
            'Cara mengisi',
            'Satu baris satu guru, mulai baris 2.',
            'Tulis nama lengkap. Username dan kata sandi dibuat sistem.',
            'WALI KELAS boleh kosong. Isi nama kelas yang diwalikan, misalnya X DKV.',
        ]);

        if ($namaKelas->isNotEmpty()) {
            TemplatePolos::pilihan($lembar, $kertas, 'Daftar kelas', $namaKelas, 'B', self::BATAS_BARIS);
        }

        return $lembar;
    }
}
