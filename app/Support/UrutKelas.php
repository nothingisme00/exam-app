<?php

namespace App\Support;

use App\Models\SesiUjian;
use Illuminate\Support\Collection;

// Kelas dan ruang urut jenjang dulu, X sebelum XI dan XII, lalu nama dengan
// angka dibaca sebagai angka. Keputusan pemilik produk 30 November 2026.
//
// Database server mengurutkan nama tanpa memedulikan spasi, jadi
// orderBy('nama') membaca "XI LAYKES A" sebagai "XILAYKESA" dan menaruhnya
// sesudah "XII TLM". Kelas cukup orderBy('tingkat') lalu nama. Ruang tidak
// punya kolom jenjang, jadi jenjangnya dibaca dari awal namanya di sini.
class UrutKelas
{
    // Nama tanpa jenjang, misalnya Lab 1, paling akhir.
    public static function banding(string $a, string $b): int
    {
        return (ImporSiswa::tingkatDariNama($a) ?? 99) <=> (ImporSiswa::tingkatDariNama($b) ?? 99)
            ?: strnatcasecmp($a, $b);
    }

    // Ruang ujian: jam mulai dulu, lalu nama ruangnya.
    /**
     * @param  Collection<int, SesiUjian>  $sesi
     * @return Collection<int, SesiUjian>
     */
    public static function ruang(Collection $sesi): Collection
    {
        return $sesi
            ->sort(fn (SesiUjian $a, SesiUjian $b) => $a->jadwal_mulai <=> $b->jadwal_mulai ?: self::banding($a->ruangan, $b->ruangan))
            ->values();
    }
}
