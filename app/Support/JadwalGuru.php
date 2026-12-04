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
// kelas dulu jadi tujuh baris di kalender beranda. Dipakai kalender dan
// keterangan kartu paket dari satu query.
class JadwalGuru
{
    public static function untuk(Pengguna $guru): Collection
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return collect();
        }

        $sebutan = TampilanSekolah::sebutan($guru->sekolah);
        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->with('mapel:id,kode,nama')
            ->get()
            ->keyBy('id');

        // Kelas siswa dibaca di tahun ajaran ruangnya, sama dengan BarisJadwal.
        return DB::table('peserta_ujian as pu')
            ->join('sesi_ujian as s', 's.id', '=', 'pu.sesi_id')
            ->leftJoin('anggota_kelas as ak', 'ak.siswa_id', '=', 'pu.siswa_id')
            ->leftJoin('kelas as k', fn ($join) => $join->on('k.id', '=', 'ak.kelas_id')->on('k.tahun_ajaran_id', '=', 's.tahun_ajaran_id'))
            ->whereIn('pu.paket_id', $paket->keys())
            ->groupBy('pu.paket_id', 's.jadwal_mulai')
            ->orderBy('s.jadwal_mulai')
            ->selectRaw('pu.paket_id, s.jadwal_mulai as mulai,
                count(distinct k.id) as kelas, count(distinct s.id) as ruang')
            ->get()
            ->map(fn ($baris) => [
                'paket_id' => $baris->paket_id,
                'singkat' => $paket[$baris->paket_id]->namaSingkat($sebutan),
                'mulai' => CarbonImmutable::parse($baris->mulai),
                'kelas' => (int) $baris->kelas,
                'ruang' => (int) $baris->ruang,
            ]);
    }

    // "7 kelas", atau jumlah ruang kalau siswanya belum berkelas.
    public static function isi(array $ujian): string
    {
        return $ujian['kelas'] > 0 ? $ujian['kelas'].' kelas' : $ujian['ruang'].' ruang';
    }
}
