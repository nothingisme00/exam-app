<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\Soal;
use Random\Engine\Mt19937;
use Random\Randomizer;

// Menetapkan soal yang diterima satu siswa, sekali saat dia mulai.
//
// Guru menulis soal lebih banyak dari yang dikerjakan siswa, dan kelebihannya
// jadi pengacak. Tiap siswa mendapat jumlah soal non-esai yang sama tetapi
// kumpulannya berbeda. Esai tidak diundi, semua siswa mendapat semuanya,
// supaya bobot tiap soal sama untuk seluruh siswa.
//
// Hasilnya disimpan, bukan dihitung ulang dari seed. Masuk ulang tidak boleh
// mengundi ulang, dan penilaian harus tahu persis soal mana yang dia terima.
class PengundiSoal
{
    public static function tetapkan(PesertaUjian $peserta): void
    {
        if ($peserta->soal_terpilih !== null) {
            return;
        }

        $paket = $peserta->paket;
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);

        $ikut = $soal->filter(self::selaluIkut(...))->pluck('id')->all();
        $lain = $soal->reject(self::selaluIkut(...))->pluck('id')->all();

        // Jumlah dikerjakan menghitung semua soal. Yang selalu ikut dikurangi
        // dulu, sisanya diundi dari soal lepas.
        $jumlah = $paket->jumlah_soal_dikerjakan === null
            ? null
            : max(0, $paket->jumlah_soal_dikerjakan - count($ikut));

        if ($jumlah !== null && $jumlah < count($lain)) {
            $acak = new Randomizer(new Mt19937($peserta->seed_acak));
            $lain = array_slice($acak->shuffleArray($lain), 0, $jumlah);
        }

        $peserta->forceFill(['soal_terpilih' => array_values([...$lain, ...$ikut])])->save();
    }

    // Esai, soal cerita, dan soal yang ditahan guru selalu ikut. Soal cerita
    // diambil utuh satu kelompok, jadi tidak pernah diundi satu satu. Soal
    // yang ditahan di nomor 1 harus dilihat semua siswa di nomor 1.
    public static function selaluIkut(Soal $satu): bool
    {
        return $satu->jenis === 'esai' || $satu->stimulus_id !== null || $satu->pivot->tetap;
    }
}
