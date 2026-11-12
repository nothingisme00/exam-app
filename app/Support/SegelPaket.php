<?php

namespace App\Support;

use App\Models\PaketUjian;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Soal bocor sebelum ujian hampir selalu lewat orang dalam, bukan lewat
// peretas. Karena itu paket yang sudah dikunci tidak bisa dibaca siapapun
// termasuk guru pembuatnya sampai ujiannya benar benar mulai, dan setiap
// percobaan melihat tercatat permanen di jejak audit.
class SegelPaket
{
    public static function tersegel(PaketUjian $paket): bool
    {
        return self::tersegelBanyak(collect([$paket]))->get($paket->id, false);
    }

    // Beberapa paket sekaligus dalam satu query, dan tersegel di atas memakai
    // ini juga supaya aturannya hanya ada satu. Bank soal memeriksa seluruh
    // riwayat paket guru, dan satu query per paket membuat jumlahnya tumbuh
    // bersama lama guru itu memakai aplikasi.
    //
    // Hasilnya bernomor paket, dan paket yang statusnya belum pernah dikunci
    // tidak ikut karena memang tidak pernah tersegel.
    public static function tersegelBanyak(Collection $paket): Collection
    {
        $calon = $paket->filter(
            fn (PaketUjian $satu) => in_array($satu->status, ['terkunci', 'selesai'], true)
        );

        if ($calon->isEmpty()) {
            return collect();
        }

        // Hanya ruang yang benar benar sudah dibuka. Jam jadwal bisa diketik
        // operator ke masa lalu, dan jadwal itu bisa dihapus lagi selama belum
        // dikerjakan, jadi jadwal saja bisa membuka lalu menutup segel tanpa
        // ujian pernah terjadi. Audit November 2026.
        $mulaiPertama = DB::table('peserta_ujian')
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'peserta_ujian.sesi_id')
            ->whereIn('peserta_ujian.paket_id', $calon->pluck('id'))
            ->whereNotNull('sesi_ujian.token_dibuka_pada')
            ->groupBy('peserta_ujian.paket_id')
            ->selectRaw('peserta_ujian.paket_id, min(sesi_ujian.jadwal_mulai) as mulai')
            ->pluck('mulai', 'paket_id');

        // Paket terkunci yang belum punya peserta sama sekali tetap tersegel,
        // karena jadwalnya belum ada dan isinya belum boleh dibaca.
        return $calon->mapWithKeys(fn (PaketUjian $satu) => [
            $satu->id => $mulaiPertama->get($satu->id) === null
                || now()->lt($mulaiPertama->get($satu->id)),
        ]);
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
            [
                'nama' => $paket->nama,
                'status' => $paket->status,
                // Tautan dari situs lain tetap membawa kuki Lax, jadi catatan
                // ini harus bisa dibedakan dari kunjungan di dalam aplikasi.
                'asal' => $request->header('Sec-Fetch-Site', 'tidak_diketahui'),
            ],
        );
    }
}
