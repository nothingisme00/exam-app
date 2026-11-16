<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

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

    // Wali kelas dipilih lagi dari layar sejak 28 Oktober 2026, karena rapor
    // wali kelas membacanya. Hanya guru aktif sekolah ini.
    private function periksa(Request $request, TahunAjaran $tahun, ?Kelas $kecuali = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas')->where('tahun_ajaran_id', $tahun->id)->ignore($kecuali),
            ],
            'tingkat' => ['required', 'integer', 'between:7,13'],
            'jurusan' => ['nullable', 'string', 'max:50'],
            'wali_kelas_id' => $this->aturanWali($request),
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

    // Wali kelas semua kelas dalam satu tabel, keputusan pemilik produk 16
    // November 2026. Dulu hanya bisa satu kelas sekali lewat Ubah kelas di
    // layar Siswa, dan sesudah impor guru operator harus membuka tiap kelas.
    public function wali(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        return Inertia::render('Operator/WaliKelas', [
            'adaTahunAjaran' => $tahun !== null,
            'kelas' => $tahun
                ? Kelas::where('tahun_ajaran_id', $tahun->id)
                    ->orderBy('tingkat')->orderBy('nama')
                    ->get(['id', 'nama', 'wali_kelas_id'])
                : [],
            'guru' => Pengguna::where('sekolah_id', $sekolahId)
                ->where('peran', Peran::Guru)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    public function simpanWali(Request $request): RedirectResponse
    {
        $tahun = $this->tahunAktif($request);

        // Kunci larik adalah nomor kelas, jadi diperiksa terpisah dari isinya.
        $isian = $request->validate(['wali' => ['required', 'array'], 'wali.*' => $this->aturanWali($request)]);
        $milik = Kelas::where('tahun_ajaran_id', $tahun->id)->whereIn('id', array_keys($isian['wali']))->pluck('id');

        if ($milik->count() !== count($isian['wali'])) {
            throw ValidationException::withMessages(['wali' => 'Ada kelas yang bukan kelas tahun ajaran ini. Muat ulang halamannya.']);
        }

        $berubah = DB::transaction(fn () => collect($isian['wali'])->sum(fn ($guru, $kelas) => Kelas::whereKey($kelas)
            ->where(fn ($baris) => $guru === null
                ? $baris->whereNotNull('wali_kelas_id')
                : $baris->whereNull('wali_kelas_id')->orWhere('wali_kelas_id', '!=', $guru))
            ->update(['wali_kelas_id' => $guru])));

        return back()->with('berhasil', $berubah ? $berubah.' wali kelas sudah diperbarui.' : 'Tidak ada yang berubah.');
    }

    // Hanya guru aktif sekolah ini. Dipakai formulir kelas dan tabel wali kelas.
    private function aturanWali(Request $request): array
    {
        return [
            'nullable', 'integer',
            Rule::exists('pengguna', 'id')
                ->where('sekolah_id', $request->user()->sekolah_id)
                ->where('peran', Peran::Guru->value)
                ->where('aktif', true),
        ];
    }

    private function tahunAktif(Request $request): TahunAjaran
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        return $tahun;
    }
}
