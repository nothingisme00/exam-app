<?php

namespace Tests\Unit;

use App\Support\TampilanSekolah;
use PHPUnit\Framework\TestCase;

// Operator memilih warna dari daftar, bukan warna bebas, supaya tulisan tetap
// terbaca di semua sekolah. Daftarnya ada di PHP dan paletnya di app.css, jadi
// berkas ini yang menjaga keduanya tetap cocok.
//
// Ambang 4,5 banding 1 adalah batas WCAG untuk tulisan biasa.
class WarnaSekolahTest extends TestCase
{
    private const AMBANG = 4.5;

    private const PUTIH = '#ffffff';

    // Judul kelompok di bilah samping ditulis putih tembus 70 persen di atas
    // merek-800. Ini tulisan paling redup di bilah itu.
    private const TEMBUS_JUDUL_KELOMPOK = 0.7;

    public function test_tiap_pilihan_warna_punya_palet_yang_terbaca(): void
    {
        $css = file_get_contents(__DIR__.'/../../resources/css/app.css');

        foreach (array_keys(TampilanSekolah::WARNA) as $warna) {
            $blok = $this->blok($css, $warna);

            $this->assertGreaterThanOrEqual(
                self::AMBANG,
                $this->kontras(self::PUTIH, $this->token($blok, 'merek-700', $warna)),
                "Tulisan putih di tombol utama warna {$warna} kurang terbaca.",
            );

            $this->assertGreaterThanOrEqual(
                self::AMBANG,
                $this->kontras($this->token($blok, 'merek-800', $warna), $this->token($blok, 'merek-50', $warna)),
                "Tulisan pil warna {$warna} kurang terbaca.",
            );

            $this->assertGreaterThanOrEqual(
                self::AMBANG,
                $this->kontras(
                    $this->campur(self::PUTIH, $this->token($blok, 'merek-800', $warna), self::TEMBUS_JUDUL_KELOMPOK),
                    $this->token($blok, 'merek-800', $warna),
                ),
                "Judul kelompok di bilah warna {$warna} kurang terbaca.",
            );
        }
    }

    // Biru juga butuh blok sendiri, bukan hanya nilai bawaan di @theme. Pil
    // warna dan pratinjau di halaman Tampilan sekolah memasang data-warna
    // pada dirinya sendiri, dan tanpa blok itu pil Biru di sekolah yang
    // memilih ungu ikut tampil ungu.
    private function blok(string $css, string $warna): string
    {
        $pola = "/\\[data-warna='{$warna}'\\]\\s*\\{(.*?)\\}/s";

        $this->assertMatchesRegularExpression($pola, $css, "Warna {$warna} belum punya palet di app.css.");
        preg_match($pola, $css, $cocok);

        return $cocok[1];
    }

    private function token(string $blok, string $nama, string $warna): string
    {
        $this->assertMatchesRegularExpression(
            "/--color-{$nama}:\\s*(#[0-9a-f]{6});/i",
            $blok,
            "Palet {$warna} belum punya --color-{$nama}.",
        );
        preg_match("/--color-{$nama}:\\s*(#[0-9a-f]{6});/i", $blok, $cocok);

        return $cocok[1];
    }

    // Warna tulisan tembus seperti yang tergambar di atas latarnya.
    private function campur(string $depan, string $latar, float $tebal): string
    {
        $depan = array_map('hexdec', str_split(ltrim($depan, '#'), 2));
        $latar = array_map('hexdec', str_split(ltrim($latar, '#'), 2));

        return '#'.implode('', array_map(
            fn (int $d, int $l) => sprintf('%02x', (int) round($d * $tebal + $l * (1 - $tebal))),
            $depan,
            $latar,
        ));
    }

    private function kontras(string $satu, string $dua): float
    {
        $terang = max($this->luminans($satu), $this->luminans($dua));
        $gelap = min($this->luminans($satu), $this->luminans($dua));

        return ($terang + 0.05) / ($gelap + 0.05);
    }

    private function luminans(string $hex): float
    {
        [$r, $g, $b] = array_map(function (string $dua) {
            $nilai = hexdec($dua) / 255;

            return $nilai <= 0.03928 ? $nilai / 12.92 : (($nilai + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
