<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\LinkPengawas;
use App\Support\NomorSesi;
use App\Support\SasaranMapel;
use App\Support\TampilanSekolah;
use App\Support\TutupSesi;
use App\Support\WewenangPengawas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Satu sesi berarti satu ruang pada satu waktu, bukan satu kelas. Karena itu
// paket ujian menempel di baris peserta, bukan di baris sesi, sehingga siswa
// DKV dan TKJ bisa duduk di ruang yang sama mengerjakan paket masing masing.
class SesiUjianController extends Controller
{
    // Sama dengan batas tombol Tambah sesi di layar Jadwalkan ujian.
    public const SESI_PALING_BANYAK = 4;

    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        // Ulangan harian dijadwalkan gurunya sendiri. Operator tetap melihat
        // ruangnya di Pengawasan pada hari itu.
        $sesi = $tahun
            ? SesiUjian::where('tahun_ajaran_id', $tahun->id)
                ->bukanUlangan()
                ->with('pengawas:id,nama')
                ->withCount('peserta')
                ->orderBy('jadwal_mulai')
                ->orderBy('ruangan')
                ->get()
            : collect();

        // Mapel tiap jadwal dari paket siswanya, satu query untuk semua jadwal.
        // Memuat peserta.paket.mapel akan membaca seluruh baris peserta.
        $mapel = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
            ->distinct()
            ->orderBy('mapel.nama')
            ->get(['peserta_ujian.sesi_id', 'mapel.nama'])
            ->groupBy('sesi_id');

        $nomorSesi = NomorSesi::untuk($sesi);

        // Layar mengelompokkan menurut hari, jadi urutannya wajib jadwal_mulai.
        $daftar = $sesi->map(fn (SesiUjian $satu) => [
            'id' => $satu->id,
            'ruangan' => $satu->ruangan,
            'nomor_sesi' => $nomorSesi[$satu->id],
            'pengawas' => $satu->pengawas?->nama,
            'hari' => $satu->jadwal_mulai->translatedFormat('l, j F Y'),
            'jam' => $satu->jadwal_mulai->format('H:i').' sampai '.$satu->jadwal_selesai->format('H:i'),
            'mapel' => $mapel->get($satu->id, collect())->pluck('nama')->all(),
            'status' => $satu->status,
            'waktu_habis' => TutupSesi::waktuHabis($satu),
            'jumlah_peserta' => $satu->peserta_count,
        ]);

        return Inertia::render('Operator/SesiUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'daftar' => $daftar,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tahun = $this->tahunAktif($request);

        $sesi = new SesiUjian([
            ...$this->periksa($request, $tahun),
            'tahun_ajaran_id' => $tahun->id,
        ]);
        $sesi->status = 'terjadwal';
        $sesi->nama = $this->namaSesi($request, $sesi);
        $sesi->save();

        return redirect('/operator/sesi/'.$sesi->id)
            ->with('berhasil', 'Sesi dibuat. Sekarang tempatkan pesertanya.');
    }

