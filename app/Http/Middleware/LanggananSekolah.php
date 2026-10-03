<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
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
            || $sekolah->langgananBerlaku()
            || $request->isMethodSafe()) {
            return $next($request);
        }

        return back()->with(
            'pesan',
            'Masa berlangganan sekolah ini sudah habis, jadi data belum bisa diubah. '
            .'Hubungi pengelola aplikasi untuk memperpanjang.',
        );
    }
}
