<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\ImporGuru;
use App\Support\ImporSiswa;
use App\Support\TemplateGuru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Akun guru dari Excel. Tiga langkah seperti impor siswa: unggah, periksa,
// simpan. Username dan kata sandinya dibaca operator di tabel akun guru.
class ImporGuruController extends Controller
{
    public function template(Request $request): StreamedResponse
    {
        $lembar = TemplateGuru::buat(collect(ImporSiswa::namaKelas($request->user()->sekolah_id)));

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            TemplateGuru::NAMA_BERKAS,
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function formulir(): Response
    {
        return Inertia::render('Operator/ImporGuru');
    }

    public function baca(Request $request): Response
    {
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

        // Sama dengan impor siswa: nama berkas hanya ditulis kalau berkasnya
        // lebih dari satu.
        $berkas = $request->file('berkas');
        $daftar = [];

        foreach ($berkas as $satu) {
            foreach (ImporGuru::baca($satu->getRealPath()) as $baris) {
                $daftar[] = [...$baris, 'berkas' => count($berkas) > 1 ? $satu->getClientOriginalName() : null];
            }
        }

        return Inertia::render('Operator/ImporGuru', [
            'namaBerkas' => implode(', ', array_map(fn ($satu) => $satu->getClientOriginalName(), $berkas)),
            'hasil' => ImporGuru::periksa($daftar, $request->user()->sekolah_id),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->validate(
            ['guru' => ['required', 'array', 'min:1', 'max:500'], 'guru.*' => ['array']],
            ['guru.required' => 'Tidak ada guru yang bisa disimpan.', 'guru.max' => 'Paling banyak 500 guru sekali simpan. Bagi berkasnya lalu unggah lagi.'],
        );

        $sekolahId = $request->user()->sekolah_id;
        $hasil = ImporGuru::periksa($request->input('guru'), $sekolahId);

        if ($hasil['kesalahan']) {
            return redirect('/operator/staf/impor')
                ->with('pesan', 'Masih ada '.count($hasil['kesalahan']).' kesalahan. Perbaiki berkasnya, lalu unggah ulang.');
        }

        set_time_limit(0);

        $jumlah = ImporGuru::simpan($hasil, $sekolahId);

        if ($jumlah['baru'] === 0 && $jumlah['wali'] === 0) {
            return redirect('/operator/staf')->with('pesan', 'Semua guru di berkas itu sudah terdaftar.');
        }

        $kabar = array_filter([
            $jumlah['baru'] ? $jumlah['baru'].' guru sudah tersimpan. Username dan kata sandinya ada di tabel akun guru.' : null,
            $jumlah['wali'] ? $jumlah['wali'].' wali kelas sudah diatur.' : null,
        ]);

        return redirect('/operator/staf')->with('berhasil', implode(' ', $kabar));
    }
}
