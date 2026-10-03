<?php

namespace App\Support;

use App\Models\PaketUjian;
use Illuminate\Http\Request;

// Soal bocor sebelum ujian hampir selalu lewat orang dalam, bukan lewat
// peretas. Karena itu paket yang sudah dikunci tidak bisa dibaca siapapun
// termasuk guru pembuatnya sampai ujiannya benar benar mulai, dan setiap
// percobaan melihat tercatat permanen di jejak audit.
class SegelPaket
{
    public static function tersegel(PaketUjian $paket): bool
    {
        if (! in_array($paket->status, ['terkunci', 'selesai'], true)) {
            return false;
        }

        $mulaiPertama = $paket->peserta()
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'peserta_ujian.sesi_id')
            ->min('sesi_ujian.jadwal_mulai');

        return $mulaiPertama === null || now()->lt($mulaiPertama);
    }

    // Dipanggil sekali di layar yang menampilkan isi paket. Yang dicatat
    // adalah percobaannya, bukan keberhasilannya, karena justru percobaan
    // itulah yang perlu bisa ditelusuri kalau soal bocor.
    public static function catatPercobaan(Request $request, PaketUjian $paket): void
    {
        CatatanAudit::catat(
            $request,
            'lihat_paket_terkunci',
            'paket_ujian',
            $paket->id,
            $paket->sekolah_id,
            ['nama' => $paket->nama, 'status' => $paket->status],
        );
    }
}
