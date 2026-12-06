<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\PerbaikiKunciRequest;
use App\Http\Requests\Guru\SkorEsaiRequest;
use App\Models\Jawaban;
use App\Models\PaketUjian;
use App\Models\PesertaUjian;
use App\Models\PilihanSoal;
use App\Models\Soal;
use App\Support\AnalisisButir;
use App\Support\CatatanAudit;
use App\Support\GambarSoal;
use App\Support\KoreksiEsai;
use App\Support\PaketSoalUntukPerangkat;
use App\Support\PenilaiOtomatis;
use App\Support\RekapNilaiExcel;
use App\Support\SegelPaket;
use App\Support\TampilanSekolah;
use App\Support\UrutanSoal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilController extends Controller
{
    use MemilikiPaket;

    public function index(Request $request): Response
    {
        $paket = PaketUjian::where('dibuat_oleh', $request->user()->id)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->with('mapel:id,nama')
            ->withCount([
                'peserta',
                'peserta as sudah_mengumpulkan' => fn ($isi) => $isi->where('status', 'dikumpulkan'),
                'peserta as sudah_dirilis' => fn ($isi) => $isi->where('dirilis', true),
                'soal as jumlah_esai' => fn ($isi) => $isi->where('jenis', 'esai'),
            ])
            ->orderByDesc('id')
            ->get();

        $tersegel = SegelPaket::tersegelBanyak($paket);

        return Inertia::render('Guru/Hasil', [
            'paket' => $paket->map(function (PaketUjian $satu) use ($tersegel) {
                $esaiBelum = $this->esaiBelumDikoreksi($satu);
                // Semua paket, bukan hanya yang berisi esai. Dulu paket pilihan
                // ganda saja memamerkan tombol Rilis yang pasti ditolak.
                $belumSelesai = KoreksiEsai::alasanBelumBisa($satu);
                // Semua yang mengumpulkan sudah dirilis. Dulu cukup satu, jadi
                // tombol Rilis hilang dan siswa susulan yang mengumpulkan
                // sesudahnya tidak pernah bisa dirilis.
                $dirilis = $satu->sudah_mengumpulkan > 0 && $satu->sudah_dirilis >= $satu->sudah_mengumpulkan;
                $tersegelIni = $tersegel->get($satu->id, false);

                return [
                    'id' => $satu->id,
                    'nama' => $satu->nama,
                    'mapel' => $satu->mapel->nama,
                    'jenis_ujian' => $satu->jenis_ujian,
                    'jumlah_peserta' => $satu->peserta_count,
                    'sudah_mengumpulkan' => $satu->sudah_mengumpulkan,
                    'esai_belum_dikoreksi' => $esaiBelum,
                    'jumlah_esai' => $satu->jumlah_esai,
                    'jawaban_dibuang' => $satu->jawaban_dibuang_pada !== null,
                    'belum_selesai' => $belumSelesai,
                    'dirilis' => $dirilis,
                    // Analisis butir hanya dibaca untuk paket yang memang
                    // tinggal dirilis, karena ia membaca semua jawaban mentah.
                    'rilis' => ! $tersegelIni && $belumSelesai === null && $esaiBelum === 0
                        && $satu->sudah_mengumpulkan > 0 && ! $dirilis
                        ? $this->infoRilis($satu)
                        : null,
                    // Rekap dan rilis disembunyikan sampai ujiannya mulai.
                    'tersegel' => $tersegelIni,
                ];
            }),
        ]);
    }

    // Satu sumber untuk tombol Rilis di daftar Hasil, Rekap, dan layar selesai
    // Koreksi esai, dengan penjaga yang sama dengan rilis. Null berarti belum
    // bisa atau tidak ada lagi yang perlu dirilis. Segel diperiksa pemanggil.
    // Soal yang mungkin salah kunci ikut dihitung, karena dulu peringatannya
    // hanya ada di tab Analisis soal dan guru bisa merilis tanpa melihatnya.
    private function infoRilis(PaketUjian $paket, ?array $butir = null): ?array
    {
        if (KoreksiEsai::alasanBelumBisa($paket) !== null || $this->esaiBelumDikoreksi($paket) > 0) {
            return null;
        }

        $siswa = $paket->peserta()->where('status', 'dikumpulkan')->where('dirilis', false)->count();

        if ($siswa === 0) {
            return null;
        }

        // Sesudah jawaban mentah dibuang, analisis butir menganggap semua soal
        // tidak pernah dijawab benar, jadi tidak dibaca.
        $butir = $paket->jawaban_dibuang_pada === null ? $butir ?? AnalisisButir::hitung($paket) : [];

        return [
            'siswa' => $siswa,
            // Supaya konfirmasi Rilis tidak menjanjikan siswa melihat
            // nilainya kalau operator tidak mengizinkan.
            'tampilkan_nilai' => (bool) $paket->tampilkan_nilai,
            // Esai tidak punya kunci, jadi tidak ikut.
            'perlu_diperiksa' => collect($butir)
                ->where('perlu_diperiksa', true)
                ->where('jenis', '!=', 'esai')
                ->count(),
        ];
    }

    // Pintu dari tombol Mulai koreksi di beranda dan Koreksi esai di daftar
    // Hasil, supaya guru tidak perlu tahu nomor soalnya. Dulu layar koreksi
    // tidak punya pintu sama sekali. Kalau semuanya sudah dinilai, mulai dari
    // esai pertama supaya skornya tetap bisa dilihat lagi dan diganti.
    public function mulaiKoreksi(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        if ($paket->jawaban_dibuang_pada !== null) {
            return redirect('/guru/hasil')->with('pesan', 'Jawaban mentah paket ini sudah dibuang, jadi tidak ada lagi yang bisa dikoreksi.');
        }

        if ($alasan = KoreksiEsai::alasanBelumBisa($paket)) {
            return redirect('/guru/hasil')->with('pesan', $alasan);
        }

        // Baris esai kosong dibuat lebih dulu, karena beranda bisa membuka
        // pintu ini tanpa melewati daftar Hasil.
        $this->esaiBelumDikoreksi($paket);
        $esai = collect($this->daftarEsai($paket));
        $tujuan = $esai->firstWhere('belum', '>', 0) ?? $esai->first();

        if ($tujuan === null) {
            return redirect('/guru/hasil')->with('pesan', 'Paket ini tidak punya soal esai.');
        }

        return redirect('/guru/hasil/'.$paket->id.'/koreksi/'.$tujuan['id']);
    }

    // Lembar jawaban satu siswa untuk sengketa nilai, keputusan pemilik produk
    // 11 Oktober 2026. Nama siswa tampil di sini, berbeda dengan koreksi per
    // soal, karena guru sedang menjawab protes siswa itu sendiri. Skor esai
    // diganti lewat simpanSkor yang sama, jadi batas skor, hitung ulang nilai,
    // dan jejak audit nilai yang sudah dirilis tetap satu pintu.
    public function lembar(Request $request, PaketUjian $paket, PesertaUjian $peserta): Response|RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);
        abort_unless($peserta->paket_id === $paket->id, 404);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        if ($paket->jawaban_dibuang_pada !== null) {
            return redirect('/guru/hasil/'.$paket->id.'/rekap')
                ->with('pesan', 'Jawaban ujian ini sudah dibuang. Nilainya tetap ada di rekap.');
        }

        // Siswa yang tidak menulis esai tetap perlu barisnya untuk diberi nol.
        $this->esaiBelumDikoreksi($paket);

        // Lewat soalDikerjakan, supaya soal pengacak yang tidak pernah
        // diterima siswa ini tidak tampil sebagai soal yang dia kosongkan.
        $peserta->setRelation('paket', $paket)->load('siswa:id,nama,identitas,nomor_induk');
        $soal = UrutanSoal::urutkan($peserta->soalDikerjakan()->with('pilihan')->orderBy('pivot_urutan')->get());
        $jawaban = $peserta->jawaban()->get()->keyBy('soal_id');

        // Pilihan diacak per siswa, jadi huruf yang diingat siswa berbeda
        // dengan urutan guru. Disusun ulang dari seed miliknya lewat pintu
        // yang sama dengan perangkat, supaya hurufnya pasti sama.
        $hurufSiswa = [];

        if ($peserta->seed_acak !== null) {
            foreach (PaketSoalUntukPerangkat::susun($peserta) as $satu) {
                foreach ($satu['pilihan'] as $urut => $pilih) {
                    $hurufSiswa[$pilih['id']] = chr(65 + $urut);
                }
            }
        }

        return Inertia::render('Guru/LembarJawaban', [
            'paket' => ['id' => $paket->id, 'nama' => $paket->nama],
            'peserta' => [
                'nama' => $peserta->siswa->nama,
                'nomor' => $peserta->siswa->nomor_induk ?? $peserta->siswa->identitas,
                'status' => $peserta->status,
                'nilai' => $peserta->nilai === null ? null : (float) $peserta->nilai,
                'dirilis' => $peserta->dirilis,
                // Tidak ditulis lagi di tabel rekap sejak 4 Desember 2026.
                'dikumpulkan_oleh' => $peserta->dikumpulkanOleh?->nama,
            ],
            'urutan' => $this->urutanLembar($paket, $peserta),
            // Lembarnya tetap bisa dibaca selama ujian berjalan, tapi isian
            // skor esai baru muncul sesudah ujiannya selesai.
            'belumBisaDinilai' => KoreksiEsai::alasanBelumBisa($paket),
            'soal' => $soal->map(function (Soal $satu) use ($jawaban, $hurufSiswa) {
                $milik = $jawaban->get($satu->id);
                $dipilih = array_map('intval', $milik?->pilihan_ids ?? []);

                return [
                    'id' => $satu->id,
                    'jenis' => $satu->jenis,
                    'teks' => $satu->teks,
                    'gambar' => GambarSoal::alamat($satu->gambar),
                    'bobot' => (float) $satu->pivot->bobot,
                    'jawaban_id' => $milik?->id,
                    'teks_jawaban' => $milik?->teks,
                    'skor' => $milik?->skor === null ? null : (float) $milik->skor,
                    // Layar guru pemilik paket, bukan perangkat siswa, jadi
                    // kunci boleh tampil. Relasi pilihan tidak berurutan.
                    'pilihan' => $satu->pilihan->sortBy('urutan')->values()
                        ->map(fn (PilihanSoal $pilih) => [
                            'teks' => $pilih->teks,
                            'gambar' => GambarSoal::alamat($pilih->gambar),
                            'benar' => $pilih->benar,
                            'dipilih' => in_array($pilih->id, $dipilih, true),
                            // Benar dan Salah tidak pernah diacak.
                            'huruf_siswa' => $satu->jenis === 'kategori' ? null : $hurufSiswa[$pilih->id] ?? null,
                        ])->all(),
                ];
            })->values()->all(),
        ]);
    }

    // Siswa sebelum dan sesudahnya, supaya guru tidak kembali ke rekap untuk
    // tiap siswa, permintaan pemilik produk 19 November 2026. Isi dan
    // urutannya sama dengan tombol Lihat jawaban di rekap: siswa yang pernah
    // masuk, urut nama tanpa peduli huruf besar.
    private function urutanLembar(PaketUjian $paket, PesertaUjian $peserta): array
    {
        $ids = $paket->peserta()
            ->where('peserta_ujian.status', '!=', 'belum_masuk')
            ->join('pengguna', 'pengguna.id', '=', 'peserta_ujian.siswa_id')
            ->orderByRaw('lower(pengguna.nama)')
            ->orderBy('peserta_ujian.id')
            ->pluck('peserta_ujian.id')
            ->all();
        $ke = array_search($peserta->id, $ids, true);

        return [
            'ke' => $ke === false ? null : $ke + 1,
            'jumlah' => count($ids),
            'sebelum' => $ke === false || $ke === 0 ? null : $ids[$ke - 1],
            'sesudah' => $ke === false ? null : $ids[$ke + 1] ?? null,
        ];
    }

    // Koreksi per soal, bukan per siswa. Guru membuka soal nomor lima lalu
    // melihat dua ratus jawaban berturut turut, lebih cepat dan hasilnya lebih
    // konsisten karena standar penilaiannya tidak bergeser di tengah jalan.
    public function koreksi(Request $request, PaketUjian $paket, Soal $soal): Response|RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);
        abort_unless($soal->jenis === 'esai' && $paket->soal()->whereKey($soal->id)->exists(), 404);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        if ($paket->jawaban_dibuang_pada !== null) {
            return redirect('/guru/hasil')->with('pesan', 'Jawaban mentah paket ini sudah dibuang, jadi tidak ada lagi yang bisa dikoreksi.');
        }

        if ($alasan = KoreksiEsai::alasanBelumBisa($paket)) {
            return redirect('/guru/hasil')->with('pesan', $alasan);
        }

        $jawaban = Jawaban::where('soal_id', $soal->id)
            ->whereIn('peserta_id', $paket->peserta()->select('id'))
            ->orderBy('id')
            ->get()
            ->values()
            ->map(fn (Jawaban $satu, int $nomor) => [
                'id' => $satu->id,
                // Nama siswa disembunyikan untuk mengurangi bias.
                'sebutan' => 'Peserta '.($nomor + 1),
                'teks' => $satu->teks,
                'skor' => $satu->skor === null ? null : (float) $satu->skor,
            ]);

        $daftarEsai = $this->daftarEsai($paket);

        return Inertia::render('Guru/KoreksiEsai', [
            'paket' => ['id' => $paket->id, 'nama' => $paket->nama],
            'soal' => [
                'id' => $soal->id,
                'teks' => $soal->teks,
                'bobot' => (float) $paket->soal()->whereKey($soal->id)->first()->pivot->bobot,
            ],
            'daftarEsai' => $daftarEsai,
            'jawaban' => $jawaban,
            // Hanya sesudah esai terakhir dinilai, supaya tiap skor di tengah
            // koreksi tidak ikut membaca analisis butir.
            'rilis' => collect($daftarEsai)->sum('belum') === 0 ? $this->infoRilis($paket) : null,
        ]);
    }

    public function simpanSkor(SkorEsaiRequest $request, PaketUjian $paket, Soal $soal): RedirectResponse
    {
        $isian = $request->validated();

        $jawaban = Jawaban::where('soal_id', $soal->id)
            ->whereIn('peserta_id', $paket->peserta()->select('id'))
            ->whereKey($isian['jawaban_id'])
            ->firstOrFail();

        $peserta = $jawaban->peserta;

        DB::transaction(function () use ($request, $jawaban, $peserta, $isian, $paket) {
            $jawaban->forceFill(['skor' => $isian['skor']])->save();

            PenilaiOtomatis::hitung($peserta);

            // Mengubah nilai yang sudah dirilis adalah satu dari empat hal
            // yang wajib tercatat permanen.
            if ($peserta->dirilis) {
                CatatanAudit::catat(
                    $request,
                    'ubah_nilai',
                    'peserta_ujian',
                    $peserta->id,
                    $paket->sekolah_id,
                    ['soal_id' => $jawaban->soal_id, 'skor_baru' => (float) $isian['skor']],
                );
            }
        });

        return back()->with('berhasil', 'Skor tersimpan.');
    }

    public function rilis(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        // Menunggu ujiannya selesai, termasuk ruang susulan, sama dengan cetak
        // daftar nilai, sejak 25 November 2026. Dulu paket tanpa esai bisa
        // dirilis selagi ruang susulan belum mulai.
        if (KoreksiEsai::alasanBelumBisa($paket)) {
            return back()->with('pesan', 'Nilai bisa dirilis sesudah ujiannya selesai, termasuk ruang susulan.');
        }

        if ($this->esaiBelumDikoreksi($paket) > 0) {
            return back()->with('pesan', 'Masih ada jawaban esai yang belum diberi skor. Selesaikan koreksinya dulu.');
        }

        // Hanya yang belum dirilis, misalnya siswa susulan atau siswa yang
        // dibuka kembali sesudah rilis pertama.
        $jumlah = $paket->peserta()->where('status', 'dikumpulkan')->where('dirilis', false)->update(['dirilis' => true]);

        return back()->with('berhasil', 'Nilai '.$jumlah.' siswa sudah dirilis.');
    }

    public function rekap(Request $request, PaketUjian $paket): Response|RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        $butir = AnalisisButir::hitung($paket);
        $rekap = AnalisisButir::rekap($paket);
        $selesai = collect($rekap)->whereNotNull('nilai');
        $esaiBelum = $this->esaiBelumDikoreksi($paket);

        return Inertia::render('Guru/RekapNilai', [
            'paket' => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'dirilis' => $paket->peserta()->where('dirilis', true)->exists(),
                // Judul pendek dan label jenis ujian, mengikuti kartu paket
                // beranda guru sejak 4 Desember 2026. Kelasnya di label sejak
                // 6 Desember 2026.
                'label' => $paket->labelJudul((TampilanSekolah::namaLengkap($paket->sekolah) + [PaketUjian::ULANGAN => 'Ulangan harian'])[$paket->jenis_ujian] ?? $paket->jenis_ujian),
                'judul' => $paket->judulMapel(),
                // Untuk kolom Salah, rumusnya sama dengan cetak daftar nilai.
                'jumlah_soal' => $paket->jumlah_soal_dikerjakan ?? $paket->soal()->count(),
            ],
            'rekap' => $rekap,
            'ringkasan' => [
                'peserta' => count($rekap),
                'sudah_dinilai' => $selesai->count(),
                'rata_rata' => $selesai->isEmpty() ? null : round($selesai->avg('nilai'), 2),
            ],
            'butir' => $butir,
            'pesertaCukup' => count($rekap) >= AnalisisButir::PESERTA_MINIMAL,
            'pesertaMinimal' => AnalisisButir::PESERTA_MINIMAL,
            'jumlahPerluDiperiksa' => collect($butir)->where('perlu_diperiksa', true)->count(),
            'esaiBelumDikoreksi' => $esaiBelum,
            'belumBisaCetak' => $this->alasanBelumBisaCetak($paket, $esaiBelum),
            'rilis' => $this->infoRilis($paket, $butir),
            // Analisis butir soal dan kolom jumlah benar dihitung dari jawaban
            // mentah, jadi keduanya tidak tersedia lagi sesudah dibuang. Nilai
            // dan skor tetap terbaca karena tersimpan di peserta_ujian.
            'jawabanDibuang' => $paket->jawaban_dibuang_pada !== null,
        ]);
    }

    // Kunci yang salah ketik ditemukan lewat daya beda negatif. Memperbaikinya
    // berarti menghitung ulang nilai seluruh peserta sekaligus, dan itu
    // dicatat permanen di jejak audit.
    public function perbaikiKunci(PerbaikiKunciRequest $request, PaketUjian $paket): RedirectResponse
    {
        $isian = $request->validated();

        $soal = $paket->soal()->whereKey($isian['soal_id'])->firstOrFail();

        abort_if($soal->jenis === 'esai', 404);

        // Sama dengan ubahSoal. Baris pilihan diubah langsung, jadi soal yang
        // dipakai paket lain ikut mengubah kunci paket itu tanpa nilainya
        // dihitung ulang.
        if ($soal->paketUjian()->count() > 1) {
            return back()->with('pesan', 'Soal ini dipakai paket lain, jadi kuncinya tidak bisa diperbaiki dari sini.');
        }

        $kunci = $soal->pilihan()->whereIn('id', $isian['pilihan_id'])->pluck('id')->all();

        // Pilihan dari soal lain dulu membuat semua pilihan soal ini salah,
        // jadi seluruh siswa mendapat nol di soal itu.
        if ($kunci === []) {
            return back()->with('pesan', 'Pilih jawaban benar dari soal ini. Muat ulang halaman lalu coba lagi.');
        }

        // Sama dengan saat menulis soal, keputusan pemilik produk 12 Oktober
        // 2026. Dua kunci memberi nilai penuh kepada dua jawaban berbeda.
        if ($soal->jenis === 'kategori' && count($kunci) > 1) {
            return back()->with('pesan', 'Pilih Benar atau Salah saja.');
        }

        if ($soal->jenis === 'pg' && count($kunci) > 1) {
            return back()->with('pesan', 'Pilihan ganda biasa hanya boleh punya satu jawaban benar.');
        }

        DB::transaction(function () use ($request, $paket, $soal, $kunci) {
            $kunciLama = $soal->pilihan()->where('benar', true)->pluck('id')->all();

            $soal->pilihan()->update(['benar' => false]);
            $soal->pilihan()->whereIn('id', $kunci)->update(['benar' => true]);

            // Paketnya sama untuk semua peserta, jadi tidak dimuat ulang per
            // peserta.
            foreach ($paket->peserta()->where('status', 'dikumpulkan')->get() as $peserta) {
                PenilaiOtomatis::hitung($peserta->setRelation('paket', $paket));
            }

            CatatanAudit::catat(
                $request,
                'ubah_nilai',
                'paket_ujian',
                $paket->id,
                $paket->sekolah_id,
                [
                    'soal_id' => $soal->id,
                    'kunci_lama' => $kunciLama,
                    'kunci_baru' => $kunci,
                ],
            );
        });

        return back()->with(
            'berhasil',
            'Kunci sudah diperbaiki dan nilai seluruh peserta dihitung ulang.',
        );
    }

    public function unduh(Request $request, PaketUjian $paket): StreamedResponse|RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        $lembar = RekapNilaiExcel::buat($paket, AnalisisButir::rekap($paket));

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            RekapNilaiExcel::namaBerkas($paket),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // Daftar nilai kertas untuk wali kelas, keputusan pemilik produk 16 Oktober
    // 2026: satu kelas satu lembar, tanda tangan guru saja. Urut nama, karena
    // urutan nilai terbaca seperti peringkat.
    public function cetak(Request $request, PaketUjian $paket): View|RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($tolak = $this->tolakKalauTersegel($request, $paket)) {
            return $tolak;
        }

        if ($alasan = $this->alasanBelumBisaCetak($paket, $this->esaiBelumDikoreksi($paket))) {
            return redirect('/guru/hasil/'.$paket->id.'/rekap')->with('pesan', $alasan);
        }

        $rekap = collect(AnalisisButir::rekap($paket))
            ->sortBy([['kelas', 'asc'], ['nama', 'asc']]);

        $sekolah = $request->user()->sekolah;
        $tahun = $paket->tahunAjaran;

        return view('laporan-nilai', [
            'sekolah' => $sekolah->nama,
            'simulasi' => $sekolah->adalahLatihan(),
            'logo' => TampilanSekolah::merek($sekolah)['logo'],
            'paket' => $paket,
            'jenis' => TampilanSekolah::sebutan($sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian,
            'tahunAjaran' => 'Semester '.($tahun->semester === 1 ? 'Ganjil' : 'Genap').' · Tahun Pelajaran '.$tahun->nama,
            'guru' => $request->user()->nama,
            'jumlahSoal' => $paket->jumlah_soal_dikerjakan ?? $paket->soal()->count(),
            // Jumlah benar dihitung dari jawaban mentah, jadi kolomnya hilang
            // sesudah dibuang. Nilainya tetap ada di peserta_ujian.
            'adaBenar' => $paket->jawaban_dibuang_pada === null,
            'kelas' => $rekap->groupBy('kelas'),
            'jumlah' => $rekap->count(),
        ]);
    }

    // Lembar yang beredar tidak boleh berisi nilai yang masih bisa berubah.
    // Paket tanpa esai juga menunggu ujiannya selesai, karena siswa yang
    // masih mengerjakan atau ruang susulan belum punya nilai.
    private function alasanBelumBisaCetak(PaketUjian $paket, int $esaiBelum): ?string
    {
        if (KoreksiEsai::alasanBelumBisa($paket)) {
            return 'Laporan bisa dicetak sesudah ujiannya selesai.';
        }

        return $esaiBelum > 0 ? $esaiBelum.' jawaban esai belum dikoreksi.' : null;
    }

    // Analisis butir menampilkan semua soal beserta kuncinya, jadi layar Hasil
    // ikut disegel sampai ujiannya mulai, sama dengan layar paket. Dulu segel
    // tembus lewat sini tanpa tercatat, audit 9 Oktober 2026. Percobaannya
    // dicatat seperti di layar paket.
    // Dipakai juga authorize() Form Request skor esai dan perbaiki kunci.
    public static function tolakKalauTersegel(Request $request, PaketUjian $paket): ?RedirectResponse
    {
        if (! SegelPaket::tersegel($paket)) {
            return null;
        }

        SegelPaket::catatPercobaan($request, $paket);

        return redirect('/guru/hasil')->with('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');
    }

    private function daftarEsai(PaketUjian $paket): array
    {
        if ($paket->jawaban_dibuang_pada !== null) {
            return [];
        }

        return $paket->soal()->where('jenis', 'esai')->orderBy('pivot_urutan')->get()
            ->map(fn (Soal $satu) => [
                'id' => $satu->id,
                'teks' => $satu->teks,
                'belum' => Jawaban::where('soal_id', $satu->id)
                    ->whereIn('peserta_id', $paket->peserta()->select('id'))
                    ->whereNull('skor')
                    ->count(),
            ])
            ->all();
    }

    // Peserta yang mengumpulkan tanpa menulis apapun tetap perlu diberi nol
    // secara sadar oleh guru, jadi barisnya dibuatkan lebih dulu.
    //
    // Satu pernyataan untuk semua baris yang belum ada. Dulu satu query per
    // peserta per soal esai, jadi 500 peserta dengan 5 esai berarti 2.500
    // query setiap kali daftar Hasil dibuka, dikali jumlah paket guru itu.
    private function esaiBelumDikoreksi(PaketUjian $paket): int
    {
        // Jawaban mentahnya sudah dibuang, jadi tidak ada lagi yang perlu
        // dikoreksi. Tanpa penjaga ini baris esai kosong dibuat ulang tiap
        // daftar Hasil dibuka, dan pembuangannya jadi tidak ada gunanya.
        if ($paket->jawaban_dibuang_pada !== null) {
            return 0;
        }

        $idEsai = $paket->soal()->where('jenis', 'esai')->select('soal.id');
        $peserta = $paket->peserta()->where('status', 'dikumpulkan')->select('id');

        DB::table('jawaban')->insertOrIgnoreUsing(
            ['peserta_id', 'soal_id'],
            DB::query()
                ->fromSub($peserta, 'peserta')
                ->crossJoinSub($idEsai, 'esai')
                ->select('peserta.id', 'esai.id'),
        );

        return Jawaban::whereIn('soal_id', $idEsai)
            ->whereIn('peserta_id', $peserta)
            ->whereNull('skor')
            ->count();
    }
}
