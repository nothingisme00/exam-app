<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession as Bawaan;

// Pemeriksa sidik kata sandi bawaan Laravel, ditambah satu hal: sesi tamu
// tidak boleh membawa sidik akun sebelumnya.
//
// Sidik itu tertinggal kalau akun yang sedang masuk dihapus, misalnya Hapus
// simulasi yang menghapus semua akun latihan. HP-nya jadi tamu, tetapi sesinya
// masih menyimpan sidik akun lama. Masuk berikutnya, lewat link pengawas
// maupun layar masuk, hanya mengganti nomor akun, dan bawaannya tidak memeriksa
// permintaan tamu. Jadi permintaan sesudahnya mengira kata sandinya berganti
// lalu mengeluarkan akun baru itu ke layar masuk. Laporan pemilik produk 22
// November 2026. Sidik akun baru disimpan bawaannya di permintaan berikutnya.
class AuthenticateSession extends Bawaan
{
    public function handle($request, Closure $next)
    {
        if ($request->hasSession() && ! $request->user()) {
            $request->session()->forget('password_hash_'.$this->auth->getDefaultDriver());
        }

        return parent::handle($request, $next);
    }
}
