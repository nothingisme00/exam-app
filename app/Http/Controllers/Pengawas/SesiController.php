<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\NotifikasiRequest;
use App\Http\Requests\Pengawas\PulihkanRuangRequest;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\AbsenKelas;
use App\Support\BarisJadwal;
use App\Support\BukaRuang;
use App\Support\ImporSiswa;
use App\Support\KeadaanPeserta;
use App\Support\LinkPengawas;
use App\Support\NomorSesi;
use App\Support\NotifikasiPengawas;
use App\Support\PulihkanRuang;
use App\Support\TampilanSekolah;
use App\Support\TutupSesi;
use App\Support\UrutKelas;
use App\Support\WewenangPengawas;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// Pengawas bukan jenis akun melainkan penugasan, jadi halaman ini terbuka
// untuk staf manapun dan yang menyaring adalah penugasan pada sesinya.
class SesiController extends Controller
{
    // Tinggi lembar A4 yang tersisa untuk baris siswa sesudah kop, keterangan
    // ujian, kepala tabel, dan blok jumlah. Ditakar dengan mencetak ke PDF
    // lewat Chrome: ruang sampai 40 siswa muat selembar.
    private const RUANG_BARIS_MM = 200;

    // Absen pengawas dicetak mendatar. Tinggi yang tersisa untuk baris tabel di
    // lembar pertama (sesudah kop) dan di lembar berikutnya (hanya kepala tabel).
    private const ABSEN_HALAMAN_PERTAMA_MM = 147;

    private const ABSEN_HALAMAN_KEDUA_MM = 180;

    // Perkiraan huruf satu baris di kolom Kelas (46 mm) pada huruf 12 px,
    // diukur lewat Chrome: "X FARMASI A, X FARMASI B" pas selebar kolom.
    // Lebih dari itu tulisannya terlipat.
    private const ABSEN_HURUF_KELAS = 24;

    public const PESAN_TANPA_PENGAWAS = 'Mode pengawas sedang mati. Nyalakan dulu di Pengaturan.';

    // Operator melihat semua ruang yang ujian hari ini beserta angka keadaan
    // tiap ruang, supaya tidak perlu membuka papan pantau satu per satu.
    // Guru dan pengawas hanya melihat sesi yang dia awasi.
    //
    // Pengawas dari link tidak melihat ruang yang sudah ditutup, karena papan
    // pantaunya sudah tertutup untuknya dan dulu tombolnya berujung halaman
    // tidak diizinkan.
    public function index(Request $request): Response
    {
        $orang = $request->user();
        $operator = $orang->peran === Peran::Operator;
        $pakaiPengawas = $orang->sekolah->pakaiPengawas();

        // Sekolah tanpa pengawas: ruang yang waktunya tiba dibuka sebelum
        // daftarnya dibaca, supaya tokennya sudah ada walaupun penjadwal mati.
        if ($operator && ! $pakaiPengawas) {
            BukaRuang::bukaSendiri($orang->sekolah_id);
        }

        // Operator bertanya penanda tiap 5 detik sejak 2 Desember 2026, lewat
        // muat ulang yang hanya meminta prop `penanda`. Karena itu semua yang
        // berat dibaca di dalam closure, sekali per permintaan, dan hanya kalau
        // prop yang membutuhkannya memang diminta.
        $data = null;
        $baca = function () use (&$data, $orang, $operator, $pakaiPengawas) {
            return $data ??= $this->bacaBeranda($orang, $operator, $pakaiPengawas);
        };

        $kunciBersama = $operator ? $orang->sekolah->kunci_pengawas : null;

        return Inertia::render('Pengawas/Beranda', [
            'sesi' => fn () => $baca()['sesi'],
            // Tabel kelas kali jam per jenjang untuk operator, menggantikan
            // deret kartu ruang, keputusan pemilik produk 2 Desember 2026.
            // Barisnya sama dengan daftar Jadwal ujian, ditambah token dan
            // angka keadaan. Rincian dan tombolnya dibaca dari `sesi`.
            'jadwal' => fn () => $baca()['jadwal'],
            'penanda' => fn () => $operator
                ? KeadaanPeserta::penandaHariIni($orang->sekolah_id, denganJawaban: false)
                : null,
            'linkBersama' => $kunciBersama === null ? null : url(LinkPengawas::bersama($kunciBersama)),
            'bisaBuatLink' => $operator,
            'bisaCari' => $operator,
            // Mode pengawas dimatikan operator: link bersama tidak tampil, dan
            // ruang yang belum dibuka menulis jam terbukanya sendiri.
            'pakaiPengawas' => $pakaiPengawas,
            'hariIni' => today()->translatedFormat('l, j F Y'),
            // Untuk tombol Cetak daftar hadir dan Absen pengawas hari ini, 3
            // Desember 2026, supaya operator tidak pindah ke Jadwal ujian dulu.
            'tanggal' => today()->toDateString(),
            // Laporan pengawas untuk operator, yang memutuskan boleh tidaknya
            // mengerjakan dari rumah. Aturannya di KeadaanPeserta: baru 15
            // menit sesudah jam mulai, dan tanpa ruang yang ditutup atau yang
            // jamnya sudah selesai, karena siswanya ikut jadwal susulan.
            'tidakHadir' => fn () => $baca()['tidakHadir'],
            // Pesan operator ke pengawas hari ini beserta tanda dibacanya, dan
            // jumlah ruang tujuan Kirim ke semua, 3 Desember 2026.
            'pesanPengawas' => fn () => $operator && $pakaiPengawas ? PesanController::riwayat($orang->sekolah_id) : [],
            'ruangDijaga' => fn () => $operator && $pakaiPengawas ? PesanController::ruangDijaga($orang->sekolah_id)->count() : 0,
        ]);
    }

