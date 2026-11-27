<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\GantiKataSandiRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

// Operator mengganti kata sandinya sendiri dari kartu Akun saya di
// Pengaturan. Akun operator lain hanya diurus superadmin, PRD bagian 3.
// Kembar dengan Guru\AkunController::kataSandi. Kata sandi operator sungguhan
// tidak pernah disimpan apa adanya, jadi kata_sandi_kartu hanya terisi untuk
// operator latihan simulasi, dan begitu diganti tidak tampil lagi.
class AkunController extends Controller
{
    public function kataSandi(GantiKataSandiRequest $request): RedirectResponse
    {
        $request->user()->update(['kata_sandi' => $request->input('kata_sandi'), 'kata_sandi_kartu' => null]);

        // Perangkat lain langsung keluar lewat AuthenticateSession. Perangkat
        // ini masuk ulang supaya sidik kata sandinya ikut baru.
        Auth::login($request->user(), remember: true);

        return back()->with('berhasil', 'Kata sandi sudah diganti.');
    }
}
