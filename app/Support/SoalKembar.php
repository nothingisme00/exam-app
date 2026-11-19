<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Soal;
use Illuminate\Support\Collection;

// Soal yang isinya sama persis dengan soal lain di paket yang sama,
// keputusan pemilik produk 19 November 2026. Lahir dari guru yang menekan
// simpan lagi sesudah balasan hilang di jaringan lemah, draf yang kembali
// sesudah halaman tertutup, atau berkas Excel yang diunggah dua kali.
//
// Sama berarti jenis, teks, gambar, cerita, dan pilihan urut hurufnya
// beserta kuncinya. Teks dibandingkan sesudah spasinya dirapatkan, bukan
// lewat SidikTeks, karena SidikTeks membuang tanda baca sehingga 7+8 dan 7-8
// terbaca sama. sidik_teks hanya penyaring calon supaya satu query. Gambar
// aman dibandingkan lewat nama, karena nama berkasnya sidik isinya.
//
// Tanda tidak diacak dan gembok pilihan tidak dibandingkan, karena keduanya
// bukan isi soal.
class SoalKembar
{
    // Soal lain di paket itu yang sama dengan soal ini, nomor paling kecil.
    public static function cari(PaketUjian $paket, Soal $soal): ?Soal
    {
        $bentuk = self::bentuk($soal->load(['pilihan', 'stimulus']));

        return $paket->soal()
            ->with(['pilihan', 'stimulus'])
            ->where('soal.sidik_teks', $soal->sidik_teks)
            ->where('soal.id', '!=', $soal->id)
            ->orderBy('paket_soal.urutan')
            ->get()
            ->first(fn (Soal $lain) => self::bentuk($lain) === $bentuk);
    }

    // Kelompok soal kembar di satu paket, tiap kelompok urut nomor. Untuk
    // perintah ujian:hapus-soal-kembar.
    public static function kelompok(PaketUjian $paket): Collection
    {
        return $paket->soal()
            ->with(['pilihan', 'stimulus'])
            ->orderBy('paket_soal.urutan')
            ->get()
            ->groupBy(fn (Soal $soal) => md5(json_encode(self::bentuk($soal))))
            ->filter(fn (Collection $kelompok) => $kelompok->count() > 1)
            ->values();
    }

    private static function bentuk(Soal $soal): array
    {
        return [
            $soal->jenis,
            self::rapikan($soal->teks),
            $soal->gambar,
            self::rapikan($soal->stimulus?->teks),
            $soal->stimulus?->gambar,
            $soal->pilihan->sortBy('urutan')
                ->map(fn ($pilihan) => [self::rapikan($pilihan->teks), $pilihan->gambar, (bool) $pilihan->benar])
                ->values()
                ->all(),
        ];
    }

    private static function rapikan(?string $teks): string
    {
        return preg_replace('/\s+/u', ' ', trim((string) $teks));
    }
}
