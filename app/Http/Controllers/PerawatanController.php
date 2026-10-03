<?php

namespace App\Http\Controllers;

use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PerawatanController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        if (! Pengaturan::nyala('mode_perawatan')) {
            return redirect('/');
        }

        return Inertia::render('Perawatan', [
            'pesan' => Pengaturan::ambil('pesan_perawatan'),
            'kontak' => Pengaturan::ambil('kontak_bantuan'),
        ]);
    }
}
