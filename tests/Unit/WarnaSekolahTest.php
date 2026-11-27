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

            // Butir menu aktif di bilah samping putih sejak 27 November 2026.
            $this->assertGreaterThanOrEqual(
                self::AMBANG,
                $this->kontras($this->token($blok, 'merek-700', $warna), $this->token($blok, 'merek-50', $warna)),
                "Butir menu aktif warna {$warna} kurang terbaca.",
            );
        }
    }

    // Mode gelap staf sejak 27 November 2026. Tulisan merek terang dipakai
    // butir menu aktif, di atas kartu dan di atas pil tint gelapnya.
    public function test_tema_gelap_tiap_palet_terbaca(): void
    {
        $css = file_get_contents(__DIR__.'/../../resources/css/app.css');
        $kartu = '#2e2f33';
        $latar = '#232427';

        foreach (array_keys(TampilanSekolah::WARNA) as $warna) {
            $pola = "/\\[data-tema='gelap'\\]\\[data-warna='{$warna}'\\]\\s*\\{(.*?)\\}/s";
            $this->assertMatchesRegularExpression($pola, $css, "Warna {$warna} belum punya palet gelap.");
            preg_match($pola, $css, $cocok);
            $gelap = $cocok[1];

            preg_match('/--merek-terang:\s*(#[0-9a-f]{6});/i', $gelap, $terang);
            $this->assertNotEmpty($terang, "Palet gelap {$warna} belum punya --merek-terang.");

            foreach ([$kartu, $this->token($gelap, 'merek-50', $warna), $this->token($gelap, 'merek-100', $warna)] as $latarnya) {
                $this->assertGreaterThanOrEqual(self::AMBANG, $this->kontras($terang[1], $latarnya), "Tulisan merek terang {$warna} kurang terbaca.");
            }

            $this->assertGreaterThanOrEqual(
                self::AMBANG,
                $this->kontras($this->token($gelap, 'merek-800', $warna), $this->token($gelap, 'merek-50', $warna)),
                "Tulisan pil gelap {$warna} kurang terbaca.",
            );
        }

        // Tulisan kedua, slate-600 gelap, di atas kartu dan latar.
        foreach ([$kartu, $latar] as $latarnya) {
            $this->assertGreaterThanOrEqual(self::AMBANG, $this->kontras('#aeb0b5', $latarnya));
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
