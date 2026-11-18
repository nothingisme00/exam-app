<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Langganan;
use App\Models\Pengguna;
use App\Models\Sekolah;

// Daftar sekolah untuk layar superadmin. Satu tempat saja, supaya beranda dan
// halaman sekolah menampilkan angka dan sebutan yang sama persis.
//
// Yang perlu ditindaki naik ke atas, yaitu sekolah yang dimatikan, yang belum
// pernah berlangganan, yang langganannya habis, lalu yang sebentar lagi habis.
// Yang diarsipkan turun ke paling bawah. Mengurutkan menurut abjad membuat
// perpanjangan yang lewat tenggelam di tengah daftar.
//
// Ambang peringatan dibaca dari pengaturan, bukan dipatok di sini.
class DaftarSekolah
{
    public static function ringkas(): array
    {
        // Sekolah latihan buatan operator bukan pelanggan.
        return Sekolah::sungguhan()
            ->withCount([
                'pengguna as jumlah_operator' => fn ($isi) => $isi->where('peran', Peran::Operator)->where('aktif', true),
                'pengguna as jumlah_guru' => fn ($isi) => $isi->where('peran', Peran::Guru)->where('aktif', true),
                'pengguna as jumlah_siswa' => fn ($isi) => $isi->where('peran', Peran::Siswa),
            ])
            ->orderBy('nama')
            ->get()
            ->map(fn (Sekolah $satu) => self::satu($satu))
            ->sortBy('urutan')
            ->values()
            ->all();
    }

    // Tiga angka saja. Bukan dasbor, melainkan jawaban atas pertanyaan
    // berapa pelanggan yang saya punya dan berapa uang yang masuk bulan ini.
    public static function ringkasan(): array
    {
        return [
            'sekolah_aktif' => Sekolah::sungguhan()->whereNull('diarsipkan_pada')->where('aktif', true)->count(),
            'sekolah_arsip' => Sekolah::sungguhan()->whereNotNull('diarsipkan_pada')->count(),
            'siswa' => Pengguna::where('peran', Peran::Siswa)
                ->whereHas('sekolah', fn ($sekolah) => $sekolah->sungguhan())
                ->count(),
            'pemasukan_bulan_ini' => (int) Langganan::whereBetween('dibayar_pada', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])->sum('harga'),
        ];
    }

    // Sekolah yang langganannya masih berlaku dan yang sudah diarsipkan
    // tidak menuntut apapun hari ini, jadi dipisah supaya tidak ikut
    // memenuhi bagian atas layar.
    public static function perluDitindaki(array $daftar): array
    {
        return array_values(array_filter(
            $daftar,
            fn (array $satu) => ! in_array($satu['keadaan'], ['berlaku', 'arsip'], true),
        ));
    }

    public static function tenang(array $daftar): array
    {
        return array_values(array_filter(
            $daftar,
            fn (array $satu) => in_array($satu['keadaan'], ['berlaku', 'arsip'], true),
        ));
    }

    public static function satu(Sekolah $sekolah): array
    {
        $sisa = $sekolah->berlangganan_sampai
            ? (int) now()->startOfDay()->diffInDays($sekolah->berlangganan_sampai, false)
            : null;

        [$keadaan, $kabar, $urutan] = self::keadaan($sekolah, $sisa);

        return [
            'id' => $sekolah->id,
            'nama' => $sekolah->nama,
            'npsn' => $sekolah->npsn,
            'aktif' => $sekolah->aktif,
            'diarsipkan' => $sekolah->diarsipkan_pada !== null,
            'berlangganan_sampai' => $sekolah->berlangganan_sampai?->toDateString(),
            'berlaku_terbaca' => $sekolah->berlangganan_sampai?->translatedFormat('j F Y'),
            'sisa_hari' => $sisa,
            'keadaan' => $keadaan,
            'kabar' => $kabar,
            'urutan' => $urutan,
            'jumlah_operator' => $sekolah->jumlah_operator ?? 0,
            'jumlah_guru' => $sekolah->jumlah_guru ?? 0,
            'jumlah_siswa' => $sekolah->jumlah_siswa ?? 0,
        ];
    }

    private static function keadaan(Sekolah $sekolah, ?int $sisa): array
    {
        if ($sekolah->diarsipkan_pada !== null) {
            return ['arsip', 'Diarsipkan. Datanya utuh, tetapi tidak ada yang bisa masuk.', 5];
        }

        if (! $sekolah->aktif) {
            return ['dimatikan', 'Dimatikan, seluruh akunnya tidak bisa masuk.', 0];
        }

        if ($sisa === null) {
            return ['belum', 'Belum pernah berlangganan.', 1];
        }

        if ($sisa < 0) {
            return ['habis', 'Langganannya habis '.abs($sisa).' hari lalu.', 2];
        }

        if ($sisa <= Pengaturan::angka('ambang_peringatan_hari')) {
            return ['hampir', 'Langganannya habis '.$sisa.' hari lagi.', 3];
        }

        return ['berlaku', 'Berlaku sampai '.$sekolah->berlangganan_sampai->translatedFormat('j F Y').'.', 4];
    }
}
