<?php

namespace App\Support;

use App\Models\PaketUjian;

// Tipe soal yang boleh ditulis guru, dicentang operator per jenis ujian,
// keputusan pemilik produk 22 November 2026. Tipe yang tidak dicentang tidak
// bisa masuk paket lewat jalan manapun, dan tiap tipe yang dicentang wajib
// ada paling sedikit satu soal sebelum paket dikirim. Paket tanpa ketentuan
// (paket lama dan ulangan harian) boleh semua tipe dan tidak wajib apa apa.
//
// Kembarannya resources/js/soal/tipe.js, kalimatnya sama tanpa titik.
class TipeSoal
{
    public const SEMUA = ['pg', 'pgk', 'kategori', 'esai'];

    public const NAMA = ['pg' => 'Pilihan ganda', 'pgk' => 'PG kompleks', 'kategori' => 'PG kategori', 'esai' => 'Esai'];

    public static function boleh(PaketUjian $paket): array
    {
        return $paket->jenis_soal_boleh ?: self::SEMUA;
    }

    // Kosong kalau keempatnya dicentang, supaya artinya sama dengan ketentuan
    // lama yang belum mengenal tipe.
    public static function rapikan(?array $jenis): ?array
    {
        $jenis = array_values(array_intersect(self::SEMUA, $jenis ?? []));

        return $jenis === [] || count($jenis) === count(self::SEMUA) ? null : $jenis;
    }

    public static function pesanTolak(PaketUjian $paket, iterable $jenis): ?string
    {
        $dilarang = array_diff(array_unique(collect($jenis)->all()), self::boleh($paket));

        if ($dilarang === []) {
            return null;
        }

        return 'Ketentuan '.self::sebutan($paket).' tanpa '.self::daftar($dilarang).'.';
    }

    public static function kurang(PaketUjian $paket, iterable $jenis): ?string
    {
        if ($paket->jenis_soal_boleh === null) {
            return null;
        }

        $belum = array_diff($paket->jenis_soal_boleh, collect($jenis)->all());

        return $belum === [] ? null : 'Belum ada soal '.self::daftar($belum).'.';
    }

    private static function daftar(array $jenis): string
    {
        $nama = array_map(fn ($satu) => self::NAMA[$satu] ?? $satu, array_values(array_intersect(self::SEMUA, $jenis)));
        $akhir = array_pop($nama);

        return $nama === [] ? $akhir : implode(', ', $nama).' dan '.$akhir;
    }

    private static function sebutan(PaketUjian $paket): string
    {
        return TampilanSekolah::sebutan($paket->sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian;
    }
}
