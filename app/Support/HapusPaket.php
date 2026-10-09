<?php

namespace App\Support;

use App\Http\Middleware\PesertaUjianAktif;
use App\Models\PaketUjian;
use Illuminate\Support\Facades\DB;

// Satu pintu menghapus paket ujian, dipakai guru dan operator.
//
// Guru hanya boleh menghapus paket draf miliknya yang belum dipakai siswa.
// Operator boleh menghapus paket apapun termasuk yang sudah diujikan,
// keputusan pemilik produk 5 Oktober 2026 yang menggantikan keputusan 27
// September bahwa paket seperti itu tidak bisa dihapus siapapun. Peserta
// beserta jawaban dan nilainya ikut terhapus dan tidak bisa dibatalkan.
class HapusPaket
{
    // Kalimat yang menjelaskan kenapa guru tidak bisa menghapus paket ini,
    // atau null.
    public static function alasanTolakGuru(PaketUjian $paket): ?string
    {
        if ($paket->peserta()->exists()) {
            return 'Paket ini sudah dipakai peserta ujian, jadi tidak bisa dihapus.';
        }

        return match ($paket->status) {
            'draf' => null,
            'diajukan' => 'Paket ini sedang diperiksa operator. Minta operator mengembalikan atau menghapusnya.',
            default => 'Paket yang sudah dikunci tidak bisa dihapus.',
        };
    }

    // Yang menahan operator hanya ujian yang sedang berjalan. Ini soal
    // keselamatan, bukan kebijakan: menghapus paket di tengah ujian membuat
    // perangkat siswa kehilangan kepesertaannya saat itu juga.
    //
    // Sedang berjalan berarti perangkatnya masih boleh mengirim, yaitu aturan
    // PesertaUjianAktif::periksaKeadaan dan kebalikan persis dari siswa yang
    // dikumpulkan Tutup sesi. Status mengerjakan saja tidak cukup, karena
    // tertahan selamanya kalau sesinya tidak pernah ditutup. Ini pernah
    // terjadi: waktu siswanya habis 3 Oktober malam, dan dua hari kemudian
    // paketnya masih tidak bisa dihapus.
    //
    // Kalimatnya wajib sama persis dengan BuangJawabanLama::alasanTolak, karena
    // layar periksa paket menulisnya sekali saja kalau keduanya kembar.
    // Predikatnya sengaja tidak sama. Membuang jawaban siswa yang tertahan
    // berarti membuang jawaban yang belum pernah dinilai, jadi di sana status
    // mengerjakan tetap menahan.
    public static function alasanTolakOperator(PaketUjian $paket): ?string
    {
        $batas = now()->subSeconds(PesertaUjianAktif::KELONGGARAN_DETIK);

        $sedangBerjalan = $paket->peserta()
            ->where('status', 'mengerjakan')
            ->where(fn ($isi) => $isi->whereNull('waktu_selesai')->orWhere('waktu_selesai', '>=', $batas))
            ->exists();

        if ($sedangBerjalan) {
            return 'Masih ada siswa yang mengerjakan paket ini. Kumpulkan dulu atau tunggu sampai selesai.';
        }

        return null;
    }

    // Urutannya wajib. Peserta dulu, karena peserta_ujian.paket_id memakai
    // RESTRICT. Jawaban dan salinan beku buka kembali ikut lewat CASCADE dari
    // peserta, dan baru sesudah jawabannya hilang soal yang pernah dijawab
    // bebas dibersihkan SoalYatim. Kalau dibalik, soal itu tinggal jadi yatim.
    //
    // Sesi ujian sengaja tidak disentuh. Paket menempel di tiap peserta, bukan
    // di sesinya, karena satu ruang boleh berisi siswa dari beberapa paket.
    //
    // Soal yang masih dipakai paket lain dibiarkan. Teks induk soal cerita,
    // kelas tujuan, dan pivot soal terhapus sendiri lewat ON DELETE CASCADE.
    public static function hapus(PaketUjian $paket): void
    {
        DB::transaction(function () use ($paket) {
            $paket->peserta()->delete();

            $idSoal = $paket->soal()->pluck('soal.id')->all();

            $paket->soal()->detach();

            SoalYatim::bersihkan($idSoal);

            $paket->delete();
        });
    }
}
