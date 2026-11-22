<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\BatasAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Operator mengganti kata sandinya sendiri dari kartu Akun saya di
// Pengaturan. Akun operator lain hanya diurus superadmin, PRD bagian 3.
// Kembar dengan Guru\AkunController::kataSandi. Kata sandi operator sungguhan
// tidak pernah disimpan apa adanya, jadi kata_sandi_kartu hanya terisi untuk
// operator latihan simulasi, dan begitu diganti tidak tampil lagi.
class AkunController extends Controller
{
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

        $request->user()->update(['kata_sandi' => $request->input('kata_sandi'), 'kata_sandi_kartu' => null]);

        // Perangkat lain langsung keluar lewat AuthenticateSession. Perangkat
        // ini masuk ulang supaya sidik kata sandinya ikut baru.
        Auth::login($request->user(), remember: true);

        return back()->with('berhasil', 'Kata sandi sudah diganti.');
    }
}
