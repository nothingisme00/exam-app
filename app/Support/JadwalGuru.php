<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Jadwal ujian paket buatan guru, satu baris per paket per jam mulai, bukan
// per ruang, keputusan pemilik produk 4 Desember 2026. Satu ujian di tujuh
// kelas dulu jadi tujuh baris di kalender beranda. Dipakai kalender dan kartu
// Ujian terdekat dari satu query.
class JadwalGuru
{
    public static function untuk(Pengguna $guru): Collection
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return collect();
        }

        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->pluck('nama', 'id');

        // Kelas siswa dibaca di tahun ajaran ruangnya, sama dengan BarisJadwal.
        return DB::table('peserta_ujian as pu')
            ->join('sesi_ujian as s', 's.id', '=', 'pu.sesi_id')
            ->leftJoin('anggota_kelas as ak', 'ak.siswa_id', '=', 'pu.siswa_id')
            ->leftJoin('kelas as k', fn ($join) => $join->on('k.id', '=', 'ak.kelas_id')->on('k.tahun_ajaran_id', '=', 's.tahun_ajaran_id'))
            ->whereIn('pu.paket_id', $paket->keys())
            ->groupBy('pu.paket_id', 's.jadwal_mulai')
            ->orderBy('s.jadwal_mulai')
            ->selectRaw("pu.paket_id, s.jadwal_mulai as mulai, max(s.jadwal_selesai) as selesai,
                count(distinct k.id) as kelas, count(distinct pu.siswa_id) as siswa, count(distinct s.id) as ruang,
                max(case when s.status = 'berjalan' then 1 else 0 end) as berjalan,
                min(case when s.status = 'ditutup' then 1 else 0 end) as ditutup")
            ->get()
            ->map(fn ($baris) => [
                'nama' => $paket[$baris->paket_id],
                'mulai' => CarbonImmutable::parse($baris->mulai),
                'selesai' => CarbonImmutable::parse($baris->selesai),
                'kelas' => (int) $baris->kelas,
                'siswa' => (int) $baris->siswa,
                'ruang' => (int) $baris->ruang,
                'berjalan' => (int) $baris->berjalan === 1,
                'ditutup' => (int) $baris->ditutup === 1,
            ]);
    }

    // "7 kelas", atau jumlah ruang kalau siswanya belum berkelas.
    public static function isi(array $ujian): string
    {
        return $ujian['kelas'] > 0 ? $ujian['kelas'].' kelas' : $ujian['ruang'].' ruang';
    }

    // Hari paling awal yang ujiannya belum lewat dan belum ditutup semua
    // ruangnya, beserta semua ujian di hari itu. Tanpa tautan ke paketnya,
    // karena membuka paket terkunci tercatat sebagai lihat_paket_terkunci.
    public static function terdekat(Collection $jadwal): ?array
    {
        $calon = $jadwal->filter(fn (array $ujian) => ! $ujian['ditutup'] && $ujian['selesai']->isFuture());

        if ($calon->isEmpty()) {
            return null;
        }

        $hari = $calon->first()['mulai']->toDateString();
        $ujian = $calon->filter(fn (array $satu) => $satu['mulai']->toDateString() === $hari)->values();
        $sisa = (int) now()->startOfDay()->diffInDays($ujian[0]['mulai']->startOfDay());

        return [
            'hari' => $ujian[0]['mulai']->translatedFormat('l, j F Y'),
            'keadaan' => match (true) {
                $ujian->contains(fn (array $satu) => $satu['berjalan'] && $satu['mulai']->isPast()) => 'Sedang berlangsung',
                $sisa <= 0 => 'Hari ini',
                $sisa === 1 => 'Besok',
                default => $sisa.' hari lagi',
            },
            'ujian' => $ujian->map(fn (array $satu) => [
                'nama' => $satu['nama'],
                'jam' => $satu['mulai']->format('H:i').' - '.$satu['selesai']->format('H:i'),
                'isi' => self::isi($satu),
                'siswa' => $satu['siswa'],
            ])->all(),
        ];
    }
}
