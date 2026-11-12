<?php

namespace App\Http\Middleware;

use App\Support\KodeDuaLangkah;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Superadmin yang belum menyalakan kode dari HP tidak bisa membuka layar
// apapun sebelum menyalakannya. Halaman penyiapannya sendiri memakai tahap
// penyiapan, yang hanya mengeluarkan sesi basi.
//
// Kode dicatat per sesi, bukan per akun. Sesi yang masuk dengan kata sandi
// saja sebelum kode dinyalakan dulu otomatis naik jadi akses penuh begitu
// pemiliknya menyalakan kode di perangkat lain. Audit November 2026.
class WajibDuaLangkah
{
    // Tanda di sesi, diturunkan dari rahasia yang berlaku, jadi otomatis tidak
    // cocok lagi begitu kodenya diganti atau dimatikan.
    public const SESI = 'dua_langkah_lulus';

    public function handle(Request $request, Closure $next, string $tahap = 'wajib'): Response
    {
        if (! config('app.superadmin_dua_langkah')) {
            return $next($request);
        }

        $rahasia = $request->user()->dua_langkah_rahasia;
        $tanda = $request->session()->get(self::SESI);

        // Sesi yang pernah lulus kode, padahal kodenya sudah dimatikan atau
        // diganti, misalnya browser di HP yang hilang.
        if ($tanda !== null && ($rahasia === null || ! hash_equals(KodeDuaLangkah::sidikSesi($rahasia), (string) $tanda))) {
            return $this->keluarkan($request);
        }

        if ($tahap === 'penyiapan') {
            return $next($request);
        }

        if ($rahasia === null) {
            return redirect('/superadmin/dua-langkah');
        }

        return $tanda === null ? $this->keluarkan($request) : $next($request);
    }

    private function keluarkan(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk');
    }
}
