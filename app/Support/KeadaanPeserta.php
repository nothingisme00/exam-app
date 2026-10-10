<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\Sekolah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Baris peserta seperti yang dilihat pengawas. Dipakai papan pantau satu
// ruang dan halaman cari peserta lintas ruang, supaya siswa yang sama selalu
// disebut dengan keadaan yang sama di kedua layar.
class KeadaanPeserta
{
    private const DIAM_DIANGGAP_TERPUTUS_MENIT = 2;

    // Yang bermasalah naik ke atas sendiri, supaya pengawas tidak perlu
    // menyisir daftar tiga puluh nama untuk menemukan satu yang nyangkut.
    public const URUTAN = ['terputus' => 0, 'belum_masuk' => 1, 'mengerjakan' => 2, 'selesai' => 3];

    public static function daftar(Builder|Relation $query): Collection
    {
        $batas = now()->subMinutes(self::DIAM_DIANGGAP_TERPUTUS_MENIT);

        $peserta = $query
            ->with([
                'siswa:id,nama,identitas,nomor_induk',
                'paket' => fn ($isi) => $isi->select('id', 'nama', 'durasi_menit', 'sekolah_id')->withCount('soal'),
                'sesi:id,ruangan,status,jadwal_selesai',
                'dikumpulkanOleh:id,nama',
            ])
            ->withCount('jawaban')
            ->get();

        // Sakelar kunci layar tiap sekolah, satu query untuk semua baris.
        $sakelar = Sekolah::whereIn('id', $peserta->pluck('paket.sekolah_id')->unique())
            ->pluck('kunci_layar', 'id');

        return $peserta
            ->map(fn (PesertaUjian $satu) => [
                'id' => $satu->id,
                'sesi_id' => $satu->sesi_id,
                'ruangan' => $satu->sesi->ruangan,
                'nama' => $satu->siswa->nama,
                'identitas' => $satu->siswa->identitas,
                'nomor_induk' => $satu->siswa->nomor_induk,
                'paket' => $satu->paket->nama,
                'keadaan' => $keadaan = self::keadaan($satu, $batas),
                // Berapa lama HP siswa yang terputus tidak berkabar, supaya
                // pengawas bisa membedakan kedipan jaringan dari HP yang mati.
                'diam_menit' => $keadaan === 'terputus'
                    ? (int) floor(self::kabarTerakhir($satu)->diffInMinutes(now()))
                    : null,
                'hadir' => $satu->hadir,
                'tidak_hadir' => self::tidakHadir($satu),
                'sesi_dibuka' => $satu->sesi->status !== 'terjadwal',
                'sesi_ditutup' => $satu->sesi->status === 'ditutup',
                'terjawab' => $satu->jawaban_count,
                // Dengan soal pengacak tiap siswa menerima sebagian soal paket
                // saja, jadi pembandingnya soal miliknya sendiri.
                'jumlah_soal' => $satu->soal_terpilih === null
                    ? $satu->paket->soal_count
                    : count($satu->soal_terpilih),
                'sisa_detik' => $satu->waktu_selesai
                    ? max(0, (int) now()->diffInSeconds($satu->waktu_selesai, false))
                    : null,
                'pernah_dibuka_kembali' => $satu->jumlah_buka_kembali > 0,
                'pengawas_boleh_buka_kembali' => WewenangPengawas::pengawasBolehBukaKembali($satu),
                'menit_buka_kembali' => self::menitBukaKembali($satu),
                'dikumpulkan_oleh' => $satu->dikumpulkanOleh?->nama,
                'dari_rumah' => $satu->dari_rumah,
                // PRD 12: berapa kali dan berapa lama halaman ujian
                // ditinggalkan. Telepon masuk dan layar yang mati sendiri ikut
                // terhitung, jadi pengawas yang menilai.
                'jumlah_keluar' => $satu->jumlah_keluar,
                'detik_keluar' => $satu->detik_keluar,
                // Kunci layar 10 Oktober 2026. Yang terkunci naik paling atas
                // dan mendapat tombol Buka kunci langsung di barisnya.
                'terkunci' => KunciLayar::terkunci($satu, (bool) $sakelar->get($satu->paket->sekolah_id)),
                'buka_kode' => $satu->buka_kode,
                ...self::waktuTerlambat($satu),
            ])
            // Pembanding sortBy dipanggil dengan dua baris sekaligus. Dulu
            // hanya membaca baris pertama, jadi yang terputus tidak naik.
            ->sortBy([
                fn ($a, $b) => $b['terkunci'] <=> $a['terkunci'],
                fn ($a, $b) => self::URUTAN[$a['keadaan']] <=> self::URUTAN[$b['keadaan']],
                fn ($a, $b) => strcmp($a['nama'], $b['nama']),
            ])
            ->values();
    }

