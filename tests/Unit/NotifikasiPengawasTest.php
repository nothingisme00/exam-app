<?php

namespace Tests\Unit;

use App\Support\NotifikasiPengawas;
use Tests\TestCase;

// Memakai TestCase Laravel karena kunci sementara dibuat lewat openssl, yang
// di laptop Windows butuh letak openssl.cnf dari config.
//
// Enkripsi Web Push ditulis sendiri tanpa pustaka, jadi dijaga dengan contoh
// resmi RFC 8291 lampiran A. Kalau satu byte saja salah, layanan push menerima
// kirimannya tetapi HP pengawas membuangnya diam diam.
class NotifikasiPengawasTest extends TestCase
{
    private const AS_PRIVAT = 'yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw';

    private const AS_PUBLIK = 'BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8';

    private const UA_PRIVAT = 'q1dXpw3UpT5VOmu_cf_v6ih07Aems3njxI-JWgLcM94';

    private const UA_PUBLIK = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';

    private const AUTH = 'BTBZMqHH6r4Tts7J_aSIgg';

    private const GARAM = 'DGv6ra1nlYgDCS1FRnbzlw';

    private const KEPALA = 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8';

    private const SANDI = '8pfeW0KbunFT06SuDKoJH9Ql87S1QUrdirN6GcG7sFz1y1sqLgVi1VhjVkHsUoEsbI_0LpXMuGvnzQ';

    public function test_isi_sama_persis_dengan_contoh_rfc_8291(): void
    {
        $badan = NotifikasiPengawas::enkripsi(
            'When I grow up, I want to be a watermelon',
            self::UA_PUBLIK,
            self::AUTH,
            NotifikasiPengawas::kunciPrivat(self::AS_PRIVAT, self::AS_PUBLIK),
            self::mentah(self::GARAM),
        );

        $this->assertSame(self::mentah(self::KEPALA).self::mentah(self::SANDI), $badan);
    }

    // Isi yang diacak sungguhan juga bisa dibuka HP dengan kunci rahasianya.
    public function test_isi_acak_bisa_dibuka_penerimanya(): void
    {
        $badan = NotifikasiPengawas::enkripsi('{"judul":"Budi keluar halaman"}', self::UA_PUBLIK, self::AUTH);

        $garam = substr($badan, 0, 16);
        $publikPengirim = substr($badan, 21, 65);
        $bersama = openssl_pkey_derive(
            NotifikasiPengawas::kunciPublik($publikPengirim),
            NotifikasiPengawas::kunciPrivat(self::UA_PRIVAT, self::UA_PUBLIK),
        );
        $ikm = hash_hkdf('sha256', $bersama, 32, "WebPush: info\0".self::mentah(self::UA_PUBLIK).$publikPengirim, self::mentah(self::AUTH));
        $isi = openssl_decrypt(
            substr($badan, 86, -16),
            'aes-128-gcm',
            hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $garam),
            OPENSSL_RAW_DATA,
            hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $garam),
            substr($badan, -16),
        );

        $this->assertSame('{"judul":"Budi keluar halaman"}'."\x02", $isi);
    }

    // RFC 8292: JWT ES256 yang ditandatangani kunci rahasia server, dengan
    // tanda tangan mentah r||s 64 byte, bukan bentuk DER bawaan OpenSSL.
    public function test_tanda_tangan_vapid_bisa_diperiksa_dengan_kunci_publiknya(): void
    {
        $kepala = NotifikasiPengawas::kepalaVapid(
            'https://fcm.googleapis.com/fcm/send/abc',
            self::AS_PRIVAT,
            self::AS_PUBLIK,
            'https://ujian.contoh.sch.id',
            1_900_000_000,
        );

        $this->assertMatchesRegularExpression('/^vapid t=[\w-]+\.[\w-]+\.[\w-]+, k='.preg_quote(self::AS_PUBLIK, '/').'$/', $kepala);

        [$jwt] = explode(', ', substr($kepala, strlen('vapid t=')));
        [$judul, $klaim, $tanda] = explode('.', $jwt);

        $this->assertSame(
            ['aud' => 'https://fcm.googleapis.com', 'exp' => 1_900_000_000, 'sub' => 'https://ujian.contoh.sch.id'],
            json_decode(self::mentah($klaim), true),
        );

        $mentah = self::mentah($tanda);
        $this->assertSame(64, strlen($mentah));

        $this->assertSame(1, openssl_verify(
            $judul.'.'.$klaim,
            self::der(substr($mentah, 0, 32), substr($mentah, 32)),
            NotifikasiPengawas::kunciPublik(self::mentah(self::AS_PUBLIK)),
            OPENSSL_ALGO_SHA256,
        ));
    }

    public function test_hanya_layanan_push_yang_dikenal(): void
    {
        $this->assertTrue(NotifikasiPengawas::alamatSah('https://fcm.googleapis.com/fcm/send/abc'));
        $this->assertTrue(NotifikasiPengawas::alamatSah('https://updates.push.services.mozilla.com/wpush/v2/abc'));
        $this->assertTrue(NotifikasiPengawas::alamatSah('https://web.push.apple.com/abc'));
        $this->assertTrue(NotifikasiPengawas::alamatSah('https://wns2-par02p.notify.windows.com/w/?token=abc'));

        $this->assertFalse(NotifikasiPengawas::alamatSah('http://fcm.googleapis.com/fcm/send/abc'));
        $this->assertFalse(NotifikasiPengawas::alamatSah('https://127.0.0.1/fcm/send'));
        $this->assertFalse(NotifikasiPengawas::alamatSah('https://fcm.googleapis.com.jahat.id/abc'));
        $this->assertFalse(NotifikasiPengawas::alamatSah('https://jahatfcm.googleapis.com/abc'));
        $this->assertFalse(NotifikasiPengawas::alamatSah('https://user@fcm.googleapis.com:8443/abc'));
        $this->assertFalse(NotifikasiPengawas::alamatSah('bukan alamat'));
    }

    private static function mentah(string $teks): string
    {
        return base64_decode(strtr($teks, '-_', '+/'));
    }

    private static function der(string $r, string $s): string
    {
        $bilangan = function (string $angka) {
            $angka = ltrim($angka, "\0");

            return "\x02".chr(strlen($angka) + (ord($angka[0]) > 0x7F ? 1 : 0)).(ord($angka[0]) > 0x7F ? "\0" : '').$angka;
        };
        $isi = $bilangan($r).$bilangan($s);

        return "\x30".chr(strlen($isi)).$isi;
    }
}
