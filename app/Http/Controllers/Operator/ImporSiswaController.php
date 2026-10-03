<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Support\ImporSiswa;
use App\Support\TemplateSiswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Impor siswa seluruh sekolah lewat satu berkas Excel, sesuai PRD bagian 7.1.
// Tiga langkah: unggah, periksa, simpan. Tidak ada yang masuk database
// sebelum operator melihat hasil bacaannya.
class ImporSiswaController extends Controller
{
    public function template(Request $request): StreamedResponse
    {
        $lembar = TemplateSiswa::buat(collect(ImporSiswa::namaKelas($request->user()->sekolah_id)));

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            TemplateSiswa::NAMA_BERKAS,
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function formulir(Request $request): Response
    {
        return Inertia::render('Operator/ImporSiswa', [
            'adaTahunAjaran' => TahunAjaran::aktif($request->user()->sekolah_id) !== null,
        ]);
    }

    public function baca(Request $request): Response|RedirectResponse
    {
        if ($tolak = $this->tolakTanpaTahunAjaran($request)) {
            return $tolak;
        }

        $request->validate(
            ['berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048']],
            [
                'berkas.required' => 'Pilih dulu berkas templatenya.',
                'berkas.mimes' => 'Berkasnya harus Excel dengan akhiran xlsx.',
                'berkas.max' => 'Berkasnya paling besar 2 MB. Hapus lembar lain di dalamnya lalu unggah lagi.',
            ],
        );

        $hasil = ImporSiswa::periksa(
            ImporSiswa::baca($request->file('berkas')->getRealPath()),
            $request->user()->sekolah_id,
        );

        return Inertia::render('Operator/ImporSiswa', [
            'adaTahunAjaran' => true,
            'namaBerkas' => $request->file('berkas')->getClientOriginalName(),
            'hasil' => $hasil,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        if ($tolak = $this->tolakTanpaTahunAjaran($request)) {
            return $tolak;
        }

        $request->validate(
            ['siswa' => ['required', 'array', 'min:1'], 'siswa.*' => ['array']],
            ['siswa.required' => 'Tidak ada siswa yang bisa disimpan.'],
        );

        $sekolahId = $request->user()->sekolah_id;
        $hasil = ImporSiswa::periksa($request->input('siswa'), $sekolahId);

        if ($hasil['kesalahan']) {
            return redirect('/operator/siswa/impor')
                ->with('pesan', 'Masih ada '.count($hasil['kesalahan']).' kesalahan. Perbaiki berkasnya, lalu unggah ulang.');
        }

        // 500 akun berarti 500 kali mengunci kata sandi, bisa sampai dua menit.
        set_time_limit(0);

        $jumlah = ImporSiswa::simpan($hasil, $sekolahId);

        if ($jumlah === 0) {
            return redirect('/operator/siswa')->with('pesan', 'Semua siswa di berkas itu sudah terdaftar.');
        }

        return redirect('/operator/siswa')
            ->with('berhasil', $jumlah.' siswa sudah tersimpan. Kartu ujiannya bisa dicetak per kelas.');
    }

    // Kelas baru selalu dibuat di tahun ajaran aktif, jadi tanpa itu impor
    // tidak punya tempat menaruh siswanya.
    private function tolakTanpaTahunAjaran(Request $request): ?RedirectResponse
    {
        if (TahunAjaran::aktif($request->user()->sekolah_id)) {
            return null;
        }

        return redirect('/operator/siswa/impor')->with('pesan', 'Tetapkan tahun ajaran aktif dulu.');
    }
}
