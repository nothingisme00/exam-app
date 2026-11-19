<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

// Pemeriksaan terakhir sebelum soal hasil impor benar benar masuk database.
// Layar pratinjau sudah memeriksa, tetapi isinya bisa disunting guru sesudah
// itu, jadi tidak boleh dipercaya begitu saja.
class ValidasiSoalImpor
{
    // Jenis dibaca per soal, karena satu impor boleh berisi berkas PG, PG
    // kompleks, dan esai sekaligus.
    public static function periksa(array $soal): void
    {
        $kesalahan = [];

        foreach ($soal as $nomor => $satu) {
            foreach (self::periksaSatu($satu['jenis'], $satu) as $pesan) {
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

        if ($teks === '') {
            $pesan[] = 'belum ada pertanyaannya';
        }

        if (($satu['gambar'] ?? null) !== null && ! GambarSoal::sah($satu['gambar'])) {
            $pesan[] = 'gambarnya tidak terbaca, unggah ulang berkas Excelnya';
        }

        if (($satu['gambar_cerita'] ?? null) !== null && ! GambarSoal::sah($satu['gambar_cerita'])) {
            $pesan[] = 'gambar ceritanya belum terunggah, unggah ulang berkas Excelnya';
        }

        // Pilihannya ditulis PenulisSoal sendiri, jadi cukup kuncinya.
        if ($jenis === 'kategori') {
            $kunci = array_values((array) ($satu['kunci'] ?? []));

            if (count($kunci) !== 1 || ! in_array((string) $kunci[0], ['0', '1'], true)) {
                $pesan[] = 'belum ditandai Benar atau Salah';
            }

            return $pesan;
        }

        if (! in_array($jenis, ['pg', 'pgk'], true)) {
            return $pesan;
        }

        $pilihan = array_map(fn ($teks) => trim((string) $teks), $satu['pilihan'] ?? []);
        $gambar = array_values((array) ($satu['gambar_pilihan'] ?? []));
        $kunci = array_values(array_filter(
            (array) ($satu['kunci'] ?? []),
            fn ($nomor) => is_numeric($nomor),
        ));

        foreach ($gambar as $nama) {
            if ($nama !== null && ! GambarSoal::sah($nama)) {
                $pesan[] = 'gambar pilihannya tidak terbaca, unggah ulang berkas Excelnya';

                break;
            }
        }

        // Pilihan terisi kalau bertulisan atau bergambar.
        $terisi = array_map(fn ($nomor) => $pilihan[$nomor] !== '' || ($gambar[$nomor] ?? null) !== null, array_keys($pilihan));

        if (count(array_filter($terisi)) < 2) {
            $pesan[] = 'pilihan jawabannya kurang dari dua';
        }

        if ($kembar = SoalDalamPaket::pilihanKembar($pilihan)) {
            $pesan[] = 'pilihan '.$kembar[0].' dan '.$kembar[1].' isinya sama';
        }

        if ($kunci === []) {
            $pesan[] = 'belum ditandai mana jawaban yang benar';

            return $pesan;
        }

        if ($jenis === 'pg' && count($kunci) > 1) {
            $pesan[] = 'pilihan ganda biasa hanya boleh punya satu jawaban benar';
        }

        foreach ($kunci as $nomor) {
            if (! ($terisi[(int) $nomor] ?? false)) {
                $pesan[] = 'kunci jawabannya menunjuk pilihan yang kosong';

                break;
            }
        }

        return $pesan;
    }
}
