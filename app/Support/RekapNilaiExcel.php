<?php

namespace App\Support;

use App\Models\PaketUjian;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Rekap nilai dalam bentuk Excel.
//
// CATATAN PENTING: ini BUKAN berkas impor e-Rapor. PRD bagian 7.8 meminta
// bentuknya persis mengikuti format impor e-Rapor Kemendikdasmen yang dipakai
// sekolah, dan berkas templatenya belum tersedia. Sampai template itu diminta
// ke sekolah, yang bisa diunduh baru rekap biasa seperti ini.
class RekapNilaiExcel
{
    private const JUDUL = [
        'NISN', 'NAMA', 'NILAI AKHIR', 'JUMLAH BENAR', 'LAMA MENIT', 'CATATAN',
    ];

    public static function buat(PaketUjian $paket, array $rekap): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Rekap Nilai');

        $kertas->setCellValue('A1', $paket->nama);
        // Jenis ujian memakai sebutan sekolah, misalnya PAS, sama seperti di layar.
        $jenis = TampilanSekolah::sebutan($paket->sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian;
        $kertas->setCellValue('A2', $paket->mapel->nama.' · '.$jenis);
        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        foreach (self::JUDUL as $nomor => $nama) {
            $kertas->setCellValue([$nomor + 1, 4], $nama);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($nomor === 1 ? 34 : 16);
        }

        $judul = $kertas->getStyle('A4:F4');
        $judul->getFont()->setBold(true);
        $judul->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        $baris = 5;

        foreach ($rekap as $satu) {
            $kertas->setCellValueExplicit(
                [1, $baris],
                $satu['nomor_induk'] ?? $satu['identitas'],
                DataType::TYPE_STRING,
            );
            // Nama selalu teks. Yang diawali tanda sama dengan akan dijalankan
            // Excel sebagai rumus begitu berkasnya dibuka.
            $kertas->setCellValueExplicit([2, $baris], $satu['nama'], DataType::TYPE_STRING);
            $kertas->setCellValue([3, $baris], $satu['nilai']);
            $kertas->setCellValue([4, $baris], $satu['jumlah_benar']);
            $kertas->setCellValue([5, $baris], $satu['lama_menit']);
            $kertas->setCellValue([6, $baris], self::catatan($satu));

            $baris++;
        }

        $kertas->freezePane('A5');

        return $lembar;
    }

    // Nilai siswa dari rumah dihitung sama, hanya diberi tanda, keputusan
    // pemilik produk 5 Oktober 2026. Lama keluar dan buka dengan kode menyusul
    // bersama kunci layar 10 Oktober 2026.
    private static function catatan(array $satu): string
    {
        return implode(', ', array_filter([
            $satu['dari_rumah'] ? 'Dari rumah' : null,
            KunciLayar::tulisKeluar($satu['jumlah_keluar'], $satu['detik_keluar'] ?? 0),
            ($satu['buka_kode'] ?? 0) > 0 ? 'Dibuka dengan kode '.$satu['buka_kode'].' kali' : null,
            $satu['pernah_dibuka_kembali'] ? 'Pernah dibuka kembali' : null,
        ]));
    }

    public static function namaBerkas(PaketUjian $paket): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9]+/', '_', $paket->nama);

        return 'Rekap_Nilai_'.trim($bersih, '_').'.xlsx';
    }
}
