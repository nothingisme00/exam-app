<?php

namespace App\Support;

use App\Models\PaketUjian;

// Bobot soal dihitung sendiri, keputusan pemilik produk 27 September 2026.
//
// Skor tertinggi esai tetap ditulis guru, karena hanya guru yang tahu seberat
// apa esainya. Sisa dari 100 dibagi rata ke soal non-esai yang dikerjakan
// satu siswa. Contoh: 1 esai skor 20, siswa mengerjakan 26 soal, jadi ada 25
// soal non-esai yang masing masing bernilai 80 / 25 = 3,2.
//
// Esai selalu dikerjakan semua siswa dan soal non-esai yang diterima tiap
// siswa sama banyaknya, jadi total bobot tiap siswa tepat 100.
//
// Dipanggil saat operator mengunci. Selama draf jumlah soal masih berubah,
// dan sesudah dikunci isinya beku sehingga angka ini tidak bisa bergeser.
class BobotOtomatis
{
    // Kalimat yang menjelaskan kenapa paket belum bisa dikunci, atau null.
    public static function periksa(PaketUjian $paket): ?string
    {
        [$esai, $lain, $skorEsai, $selaluIkut] = self::hitungIsi($paket);
        $dikerjakan = self::dikerjakan($paket, $esai, $lain);

        if ($esai + $lain < $dikerjakan) {
            return 'Soalnya baru '.($esai + $lain).', siswa diatur mengerjakan '.$dikerjakan.'.';
        }

        // Esai, soal cerita, dan soal yang ditahan selalu ikut semua. Kalau
        // jumlahnya sudah melebihi yang dikerjakan, tiap siswa terpaksa
        // mendapat lebih banyak.
        if ($selaluIkut > $dikerjakan) {
            return 'Esai, soal cerita, dan soal yang tidak diacak sudah '.$selaluIkut.' soal, siswa diatur mengerjakan '.$dikerjakan.'.';
        }

        if ($dikerjakan - $esai > 0 && $skorEsai >= 100) {
            return 'Skor esai sudah '.self::angka($skorEsai).', tidak tersisa nilai untuk soal lain.';
        }

        return null;
    }

    public static function terapkan(PaketUjian $paket): void
    {
        [$esai, $lain, $skorEsai] = self::hitungIsi($paket);
        $nonEsaiDikerjakan = self::dikerjakan($paket, $esai, $lain) - $esai;

        if ($nonEsaiDikerjakan <= 0) {
            return;
        }

        $bobot = self::bobotSatuSoal($skorEsai, $nonEsaiDikerjakan);

        foreach ($paket->soal()->where('jenis', '!=', 'esai')->pluck('soal.id') as $id) {
            $paket->soal()->updateExistingPivot($id, ['bobot' => $bobot]);
        }
    }

    public static function bobotSatuSoal(float $skorEsai, int $nonEsaiDikerjakan): float
    {
        return round((100 - $skorEsai) / $nonEsaiDikerjakan, 2);
    }

    // Kosong berarti semua soal dikerjakan, tanpa pengacak.
    private static function dikerjakan(PaketUjian $paket, int $esai, int $lain): int
    {
        return $paket->jumlah_soal_dikerjakan ?? $esai + $lain;
    }

    private static function hitungIsi(PaketUjian $paket): array
    {
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);
        $esai = $soal->where('jenis', 'esai');

        return [
            $esai->count(),
            $soal->count() - $esai->count(),
            (float) $esai->sum(fn ($satu) => $satu->pivot->bobot),
            $soal->filter(PengundiSoal::selaluIkut(...))->count(),
        ];
    }

    private static function angka(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 2, ',', ''), '0'), ',');
    }
}
