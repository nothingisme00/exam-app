<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

// Template akun guru, hanya nama. Mapel dan kelas dipilih guru sendiri saat
// membuat paket, dan kolom NIP dibuang 3 Oktober 2026 atas keputusan pemilik
// produk karena guru sekolah swasta kebanyakan tidak punya NIP. Bentuknya
// polos sejak 12 November 2026, lihat TemplatePolos.
class TemplateGuru
{
    public const NAMA_BERKAS = 'Template_Guru.xlsx';

    public static function buat(): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Guru');

        TemplatePolos::kepala($kertas, ['NAMA' => 40]);

        TemplatePolos::caraMengisi($lembar, [
            'Cara mengisi',
            'Satu baris satu guru, mulai baris 2.',
            'Tulis nama lengkap. Username dan kata sandi dibuat sistem.',
        ]);

        return $lembar;
    }
}
