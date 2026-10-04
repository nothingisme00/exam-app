<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;

// Bank soal otomatis, keputusan pemilik produk 29 September 2026. Guru tetap
// menulis soal di dalam paket. Bank hanyalah soal soalnya sendiri di paket
// lain bermapel sama, misalnya UAS kelas X tahun lalu, yang bisa disalin ke
// paket yang sedang dia isi. Guru tidak pernah wajib mengisi bank lebih dulu,
// karena justru itu yang membuat bank soal lama dihapus 21 September.
//
// Satu pintu untuk layar daftar maupun saat menyalin, karena id soal yang
// dikirim dari layar tidak dipercaya. Yang berbeda hanya seberapa banyak isi
// soal yang dimuat, lihat kedua method publik di bawah.
class BankSoal
{
    // Empat semester, yaitu dua tahun ajaran terakhir. Tanpa batas ini bank
    // membaca seluruh riwayat guru, dan tahun kelima itu ribuan soal yang
    // semuanya masuk memori PHP lalu dikirim sekaligus ke HP guru dalam satu
    // muatan halaman. Soal yang lebih tua dari ini praktis tidak dipakai lagi
    // karena kurikulum dan kelasnya sudah berganti.
    public const JENDELA_SEMESTER = 4;

    // Untuk layar daftar. Tanpa pilihan jawaban dan tanpa isi cerita, karena
    // layarnya hanya menampilkan teks soal, jenis, gambar, dan penanda cerita.
    public static function isi(Pengguna $guru, PaketUjian $tujuan): Collection
    {
        return self::ambil($guru, $tujuan, fn ($soal) => $soal);
    }

    // Untuk menyalin. Pilihan beserta kuncinya dan isi ceritanya ikut, karena
    // salinannya harus persis seperti soal yang diketik.
    public static function untukSalin(Pengguna $guru, PaketUjian $tujuan): Collection
    {
        return self::ambil($guru, $tujuan, fn ($soal) => $soal->with(['pilihan', 'stimulus']));
    }

    // Paket asal beserta soal guru ini di dalamnya, yang terbaru di atas.
    //
    // Paket yang masih disegel dibuang. Isinya tidak boleh dibaca siapapun
    // sampai ujiannya mulai, dan bank tidak boleh jadi pintu belakangnya.
    private static function ambil(Pengguna $guru, PaketUjian $tujuan, callable $muat): Collection
    {
        $milikGuru = fn ($soal) => $soal->where('soal.pembuat_id', $guru->id);

        $paket = PaketUjian::where('sekolah_id', $tujuan->sekolah_id)
            ->where('mapel_id', $tujuan->mapel_id)
            ->whereKeyNot($tujuan->id)
            ->whereIn('tahun_ajaran_id', self::jendelaTahunAjaran($tujuan))
            ->whereHas('soal', $milikGuru)
            ->with([
                'tahunAjaran:id,nama,semester',
                'soal' => fn ($soal) => $muat($milikGuru($soal))->orderBy('paket_soal.urutan'),
            ])
            ->orderByDesc('id')
            ->get();

        $tersegel = SegelPaket::tersegelBanyak($paket);

        return $paket->reject(fn (PaketUjian $satu) => $tersegel->get($satu->id, false))->values();
    }

    // Tahun ajaran paket tujuan selalu ikut, walaupun paketnya paket lama yang
    // baru disentuh lagi sekarang, supaya guru tetap melihat soal dari zaman
    // paket itu.
    private static function jendelaTahunAjaran(PaketUjian $tujuan): Collection
    {
        return TahunAjaran::where('sekolah_id', $tujuan->sekolah_id)
            ->orderByDesc('nama')
            ->orderByDesc('semester')
            ->limit(self::JENDELA_SEMESTER)
            ->pluck('id')
            ->push($tujuan->tahun_ajaran_id)
            ->unique()
            ->values();
    }
}
