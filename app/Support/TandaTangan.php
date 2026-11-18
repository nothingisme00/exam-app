<?php

namespace App\Support;

use App\Models\Sekolah;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SplFixedArray;

// Tanda tangan kepala sekolah untuk kartu ujian dan rapor, keputusan pemilik
// produk 18 November 2026. Operator mengunggah foto tanda tangan di kertas,
// latarnya dibuang di sini, dan gambarnya dipotong rapat ke goresannya supaya
// letaknya di tengah ruang tanda tangan tepat.
//
// Disimpan di cakram privat, bukan public seperti logo. Tanda tangan bisa
// dipakai memalsukan surat, jadi hanya disajikan untuk operator dan guru
// sekolah itu lewat TandaTanganController.
class TandaTangan
{
    public const PESAN = 'Tanda tangan tidak terbaca. Foto ulang di kertas putih dengan pena gelap.';

    private const CAKRAM = 'local';

    // Lebar dibaca sebelum dibersihkan, supaya foto yang lolos dari browser
    // tanpa dikecilkan tidak membuat server memeriksa jutaan piksel.
    private const LEBAR_BACA = 800;

    // Cukup untuk 50 mm di rapor, lebar tanda tangan terbesar.
    private const LEBAR_SIMPAN = 400;

    // Goresan yang lebih pucat dari ini dianggap bintik kertas.
    private const AMBANG = 0.2;

    private const SISA_TEPI = 4;

    public static function simpan(Sekolah $sekolah, UploadedFile $berkas): bool
    {
        $sumber = @imagecreatefromstring(file_get_contents($berkas->getRealPath()));
        $bersih = $sumber ? self::bersihkan($sumber) : null;

        if (! $bersih) {
            return false;
        }

        ob_start();
        imagepng($bersih, null, 9);
        $nama = 'ttd/'.Str::ulid().'.png';
        Storage::disk(self::CAKRAM)->put($nama, ob_get_clean());

        $lama = $sekolah->tampilan['ttd_kepala'] ?? null;
        $sekolah->update(['tampilan' => [...$sekolah->tampilan, 'ttd_kepala' => $nama]]);

        if ($lama) {
            Storage::disk(self::CAKRAM)->delete($lama);
        }

        return true;
    }

    public static function hapus(Sekolah $sekolah): void
    {
        $lama = $sekolah->tampilan['ttd_kepala'] ?? null;
        $sekolah->update(['tampilan' => Arr::except($sekolah->tampilan, 'ttd_kepala')]);

        if ($lama) {
            Storage::disk(self::CAKRAM)->delete($lama);
        }
    }

    // Nama berkas ikut di alamat supaya tanda tangan yang diganti langsung
    // tampil, bukan salinan lama dari tembolok browser.
    public static function alamat(?Sekolah $sekolah): ?string
    {
        $jalur = TampilanSekolah::isi($sekolah)['ttd_kepala'];

        return $jalur ? '/tanda-tangan-kepala?v='.pathinfo($jalur, PATHINFO_FILENAME) : null;
    }

    public static function jalur(Sekolah $sekolah): ?string
    {
        $jalur = TampilanSekolah::isi($sekolah)['ttd_kepala'];

        return $jalur && Storage::disk(self::CAKRAM)->exists($jalur) ? $jalur : null;
    }

    // Null kalau kertas dan tinta hampir sama terang, atau tidak ada goresan.
    public static function bersihkan(GdImage $sumber): ?GdImage
    {
        $sumber = self::kecilkan($sumber, self::LEBAR_BACA);
        $lebar = imagesx($sumber);
        $tinggi = imagesy($sumber);

        // Kecerahan tiap piksel. Piksel transparan dianggap kertas.
        $terang = new SplFixedArray($lebar * $tinggi);

        for ($y = 0; $y < $tinggi; $y++) {
            for ($x = 0; $x < $lebar; $x++) {
                $terang[$y * $lebar + $x] = self::terang(imagecolorat($sumber, $x, $y));
            }
        }

        // Warna kertas dibaca per petak, bukan satu untuk seluruh foto, karena
        // foto HP hampir selalu lebih gelap di satu sisi oleh bayangan tangan.
        // Tanpa itu sisi yang berbayang ikut terbaca tinta.
        $kertas = self::kertasSetempat($terang, $lebar, $tinggi);

        // Kedalaman tinta adalah selisih terdalam terhadap kertas di
        // sekitarnya, dari persentil 99,95 supaya satu bintik hitam tidak
        // dipakai. Goresan tanda tangan sering kurang dari satu persen foto.
        $histogram = array_fill(0, 256, 0);

        foreach ($terang as $i => $nilai) {
            $histogram[max(0, $kertas[$i] - $nilai)]++;
        }

        $dalam = self::persentil($histogram, 0.9995);

        if ($dalam < 60) {
            return null;
        }

        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($hasil, false);
        imagesavealpha($hasil, true);
        imagefill($hasil, 0, 0, imagecolorallocatealpha($hasil, 0, 0, 0, 127));

        [$kiri, $atas, $kanan, $bawah] = [$lebar, $tinggi, -1, -1];

        for ($y = 0; $y < $tinggi; $y++) {
            for ($x = 0; $x < $lebar; $x++) {
                $i = $y * $lebar + $x;
                $gelap = ($kertas[$i] - $terang[$i]) / $dalam;

                if ($gelap <= self::AMBANG) {
                    continue;
                }

                // Tepi goresan setengah tembus, jadi garisnya tetap halus.
                $tebal = min(1, ($gelap - self::AMBANG) / 0.5);

                // Warna tepi goresan bercampur kertas. Campuran kertasnya
                // dikeluarkan, supaya tepi tidak berbayang keputihan.
                $warna = imagecolorat($sumber, $x, $y);
                $rgb = array_map(
                    fn (int $nilai) => (int) max(0, min(255, round(($nilai - $kertas[$i] * (1 - $tebal)) / $tebal))),
                    [($warna >> 16) & 0xFF, ($warna >> 8) & 0xFF, $warna & 0xFF],
                );

                imagesetpixel($hasil, $x, $y, imagecolorallocatealpha($hasil, ...[...$rgb, 127 - (int) round($tebal * 127)]));

                [$kiri, $atas, $kanan, $bawah] = [min($kiri, $x), min($atas, $y), max($kanan, $x), max($bawah, $y)];
            }
        }

        if ($kanan < 0) {
            return null;
        }

        // Dipotong rapat ke goresannya, supaya gambar yang diletakkan di tengah
        // ruang tanda tangan benar benar di tengah.
        $kiri = max(0, $kiri - self::SISA_TEPI);
        $atas = max(0, $atas - self::SISA_TEPI);
        $potong = imagecrop($hasil, [
            'x' => $kiri,
            'y' => $atas,
            'width' => min($lebar, $kanan + self::SISA_TEPI + 1) - $kiri,
            'height' => min($tinggi, $bawah + self::SISA_TEPI + 1) - $atas,
        ]);
        imagealphablending($potong, false);
        imagesavealpha($potong, true);

        return self::kecilkan($potong, self::LEBAR_SIMPAN);
    }

