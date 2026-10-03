<?php

namespace App\Support;

use App\Models\PesertaUjian;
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

        return $query
            ->with([
                'siswa:id,nama,identitas,nomor_induk',
                'paket' => fn ($isi) => $isi->select('id', 'nama')->withCount('soal'),
                'sesi:id,ruangan,status',
                'dikumpulkanOleh:id,nama',
            ])
            ->withCount('jawaban')
            ->get()
            ->map(fn (PesertaUjian $satu) => [
                'id' => $satu->id,
                'sesi_id' => $satu->sesi_id,
                'ruangan' => $satu->sesi->ruangan,
                'nama' => $satu->siswa->nama,
                'identitas' => $satu->siswa->identitas,
                'nomor_induk' => $satu->siswa->nomor_induk,
                'paket' => $satu->paket->nama,
                'keadaan' => self::keadaan($satu, $batas),
                'hadir' => $satu->hadir,
                // Sebelum sesi dibuka daftar hadirnya belum diisi, jadi belum
                // ada yang bisa disebut tidak hadir.
                'sesi_dibuka' => $satu->sesi->status !== 'terjadwal',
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
                'dikumpulkan_oleh' => $satu->dikumpulkanOleh?->nama,
            ])
            // Pembanding sortBy dipanggil dengan dua baris sekaligus. Dulu
            // hanya membaca baris pertama, jadi yang terputus tidak naik.
            ->sortBy([
                fn ($a, $b) => self::URUTAN[$a['keadaan']] <=> self::URUTAN[$b['keadaan']],
                fn ($a, $b) => strcmp($a['nama'], $b['nama']),
            ])
            ->values();
    }

    private static function keadaan(PesertaUjian $peserta, Carbon $batas): string
    {
        if ($peserta->status === 'dikumpulkan') {
            return 'selesai';
        }

        if ($peserta->status === 'belum_masuk') {
            return 'belum_masuk';
        }

        $kabarTerakhir = $peserta->terakhir_sinkron ?? $peserta->mulai_pada;

        return $kabarTerakhir !== null && $kabarTerakhir->lt($batas) ? 'terputus' : 'mengerjakan';
    }
}
