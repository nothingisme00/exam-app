<?php

namespace App\Support;

use App\Models\Sekolah;
use App\Models\SesiUjian;

// Link pengawas pendek seperti bit.ly, keputusan pemilik produk 18 November
// 2026: /p/k7m2pq untuk satu ruang dan /j/h4tw8r untuk link bersama. Dulu
// kuncinya 32 huruf acak.
//
// Enam huruf dari 31 huruf dan angka tanpa yang mirip (i, l, o, 0, 1), jadi
// sekitar 887 juta kemungkinan. Yang membuatnya tidak bisa ditebak adalah batas
// buka link per IP di routes/web.php, ditambah jam tugas dan HP pertama.
class LinkPengawas
{
    private const HURUF = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const PANJANG = 6;

    public static function kunciRuang(): string
    {
        return self::baru(fn (string $kunci) => SesiUjian::where('kunci_pengawas', $kunci)->exists());
    }

    public static function kunciBersama(): string
    {
        return self::baru(fn (string $kunci) => Sekolah::where('kunci_pengawas', $kunci)->exists());
    }

    public static function ruang(string $kunci): string
    {
        return '/p/'.$kunci;
    }

    public static function bersama(string $kunci): string
    {
        return '/j/'.$kunci;
    }

    private static function baru(callable $sudahAda): string
    {
        do {
            $kunci = '';

            for ($i = 0; $i < self::PANJANG; $i++) {
                $kunci .= self::HURUF[random_int(0, strlen(self::HURUF) - 1)];
            }
        } while ($sudahAda($kunci));

        return $kunci;
    }
}
