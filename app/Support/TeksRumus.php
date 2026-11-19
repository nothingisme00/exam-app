<?php

namespace App\Support;

use Normalizer;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\RichText\Run;

// Pasangan resources/js/soal/tempel.js dan rumus.js untuk jalur template Excel. Guru yang
// menulis x² lewat format superscript di sel, atau menempel rumus Word ke
// sel, mendapat soal yang sama dengan yang menempel di halaman tulis soal.
//
// Peta hurufnya sengaja ditulis ulang dari rumus.js, dan keduanya diuji
// dengan contoh yang sama. Kalau satu diubah, ubah yang lain, karena dua jalur
// input harus menghasilkan soal yang sama persis.
class TeksRumus
{
    private const PANGKAT = [
        '0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹',
        '+' => '⁺', '-' => '⁻', '−' => '⁻', '=' => '⁼', '(' => '⁽', ')' => '⁾', 'n' => 'ⁿ', 'i' => 'ⁱ',
    ];

    private const INDEKS = [
        '0' => '₀', '1' => '₁', '2' => '₂', '3' => '₃', '4' => '₄', '5' => '₅', '6' => '₆', '7' => '₇', '8' => '₈', '9' => '₉',
        '+' => '₊', '-' => '₋', '−' => '₋', '=' => '₌', '(' => '₍', ')' => '₎',
        'a' => 'ₐ', 'e' => 'ₑ', 'h' => 'ₕ', 'k' => 'ₖ', 'l' => 'ₗ', 'm' => 'ₘ', 'n' => 'ₙ', 'o' => 'ₒ', 'p' => 'ₚ', 's' => 'ₛ', 't' => 'ₜ', 'x' => 'ₓ',
    ];

    // Sel berformat dibaca PhpSpreadsheet sebagai RichText, satu potongan
    // per bagian yang formatnya berbeda.
    public static function dariSel(mixed $nilai): string
    {
        if (! $nilai instanceof RichText) {
            return self::rapikan((string) $nilai);
        }

        $teks = '';

        foreach ($nilai->getRichTextElements() as $potongan) {
            $huruf = $potongan instanceof Run ? $potongan->getFont() : null;

            $teks .= match (true) {
                (bool) $huruf?->getSuperscript() => self::naik($potongan->getText()),
                (bool) $huruf?->getSubscript() => self::turun($potongan->getText()),
                default => $potongan->getText(),
            };
        }

        return self::rapikan($teks);
    }

    public static function naik(string $teks): string
    {
        return self::kecilkan($teks, self::PANGKAT, '^');
    }

    public static function turun(string $teks): string
    {
        return self::kecilkan($teks, self::INDEKS, '_');
    }

    // Kalau ada satu huruf yang tidak punya versi kecil, ditulis utuh dengan
    // tanda, karena x^q⁺¹ lebih sulit dibaca daripada x^(q+1).
    private static function kecilkan(string $teks, array $peta, string $tanda): string
    {
        $huruf = mb_str_split(preg_replace('/\s+/u', '', $teks));

        if (array_diff($huruf, array_map('strval', array_keys($peta))) === []) {
            return implode('', array_map(fn (string $satu) => $peta[$satu], $huruf));
        }

        $utuh = trim($teks);

        return $tanda.(count($huruf) === 1 || self::berkurung($utuh) ? implode('', $huruf) : '('.$utuh.')');
    }

    private static function berkurung(string $teks): bool
    {
        if (! str_starts_with($teks, '(') || ! str_ends_with($teks, ')')) {
            return false;
        }

        $dalam = 0;
        $panjang = strlen($teks);

        for ($nomor = 0; $nomor < $panjang; $nomor++) {
            $dalam += match ($teks[$nomor]) {
                '(' => 1,
                ')' => -1,
                default => 0,
            };

            if ($dalam === 0 && $nomor < $panjang - 1) {
                return false;
            }
        }

        return true;
    }

    // Huruf miring rumus Word (𝑥, U+1D400 ke atas, dan ℎ) jadi huruf biasa,
    // karena di Android lama bisa tampil sebagai kotak kosong. NFKC dipakai
    // per huruf, karena ke seluruh teks ia juga meratakan ² jadi 2.
    private static function rapikan(string $teks): string
    {
        $teks = preg_replace_callback(
            '/[\x{1D400}-\x{1D7FF}\x{210E}]/u',
            fn (array $temu) => Normalizer::normalize($temu[0], Normalizer::FORM_KC),
            $teks,
        );

        return str_replace(["\u{2061}", "\u{2062}", "\u{2063}", "\u{2064}", "\u{00A0}"], [' ', '', '', '', ' '], $teks);
    }
}
