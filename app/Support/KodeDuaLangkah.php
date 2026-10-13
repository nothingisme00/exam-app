<?php

namespace App\Support;

// Kode 6 angka dari Google Authenticator untuk superadmin, keputusan pemilik
// produk 13 Oktober 2026. Ditulis sendiri mengikuti RFC 6238 (TOTP dengan
// HMAC-SHA1, langkah 30 detik), karena pustakanya hanya membungkus 40 baris
// ini. Contoh uji RFC ada di KodeDuaLangkahTest.
class KodeDuaLangkah
{
    private const HURUF = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const LANGKAH_DETIK = 30;

    // 160 bit, panjang yang disarankan RFC 4226.
    public static function rahasiaBaru(): string
    {
        $bit = '';

        foreach (str_split(random_bytes(20)) as $bita) {
            $bit .= str_pad(decbin(ord($bita)), 8, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $lima) => self::HURUF[bindec($lima)], str_split($bit, 5)));
    }

    public static function alamat(string $rahasia, string $akun): string
    {
        $penerbit = Pengaturan::ambil('nama_aplikasi');

        return 'otpauth://totp/'.rawurlencode($penerbit.':'.$akun)
            .'?secret='.$rahasia.'&issuer='.rawurlencode($penerbit);
    }

    // Langkah waktu yang cocok, atau null. Jam HP boleh meleset satu langkah
    // ke depan atau ke belakang. Langkah yang sudah dipakai ditolak, supaya
    // kode yang terintip tidak bisa dipakai lagi dalam 90 detik itu.
    public static function langkahCocok(string $rahasia, string $kode, ?int $langkahTerakhir = null, ?int $detik = null): ?int
    {
        if (preg_match('/^\d{6}$/', $kode) !== 1) {
            return null;
        }

        $sekarang = intdiv($detik ?? now()->getTimestamp(), self::LANGKAH_DETIK);

        foreach ([$sekarang - 1, $sekarang, $sekarang + 1] as $langkah) {
            if ($langkah > ($langkahTerakhir ?? -1) && hash_equals(self::kode($rahasia, $langkah), $kode)) {
                return $langkah;
            }
        }

        return null;
    }

    public static function kode(string $rahasia, int $langkah): string
    {
        $hash = hash_hmac('sha1', pack('J', $langkah), self::bita($rahasia), true);
        $geser = ord($hash[19]) & 0x0F;
        $angka = (unpack('N', substr($hash, $geser, 4))[1] & 0x7FFFFFFF) % 1000000;

        return str_pad((string) $angka, 6, '0', STR_PAD_LEFT);
    }

    private static function bita(string $rahasia): string
    {
        $bit = '';

        foreach (str_split(strtoupper($rahasia)) as $huruf) {
            $bit .= str_pad(decbin(strpos(self::HURUF, $huruf)), 5, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $delapan) => chr(bindec($delapan)), str_split(substr($bit, 0, intdiv(strlen($bit), 8) * 8), 8)));
    }
}
