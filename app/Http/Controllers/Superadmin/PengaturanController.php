<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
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

    public function update(Request $request): RedirectResponse
    {
        $isian = $request->validate([
            'nama_aplikasi' => ['required', 'string', 'max:60'],
            'kontak_bantuan' => ['nullable', 'string', 'max:120'],
            'lama_langganan_bawaan_bulan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'ambang_peringatan_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'pengumuman' => ['nullable', 'string', 'max:500'],
            'mode_perawatan' => ['nullable', 'boolean'],
            'pesan_perawatan' => ['nullable', 'string', 'max:300'],
        ], [], [
            'nama_aplikasi' => 'nama aplikasi',
            'kontak_bantuan' => 'kontak bantuan',
            'lama_langganan_bawaan_bulan' => 'lama berlangganan bawaan',
            'ambang_peringatan_hari' => 'ambang peringatan',
            'pesan_perawatan' => 'pesan perawatan',
        ]);

        if (array_key_exists('mode_perawatan', $isian)) {
            $isian['mode_perawatan'] = $isian['mode_perawatan'] ? '1' : '0';
        }

        Pengaturan::simpan($isian);

        JejakSuperadminPencatat::catat($request, 'pengaturan_diubah', 'Pengaturan aplikasi diubah.');

        return back()->with('berhasil', 'Pengaturan sudah disimpan.');
    }
}
