<?php

namespace App\Support;

use App\Models\Pengguna;

// Username dan kata sandi siswa dan guru dicetak di kertas lalu diketik di HP.
// Huruf yang mudah tertukar dibuang supaya tidak ada yang gagal masuk gara
// gara membaca l sebagai 1 atau O sebagai 0. Semuanya huruf kecil supaya
// tidak perlu menekan tombol shift di papan ketik HP.
class KataSandiKartu
{
    private const HURUF = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const PANJANG = 8;

    // Username lebih ketat dari kata sandi atas permintaan pemilik produk:
    // tanpa i, l, o, s, z, dan b supaya tidak tertukar dengan 1, 0, 5, 2, 8.
    // Angka 0 dan 1 tetap dibuang seperti di kata sandi.
    private const HURUF_USERNAME = 'acdefghjkmnpqrtuvwxy';

    private const ANGKA_USERNAME = '23456789';

    public static function buat(): string
    {
        return self::acak(self::HURUF, self::PANJANG);
    }

    // Empat huruf lalu lima angka, misalnya hkrt48297. Keunikannya diperiksa
    // pemanggil, karena hanya pemanggil yang tahu username apa saja yang
    // sedang dibuat dalam satu impor.
    public static function username(): string
    {
        return self::acak(self::HURUF_USERNAME, 4).self::acak(self::ANGKA_USERNAME, 5);
    }

    // Username yang belum dipakai di sekolah itu maupun di $sudahDipakai.
    public static function usernameBaru(int $sekolahId, array $sudahDipakai = []): string
    {
        do {
            $username = self::username();
        } while (in_array($username, $sudahDipakai, true)
            || Pengguna::where('sekolah_id', $sekolahId)->where('identitas', $username)->exists());

        return $username;
    }

    private static function acak(string $huruf, int $panjang): string
    {
        $hasil = '';

        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        return $hasil;
    }
}
