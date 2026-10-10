<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Support\TampilanSekolah;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Satu halaman berisi dua pekerjaan yang sama sama jarang dibuka, yaitu tahun
// ajaran dan tampilan sekolah, atas permintaan pemilik produk 4 Oktober 2026.
// Yang menyimpan tetap TahunAjaranController dan TampilanController, jadi di
// sini hanya ada pembacaannya. Sakelar kunci layar ujian menyusul 10 Oktober
// 2026, disimpan Pengawas\KunciLayarController.
class PengaturanController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolah = $request->user()->sekolah;

        return Inertia::render('Operator/Pengaturan', [
            'tahunAjaran' => TahunAjaran::where('sekolah_id', $sekolah->id)
                ->withCount('kelas')
                ->orderByDesc('nama')->orderByDesc('semester')
                ->get()
                ->map(fn (TahunAjaran $tahun) => [
                    'id' => $tahun->id,
                    'nama' => $tahun->nama,
                    'semester' => $tahun->semester,
                    'aktif' => $tahun->aktif,
                    'jumlah_kelas' => $tahun->kelas_count,
                ]),
            'nilai' => TampilanSekolah::isi($sekolah),
            'bawaan' => TampilanSekolah::BAWAAN,
            'pilihanWarna' => TampilanSekolah::WARNA,
            'alamatMasuk' => TampilanSekolah::alamatMasuk($sekolah),
            // Disimpan Pengawas\KunciLayarController, lihat di sana alasannya.
            'kunciLayar' => $sekolah->kunci_layar,
        ]);
    }
}