    // Kertas tiap petak 32 piksel adalah persentil 90 kecerahannya, lalu
    // dihaluskan di antara titik tengah petak supaya tidak ada batas petak
    // yang terlihat di hasilnya.
    private static function kertasSetempat(SplFixedArray $terang, int $lebar, int $tinggi): SplFixedArray
    {
        $sisi = 32;
        $kolom = (int) ceil($lebar / $sisi);
        $baris = (int) ceil($tinggi / $sisi);
        $petak = [];

        for ($py = 0; $py < $baris; $py++) {
            for ($px = 0; $px < $kolom; $px++) {
                $nilai = [];

                for ($y = $py * $sisi; $y < min($tinggi, ($py + 1) * $sisi); $y++) {
                    for ($x = $px * $sisi; $x < min($lebar, ($px + 1) * $sisi); $x++) {
                        $nilai[] = $terang[$y * $lebar + $x];
                    }
                }

                sort($nilai);
                $petak[$py][$px] = $nilai[(int) floor((count($nilai) - 1) * 0.9)];
            }
        }

        $kertas = new SplFixedArray($lebar * $tinggi);

        for ($y = 0; $y < $tinggi; $y++) {
            $fy = max(0, min($baris - 1, ($y + 0.5) / $sisi - 0.5));
            $y0 = (int) floor($fy);
            $y1 = min($baris - 1, $y0 + 1);
            $ty = $fy - $y0;

            for ($x = 0; $x < $lebar; $x++) {
                $fx = max(0, min($kolom - 1, ($x + 0.5) / $sisi - 0.5));
                $x0 = (int) floor($fx);
                $x1 = min($kolom - 1, $x0 + 1);
                $tx = $fx - $x0;

                $atas = $petak[$y0][$x0] + ($petak[$y0][$x1] - $petak[$y0][$x0]) * $tx;
                $bawah = $petak[$y1][$x0] + ($petak[$y1][$x1] - $petak[$y1][$x0]) * $tx;
                $kertas[$y * $lebar + $x] = (int) round($atas + ($bawah - $atas) * $ty);
            }
        }

        return $kertas;
    }

    private static function terang(int $warna): int
    {
        $tembus = (($warna >> 24) & 0x7F) / 127;
        $nilai = 0.299 * (($warna >> 16) & 0xFF) + 0.587 * (($warna >> 8) & 0xFF) + 0.114 * ($warna & 0xFF);

        return (int) round($nilai + (255 - $nilai) * $tembus);
    }

    private static function persentil(array $histogram, float $bagian): int
    {
        $batas = array_sum($histogram) * $bagian;
        $jumlah = 0;

        foreach ($histogram as $terang => $banyak) {
            $jumlah += $banyak;

            if ($jumlah >= $batas) {
                return $terang;
            }
        }

        return 255;
    }

    private static function kecilkan(GdImage $gambar, int $lebarMaksimal): GdImage
    {
        if (! imageistruecolor($gambar)) {
            imagepalettetotruecolor($gambar);
        }

        if (imagesx($gambar) <= $lebarMaksimal) {
            return $gambar;
        }

        $tinggi = max(1, (int) round(imagesy($gambar) * $lebarMaksimal / imagesx($gambar)));
        $kecil = imagecreatetruecolor($lebarMaksimal, $tinggi);
        imagealphablending($kecil, false);
        imagesavealpha($kecil, true);
        imagecopyresampled($kecil, $gambar, 0, 0, 0, 0, $lebarMaksimal, $tinggi, imagesx($gambar), imagesy($gambar));

        return $kecil;
    }
}
