<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Kelas tidak punya layarnya sendiri sejak 4 Oktober 2026. Daftarnya dan
// ketiga tombolnya ada di layar Siswa, karena kelas ikut dibuat sendiri saat
// berkas siswa diimpor dan yang tersisa di sini hanya pekerjaan memperbaiki.
class KelasController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $tahun = $this->tahunAktif($request);
        $isian = $this->periksa($request, $tahun);

        Kelas::create([
            ...$isian,
            'sekolah_id' => $request->user()->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
        ]);

        return back()->with('berhasil', "Kelas {$isian['nama']} sudah ditambahkan.");
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $kelas);

        $kelas->update($this->periksa($request, $this->tahunAktif($request), $kelas));

        return back()->with('berhasil', 'Kelas sudah diperbarui.');
    }

    public function destroy(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $kelas);

        if ($kelas->siswa()->exists()) {
            return back()->with('pesan', 'Kelas ini masih ada siswanya. Pindahkan siswanya dulu.');
        }

        $kelas->delete();

        return back()->with('berhasil', 'Kelas sudah dihapus.');
    }

    // Wali kelas sengaja tidak diisi dari layar sejak 4 Oktober 2026, karena
    // tidak ada satupun layar yang membacanya. Kolomnya tetap ada, dan karena
    // update hanya menyimpan kunci yang lolos di sini, wali kelas yang sudah
    // tersimpan tidak ikut terhapus.
    private function periksa(Request $request, TahunAjaran $tahun, ?Kelas $kecuali = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas')->where('tahun_ajaran_id', $tahun->id)->ignore($kecuali),
            ],
            'tingkat' => ['required', 'integer', 'between:7,13'],
            'jurusan' => ['nullable', 'string', 'max:50'],
        ], [
            'nama.unique' => 'Kelas dengan nama itu sudah ada di tahun ajaran ini.',
            'nama.required' => 'Tulis nama kelasnya, contohnya XII DKV 1.',
            'tingkat.required' => 'Pilih tingkatnya.',
        ], [
            'nama' => 'nama kelas',
            'tingkat' => 'tingkat',
            'jurusan' => 'jurusan',
        ]);
    }

    private function tahunAktif(Request $request): TahunAjaran
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        return $tahun;
    }
}
