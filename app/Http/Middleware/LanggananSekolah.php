<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Sekolah yang langganannya habis dibuat hanya bisa dibaca, bukan dikunci
// sama sekali.
//
// Alasannya satu dan penting. Tanggal langganan bisa saja terlewat di tengah
// pekan ujian, dan mengunci seluruh sekolah pada pagi hari ujian jauh lebih
// merugikan daripada kehilangan bayaran beberapa hari. Karena itu middleware
// ini tidak pernah dipasang di alamat siswa maupun mesin ujian.
class LanggananSekolah
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $sekolah = $pengguna->sekolah;

        if ($sekolah === null
            || config('app.langganan_tanpa_batas')
            || $sekolah->langgananBerlaku()
            || $request->isMethodSafe()) {
            return $next($request);
        }

        $kontak = Pengaturan::ambil('kontak_bantuan');

        return back()->with('pesan', 'Masa berlangganan sudah habis, jadi data belum bisa diubah. '.(
            $pengguna->peran === Peran::Operator
                ? 'Bayar lewat menu Pengaturan sekolah'.($kontak !== '' ? ", atau hubungi {$kontak}." : '.')
                : 'Minta operator sekolah memperpanjangnya.'
        ));
    }
}
