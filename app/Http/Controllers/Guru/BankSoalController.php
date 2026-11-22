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

        // Isi bank dan hitungan segel dibungkus fungsi, supaya permintaan
        // detail satu soal tidak ikut menghitung ulang seluruh bank.
        return Inertia::render('Guru/AmbilDariBank', [
            'paket' => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'tingkat' => $paket->tingkat,
                'jumlah_soal' => $paket->soal()->count(),
                // Untuk "Paket jadi 5 dari 30" di bilah bawah.
                'target' => $paket->jumlah_soal_ditulis,
                // Soal bertipe yang tidak dicentang operator tidak ditawarkan.
                'jenis_soal_boleh' => $paket->jenis_soal_boleh,
            ],
            'asal' => function () use ($request, $paket) {
                // Soal yang teksnya sudah ada di paket ini diberi tanda, tetapi
                // tetap boleh diambil. PRD hanya memperingatkan soal kembar,
                // tidak melarang.
                $sudahAda = $paket->soal()->pluck('sidik_teks')->filter()->flip();

                return BankSoal::isi($request->user(), $paket)->map(fn (PaketUjian $asal) => [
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
                ])->all();
            },
            'tersegel' => fn () => BankSoal::jumlahTersegel($request->user(), $paket),
            // Kartu detail satu soal beserta kuncinya, permintaan pemilik
            // produk 11 Oktober 2026. Hanya dimuat saat diketuk, karena isi
            // bank di atas sengaja tanpa pilihan jawaban supaya ringan.
            'detail' => Inertia::optional(fn () => $this->detail(
                BankSoal::satu($request->user(), $paket, $request->integer('lihat')),
            )),
        ]);
    }

    // Bentuk yang sama dengan soal di tampilan baca saja paket, supaya satu
    // kartu DetailSoal.vue melayani keduanya. Layar guru pemilik soal, bukan
    // perangkat siswa, jadi kunci boleh ikut.
    private function detail(?Soal $soal): ?array
    {
        if ($soal === null) {
            return null;
        }

        return [
            'id' => $soal->id,
            'jenis' => $soal->jenis,
            'teks' => $soal->teks,
            'gambar' => GambarSoal::alamat($soal->gambar),
            'cerita' => $soal->stimulus === null ? null : [
                'teks' => $soal->stimulus->teks,
                'gambar' => GambarSoal::alamat($soal->stimulus->gambar),
            ],
            // Relasi pilihan tidak berurutan, nomor barisnya diacak sejak audit
            // 9 Oktober 2026.
            'pilihan' => $soal->pilihan->sortBy('urutan')->values()
                ->map(fn ($pilih) => ['teks' => $pilih->teks, 'gambar' => GambarSoal::alamat($pilih->gambar), 'benar' => $pilih->benar])
                ->all(),
        ];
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
        $dilewati = count(array_unique($isian['soal'])) - $jumlah;

        return redirect('/guru/paket/'.$paket->id)->with('berhasil', match (true) {
            $jumlah === 0 => 'Soal yang dipilih sudah ada di paket ini.',
            $dilewati === 0 => $jumlah.' soal diambil dari bank.',
            default => $jumlah.' soal diambil dari bank. '.$dilewati.' soal dilewati karena sudah ada.',
        });
    }
}
