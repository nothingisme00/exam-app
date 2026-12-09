<?php

namespace App\Support;

use App\Models\PaketUjian;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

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

        foreach (self::JUDUL as $nomor => $nama) {
            $kertas->setCellValue([$nomor + 1, 5], $nama);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($nomor === 1 ? 34 : 16);
        }

        // Jenis ujian memakai sebutan sekolah, misalnya PAS, sama seperti di layar.
        $jenis = TampilanSekolah::sebutan($paket->sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian;
        KopExcel::pasang($kertas, $paket->sekolah, count(self::JUDUL), [
            $paket->nama,
            KopExcel::namaSekolah($paket->sekolah),
            $paket->mapel->nama.' · '.$jenis,
        ]);

        $judul = $kertas->getStyle('A5:F5');
        $judul->getFont()->setBold(true);
        $judul->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        $baris = 6;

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

        $kertas->freezePane('A6');
        // Muat selebar kertas, supaya logo kanan kop tidak terlempar ke
        // halaman kedua saat dicetak.
        $kertas->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);

        return $lembar;
    }

    // Nilai siswa dari rumah dihitung sama, hanya diberi tanda, keputusan
    // pemilik produk 5 Oktober 2026. Dipakai juga kolom Keterangan di laporan
    // nilai cetak, supaya kertas dan Excel tidak berbeda pendapat.
    public static function catatan(array $satu): string
    {
        return implode(', ', array_filter([
            $satu['dari_rumah'] ? 'Dari rumah' : null,
            $satu['jumlah_keluar'] > 0 ? 'Keluar halaman '.$satu['jumlah_keluar'].' kali' : null,
            $satu['pernah_dibuka_kembali'] ? 'Pernah dibuka kembali' : null,
        ]));
    }

    public static function namaBerkas(PaketUjian $paket): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9]+/', '_', $paket->nama);

        return 'Rekap_Nilai_'.($paket->sekolah->adalahLatihan() ? 'Simulasi_' : '').trim($bersih, '_').'.xlsx';
    }
}
