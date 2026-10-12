<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

// Pemeriksaan terakhir sebelum soal hasil impor benar benar masuk database.
// Layar pratinjau sudah memeriksa, tetapi isinya bisa disunting guru sesudah
// itu, jadi tidak boleh dipercaya begitu saja.
class ValidasiSoalImpor
{
    public static function periksa(string $jenis, array $soal): void
    {
        $kesalahan = [];

        foreach ($soal as $nomor => $satu) {
            foreach (self::periksaSatu($jenis, $satu) as $pesan) {
                $kesalahan['soal.'.$nomor][] = 'Soal nomor '.($nomor + 1).' '.$pesan.'.';
            }
        }

        if ($kesalahan !== []) {
            throw ValidationException::withMessages($kesalahan);
        }
    }

    private static function periksaSatu(string $jenis, array $satu): array
    {
        $pesan = [];
        $teks = trim((string) ($satu['teks'] ?? ''));
        $bobot = $satu['bobot'] ?? null;

        if ($teks === '') {
            $pesan[] = 'belum ada pertanyaannya';
        }

        // Bobot PG dan PGK dihitung saat paket dikunci, jadi hanya skor esai
        // yang ditulis guru.
        if ($jenis === 'esai' && (! is_numeric($bobot) || (int) $bobot < 1 || (int) $bobot > 100)) {
            $pesan[] = 'skor maksimalnya harus angka 1 sampai 100';
        }

        if (($satu['gambar'] ?? null) !== null && ! GambarSoal::sah($satu['gambar'])) {
            $pesan[] = 'gambarnya belum terunggah, unggah ulang berkas gambarnya';
        }

        if (($satu['gambar_cerita'] ?? null) !== null && ! GambarSoal::sah($satu['gambar_cerita'])) {
            $pesan[] = 'gambar ceritanya belum terunggah, unggah ulang berkas Excelnya';
        }

        if (! in_array($jenis, ['pg', 'pgk'], true)) {
            return $pesan;
        }

        $pilihan = array_map(fn ($teks) => trim((string) $teks), $satu['pilihan'] ?? []);
        $kunci = array_values(array_filter(
            (array) ($satu['kunci'] ?? []),
            fn ($nomor) => is_numeric($nomor),
        ));

        if (count(array_filter($pilihan, fn ($teks) => $teks !== '')) < 2) {
            $pesan[] = 'pilihan jawabannya kurang dari dua';
        }

        if ($kunci === []) {
            $pesan[] = 'belum ditandai mana jawaban yang benar';

            return $pesan;
        }

        if ($jenis === 'pg' && count($kunci) > 1) {
            $pesan[] = 'pilihan ganda biasa hanya boleh punya satu jawaban benar';
        }

        foreach ($kunci as $nomor) {
            if (($pilihan[(int) $nomor] ?? '') === '') {
                $pesan[] = 'kunci jawabannya menunjuk pilihan yang kosong';

                break;
            }
        }

        return $pesan;
    }
}
