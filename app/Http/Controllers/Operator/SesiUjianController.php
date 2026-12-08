<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\BagiKelasRequest;
use App\Http\Requests\Operator\BatalkanUjianRequest;
use App\Http\Requests\Operator\JadwalkanRequest;
use App\Http\Requests\Operator\SesiRequest;
use App\Http\Requests\Operator\SusulanRequest;
use App\Http\Requests\Operator\TambahPesertaRequest;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\AbsenKelas;
use App\Support\BarisJadwal;
use App\Support\BukaRuang;
use App\Support\JadwalSiswa;
use App\Support\LinkPengawas;
use App\Support\SasaranMapel;
use App\Support\TampilanSekolah;
use App\Support\UrutKelas;
use App\Support\WewenangPengawas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Satu sesi berarti satu ruang pada satu waktu, bukan satu kelas. Karena itu
// paket ujian menempel di baris peserta, bukan di baris sesi, sehingga siswa
// DKV dan TKJ bisa duduk di ruang yang sama mengerjakan paket masing masing.
class SesiUjianController extends Controller
{
    // Satu butir kiriman Jadwalkan ujian berarti satu ruang pada satu jam, jadi
    // batasnya ruang dikali sesi. Layarnya paling banyak empat sesi.
    // Dipakai juga sebagai batas ujian di satu jadwal susulan, karena memilih
    // X, XI, dan XII sekaligus bisa lebih dari 20 ujian.
    public const JADWAL_PALING_BANYAK = 60;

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

        // Satu baris per ruang, disusun BarisJadwal yang juga dipakai beranda
        // Pengawasan operator sejak 2 Desember 2026.
        $daftar = BarisJadwal::untuk($sesi);

        $kunciBersama = $request->user()->sekolah->kunci_pengawas;

