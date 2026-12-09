<?php

namespace App\Support;

use App\Models\Sekolah;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Kop berkas Excel unduhan, keputusan pemilik produk 9 Desember 2026: judul di
// baris pertama, lalu baris lain di bawahnya, logo kedua di kiri dan logo
// sekolah di kanan, sama dengan kop lembar cetak. Dipakai rekap nilai, hasil
// ujian, dan data siswa. Template impor sengaja tidak, karena pembacanya
// mencari baris judul tabel.
class KopExcel
{
    // Tinggi baris kop dalam poin. Baris pertama judul.
    private const TINGGI = [24, 16, 16];

    public static function pasang(Worksheet $kertas, Sekolah $sekolah, int $kolomAkhir, array $baris): void
    {
        foreach (array_values($baris) as $urut => $teks) {
            $nomor = $urut + 1;
            $kertas->mergeCells([1, $nomor, $kolomAkhir, $nomor]);
            $kertas->setCellValueExplicit([1, $nomor], $teks, DataType::TYPE_STRING);
            $kertas->getRowDimension($nomor)->setRowHeight(self::TINGGI[$urut] ?? 16);

            $gaya = $kertas->getStyle([1, $nomor, $kolomAkhir, $nomor]);
            $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $gaya->getFont()->setBold(true)->setSize($urut === 0 ? 15 : 10)->getColor()->setRGB($urut === 0 ? '1E3A8A' : '475569');
        }

        // Poin ke piksel tiga perempat, dan logo sedikit lebih pendek dari kop.
        $tinggi = (int) (array_sum(array_slice(self::TINGGI, 0, count($baris))) / 0.75) - 8;
        $logo = TampilanSekolah::logoKop($sekolah);

        if ($gambar = self::gambar($logo['jalurLogoKedua'], $tinggi)) {
            $gambar->setCoordinates('A1');
            $gambar->setOffsetX(4);
            $gambar->setOffsetY(4);
            $gambar->setWorksheet($kertas);
        }

        if ($gambar = self::gambar($logo['jalurLogo'], $tinggi)) {
            $lebar = $kertas->getColumnDimensionByColumn($kolomAkhir)->getWidth();
            $piksel = Drawing::cellDimensionToPixels(
                $lebar > 0 ? $lebar : 8.43,
                $kertas->getParent()->getDefaultStyle()->getFont(),
            );
            $gambar->setCoordinates(Coordinate::stringFromColumnIndex($kolomAkhir).'1');
            $gambar->setOffsetX(max(0, $piksel - $gambar->getWidth() - 4));
            $gambar->setOffsetY(4);
            $gambar->setWorksheet($kertas);
        }
    }

    // Sekolah latihan bernama "Latihan · ...", jadi yang ditulis nama aslinya.
    public static function namaSekolah(Sekolah $sekolah): string
    {
        return $sekolah->adalahLatihan()
            ? 'Simulasi '.Sekolah::findOrFail($sekolah->latihan_untuk_id)->nama
            : $sekolah->nama;
    }

    // Logo disimpan WebP, yang belum dikenal Excel 2016, jadi ditempel
    // sebagai PNG seperti gambar soal di TemplateSoal. Logo yang tidak
    // terbaca dilewati, kopnya tetap tulisan.
    private static function gambar(?string $jalur, int $tinggi): ?MemoryDrawing
    {
        $sumber = $jalur ? rescue(fn () => imagecreatefromstring(Storage::disk('public')->get($jalur)), false, false) : false;

        if ($sumber === false) {
            return null;
        }

        imagealphablending($sumber, false);
        imagesavealpha($sumber, true);

        $gambar = new MemoryDrawing;
        $gambar->setImageResource($sumber);
        $gambar->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
        $gambar->setMimeType(MemoryDrawing::MIMETYPE_PNG);
        $gambar->setHeight($tinggi);

        return $gambar;
    }
}
