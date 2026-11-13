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
            ['berkas' => ['required', 'array', 'max:3'], 'berkas.*' => ['file', 'mimes:xlsx,xls', 'max:2048']],
            [
                'berkas.required' => 'Pilih dulu berkas templatenya.',
                'berkas.max' => 'Paling banyak 3 berkas sekali unggah.',
                'berkas.*.file' => 'Pilih dulu berkas templatenya.',
                'berkas.*.mimes' => 'Ada berkas yang bukan Excel. Pakai berkas berakhiran xlsx.',
                'berkas.*.max' => 'Ada berkas yang lebih dari 2 MB. Hapus lembar lain di dalamnya lalu unggah lagi.',
            ],
        );

        // Sampai tiga berkas sekaligus, misalnya satu per jenjang. Nama berkas
        // hanya ditulis kalau berkasnya lebih dari satu, karena nomor baris
        // dari dua berkas bisa sama.
        $berkas = $request->file('berkas');
        $daftar = [];

        foreach ($berkas as $satu) {
            foreach (ImporSiswa::baca($satu->getRealPath()) as $baris) {
                $daftar[] = [...$baris, 'berkas' => count($berkas) > 1 ? $satu->getClientOriginalName() : null];
            }
        }

        return Inertia::render('Operator/ImporSiswa', [
            'adaTahunAjaran' => true,
            'namaBerkas' => implode(', ', array_map(fn ($satu) => $satu->getClientOriginalName(), $berkas)),
            'hasil' => ImporSiswa::periksa($daftar, $request->user()->sekolah_id),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        if ($tolak = $this->tolakTanpaTahunAjaran($request)) {
            return $tolak;
        }

        $request->validate(
            // Batasnya karena menyimpan memakai set_time_limit(0).
            ['siswa' => ['required', 'array', 'min:1', 'max:3000'], 'siswa.*' => ['array']],
            ['siswa.required' => 'Tidak ada siswa yang bisa disimpan.', 'siswa.max' => 'Paling banyak 3000 siswa sekali simpan. Bagi berkasnya lalu unggah lagi.'],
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

        if ($jumlah['baru'] === 0 && $jumlah['dilengkapi'] === 0) {
            return redirect('/operator/siswa')->with('pesan', 'Semua siswa di berkas itu sudah terdaftar.');
        }

        $kabar = array_filter([
            $jumlah['baru'] ? $jumlah['baru'].' siswa sudah tersimpan. Kartu ujiannya bisa dicetak per kelas.' : null,
            $jumlah['dilengkapi'] ? $jumlah['dilengkapi'].' siswa dilengkapi agama atau jurusannya.' : null,
        ]);

        return redirect('/operator/siswa')->with('berhasil', implode(' ', $kabar));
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
