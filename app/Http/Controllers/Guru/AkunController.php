<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Support\BatasAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

// Guru boleh mengganti kata sandi dari tabel akun guru, tetapi tidak wajib,
// keputusan pemilik produk 3 Oktober 2026. Begitu diganti, salinan di
// kata_sandi_kartu dikosongkan supaya operator tidak lagi bisa membacanya.
class AkunController extends Controller
{
    public function index(Request $request): Response
    {
        $guru = $request->user();

        return Inertia::render('Guru/Akun', [
            'akun' => [
                'nama' => $guru->nama,
                'username' => $guru->identitas,
                'sandi_sendiri' => $guru->kata_sandi_kartu === null,
            ],
        ]);
    }

    public function kataSandi(Request $request): RedirectResponse
    {
        $request->validate([
            'kata_sandi_lama' => ['required', 'current_password'],
            'kata_sandi' => ['required', ...BatasAkun::kataSandi()],
        ], [
            'kata_sandi_lama.required' => 'Tulis kata sandi yang sekarang dipakai.',
            'kata_sandi_lama.current_password' => 'Kata sandi lamanya belum cocok.',
            'kata_sandi.required' => 'Tulis kata sandi baru.',
            ...BatasAkun::pesan(null, 'kata_sandi'),
        ]);

        $request->user()->update([
            'kata_sandi' => $request->input('kata_sandi'),
            'kata_sandi_kartu' => null,
        ]);

        // Perangkat lain langsung keluar lewat AuthenticateSession. Cookie
        // ingat saya di HP ini dibuat ulang, kalau tidak HP ini ikut keluar
        // begitu sesinya habis karena cookie lamanya membawa kata sandi lama.
        Auth::login($request->user(), remember: true);

        return back()->with('berhasil', 'Kata sandi sudah diganti. Simpan baik baik, operator tidak bisa melihatnya lagi.');
    }
}
