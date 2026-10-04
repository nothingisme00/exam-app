<?php

namespace App\Support;

use App\Models\Jawaban;
use App\Models\PesertaUjian;
use App\Models\Soal;

// Seluruh penilaian terjadi di server. Perangkat siswa hanya menampilkan soal
// dan mencatat pilihan.
//
// Satu rumus untuk semua ujian, yaitu total skor diperoleh dibagi total bobot
// maksimal dikali seratus. Guru tidak diberi pengaturan untuk mengubahnya.
// Tidak ada sistem nilai minus, jadi salah dan kosong sama sama nol.
class PenilaiOtomatis
{
    public static function hitung(PesertaUjian $peserta): void
    {
        $soal = $peserta->soalDikerjakan()->with('pilihan')->get();
        $jawaban = $peserta->jawaban()->get()->keyBy('soal_id');

        $totalBobot = 0;
        $totalSkor = 0.0;
        $adaEsaiBelumDinilai = false;
        $skorBerubah = [];

        foreach ($soal as $satu) {
            $totalBobot += $satu->pivot->bobot;
            $milik = $jawaban->get($satu->id);

            if ($satu->jenis === 'esai') {
                $milik?->skor === null
                    ? $adaEsaiBelumDinilai = true
                    : $totalSkor += (float) $milik->skor;

                continue;
            }

            $dapat = self::skorPilihan($satu, $milik);
            $totalSkor += $dapat;

            if ($milik !== null && ($milik->skor === null || (float) $milik->skor !== $dapat)) {
                $skorBerubah[] = ['id' => $milik->id, 'skor' => $dapat];
            }
        }

        // Satu tulisan per nilai skor, bukan satu per soal. Skor pilihan
        // hanya beberapa nilai, yaitu penuh, nol, dan pecahan PGK, jadi 40
        // soal biasanya cukup dua atau tiga query. Saat waktu habis ribuan
        // siswa dinilai dalam menit yang sama. Dikelompokkan lewat teks,
        // karena kunci larik berupa pecahan dibulatkan PHP jadi bilangan bulat.
        collect($skorBerubah)
            ->groupBy(fn (array $satu) => (string) $satu['skor'])
            ->each(fn ($baris, $skor) => Jawaban::whereKey($baris->pluck('id')->all())->update(['skor' => $skor]));

        $peserta->forceFill([
            'skor' => $totalSkor,
            // Nilai akhir ditahan selama masih ada esai yang belum dikoreksi,
            // supaya tidak ada nilai setengah jadi yang terlanjur dirilis.
            'nilai' => $adaEsaiBelumDinilai || $totalBobot === 0
                ? null
                : round($totalSkor / $totalBobot * 100, 2),
        ])->save();
    }

    private static function skorPilihan(Soal $soal, ?Jawaban $jawaban): float
    {
        $kunci = $soal->pilihan->where('benar', true)->pluck('id')->all();
        $dipilih = array_map('intval', $jawaban?->pilihan_ids ?? []);

        if ($kunci === [] || $dipilih === []) {
            return 0.0;
        }

        if ($soal->jenis !== 'pgk') {
            return count($dipilih) === 1 && in_array($dipilih[0], $kunci, true)
                ? (float) $soal->pivot->bobot
                : 0.0;
        }

        return self::skorProporsional($soal, $kunci, $dipilih);
    }

    // Proporsional berarti benar memilih yang benar DAN tidak memilih yang
    // salah. Tiap pilihan salah yang ikut dicentang membatalkan satu pilihan
    // benar, jadi mencentang semuanya tidak menghasilkan apa apa.
    //
    // Rumus persisnya belum ditetapkan PRD. Yang dipakai di sini mengikuti
    // pola AKM, dan perlu dikonfirmasi pemilik produk sebelum dipakai sungguhan.
    private static function skorProporsional(Soal $soal, array $kunci, array $dipilih): float
    {
        $benar = count(array_intersect($dipilih, $kunci));
        $salah = count(array_diff($dipilih, $kunci));

        $bagian = max(0, $benar - $salah) / count($kunci);

        return round($bagian * $soal->pivot->bobot, 2);
    }
}
