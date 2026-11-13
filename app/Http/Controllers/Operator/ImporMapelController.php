<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\ImporMapel;
use App\Support\TemplateMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Mata pelajaran dari Excel, tiga langkah seperti impor guru: unggah,
// periksa, simpan.
class ImporMapelController extends Controller
{
    public function template(Request $request): StreamedResponse
    {
        $lembar = TemplateMapel::buat(ImporMapel::jurusan($request->user()->sekolah_id));

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            TemplateMapel::NAMA_BERKAS,
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function formulir(): Response
    {
        return Inertia::render('Operator/ImporMapel');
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

        // Nama berkas hanya ditulis kalau berkasnya lebih dari satu.
        $berkas = $request->file('berkas');
        $daftar = [];

        foreach ($berkas as $satu) {
            foreach (ImporMapel::baca($satu->getRealPath()) as $baris) {
                $daftar[] = [...$baris, 'berkas' => count($berkas) > 1 ? $satu->getClientOriginalName() : null];
            }
        }

        return Inertia::render('Operator/ImporMapel', [
            'namaBerkas' => implode(', ', array_map(fn ($satu) => $satu->getClientOriginalName(), $berkas)),
            'hasil' => ImporMapel::periksa($daftar, $request->user()->sekolah_id),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->validate(
            ['mapel' => ['required', 'array', 'min:1', 'max:300'], 'mapel.*' => ['array']],
            ['mapel.required' => 'Tidak ada mata pelajaran yang bisa disimpan.', 'mapel.max' => 'Paling banyak 300 mata pelajaran sekali simpan.'],
        );

        $sekolahId = $request->user()->sekolah_id;
        $hasil = ImporMapel::periksa($request->input('mapel'), $sekolahId);

        if ($hasil['kesalahan']) {
            return redirect('/operator/mapel/impor')
                ->with('pesan', 'Masih ada '.count($hasil['kesalahan']).' kesalahan. Perbaiki berkasnya, lalu unggah ulang.');
        }

        $jumlah = ImporMapel::simpan($hasil, $sekolahId);

        if ($jumlah === 0) {
            return redirect('/operator/mapel')->with('pesan', 'Semua mata pelajaran di berkas itu sudah terdaftar.');
        }

        return redirect('/operator/mapel')->with('berhasil', $jumlah.' mata pelajaran sudah tersimpan.');
    }
}
