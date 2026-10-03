<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use Illuminate\Support\Collection;

// Bank soal otomatis, keputusan pemilik produk 29 September 2026. Guru tetap
// menulis soal di dalam paket. Bank hanyalah soal soalnya sendiri di paket
// lain bermapel sama, misalnya UAS kelas X tahun lalu, yang bisa disalin ke
// paket yang sedang dia isi. Guru tidak pernah wajib mengisi bank lebih dulu,
// karena justru itu yang membuat bank soal lama dihapus 21 September.
//
// Satu pintu untuk layar daftar maupun saat menyalin, karena id soal yang
// dikirim dari layar tidak dipercaya.
class BankSoal
{
    // Paket asal beserta soal guru ini di dalamnya, yang terbaru di atas.
    //
    // Paket yang masih disegel dibuang. Isinya tidak boleh dibaca siapapun
    // sampai ujiannya mulai, dan bank tidak boleh jadi pintu belakangnya.
    public static function isi(Pengguna $guru, PaketUjian $tujuan): Collection
    {
        $milikGuru = fn ($soal) => $soal->where('soal.pembuat_id', $guru->id);

        return PaketUjian::where('sekolah_id', $tujuan->sekolah_id)
            ->where('mapel_id', $tujuan->mapel_id)
            ->whereKeyNot($tujuan->id)
            ->whereHas('soal', $milikGuru)
            ->with([
                'tahunAjaran:id,nama,semester',
                'soal' => fn ($soal) => $milikGuru($soal)->with(['pilihan', 'stimulus'])->orderBy('paket_soal.urutan'),
            ])
            ->orderByDesc('id')
            ->get()
            ->reject(fn (PaketUjian $paket) => SegelPaket::tersegel($paket))
            ->values();
    }
}
