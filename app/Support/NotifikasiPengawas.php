<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\LanggananNotifikasi as Langganan;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use Throwable;

// Notifikasi HP pengawas saat siswa keluar halaman, lewat Web Push, supaya
// alarmnya tetap sampai walaupun pengawas sedang membuka aplikasi lain.
// Keputusan pemilik produk 13 November 2026. Satu satunya kelas yang mengenal
// Web Push, ditulis sendiri tanpa pustaka seperti KodeDuaLangkah: enkripsi isi
// RFC 8291 dan tanda tangan server RFC 8292, keduanya dijaga contoh RFC di
// tests/Unit/NotifikasiPengawasTest.php.
class NotifikasiPengawas
{
    // Server mengirim ke alamat yang diberikan HP pengawas, yang bisa orang
    // luar sekolah. Tanpa daftar ini server bisa disuruh mengirim ke alamat
    // manapun di jaringan dalam.
    private const LAYANAN = ['fcm.googleapis.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];

    // Awalan DER kunci P-256, supaya kunci mentah bisa dibaca OpenSSL.
    private const AWALAN_PUBLIK = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public static function aktif(): bool
    {
        return filled(config('services.notifikasi.publik')) && filled(config('services.notifikasi.rahasia'));
    }

    public static function alamatSah(string $alamat): bool
    {
        $bagian = parse_url($alamat);

        if (($bagian['scheme'] ?? null) !== 'https' || isset($bagian['user']) || isset($bagian['port'])) {
            return false;
        }

        $host = strtolower($bagian['host'] ?? '');

        foreach (self::LAYANAN as $layanan) {
            if ($host === $layanan || str_ends_with($host, '.'.$layanan)) {
                return true;
            }
        }

        return false;
    }

    // Kunci HP harus titik P-256 utuh dan rahasia 16 byte. Kunci rusak yang
    // lolos akan gagal dienkripsi tiap kali siswa keluar halaman.
    public static function kunciSah(string $p256dh, string $auth): bool
    {
        $titik = self::mentah($p256dh);

        return strlen($titik) === 65 && $titik[0] === "\x04" && strlen(self::mentah($auth)) === 16
            && self::kunciPublik($titik) !== false;
    }

    public static function simpan(Pengguna $pengguna, SesiUjian $sesi, string $alamat, string $p256dh, string $auth): void
    {
        Langganan::updateOrCreate(
            ['sesi_id' => $sesi->id, 'endpoint' => $alamat],
            ['pengguna_id' => $pengguna->id, 'kunci_p256dh' => $p256dh, 'kunci_auth' => $auth],
        );
    }

    // Dipanggil lewat defer sesudah balasan siswa terkirim, jadi HP siswa
    // tidak ikut menunggu layanan push. Pengawas yang linknya sudah diganti
    // atau jam tugasnya lewat tidak dikirimi.
    public static function kirimKeluar(PesertaUjian $peserta): void
    {
        if (! self::aktif()) {
            return;
        }

        $peserta->loadMissing('siswa:id,nama', 'sesi');

        self::kabariRuang($peserta->sesi, 'keluar', $peserta->siswa->nama.' keluar halaman', $peserta->sesi->ruangan);
    }

    // Pesan operator untuk pengawas ruang itu, 3 Desember 2026. Juga lewat
    // defer, sesudah balasan untuk operator terkirim.
    public static function kirimPesan(SesiUjian $sesi, string $isi): void
    {
        if (self::aktif()) {
            self::kabariRuang($sesi, 'pesan', 'Pesan dari operator', $isi);
        }
    }

    private static function kabariRuang(SesiUjian $sesi, string $jenis, string $judul, string $isi): void
    {
        $kabar = json_encode([
            'jenis' => $jenis,
            'judul' => $judul,
            'isi' => $isi,
            'alamat' => '/pengawas/sesi/'.$sesi->id,
            'sesi' => $sesi->id,
        ]);

        // Operator tidak dikabari, karena kotak alarm hanya untuk pengawas
        // ruang, keputusan pemilik produk 21 November 2026. Langganan laptop
        // operator yang tersimpan sebelum tanggal itu dilewati di sini.
        Langganan::with('pengguna')->where('sesi_id', $sesi->id)->get()
            ->filter(fn (Langganan $satu) => $satu->pengguna
                && $satu->pengguna->peran !== Peran::Operator
                && WewenangPengawas::bolehMemantau($satu->pengguna, $sesi))
            ->each(fn (Langganan $satu) => self::kirim($satu, $kabar));
    }

    private static function kirim(Langganan $langganan, string $isi): void
    {
        try {
            $balasan = Http::timeout(5)
                ->withHeaders([
                    'Authorization' => self::kepalaVapid(
                        $langganan->endpoint,
                        config('services.notifikasi.rahasia'),
                        config('services.notifikasi.publik'),
                        config('services.notifikasi.subjek'),
                        now()->addHours(12)->getTimestamp(),
                    ),
                    'TTL' => '120',
                    'Urgency' => 'high',
                    'Content-Encoding' => 'aes128gcm',
                ])
                ->withBody(self::enkripsi($isi, $langganan->kunci_p256dh, $langganan->kunci_auth), 'application/octet-stream')
                ->post($langganan->endpoint);
        } catch (Throwable) {
            // Layanan push yang lambat atau mati tidak boleh mengganggu ujian.
            // Pengawas tetap mendapat alarm di layar papan pantau.
            return;
        }

        // HP sudah mencabut izinnya atau langganannya kedaluwarsa.
        if (in_array($balasan->status(), [404, 410], true)) {
            $langganan->delete();
        }
    }

    // RFC 8291 aes128gcm. Kunci sementara dan garam hanya diisi tes.
    public static function enkripsi(string $isi, string $p256dh, string $auth, ?OpenSSLAsymmetricKey $sementara = null, ?string $garam = null): string
    {
        $penerima = self::mentah($p256dh);
        $sementara ??= openssl_pkey_new(array_filter([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'config' => config('services.notifikasi.openssl_conf'),
        ]));
        $garam ??= random_bytes(16);
        $publikSementara = self::titik($sementara);

        $bersama = openssl_pkey_derive(self::kunciPublik($penerima), $sementara);
        $ikm = hash_hkdf('sha256', $bersama, 32, "WebPush: info\0".$penerima.$publikSementara, self::mentah($auth));
        $kunci = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $garam);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $garam);