        return Inertia::render('Operator/SesiUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'daftar' => $daftar,
            // Hari yang sudah lewat mulai terlipat, dihitung dengan jam server
            // supaya tidak bergantung pada jam laptop operator.
            'hariIni' => today()->toDateString(),
            // Link pengawas bersama sama untuk semua hari, jadi tampil di sini
            // kapan saja. Dibuat dan diganti lewat /pengawas/link-bersama.
            'linkBersama' => $kunciBersama === null ? null : url(LinkPengawas::bersama($kunciBersama)),
            // Mode pengawas mati: link bersama dan penyaring Belum ada
            // pengawas tidak tampil, 27 November 2026.
            'pakaiPengawas' => $request->user()->sekolah->pakaiPengawas(),
        ]);
    }

    public function store(SesiRequest $request): RedirectResponse
    {
        $tahun = $request->tahun;
        $isian = $request->validated();
        $this->periksaRuang($tahun, $isian);

        $sesi = new SesiUjian([
            ...$isian,
            'tahun_ajaran_id' => $tahun->id,
        ]);
        $sesi->status = 'terjadwal';
        $sesi->nama = $this->namaSesi($request, $sesi);
        $sesi->save();

        return redirect('/operator/sesi/'.$sesi->id)
            ->with('berhasil', 'Sesi dibuat. Sekarang tempatkan pesertanya.');
    }

    // Jalur pendek: satu paket, jamnya, ruang tiap kelas, dan siswanya sudah
    // tertebak dari kelas tujuan yang dipilih gurunya. Sekolah berpikir per
    // ujian, bukan per sesi, jadi inilah pintu utamanya sejak 4 Oktober 2026.
    // Jalur lama tetap ada untuk ujian susulan dan ruang campuran.
    public function jadwalkan(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        // Siswa yang sudah dijadwalkan untuk ujian bermapel dan berjenis sama
        // di semester ini, sama dengan JadwalSiswa::sudahIkut. Satu query untuk
        // semua paket, dulu satu query per paket.
        $sudah = $tahun
            ? PesertaUjian::join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
                ->where('p.tahun_ajaran_id', $tahun->id)
                ->whereIn('p.jenis_ujian', PaketUjian::JENIS_UJIAN)
                ->distinct()
                ->toBase()
                ->get(['p.mapel_id', 'p.jenis_ujian', 'peserta_ujian.siswa_id'])
                ->groupBy(fn ($satu) => $satu->mapel_id.'|'.$satu->jenis_ujian)
            : collect();

        $paket = $tahun
            ? PaketUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('status', 'terkunci')
                ->bukanUlangan()
                ->with(['mapel:id,nama,jurusan,agama', 'kelas.siswa'])
                ->withCount('peserta')
                ->orderBy('nama')
                ->get()
                ->map(fn (PaketUjian $satu) => [
                    'id' => $satu->id,
                    'nama' => $satu->nama,
                    'mapel' => $satu->mapel->nama,
                    // Untuk tombol Umum, Jurusan, Agama di langkah Ujian.
                    'jurusan' => $satu->mapel->jurusan,
                    'agama' => $satu->mapel->agama,
                    'jenis_ujian' => $satu->jenis_ujian,
                    'tingkat' => PaketUjian::namaTingkat($satu->tingkat),
                    // Untuk tombol jenjang di langkah Ujian, diurutkan lewat
                    // angka karena tulisan romawi menaruh IX sebelum VII.
                    'tingkat_angka' => $satu->tingkat,
                    'durasi_menit' => $satu->durasi_menit,
                    // Mapel jurusan dan agama hanya menawarkan siswa yang
                    // cocok, keputusan pemilik produk 13 November 2026.
                    //
                    // Jumlah seisi kelas dan urut tiap siswa di daftarnya
                    // dipakai membagi satu kelas ke dua ruang menurut absen (27
                    // November 2026). Keduanya dihitung sebelum disaring, supaya
                    // siswa Kristen absen 25 tetap di ruang kedua bersama teman
                    // sekelasnya yang ujian Agama Islam di jam yang sama.
                    // Urutannya lewat AbsenKelas, sama dengan menu Siswa dan
                    // nomor di daftar hadir.
                    'kelas' => $satu->kelas->map(fn (Kelas $kelas) => [
                        'id' => $kelas->id,
                        'nama' => $kelas->nama,
                        'jumlah' => $kelas->siswa->count(),
                        'siswa' => AbsenKelas::urutkan($kelas->siswa)
                            ->map(fn (Pengguna $siswa, int $letak) => SasaranMapel::berlaku($satu->mapel, $siswa) ? [
                                'id' => $siswa->id,
                                'nama' => $siswa->nama,
                                'urut' => $letak + 1,
                            ] : null)
                            ->filter()
                            ->values(),
                    ]),
                    // Tidak dicentang lagi, supaya kelas yang dibagi dua ruang
                    // tidak tergandakan dan siswa tidak mengerjakan dua paket
                    // untuk ujian yang sama.
                    'sudah_dijadwalkan' => ($sudah->get($satu->mapel_id.'|'.$satu->jenis_ujian) ?? collect())->pluck('siswa_id')->values(),
                ])
            : collect();

        // Dari pengalihan sesudah Jadwalkan: jam untuk mapel berikutnya, dan jam
        // tadi untuk jenjang lain di jam yang sama. Ruangnya dari
        // ruangTerakhir, bukan alamat. Isian yang bukan tanggal diabaikan.
        $jam = function (string $kunci) use ($request) {
            $isi = (string) $request->query($kunci, '');

            return preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $isi) === 1 ? $isi : '';
        };

        return Inertia::render('Operator/JadwalkanUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'isianAwal' => [
                'mulai' => $jam('mulai'),
                'sebelumnya' => $jam('sebelumnya'),
            ],
            'paket' => $paket,
            // Dari tombol Jadwalkan di Periksa paket dan beranda, 3 Desember
            // 2026. Hanya paket yang memang ada di daftar.
            'paketAwal' => $paket->firstWhere('id', (int) $request->query('paket'))['id'] ?? null,
            'ruangan' => $tahun
                ? SesiUjian::where('tahun_ajaran_id', $tahun->id)->bukanUlangan()->distinct()->pluck('ruangan')->sort(UrutKelas::banding(...))->values()
                : collect(),
            // Ruang jenjang lain, keputusan pemilik produk 28 November 2026:
            // jadwal yang masih bisa ditumpangi, dan semua kelas tahun ini.
            'jadwalAda' => $tahun ? $this->jadwalAda($tahun) : collect(),
            // Ruang terakhir tiap siswa di UTS atau UAS mapel umum semester
            // ini, tanpa jadwal susulan, supaya kelas yang sudah diatur
            // ruangnya tidak diatur lagi untuk mapel berikutnya, keputusan
            // pemilik produk 28 November 2026. Satu baris per siswa lewat
            // DISTINCT ON. Disusun jadi ruang per kelas oleh susunanTerakhir
            // di resources/js/jadwal.js.
            'ruangTerakhir' => $tahun ? $this->ruangTerakhir($tahun) : (object) [],
            'kelasLain' => $tahun
                ? Kelas::where('tahun_ajaran_id', $tahun->id)->orderBy('tingkat')->orderBy('nama')->get(['id', 'nama', 'tingkat'])
                : collect(),
        ]);
    }

    // Satu formulir susulan, keputusan pemilik produk 3 Desember 2026. Dulu
    // ruang kosong dibuat dulu, lalu siswanya ditempatkan satu per satu di
    // rinci jadwal. Calonnya siswa sasaran paket yang belum ikut ujian itu,
    // aturan yang sama dengan JadwalSiswa::sudahIkut. Yang pernah dijadwalkan
    // berarti tidak datang dan langsung tercentang. Simpannya lewat
    // simpanSusulan, satu jadwal untuk semua ujiannya.
    public function susulan(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        // Satu query untuk semua paket, dikelompokkan per mapel dan jenis.
        $jadwal = $tahun
            ? PesertaUjian::join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
                ->join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
                ->where('p.tahun_ajaran_id', $tahun->id)
                ->whereIn('p.jenis_ujian', PaketUjian::JENIS_UJIAN)
                ->toBase()
                ->selectRaw("p.mapel_id || '|' || p.jenis_ujian as kunci, peserta_ujian.siswa_id")
                ->selectRaw("(peserta_ujian.status in ('mengerjakan', 'dikumpulkan') or s.status = 'berjalan'"
                    ." or (s.status = 'terjadwal' and s.jadwal_selesai > ?)) as ikut", [now()])
                ->get()
                ->groupBy('kunci')
            : collect();

        $paket = $tahun
            ? PaketUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('status', 'terkunci')
                ->bukanUlangan()
                ->with(['mapel:id,nama,jurusan,agama', 'kelas.siswa'])
                ->orderBy('nama')
                ->get()
                ->map(function (PaketUjian $satu) use ($jadwal) {
                    $isi = $jadwal->get($satu->mapel_id.'|'.$satu->jenis_ujian) ?? collect();
                    $ikut = $isi->where('ikut', true)->pluck('siswa_id')->flip();
                    $pernah = $isi->pluck('siswa_id')->flip();

                    $siswa = $satu->kelas
                        ->flatMap(fn (Kelas $kelas) => AbsenKelas::urutkan($kelas->siswa)
                            ->filter(fn (Pengguna $siswa) => SasaranMapel::berlaku($satu->mapel, $siswa) && ! $ikut->has($siswa->id))
                            ->map(fn (Pengguna $siswa) => [
                                'id' => $siswa->id,
                                'nama' => $siswa->nama,
                                'kelas' => $kelas->nama,
                                'tidak_datang' => $pernah->has($siswa->id),
                            ]))
                        ->unique('id')
                        ->values();

                    return [
                        'id' => $satu->id,
                        'nama' => $satu->nama,
                        // Untuk judul baris, sama dengan Jadwalkan ujian.
                        'mapel' => $satu->mapel->nama,
                        'jurusan' => $satu->mapel->jurusan,
                        'agama' => $satu->mapel->agama,
                        'jenis_ujian' => $satu->jenis_ujian,
                        'tingkat' => PaketUjian::namaTingkat($satu->tingkat),
                        'tingkat_angka' => $satu->tingkat,
                        'durasi_menit' => $satu->durasi_menit,
                        'tidak_datang' => $siswa->where('tidak_datang', true)->count(),
                        'siswa' => $siswa,
                    ];
                })
                ->filter(fn (array $satu) => $satu['siswa']->isNotEmpty())
                ->sortByDesc('tidak_datang')
                ->values()
            : collect();

        return Inertia::render('Operator/JadwalSusulan', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'paket' => $paket,
            'paketAwal' => $paket->firstWhere('id', (int) $request->query('paket'))['id'] ?? null,
            'ruangan' => $tahun
                ? SesiUjian::where('tahun_ajaran_id', $tahun->id)->bukanUlangan()->distinct()->pluck('ruangan')->sort(UrutKelas::banding(...))->values()
                : collect(),
        ]);
    }

    // Hanya ujian mapel umum, dan hanya jam yang diikuti paling sedikit
    // seperempat kelas siswa itu, audit 29 November 2026. Jadwal susulan yang
    // berisi beberapa siswa dan ruang ujian agama atau jurusan bukan susunan
    // ruang kelasnya. Dulu dua siswa susulan membuat kelasnya terbaca dibagi
    // dua ruang, dan siswa absen terakhir ditaruh di Ruang Susulan untuk mapel
    // berikutnya.
    private function ruangTerakhir(TahunAjaran $tahun): object
    {
        $ukuran = DB::table('anggota_kelas')
            ->join('kelas', 'kelas.id', '=', 'anggota_kelas.kelas_id')
            ->where('kelas.tahun_ajaran_id', $tahun->id)
            ->groupBy('anggota_kelas.kelas_id')
            ->select('anggota_kelas.kelas_id', DB::raw('count(*) as ukuran'));

        $jam = PesertaUjian::join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
            ->join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel as m', 'm.id', '=', 'p.mapel_id')
            ->join('anggota_kelas as ak', 'ak.siswa_id', '=', 'peserta_ujian.siswa_id')
            ->joinSub($ukuran, 'u', 'u.kelas_id', '=', 'ak.kelas_id')
            ->where('s.tahun_ajaran_id', $tahun->id)
            ->whereIn('p.jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->whereNull('m.agama')
            ->whereNull('m.jurusan')
            ->toBase()
            ->select([
                'peserta_ujian.siswa_id', 's.id as sesi_id', 's.ruangan', 's.jadwal_mulai', 'u.ukuran',
                DB::raw('count(*) over (partition by ak.kelas_id, s.jadwal_mulai) as sekelas'),
            ]);

        return (object) DB::query()->fromSub($jam, 'j')
            ->whereRaw('j.sekelas * 4 >= j.ukuran')
            ->select(DB::raw('distinct on (j.siswa_id) j.siswa_id, j.ruangan'))
            ->orderBy('j.siswa_id')
            ->orderByDesc('j.jadwal_mulai')
            ->orderByDesc('j.sesi_id')
            ->pluck('ruangan', 'siswa_id')
            ->all();
    }

    // Jadwal yang bisa ditumpangi ujian lain di Jadwalkan ujian: belum dibuka,
    // bukan ulangan harian, dan mulai hari ini ke depan. Mapelnya satu query
    // untuk semua jadwal, sama dengan daftar Jadwal ujian.
    private function jadwalAda(TahunAjaran $tahun): Collection
    {
        $sesi = UrutKelas::ruang(SesiUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('status', 'terjadwal')
            ->where('jadwal_mulai', '>=', today())
            ->bukanUlangan()
            ->withCount('peserta')
            ->get());

        $mapel = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
            ->distinct()
            ->orderBy('mapel.nama')
            ->toBase()
            ->get(['peserta_ujian.sesi_id', 'mapel.nama'])
            ->groupBy('sesi_id');

        // Kelas yang duduk di tiap jadwal beserta rentang absennya, supaya siswa
        // yang ujiannya lain di jam yang sama, misalnya Agama Kristen, ikut ruang
        // kelasnya lewat susunanDiJam di resources/js/jadwal.js. Keputusan
        // pemilik produk 1 Desember 2026. Absennya baris buku absen seisi
        // kelas, sama dengan urut siswa paket.
        $duduk = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->join('anggota_kelas', 'anggota_kelas.siswa_id', '=', 'peserta_ujian.siswa_id')
            ->join('kelas', 'kelas.id', '=', 'anggota_kelas.kelas_id')
            ->where('kelas.tahun_ajaran_id', $tahun->id)
            ->toBase()
            ->get(['peserta_ujian.sesi_id', 'kelas.id as kelas_id', 'peserta_ujian.siswa_id']);
        $absen = AbsenKelas::nomor($duduk->pluck('kelas_id'));
        $kelas = $duduk->groupBy('sesi_id')->map(fn (Collection $isi) => $isi
            ->groupBy('kelas_id')
            ->map(function (Collection $siswa, int $kelasId) use ($absen) {
                $baris = $siswa->map(fn ($satu) => $absen[$kelasId][$satu->siswa_id] ?? null)->filter();

                return ['id' => $kelasId, 'siswa' => $siswa->count(), 'dari' => $baris->min(), 'sampai' => $baris->max()];
            })
            ->sortBy('dari')
            ->values()
            ->all());

        return $sesi->map(fn (SesiUjian $satu) => [
            'ruangan' => $satu->ruangan,
            // Bentuknya sama dengan isian jam di layar.
            'mulai' => $satu->jadwal_mulai->format('Y-m-d\TH:i'),
            'siswa' => $satu->peserta_count,
            'mapel' => ($mapel->get($satu->id) ?? collect())->pluck('nama')->values()->all(),
            'kelas' => $kelas->get($satu->id) ?? [],
        ]);
    }

    public function simpanJadwal(JadwalkanRequest $request): RedirectResponse
    {
        $tahun = $request->tahun;
        $isian = $request->validated();

        $paket = PaketUjian::findOrFail($isian['paket_id']);
        $semuaSiswa = array_merge(...array_column($isian['sesi'], 'siswa_id'));

        // Untuk pesan siswa yang dilewati, misalnya PTS Matematika, karena
        // yang dihitung semua paket mapel dan jenis ujian itu. Dibaca hanya
        // kalau ada yang dilewati.
        $namaUjian = fn () => TampilanSekolah::sebutan($request->user()->sekolah)[$paket->jenis_ujian].' '.$paket->mapel->nama;

        if (count($semuaSiswa) !== count(array_unique($semuaSiswa))) {
            throw ValidationException::withMessages(['sesi' => 'Ada siswa yang masuk dua sesi. Satu siswa cukup satu sesi.']);
        }

        // Dua kelas yang digabung satu ruang tiba sebagai dua butir dengan ruang
        // dan jam sama. Siswanya digabung dulu, karena satu ruang pada satu jam
        // hanya boleh satu jadwal dan tabelnya menolak baris kedua.
        $susunan = [];

        foreach ($isian['sesi'] as $satu) {
            $mulai = Carbon::parse($satu['jadwal_mulai']);
            $kunci = $satu['ruangan'].'|'.$mulai->format('Y-m-d H:i');

            $susunan[$kunci] ??= [
                'ruangan' => $satu['ruangan'],
                'mulai' => $mulai,
                'selesai' => $mulai->copy()->addMinutes($paket->durasi_menit),
                'siswa_id' => [],
            ];
            $susunan[$kunci]['siswa_id'] = [...$susunan[$kunci]['siswa_id'], ...$satu['siswa_id']];
        }

        // Siswa yang sudah mengerjakan atau masih punya jadwal untuk ujian ini
        // dilewati, lewat paket manapun yang bermapel dan berjenis ujian sama
        // sejak 25 November 2026. Dulu Centang semua di layar ikut mencentang
        // mereka dan server menerimanya, jadi siswa yang sudah mengumpulkan
        // bisa mengerjakan lagi dan nilai terakhirnya menimpa nilai pertama di
        // rapor. Audit 21 November 2026.
        $sudah = JadwalSiswa::sudahIkut($paket);
        $dilewati = 0;

        foreach ($susunan as $kunci => $satu) {
            $sisa = array_values(array_diff($satu['siswa_id'], $sudah));
            $dilewati += count($satu['siswa_id']) - count($sisa);

            if ($sisa === []) {
                unset($susunan[$kunci]);
            } else {
                $susunan[$kunci]['siswa_id'] = $sisa;
            }
        }

        if ($susunan === []) {
            throw ValidationException::withMessages(['sesi' => 'Siswa yang dicentang sudah dijadwalkan semua untuk '.$namaUjian().'.']);
        }

        // Siswa sesi berikutnya duduk di kursi yang sama, jadi di satu ruang
        // sesinya tidak boleh mulai sebelum sesi sebelumnya selesai. Ruang
        // lain pada jam yang sama tidak dibandingkan.
        foreach (collect($susunan)->groupBy('ruangan') as $diRuang) {
            $diRuang = $diRuang->sortBy(fn (array $satu) => $satu['mulai']->getTimestamp())->values();

            foreach ($diRuang->skip(1) as $urut => $satu) {
                $sebelumnya = $diRuang[$urut - 1];

                if ($satu['mulai']->lt($sebelumnya['selesai'])) {
                    throw ValidationException::withMessages([
                        'sesi' => 'Di '.$satu['ruangan'].', sesi jam '.$satu['mulai']->format('H:i').' mulai sebelum sesi jam '
                            .$sebelumnya['mulai']->format('H:i').' selesai pukul '.$sebelumnya['selesai']->format('H:i').'.',
                    ]);
                }
            }
        }

        foreach ($susunan as $kunci => $satu) {
            // Satu ruang hanya boleh punya satu sesi pada satu jam, karena
            // tokennya satu untuk seluruh ruangan. Jadi paket kedua di ruang dan
            // jam yang sama menumpang sesi yang sudah ada, bukan membuat sesi
            // kedua.
            $ada = SesiUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('ruangan', $satu['ruangan'])
                ->where('jadwal_mulai', $satu['mulai'])
                ->first();
            $sebut = $satu['ruangan'].' jam '.$satu['mulai']->format('H:i');

            if ($ada && $ada->status !== 'terjadwal') {
                throw ValidationException::withMessages([
                    'sesi' => 'Sesi di '.$sebut.' sudah dibuka, jadi pesertanya tidak bisa ditambah dari sini.',
                ]);
            }

            if ($ada?->adalahUlangan()) {
                throw ValidationException::withMessages([
                    'sesi' => $sebut.' dipakai ulangan harian. Pilih ruang atau jam lain.',
                ]);
            }

            // Dulu yang dibandingkan hanya jam mulai yang persis sama, jadi
            // satu ruang bisa punya dua jadwal bertumpuk dengan dua token, dan
            // mapel kedua untuk kelas yang sama di ruang dan jam yang sama
            // menumpang lalu siswanya dilewati diam diam.
            $alasan = JadwalSiswa::ruangTerpakai($tahun->id, $satu['ruangan'], $satu['mulai'], $satu['selesai'])
                ?? JadwalSiswa::sibuk($satu['siswa_id'], $satu['mulai'], $satu['selesai']);

            if ($alasan !== null) {
                throw ValidationException::withMessages(['sesi' => $alasan]);
            }

            $susunan[$kunci]['ada'] = $ada;
        }

        // Semua sesi tersimpan atau tidak satu pun, supaya operator yang
        // membetulkan sesi kedua tidak menggandakan sesi pertama.
        $jumlah = DB::transaction(function () use ($request, $paket, $tahun, $susunan) {
            $jumlah = 0;

            foreach ($susunan as $satu) {
                $sesi = $satu['ada'];

                if (! $sesi) {
                    $sesi = new SesiUjian([
                        'tahun_ajaran_id' => $tahun->id,
                        'ruangan' => $satu['ruangan'],
                        'jadwal_mulai' => $satu['mulai'],
                        // Jam selesai dari durasi paket. Mengunci paket sudah
                        // menolak paket tanpa durasi, jadi angkanya pasti ada.
                        'jadwal_selesai' => $satu['selesai'],
                    ]);
                    $sesi->status = 'terjadwal';
                    $sesi->nama = $this->namaSesi($request, $sesi, $paket->jenis_ujian);
                    $sesi->save();
                } elseif ($satu['selesai']->gt($sesi->jadwal_selesai)) {
                    // Ruang berisi dua ujian yang lamanya berbeda, misalnya dua
                    // jenjang yang duduk berselang, selesai ikut ujian yang
                    // paling lama apapun urutannya, keputusan pemilik produk 28
                    // November 2026. Tidak pernah dimajukan. Bentrok dengan
                    // jadwal berikutnya di ruang ini sudah ditolak ruangTerpakai.
                    $sesi->update(['jadwal_selesai' => $satu['selesai']]);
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
            }

            return $jumlah;
        });

        // Kembali ke formulir yang sama dengan jam sesudah mapel tadi selesai
        // ditambah jeda, jadi mapel berikutnya tinggal memilih paket.
        // Keputusan pemilik produk 16 November 2026. Ruang tiap kelas diingat
        // layarnya sendiri. Jedanya sama dengan jamBerikutnya di
        // resources/js/jadwal.js.
        $lanjut = collect($susunan)->max(fn (array $satu) => $satu['selesai'])->copy()->addMinutes(30);
        $ruang = array_unique(array_column($susunan, 'ruangan'));
        $jam = count(array_unique(array_map(fn (array $satu) => $satu['mulai']->format('Y-m-d H:i'), $susunan)));

        $balik = redirect('/operator/sesi/jadwalkan?'.http_build_query([
            'mulai' => $lanjut->format('Y-m-d\TH:i'),
            // Untuk tombol Jam yang sama, jenjang lain di jam yang sama.
            'sebelumnya' => collect($susunan)->min(fn (array $satu) => $satu['mulai'])->format('Y-m-d\TH:i'),
        ]))->with('berhasil', $jumlah.' siswa sudah dijadwalkan di '
            .(count($ruang) > 1 ? count($ruang).' ruang' : reset($ruang))
            .($jam > 1 ? ' dalam '.$jam.' sesi' : '').'.');

        return $dilewati === 0
            ? $balik
            : $balik->with('pesan', $dilewati.' siswa dilewati karena sudah dijadwalkan untuk '.$namaUjian().'.');
    }

    // Jadwal susulan: satu ruang dan satu token berisi satu atau beberapa
    // ujian lintas jenjang dan mapel (6 Desember 2026). Siswa yang bolong
    // beberapa ujian mengerjakannya satu per satu di jadwal yang sama dan
    // langsung lanjut, dengan jam selesai dari operator (7 Desember 2026).
    // Operator boleh memecahnya jadi satu ruang per jenjang dengan token dan
    // pengawas sendiri, jadi kirimannya daftar ruang dengan jam yang sama.
    // Urutan ujian tiap siswa urutan id, jadi baris dibuat per ujian menurut
    // urutan kiriman lalu per siswa. Lihat UjianBeruntun.
    public function simpanSusulan(SusulanRequest $request): RedirectResponse
    {
        $tahun = $request->tahun;
        $isian = $request->validated();
        $mulai = Carbon::parse($isian['jadwal_mulai']);
        $selesai = Carbon::parse($isian['jadwal_selesai']);

        $paket = PaketUjian::whereKey(collect($isian['ruang'])->flatMap(fn (array $ruang) => array_column($ruang['ujian'], 'paket_id'))->unique()->all())
            ->get()
            ->keyBy('id');
        $sudahIkut = $paket->map(fn (PaketUjian $satu) => JadwalSiswa::sudahIkut($satu));
        $siap = [];
        $dilewati = 0;
        $diRuang = [];

        foreach ($isian['ruang'] as $ruang) {
            $ruangan = $ruang['ruangan'];
            $sebut = $ruangan.' jam '.$mulai->format('H:i');

            if (collect($siap)->contains(fn (array $lain) => strcasecmp($lain['ruangan'], $ruangan) === 0)) {
                throw ValidationException::withMessages(['ujian' => 'Nama ruang '.$ruangan.' dipakai dua kali. Beri nama yang berbeda.']);
            }

            if (count(array_unique(array_column($ruang['ujian'], 'paket_id'))) !== count($ruang['ujian'])) {
                throw ValidationException::withMessages(['ujian' => 'Ujian yang sama terpilih dua kali.']);
            }

            $ujian = [];

            foreach ($ruang['ujian'] as $satu) {
                $semua = array_unique($satu['siswa_id']);
                $sisa = array_values(array_diff($semua, $sudahIkut[$satu['paket_id']]));
                $dilewati += count($semua) - count($sisa);

                if ($sisa !== []) {
                    $ujian[] = ['paket' => $paket[$satu['paket_id']], 'siswa_id' => $sisa];
                }
            }

            if ($ujian === []) {
                continue;
            }

            // Ujian terakhir tiap siswa wajib masih bisa dimulai sebelum jam
            // selesai, kalau ujian sebelumnya dikerjakan penuh. Kembar dengan
            // lamaSusulan di resources/js/jadwal.js.
            $durasi = [];

            foreach ($ujian as $satu) {
                foreach ($satu['siswa_id'] as $siswaId) {
                    $durasi[$siswaId][] = $satu['paket']->durasi_menit;
                }
            }

            foreach ($durasi as $siswaId => $menit) {
                $mulaiTerakhir = $mulai->copy()->addMinutes(array_sum($menit) - end($menit));

                if ($mulaiTerakhir->gt($selesai)) {
                    throw ValidationException::withMessages([
                        'ujian' => Pengguna::whereKey($siswaId)->value('nama').' baru bisa mulai ujian terakhirnya pukul '
                            .$mulaiTerakhir->format('H:i').', sesudah jam selesai.',
                    ]);
                }

                if (isset($diRuang[$siswaId]) && $diRuang[$siswaId] !== $ruangan) {
                    throw ValidationException::withMessages([
                        'ujian' => Pengguna::whereKey($siswaId)->value('nama').' dicentang di dua ruang.',
                    ]);
                }

                $diRuang[$siswaId] = $ruangan;
            }

            $ada = SesiUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('ruangan', $ruangan)
                ->where('jadwal_mulai', $mulai)
                ->first();

            if ($ada && $ada->status !== 'terjadwal') {
                throw ValidationException::withMessages([
                    'ujian' => 'Sesi di '.$sebut.' sudah dibuka, jadi pesertanya tidak bisa ditambah dari sini.',
                ]);
            }

            if ($ada?->adalahUlangan()) {
                throw ValidationException::withMessages(['ujian' => $sebut.' dipakai ulangan harian. Pilih ruang atau jam lain.']);
            }

            $alasan = JadwalSiswa::ruangTerpakai($tahun->id, $ruangan, $mulai, $selesai)
                ?? JadwalSiswa::sibuk(array_keys($durasi), $mulai, $selesai);

            if ($alasan !== null) {
                throw ValidationException::withMessages(['ujian' => $alasan]);
            }

            $siap[] = ['ruangan' => $ruangan, 'ada' => $ada, 'ujian' => $ujian];
        }

        if ($siap === []) {
            throw ValidationException::withMessages(['ujian' => 'Siswa yang dicentang sudah ikut semua ujiannya.']);
        }

        $terjadwal = DB::transaction(function () use ($request, $tahun, $mulai, $selesai, $siap) {
            $terjadwal = [];

            foreach ($siap as $ruang) {
                $sesi = $ruang['ada'];

                if (! $sesi) {
                    $sesi = new SesiUjian([
                        'tahun_ajaran_id' => $tahun->id,
                        'ruangan' => $ruang['ruangan'],
                        'jadwal_mulai' => $mulai,
                        'jadwal_selesai' => $selesai,
                    ]);
                    $sesi->status = 'terjadwal';
                    $sesi->nama = $this->namaSesi($request, $sesi, $ruang['ujian'][0]['paket']->jenis_ujian);
                    $sesi->save();
                } elseif ($selesai->gt($sesi->jadwal_selesai)) {
                    $sesi->update(['jadwal_selesai' => $selesai]);
                }

                $sudahAda = $sesi->peserta()->get(['siswa_id', 'paket_id'])
                    ->map(fn (PesertaUjian $satu) => $satu->siswa_id.'|'.$satu->paket_id)
                    ->flip();

                foreach ($ruang['ujian'] as $satu) {
                    foreach ($satu['siswa_id'] as $siswaId) {
                        if ($sudahAda->has($siswaId.'|'.$satu['paket']->id)) {
                            continue;
                        }

                        $sesi->peserta()->create([
                            'siswa_id' => $siswaId,
                            'paket_id' => $satu['paket']->id,
                            'status' => 'belum_masuk',
                        ]);
                        $terjadwal[] = $siswaId;
                    }
                }
            }

            return $terjadwal;
        });

        $jumlahUjian = collect($siap)->flatMap(fn (array $ruang) => array_map(fn (array $satu) => $satu['paket']->id, $ruang['ujian']))->unique()->count();
        $namaRuang = array_column($siap, 'ruangan');
        $ditulis = count($namaRuang) > 1
            ? implode(', ', array_slice($namaRuang, 0, -1)).' dan '.end($namaRuang)
            : $namaRuang[0];

        $balik = redirect('/operator/sesi/susulan')->with('berhasil', count(array_unique($terjadwal)).' siswa '
            .($jumlahUjian > 1 ? 'dari '.$jumlahUjian.' ujian ' : '')
            .'sudah dijadwalkan di '.$ditulis.'.');

        return $dilewati === 0
            ? $balik
            : $balik->with('pesan', $dilewati.' siswa dilewati karena sudah ikut ujiannya.');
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
        $berlakuSampai = $sesi->pengawas_id !== null
            ? WewenangPengawas::akhirPegang($sesi)
            : WewenangPengawas::akhirTugas($sesi);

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
                // Link yang sudah dipegang berlaku sampai ruangnya tertutup
                // sendiri, supaya pengawasnya sempat menekan Tutup sesi.
                'berlaku_sampai' => $berlakuSampai->translatedFormat('j F Y, H:i'),
                'lewat' => now()->gt($berlakuSampai),
            ],
            // Mode pengawas mati: kartu Link pengawas diganti jam ruang ini
            // terbuka sendiri. Ruang ulangan tidak pernah sampai ke sini.
            'pakaiPengawas' => $request->user()->sekolah->pakaiPengawas(),
            'terbukaSendiriPada' => BukaRuang::bisaDibukaMulai($sesi)->format('H:i'),
            'kelompok' => $this->kelompokPeserta($sesi),
            // Bagi kelas yang sudah terlanjur dijadwalkan, keputusan pemilik
            // produk 1 Desember 2026. Dimuat saat tombolnya diketuk.
            'bagi' => Inertia::optional(fn () => $this->dataBagi($sesi)),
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
    public function update(SesiRequest $request, SesiUjian $sesi): RedirectResponse
    {
        $isian = $request->validated();
        $this->periksaRuang($sesi->tahunAjaran, $isian, $sesi);

        $sibuk = JadwalSiswa::sibuk(
            $sesi->peserta()->pluck('siswa_id')->all(),
            Carbon::parse($isian['jadwal_mulai']),
            Carbon::parse($isian['jadwal_selesai']),
            $sesi->id,
        );

        if ($sibuk !== null) {
            throw ValidationException::withMessages(['jadwal_mulai' => $sibuk]);
        }

        // Dibaca ulang dengan kunci baris yang sama dengan Buka sesi, supaya
        // jadwal yang dibuka pengawas di detik yang sama tidak ikut diubah.
        $alasan = DB::transaction(function () use ($request, $sesi, $isian) {
            $sesi = SesiUjian::whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            if ($alasan = $this->alasanJadwalTerkunci($sesi)) {
                return $alasan;
            }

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

            return null;
        });

        return $alasan === null
            ? back()->with('berhasil', 'Jadwal sudah diperbarui.')
            : back()->with('pesan', $alasan);
    }

    // Jadwal boleh dihapus operator, keputusan pemilik produk 5 Oktober 2026.
    // Siswa yang belum masuk ikut keluar dari jadwal lewat ON DELETE CASCADE,
    // akunnya tetap ada. Tidak ada nilai yang ikut hilang, karena jadwal yang
    // sudah dikerjakan ditolak.
    public function destroy(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $this->pastikanBoleh($request, $sesi);

        // Dikunci seperti Buka sesi. Tanpa itu siswa yang mulai di detik yang
        // sama ikut terhapus beserta jawabannya lewat CASCADE.
        $alasan = DB::transaction(function () use ($sesi) {
            $sesi = SesiUjian::whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            if ($alasan = $this->alasanTidakBisaDihapus($sesi)) {
                return $alasan;
            }

            $sesi->delete();

            return null;
        });

        if ($alasan !== null) {
            return back()->with('pesan', $alasan);
        }

        return redirect('/operator/sesi')->with('berhasil', 'Jadwal sudah dihapus.');
    }

    // Satu ujian yang terlanjur dijadwalkan dibatalkan di semua ruangnya
    // sekaligus, keputusan pemilik produk 27 November 2026. Dulu hanya per
    // ruang, dan ruang yang juga berisi mapel lain ikut kehilangan siswanya.
    // Yang keluar hanya siswa paket itu pada jam itu. Ruang yang jadi kosong
    // dihapus, ruang yang masih berisi mapel lain tetap ada. Aturan tolaknya
    // sama dengan alasanTidakBisaDihapus, dibaca untuk semua ruangnya dulu,
    // jadi dibatalkan semua atau tidak sama sekali.
    public function batalkan(BatalkanUjianRequest $request): RedirectResponse
    {
        $isian = $request->validated();
        $paket = PaketUjian::with('mapel:id,nama')->findOrFail($isian['paket_id']);
        $mulai = Carbon::parse($isian['jadwal_mulai']);

        $hasil = DB::transaction(function () use ($request, $paket, $mulai) {
            // Dikunci seperti Hapus jadwal, supaya siswa yang menekan Mulai
            // atau pengawas yang menekan Buka sesi di detik yang sama antre.
            $ruang = SesiUjian::where('tahun_ajaran_id', $request->tahun->id)
                ->where('jadwal_mulai', $mulai)
                ->whereHas('peserta', fn ($q) => $q->where('paket_id', $paket->id))
                ->orderBy('ruangan')
                ->lockForUpdate()
                ->get();

            if ($ruang->isEmpty()) {
                return 'Jadwal ujian ini sudah tidak ada.';
            }

            if ($berjalan = $ruang->firstWhere('status', 'berjalan')) {
                return $berjalan->ruangan.' sedang berjalan. Batalkan sesudah sesinya ditutup.';
            }

            $dikerjakan = PesertaUjian::whereIn('sesi_id', $ruang->pluck('id'))
                ->where('paket_id', $paket->id)
                ->where('status', '!=', 'belum_masuk')
                ->value('sesi_id');

            if ($dikerjakan !== null) {
                return 'Ujian ini sudah dikerjakan siswa di '.$ruang->firstWhere('id', $dikerjakan)->ruangan.', jadi tidak bisa dibatalkan.';
            }

            $siswa = PesertaUjian::whereIn('sesi_id', $ruang->pluck('id'))->where('paket_id', $paket->id)->delete();

            foreach ($ruang as $satu) {
                $satu->peserta()->exists()
                    ? $satu->update(['nama' => $this->namaSesi($request, $satu)])
                    : $satu->delete();
            }

            return ['siswa' => $siswa, 'ruang' => $ruang->count()];
        });

        if (is_string($hasil)) {
            return back()->with('pesan', $hasil);
        }

        $ujian = TampilanSekolah::sebutan($request->user()->sekolah)[$paket->jenis_ujian].' '.$paket->mapel->nama;

        return back()->with('berhasil', $ujian.' jam '.$mulai->format('H:i').' dibatalkan. '
            .$hasil['siswa'].' siswa keluar dari '.$hasil['ruang'].' ruang.');
    }

    // Penempatan massal. Panitia memilih kelas, paket, lalu mencentang siswa.
    // Satu ruang boleh berisi beberapa kelompok dengan paket berbeda beda.
    public function tambahPeserta(TambahPesertaRequest $request, SesiUjian $sesi): RedirectResponse
    {
        $isian = $request->validated();

        // Siswa yang sudah ada di ruang ini, atau sudah mengerjakan dan masih
        // punya jadwal untuk ujian ini di ruang lain, dilewati. Pilih semua di
        // layar tidak tahu ruang lain. Audit 21 November 2026.
        $baru = array_values(array_diff(
            $isian['siswa_id'],
            $sesi->peserta()->pluck('siswa_id')->all(),
            JadwalSiswa::sudahIkut(PaketUjian::findOrFail($isian['paket_id'])),
        ));

        if ($sibuk = JadwalSiswa::sibuk($baru, $sesi->jadwal_mulai, $sesi->jadwal_selesai, $sesi->id)) {
            return back()->with('pesan', $sibuk);
        }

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
            : $balik->with('pesan', $terlewat.' siswa sudah dijadwalkan, jadi tidak ditambahkan lagi.');
    }

    public function hapusPeserta(Request $request, SesiUjian $sesi, PesertaUjian $peserta): RedirectResponse
    {
        $this->pastikanBoleh($request, $sesi);

        abort_unless($peserta->sesi_id === $sesi->id, 404);

        // Dihapus bersyarat, bukan dibaca lalu dihapus, supaya siswa yang
        // menekan Mulai di detik yang sama tidak kehilangan jawabannya.
        if (PesertaUjian::whereKey($peserta->id)->where('status', 'belum_masuk')->delete() === 0) {
            return back()->with('pesan', 'Siswa ini sudah mulai mengerjakan, jadi tidak bisa dikeluarkan.');
        }

        return back()->with('berhasil', 'Peserta sudah dikeluarkan dari sesi.');
    }

    // Kelas yang sudah terlanjur dijadwalkan di satu ruang dibagi ke ruang
    // lain, keputusan pemilik produk 1 Desember 2026. Diisi sekali di rinci
    // jadwal lalu berlaku untuk semua jadwal kelas itu di ruang ini yang belum
    // dimulai, karena UAS biasanya sudah terjadwal seminggu. Absen adalah baris
    // buku absen seisi kelas, sama dengan Bagi kelas di Jadwalkan ujian.
    //
    // Siswa dipindah ke ruang tujuan pada jam yang sama, jadi paket dan jamnya
    // tidak berubah. Ruang tujuan yang sudah ada di jam itu ditumpangi seperti
    // Jadwalkan ujian, yang belum ada dibuat dengan jam salinan ruang asal.
    // Semua atau tidak sama sekali, seperti Batalkan.
    public function bagiKelas(BagiKelasRequest $request, SesiUjian $sesi): RedirectResponse
    {
        $isian = $request->validated();
        $kelas = Kelas::findOrFail($isian['kelas_id']);
        $tujuan = $isian['tujuan'];

        if (mb_strtolower($tujuan) === mb_strtolower($sesi->ruangan)) {
            throw ValidationException::withMessages(['tujuan' => 'Pilih ruang selain '.$sesi->ruangan.'.']);
        }

        $baris = AbsenKelas::nomor([$kelas->id])[$kelas->id] ?? [];
        $pindah = array_keys(array_filter($baris, fn (int $ke) => $ke > $isian['batas']));

        if ($pindah === []) {
            throw ValidationException::withMessages(['batas' => $kelas->nama.' berisi '.count($baris).' siswa. Isi kurang dari itu.']);
        }

        $hasil = DB::transaction(function () use ($request, $sesi, $tujuan, $pindah) {
            $tahunId = $sesi->tahun_ajaran_id;

            $calon = SesiUjian::where('tahun_ajaran_id', $tahunId)
                ->where('ruangan', $sesi->ruangan)
                ->where('status', 'terjadwal')
                ->where('jadwal_selesai', '>', now())
                ->bukanUlangan()
                ->whereHas('peserta', fn ($q) => $q->whereIn('siswa_id', $pindah)->where('status', 'belum_masuk'))
                ->get(['id', 'jadwal_mulai']);

            $sudahAda = SesiUjian::where('tahun_ajaran_id', $tahunId)
                ->where('ruangan', $tujuan)
                ->whereIn('jadwal_mulai', $calon->pluck('jadwal_mulai'))
                ->pluck('id')
                ->all();

            // Dikunci bersama urut nomor seperti ikutiSasaran, supaya pengawas
            // yang menekan Buka sesi di detik yang sama antre. Jadwal asal yang
            // keburu dibuka dilewati.
            $kunci = SesiUjian::whereKey([...$calon->modelKeys(), ...$sudahAda])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $asal = $kunci->only($calon->modelKeys())->where('status', 'terjadwal')->sortBy('jadwal_mulai');
            $di = fn (SesiUjian $satu) => $kunci->first(
                fn (SesiUjian $lain) => $lain->ruangan === $tujuan && $lain->jadwal_mulai->eq($satu->jadwal_mulai),
            );

            if ($asal->isEmpty()) {
                return 'Tidak ada jadwal yang belum dimulai berisi siswa itu di '.$sesi->ruangan.'.';
            }

            foreach ($asal as $satu) {
                $ada = $di($satu);
                $hari = $satu->jadwal_mulai->translatedFormat('l j F');

                if ($ada && $ada->status !== 'terjadwal') {
                    return $tujuan.' hari '.$hari.' pukul '.$satu->jadwal_mulai->format('H:i').' sudah dibuka. Pilih ruang lain.';
                }

                if ($ada?->adalahUlangan()) {
                    return $tujuan.' hari '.$hari.' pukul '.$satu->jadwal_mulai->format('H:i').' dipakai ulangan harian. Pilih ruang lain.';
                }

                $selesai = $ada?->jadwal_selesai->max($satu->jadwal_selesai) ?? $satu->jadwal_selesai;

                if ($alasan = JadwalSiswa::ruangTerpakai($tahunId, $tujuan, $satu->jadwal_mulai, $selesai, $ada?->id)) {
                    return $hari.': '.$alasan;
                }
            }

            $siswa = [];
            $jadwal = 0;
            $iniDihapus = false;

            foreach ($asal as $satu) {
                // Semua baris, bukan satu per siswa: siswa susulan bisa punya
                // beberapa ujian di jadwal yang sama, lihat UjianBeruntun.
                $baris = PesertaUjian::where('sesi_id', $satu->id)
                    ->whereIn('siswa_id', $pindah)
                    ->where('status', 'belum_masuk')
                    ->get(['id', 'siswa_id']);

                if ($baris->isEmpty()) {
                    continue;
                }

                $ruang = $di($satu) ?? SesiUjian::create([
                    'tahun_ajaran_id' => $tahunId,
                    'nama' => $tujuan,
                    'ruangan' => $tujuan,
                    'jadwal_mulai' => $satu->jadwal_mulai,
                    'jadwal_selesai' => $satu->jadwal_selesai,
                    'status' => 'terjadwal',
                ]);

                // Tidak pernah dimajukan, sama dengan simpanJadwal.
                if ($satu->jadwal_selesai->gt($ruang->jadwal_selesai)) {
                    $ruang->jadwal_selesai = $satu->jadwal_selesai;
                }

                PesertaUjian::whereKey($baris->pluck('id'))->update(['sesi_id' => $ruang->id]);
                $ruang->nama = $this->namaSesi($request, $ruang);
                $ruang->save();

                // Ruang yang jadi kosong dihapus, sama dengan Batalkan.
                if ($satu->peserta()->exists()) {
                    $satu->update(['nama' => $this->namaSesi($request, $satu)]);
                } else {
                    $satu->delete();
                    $iniDihapus = $iniDihapus || $satu->id === $sesi->id;
                }

                $siswa = [...$siswa, ...$baris->pluck('siswa_id')->all()];
                $jadwal++;
            }

            return ['siswa' => count(array_unique($siswa)), 'jadwal' => $jadwal, 'iniDihapus' => $iniDihapus];
        });

        if (is_string($hasil)) {
            return back()->with('pesan', $hasil);
        }

        $kabar = $hasil['siswa'].' siswa '.$kelas->nama.' pindah ke '.$tujuan.' di '.$hasil['jadwal'].' jadwal.';

        return $hasil['iniDihapus']
            ? redirect('/operator/sesi')->with('berhasil', $kabar)
            : back()->with('berhasil', $kabar);
    }

    // Isi kartu Bagi kelas di rinci jadwal: kelas yang duduk di ruang ini,
    // jadwal ruang ini yang belum dimulai beserta baris absen tiap siswanya,
    // dan jadwal lain untuk menyebut ruang tujuan yang sudah terisi.
    // Pratinjaunya disusun rencanaBagi di resources/js/jadwal.js, servernya
    // tetap memeriksa sendiri di bagiKelas.
    private function dataBagi(SesiUjian $sesi): array
    {
        $tahun = $sesi->tahunAjaran;

        $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)
            ->whereHas('siswa', fn ($q) => $q->whereIn('pengguna.id', $sesi->peserta()->select('siswa_id')))
            ->withCount('siswa')
            ->orderBy('tingkat')->orderBy('nama')
            ->get();

        $jadwal = SesiUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('ruangan', $sesi->ruangan)
            ->where('status', 'terjadwal')
            ->where('jadwal_selesai', '>', now())
            ->bukanUlangan()
            ->with(['peserta' => fn ($q) => $q->where('status', 'belum_masuk'), 'peserta.paket:id,mapel_id', 'peserta.paket.mapel:id,nama'])
            ->orderBy('jadwal_mulai')
            ->get();

        $absen = [];

        foreach (AbsenKelas::nomor($kelas->modelKeys()) as $kelasId => $baris) {
            foreach ($baris as $siswaId => $ke) {
                $absen[$siswaId] = ['kelas_id' => $kelasId, 'absen' => $ke];
            }
        }

        return [
            'kelas' => $kelas->map(fn (Kelas $satu) => ['id' => $satu->id, 'nama' => $satu->nama, 'jumlah' => $satu->siswa_count])->values(),
            'jadwal' => $jadwal->map(fn (SesiUjian $satu) => [
                'id' => $satu->id,
                'mulai' => $satu->jadwal_mulai->format('Y-m-d\TH:i'),
                'hari' => $satu->jadwal_mulai->translatedFormat('l, j F'),
                'jam' => $satu->jadwal_mulai->format('H:i').' - '.$satu->jadwal_selesai->format('H:i'),
                'siswa' => $satu->peserta
                    ->filter(fn (PesertaUjian $orang) => isset($absen[$orang->siswa_id]))
                    ->map(fn (PesertaUjian $orang) => [...$absen[$orang->siswa_id], 'mapel' => $orang->paket->mapel->nama])
                    ->values(),
            ])->values(),
            'ada' => $this->jadwalAda($tahun),
            'ruangan' => SesiUjian::where('tahun_ajaran_id', $tahun->id)->bukanUlangan()->distinct()->pluck('ruangan')->sort(UrutKelas::banding(...))->values(),
        ];
    }

    private function kelompokPeserta(SesiUjian $sesi): array
    {
        $peserta = $sesi->peserta()
            ->with(['siswa:id,nama,identitas', 'paket:id,nama'])
            ->orderBy('id')
            ->get();

        // Siswa susulan yang punya beberapa ujian di jadwal ini ditulis Ujian
        // ke-2 dari 3, urutan UjianBeruntun yaitu urutan id. 8 Desember 2026.
        $urutan = $peserta->groupBy('siswa_id')->map(fn ($isi) => $isi->pluck('id')->flip());

        return $peserta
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
                        'ke' => $urutan[$satu->siswa_id]->count() > 1 ? $urutan[$satu->siswa_id][$satu->id] + 1 : null,
                        'dari' => $urutan[$satu->siswa_id]->count() > 1 ? $urutan[$satu->siswa_id]->count() : null,
                    ])->values(),
            ])
            ->values()
            ->all();
    }

    // Pengawas sengaja tidak ada di sini. Ia dipasang lewat link pengawas, dan
    // kalau ikut divalidasi, menyimpan jadwal akan mengosongkan pengawas yang
    // sudah membuka link itu.
    // Ruang yang sudah dipakai sesi lain pada jam yang sama atau yang
    // bertumpuk ditolak. Isiannya sudah lolos SesiRequest.
    private function periksaRuang(TahunAjaran $tahun, array $isian, ?SesiUjian $kecuali = null): void
    {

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

        $terpakai = JadwalSiswa::ruangTerpakai(
            $tahun->id,
            $isian['ruangan'],
            Carbon::parse($isian['jadwal_mulai']),
            Carbon::parse($isian['jadwal_selesai']),
            $kecuali?->id,
        );

        if ($terpakai !== null) {
            throw ValidationException::withMessages(['ruangan' => $terpakai]);
        }
    }

    public static function tahunAktif(Request $request): TahunAjaran
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        return $tahun;
    }

    // Kalimat yang menjelaskan kenapa jadwalnya tidak bisa diubah, atau null.
    // Dulu penjaganya hanya di layar, jadi jadwal yang sudah dikerjakan siswa
    // bisa diubah lewat kiriman langsung.
    public static function alasanJadwalTerkunci(SesiUjian $sesi): ?string
    {
        if ($sesi->sudahDikerjakan()) {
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
        if ($sesi->sudahDikerjakan()) {
            return 'Jadwal ini sudah dikerjakan siswa, jadi tidak bisa dihapus.';
        }

        // Tokennya sudah ditulis di papan tulis, walaupun belum ada yang mulai.
        if ($sesi->status === 'berjalan') {
            return 'Jadwal ini sedang berjalan. Hapus sesudah sesinya ditutup.';
        }

        return null;
    }

    // Ruang ulangan harian milik gurunya. Operator menolongnya lewat
    // Pengawasan, bukan lewat formulir jadwal.
    public static function pastikanBoleh(Request $request, SesiUjian $sesi): void
    {
        abort_unless(
            $sesi->tahunAjaran->sekolah_id === $request->user()->sekolah_id,
            404,
        );

        abort_if($sesi->adalahUlangan(), 404);
    }
}
