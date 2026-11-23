<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\Soal;
use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

// Menetapkan soal yang diterima satu siswa, sekali saat dia mulai.
//
// Guru menulis soal lebih banyak dari yang dikerjakan siswa, dan kelebihannya
// jadi pengacak. Sejak 23 November 2026 undiannya per tipe soal, keputusan
// pemilik produk: semua siswa satu paket mendapat campuran tipe yang sama,
// misalnya 9 PG, 8 PG kompleks, 8 PG kategori, hanya soalnya yang berbeda.
// Dulu satu tumpukan campur, dan Siti bisa kebagian PG kategori yang mudah
// ditebak jauh lebih banyak dari Budi. Campuran yang sama juga membuat poin
// tiap tipe di BobotOtomatis berjumlah 100 untuk setiap siswa.
//
// Hasilnya disimpan, bukan dihitung ulang dari seed. Masuk ulang tidak boleh
// mengundi ulang, dan penilaian harus tahu persis soal mana yang dia terima.
class PengundiSoal
{
    // Urutan tetap. Dipakai untuk memecah seri pembulatan di komposisi dan
    // untuk urutan mengacak di tetapkan. Mengubahnya mengubah undian siswa
    // yang belum mulai, jadi jangan diubah.
    public const JENIS = ['pg', 'pgk', 'kategori', 'esai'];

    public static function tetapkan(PesertaUjian $peserta): void
    {
        if ($peserta->soal_terpilih !== null) {
            return;
        }

        $paket = $peserta->paket;
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);
        $komposisi = self::komposisi($soal, $paket->jumlah_soal_dikerjakan);

        $ikut = $soal->filter(self::selaluIkut(...))->pluck('id')->all();
        $lepas = $soal->reject(self::selaluIkut(...))->groupBy('jenis');
        $acak = new Randomizer(new Mt19937($peserta->seed_acak));
        $terpilih = [];

        foreach (self::JENIS as $jenis) {
            $id = $lepas->get($jenis, collect())->pluck('id')->all();
            $jatah = $komposisi[$jenis]['undi'] ?? 0;

            if ($jatah < count($id)) {
                $id = array_slice($acak->shuffleArray($id), 0, $jatah);
            }

            $terpilih = [...$terpilih, ...$id];
        }

        $peserta->forceFill(['soal_terpilih' => array_values([...$terpilih, ...$ikut])])->save();
    }

    // Jumlah soal tiap jenis yang diterima satu siswa. Satu sumber untuk
    // undian dan untuk poin di BobotOtomatis, supaya keduanya tidak pernah
    // berbeda pendapat.
    //
    // Yang selalu ikut dihitung dulu. Sisa jatah dibagi ke tiap jenis
    // sebanding jumlah soal lepasnya, dibulatkan ke bawah, lalu sisa
    // pembulatan diberikan ke pecahan terbesar. Seri dimenangkan urutan JENIS.
    //
    // @return array<string, array{ditulis: int, ikut: int, undi: int, dikerjakan: int}>
    public static function komposisi(Collection $soal, ?int $dikerjakan): array
    {
        $hasil = [];

        foreach (self::JENIS as $jenis) {
            $satuJenis = $soal->where('jenis', $jenis);

            if ($satuJenis->isEmpty()) {
                continue;
            }

            $ikut = $satuJenis->filter(self::selaluIkut(...))->count();
            $hasil[$jenis] = ['ditulis' => $satuJenis->count(), 'ikut' => $ikut, 'undi' => $satuJenis->count() - $ikut];
        }

        $lepas = array_sum(array_column($hasil, 'undi'));
        $jatah = $dikerjakan === null ? $lepas : max(0, $dikerjakan - array_sum(array_column($hasil, 'ikut')));

        if ($jatah < $lepas) {
            $pecahan = [];

            foreach ($hasil as $jenis => $isi) {
                $tepat = $jatah * $isi['undi'] / $lepas;
                $hasil[$jenis]['undi'] = (int) floor($tepat);
                $pecahan[$jenis] = $tepat - floor($tepat);
            }

            // arsort menjaga urutan asal untuk nilai yang sama, jadi seri
            // jatuh ke jenis yang lebih dulu di JENIS.
            arsort($pecahan);
            $sisa = $jatah - array_sum(array_column($hasil, 'undi'));

            foreach (array_slice(array_keys($pecahan), 0, $sisa) as $jenis) {
                $hasil[$jenis]['undi']++;
            }
        }

        foreach ($hasil as $jenis => $isi) {
            $hasil[$jenis]['dikerjakan'] = $isi['ikut'] + $isi['undi'];
        }

        return $hasil;
    }

    // Esai, soal cerita, dan soal yang ditahan guru selalu ikut. Soal cerita
    // diambil utuh satu kelompok, jadi tidak pernah diundi satu satu. Soal
    // yang ditahan di nomor 1 harus dilihat semua siswa di nomor 1.
    public static function selaluIkut(Soal $satu): bool
    {
        return $satu->jenis === 'esai' || $satu->stimulus_id !== null || $satu->pivot->tetap;
    }
}
