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

    // Kata sandi guru dua kata lalu dua angka, misalnya manggamerah47, supaya
    // gampang diingat dan diucapkan operator, keputusan pemilik produk 13
    // Oktober 2026. Siswa tetap memakai buat() karena kata sandinya dibaca
    // dari kartu. Kata yang bisa terbaca kasar kalau digabung sengaja tidak
    // ada di daftar.
    private const BENDA = [
        'apel', 'mangga', 'jeruk', 'nanas', 'salak', 'anggur', 'kelapa', 'pepaya', 'jambu', 'durian',
        'tomat', 'wortel', 'jagung', 'buku', 'meja', 'kursi', 'pensil', 'kapal', 'sepeda', 'kereta',
        'bulan', 'bintang', 'gunung', 'sungai', 'pantai', 'awan', 'hujan', 'pelangi', 'kucing', 'kelinci',
        'rusa', 'gajah', 'ikan', 'kuda', 'bebek', 'angsa', 'penyu', 'lebah', 'semut', 'mawar',
        'melati', 'padi', 'bambu', 'daun', 'pohon', 'batu', 'pasir', 'ombak', 'kopi', 'roti',
        'madu', 'payung', 'topi', 'sepatu', 'jendela', 'lampu', 'pintu', 'bola', 'gitar', 'piano',
        'radio',
    ];

    private const SIFAT = [
        'merah', 'biru', 'hijau', 'kuning', 'ungu', 'putih', 'hitam', 'jingga', 'emas', 'perak',
        'manis', 'segar', 'cerah', 'ramah', 'rajin', 'pintar', 'tenang', 'harum', 'sejuk', 'terang',
        'lincah', 'gagah', 'indah', 'baru', 'ceria', 'lucu', 'kuat',
    ];

    public static function buat(): string
    {
        return self::acak(self::HURUF, self::PANJANG);
    }

    public static function guru(): string
    {
        return self::BENDA[random_int(0, count(self::BENDA) - 1)]
            .self::SIFAT[random_int(0, count(self::SIFAT) - 1)]
            .self::acak(self::ANGKA_USERNAME, 2);
    }

    // Empat huruf lalu lima angka, misalnya hkrt48297. Keunikannya diperiksa
    // pemanggil, karena hanya pemanggil yang tahu username apa saja yang
    // sedang dibuat dalam satu impor.
    // Username operator diketik manusia dan bukan rahasia, jadi kata sandi
    // dari reset superadmin harus kuat sendiri, bukan pola dua kata guru yang
    // bertumpu pada username acak. Audit November 2026.
    public static function operator(): string
    {
        return self::acak(self::HURUF, 16);
    }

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
