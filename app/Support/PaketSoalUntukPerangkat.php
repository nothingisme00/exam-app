<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\PilihanSoal;
use App\Models\Soal;
use Random\Engine\Mt19937;
use Random\Randomizer;

// SATU PINTU untuk menyusun paket soal yang dikirim ke perangkat siswa.
//
// Jangan membuat jalur kedua. Fungsi ini tidak pernah memilih kolom
// pilihan_soal.benar, dan urutan soal maupun pilihan sudah diacak di sini
// supaya perangkat tidak perlu tahu aturan pengacakannya. Siswa bisa membuka
// penyimpanan browser dalam sepuluh detik, jadi apapun yang dikirim ke sana
// harus dianggap terbaca.
class PaketSoalUntukPerangkat
{
    public static function susun(PesertaUjian $peserta): array
    {
        $paket = $peserta->paket;
        $acak = new Randomizer(new Mt19937($peserta->seed_acak));

        $soal = $peserta->soalDikerjakan()
            ->with([
                'pilihan' => fn ($isi) => $isi
                    ->select('id', 'soal_id', 'teks', 'gambar', 'urutan', 'tetap')
                    ->orderBy('urutan'),
                'stimulus:id,teks,gambar',
            ])
            ->orderBy('pivot_urutan')
            ->get();

        // Pilihan selalu diacak, PRD bagian 16. Urutan yang sama untuk semua
        // siswa membocorkan pola jawaban antar teman sebangku. Diacak lebih
        // dulu dan menurut urutan guru, supaya seed yang sama tetap memberi
        // susunan yang sama walaupun perangkatnya berganti.
        $pilihan = [];

        foreach ($soal as $satu) {
            $pilihan[$satu->id] = self::acakPilihan($acak, $satu->pilihan->all());
        }

        // Soal satu cerita selalu berurutan. Yang diacak adalah kelompoknya
        // sebagai satu kesatuan, dan kelompok yang ditahan guru jadi pembatas.
        $kelompok = UrutanSoal::kelompokkan($soal);

        if ($paket->acak_soal) {
            $kelompok = UrutanSoal::acak($acak, $kelompok);
        }

        // Penanda tetap tidak ikut dikirim, sama seperti pada pilihan.
        return array_map(fn (Soal $satu) => [
            'id' => $satu->id,
            'jenis' => $satu->jenis,
            'teks' => $satu->teks,
            'gambar' => GambarSoal::alamat($satu->gambar),
            'bobot' => $satu->pivot->bobot,
            // Teks induk soal cerita ikut di tiap soal kelompoknya, supaya
            // perangkat cukup menampilkan apa adanya tanpa menyusun ulang.
            'stimulus' => $satu->stimulus ? [
                'id' => $satu->stimulus->id,
                'teks' => $satu->stimulus->teks,
                'gambar' => GambarSoal::alamat($satu->stimulus->gambar),
            ] : null,
            'pilihan' => $pilihan[$satu->id],
        ], array_merge(...$kelompok));
    }

    // Pilihan yang ditahan guru, misalnya "Semua jawaban benar", tetap di
    // posisinya. Hanya pilihan lain yang ditukar di antara tempat yang tersisa.
    // Penanda tetap tidak ikut dikirim, perangkat cukup menerima urutannya.
    private static function acakPilihan(Randomizer $acak, array $pilihan): array
    {
        $tempatBebas = array_keys(array_filter($pilihan, fn (PilihanSoal $pilih) => ! $pilih->tetap));
        $teracak = $acak->shuffleArray(array_map(fn ($tempat) => $pilihan[$tempat], $tempatBebas));

        foreach ($tempatBebas as $urut => $tempat) {
            $pilihan[$tempat] = $teracak[$urut];
        }

        // Gambar pilihan sejak 19 November 2026. Namanya sidik isi berkas, jadi
        // tidak membawa apapun tentang kunci.
        return array_map(fn (PilihanSoal $pilih) => ['id' => $pilih->id, 'teks' => $pilih->teks, 'gambar' => GambarSoal::alamat($pilih->gambar)], $pilihan);
    }
}
