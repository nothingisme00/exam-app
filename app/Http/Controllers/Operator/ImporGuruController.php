<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\ImporGuru;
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
    public function template(): StreamedResponse
    {
        return response()->streamDownload(
            fn () => (new Xlsx(TemplateGuru::buat()))->save('php://output'),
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
            ['berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048']],
            [
                'berkas.required' => 'Pilih dulu berkas templatenya.',
                'berkas.mimes' => 'Berkasnya harus Excel dengan akhiran xlsx.',
                'berkas.max' => 'Berkasnya paling besar 2 MB. Hapus lembar lain di dalamnya lalu unggah lagi.',
            ],
        );

        return Inertia::render('Operator/ImporGuru', [
            'namaBerkas' => $request->file('berkas')->getClientOriginalName(),
            'hasil' => ImporGuru::periksa(
                ImporGuru::baca($request->file('berkas')->getRealPath()),
                $request->user()->sekolah_id,
            ),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->validate(
            ['guru' => ['required', 'array', 'min:1'], 'guru.*' => ['array']],
            ['guru.required' => 'Tidak ada guru yang bisa disimpan.'],
        );

        $sekolahId = $request->user()->sekolah_id;
        $hasil = ImporGuru::periksa($request->input('guru'), $sekolahId);

        if ($hasil['kesalahan']) {
            return redirect('/operator/staf/impor')
                ->with('pesan', 'Masih ada '.count($hasil['kesalahan']).' kesalahan. Perbaiki berkasnya, lalu unggah ulang.');
        }

        set_time_limit(0);

        $jumlah = ImporGuru::simpan($hasil, $sekolahId);

        if ($jumlah === 0) {
            return redirect('/operator/staf')->with('pesan', 'Semua guru di berkas itu sudah terdaftar.');
        }

        return redirect('/operator/staf')
            ->with('berhasil', $jumlah.' guru sudah tersimpan. Username dan kata sandinya ada di tabel akun guru.');
    }
}
