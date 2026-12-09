<?php

namespace App\Support;

use App\Http\Controllers\Operator\KartuController;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;

// Data semua siswa tahun ajaran aktif dalam satu tabel Excel dengan slicer
// Jenjang, Jurusan, dan Kelas, keputusan pemilik produk 8 Desember 2026.
// Isinya sama dengan Cetak semua kartu, termasuk username dan kata sandi.
//
// PhpSpreadsheet tidak mengenal slicer, jadi berkas disimpan dulu sebagai tabel
// biasa lalu bagian slicer ditulis langsung ke zip-nya. Bentuk XML-nya disalin
// dari berkas yang dibuat Excel 2016 sendiri. Slicer hanya tampil di Excel 2013
// ke atas. Program lain tetap mendapat tabel dengan panah saring dan urut.
class DataSiswaExcel
{
    private const JUDUL = ['Jenjang', 'Kelas', 'No absen', 'NISN', 'Nama', 'Jurusan', 'Agama', 'Username', 'Kata sandi'];

    private const LEBAR = [11, 16, 11, 14, 34, 14, 12, 13, 13];

    // Nomor kolom tabel mulai 1, dalam urutan permintaan pemilik produk.
    private const SLICER = ['Jenjang' => 1, 'Jurusan' => 6, 'Kelas' => 2];

    public static function namaBerkas(Sekolah $sekolah, string $tahun): string
    {
        return 'Data siswa '.($sekolah->adalahLatihan() ? 'simulasi ' : '').str_replace('/', '-', $tahun).'.xlsx';
    }

    // Mengembalikan jalur berkas sementara dan nama unduhannya.
    public static function buat(Sekolah $sekolah): array
    {
        $kelas = KartuController::kelasBersiswa($sekolah)
            ->load(['siswa' => fn ($kueri) => $kueri->select('pengguna.id', 'nama', 'identitas', 'nomor_induk', 'jurusan', 'agama', 'kata_sandi_kartu')]);

        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Data siswa');

        foreach (self::JUDUL as $nomor => $nama) {
            $kertas->setCellValue([$nomor + 1, 5], $nama);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth(self::LEBAR[$nomor]);
        }

        KopExcel::pasang($kertas, $sekolah, count(self::JUDUL), [
            'DATA SISWA',
            KopExcel::namaSekolah($sekolah),
            'Tahun Pelajaran '.$kelas->first()->tahunAjaran->nama.'  ·  Diunduh '.now()->translatedFormat('j F Y'),
        ]);

        $baris = 6;
        $isi = ['Jenjang' => [], 'Jurusan' => [], 'Kelas' => []];

        foreach ($kelas as $satu) {
            $jenjang = PaketUjian::namaTingkat($satu->tingkat) ?? '';

            foreach (AbsenKelas::urutkan($satu->siswa)->values() as $urut => $siswa) {
                /** @var Pengguna $siswa */
                $jurusan = $siswa->jurusan ?? $satu->jurusan ?? '';
                $teks = [
                    1 => $jenjang, 2 => $satu->nama, 4 => $siswa->nomor_induk ?? '', 5 => $siswa->nama,
                    6 => $jurusan, 7 => $siswa->agama ?? '', 8 => $siswa->identitas,
                    9 => $siswa->kata_sandi_kartu ?? 'Tidak tersimpan',
                ];

                // Semua teks ditulis sebagai teks, supaya nama berawalan tanda
                // sama dengan tidak dijalankan Excel sebagai rumus dan NISN
                // tidak kehilangan nol di depan.
                foreach ($teks as $kolom => $nilai) {
                    $kertas->setCellValueExplicit([$kolom, $baris], $nilai, DataType::TYPE_STRING);
                }
                $kertas->getCell([4, $baris])->getIgnoredErrors()->setNumberStoredAsText(true);
                $kertas->setCellValue([3, $baris], $urut + 1);

                $isi['Jenjang'][$jenjang] = true;
                $isi['Jurusan'][$jurusan] = true;
                $isi['Kelas'][$satu->nama] = true;
                $baris++;
            }
        }

        $akhir = $baris - 1;

        $tabel = new Table('A5:I'.$akhir, 'DataSiswa');
        $tabel->setStyle((new TableStyle(TableStyle::TABLE_STYLE_MEDIUM2))->setShowRowStripes(true));
        $kertas->addTable($tabel);

        $kertas->freezePane('A6');
        $kertas->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:I'.$akhir)
            ->setRowsToRepeatAtTopByStartAndEnd(5, 5);
        // Kolom slicer sedikit lebar supaya nama kelas muat dua sebaris.
        foreach (['K', 'L', 'M'] as $kolom) {
            $kertas->getColumnDimension($kolom)->setWidth(13);
        }

        $jalur = tempnam(sys_get_temp_dir(), 'siswa');
        (new Xlsx($lembar))->save($jalur);
        self::pasangSlicer($jalur, array_map('count', $isi));

        return [$jalur, self::namaBerkas($sekolah, $kelas->first()->tahunAjaran->nama)];
    }