        $sandi = openssl_encrypt($isi."\x02", 'aes-128-gcm', $kunci, OPENSSL_RAW_DATA, $nonce, $tag);

        return $garam.pack('N', 4096).chr(65).$publikSementara.$sandi.$tag;
    }

    // RFC 8292. Kunci dalam bentuk base64url mentah, sama dengan yang
    // dicetak ujian:buat-kunci-notifikasi.
    public static function kepalaVapid(string $alamat, string $rahasia, string $publik, string $subjek, int $kedaluwarsa): string
    {
        $bagian = parse_url($alamat);
        $masukan = self::base64url('{"typ":"JWT","alg":"ES256"}').'.'.self::base64url(json_encode([
            'aud' => $bagian['scheme'].'://'.$bagian['host'],
            'exp' => $kedaluwarsa,
            'sub' => $subjek,
        ], JSON_UNESCAPED_SLASHES));

        openssl_sign($masukan, $der, self::kunciPrivat($rahasia, $publik), OPENSSL_ALGO_SHA256);

        return 'vapid t='.$masukan.'.'.self::base64url(self::derKeMentah($der)).', k='.$publik;
    }

    /** @return array{publik: string, rahasia: string} */
    public static function buatKunci(): array
    {
        $kunci = openssl_pkey_new(array_filter([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'config' => config('services.notifikasi.openssl_conf'),
        ]));

        return [
            'publik' => self::base64url(self::titik($kunci)),
            'rahasia' => self::base64url(str_pad(openssl_pkey_get_details($kunci)['ec']['d'], 32, "\0", STR_PAD_LEFT)),
        ];
    }

    public static function kunciPrivat(string $rahasia, string $publik): OpenSSLAsymmetricKey
    {
        $der = hex2bin('30770201010420').self::mentah($rahasia)
            .hex2bin('a00a06082a8648ce3d030107a144034200').self::mentah($publik);

        return openssl_pkey_get_private(self::pem($der, 'EC PRIVATE KEY'));
    }

    public static function kunciPublik(string $titik): OpenSSLAsymmetricKey|false
    {
        return openssl_pkey_get_public(self::pem(hex2bin(self::AWALAN_PUBLIK).$titik, 'PUBLIC KEY'));
    }

    // Titik publik mentah 65 byte: 0x04, lalu x dan y masing masing 32 byte.
    private static function titik(OpenSSLAsymmetricKey $kunci): string
    {
        $ec = openssl_pkey_get_details($kunci)['ec'];

        return "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    // OpenSSL menandatangani dalam bentuk DER, JWT meminta r dan s mentah.
    private static function derKeMentah(string $der): string
    {
        $panjangR = ord($der[3]);
        $r = substr($der, 4, $panjangR);
        $s = substr($der, 6 + $panjangR, ord($der[5 + $panjangR]));

        return str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT).str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    }

    private static function pem(string $der, string $jenis): string
    {
        return "-----BEGIN {$jenis}-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END {$jenis}-----\n";
    }

    private static function base64url(string $isi): string
    {
        return rtrim(strtr(base64_encode($isi), '+/', '-_'), '=');
    }

    private static function mentah(string $teks): string
    {
        return base64_decode(strtr($teks, '-_', '+/'));
    }
}
