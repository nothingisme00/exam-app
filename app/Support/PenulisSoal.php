<?php

namespace App\Support;

use App\Models\Soal;
use Random\Randomizer;

// Satu tempat menulis soal beserta pilihannya, dipakai baik oleh guru yang
// mengetik satu soal maupun oleh impor template. Dua jalur input yang setara
// harus menghasilkan baris yang sama persis di database.
class PenulisSoal
{
    public static function tulis(Soal $soal, array $isian): Soal
    {
        $soal->fill([
            'mapel_id' => $isian['mapel_id'],
            'jenis' => $isian['jenis'],
            'teks' => trim($isian['teks']),
            'gambar' => $isian['gambar'] ?? $soal->gambar,
            'stimulus_id' => $isian['stimulus_id'] ?? null,
            // Kolomnya 100 huruf. Materi panjang dari Excel dulu menggagalkan
            // seluruh impor, dan bab tidak dipakai layar manapun lagi.
            'bab' => mb_substr(trim((string) ($isian['bab'] ?? '')), 0, 100) ?: null,
            'level' => $isian['level'] ?? null,
            'tingkat' => $isian['tingkat'] ?? null,
            'bobot' => $isian['bobot'],
            'status' => 'aktif',
            'sidik_teks' => SidikTeks::dari($isian['teks']),
        ])->save();

        $soal->pilihan()->delete();

        if (in_array($isian['jenis'], ['pg', 'pgk'], true)) {
            self::tulisPilihan($soal, $isian['pilihan'], (array) $isian['kunci'], (array) ($isian['tetap'] ?? []));
        }

        return $soal;
    }

    // Pilihan yang dikosongkan guru dibuang dan sisanya dinomori ulang rapat,
    // supaya siswa tidak pernah melihat huruf yang meloncat dari A ke C.
    //
    // Pilihan yang ditahan guru tetap di posisinya sesudah dinomori ulang,
    // jadi "Semua jawaban benar" yang ditulis di E tetap di baris terakhir.
    private static function tulisPilihan(Soal $soal, array $pilihan, array $kunci, array $tetap = []): void
    {
        $kunci = array_map('intval', $kunci);
        $tetap = array_map('intval', $tetap);
        $baris = [];

        foreach ($pilihan as $nomor => $teks) {
            $teks = trim((string) $teks);

            if ($teks === '') {
                continue;
            }

            $baris[] = [
                'urutan' => count($baris),
                'teks' => $teks,
                'benar' => in_array((int) $nomor, $kunci, true),
                'tetap' => in_array((int) $nomor, $tetap, true),
            ];
        }

        // Disimpan dalam urutan acak. Nomor barisnya ikut terkirim ke HP siswa,
        // dan kalau berurutan sesuai tulisan guru, siswa yang membuka alat
        // pengembang bisa tahu mana pilihan A asli. Huruf A sampai E tetap dari
        // kolom urutan. Audit 9 Oktober 2026.
        foreach ((new Randomizer)->shuffleArray($baris) as $satu) {
            $soal->pilihan()->create($satu);
        }
    }
}
