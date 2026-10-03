<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Membatasi satu alamat ke peran tertentu. Yang salah alamat dikembalikan ke
// halaman utamanya sendiri, bukan dibiarkan berhenti di layar galat.
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        if (! in_array($pengguna->peran->value, $peran, true)) {
            return redirect()->route($pengguna->peran->beranda())
                ->with('pesan', 'Halaman itu bukan untuk peran Anda.');
        }

        return $next($request);
    }
}
