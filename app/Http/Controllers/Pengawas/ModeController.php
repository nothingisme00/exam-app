<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\ModePengawasRequest;
use App\Support\BukaRuang;
use Illuminate\Http\RedirectResponse;

// Mode pengawas satu sakelar per sekolah, keputusan pemilik produk 27
// November 2026. Mati berarti ruang UTS dan UAS terbuka sendiri 10 menit
// sebelum mulai tanpa daftar hadir, link pengawas tidak berlaku, dan siswa
// yang terkunci dibuka operator. Ruang yang sudah berjalan tidak diubah, dan
// data pengawas serta linknya tidak dihapus, jadi sakelarnya bisa dibalik.
//
// Sengaja di kelompok /pengawas, bukan /operator, karena biasanya diganti di
// pagi ujian dan tidak boleh ikut terkunci saat langganan habis.
class ModeController extends Controller
{
    public function __invoke(ModePengawasRequest $request): RedirectResponse
    {
        $sekolah = $request->user()->sekolah;
        $pakai = $request->boolean('pakai_pengawas');

        $sekolah->forceFill(['pakai_pengawas' => $pakai])->save();

        if ($pakai) {
            return back()->with('berhasil', 'Mode pengawas menyala.');
        }

        // Ruang yang waktunya sudah tiba langsung terbuka, tidak menunggu
        // penjadwal menit berikutnya.
        BukaRuang::bukaSendiri($sekolah->id);

        return back()->with('berhasil', 'Mode pengawas mati. Ruang ujian terbuka sendiri 10 menit sebelum mulai.');
    }
}
