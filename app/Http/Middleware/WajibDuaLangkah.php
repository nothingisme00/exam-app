<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Superadmin yang belum menyalakan kode dari HP tidak bisa membuka layar
// apapun sebelum menyalakannya. Halaman penyiapannya sendiri di luar
// middleware ini.
class WajibDuaLangkah
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.superadmin_dua_langkah') && $request->user()->dua_langkah_rahasia === null) {
            return redirect('/superadmin/dua-langkah');
        }

        return $next($request);
    }
}
