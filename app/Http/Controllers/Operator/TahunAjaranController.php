<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TahunAjaranController extends Controller
{
    public function index(Request $request): Response
    {
        $daftar = TahunAjaran::where('sekolah_id', $request->user()->sekolah_id)
            ->withCount('kelas')
            ->orderByDesc('nama')->orderByDesc('semester')
            ->get()
            ->map(fn (TahunAjaran $tahun) => [
                'id' => $tahun->id,
                'nama' => $tahun->nama,
                'semester' => $tahun->semester,
                'aktif' => $tahun->aktif,
                'jumlah_kelas' => $tahun->kelas_count,
            ]);

        return Inertia::render('Operator/TahunAjaran', ['daftar' => $daftar]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $this->periksa($request);

        TahunAjaran::create([
            'sekolah_id' => $request->user()->sekolah_id,
            'nama' => $isian['nama'],
            'semester' => $isian['semester'],
            'aktif' => false,
        ]);

        return back()->with('berhasil', "Tahun ajaran {$isian['nama']} semester {$isian['semester']} sudah ditambahkan.");
    }

    public function update(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $tahunAjaran);

        $tahunAjaran->update($this->periksa($request, $tahunAjaran));

        return back()->with('berhasil', 'Tahun ajaran sudah diperbarui.');
    }

    // Menyalakan satu tahun ajaran berarti mematikan yang lain. Keduanya harus
    // terjadi bersamaan, kalau tidak indeks unik di database akan menolak.
    public function aktifkan(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $tahunAjaran);

        DB::transaction(function () use ($request, $tahunAjaran) {
            TahunAjaran::where('sekolah_id', $request->user()->sekolah_id)
                ->update(['aktif' => false]);

            $tahunAjaran->update(['aktif' => true]);
        });

        return back()->with('berhasil', "Tahun ajaran {$tahunAjaran->nama} semester {$tahunAjaran->semester} sekarang dipakai.");
    }

    public function destroy(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $tahunAjaran);

        if ($tahunAjaran->kelas()->exists()) {
            return back()->with('pesan', 'Tahun ajaran ini masih punya kelas. Hapus kelasnya dulu.');
        }

        $tahunAjaran->delete();

        return back()->with('berhasil', 'Tahun ajaran sudah dihapus.');
    }

    private function periksa(Request $request, ?TahunAjaran $kecuali = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:20',
                Rule::unique('tahun_ajaran')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('semester', $request->input('semester'))
                    ->ignore($kecuali),
            ],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
        ], [
            'nama.unique' => 'Tahun ajaran dengan semester itu sudah ada.',
            'nama.required' => 'Tulis tahun ajarannya, contohnya 2026/2027.',
        ], [
            'nama' => 'tahun ajaran',
            'semester' => 'semester',
        ]);
    }
}
