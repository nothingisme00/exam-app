<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\Soal;
use App\Models\TahunAjaran;
use App\Support\BobotOtomatis;
use App\Support\BuangJawabanLama;
use App\Support\EksporSoal;
use App\Support\GambarSoal;
use App\Support\HapusPaket;
use App\Support\KunciPaket;
use App\Support\SegelPaket;
use App\Support\SetoranSoal;
use App\Support\UrutanSoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Panitia memeriksa lalu mengunci paket. Mengunci adalah titik tidak bisa
// kembali begitu ada satu siswa yang memakainya, karena mengubah isi paket di
// tengah ujian membuat nilai siswa nomor satu dan nomor tiga puluh tidak lagi
// sebanding.
class PaketUjianController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        $paket = $tahun
            ? PaketUjian::where('tahun_ajaran_id', $tahun->id)
                ->bukanUlangan()
                ->with(['mapel:id,nama', 'pembuat:id,nama', 'kelas:id,nama'])
                ->withCount(['soal', 'peserta'])
                ->orderByDesc('id')
                ->get()
            : collect();
        $tenggat = $tahun ? SetoranSoal::tenggat($tahun->id) : [];
        $ringkas = fn (PaketUjian $satu) => $this->ringkas($satu, $tenggat);

        return Inertia::render('Operator/PaketUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'menunggu' => $paket->where('status', 'diajukan')->map($ringkas)->values(),
            'lainnya' => $paket->where('status', '!=', 'diajukan')->map($ringkas)->values(),
        ]);
    }

    // Paket dibuat guru sejak 3 Oktober 2026. Operator mengatur durasi dan
    // jumlah soalnya di sini, kapan saja selama belum dikunci, termasuk
    // sebelum guru mengajukannya.
    public function update(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBoleh($request, $paket);

        if (! in_array($paket->status, ['draf', 'diajukan'], true)) {
            return back()->with('pesan', 'Paket yang sudah dikunci tidak bisa diubah aturannya.');
        }

        $paket->update($request->validate($this->aturan($request), $this->pesanAturan()));

        return back()->with('berhasil', 'Tersimpan.');
    }

    public function lihat(Request $request, PaketUjian $paket): Response
    {
        $this->pastikanBoleh($request, $paket);

        $tersegel = SegelPaket::tersegel($paket);

        if ($tersegel) {
            SegelPaket::catatPercobaan($request, $paket);
        }

        $isi = $tersegel ? collect() : UrutanSoal::urutkan($paket->soal()->with(['pilihan', 'stimulus:id,teks,gambar'])->orderBy('pivot_urutan')->get());

        return Inertia::render('Operator/PeriksaPaket', [
            'paket' => [
                ...$this->ringkas(
                    $paket->loadCount(['soal', 'peserta'])->load(['mapel:id,nama', 'pembuat:id,nama', 'kelas:id,nama']),
                    SetoranSoal::tenggat($paket->tahun_ajaran_id),
                ),
                'durasi_menit' => $paket->durasi_menit,
                'jumlah_kelas' => $paket->kelas->count(),
                'acak_soal' => $paket->acak_soal,
                'tampilkan_nilai' => $paket->tampilkan_nilai,
                'jumlah_soal_ditulis' => $paket->jumlah_soal_ditulis,
                'jumlah_soal_dikerjakan' => $paket->jumlah_soal_dikerjakan,
            ],
            'jenisUjian' => PaketUjian::JENIS_UJIAN,
            // Alasan paket belum bisa dikunci, supaya operator tahu sebelum
            // menekan tombolnya.
            'belumBisaDikunci' => $paket->status === 'diajukan' ? self::alasanBelumBisaDikunci($paket) : null,
            // Alasan jawaban mentahnya belum bisa dibuang, supaya operator
            // tahu kenapa tombolnya mati. Pola yang sama dengan di atas.
            'belumBisaBuangJawaban' => BuangJawabanLama::alasanTolak($paket),
            // Alasan paketnya belum bisa dihapus. Dulu tombolnya hilang begitu
            // saja tanpa kalimat, dan operator tidak tahu kenapa.
            'belumBisaHapus' => HapusPaket::alasanTolakOperator($paket),
            'jawabanDibuangPada' => $paket->jawaban_dibuang_pada?->translatedFormat('j F Y'),
            'isiTersegel' => $tersegel,
            'unduhan' => $tersegel ? [] : EksporSoal::ringkas($isi),
            // Poin per tipe soal dan jumlah yang diterima tiap siswa. Hanya
            // angka, jadi tetap dikirim selama paket disegel.
            'penilaian' => BobotOtomatis::rincian($paket),
            // Bentuknya sama dengan IsiSoal.vue milik guru, supaya operator
            // membaca soal utuh beserta gambarnya dari komponen yang sama.
            // stimulus_id dipakai layar untuk menulis cerita sekali saja.
            'soal' => $tersegel ? [] : $isi
                ->map(fn (Soal $satu) => [
                    'id' => $satu->id,
                    'stimulus_id' => $satu->stimulus_id,
                    'bobot' => $satu->pivot->bobot,
                    'jenis' => $satu->jenis,
                    'teks' => $satu->teks,
                    'gambar' => GambarSoal::alamat($satu->gambar),
                    'cerita' => $satu->stimulus ? [
                        'teks' => $satu->stimulus->teks,
                        'gambar' => GambarSoal::alamat($satu->stimulus->gambar),
                    ] : null,
                    'pilihan' => $satu->pilihan->sortBy('urutan')->values()
                        ->map(fn ($pilih) => ['teks' => $pilih->teks, 'gambar' => GambarSoal::alamat($pilih->gambar), 'benar' => $pilih->benar]),
                ])->values(),
        ]);
    }

    // Unduh soal ke Excel berbentuk template, sama dengan milik guru.
    public function unduh(Request $request, PaketUjian $paket, string $jenis): StreamedResponse|RedirectResponse
    {
        $this->pastikanBoleh($request, $paket);

        if (SegelPaket::tersegel($paket)) {
            SegelPaket::catatPercobaan($request, $paket);

            return back()->with('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');
        }

        return EksporSoal::unduh($paket, $jenis);
    }

    public function kunci(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBoleh($request, $paket);

        if ($paket->status !== 'diajukan') {
            return back()->with('pesan', 'Hanya paket yang sudah diajukan guru yang bisa dikunci.');
        }

        if ($alasan = self::alasanBelumBisaDikunci($paket)) {
            return back()->with('pesan', $alasan);
        }

        KunciPaket::kunci($paket, $request->user());

        return back()->with('berhasil', 'Paket sudah dikunci dan siap dijadwalkan.');
    }

    // Jawaban mentah siswa dibuang sebulan sesudah ujian terakhir paket ini
    // selesai, dan operator boleh menekannya lebih awal. Nilai, skor, dan
    // rekap tidak ikut terbuang karena tersimpan di peserta_ujian.
    //
    // Yang hilang adalah analisis butir soal dan kolom jumlah benar di rekap,
    // konsekuensi yang dipilih sadar pemilik produk 4 Oktober 2026.
    public function buangJawaban(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBoleh($request, $paket);

        if ($alasan = BuangJawabanLama::alasanTolak($paket)) {
            return back()->with('pesan', $alasan);
        }

        $jumlah = BuangJawabanLama::buang($paket);

        return back()->with('berhasil', $jumlah.' jawaban dibuang. Nilai dan rekapnya tetap ada.');
    }

    // Operator boleh menghapus paket apapun sejak 5 Oktober 2026, termasuk yang
    // sudah diujikan. Peserta beserta nilainya ikut terhapus, lihat HapusPaket.
    public function destroy(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBoleh($request, $paket);

        if ($alasan = HapusPaket::alasanTolakOperator($paket)) {
            return back()->with('pesan', $alasan);
        }

        HapusPaket::hapus($paket);

        return redirect('/operator/paket')->with('berhasil', 'Paket dihapus.');
    }

    // Dikembalikan ke guru untuk diperbaiki. Paket yang sudah dipakai peserta
    // tidak boleh kembali dibuka, berapapun alasannya.
    public function kembalikan(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBoleh($request, $paket);

        if (! in_array($paket->status, ['diajukan', 'terkunci'], true)) {
            return back()->with('pesan', 'Paket ini memang masih bisa diubah gurunya.');
        }

        if ($paket->peserta()->exists()) {
            return back()->with('pesan', 'Paket ini sudah dipakai peserta ujian, jadi tidak bisa dibuka lagi.');
        }

        $isian = $request->validate([
            'catatan_panitia' => ['nullable', 'string', 'max:2000'],
        ], [], ['catatan_panitia' => 'catatan']);

        $paket->update([
            'status' => 'draf',
            'disetujui_oleh' => null,
            'dikunci_pada' => null,
            'catatan_panitia' => $isian['catatan_panitia'] ?? null,
            'dikembalikan_pada' => now(),
        ]);

        return back()->with('berhasil', 'Paket sudah dikembalikan ke guru untuk diperbaiki.');
    }

    // Ulangan harian dipegang gurunya dari awal sampai akhir, jadi tidak ada
    // pintu operator ke paketnya.
    private function pastikanBoleh(Request $request, PaketUjian $paket): void
    {
        $this->pastikanMilikSekolah($request, $paket);

        abort_if($paket->adalahUlangan(), 404);
    }

    // Paket buatan guru datang tanpa durasi, jadi itu diperiksa lebih dulu.
    // Jumlah dikerjakan yang kosong berarti semua soal, sama seperti di
    // BobotOtomatis.
    private static function alasanBelumBisaDikunci(PaketUjian $paket): ?string
    {
        if ($paket->durasi_menit === null) {
            return 'Atur durasi ujiannya dulu lewat Ubah aturan.';
        }

        return KunciPaket::alasanIsi($paket);
    }

    // Target soal ditulis boleh kosong. Kalau diisi, jumlah dikerjakan tidak
    // boleh melebihinya.
    private function aturan(Request $request): array
    {
        $dikerjakan = ['required', 'integer', 'min:1', 'max:300'];

        if (filled($request->input('jumlah_soal_ditulis'))) {
            $dikerjakan[] = 'lte:jumlah_soal_ditulis';
        }

        return [
            'nama' => ['required', 'string', 'max:150'],
            'jenis_ujian' => ['required', Rule::in(PaketUjian::JENIS_UJIAN)],
            'durasi_menit' => ['required', 'integer', 'between:5,480'],
            'jumlah_soal_ditulis' => ['nullable', 'integer', 'between:1,300'],
            'jumlah_soal_dikerjakan' => $dikerjakan,
            'acak_soal' => ['required', 'boolean'],
            'tampilkan_nilai' => ['required', 'boolean'],
        ];
    }

    private function pesanAturan(): array
    {
        return [
            'nama.required' => 'Beri nama paketnya.',
            'durasi_menit.required' => 'Isi durasi ujiannya.',
            'durasi_menit.between' => 'Durasi antara 5 sampai 480 menit.',
            'jumlah_soal_dikerjakan.required' => 'Isi berapa soal yang dikerjakan tiap siswa.',
            'jumlah_soal_dikerjakan.lte' => 'Tidak boleh lebih dari target soal ditulis guru.',
        ];
    }

    private function ringkas(PaketUjian $paket, array $tenggat): array
    {
        return [
            'id' => $paket->id,
            'nama' => $paket->nama,
            'mapel' => $paket->mapel->nama,
            'kelas' => $paket->kelas->pluck('nama')->implode(', '),
            'guru' => $paket->pembuat?->nama,
            'jenis_ujian' => $paket->jenis_ujian,
            'jenjang' => PaketUjian::namaTingkat($paket->tingkat),
            'status' => $paket->status,
            'jumlah_soal' => $paket->soal_count,
            'target' => $paket->jumlah_soal_ditulis,
            'jumlah_peserta' => $paket->peserta_count,
            'catatan_panitia' => $paket->catatan_panitia,
            'dikembalikan' => $paket->dikembalikan(),
            'terlambat' => SetoranSoal::terlambat($paket, $tenggat),
        ];
    }
}
