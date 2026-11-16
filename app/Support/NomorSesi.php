<?php

namespace App\Support;

use App\Models\SesiUjian;
use Illuminate\Support\Collection;

// Ruang yang mulai pada jam yang sama di hari yang sama satu sesi: semua ruang
// 07.30 Sesi 1, yang 10.00 Sesi 2. Dihitung, tidak disimpan, keputusan pemilik
// produk 16 November 2026.
//
// Yang dihitung selalu semua ruang sekolah hari itu, bukan hanya ruang yang
// sedang ditampilkan, supaya guru yang hanya melihat ruang siangnya tetap
// membaca Sesi 2. Ruang ulangan harian tidak ikut dan tidak bernomor, karena
// jamnya dipilih guru dan akan menggeser nomor ujian sekolah.
class NomorSesi
{
    /** @return array<int, int|null> nomor per id sesi */
    public static function untuk(Collection $sesi): array
    {
        if ($sesi->isEmpty()) {
            return [];
        }

        $semua = SesiUjian::bukanUlangan()
            ->whereIn('tahun_ajaran_id', $sesi->pluck('tahun_ajaran_id')->unique())
            ->whereBetween('jadwal_mulai', [
                $sesi->min('jadwal_mulai')->copy()->startOfDay(),
                $sesi->max('jadwal_mulai')->copy()->endOfDay(),
            ])
            ->get(['id', 'tahun_ajaran_id', 'jadwal_mulai']);

        $nomor = [];

        foreach ($semua->groupBy(fn ($satu) => $satu->tahun_ajaran_id.' '.$satu->jadwal_mulai->toDateString()) as $sehari) {
            $jam = $sehari->map(fn ($satu) => $satu->jadwal_mulai->getTimestamp())->unique()->sort()->values()->flip();

            foreach ($sehari as $satu) {
                $nomor[$satu->id] = $jam[$satu->jadwal_mulai->getTimestamp()] + 1;
            }
        }

        return $sesi->mapWithKeys(fn ($satu) => [$satu->id => $nomor[$satu->id] ?? null])->all();
    }
}
