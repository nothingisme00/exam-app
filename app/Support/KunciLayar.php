<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// SATU PINTU untuk kunci layar ujian, keputusan pemilik produk 10 Oktober
// 2026. Siswa yang meninggalkan halaman ujian terkunci sampai pengawas
// membukanya, dan waktunya tetap berjalan.
//
// Kuncinya hidup di perangkat. Server hanya menyimpan hitungannya supaya
// papan pantau tahu siapa yang terkunci, dan supaya tombol Buka kunci
// pengawas bisa sampai ke HP siswa lewat balasan sinkron. Siswa yang paham
// alat pengembang tetap bisa menghapus kartu kuncinya, diterima dengan sadar
// sesuai PRD 13, dan jumlah keluarnya tetap tercatat.
//
// Isian yang dikirim ke perangkat sengaja tidak memakai kata kunci, yaitu
// tutup_ke dan tutup_aktif. Di aplikasi ini kunci berarti kunci jawaban, dan
// MulaiUjianTest menolak kata itu di seluruh paket untuk perangkat.
class KunciLayar
{
    // Dihitung perangkat, jadi dibatasi supaya angka buatan tidak meluap
    // dari kolom smallint.
    public const BATAS_HITUNGAN = 999;

    // Ujian terpanjang 480 menit. Sehari penuh sudah jauh di atasnya.
    public const BATAS_DETIK = 86400;

    // Sakelar operator, dibaca lewat paket karena peserta selalu membawanya.
    // Satu query, tanpa memuat paket atau sekolahnya.
    public static function sakelarMenyala(int $paketId): bool
    {
        return (bool) DB::table('sekolah')
            ->join('paket_ujian', 'paket_ujian.sekolah_id', '=', 'sekolah.id')
            ->where('paket_ujian.id', $paketId)
            ->value('sekolah.kunci_layar');
    }

    // Untuk papan pantau, yang membaca lewat sesinya.
    public static function sakelarSesi(SesiUjian $sesi): bool
    {
        return (bool) DB::table('sekolah')
            ->join('tahun_ajaran', 'tahun_ajaran.sekolah_id', '=', 'sekolah.id')
            ->where('tahun_ajaran.id', $sesi->tahun_ajaran_id)
            ->value('sekolah.kunci_layar');
    }

    // Siswa dari rumah tidak pernah dikunci, karena tidak ada pengawas yang
    // bisa membukanya. Kepergiannya tetap dihitung.
    public static function aktif(PesertaUjian $peserta, ?bool $sakelar = null): bool
    {
        return ! $peserta->dari_rumah && ($sakelar ?? self::sakelarMenyala($peserta->paket_id));
    }

    public static function terkunci(PesertaUjian $peserta, bool $sakelar): bool
    {
        return $peserta->status === 'mengerjakan'
            && self::aktif($peserta, $sakelar)
            && $peserta->tutup_ke > $peserta->dibuka_ke;
    }

    // Kode cadangan untuk membuka kunci saat jaringan putus, diketik pengawas
    // di HP siswa. Satu per ruang dan diturunkan dari kunci aplikasi, jadi
    // tidak butuh kolom. Kodenya sendiri tidak pernah dikirim ke perangkat.
    public static function kode(SesiUjian $sesi): string
    {
        $isi = hash_hmac('sha256', 'kode-buka:'.$sesi->id, (string) config('app.key'));

        return str_pad((string) (hexdec(substr($isi, 0, 12)) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    // Yang dikirim ke perangkat hanya sidiknya. Pasangannya sidikKode di
    // resources/js/ujian/kunci.js, dan bentuk teksnya wajib sama persis.
    public static function sidik(PesertaUjian $peserta, string $kode): string
    {
        return hash('sha256', $peserta->id.':'.$kode);
    }

    // Laporan perangkat ikut tersimpan di save yang sudah ada di sinkron dan
    // kumpulkan, jadi tidak menambah query tulis. Semua angka diambil yang
    // terbesar, karena kiriman bisa diulang atau tiba tidak berurutan.
    public static function terapkanLaporan(Request $request, PesertaUjian $peserta): void
    {
        $angka = fn (string $nama, int $batas) => min(max(0, (int) $request->input($nama, 0)), $batas);

        $peserta->jumlah_keluar = max($peserta->jumlah_keluar, $angka('keluar', self::BATAS_HITUNGAN));
        $peserta->detik_keluar = max($peserta->detik_keluar, $angka('detik_keluar', self::BATAS_DETIK));
        $peserta->tutup_ke = max($peserta->tutup_ke, $angka('tutup_ke', self::BATAS_HITUNGAN));
        $peserta->buka_kode = max($peserta->buka_kode, $angka('buka_kode', self::BATAS_HITUNGAN));

        // Kunci yang dibuka tidak pernah melebihi kunci yang ada.
        $peserta->dibuka_ke = min(
            max($peserta->dibuka_ke, $angka('dibuka_ke', self::BATAS_HITUNGAN)),
            $peserta->tutup_ke,
        );
    }

    // Ikut di setiap balasan sinkron. Sakelar yang dimatikan operator
    // membuka semua HP di kiriman berikutnya, dan Buka kunci dari pengawas
    // sampai lewat dibuka_ke.
    public static function balasan(PesertaUjian $peserta): array
    {
        return [
            'tutup_aktif' => self::aktif($peserta),
            'dibuka_ke' => $peserta->dibuka_ke,
        ];
    }

    // Kalimat untuk rekap Excel. Pasangannya tulisKeluar di
    // resources/js/ujian/kunci.js untuk layar, dan bunyinya wajib sama.
    public static function tulisKeluar(int $jumlah, int $detik): ?string
    {
        if ($jumlah === 0) {
            return null;
        }

        $lama = $detik < 60 ? $detik.' detik' : intdiv($detik, 60).' menit';

        return 'Keluar halaman '.$jumlah.' kali, '.$lama;
    }

    // Perangkat baru atau yang masuk lagi melanjutkan hitungannya.
    public static function untukMulai(PesertaUjian $peserta): array
    {
        return [
            ...self::balasan($peserta),
            'jumlah_keluar' => $peserta->jumlah_keluar,
            'detik_keluar' => $peserta->detik_keluar,
            'tutup_ke' => $peserta->tutup_ke,
            'buka_kode' => $peserta->buka_kode,
            'kode_buka_sidik' => self::sidik($peserta, self::kode($peserta->sesi)),
        ];
    }
}
