<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\Soal;
use App\Support\BankSoal;
use App\Support\GambarSoal;
use App\Support\SoalDalamPaket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Mengambil soal sendiri dari paket lain ke paket yang sedang diisi, misalnya
// dari UAS kelas X tahun lalu. Aturan soal mana yang boleh diambil ada di
// BankSoal, bukan di sini.
class BankSoalController extends Controller
{
    use MemilikiPaket;

    public function lihat(Request $request, PaketUjian $paket): Response|RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        // Soal yang teksnya sudah ada di paket ini diberi tanda, tetapi tetap
        // boleh diambil. PRD hanya memperingatkan soal kembar, tidak melarang.
        $sudahAda = $paket->soal()->pluck('sidik_teks')->filter()->flip();

        return Inertia::render('Guru/AmbilDariBank', [
            'paket' => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'tingkat' => $paket->tingkat,
                'jumlah_soal' => $paket->soal()->count(),
            ],
            'asal' => BankSoal::isi($request->user(), $paket)->map(fn (PaketUjian $asal) => [
                'id' => $asal->id,
                'nama' => $asal->nama,
                'tingkat' => $asal->tingkat,
                'jenjang' => PaketUjian::namaTingkat($asal->tingkat),
                'tahun' => $asal->tahunAjaran->nama.' semester '.$asal->tahunAjaran->semester,
                'soal' => $asal->soal->map(fn (Soal $soal) => [
                    'id' => $soal->id,
                    'jenis' => $soal->jenis,
                    'teks' => $soal->teks,
                    'gambar' => GambarSoal::alamat($soal->gambar),
                    'cerita' => $soal->stimulus_id !== null,
                    'sudah_ada' => $soal->sidik_teks !== null && $sudahAda->has($soal->sidik_teks),
                ])->all(),
            ])->all(),
            'tersegel' => BankSoal::jumlahTersegel($request->user(), $paket),
        ]);
    }

    public function salin(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        $isian = $request->validate([
            'soal' => ['required', 'array', 'min:1'],
            'soal.*' => ['integer'],
        ], ['soal.required' => 'Pilih dulu soal yang mau diambil.']);

        $jumlah = SoalDalamPaket::salin($paket, $request->user(), $isian['soal']);

        return redirect('/guru/paket/'.$paket->id)
            ->with('berhasil', $jumlah.' soal diambil dari bank.');
    }
}
