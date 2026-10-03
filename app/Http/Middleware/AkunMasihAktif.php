<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Mematikan akun harus berlaku seketika. Tanpa pemeriksaan ini sesi yang
// sudah masuk tetap hidup sampai habis sendiri, padahal akun biasanya
// dimatikan justru karena orangnya tidak boleh lagi memegang aplikasi.
class AkunMasihAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $request->user();

        // Dibandingkan tegas dengan false. Kolomnya NOT NULL DEFAULT true, dan
        // model yang baru dibuat tanpa mengisinya membawa null, bukan true.
        // Superadmin tidak punya sekolah, jadi hanya akunnya yang diperiksa.
        if ($pengguna === null || ($pengguna->aktif !== false && $pengguna->sekolah?->aktif !== false)) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Mesin ujian di HP mengikuti pengalihan dan akan menerima 200 berisi
        // halaman masuk, lalu mengira kirimannya diterima. Jadi alamat JSON
        // dibalas 401 dan jawabannya tetap menunggu di perangkat.
        return $request->expectsJson()
            ? response()->json([], 401)
            : redirect()->route('masuk');
    }
}
