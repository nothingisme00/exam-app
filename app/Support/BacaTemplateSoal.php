<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Membaca template yang sudah diisi guru menjadi daftar soal siap tampil.
//
// Yang dibaca tidak pernah langsung disimpan. Hasilnya ditampilkan dulu di
// layar pratinjau supaya guru memeriksanya, karena kesalahan yang baru
// ketahuan saat siswa sudah mengerjakan tidak bisa diperbaiki lagi.
class BacaTemplateSoal
{
    public static function jalankan(string $jenis, string $jalur, array $gambar = []): array
    {
        // Bukan setReadDataOnly(true). Di mode itu PhpSpreadsheet membuang
        // format sel, jadi x² dan H₂O yang diformat guru di Excel terbaca x2
        // dan H2O. TeksRumus yang mengubahnya jadi huruf pangkat.
        $pembaca = IOFactory::createReaderForFile($jalur);
        $kertas = $pembaca->load($jalur)->getActiveSheet();

        $soal = [];
        $kesalahan = [];
        $terakhir = $kertas->getHighestDataRow();

        for ($baris = TemplateSoal::BARIS_MULAI; $baris <= $terakhir; $baris++) {
            $isi = self::bacaBaris($kertas, $jenis, $baris);

            if (self::kosongSemua($isi)) {
                continue;
            }

            $satu = $jenis === 'esai'
                ? self::susunEsai($isi, $baris)
                : self::susunPilihanGanda($isi, $baris, $jenis);

            $satu = self::pasangGambar($satu, $isi['gambar'], $gambar);

            foreach ($satu['kesalahan'] as $pesan) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $pesan];
            }

            $soal[] = $satu;
        }

        return ['soal' => $soal, 'kesalahan' => $kesalahan];
    }

    private static function bacaBaris(Worksheet $kertas, string $jenis, int $baris): array
    {
        $ambil = fn (int $kolom) => trim(TeksRumus::dariSel($kertas->getCell([$kolom, $baris])->getValue()));

        if ($jenis === 'esai') {
            return [
                'teks' => $ambil(2),
                'bobot' => $ambil(3),
                'gambar' => $ambil(4),
                'bab' => $ambil(5),
                'level' => $ambil(6),
                'cerita' => $ambil(7),
            ];
        }

        return [
            'teks' => $ambil(2),
            'pilihan' => [$ambil(3), $ambil(4), $ambil(5), $ambil(6), $ambil(7)],
            'kunci' => mb_strtoupper($ambil(8)),
            'gambar' => $ambil(9),
            'bab' => $ambil(10),
            'level' => $ambil(11),
            'cerita' => $ambil(12),
        ];
    }

    private static function kosongSemua(array $isi): bool
    {
        $rata = array_merge(
            array_diff_key($isi, ['pilihan' => true]),
            $isi['pilihan'] ?? [],
        );

        return count(array_filter($rata, fn ($nilai) => $nilai !== '')) === 0;
    }

    private static function susunPilihanGanda(array $isi, int $baris, string $jenis): array
    {
        $kesalahan = [];
        $pilihan = $isi['pilihan'];
        $ganda = $jenis === 'pgk';

        if ($isi['teks'] === '') {
            $kesalahan[] = 'kolom SOAL masih kosong';
        }

        if (count(array_filter($pilihan, fn ($teks) => $teks !== '')) < 2) {
            $kesalahan[] = 'pilihan jawabannya kurang dari dua';
        }

        $kunci = self::kunci($isi['kunci'], $pilihan, $ganda, $kesalahan);

        return [
            'baris' => $baris,
            'jenis' => $jenis,
            'teks' => $isi['teks'],
            'pilihan' => $pilihan,
            'kunci' => $ganda ? $kunci : ($kunci[0] ?? null),
            'bobot' => $ganda ? 2 : 1,
            'bab' => $isi['bab'] ?: null,
            'level' => self::level($isi['level'], $kesalahan),
            'cerita' => $isi['cerita'] ?: null,
            'kesalahan' => $kesalahan,
        ];
    }

    // Pilihan ganda biasa satu huruf, pilihan ganda kompleks beberapa huruf
    // dipisah koma. Keduanya dibaca jadi daftar nomor pilihan.
    private static function kunci(string $tulisan, array $pilihan, bool $ganda, array &$kesalahan): array
    {
        if ($tulisan === '') {
            $kesalahan[] = 'kolom KUNCI masih kosong, tandai mana jawaban yang benar';

            return [];
        }

        $huruf = array_values(array_filter(array_map('trim', explode(',', $tulisan))));

        if (! $ganda && count($huruf) > 1) {
            $kesalahan[] = 'kuncinya ditulis '.$tulisan.', pilihan ganda biasa hanya boleh satu huruf';

            return [];
        }

        $nomor = [];

        foreach ($huruf as $satu) {
            $temu = array_search($satu, TemplateSoal::HURUF, true);

            if ($temu === false) {
                $kesalahan[] = 'kuncinya ditulis '.$satu.', seharusnya huruf A sampai E';

                continue;
            }

            if ($pilihan[$temu] === '') {
                $kesalahan[] = 'kunci jawabannya '.$satu.' tetapi pilihan '.$satu.' kosong';

                continue;
            }

            $nomor[] = $temu;
        }

        return $nomor;
    }

    private static function susunEsai(array $isi, int $baris): array
    {
        $kesalahan = [];
        $bobot = $isi['bobot'];

        if ($isi['teks'] === '') {
            $kesalahan[] = 'kolom SOAL masih kosong';
        }

        if ($bobot === '') {
            $kesalahan[] = 'kolom SKOR MAKSIMAL masih kosong';
        } elseif (! ctype_digit($bobot) || (int) $bobot < 1 || (int) $bobot > 100) {
            $kesalahan[] = 'skor maksimalnya ditulis '.$bobot.', seharusnya angka 1 sampai 100';
        }

        return [
            'baris' => $baris,
            'jenis' => 'esai',
            'teks' => $isi['teks'],
            'pilihan' => ['', '', '', '', ''],
            'kunci' => null,
            'bobot' => ctype_digit($bobot) ? (int) $bobot : null,
            'bab' => $isi['bab'] ?: null,
            'level' => self::level($isi['level'], $kesalahan),
            'cerita' => $isi['cerita'] ?: null,
            'kesalahan' => $kesalahan,
        ];
    }

    private static function level(string $tulisan, array &$kesalahan): ?string
    {
        if ($tulisan === '') {
            return null;
        }

        $temu = array_search(mb_strtolower($tulisan), array_map('mb_strtolower', TemplateSoal::LEVEL), true);

        if ($temu === false) {
            $kesalahan[] = 'levelnya ditulis '.$tulisan.', seharusnya Pengetahuan, Aplikasi, atau Penalaran';

            return null;
        }

        return $temu;
    }

    private static function pasangGambar(array $satu, string $disebut, array $gambar): array
    {
        $satu['gambar'] = null;
        $satu['gambar_alamat'] = null;
        $satu['nama_gambar'] = $disebut ?: null;

        if ($disebut === '') {
            return $satu;
        }

        $kunci = mb_strtolower($disebut);

        if (! isset($gambar[$kunci])) {
            $satu['kesalahan'][] = 'gambar '.$disebut.' belum diunggah bersama berkasnya';

            return $satu;
        }

        $satu['gambar'] = $gambar[$kunci];
        $satu['gambar_alamat'] = GambarSoal::alamat($gambar[$kunci]);

        return $satu;
    }
}
