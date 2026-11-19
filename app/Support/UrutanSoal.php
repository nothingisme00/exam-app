<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Soal;
use Illuminate\Support\Collection;
use Random\Randomizer;

// Aturan urutan soal di dalam paket, dipakai layar guru, layar operator, dan
// paket yang dikirim ke perangkat siswa. Satu tempat supaya nomor yang
// dilihat guru selalu sama dengan nomor yang dilihat siswa.
class UrutanSoal
{
    // Soal lepas jadi kelompok sendiri. Soal cerita dikumpulkan di tempat
    // anggota pertamanya muncul, jadi urutan guru tetap dihormati.
    public static function kelompokkan(iterable $soal): array
    {
        $kelompok = [];
        $tempatCerita = [];

        foreach ($soal as $satu) {
            if ($satu->stimulus_id === null) {
                $kelompok[] = [$satu];

                continue;
            }

            if (! isset($tempatCerita[$satu->stimulus_id])) {
                $tempatCerita[$satu->stimulus_id] = count($kelompok);
                $kelompok[] = [];
            }

            $kelompok[$tempatCerita[$satu->stimulus_id]][] = $satu;
        }

        return $kelompok;
    }

    public static function urutkan(Collection $soal): Collection
    {
        return collect(array_merge(...self::kelompokkan($soal)));
    }

    // Kelompok yang ditahan guru jadi pembatas, keputusan pemilik produk
    // 30 September 2026. Kelompok lain hanya diacak di antara dua pembatas,
    // jadi nomor soal yang ditahan selalu persis walaupun panjang blok cerita
    // di atasnya berbeda beda. Kalau ditukar seperti gembok pilihan jawaban,
    // blok cerita tiga soal yang pindah ke atasnya menggeser nomornya.
    //
    // Tanpa gembok ini tetap satu kali shuffleArray, jadi seed yang sama
    // menghasilkan urutan yang sama dengan sebelum gembok soal ada.
    public static function acak(Randomizer $acak, array $kelompok): array
    {
        $hasil = [];
        $potongan = [];

        foreach ($kelompok as $satu) {
            if (! self::ditahan($satu)) {
                $potongan[] = $satu;

                continue;
            }

            $hasil = [...$hasil, ...$acak->shuffleArray($potongan), $satu];
            $potongan = [];
        }

        return [...$hasil, ...$acak->shuffleArray($potongan)];
    }

    // Menomori ulang paket supaya soal satu cerita selalu bersebelahan.
    // Hanya baris yang nomornya berubah yang ditulis.
    public static function rapikan(PaketUjian $paket): void
    {
        $soal = $paket->soal()->orderBy('paket_soal.urutan')->get(['soal.id', 'soal.stimulus_id']);

        foreach (self::urutkan($soal)->values() as $urut => $satu) {
            if ((int) $satu->pivot->urutan !== $urut + 1) {
                $paket->soal()->updateExistingPivot($satu->id, ['urutan' => $urut + 1]);
            }
        }
    }

    // Menaruh satu soal yang sudah terpasang di paket ke nomor tertentu, lalu
    // menomori ulang. Dipakai Salin soal (tepat di bawah aslinya) dan
    // Urungkan sesudah soal dikeluarkan (kembali ke nomor asalnya). Soal
    // cerita tetap dikumpulkan di bloknya lewat rapikan.
    public static function taruh(PaketUjian $paket, int $idSoal, int $nomor): void
    {
        $urutan = $paket->soal()->orderBy('paket_soal.urutan')->pluck('soal.id')
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === $idSoal)
            ->values()
            ->all();

        array_splice($urutan, max(0, min($nomor - 1, count($urutan))), 0, [$idSoal]);

        foreach ($urutan as $urut => $id) {
            $paket->soal()->updateExistingPivot($id, ['urutan' => $urut + 1]);
        }

        self::rapikan($paket);
    }

    // Blok cerita ditahan kalau salah satu anggotanya ditahan, supaya soal
    // yang baru ditulis ke cerita itu ikut terkunci tanpa disetel lagi.
    private static function ditahan(array $kelompok): bool
    {
        return collect($kelompok)->contains(fn (Soal $satu) => $satu->pivot->tetap);
    }
}
