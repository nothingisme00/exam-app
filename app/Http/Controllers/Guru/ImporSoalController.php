<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Support\BacaTemplateSoal;
use App\Support\EksporSoal;
use App\Support\SegelPaket;
use App\Support\SoalDalamPaket;
use App\Support\TemplateSoal;
use App\Support\TipeSoal;
use App\Support\UrutanSoal;
use App\Support\ValidasiSoalImpor;
use Illuminate\Http\Exceptions\HttpResponseException;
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
        abort_unless(in_array($jenis, ['pg', 'pgk', 'kategori', 'esai'], true), 404);

        $lembar = TemplateSoal::buat($jenis);

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            TemplateSoal::namaBerkas($jenis),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // Kebalikan impor: soal paket diunduh dalam bentuk template, satu berkas
    // per jenis soal. Boleh untuk paket draf maupun yang sudah dikirim, asal
    // tidak disegel, karena mengunduh berarti membaca isinya.
    public function unduh(Request $request, PaketUjian $paket, string $jenis): StreamedResponse|RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if (SegelPaket::tersegel($paket)) {
            SegelPaket::catatPercobaan($request, $paket);

            return back()->with('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');
        }

        return EksporSoal::unduh($paket, $jenis);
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
    //
    // Sampai tiga berkas sekaligus sejak 12 Oktober 2026, karena templatenya
    // tiga: PG, PG kompleks, dan esai. Soalnya jadi satu daftar periksa, dan
    // tiap soal membawa jenisnya sendiri.
    public function baca(Request $request, PaketUjian $paket): Response|RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        // 10 MB per berkas sejak 12 Oktober 2026, karena gambar boleh ditempel
        // langsung di Excel. Dulu 2 MB, waktu gambar selalu diunggah terpisah.
        $request->validate([
            'berkas' => ['required', 'array', 'max:3'],
            'berkas.*' => ['file', 'mimes:xlsx', 'max:10240'],
        ], [
            'berkas.required' => 'Pilih dulu berkas templatenya.',
            'berkas.max' => 'Paling banyak 3 berkas sekali unggah.',
            'berkas.*.file' => 'Pilih dulu berkas templatenya.',
            'berkas.*.mimes' => 'Ada berkas yang bukan Excel. Pakai berkas berakhiran xlsx.',
            'berkas.*.max' => 'Ada berkas yang lebih dari 10 MB. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.',
            'berkas.*.uploaded' => 'Ada berkas yang terlalu besar untuk dikirim. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.',
        ], [
            'berkas' => 'berkas template',
        ]);

        $berkas = $request->file('berkas');
        $soal = [];
        $kesalahan = [];
        $bukanTemplate = [];

        // Nama berkas hanya ditulis kalau berkasnya lebih dari satu, karena
        // nomor baris dari dua berkas bisa sama.
        foreach ($berkas as $satu) {
            $nama = $satu->getClientOriginalName();
            $hasil = BacaTemplateSoal::jalankan($satu->getRealPath());
            $asal = ['berkas' => count($berkas) > 1 ? $nama : null];

            if ($hasil['jenis'] === null) {
                $bukanTemplate[] = $nama;

                continue;
            }

            if ($pesan = TipeSoal::pesanTolak($paket, [$hasil['jenis']])) {
                throw ValidationException::withMessages(['berkas' => 'Berkas '.$nama.' berisi '.TipeSoal::NAMA[$hasil['jenis']].'. '.$pesan]);
            }

            foreach ($hasil['soal'] as $isi) {
                $soal[] = [...$isi, ...$asal];
            }

            foreach ($hasil['kesalahan'] as $isi) {
                $kesalahan[] = [...$isi, ...$asal];
            }
        }

        if ($bukanTemplate !== []) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas '.implode(', ', $bukanTemplate).' bukan template soal. Unduh template dari halaman ini lalu isi lagi.',
            ]);
        }

        return Inertia::render('Guru/PratinjauImpor', [
            'paket' => $this->keterangan($paket),
            'namaBerkas' => implode(', ', array_map(fn ($satu) => $satu->getClientOriginalName(), $berkas)),
            'soal' => $soal,
            'kesalahan' => $kesalahan,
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
            // Tiga berkas, masing masing paling banyak 100 blok template.
            'soal' => ['required', 'array', 'min:1', 'max:300'],
            'soal.*.jenis' => ['required', Rule::in(['pg', 'pgk', 'kategori', 'esai'])],
        ], ['soal.required' => 'Tidak ada soal yang bisa disimpan.']);

        ValidasiSoalImpor::periksa($request->input('soal'));

        if ($pesan = TipeSoal::pesanTolak($paket, array_column($isian['soal'], 'jenis'))) {
            return redirect('/guru/paket/'.$paket->id)->with('pesan', $pesan.' Tidak ada soal yang masuk.');
        }

        // Baris yang kolom CERITA-nya sama persis jadi satu cerita. Satu
        // transaksi supaya cerita tidak tertinggal tanpa soal.
        //
        // Isiannya dipilih satu per satu, bukan diteruskan utuh, karena layar
        // periksa bisa mengirim apa saja. Bobot tidak dibaca sama sekali: bobot
        // PG dan PGK dihitung saat paket dikunci, dan tiap esai bernilai 10.
        //
        // Soal yang sudah ada di paket dilewati, misalnya berkas yang sama
        // diunggah dua kali, dan cerita yang sama dipakai ulang.
        //
        // Yang melebihi target operator dibatalkan utuh lalu kembali ke paket,
        // karena halaman periksa lahir dari kiriman berkas dan tidak bisa
        // dibuka lagi. Layar periksa sudah menahan Simpan lebih dulu.
        $baru = DB::transaction(function () use ($request, $paket) {
            $sebelum = $paket->soal()->count();
            $cerita = [];
            $baru = 0;

            foreach ($request->input('soal') as $satu) {
                $esai = $satu['jenis'] === 'esai';
                $teks = trim((string) ($satu['cerita'] ?? ''));

                // Gambar cerita dari soal pertamanya. Soal cerita berikutnya
                // membawa gambar yang sama lewat SAMA.
                if ($teks !== '' && ! isset($cerita[$teks])) {
                    $cerita[$teks] = SoalDalamPaket::ceritaDi($paket, $teks, $satu['gambar_cerita'] ?? null);
                }

                $soal = SoalDalamPaket::tulis($paket, $request->user(), [
                    'jenis' => $satu['jenis'],
                    'teks' => $satu['teks'],
                    'pilihan' => $esai ? [] : ($satu['pilihan'] ?? []),
                    // Namanya sudah lolos GambarSoal::sah di ValidasiSoalImpor.
                    'gambar_pilihan' => array_values((array) ($satu['gambar_pilihan'] ?? [])),
                    'kunci' => $esai ? null : $satu['kunci'],
                    'stimulus_id' => $cerita[$teks] ?? null,
                ], $satu['gambar'] ?? null, rapikan: false, lewatiKembar: true);

                $baru += (int) $soal->wasRecentlyCreated;
            }

            if ($pesan = SoalDalamPaket::pesanTarget($paket, $sebelum, $paket->soal()->count())) {
                throw new HttpResponseException(
                    redirect('/guru/paket/'.$paket->id)->with('pesan', $pesan.' Tidak ada soal yang masuk.'),
                );
            }

            UrutanSoal::rapikan($paket);

            return $baru;
        });

        $dilewati = count($isian['soal']) - $baru;

        return redirect('/guru/paket/'.$paket->id)->with('berhasil', match (true) {
            $baru === 0 => 'Semua soal di berkas itu sudah ada di paket ini.',
            $dilewati === 0 => $baru.' soal sudah masuk paket.',
            default => $baru.' soal sudah masuk paket. '.$dilewati.' soal dilewati karena sudah ada.',
        });
    }

    // Jumlah soal dan target untuk menahan Simpan di layar periksa.
    private function keterangan(PaketUjian $paket): array
    {
        return [
            'id' => $paket->id,
            'nama' => $paket->nama,
            'mapel' => $paket->mapel->nama,
            'jumlah_soal' => $paket->soal()->count(),
            'target' => $paket->jumlah_soal_ditulis,
            'jenis_soal_boleh' => TipeSoal::boleh($paket),
        ];
    }
}
