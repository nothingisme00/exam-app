<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        $daftar = $tahun
            ? Kelas::where('tahun_ajaran_id', $tahun->id)
                ->with('waliKelas:id,nama')
                ->withCount('siswa')
                ->orderBy('tingkat')->orderBy('nama')
                ->get()
                ->map(fn (Kelas $kelas) => [
                    'id' => $kelas->id,
                    'nama' => $kelas->nama,
                    'tingkat' => $kelas->tingkat,
                    'jurusan' => $kelas->jurusan,
                    'wali_kelas_id' => $kelas->wali_kelas_id,
                    'wali_kelas' => $kelas->waliKelas?->nama,
                    'jumlah_siswa' => $kelas->siswa_count,
                ])
            : collect();

        return Inertia::render('Operator/Kelas', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'daftar' => $daftar,
            'guru' => Pengguna::where('sekolah_id', $sekolahId)
                ->where('peran', Peran::Guru)->where('aktif', true)
                ->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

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

    private function periksa(Request $request, TahunAjaran $tahun, ?Kelas $kecuali = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas')->where('tahun_ajaran_id', $tahun->id)->ignore($kecuali),
            ],
            'tingkat' => ['required', 'integer', 'between:7,13'],
            'jurusan' => ['nullable', 'string', 'max:50'],
            'wali_kelas_id' => [
                'nullable',
                Rule::exists('pengguna', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('peran', Peran::Guru->value),
            ],
        ], [
            'nama.unique' => 'Kelas dengan nama itu sudah ada di tahun ajaran ini.',
            'nama.required' => 'Tulis nama kelasnya, contohnya XII DKV 1.',
            'tingkat.required' => 'Pilih tingkatnya.',
        ], [
            'nama' => 'nama kelas',
            'tingkat' => 'tingkat',
            'jurusan' => 'jurusan',
            'wali_kelas_id' => 'wali kelas',
        ]);
    }

    private function tahunAktif(Request $request): TahunAjaran
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        return $tahun;
    }
}
