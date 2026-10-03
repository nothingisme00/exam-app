<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Tajuk keamanan untuk setiap balasan. CSP penuh untuk skrip sengaja belum
// dipasang, karena butuh nonce Vite dan paling gampang merusak halaman.
class TajukKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $balasan = $next($request);

        // Layar staf tidak boleh dibingkai situs lain untuk menjebak klik.
        $balasan->headers->set('X-Frame-Options', 'DENY');
        $balasan->headers->set('Content-Security-Policy', "frame-ancestors 'none'");

        // Link pengawas berisi kunci di alamatnya, jadi alamat halaman tidak
        // boleh ikut terkirim ke situs lain.
        $balasan->headers->set('Referrer-Policy', 'same-origin');
        $balasan->headers->set('X-Content-Type-Options', 'nosniff');
        $balasan->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Hanya lewat HTTPS, supaya alamat pengembangan di laptop tetap bisa
        // dibuka lewat HTTP.
        if ($request->isSecure()) {
            $balasan->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $balasan;
    }
}