    // $jumlah berisi banyaknya pilihan tiap slicer, untuk menakar tingginya.
    private static function pasangSlicer(string $jalur, array $jumlah): void
    {
        $zip = new ZipArchive;
        $zip->open($jalur);

        preg_match('/<table[^>]* id="(\d+)"/', $zip->getFromName('xl/tables/table1.xml'), $cocok);
        $idTabel = $cocok[1];

        $ns = 'xmlns="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main" '
            .'xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" mc:Ignorable="x" '
            .'xmlns:x="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $kepala = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";

        $nama = [];
        $slicer = '';
        $jangkar = '';
        // Sejajar kepala tabel di baris 5, di bawah kop.
        $barisMulai = 4;
        $nomor = 0;

        foreach (self::SLICER as $judul => $kolom) {
            $nomor++;
            $cache = 'Slicer_'.$judul;
            $nama[] = $cache;
            // Kelas yang banyak ditata dua kolom supaya slicernya tidak terlalu panjang.
            $lajur = $jumlah[$judul] > 6 ? 2 : 1;
            $tinggi = 3 + (int) ceil(1.6 * ceil(max($jumlah[$judul], 1) / $lajur));

            $zip->addFromString("xl/slicerCaches/slicerCache{$nomor}.xml", $kepala
                ."<slicerCacheDefinition {$ns} name=\"{$cache}\" sourceName=\"{$judul}\"><extLst>"
                .'<x:ext uri="{2F2917AC-EB37-4324-AD4E-5DD8C200BD13}" xmlns:x15="http://schemas.microsoft.com/office/spreadsheetml/2010/11/main">'
                ."<x15:tableSlicerCache tableId=\"{$idTabel}\" column=\"{$kolom}\"/></x:ext></extLst></slicerCacheDefinition>");

            $slicer .= "<slicer name=\"{$judul}\" cache=\"{$cache}\" caption=\"{$judul}\" "
                .($lajur > 1 ? "columnCount=\"{$lajur}\" " : '').'rowHeight="241300"/>';

            // Absolut, supaya slicer tidak ikut mengecil atau bergeser saat
            // baris tabel disembunyikan oleh saringan.
            $barisAkhir = $barisMulai + $tinggi;
            $jangkar .= '<xdr:twoCellAnchor editAs="absolute">'
                ."<xdr:from><xdr:col>10</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>{$barisMulai}</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from>"
                ."<xdr:to><xdr:col>13</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>{$barisAkhir}</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to>"
                .'<mc:AlternateContent xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006">'
                .'<mc:Choice xmlns:sle15="http://schemas.microsoft.com/office/drawing/2012/slicer" Requires="sle15">'
                .'<xdr:graphicFrame macro=""><xdr:nvGraphicFramePr>'
                .'<xdr:cNvPr id="'.(100 + $nomor)."\" name=\"{$judul}\"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr>"
                .'<xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm><a:graphic>'
                .'<a:graphicData uri="http://schemas.microsoft.com/office/drawing/2010/slicer">'
                ."<sle:slicer xmlns:sle=\"http://schemas.microsoft.com/office/drawing/2010/slicer\" name=\"{$judul}\"/>"
                .'</a:graphicData></a:graphic></xdr:graphicFrame></mc:Choice><mc:Fallback>'
                .'<xdr:sp macro="" textlink=""><xdr:nvSpPr><xdr:cNvPr id="0" name=""/><xdr:cNvSpPr><a:spLocks noTextEdit="1"/></xdr:cNvSpPr></xdr:nvSpPr>'
                .'<xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:solidFill><a:prstClr val="white"/></a:solidFill></xdr:spPr>'
                .'<xdr:txBody><a:bodyPr vertOverflow="clip" horzOverflow="clip"/><a:lstStyle/>'
                ."<a:p><a:r><a:rPr lang=\"id-ID\" sz=\"1100\"/><a:t>Penyaring {$judul} butuh Excel 2013 ke atas. Pakai tombol panah di judul kolom.</a:t></a:r></a:p>"
                .'</xdr:txBody></xdr:sp></mc:Fallback></mc:AlternateContent><xdr:clientData/></xdr:twoCellAnchor>';
            $barisMulai = $barisAkhir + 1;
        }

        $zip->addFromString('xl/slicers/slicer1.xml', $kepala."<slicers {$ns}>{$slicer}</slicers>");

        // Logo kop sudah ditulis PhpSpreadsheet ke drawing1.xml beserta
        // rujukannya di lembar, jadi slicer menumpang di sana. Satu lembar
        // hanya boleh punya satu drawing.
        $gambarLogo = $zip->getFromName('xl/drawings/drawing1.xml');
        $zip->addFromString('xl/drawings/drawing1.xml', $gambarLogo !== false
            ? str_replace('</xdr:wsDr>', $jangkar.'</xdr:wsDr>', $gambarLogo)
            : $kepala.'<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" '
                .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'.$jangkar.'</xdr:wsDr>');

        $hubungan = fn (string $id, string $jenis, string $tujuan) => "<Relationship Id=\"{$id}\" Type=\"{$jenis}\" Target=\"{$tujuan}\"/>";
        $relasiSlicerCache = 'http://schemas.microsoft.com/office/2007/relationships/slicerCache';

        // Buku kerja: nama Slicer_*, rujukan cache, dan ext x15:slicerCaches.
        $buku = $zip->getFromName('xl/workbook.xml');
        $namaSlicer = implode('', array_map(fn ($satu) => "<definedName name=\"{$satu}\">#N/A</definedName>", $nama));
        $buku = str_contains($buku, '<definedNames>')
            ? str_replace('<definedNames>', '<definedNames>'.$namaSlicer, $buku)
            : str_replace('</sheets>', '</sheets><definedNames>'.$namaSlicer.'</definedNames>', $buku);
        $daftarCache = implode('', array_map(fn ($n) => "<x14:slicerCache r:id=\"rIdIrisan{$n}\"/>", range(1, count($nama))));
        $buku = str_replace('</workbook>', '<extLst><ext uri="{46BE6895-7355-4a93-B00E-2C351335B9C9}" '
            .'xmlns:x15="http://schemas.microsoft.com/office/spreadsheetml/2010/11/main">'
            .'<x15:slicerCaches xmlns:x14="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main">'
            .$daftarCache.'</x15:slicerCaches></ext></extLst></workbook>', $buku);
        $zip->addFromString('xl/workbook.xml', $buku);

        $relasiBuku = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $tambahan = implode('', array_map(fn ($n) => $hubungan("rIdIrisan{$n}", $relasiSlicerCache, "slicerCaches/slicerCache{$n}.xml"), range(1, count($nama))));
        $zip->addFromString('xl/_rels/workbook.xml.rels', str_replace('</Relationships>', $tambahan.'</Relationships>', $relasiBuku));

        // Lembar: elemen drawing sebelum tableParts, dan ext x14:slicerList.
        $lembar = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($gambarLogo === false) {
            $lembar = str_replace('<tableParts', '<drawing r:id="rIdIrisanGambar"/><tableParts', $lembar);
        }
        $lembar = str_replace('</worksheet>', '<extLst><ext uri="{3A4CF648-6AED-40f4-86FF-DC5316D8AED3}" '
            .'xmlns:x15="http://schemas.microsoft.com/office/spreadsheetml/2010/11/main">'
            .'<x14:slicerList xmlns:x14="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main">'
            .'<x14:slicer r:id="rIdIrisanDaftar"/></x14:slicerList></ext></extLst></worksheet>', $lembar);
        $zip->addFromString('xl/worksheets/sheet1.xml', $lembar);

        $relasiLembar = $zip->getFromName('xl/worksheets/_rels/sheet1.xml.rels');
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', str_replace('</Relationships>',
            ($gambarLogo === false ? $hubungan('rIdIrisanGambar', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing', '../drawings/drawing1.xml') : '')
            .$hubungan('rIdIrisanDaftar', 'http://schemas.microsoft.com/office/2007/relationships/slicer', '../slicers/slicer1.xml')
            .'</Relationships>', $relasiLembar));

        $jenis = $zip->getFromName('[Content_Types].xml');
        $timpa = fn (string $bagian, string $isi) => "<Override PartName=\"{$bagian}\" ContentType=\"{$isi}\"/>";
        $tambahan = implode('', array_map(fn ($n) => $timpa("/xl/slicerCaches/slicerCache{$n}.xml", 'application/vnd.ms-excel.slicerCache+xml'), range(1, count($nama))))
            .$timpa('/xl/slicers/slicer1.xml', 'application/vnd.ms-excel.slicer+xml')
            .($gambarLogo === false ? $timpa('/xl/drawings/drawing1.xml', 'application/vnd.openxmlformats-officedocument.drawing+xml') : '');
        $zip->addFromString('[Content_Types].xml', str_replace('</Types>', $tambahan.'</Types>', $jenis));

        $zip->close();
    }
}
