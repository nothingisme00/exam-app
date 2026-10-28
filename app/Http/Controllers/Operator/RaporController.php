<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\BukuNilai;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use App\Support\KemajuanRapor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Papan rapor operator, PRD bagian 7.11. Seperti papan setoran soal: operator
// hanya membaca kemajuan tiap kelas, dan satu satunya tindakan adalah
// melepaskan buku nilai yang salah diambil guru.
class RaporController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        $kelas = $tahun
            ? Kelas::where('tahun_ajaran_id', $tahun->id)->with('waliKelas:id,nama')
                ->orderBy('tingkat')->orderBy('nama')->get()
            : collect();

        $kemajuan = KemajuanRapor::untuk($kelas);

        return Inertia::render('Operator/PapanRapor', [
            'adaTahunAjaran' => $tahun !== null,
            'kelas' => $kelas->map(fn (Kelas $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'jenjang' => PaketUjian::namaTingkat($satu->tingkat),
                'wali' => $satu->waliKelas?->nama,
                ...$kemajuan[$satu->id],
            ]),
        ]);
    }

    // Buku yang salah diambil guru dilepas supaya bisa diambil guru yang
    // benar. Nilainya tetap.
    public function lepaskan(Request $request, BukuNilai $buku): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $buku);

        $buku->update(['guru_id' => null]);

        return back()->with('berhasil', 'Buku nilai '.$buku->mapel->nama.' '.$buku->kelas->nama.' sudah dilepas.');
    }
}
