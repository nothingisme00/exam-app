<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Support\BacaTemplateSoal;
use App\Support\GambarSoal;
use App\Support\SoalDalamPaket;
use App\Support\TemplateSoal;
use App\Support\ValidasiSoalImpor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Jalur kedua mengisi paket ujian, dan menurut PRD justru yang paling banyak
// dipakai. Guru mengisi template di rumah tanpa internet lalu mengunggahnya.
// Impor selalu tiga langkah yaitu unggah, periksa, simpan.
//
// Sejak soal tidak lagi lewat bank soal, hasil impor langsung masuk ke satu
// paket. Mata pelajarannya ikut paket, jadi tidak ditanyakan lagi.
class ImporSoalController extends Controller
{
    use MemilikiPaket;

    public function template(Request $request, string $jenis): StreamedResponse
    {
        abort_unless(in_array($jenis, ['pg', 'pgk', 'esai'], true), 404);

        $lembar = TemplateSoal::buat($jenis);

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            TemplateSoal::namaBerkas($jenis),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function formulir(Request $request, PaketUjian $paket): Response
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        return Inertia::render('Guru/UnggahTemplate', [
            'paket' => $this->keterangan($paket),
        ]);
    }

    // Langkah kedua. Hasil pembacaan ditampilkan sebagai soal yang sudah jadi,
    // bukan sebagai tabel, dan belum satu baris pun masuk database.
    public function baca(Request $request, PaketUjian $paket): Response|RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        // 10 MB sejak 12 Oktober 2026, karena gambar boleh ditempel langsung
        // di Excel. Dulu 2 MB, waktu gambar selalu diunggah terpisah.
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'gambar' => ['nullable', 'array'],
            'gambar.*' => GambarSoal::ATURAN,
        ], [
            'berkas.required' => 'Pilih dulu berkas templatenya.',
            'berkas.mimes' => 'Berkasnya harus Excel dengan akhiran xlsx.',
            'berkas.max' => 'Berkasnya paling besar 10 MB. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.',
            'berkas.uploaded' => 'Berkasnya terlalu besar untuk dikirim. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.',
            'gambar.*.image' => 'Ada berkas yang bukan gambar. Pakai JPG, PNG, atau WebP.',
            'gambar.*.max' => 'Ada gambar yang terlalu besar. Paling besar 4 MB.',
            'gambar.*.dimensions' => 'Ada gambar yang sisi terpanjangnya lebih dari 5000 piksel. Kecilkan dulu gambarnya.',
            'gambar.*.uploaded' => 'Ada gambar yang terlalu besar untuk dikirim. Potong atau kecilkan dulu gambarnya.',
        ], [
            'berkas' => 'berkas template',
            'gambar' => 'gambar',
        ]);

        $hasil = BacaTemplateSoal::jalankan(
            $request->file('berkas')->getRealPath(),
            $this->simpanGambar($request),
        );

        if ($hasil['jenis'] === null) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas ini bukan template soal. Unduh template dari halaman ini lalu isi lagi.',
            ]);
        }

        return Inertia::render('Guru/PratinjauImpor', [
            'paket' => $this->keterangan($paket),
            'jenis' => $hasil['jenis'],
            'namaBerkas' => $request->file('berkas')->getClientOriginalName(),
            'soal' => $hasil['soal'],
            'kesalahan' => $hasil['kesalahan'],
        ]);
    }

    // Langkah ketiga. Yang dikirim balik adalah hasil suntingan guru di layar
    // pratinjau, jadi seluruhnya diperiksa ulang di sini.
    public function simpan(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        $isian = $request->validate([
            'jenis' => ['required', Rule::in(['pg', 'pgk', 'esai'])],
            'soal' => ['required', 'array', 'min:1'],
        ], ['soal.required' => 'Tidak ada soal yang bisa disimpan.']);

        ValidasiSoalImpor::periksa($isian['jenis'], $request->input('soal'));

        // Baris yang kolom CERITA-nya sama persis jadi satu cerita. Satu
        // transaksi supaya cerita tidak tertinggal tanpa soal.
        //
        // Isiannya dipilih satu per satu, bukan diteruskan utuh, karena layar
        // periksa bisa mengirim apa saja. Bobot PG dan PGK dihitung saat paket
        // dikunci, jadi hanya skor esai yang dibaca.
        DB::transaction(function () use ($request, $paket, $isian) {
            $cerita = [];
            $esai = $isian['jenis'] === 'esai';

            foreach ($request->input('soal') as $satu) {
                $teks = trim((string) ($satu['cerita'] ?? ''));

                // Gambar cerita dari soal pertamanya. Soal cerita berikutnya
                // membawa gambar yang sama lewat SAMA.
                if ($teks !== '' && ! isset($cerita[$teks])) {
                    $cerita[$teks] = $paket->stimulus()->create([
                        'teks' => $teks,
                        'gambar' => $satu['gambar_cerita'] ?? null,
                    ])->id;
                }

                SoalDalamPaket::tulis($paket, $request->user(), [
                    'jenis' => $isian['jenis'],
                    'teks' => $satu['teks'],
                    'pilihan' => $esai ? [] : $satu['pilihan'],
                    'kunci' => $esai ? null : $satu['kunci'],
                    'bobot' => $esai ? (int) $satu['bobot'] : null,
                    'stimulus_id' => $cerita[$teks] ?? null,
                ], $satu['gambar'] ?? null);
            }
        });

        return redirect('/guru/paket/'.$paket->id)
            ->with('berhasil', count($isian['soal']).' soal sudah masuk paket.');
    }

    private function keterangan(PaketUjian $paket): array
    {
        return ['id' => $paket->id, 'nama' => $paket->nama, 'mapel' => $paket->mapel->nama];
    }

    // Gambar diproses lebih dulu supaya guru langsung melihatnya di pratinjau.
    // Cocokannya lewat nama berkas, tanpa memperhatikan huruf besar kecil.
    private function simpanGambar(Request $request): array
    {
        $hasil = [];

        foreach ($request->file('gambar', []) as $berkas) {
            $hasil[mb_strtolower($berkas->getClientOriginalName())] = GambarSoal::simpan($berkas);
        }

        return $hasil;
    }
}