    private function bacaBeranda(Pengguna $orang, bool $operator, bool $pakaiPengawas): array
    {
        $sesi = SesiUjian::whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $orang->sekolah_id))
            ->when(
                $operator,
                fn ($isi) => $isi->whereDate('jadwal_mulai', today()),
                fn ($isi) => $isi->where('pengawas_id', $orang->id)->whereDate('jadwal_mulai', '>=', now()->subDay()),
            )
            ->when($orang->peran === Peran::Pengawas, fn ($isi) => $isi->where('status', '!=', 'ditutup'))
            // Tanpa pengawas, selain operator hanya guru ulangan harian yang
            // masih memegang ruang, sama dengan WewenangPengawas.
            ->when(! $operator && ! $pakaiPengawas, fn ($isi) => $isi
                ->whereHas('peserta.paket', fn ($paket) => $paket->where('jenis_ujian', PaketUjian::ULANGAN)))
            ->withCount('peserta')
            ->with('pengawas:id,nama')
            ->get()
            ->pipe(UrutKelas::ruang(...))
            // Ruang yang jam tugasnya lewat sudah tertutup untuk pengawas dari
            // link, sama dengan ruang yang ditutup. Dulu berandanya menulis
            // bisa dibuka mulai jam yang sudah lewat. Audit 21 November 2026.
            // Semuanya ruang miliknya, jadi batasnya jam ruang tertutup sendiri.
            ->when($orang->peran === Peran::Pengawas, fn ($semua) => $semua
                ->filter(fn (SesiUjian $satu) => now()->lte(WewenangPengawas::akhirPegang($satu)))
                ->values());

        // Satu panggilan untuk semua ruang, lewat pintu yang sama dengan
        // papan pantau, supaya terputus di sini berarti terputus di sana.
        $semua = $operator
            ? KeadaanPeserta::daftar(PesertaUjian::whereIn('sesi_id', $sesi->pluck('id')))
            : collect();

        $ringkasan = $semua->groupBy('sesi_id')->map(fn ($baris) => $baris->countBy('keadaan')->all());
        $terkunci = $semua->where('terkunci', true)->countBy('sesi_id');
        $nomorSesi = NomorSesi::untuk($sesi);

        // Tombol Pulihkan ruang milik operator, lihat PulihkanRuang. Ruang
        // ulangan harian dikenali dari nomor sesinya yang kosong, jadi tanpa
        // query baru. Melepas pengawas hanya kalau ada pengawasnya.
        $pulihkan = function (SesiUjian $satu, int $sudahMulai) use ($operator, $pakaiPengawas, $nomorSesi): ?string {
            $mode = $operator ? PulihkanRuang::mode($satu, $sudahMulai > 0) : null;

            return $mode === 'lepas' && ($satu->pengawas_id === null || $nomorSesi[$satu->id] === null || ! $pakaiPengawas)
                ? null
                : $mode;
        };

        return [
            'sesi' => $sesi->map(fn (SesiUjian $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'ruangan' => $satu->ruangan,
                'nomor_sesi' => $nomorSesi[$satu->id],
                'status' => $satu->status,
                'waktu_habis' => TutupSesi::waktuHabis($satu),
                'token' => $satu->token,
                'mulai' => $satu->jadwal_mulai->translatedFormat($operator ? 'H:i' : 'j F Y, H:i'),
                'selesai' => $satu->jadwal_selesai->translatedFormat('H:i'),
                'jumlah_peserta' => $satu->peserta_count,
                // Buka sesi paling cepat 10 menit sebelum jam mulai.
                'belum_bisa_dibuka' => BukaRuang::belumWaktunya($satu),
                'bisa_dibuka_pada' => BukaRuang::bisaDibukaMulai($satu)->format('H:i'),
                // Ruang yang akan dibuka BukaRuang::bukaSendiri, yang sudah
                // dipanggil di atas, jadi tinggal yang belum waktunya. Ruang
                // ulangan tidak bernomor sesi dan tetap dibuka gurunya.
                'terbuka_sendiri' => ! $pakaiPengawas
                    && $satu->status === 'terjadwal'
                    && $nomorSesi[$satu->id] !== null
                    && $satu->peserta_count > 0
                    && now()->lte($satu->jadwal_selesai),
                'ringkasan' => $ringkasan->get($satu->id, []),
                // Ditutup sebelum jam selesainya, biasanya tidak sengaja.
                'ditutup_awal' => $satu->status === 'ditutup' && now()->lt($satu->jadwal_selesai),
                'sudah_mulai' => $sudahMulai = array_sum(array_intersect_key(
                    $ringkasan->get($satu->id, []),
                    array_flip(['mengerjakan', 'terputus', 'selesai']),
                )),
                'pulihkan' => $pulihkan($satu, $sudahMulai),
                // Untuk kotak Urutkan operator, keputusan pemilik produk 30
                // November 2026.
                'terkunci' => $terkunci->get($satu->id, 0),
                'tingkat' => ImporSiswa::tingkatDariNama($satu->ruangan),
                // Operator melihat siapa yang memegang tiap ruang, supaya
                // nama asing dari link bersama yang bocor langsung ketahuan.
                'pengawas' => $operator ? $satu->pengawas?->nama : null,
                // Ruang siang yang dipilih sejak pagi lewat link bersama
                // belum bisa dibuka pengawasnya.
                'bisa_dibuka_mulai' => $orang->peran === Peran::Pengawas && ! WewenangPengawas::bolehMemantau($orang, $satu)
                    ? JagaController::jamBuka($satu)
                    : null,
            ]),
            'jadwal' => $operator
                ? BarisJadwal::untuk($sesi->sortBy('jadwal_mulai')->values())->map(fn (array $baris) => $baris + [
                    'token' => $sesi->firstWhere('id', $baris['id'])->token,
                    'ringkasan' => $ringkasan->get($baris['id'], []),
                    'terkunci' => $terkunci->get($baris['id'], 0),
                ])
                : [],
            'tidakHadir' => $semua->where('perlu_keputusan', true)->count(),
        ];
    }

    // Semua siswa dari semua ruang hari ini dalam satu papan. Operator saja,
    // karena pengawas cukup memegang ruangnya sendiri.
    public function hariIni(Request $request): Response
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        $sesiHariIni = SesiUjian::whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $orang->sekolah_id))
            ->whereDate('jadwal_mulai', today());

        // Penyaringnya per sesi, bukan per nama ruangan, karena satu ruang
        // bisa dipakai dua sesi di hari yang sama. Yang berat dibungkus closure,
        // karena layar ini bertanya penanda tiap 5 detik, sama dengan beranda.
        return Inertia::render('Pengawas/HariIni', [
            'hariIni' => today()->translatedFormat('l, j F Y'),
            'sesi' => fn () => UrutKelas::ruang((clone $sesiHariIni)->get())
                ->map(fn (SesiUjian $satu) => [
                    'id' => $satu->id,
                    'nama' => $satu->ruangan.' · '.$satu->jadwal_mulai->format('H:i'),
                ]),
            // Dengan jumlah jawaban, karena barisnya menulis angka terjawab.
            'penanda' => fn () => KeadaanPeserta::penandaHariIni($orang->sekolah_id, denganJawaban: true),
            // NISN ikut, karena kotak cari di layar ini menyaring lewat NISN.
            'peserta' => fn () => KeadaanPeserta::daftar(
                PesertaUjian::whereIn('sesi_id', (clone $sesiHariIni)->select('id')),
                denganNisn: true,
            ),
            // Dari tombol Lihat di pita siswa tidak hadir di beranda.
            'hanyaTidakHadir' => $request->boolean('tidak-hadir'),
            'alasanBukaKembali' => WewenangPengawas::ALASAN,
        ]);
    }

    // Siswa yang datang ke meja panitia tidak perlu ditanya duduk di ruang
    // mana. Operator saja, karena pengawas cukup memegang ruangnya sendiri.
    public function cari(Request $request): Response
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        $cari = trim((string) $request->query('cari'));

        return Inertia::render('Pengawas/CariPeserta', [
            'cari' => $cari,
            'peserta' => mb_strlen($cari) < 2 ? [] : KeadaanPeserta::daftar(
                PesertaUjian::whereHas('sesi', fn ($sesi) => $sesi
                    ->whereDate('jadwal_mulai', '>=', now()->subDay())
                    ->whereHas('tahunAjaran', fn ($tahun) => $tahun->where('sekolah_id', $orang->sekolah_id)))
                    ->whereHas('siswa', fn ($siswa) => $siswa->where(fn ($isi) => $isi
                        ->where('nama', 'ilike', '%'.$cari.'%')
                        ->orWhere('identitas', 'like', $cari.'%')
                        ->orWhere('nomor_induk', 'like', $cari.'%')))
                    ->limit(20)
            ),
            'alasanBukaKembali' => WewenangPengawas::ALASAN,
        ]);
    }

    // Ruang sebelum dan sesudah ruang ini di hari yang sama, urut jam mulai
    // lalu nama ruang seperti beranda Pengawasan, tanpa ruang ulangan harian.
    private static function tetangga(SesiUjian $sesi): array
    {
        $hari = UrutKelas::ruang(SesiUjian::where('tahun_ajaran_id', $sesi->tahun_ajaran_id)
            ->whereBetween('jadwal_mulai', [$sesi->jadwal_mulai->copy()->startOfDay(), $sesi->jadwal_mulai->copy()->endOfDay()])
            ->bukanUlangan()
            ->get(['id', 'ruangan', 'jadwal_mulai']))
            ->values();
        $letak = $hari->search(fn (SesiUjian $satu) => $satu->id === $sesi->id);
        $ringkas = fn (?SesiUjian $satu) => $satu ? [
            'id' => $satu->id,
            'ruangan' => $satu->ruangan,
            'jam' => $satu->jadwal_mulai->format('H:i'),
        ] : null;

        return $letak === false ? ['sebelum' => null, 'sesudah' => null] : [
            'sebelum' => $ringkas($hari->get($letak - 1)),
            'sesudah' => $ringkas($hari->get($letak + 1)),
        ];
    }

    public function lihat(Request $request, SesiUjian $sesi): Response
    {
        $orang = $request->user();

        abort_unless(WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        // Ruang UTS dan UAS di sekolah tanpa pengawas tidak punya daftar hadir
        // dan terbuka sendiri. Yang sampai di sini hanya operator, dan papan
        // pantaunya ikut membuka ruang yang waktunya tiba kalau penjadwal mati.
        $pakaiPengawas = $orang->sekolah->pakaiPengawas() || $sesi->adalahUlangan();

        if (! $pakaiPengawas && $sesi->status === 'terjadwal' && BukaRuang::bukaSendiri(sesiId: $sesi->id)) {
            $sesi->refresh();
        }

        // Kartu sesi di atas papan pantau menyebut ujiannya dengan nama
        // lengkap, misalnya Ujian Tengah Semester, dari paket siswa pertama.
        $jenis = $sesi->peserta()
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->value('paket_ujian.jenis_ujian');

        $ujian = $jenis
            ? (TampilanSekolah::namaLengkap($orang->sekolah)[$jenis] ?? TampilanSekolah::sebutan($orang->sekolah)[$jenis] ?? $jenis)
            : null;

        return Inertia::render('Pengawas/PapanPantau', [
            'sesi' => [
                'id' => $sesi->id,
                'nama' => $sesi->nama,
                'ujian' => $ujian,
                'ruangan' => $sesi->ruangan,
                'status' => $sesi->status,
                'token' => $sesi->token,
                'mulai' => $sesi->jadwal_mulai->translatedFormat('j F Y, H:i'),
                'selesai' => $sesi->jadwal_selesai->translatedFormat('H:i'),
                // Untuk kartu Pulihkan ruang operator, yang bentuknya dihitung
                // layar dari daftar siswa yang menyegar sendiri.
                'selesai_pada' => $sesi->jadwal_selesai->toIso8601String(),
                'pengawas' => $orang->peran === Peran::Operator ? $sesi->pengawas?->nama : null,
                // Tombol Tutup sesi hidup sendiri di jam ini, lihat TutupSesi.
                'tutup_mulai' => self::jamTutup($orang, $sesi),
            ],
            // Tanpa status sesi, karena layar menyegarkan statusnya sendiri.
            'bisaBukaLagi' => WewenangPengawas::bolehBukaLagi($orang, $sesi),
            'alasanBukaKembali' => WewenangPengawas::ALASAN,
            'alamatLink' => self::alamatLink($orang, $sesi),
            // Panah pindah ke ruang sebelum dan sesudahnya, operator saja, 3
            // Desember 2026.
            'tetangga' => $orang->peran === Peran::Operator ? self::tetangga($sesi) : null,
            // Tombol Buka sesi hidup sendiri di jam ini, lihat BukaRuang.
            'bukaMulai' => [
                'pada' => BukaRuang::bisaDibukaMulai($sesi)->toIso8601String(),
                'jam' => BukaRuang::bisaDibukaMulai($sesi)->format('H:i'),
            ],
            // Tanpa pengawas, daftar hadir dan Buka sesi tidak digambar, dan
            // ruang yang belum dibuka menulis jam terbukanya sendiri.
            'pakaiPengawas' => $pakaiPengawas,
            // Kosong kalau kunci notifikasi belum diisi di .env, dan untuk
            // operator. Tanpa kunci ini kotak Nyalakan alarm tidak pernah
            // muncul. Kotak itu hanya untuk pengawas ruang, keputusan pemilik
            // produk 21 November 2026, karena dulu laptop operator ikut
            // didaftarkan dan dikabari tiap siswa keluar halaman di semua
            // ruang yang pernah dibukanya.
            'kunciNotifikasi' => NotifikasiPengawas::aktif() && $orang->peran !== Peran::Operator
                ? config('services.notifikasi.publik')
                : null,
        ]);
    }

    // Halaman link milik pengawas dari link. Ia diantar ke sana begitu papan
    // pantau menolaknya, yaitu ruangnya ditutup, jam tugasnya habis, atau
    // linknya diganti operator, dan halaman itu yang menulis sebabnya. Ruang
    // yang dipilih lewat link bersama tidak punya link sendiri, jadi
    // pengawasnya kembali ke lembar jaga. Guru dan operator tidak punya link.
    private static function alamatLink(Pengguna $orang, SesiUjian $sesi): ?string
    {
        if ($orang->peran !== Peran::Pengawas) {
            return null;
        }

        $bersama = $orang->sekolah->kunci_pengawas;

        return match (true) {
            $sesi->kunci_pengawas !== null => LinkPengawas::ruang($sesi->kunci_pengawas),
            $bersama !== null => LinkPengawas::bersama($bersama),
            default => '/pengawas',
        };
    }

    // Dipakai papan pantau saat dibuka dan tiap tanya lengkap, supaya jamnya
    // ikut mundur begitu ada siswa terlambat atau dibuka kembali.
    public static function jamTutup(Pengguna $orang, SesiUjian $sesi): ?array
    {
        $mulai = TutupSesi::tutupMulai($orang, $sesi);

        return $mulai === null ? null : ['pada' => $mulai->toIso8601String(), 'jam' => $mulai->format('H:i')];
    }

    // HP pengawas minta dikabari saat siswa ruang ini keluar halaman, lihat
    // App\Support\NotifikasiPengawas. Wewenang diperiksa lebih dulu dari
    // isian, supaya ruang sekolah lain selalu dibalas 403.
    public function notifikasi(NotifikasiRequest $request, SesiUjian $sesi): HttpResponse
    {
        $isian = $request->validated();

        NotifikasiPengawas::simpan($request->user(), $sesi, $isian['endpoint'], $isian['keys']['p256dh'], $isian['keys']['auth']);

        return response()->noContent();
    }

    // Pengawas membuka lewat daftar hadir di papan pantau. Operator juga boleh
    // membuka langsung dari beranda tanpa daftar hadir, dan membuka lagi ruang
    // yang sudah ditutup, keputusan pemilik produk 9 Oktober 2026.
    public function buka(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $orang = $request->user();

        abort_unless(WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        $bukaLagi = $sesi->status === 'ditutup';

        abort_if($bukaLagi && ! WewenangPengawas::bolehBukaLagi($orang, $sesi), 403);

        // Tombolnya sudah mati sebelum jamnya, tapi halaman yang lama terbuka
        // bisa basi. Token tidak terbit.
        if (BukaRuang::belumWaktunya($sesi)) {
            return back()->with('pesan', 'Sesi baru bisa dibuka mulai pukul '.BukaRuang::bisaDibukaMulai($sesi)->format('H:i').'.');
        }

        // Papan pantau mengirim yang dicentang. Siswa yang ditambah operator
        // sesudah daftar di HP pengawas terakhir disegarkan belum pernah
        // dilihatnya, jadi ikut tidak hadir. Dulu yang dikirim yang tidak
        // dicentang, dan siswa itu tercatat hadir. Audit 21 November 2026.
        // Daftar tidak hadir tetap diterima dari papan lama yang masih terbuka
        // selama pemasangan. Tanpa keduanya, yaitu operator membuka langsung
        // dari beranda, semua hadir.
        $hadir = match (true) {
            $request->has('hadir') => array_map('intval', (array) $request->input('hadir')),
            $request->has('tidak_hadir') => $sesi->peserta()
                ->whereNotIn('id', array_map('intval', (array) $request->input('tidak_hadir')))
                ->pluck('id')
                ->all(),
            default => null,
        };

        // Token ditulis di papan tulis, jadi sekali terbit tidak boleh berubah.
        // Pengawas yang masih mencentang saat operator membuka dari kantor
        // wajib tahu centangnya tidak dipakai.
        if (! BukaRuang::buka($sesi, $hadir)) {
            return back()->with('pesan', 'Ruang ini sudah dibuka lebih dulu. Centang daftar hadir Anda tidak dipakai.');
        }

        return back()->with('berhasil', $bukaLagi
            ? 'Sesi dibuka lagi. Tulis token barunya di papan tulis.'
            : 'Sesi dibuka. Tulis tokennya di papan tulis.');
    }

    // Satu aksi untuk membuat dan mengganti link pengawas. Pengawas lama
    // langsung kehilangan akses karena bukan lagi pengawas sesi ini. Sengaja
    // di kelompok /pengawas, bukan /operator, karena link sering dibuat pada
    // pagi ujian dan tidak boleh ikut terkunci saat langganan habis.
    public function link(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator && WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        // Ruang ulangan harian dijaga gurunya sendiri, dan link ini akan
        // mencopotnya dari ruang itu.
        abort_if($sesi->adalahUlangan(), 403);

        // Link tidak berlaku selama mode pengawas mati, jadi tidak dibuatkan.
        if (! $orang->sekolah->pakaiPengawas()) {
            return back()->with('pesan', self::PESAN_TANPA_PENGAWAS);
        }

        $mengganti = $sesi->kunci_pengawas !== null;

        $sesi->forceFill([
            'kunci_pengawas' => LinkPengawas::kunciRuang(),
            'perangkat_pengawas' => null,
            'pengawas_id' => null,
        ])->save();

        return back()->with('berhasil', $mengganti
            ? 'Link baru siap disalin. Link lama sudah tidak berlaku.'
            : 'Link pengawas siap disalin.');
    }

    // Link pengawas bersama dibuat dan diganti lewat alamat yang sama.
    // Mengganti hanya mematikan link lama. Pengawas yang sudah memegang ruang
    // tidak dicopot, karena mengganti link di tengah ujian tidak boleh
    // mengosongkan semua ruang sekaligus. Yang dicopot satu per satu lewat
    // Ganti link di rinci jadwal.
    public function linkBersama(Request $request): RedirectResponse
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        if (! $orang->sekolah->pakaiPengawas()) {
            return back()->with('pesan', self::PESAN_TANPA_PENGAWAS);
        }

        $mengganti = $orang->sekolah->kunci_pengawas !== null;

        $orang->sekolah->forceFill(['kunci_pengawas' => LinkPengawas::kunciBersama()])->save();

        return back()->with('berhasil', $mengganti
            ? 'Link baru siap disalin. Link lama sudah tidak berlaku.'
            : 'Link pengawas siap disalin.');
    }

    // Daftar hadir kertas yang ditandatangani siswa dan pengawas lalu
    // diarsipkan. Wewenangnya sama dengan papan pantau. Sebelum sesi dibuka,
    // kolom kehadiran dibiarkan kosong untuk diisi tangan.
    public function daftarHadir(Request $request, SesiUjian $sesi): View
    {
        abort_unless(WewenangPengawas::bolehMemantau($request->user(), $sesi), 403);

        $tanpaPengawas = ! $request->user()->sekolah->pakaiPengawas() && ! $sesi->adalahUlangan();

        return $this->cetakDaftarHadir($request, 'Daftar hadir '.$sesi->ruangan, new EloquentCollection([$sesi]), $tanpaPengawas);
    }

    // Operator mencetak sebelum ujian, supaya kertasnya sudah beredar di ruang
    // untuk ditandatangani siswa selagi pengawas mencentang di HP. Keputusan
    // pemilik produk 22 November 2026. Dua cara: semua ruang satu hari, dan
    // satu ruang untuk setiap hari ujiannya. Pengawas cukup ruangnya sendiri.
    public function daftarHadirHari(Request $request, string $tanggal): View
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $tanggal));

        abort_unless(checkdate($bulan, $hari, $tahun), 404);

        $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
        $milikSekolah = fn () => SesiUjian::whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $orang->sekolah_id))->bukanUlangan();

        $sesi = UrutKelas::ruang($milikSekolah()->whereDate('jadwal_mulai', $tanggal)->get());

        // Tab Hari pindah ke hari ujian lain dengan jenjang yang sama,
        // keputusan pemilik produk 1 Desember 2026. Tiap hari tetap dicetak
        // sendiri. Isinya hari ujian mulai hari ini, ditambah hari yang sedang
        // dibuka kalau sudah lewat.
        $jenjang = $request->query('jenjang');
        $daftarHari = $milikSekolah()
            ->whereHas('peserta')
            ->where('jadwal_mulai', '>=', today())
            ->get(['jadwal_mulai'])
            ->map(fn (SesiUjian $satu) => $satu->jadwal_mulai->toDateString())
            ->push($tanggal)
            ->unique()
            ->sort()
            ->values();

        return $this->cetakDaftarHadir(
            $request,
            'Daftar hadir '.Carbon::parse($tanggal)->translatedFormat('l, j F Y'),
            $sesi,
            ! $orang->sekolah->pakaiPengawas(),
            $daftarHari->count() > 1 ? [
                'label' => 'Hari',
                'pilihan' => $daftarHari->map(fn (string $satu) => [
                    'label' => Carbon::parse($satu)->translatedFormat('l, j M'),
                    'lembar' => null,
                    'alamat' => url('/pengawas/daftar-hadir/'.$satu).(is_string($jenjang) && $jenjang !== '' ? '?jenjang='.urlencode($jenjang) : ''),
                    'aktif' => $satu === $tanggal,
                ])->all(),
            ] : null,
        );
    }

    // Absen pengawas kertas, keputusan pemilik produk 1 Desember 2026: operator
    // mencetak satu hari semua ruang, satu baris per ruang per jam,
    // dikelompokkan per jenjang. Nama pengawas, mata pelajaran, dan tanda
    // tangan dikosongkan untuk diisi tangan. Ruang ulangan harian tidak ikut,
    // karena dijaga gurunya sendiri.
    public function absenPengawasHari(Request $request, string $tanggal): View
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $tanggal));

        abort_unless(checkdate($bulan, $hari, $tahun), 404);

        $tanggal = Carbon::create($tahun, $bulan, $hari);
        $sekolah = $orang->sekolah;

        $sesi = SesiUjian::whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $orang->sekolah_id))
            ->bukanUlangan()
            ->whereDate('jadwal_mulai', $tanggal)
            ->with('tahunAjaran:id,nama')
            ->get();

        $peserta = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->with([
                'siswa:id',
                'siswa.kelas' => fn ($kelas) => $kelas->whereIn('tahun_ajaran_id', $sesi->pluck('tahun_ajaran_id')->unique()),
                'paket:id,jenis_ujian',
            ])
            ->get()
            ->groupBy('sesi_id');

        $ruang = $sesi->filter(fn (SesiUjian $satu) => $peserta->has($satu->id));
        $namaUjian = TampilanSekolah::namaLengkap($sekolah);
        $nomor = 0;

        // Tiap siswa berkelas: ruang, jam mulai, dan kelasnya di tahun ajaran
        // sesi itu. Siswa tanpa kelas tidak ikut, ruangnya tetap jadi baris.
        $duduk = $ruang
            ->flatMap(fn (SesiUjian $satu) => $peserta[$satu->id]->map(function (PesertaUjian $siswa) use ($satu) {
                $kelas = $siswa->siswa->kelas->firstWhere('tahun_ajaran_id', $satu->tahun_ajaran_id);

                return $kelas ? [
                    'sesi' => $satu->id,
                    'ruang' => $satu->ruangan,
                    'mulai' => $satu->jadwal_mulai->format('H:i'),
                    'paket' => $siswa->paket_id,
                    'kelas' => $kelas,
                    'siswa' => $siswa->siswa_id,
                ] : null;
            }))
            ->filter()
            ->values();

        // Kelas yang dibagi lewat Bagi kelas ditandai (1), (2), keputusan
        // pemilik produk 1 Desember 2026. Dibagi berarti siswa satu kelas
        // mengerjakan ujian yang sama (paket yang sama) di lebih dari satu ruang
        // pada jam yang sama. Siswa yang pindah ruang karena mapel lain,
        // misalnya Agama Kristen, tidak membuat kelasnya bertanda. Dulu itu
        // ikut, dan ruang XI LAYKES A tertulis XI LAYKES A (2) karena siswa
        // Kristen dengan absen kecil duduk di ruang lain.
        $terbagi = $duduk
            ->groupBy(fn (array $satu) => $satu['kelas']->id.'|'.$satu['mulai'].'|'.$satu['paket'])
            ->filter(fn (Collection $isi) => $isi->pluck('ruang')->unique()->count() > 1)
            ->flatten(1);
        $absen = AbsenKelas::nomor($terbagi->map(fn (array $satu) => $satu['kelas']->id));

        // Nomor bagian per kelas per jam. Bagian yang duduk di ruang bernama
        // sama dengan kelasnya selalu (1), sisanya menurut absen terkecil
        // siswanya di ruang itu.
        $bagian = $terbagi
            ->groupBy(fn (array $satu) => $satu['kelas']->id.'|'.$satu['mulai'])
            ->map(fn (Collection $isi) => $isi
                ->groupBy('ruang')
                ->map(fn (Collection $diRuang, int|string $nama) => [
                    strcasecmp(trim((string) $nama), trim($diRuang->first()['kelas']->nama)) !== 0,
                    $diRuang->min(fn (array $satu) => $absen[$satu['kelas']->id][$satu['siswa']] ?? PHP_INT_MAX),
                ])
                ->sort()
                ->keys()
                ->flip()
                ->map(fn (int $letak) => $letak + 1)
                ->all())
            ->all();

        // Satu ruang satu baris selama kelasnya sama, jamnya dari mulai pertama
        // sampai selesai terakhir, sesuai gambar contoh pemilik produk 1
        // Desember 2026. Ini membatalkan satu baris per jam yang dipilih
        // beberapa jam sebelumnya. Sesi berurutan di ruang yang sama dengan
        // kelas dan tanda bagian yang persis sama digabung, jadi ruang yang di
        // jam berikutnya dipakai kelas lain, atau kelasnya hanya dibagi di
        // salah satu jam, tetap jadi baris sendiri. Baris dikelompokkan per
        // jenjang terkecil siswanya (sama dengan tab jenjang daftar hadir
        // siswa), lalu urut nama ruang dan jam. Mata pelajaran sengaja tidak
        // dikirim, karena kolomnya diisi tangan pengawas.
        //
        // Kelas hanya ditulis di ruang tempat operator menaruhnya, keputusan
        // pemilik produk 1 Desember 2026. Ujian utama kelas di satu jam adalah
        // paket yang dikerjakan paling sedikit seperempat siswanya di jam itu,
        // misalnya Agama Islam. Siswa Kristen yang ujian di ruang lain tidak
        // membuat kelasnya tertulis di sana. Ruang yang isinya hanya siswa
        // seperti itu tetap menulis kelas mereka, supaya kolomnya tidak kosong.
        $utama = $duduk
            ->groupBy(fn (array $satu) => $satu['kelas']->id.'|'.$satu['mulai'])
            ->map(fn (Collection $isi) => $isi->countBy('paket')->filter(fn (int $jumlah) => $jumlah * 4 >= $isi->count())->keys()->all());

        $kelompok = $ruang
            ->map(function (SesiUjian $satu) use ($duduk, $bagian, $utama) {
                $mulai = $satu->jadwal_mulai->format('H:i');
                $diRuang = $duduk->where('sesi', $satu->id);
                $ditempatkan = $diRuang->filter(fn (array $siswa) => in_array($siswa['paket'], $utama[$siswa['kelas']->id.'|'.$mulai]));
                $kelas = ($ditempatkan->isEmpty() ? $diRuang : $ditempatkan)->pluck('kelas')->unique('id');

                return [
                    'mulai' => $satu->jadwal_mulai,
                    'selesai' => $satu->jadwal_selesai,
                    'ruang' => $satu->ruangan,
                    'kelas' => $kelas
                        ->sort(fn (Kelas $a, Kelas $b) => UrutKelas::banding($a->nama, $b->nama))
                        ->map(fn (Kelas $kelas) => ['nama' => $kelas->nama, 'bagian' => $bagian[$kelas->id.'|'.$mulai][$satu->ruangan] ?? null])
                        ->values()
                        ->all(),
                    'tingkat' => $kelas->min('tingkat'),
                ];
            })
            ->sort(fn (array $a, array $b) => UrutKelas::banding($a['ruang'], $b['ruang']) ?: $a['mulai'] <=> $b['mulai'])
            ->reduce(function (Collection $gabung, array $baris) {
                $akhir = $gabung->last();

                if ($akhir && $akhir['ruang'] === $baris['ruang'] && $akhir['kelas'] === $baris['kelas']) {
                    $gabung->pop();
                    $baris = [...$akhir, 'selesai' => $akhir['selesai']->max($baris['selesai'])];
                }

                return $gabung->push($baris);
            }, collect())
            ->sort(fn (array $a, array $b) => ($a['tingkat'] ?? PHP_INT_MAX) <=> ($b['tingkat'] ?? PHP_INT_MAX)
                ?: UrutKelas::banding($a['ruang'], $b['ruang'])
                ?: $a['mulai'] <=> $b['mulai'])
            ->groupBy(fn (array $baris) => $baris['tingkat'] ?? 'lainnya')
            ->map(function (Collection $isi, int|string $tingkat) use (&$nomor) {
                return [
                    'nama' => $tingkat === 'lainnya' ? 'Lainnya' : PaketUjian::namaTingkat($tingkat),
                    'baris' => $isi
                        ->map(function (array $baris) use (&$nomor) {
                            return [
                                'nomor' => ++$nomor,
                                'waktu' => $baris['mulai']->format('H:i').' - '.$baris['selesai']->format('H:i'),
                                'ruang' => $baris['ruang'],
                                'kelas' => $baris['kelas'],
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();

        $ujian = $peserta->flatten(1)->pluck('paket.jenis_ujian')->unique()->map(fn (string $jenis) => $namaUjian[$jenis] ?? null)->filter()->implode(' / ');
        $judul = 'Absen pengawas '.$tanggal->translatedFormat('l, j F Y');

        return view('absen-pengawas', [
            'judul' => $sekolah->adalahLatihan() ? Str::replaceFirst('Absen pengawas', 'Absen pengawas simulasi', $judul) : $judul,
            'sekolah' => $sekolah->nama,
            'alamat' => trim((string) $sekolah->alamat),
            'logo' => TampilanSekolah::merek($sekolah)['logo'],
            'logoKedua' => TampilanSekolah::alamatBerkas(TampilanSekolah::isi($sekolah)['logo_kedua']),
            'hari' => $tanggal->translatedFormat('l, j F Y'),
            'ujian' => $ujian,
            'tahunPelajaran' => $ruang->first()?->tahunAjaran->nama,
            'kelompok' => $kelompok,
            'tinggiBaris' => self::tinggiBarisAbsen($kelompok),
        ]);
    }

    // Lega dulu: satu lembar kalau barisnya masih paling pendek 7 mm, selain
    // itu dua lembar dengan baris selega mungkin (paling tinggi 9 mm, paling
    // pendek 6,5 mm). Baris yang kelasnya terlipat lebih tinggi dari yang lain
    // (9,5 mm untuk dua baris tulisan), jadi tinggi bersama dicari yang
    // jumlahnya masih muat. Satu baris disisihkan di dua lembar karena baris
    // yang tidak muat pindah utuh. Semua hitungan dalam persepuluh milimeter.
    private static function tinggiBarisAbsen(Collection $kelompok): float
    {
        $alami = $kelompok
            ->flatMap(fn (array $satu) => $satu['baris'])
            ->map(fn (array $baris) => 15 + 40 * max(1, (int) ceil(mb_strlen(collect($baris['kelas'])
                ->map(fn (array $kelas) => $kelas['nama'].($kelas['bagian'] ? ' ('.$kelas['bagian'].')' : ''))
                ->implode(', ')) / self::ABSEN_HURUF_KELAS)));
        $pemisah = $kelompok->count() > 1 ? $kelompok->count() * 65 : 0;
        $muat = fn (int $tinggi, int $ruang) => $alami->sum(fn (int $dasar) => max($tinggi, $dasar)) + $pemisah <= $ruang;

        $satuLembar = self::ABSEN_HALAMAN_PERTAMA_MM * 10;
        $duaLembar = (self::ABSEN_HALAMAN_PERTAMA_MM + self::ABSEN_HALAMAN_KEDUA_MM - 9) * 10;

        foreach (range(90, 70) as $tinggi) {
            if ($muat($tinggi, $satuLembar)) {
                return $tinggi / 10;
            }
        }

        foreach (range(90, 65) as $tinggi) {
            if ($muat($tinggi, $duaLembar)) {
                return $tinggi / 10;
            }
        }

        return 6.5;
    }

    // Mulai tanggal jadwal ini ke depan, bukan semua jadwal ruang itu, supaya
    // lembar UTS bulan lalu di ruang yang sama tidak ikut tercetak saat
    // mencetak UAS. Ruangnya dicocokkan lewat nama yang sama persis.
    public function daftarHadirRuang(Request $request, SesiUjian $sesi): View
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator && WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        $semua = SesiUjian::where('tahun_ajaran_id', $sesi->tahun_ajaran_id)
            ->bukanUlangan()
            ->where('ruangan', $sesi->ruangan)
            ->whereDate('jadwal_mulai', '>=', $sesi->jadwal_mulai->toDateString())
            ->orderBy('jadwal_mulai')
            ->get();

        return $this->cetakDaftarHadir($request, 'Daftar hadir '.$sesi->ruangan, $semua, ! $orang->sekolah->pakaiPengawas());
    }

    // Peserta semua ruang dibaca satu query, supaya cetak 20 ruang sehari
    // tidak jadi puluhan query. Ruang tanpa siswa dilewati.
    //
    // Ruang tanpa pengawas terbuka sendiri dengan semua siswa dianggap hadir,
    // padahal tidak ada yang melihat siapa yang datang. Kolom kehadirannya
    // dibiarkan kosong untuk diisi tangan, sama dengan sebelum sesi dibuka.
    private function cetakDaftarHadir(Request $request, string $judul, EloquentCollection $sesi, bool $tanpaPengawas, ?array $tabHari = null): View
    {
        $sekolah = $request->user()->sekolah;

        $sesi->load(['pengawas:id,nama', 'tahunAjaran:id,nama,semester']);

        $peserta = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->with([
                'siswa:id,nama,nomor_induk',
                'siswa.kelas' => fn ($kelas) => $kelas->whereIn('tahun_ajaran_id', $sesi->pluck('tahun_ajaran_id')->unique()),
                'paket:id,mapel_id,jenis_ujian',
                'paket.mapel:id,nama',
            ])
            ->get();

        $absen = AbsenKelas::nomor($peserta->flatMap(fn (PesertaUjian $satu) => $satu->siswa->kelas->pluck('id')));
        $peserta = $peserta->groupBy('sesi_id');
        $nomorSesi = NomorSesi::untuk($sesi);
        $namaUjian = [...TampilanSekolah::namaLengkap($sekolah), PaketUjian::ULANGAN => 'Ulangan harian'];

        $ruang = $sesi
            ->filter(fn (SesiUjian $satu) => $peserta->has($satu->id))
            ->map(fn (SesiUjian $satu) => [
                'sesi' => $satu,
                'nomorSesi' => $nomorSesi[$satu->id],
                'tahunPelajaran' => $satu->tahunAjaran->nama,
                'lembar' => self::lembarRuang($satu, $peserta[$satu->id], $absen, $tanpaPengawas)
                    ->map(fn ($lembar) => [...$lembar, 'ujian' => $namaUjian[$lembar['jenis']] ?? '']),
                'pengawas' => $satu->pengawas?->nama,
            ])
            ->values();

        // Tab jenjang, keputusan pemilik produk 1 Desember 2026, supaya
        // operator bisa mencetak Kelas X dulu lalu XI. Berupa alamat
        // (?jenjang=), bukan menyembunyikan lembar di layar, jadi yang
        // tercetak memang hanya yang dikirim.
        $kunci = self::kunciJenjang($ruang);
        $jenjang = $kunci->containsStrict($request->query('jenjang')) ? $request->query('jenjang') : null;

        $tab = fn (?string $nilai, string $label) => [
            'label' => $label,
            'lembar' => self::saringJenjang($ruang, $nilai)->sum(fn ($satu) => $satu['lembar']->count()),
            'alamat' => $nilai === null ? $request->fullUrlWithoutQuery(['jenjang']) : $request->fullUrlWithQuery(['jenjang' => $nilai]),
            'aktif' => $nilai === $jenjang,
        ];

        if ($jenjang !== null) {
            $judul .= ' '.self::namaJenjang($jenjang);
        }

        // Kop dibuat lebih padat atas permintaan pemilik produk 28 November
        // 2026: logo kedua di kanan, nama ujian dan tahun pelajaran, lalu
        // alamat sekolah yang diisi operator.
        return view('daftar-hadir', [
            // Judul jadi nama berkas PDF, jadi daftar hadir simulasi
            // menyebutnya, keputusan pemilik produk 29 November 2026.
            'judul' => $sekolah->adalahLatihan() ? Str::replaceFirst('Daftar hadir', 'Daftar hadir simulasi', $judul) : $judul,
            'sekolah' => $sekolah->nama,
            'alamat' => trim((string) $sekolah->alamat),
            'logo' => TampilanSekolah::merek($sekolah)['logo'],
            'logoKedua' => TampilanSekolah::alamatBerkas(TampilanSekolah::isi($sekolah)['logo_kedua']),
            'tab' => array_values(array_filter([
                $kunci->count() > 1 ? [
                    'label' => 'Jenjang',
                    'pilihan' => [
                        $tab(null, 'Semua'),
                        ...$kunci->map(fn (string $satu) => $tab($satu, self::namaJenjang($satu))),
                    ],
                ] : null,
                $tabHari,
            ])),
            'ruang' => self::saringJenjang($ruang, $jenjang),
        ]);
    }

    // Kunci jenjang tiap lembar: tingkatnya sebagai teks, atau lainnya untuk
    // lembar tanpa siswa berkelas. Urut jenjang, lainnya paling akhir.
    private static function kunciJenjang(Collection $ruang): Collection
    {
        return $ruang
            ->flatMap(fn ($satu) => $satu['lembar']->pluck('tingkat'))
            ->unique()
            ->sortBy(fn (?int $tingkat) => $tingkat ?? PHP_INT_MAX)
            ->map(fn (?int $tingkat) => $tingkat === null ? 'lainnya' : (string) $tingkat)
            ->values();
    }

    private static function saringJenjang(Collection $ruang, ?string $jenjang): Collection
    {
        if ($jenjang === null) {
            return $ruang;
        }

        return $ruang
            ->map(fn ($satu) => [...$satu, 'lembar' => $satu['lembar']
                ->filter(fn ($lembar) => ($lembar['tingkat'] === null ? 'lainnya' : (string) $lembar['tingkat']) === $jenjang)
                ->values()])
            ->filter(fn ($satu) => $satu['lembar']->isNotEmpty())
            ->values();
    }

    private static function namaJenjang(string $kunci): string
    {
        return $kunci === 'lainnya' ? 'Lainnya' : PaketUjian::namaTingkat((int) $kunci);
    }

    // Satu mapel satu lembar, keputusan pemilik produk 18 November 2026,
    // karena daftar hadir sekolah diarsipkan per mapel yang diujikan. Ruang
    // satu mapel tetap selembar walaupun kelasnya lebih dari satu.
    //
    // Nomornya baris buku absen seisi kelas lewat AbsenKelas, keputusan pemilik
    // produk 30 November 2026, jadi siswa yang ujian mapel lain meninggalkan
    // celah dan ruang kedua kelas yang dibagi melanjutkan nomornya. Dulu tiap
    // lembar bernomor ulang dari 1, dan kelas yang dibagi di absen 15 tertulis
    // sampai 14 kalau satu siswa di baris itu ujian agama lain.
    //
    // Urutannya kembar dengan kelompokkanHadir di resources/js/hadir.js, yang
    // memberi nomor di papan pantau, jadi tanpa membedakan huruf besar dan
    // angka dibaca sebagai angka. Dulu pembanding bawaan PHP menaruh ANDI
    // SAPUTRA sebelum Ahmad Fauzi dan nomornya tertukar.
    private static function lembarRuang(SesiUjian $sesi, Collection $peserta, array $absen, bool $tanpaPengawas): Collection
    {
        $dibuka = ! $tanpaPengawas && $sesi->status !== 'terjadwal';

        return $peserta
            ->map(function (PesertaUjian $satu) use ($sesi, $absen, $dibuka) {
                $kelas = $satu->siswa->kelas->firstWhere('tahun_ajaran_id', $sesi->tahun_ajaran_id);

                return [
                    'absen' => $kelas ? ($absen[$kelas->id][$satu->siswa_id] ?? null) : null,
                    'nisn' => $satu->siswa->nomor_induk,
                    'nama' => $satu->siswa->nama,
                    'kelas' => $kelas?->nama ?? '',
                    'tingkat' => $kelas?->tingkat,
                    'mapel' => $satu->paket->mapel->nama,
                    'jenis' => $satu->paket->jenis_ujian,
                    'tidak_hadir' => $dibuka && ! $satu->hadir,
                    'dari_rumah' => $satu->dari_rumah,
                ];
            })
            ->sortBy([
                fn ($a, $b) => strnatcasecmp($a['mapel'], $b['mapel']),
                fn ($a, $b) => strnatcasecmp($a['kelas'], $b['kelas']),
                fn ($a, $b) => ($a['absen'] ?? PHP_INT_MAX) <=> ($b['absen'] ?? PHP_INT_MAX),
                fn ($a, $b) => strnatcasecmp($a['nama'], $b['nama']),
            ])
            ->groupBy('mapel')
            ->map(function ($isi, $mapel) use ($dibuka) {
                $hadir = $dibuka ? $isi->where('tidak_hadir', false)->count() : null;

                return [
                    'mapel' => $mapel,
                    'jenis' => $isi->first()['jenis'],
                    // Kelas yang duduk di ruang itu untuk lembar ini, urut
                    // seperti tabelnya. Permintaan pemilik produk 28 November
                    // 2026, karena nama ruang bisa Lab 1 atau ruang campur
                    // jenjang dan tidak lagi menunjukkan kelasnya.
                    'kelas' => $isi->pluck('kelas')->filter()->unique()->implode(', '),
                    // Jenjang terkecil pesertanya untuk tab jenjang halaman
                    // cetak. Lembar campur jenjang masuk satu tab saja, supaya
                    // mencetak X, XI, XII berurutan tidak menggandakan kertas.
                    'tingkat' => $isi->pluck('tingkat')->filter()->min(),
                    'peserta' => $isi->values(),
                    'jumlah' => $isi->count(),
                    'hadir' => $hadir,
                    'tidakHadir' => $dibuka ? $isi->count() - $hadir : null,
                    // Baris dibagi rata supaya satu lembar muat selembar A4. Di
                    // bawah 5 mm tanda tangan tidak muat lagi, jadi mapel yang
                    // lebih besar lanjut ke kertas kedua.
                    'tinggiBaris' => max(5, min(9, floor(self::RUANG_BARIS_MM / max(1, $isi->count()) * 10) / 10)),
                ];
            })
            ->values();
    }

    public function tutup(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $orang = $request->user();

        abort_unless(WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        // Tombolnya hanya ada di ruang berjalan, tapi kiriman langsung dulu
        // diterima. Ruangnya tertutup tanpa daftar hadir, dan Buka lagi
        // sesudahnya membuat semua siswanya tidak hadir.
        if ($sesi->status === 'terjadwal') {
            return back()->with('pesan', 'Ruang ini belum dibuka.');
        }

        // Tombolnya sudah mati sebelum jamnya, tapi halaman yang lama terbuka
        // bisa basi. Ruang yang sudah ditutup tetap boleh ditutup ulang.
        $mulai = TutupSesi::tutupMulai($orang, $sesi);

        if ($sesi->status === 'berjalan' && $mulai?->isFuture()) {
            return back()->with('pesan', 'Sesi baru bisa ditutup mulai pukul '.$mulai->format('H:i').'.');
        }

        $tertahan = TutupSesi::tutup($sesi);

        // Pengawas dari link kehilangan papan pantau begitu ruangnya ditutup.
        // Kalau sekolah punya link bersama, ia diantar ke sana dengan kartu
        // ruang jam berikutnya, juga kalau datang lewat link per ruang, karena
        // pengawas di sekolah pemilik produk berpindah ruang tiap jam.
        // Keputusan 2 Desember 2026. Tanpa link bersama ia ke halaman linknya
        // yang menulis sesi sudah selesai.
        if ($orang->peran === Peran::Pengawas) {
            $bersama = $orang->sekolah->kunci_pengawas;

            return redirect($bersama === null
                ? self::alamatLink($orang, $sesi)
                : LinkPengawas::bersama($bersama).'?selesai='.$sesi->id);
        }

        return back()->with('berhasil', $tertahan->isEmpty()
            ? 'Sesi ditutup. Token sudah tidak berlaku.'
            : 'Sesi ditutup. '.$tertahan->count().' siswa yang waktunya habis ikut dikumpulkan.');
    }

    // Ruang yang salah dipegang atau tidak sengaja ditutup pengawas, lihat
    // App\Support\PulihkanRuang.
    public function pulihkan(PulihkanRuangRequest $request, SesiUjian $sesi): RedirectResponse
    {
        return back()->with(PulihkanRuang::pulihkan($sesi, $request->boolean('kosongkan_pengawas', true)));
    }
}
