<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Kode 6 angka dari Google Authenticator untuk superadmin, keputusan pemilik
// produk 13 Oktober 2026. Ditulis sendiri mengikuti RFC 6238 (TOTP dengan
// HMAC-SHA1, langkah 30 detik), karena pustakanya hanya membungkus 40 baris
// ini. Contoh uji RFC ada di KodeDuaLangkahTest.
class KodeDuaLangkah
{
    private const HURUF = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const LANGKAH_DETIK = 30;

    // Tanpa i, l, o, s, z, b, 0, dan 1, sama dengan username buatan
    // KataSandiKartu, supaya kode yang dicatat tangan tidak salah baca.
    private const HURUF_CADANGAN = 'acdefghjkmnpqrtuvwxy23456789';

    public const JUMLAH_CADANGAN = 8;

    // 160 bit, panjang yang disarankan RFC 4226.
    public static function rahasiaBaru(): string
    {
        $bit = '';

        foreach (str_split(random_bytes(20)) as $bita) {
            $bit .= str_pad(decbin(ord($bita)), 8, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $lima) => self::HURUF[bindec($lima)], str_split($bit, 5)));
    }

    // Kode cadangan sekali pakai untuk masuk tanpa HP, misalnya hkrt4-8297m.
    // Sepuluh huruf, sekitar 48 bit, jadi lima tebakan semenit tidak berarti.
    public static function cadanganBaru(): array
    {
        $kode = [];

        while (count($kode) < self::JUMLAH_CADANGAN) {
            $acak = '';

            for ($i = 0; $i < 10; $i++) {
                $acak .= self::HURUF_CADANGAN[random_int(0, strlen(self::HURUF_CADANGAN) - 1)];
            }

            $kode[$acak] = substr($acak, 0, 5).'-'.substr($acak, 5);
        }

        return array_values($kode);
    }

    // Yang disimpan hanya sidik ini. Dikunci APP_KEY seperti rahasianya,
    // jadi salinan database yang bocor saja tidak cukup untuk menebaknya.
    // Tanda hubung, spasi, dan huruf besar diabaikan.
    // Tanda di sesi bahwa sesi itu sendiri sudah lulus kode untuk rahasia
    // yang sedang berlaku. Dipakai WajibDuaLangkah.
    public static function sidikSesi(string $rahasia): string
    {
        return hash_hmac('sha256', 'sesi|'.$rahasia, config('app.key'));
    }

    // Sesi lain akun itu, misalnya browser di HP yang hilang. Hanya sesi di
    // database yang bisa dicabut dari sini.
    public static function hapusSesiLain(int $penggunaId, ?string $kecuali = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $penggunaId)
            ->when($kecuali, fn ($isi) => $isi->where('id', '!=', $kecuali))
            ->delete();
    }

    public static function sidikCadangan(string $kode): string
    {
        return hash_hmac('sha256', strtolower(preg_replace('/[\s-]+/', '', $kode)), config('app.key'));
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