    // Jalur pendek: satu paket, satu ruang, satu jam, dan siswanya sudah
    // tertebak dari kelas tujuan yang dipilih gurunya. Sekolah berpikir per
    // ujian, bukan per sesi, jadi inilah pintu utamanya sejak 4 Oktober 2026.
    // Jalur lama tetap ada untuk ujian susulan dan ruang campuran.
    public function jadwalkan(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        $paket = $tahun
            ? PaketUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('status', 'terkunci')
                ->bukanUlangan()
                ->with(['mapel:id,nama,jurusan,agama', 'kelas.siswa' => fn ($q) => $q->orderByRaw('anggota_kelas.nomor_absen nulls last')])
                ->withCount('peserta')
                ->orderBy('nama')
                ->get()
                ->map(fn (PaketUjian $satu) => [
                    'id' => $satu->id,
                    'nama' => $satu->nama,
                    'mapel' => $satu->mapel->nama,
                    'jenis_ujian' => $satu->jenis_ujian,
                    'tingkat' => PaketUjian::namaTingkat($satu->tingkat),
                    'durasi_menit' => $satu->durasi_menit,
                    // Mapel jurusan dan agama hanya menawarkan siswa yang
                    // cocok, keputusan pemilik produk 13 November 2026.
                    'kelas' => $satu->kelas->map(fn (Kelas $kelas) => [
                        'id' => $kelas->id,
                        'nama' => $kelas->nama,
                        'siswa' => $kelas->siswa
                            ->filter(fn (Pengguna $siswa) => SasaranMapel::berlaku($satu->mapel, $siswa))
                            ->map(fn (Pengguna $siswa) => [
                                'id' => $siswa->id,
                                'nama' => $siswa->nama,
                                'nomor_absen' => $siswa->pivot->nomor_absen,
                            ])->values(),
                    ]),
                    // Siswa yang sudah dijadwalkan untuk paket ini tidak
                    // dicentang lagi, supaya kelas yang dibagi dua ruang tidak
                    // tergandakan.
                    'sudah_dijadwalkan' => PesertaUjian::where('paket_id', $satu->id)->pluck('siswa_id'),
                ])
            : collect();

        // Dari pengalihan sesudah Jadwalkan, untuk mapel berikutnya di ruang
        // yang sama. Isian yang bukan tanggal diabaikan.
        $mulai = (string) $request->query('mulai', '');

        return Inertia::render('Operator/JadwalkanUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'isianAwal' => [
                'ruangan' => mb_substr((string) $request->query('ruangan', ''), 0, 50),
                'mulai' => preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $mulai) === 1 ? $mulai : '',
            ],
            'paket' => $paket,
            'ruangan' => $tahun
                ? SesiUjian::where('tahun_ajaran_id', $tahun->id)->bukanUlangan()->distinct()->orderBy('ruangan')->pluck('ruangan')
                : collect(),
        ]);
    }

    public function simpanJadwal(Request $request): RedirectResponse
    {
        $tahun = $this->tahunAktif($request);

        $isian = $request->validate([
            'paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'ruangan' => ['required', 'string', 'max:50'],
            // Siswa satu paket boleh dibagi ke beberapa sesi di ruang yang sama,
            // keputusan pemilik produk 16 November 2026. Satu sesi tetap bentuk
            // yang paling sering.
            'sesi' => ['required', 'array', 'min:1', 'max:'.self::SESI_PALING_BANYAK],
            'sesi.*.jadwal_mulai' => ['required', 'date'],
            'sesi.*.siswa_id' => ['required', 'array', 'min:1'],
            'sesi.*.siswa_id.*' => [
                Rule::exists('pengguna', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('peran', Peran::Siswa->value),
            ],
        ], [
            'paket_id.required' => 'Pilih dulu paket ujiannya.',
            'paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'ruangan.required' => 'Tulis nama ruangannya.',
            'sesi.*.jadwal_mulai.required' => 'Isi tanggal dan jam mulainya.',
            'sesi.*.siswa_id.required' => 'Belum ada siswa di sesi ini.',
        ], [
            'paket_id' => 'paket ujian',
            'ruangan' => 'ruangan',
            'sesi.*.jadwal_mulai' => 'jadwal mulai',
            'sesi.*.siswa_id' => 'siswa',
        ]);

        $paket = PaketUjian::findOrFail($isian['paket_id']);
        $semuaSiswa = array_merge(...array_column($isian['sesi'], 'siswa_id'));

        if (count($semuaSiswa) !== count(array_unique($semuaSiswa))) {
            throw ValidationException::withMessages(['sesi' => 'Ada siswa yang masuk dua sesi. Satu siswa cukup satu sesi.']);
        }

        $susunan = [];

        foreach ($isian['sesi'] as $urut => $satu) {
            $mulai = Carbon::parse($satu['jadwal_mulai']);
            $selesai = $mulai->copy()->addMinutes($paket->durasi_menit);
            $sebelumnya = end($susunan);

            // Siswa sesi berikutnya duduk di kursi yang sama, jadi sesinya
            // tidak boleh mulai sebelum sesi sebelumnya selesai.
            if ($sebelumnya && $mulai->lt($sebelumnya['selesai'])) {
                throw ValidationException::withMessages([
                    'sesi.'.$urut.'.jadwal_mulai' => 'Sesi '.($urut + 1).' mulai sebelum sesi '.$urut.' selesai jam '.$sebelumnya['selesai']->format('H:i').'.',
                ]);
            }

            // Satu ruang hanya boleh punya satu sesi pada satu jam, karena
            // tokennya satu untuk seluruh ruangan. Jadi paket kedua di ruang dan
            // jam yang sama menumpang sesi yang sudah ada, bukan membuat sesi
            // kedua.
            $ada = SesiUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('ruangan', $isian['ruangan'])
                ->where('jadwal_mulai', $mulai)
                ->first();

            if ($ada && $ada->status !== 'terjadwal') {
                throw ValidationException::withMessages([
                    'ruangan' => 'Sesi di '.$isian['ruangan'].' jam '.$mulai->format('H:i').' sudah dibuka, jadi pesertanya tidak bisa ditambah dari sini.',
                ]);
            }

            if ($ada?->adalahUlangan()) {
                throw ValidationException::withMessages([
                    'ruangan' => 'Ruang dan jam itu dipakai ulangan harian. Pilih ruang atau jam lain.',
                ]);
            }

            $susunan[] = ['ada' => $ada, 'mulai' => $mulai, 'selesai' => $selesai, 'siswa_id' => $satu['siswa_id']];
        }

        // Semua sesi tersimpan atau tidak satu pun, supaya operator yang
        // membetulkan sesi kedua tidak menggandakan sesi pertama.
        [$jumlah, $sesi] = DB::transaction(function () use ($request, $isian, $paket, $tahun, $susunan) {
            $jumlah = 0;
            $dibuat = [];

            foreach ($susunan as $satu) {
                $sesi = $satu['ada'];

                if (! $sesi) {
                    $sesi = new SesiUjian([
                        'tahun_ajaran_id' => $tahun->id,
                        'ruangan' => $isian['ruangan'],
                        'jadwal_mulai' => $satu['mulai'],
                        // Jam selesai dari durasi paket. Mengunci paket sudah
                        // menolak paket tanpa durasi, jadi angkanya pasti ada.
                        'jadwal_selesai' => $satu['selesai'],
                    ]);
                    $sesi->status = 'terjadwal';
                    $sesi->nama = $this->namaSesi($request, $sesi, $paket->jenis_ujian);
                    $sesi->save();
                }

                $sudahAda = $sesi->peserta()->pluck('siswa_id')->all();
                $baru = array_values(array_diff($satu['siswa_id'], $sudahAda));

                foreach ($baru as $siswaId) {
                    $sesi->peserta()->create([
                        'siswa_id' => $siswaId,
                        'paket_id' => $paket->id,
                        'status' => 'belum_masuk',
                    ]);
                }

                $jumlah += count($baru);
                $dibuat[] = $sesi;
            }

            return [$jumlah, $dibuat];
        });

        // Kembali ke formulir yang sama, terisi ruangan dan jam sesudah mapel
        // tadi selesai ditambah jeda, jadi mapel berikutnya di ruang yang sama
        // tinggal memilih paket. Keputusan pemilik produk 16 November 2026,
        // supaya satu ruang sehari penuh tidak butuh formulir baru. Jedanya
        // sama dengan jamBerikutnya di resources/js/jadwal.js.
        $lanjut = end($susunan)['selesai']->copy()->addMinutes(30);

        return redirect('/operator/sesi/jadwalkan?'.http_build_query([
            'ruangan' => $isian['ruangan'],
            'mulai' => $lanjut->format('Y-m-d\TH:i'),
        ]))->with('berhasil', $jumlah.' siswa sudah dijadwalkan di '.$isian['ruangan']
            .(count($sesi) > 1 ? ' dalam '.count($sesi).' sesi' : '').'.');
    }

    // Nama jadwal tidak ditanyakan sejak 13 Oktober 2026, karena isinya sudah
    // ada di ruang dan jam. Ditulis ulang setiap ruang, jam, atau siswanya
    // berubah. Jenis ujian dari paket siswa pertama, kosong untuk jadwal
    // susulan yang belum diisi siswa.
    private function namaSesi(Request $request, SesiUjian $sesi, ?string $jenis = null): string
    {
        $jenis ??= $sesi->exists
            ? $sesi->peserta()
                ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
                ->value('paket_ujian.jenis_ujian')
            : null;

        $sebutan = TampilanSekolah::sebutan($request->user()->sekolah);

        return SesiUjian::susunNama($jenis ? ($sebutan[$jenis] ?? $jenis) : null, $sesi->ruangan, $sesi->jadwal_mulai);
    }

    public function lihat(Request $request, SesiUjian $sesi): Response
    {
        $this->pastikanBoleh($request, $sesi);

        $tahun = $sesi->tahun_ajaran_id;

        return Inertia::render('Operator/SesiRinci', [
            'sesi' => [
                'id' => $sesi->id,
                'nama' => $sesi->nama,
                'ruangan' => $sesi->ruangan,
                'jadwal_mulai' => $sesi->jadwal_mulai->format('Y-m-d\TH:i'),
                'jadwal_selesai' => $sesi->jadwal_selesai->format('Y-m-d\TH:i'),
                'status' => $sesi->status,
            ],
            // Bagian Peserta, hanya selama jadwalnya belum pernah dibuka.
            'bisaDiubah' => $sesi->status === 'terjadwal',
            // Formulir jadwal. Lebih longgar dari bagian Peserta, supaya jadwal
            // yang tertinggal sesudah paketnya dihapus bisa dipakai lagi.
            'jadwalBisaDiubah' => $this->alasanJadwalTerkunci($sesi) === null,
            // Tombol Hapus jadwal tidak disembunyikan, alasannya ditulis.
            'belumBisaHapus' => $this->alasanTidakBisaDihapus($sesi),
            'linkPengawas' => [
                'alamat' => $sesi->kunci_pengawas ? url(LinkPengawas::ruang($sesi->kunci_pengawas)) : null,
                'pemegang' => $sesi->pengawas?->nama,
                'bisa_dibuka' => $sesi->jadwal_mulai->copy()
                    ->subMinutes(WewenangPengawas::JEDA_SEBELUM_MULAI_MENIT)
                    ->translatedFormat('j F Y, H:i'),
                // Jam yang sama persis dengan pintu link di LinkController.
                // Dulu kartunya selalu menulis "bisa dibuka mulai" walaupun
                // jam itu sudah lewat, jadi linknya dikira belum aktif.
                'sudah_bisa_dibuka' => WewenangPengawas::dalamJamTugas($sesi),
                'berlaku_sampai' => WewenangPengawas::akhirTugas($sesi)->translatedFormat('j F Y, H:i'),
                'lewat' => now()->gt(WewenangPengawas::akhirTugas($sesi)),
            ],
            'kelompok' => $this->kelompokPeserta($sesi),
            'paket' => PaketUjian::where('tahun_ajaran_id', $tahun)
                ->where('status', 'terkunci')
                ->bukanUlangan()
                ->with(['mapel:id,nama,jurusan,agama', 'kelas:id'])
                ->orderBy('nama')
                ->get()
                ->map(fn (PaketUjian $paket) => [
                    'id' => $paket->id,
                    'nama' => $paket->nama,
                    'mapel' => $paket->mapel->nama,
                    // Siswa yang tidak cocok tidak ikut tercentang di layar.
                    // Peringatan, bukan larangan, sama dengan kelas tujuan.
                    'jurusan' => $paket->mapel->jurusan,
                    'agama' => $paket->mapel->agama,
                    // Kelas tujuan pilihan guru, untuk memperingatkan paket yang
                    // diberikan ke kelas lain. Hanya peringatan, karena ujian
                    // susulan dan kelas gabungan itu sah.
                    'kelas_ids' => $paket->kelas->pluck('id')->all(),
                ]),
            'kelas' => Kelas::where('tahun_ajaran_id', $tahun)
                ->with(['siswa' => fn ($q) => $q->orderByRaw('anggota_kelas.nomor_absen nulls last')])
                ->orderBy('tingkat')->orderBy('nama')
                ->get()
                ->map(fn (Kelas $kelas) => [
                    'id' => $kelas->id,
                    'nama' => $kelas->nama,
                    'siswa' => $kelas->siswa->map(fn (Pengguna $siswa) => [
                        'id' => $siswa->id,
                        'nama' => $siswa->nama,
                        'nomor_absen' => $siswa->pivot->nomor_absen,
                        'jurusan' => $siswa->jurusan,
                        'agama' => $siswa->agama,
                    ]),
                ]),
        ]);
    }

    // Jadwal yang sudah ditutup tanpa pernah dikerjakan siswa boleh diubah,
    // keputusan pemilik produk 5 Oktober 2026. Paket yang dihapus operator
    // meninggalkan jadwalnya, dan tanpa ini jadwal itu tidak bisa dipakai lagi.
    // Menyimpannya membukanya lagi sebagai jadwal baru.
    public function update(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $this->pastikanBoleh($request, $sesi);

        if ($alasan = $this->alasanJadwalTerkunci($sesi)) {
            return back()->with('pesan', $alasan);
        }

        $isian = $this->periksa($request, $sesi->tahunAjaran, $sesi);

        DB::transaction(function () use ($request, $sesi, $isian) {
            if ($sesi->status === 'ditutup') {
                // Pengawas membukanya lagi seperti jadwal baru, jadi daftar
                // hadir diisi ulang dan token baru terbit saat itu.
                $sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null]);

                // Tanda terlambat dari jadwal lama tidak boleh terbawa, kalau
                // tidak waktu siswa itu dipotong ke jam sesi yang baru. Izin
                // dari rumah juga, karena diberikan untuk tanggal yang lama.
                $sesi->peserta()->update(['sampai_jam_sesi' => false, 'dari_rumah' => false]);
            }

            $sesi->fill($isian);
            $sesi->nama = $this->namaSesi($request, $sesi);
            $sesi->save();
        });

        return back()->with('berhasil', 'Jadwal sudah diperbarui.');
    }

    // Jadwal boleh dihapus operator, keputusan pemilik produk 5 Oktober 2026.
    // Siswa yang belum masuk ikut keluar dari jadwal lewat ON DELETE CASCADE,
    // akunnya tetap ada. Tidak ada nilai yang ikut hilang, karena jadwal yang
    // sudah dikerjakan ditolak.
    public function destroy(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $this->pastikanBoleh($request, $sesi);

        if ($alasan = $this->alasanTidakBisaDihapus($sesi)) {
            return back()->with('pesan', $alasan);
        }

        $sesi->delete();

        return redirect('/operator/sesi')->with('berhasil', 'Jadwal sudah dihapus.');
    }

    // Penempatan massal. Panitia memilih kelas, paket, lalu mencentang siswa.
    // Satu ruang boleh berisi beberapa kelompok dengan paket berbeda beda.
    public function tambahPeserta(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $this->pastikanBoleh($request, $sesi);

        $isian = $request->validate([
            'paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => [
                Rule::exists('pengguna', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('peran', Peran::Siswa->value),
            ],
        ], [
            'paket_id.required' => 'Pilih dulu paket ujiannya.',
            'paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'siswa_id.required' => 'Centang dulu siswa yang mau ditempatkan.',
        ], [
            'paket_id' => 'paket ujian',
            'siswa_id' => 'siswa',
        ]);

        $sudahAda = $sesi->peserta()->pluck('siswa_id')->all();
        $baru = array_values(array_diff($isian['siswa_id'], $sudahAda));

        foreach ($baru as $siswaId) {
            $sesi->peserta()->create([
                'siswa_id' => $siswaId,
                'paket_id' => $isian['paket_id'],
                'status' => 'belum_masuk',
            ]);
        }

        $sesi->update(['nama' => $this->namaSesi($request, $sesi)]);

        $terlewat = count($isian['siswa_id']) - count($baru);

        $balik = back()->with('berhasil', count($baru).' peserta sudah ditempatkan.');

        return $terlewat === 0
            ? $balik
            : $balik->with('pesan', $terlewat.' siswa sudah terdaftar di sesi ini, jadi tidak ditambahkan lagi.');
    }

    public function hapusPeserta(Request $request, SesiUjian $sesi, PesertaUjian $peserta): RedirectResponse
    {
        $this->pastikanBoleh($request, $sesi);

        abort_unless($peserta->sesi_id === $sesi->id, 404);

        if ($peserta->status !== 'belum_masuk') {
            return back()->with('pesan', 'Siswa ini sudah mulai mengerjakan, jadi tidak bisa dikeluarkan.');
        }

        $peserta->delete();

        return back()->with('berhasil', 'Peserta sudah dikeluarkan dari sesi.');
    }

    private function kelompokPeserta(SesiUjian $sesi): array
    {
        return $sesi->peserta()
            ->with(['siswa:id,nama,identitas', 'paket:id,nama'])
            ->get()
            ->groupBy('paket_id')
            ->map(fn ($isi) => [
                'paket_id' => $isi->first()->paket_id,
                'paket' => $isi->first()->paket->nama,
                'peserta' => $isi->sortBy(fn (PesertaUjian $satu) => $satu->siswa->nama)
                    ->map(fn (PesertaUjian $satu) => [
                        'id' => $satu->id,
                        'nama' => $satu->siswa->nama,
                        'identitas' => $satu->siswa->identitas,
                        'status' => $satu->status,
                    ])->values(),
            ])
            ->values()
            ->all();
    }

    // Pengawas sengaja tidak ada di sini. Ia dipasang lewat link pengawas, dan
    // kalau ikut divalidasi, menyimpan jadwal akan mengosongkan pengawas yang
    // sudah membuka link itu.
    private function periksa(Request $request, TahunAjaran $tahun, ?SesiUjian $kecuali = null): array
    {
        $isian = $request->validate([
            'ruangan' => ['required', 'string', 'max:50'],
            'jadwal_mulai' => ['required', 'date'],
            'jadwal_selesai' => ['required', 'date', 'after:jadwal_mulai'],
        ], [
            'ruangan.required' => 'Tulis nama ruangannya.',
            'jadwal_selesai.after' => 'Jam selesai harus lebih lambat daripada jam mulai.',
        ], [
            'ruangan' => 'ruangan',
            'jadwal_mulai' => 'jadwal mulai',
            'jadwal_selesai' => 'jadwal selesai',
        ]);

        $bentrok = SesiUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('ruangan', $isian['ruangan'])
            ->where('jadwal_mulai', Carbon::parse($isian['jadwal_mulai']))
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali->id))
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'ruangan' => 'Ruangan itu sudah dipakai sesi lain pada jam yang sama.',
            ]);
        }

        return $isian;
    }

    private function tahunAktif(Request $request): TahunAjaran
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        return $tahun;
    }

    // Kalimat yang menjelaskan kenapa jadwalnya tidak bisa diubah, atau null.
    // Dulu penjaganya hanya di layar, jadi jadwal yang sudah dikerjakan siswa
    // bisa diubah lewat kiriman langsung.
    private function alasanJadwalTerkunci(SesiUjian $sesi): ?string
    {
        if ($this->sudahDikerjakan($sesi)) {
            return 'Jadwal ini sudah dikerjakan siswa, jadi tidak bisa diubah.';
        }

        // Tokennya sudah ditulis di papan tulis. Jadwal berjalan yang kosong
        // ditutup sendiri oleh ujian:tutup-sesi-lewat, dan sesudah itu bisa
        // diubah.
        if ($sesi->status === 'berjalan') {
            return 'Jadwal ini sedang berjalan. Ubah sesudah sesinya ditutup.';
        }

        return null;
    }

    // Pasangan alasanJadwalTerkunci untuk menghapus. Dipisah, bukan satu method
    // berparameter kata kerja, karena kalimatnya berbeda.
    private function alasanTidakBisaDihapus(SesiUjian $sesi): ?string
    {
        if ($this->sudahDikerjakan($sesi)) {
            return 'Jadwal ini sudah dikerjakan siswa, jadi tidak bisa dihapus.';
        }

        // Tokennya sudah ditulis di papan tulis, walaupun belum ada yang mulai.
        if ($sesi->status === 'berjalan') {
            return 'Jadwal ini sedang berjalan. Hapus sesudah sesinya ditutup.';
        }

        return null;
    }

    // Nilai siswa tercatat di jadwal itu, jadi tanggal dan ruangnya tidak
    // boleh berubah dan jadwalnya tidak boleh dihapus.
    private function sudahDikerjakan(SesiUjian $sesi): bool
    {
        return $sesi->peserta()->where('status', '!=', 'belum_masuk')->exists();
    }

    // Ruang ulangan harian milik gurunya. Operator menolongnya lewat
    // Pengawasan, bukan lewat formulir jadwal.
    private function pastikanBoleh(Request $request, SesiUjian $sesi): void
    {
        abort_unless(
            $sesi->tahunAjaran->sekolah_id === $request->user()->sekolah_id,
            404,
        );

        abort_if($sesi->adalahUlangan(), 404);
    }
}
