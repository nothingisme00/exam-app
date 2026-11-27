<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\PengaturanAplikasiRequest;
use App\Support\JejakSuperadminPencatat;
use App\Support\KodeDuaLangkah;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Nilai yang dulu tertanam di kode. Dikumpulkan di satu layar supaya
// mengubahnya tidak perlu menyentuh kode lagi.
class PengaturanController extends Controller
{
    public function index(Request $request): Response
    {
        $cadangan = $request->user()->dua_langkah_cadangan;

        return Inertia::render('Superadmin/Pengaturan', [
            'nilai' => Pengaturan::semua(),
            // Hanya jumlahnya, sidiknya tidak pernah dikirim ke layar.
            'kodeHpMenyala' => $request->user()->dua_langkah_rahasia !== null,
            'sisaCadangan' => $cadangan === null ? null : count($cadangan),
            'jumlahCadangan' => KodeDuaLangkah::JUMLAH_CADANGAN,
        ]);
    }

    public function update(PengaturanAplikasiRequest $request): RedirectResponse
    {
        $isian = $request->validated();

        if (array_key_exists('mode_perawatan', $isian)) {
            $isian['mode_perawatan'] = $isian['mode_perawatan'] ? '1' : '0';
        }

        Pengaturan::simpan($isian);

        JejakSuperadminPencatat::catat($request, 'pengaturan_diubah', 'Pengaturan aplikasi diubah.');

        return back()->with('berhasil', 'Pengaturan sudah disimpan.');
    }
}
