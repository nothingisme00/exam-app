<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Layarnya ada di PengaturanController sejak 4 Oktober 2026, jadi di sini
// tinggal yang menyimpan.
class TahunAjaranController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $isian = $this->periksa($request);

        TahunAjaran::create([
            ...$isian,
            'sekolah_id' => $request->user()->sekolah_id,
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

        // Paket dan jadwal menahan tahun ajarannya lewat kunci asing RESTRICT.
        if ($tahunAjaran->paketUjian()->exists() || $tahunAjaran->sesiUjian()->exists()) {
            return back()->with('pesan', 'Tahun ajaran ini sudah punya paket atau jadwal ujian, jadi tidak bisa dihapus.');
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
            // Tanggal di tanda tangan rapor wali kelas, PRD bagian 7.11.
            'tanggal_rapor_tengah' => ['nullable', 'date'],
            'tanggal_rapor_akhir' => ['nullable', 'date'],
        ], [
            'nama.unique' => 'Tahun ajaran dengan semester itu sudah ada.',
            'nama.required' => 'Tulis tahun ajarannya, contohnya 2026/2027.',
        ], [
            'nama' => 'tahun ajaran',
            'semester' => 'semester',
            'tanggal_rapor_tengah' => 'tanggal rapor tengah semester',
            'tanggal_rapor_akhir' => 'tanggal rapor akhir semester',
        ]);
    }
}
