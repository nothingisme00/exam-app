<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Pengguna;
use Illuminate\Support\Collection;

// Absen seorang siswa adalah barisnya di buku absen kelas: nomor absen dulu,
// lalu abjad nama untuk siswa hasil impor yang nomor absennya kosong. Dihitung
// dari seisi kelas, termasuk siswa yang ujiannya lain.
//
// Satu pembanding untuk menu Siswa, Bagi kelas di Jadwalkan ujian, daftar
// hadir kertas, dan HP pengawas, keputusan pemilik produk 30 November 2026.
// Dulu urutannya dihitung database, sedangkan daftar hadir memakai
// strnatcasecmp. Database laptop dan beta menaruh huruf besar lebih dulu dan
// database server mengabaikan spasi, jadi absen yang diketik operator bisa
// berbeda dari nomor di kertas.
class AbsenKelas
{
    // Siswa satu kelas dari relasi Kelas::siswa, yang membawa pivot nomor_absen.
    public static function urutkan(Collection $siswa): Collection
    {
        return $siswa
            ->sort(fn (Pengguna $a, Pengguna $b) => [$a->pivot->nomor_absen === null, $a->pivot->nomor_absen]
                <=> [$b->pivot->nomor_absen === null, $b->pivot->nomor_absen]
                ?: strnatcasecmp($a->nama, $b->nama)
                ?: $a->id <=> $b->id)
            ->values();
    }

    // [kelas_id => [siswa_id => baris]] untuk daftar hadir dan papan pantau.
    public static function nomor(iterable $kelasIds): array
    {
        $ids = collect($kelasIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return Kelas::whereIn('id', $ids)
            ->with(['siswa' => fn ($q) => $q->select('pengguna.id', 'pengguna.nama')])
            ->get(['id'])
            ->mapWithKeys(fn (Kelas $kelas) => [
                $kelas->id => self::urutkan($kelas->siswa)
                    ->mapWithKeys(fn (Pengguna $siswa, int $letak) => [$siswa->id => $letak + 1])
                    ->all(),
            ])
            ->all();
    }
}