    // Tidak dicentang pengawas saat ruangnya dibuka, atau ditambahkan operator
    // sesudahnya. Sebelum ruang dibuka daftar hadirnya belum diisi, jadi belum
    // ada yang bisa disebut tidak hadir. Ini juga laporan pengawas untuk
    // operator, yang lalu memutuskan boleh tidaknya mengerjakan dari rumah.
    public static function tidakHadir(PesertaUjian $peserta): bool
    {
        return $peserta->sesi->status !== 'terjadwal'
            && $peserta->status === 'belum_masuk'
            && ! $peserta->hadir;
    }

    // Siswa yang datang terlambat ditandai hadir lewat dua tombol menit,
    // misalnya 60 menit sampai jam sesi atau 90 menit penuh, keputusan
    // pemilik produk 4 Oktober 2026. Dua tombol itu hanya muncul kalau waktu
    // penuhnya memang melewati jam selesai sesi.
    private static function waktuTerlambat(PesertaUjian $peserta): array
    {
        $selesaiSesi = $peserta->sesi->jadwal_selesai;
        $durasi = $peserta->paket->durasi_menit;
        $menitSesi = max(0, (int) floor(now()->diffInMinutes($selesaiSesi, false)));

        return [
            'sampai_jam_sesi' => $peserta->sampai_jam_sesi,
            'waktu_bisa_dipotong' => self::tidakHadir($peserta) && $durasi !== null && $menitSesi >= 1
                && now()->addMinutes($durasi)->gt($selesaiSesi),
            'menit_sampai_jam_sesi' => $menitSesi,
            'durasi_menit' => $durasi,
            'jam_selesai_sesi' => $selesaiSesi->format('H:i'),
        ];
    }

    // Buka kembali memberi lagi sisa waktu siswa saat HP-nya terakhir
    // mengirim, dihitung dari jam tombol ditekan, keputusan pemilik produk 9
    // Oktober 2026. Siswa yang HP-nya masih mengirim cukup diizinkan masuk
    // ulang, jadi hanya yang selesai dan yang terputus. Paling sedikit satu
    // menit, karena kiriman terakhir bisa jatuh di kelonggaran sesudah waktu
    // habis.
    public static function menitBukaKembali(PesertaUjian $peserta): ?int
    {
        $keadaan = self::keadaan($peserta, now()->subMinutes(self::DIAM_DIANGGAP_TERPUTUS_MENIT));

        if (! in_array($keadaan, ['selesai', 'terputus'], true)) {
            return null;
        }

        $sisa = self::kabarTerakhir($peserta)->diffInSeconds($peserta->waktu_selesai, false);

        return max(1, (int) ceil($sisa / 60));
    }

    private static function keadaan(PesertaUjian $peserta, Carbon $batas): string
    {
        if ($peserta->status === 'dikumpulkan') {
            return 'selesai';
        }

        if ($peserta->status === 'belum_masuk') {
            return 'belum_masuk';
        }

        $kabarTerakhir = self::kabarTerakhir($peserta);

        return $kabarTerakhir !== null && $kabarTerakhir->lt($batas) ? 'terputus' : 'mengerjakan';
    }

    private static function kabarTerakhir(PesertaUjian $peserta): ?Carbon
    {
        return $peserta->terakhir_sinkron ?? $peserta->mulai_pada;
    }
}
