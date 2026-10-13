<?php

namespace App\Support;

// Batas panjang username dan kata sandi, satu aturan untuk semua akun dan
// semua layar, keputusan pemilik produk 12 Oktober 2026. Username dan kata
// sandi buatan sistem (username 9 huruf, kata sandi siswa 8 huruf, kata
// sandi guru 10 sampai 15 huruf) sudah masuk batas ini.
//
// Kembar dengan resources/js/batasAkun.js, yang memasang maxlength di layar.
// Kalau satu diubah, ubah yang lain.
class BatasAkun
{
    public const USERNAME_MIN = 4;

    public const USERNAME_MAX = 12;

    public const KATA_SANDI_MIN = 8;

    public const KATA_SANDI_MAX = 20;

    public const PESAN_USERNAME = 'Username harus 4 sampai 12 huruf.';

    public const PESAN_KATA_SANDI = 'Kata sandi harus 8 sampai 20 huruf.';

    public static function username(): array
    {
        return ['string', 'between:'.self::USERNAME_MIN.','.self::USERNAME_MAX];
    }

    public static function kataSandi(): array
    {
        return ['string', 'between:'.self::KATA_SANDI_MIN.','.self::KATA_SANDI_MAX];
    }

    // Pesan untuk nama isian di tiap formulir, misalnya
    // pesan('operator_identitas', 'operator_kata_sandi').
    public static function pesan(?string $username, ?string $kataSandi): array
    {
        return array_filter([
            $username.'.between' => $username ? self::PESAN_USERNAME : null,
            $kataSandi.'.between' => $kataSandi ? self::PESAN_KATA_SANDI : null,
        ]);
    }
}
