<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MapelController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        $daftar = Mapel::where('sekolah_id', $request->user()->sekolah_id)
            ->withCount(['soal', 'paketUjian' => fn ($kueri) => $kueri->where('tahun_ajaran_id', $tahun?->id)])
            ->orderBy('nama')
            ->get()
            ->map(fn (Mapel $mapel) => [
                'id' => $mapel->id,
                'kode' => $mapel->kode,
                'nama' => $mapel->nama,
                'jumlah_soal' => $mapel->soal_count,
                'jumlah_paket' => $mapel->paket_ujian_count,
            ]);

        return Inertia::render('Operator/Mapel', ['daftar' => $daftar]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $this->periksa($request);

        Mapel::create([...$isian, 'sekolah_id' => $request->user()->sekolah_id]);

        return back()->with('berhasil', "Mata pelajaran {$isian['nama']} sudah ditambahkan.");
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $mapel);

        $mapel->update($this->periksa($request, $mapel));

        return back()->with('berhasil', 'Mata pelajaran sudah diperbarui.');
    }

    public function destroy(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $mapel);

        if ($mapel->soal()->exists()) {
            return back()->with('pesan', 'Mata pelajaran ini sudah punya soal, jadi tidak bisa dihapus.');
        }

        // Paket kosong pun menahan mapelnya lewat kunci asing RESTRICT.
        if ($mapel->paketUjian()->exists()) {
            return back()->with('pesan', 'Mata pelajaran ini sudah dipakai paket ujian, jadi tidak bisa dihapus.');
        }

        $mapel->delete();

        return back()->with('berhasil', 'Mata pelajaran sudah dihapus.');
    }

    private function periksa(Request $request, ?Mapel $kecuali = null): array
    {
        return $request->validate([
            'kode' => [
                'required', 'string', 'max:20',
                Rule::unique('mapel')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->ignore($kecuali),
            ],
            'nama' => ['required', 'string', 'max:100'],
        ], [
            'kode.unique' => 'Kode itu sudah dipakai mata pelajaran lain. Pakai kode yang berbeda.',
            'kode.required' => 'Tulis kode singkatnya, contohnya MTK.',
            'nama.required' => 'Tulis nama mata pelajarannya.',
        ], [
            'kode' => 'kode',
            'nama' => 'nama mata pelajaran',
        ]);
    }
}
