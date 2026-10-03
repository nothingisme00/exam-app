<?php

namespace App\Http\Middleware;

use App\Support\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Mode perawatan menahan staf supaya data tidak berubah saat sedang
// diperbaiki.
//
// Ia tidak pernah dipasang di alamat siswa maupun mesin ujian. Menyalakan
// perawatan sementara satu ruangan sedang ujian adalah kesalahan yang paling
// mungkin terjadi, dan akibatnya paling mahal. Superadmin juga dikecualikan,
// kalau tidak dia tidak bisa mematikannya kembali.
class ModePerawatan
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Pengaturan::nyala('mode_perawatan')) {
            return $next($request);
        }

        return redirect('/perawatan');
    }
}
