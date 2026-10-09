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
use App\Support\TampilanSekolah;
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
    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        $daftar = $tahun
            ? SesiUjian::where('tahun_ajaran_id', $tahun->id)
                ->with('pengawas:id,nama')
                ->withCount('peserta')
                ->orderBy('jadwal_mulai')
                ->get()
                ->map(fn (SesiUjian $sesi) => [
                    'id' => $sesi->id,
                    'nama' => $sesi->nama,
                    'ruangan' => $sesi->ruangan,
                    'pengawas' => $sesi->pengawas?->nama,
                    'mulai' => $sesi->jadwal_mulai->translatedFormat('j F Y, H:i'),
                    'selesai' => $sesi->jadwal_selesai->translatedFormat('H:i'),
                    'status' => $sesi->status,
                    'jumlah_peserta' => $sesi->peserta_count,
                ])
            : collect();

        return Inertia::render('Operator/SesiUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'daftar' => $daftar,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tahun = $this->tahunAktif($request);

        $sesi = SesiUjian::create([
            ...$this->periksa($request, $tahun),
            'tahun_ajaran_id' => $tahun->id,
            'status' => 'terjadwal',
        ]);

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
                ->with(['mapel:id,nama', 'kelas.siswa' => fn ($q) => $q->orderByRaw('anggota_kelas.nomor_absen nulls last')])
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
                    'kelas' => $satu->kelas->map(fn (Kelas $kelas) => [
                        'id' => $kelas->id,
                        'nama' => $kelas->nama,
                        'siswa' => $kelas->siswa->map(fn (Pengguna $siswa) => [
                            'id' => $siswa->id,
                            'nama' => $siswa->nama,
                            'nomor_absen' => $siswa->pivot->nomor_absen,
                        ]),
                    ]),
                    // Siswa yang sudah dijadwalkan untuk paket ini tidak
                    // dicentang lagi, supaya kelas yang dibagi dua ruang tidak
                    // tergandakan.
                    'sudah_dijadwalkan' => PesertaUjian::where('paket_id', $satu->id)->pluck('siswa_id'),
                ])
            : collect();

        return Inertia::render('Operator/JadwalkanUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'paket' => $paket,
            'ruangan' => $tahun
                ? SesiUjian::where('tahun_ajaran_id', $tahun->id)->distinct()->orderBy('ruangan')->pluck('ruangan')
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
                    ->where('status', 'terkunci'),
            ],
            'ruangan' => ['required', 'string', 'max:50'],
            'jadwal_mulai' => ['required', 'date'],
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => [
                Rule::exists('pengguna', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('peran', Peran::Siswa->value),
            ],
        ], [
            'paket_id.required' => 'Pilih dulu paket ujiannya.',
            'paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'ruangan.required' => 'Tulis nama ruangannya.',
            'jadwal_mulai.required' => 'Isi tanggal dan jam mulainya.',
            'siswa_id.required' => 'Centang dulu siswa yang mau ikut.',
        ], [
            'paket_id' => 'paket ujian',
            'ruangan' => 'ruangan',
            'jadwal_mulai' => 'jadwal mulai',
            'siswa_id' => 'siswa',
        ]);

        $paket = PaketUjian::findOrFail($isian['paket_id']);
        $mulai = Carbon::parse($isian['jadwal_mulai']);

        // Satu ruang hanya boleh punya satu sesi pada satu jam, karena tokennya
        // satu untuk seluruh ruangan. Jadi paket kedua di ruang dan jam yang
        // sama menumpang sesi yang sudah ada, bukan membuat sesi kedua.
        $sesi = SesiUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('ruangan', $isian['ruangan'])
            ->where('jadwal_mulai', $mulai)
            ->first();

        if ($sesi && $sesi->status !== 'terjadwal') {
            throw ValidationException::withMessages([
                'ruangan' => 'Sesi di ruang dan jam itu sudah dibuka, jadi pesertanya tidak bisa ditambah dari sini.',
            ]);
        }

        $jumlah = DB::transaction(function () use ($request, $isian, $paket, $tahun, $mulai, &$sesi) {
            $sesi ??= SesiUjian::create([
                'tahun_ajaran_id' => $tahun->id,
                'nama' => $this->namaSesi($request, $paket, $isian['ruangan']),
                'ruangan' => $isian['ruangan'],
                'jadwal_mulai' => $mulai,
                // Jam selesai dari durasi paket. Mengunci paket sudah menolak
                // paket tanpa durasi, jadi angkanya pasti ada.
                'jadwal_selesai' => $mulai->copy()->addMinutes($paket->durasi_menit),
                'status' => 'terjadwal',
            ]);

            $sudahAda = $sesi->peserta()->pluck('siswa_id')->all();
            $baru = array_values(array_diff($isian['siswa_id'], $sudahAda));

            foreach ($baru as $siswaId) {
                $sesi->peserta()->create([
                    'siswa_id' => $siswaId,
                    'paket_id' => $paket->id,
                    'status' => 'belum_masuk',
                ]);
            }

            return count($baru);
        });

        return redirect('/operator/sesi/'.$sesi->id)
            ->with('berhasil', $jumlah.' siswa sudah dijadwalkan di '.$sesi->ruangan.'.');
    }

    private function namaSesi(Request $request, PaketUjian $paket, string $ruangan): string
    {
        $sebutan = TampilanSekolah::sebutan($request->user()->sekolah);

        return ($sebutan[$paket->jenis_ujian] ?? $paket->jenis_ujian).' · '.$ruangan;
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
                'alamat' => $sesi->kunci_pengawas ? url('/pengawas/masuk/'.$sesi->kunci_pengawas) : null,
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
                ->with(['mapel:id,nama', 'kelas:id'])
                ->orderBy('nama')
                ->get()
                ->map(fn (PaketUjian $paket) => [
                    'id' => $paket->id,
                    'nama' => $paket->nama,
                    'mapel' => $paket->mapel->nama,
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

        DB::transaction(function () use ($sesi, $isian) {
            if ($sesi->status === 'ditutup') {
                // Pengawas membukanya lagi seperti jadwal baru, jadi daftar
                // hadir diisi ulang dan token baru terbit saat itu.
                $sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null]);

                // Tanda terlambat dari jadwal lama tidak boleh terbawa, kalau
                // tidak waktu siswa itu dipotong ke jam sesi yang baru. Izin
                // dari rumah juga, karena diberikan untuk tanggal yang lama.
                $sesi->peserta()->update(['sampai_jam_sesi' => false, 'dari_rumah' => false]);
            }

            $sesi->fill($isian)->save();
        });

        return back()->with('berhasil', 'Sesi sudah diperbarui.');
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
                    ->where('status', 'terkunci'),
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
            'nama' => ['required', 'string', 'max:100'],
            'ruangan' => ['required', 'string', 'max:50'],
            'jadwal_mulai' => ['required', 'date'],
            'jadwal_selesai' => ['required', 'date', 'after:jadwal_mulai'],
        ], [
            'nama.required' => 'Beri nama sesinya, contohnya UAS Ganjil Sesi 1 Ruang 3.',
            'ruangan.required' => 'Tulis nama ruangannya.',
            'jadwal_selesai.after' => 'Jam selesai harus lebih lambat daripada jam mulai.',
        ], [
            'nama' => 'nama sesi',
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

    private function pastikanBoleh(Request $request, SesiUjian $sesi): void
    {
        abort_unless(
            $sesi->tahunAjaran->sekolah_id === $request->user()->sekolah_id,
            404,
        );
    }
}
