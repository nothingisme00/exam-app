<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\Pengaturan;
use App\Support\PesanPembaruan;
use App\Support\TampilanSekolah;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    // Menu bilah samping. Bentuknya judul kelompok, daftar butirnya, lalu ikon
    // kelompok. Judul kosong berarti butirnya berdiri sendiri. Kelompok
    // berjudul tampil sebagai butir induk berikon yang dibuka untuk melihat
    // anaknya, keputusan pemilik produk 6 Desember 2026.
    //
    // Tiap butir berisi nama, alamat untuk tautan, pola untuk menandai menu
    // mana yang sedang dibuka, dan ikon.
    private const MENU_SUPERADMIN = [
        ['', [
            ['Beranda', '/superadmin', 'superadmin', 'beranda'],
        ]],
        ['Pelanggan', [
            ['Sekolah', '/superadmin/sekolah', 'superadmin/sekolah*', 'sekolah'],
            ['Langganan', '/superadmin/langganan', 'superadmin/langganan*', 'langganan'],
            ['Paket', '/superadmin/paket', 'superadmin/paket*', 'paket'],
        ], 'sekolah'],
        ['Sistem', [
            ['Pengaturan', '/superadmin/pengaturan', 'superadmin/pengaturan*', 'pengaturan'],
            ['Jejak', '/superadmin/jejak', 'superadmin/jejak*', 'jejak'],
        ], 'pengaturan'],
    ];

    // Nama gaya aplikasi pemerintah seperti Dapodik dan TKA, pilihan pemilik
    // produk 6 Desember 2026, menggantikan urutan kerja 3 Desember. Judul
    // halaman tujuannya ikut sama dengan nama butirnya.
    private const MENU_OPERATOR = [
        ['', [
            ['Beranda', '/operator', 'operator', 'beranda'],
        ]],
        // Kelas ikut di Siswa sejak 4 Oktober 2026, karena kelas ikut dibuat
        // saat berkas siswa diimpor.
        ['Data master', [
            ['Mata pelajaran', '/operator/mapel', 'operator/mapel*', 'mapel'],
            ['Guru', '/operator/staf', 'operator/staf*', 'guru'],
            ['Siswa', '/operator/siswa', 'operator/siswa*', 'siswa'],
        ], 'sekolah'],
        ['Manajemen ujian', [
            ['Pengumpulan soal', '/operator/setoran', 'operator/setoran*', 'setoran'],
            ['Paket soal', '/operator/paket', 'operator/paket*', 'paket'],
            ['Jadwal ujian', '/operator/sesi', 'operator/sesi*', 'sesi'],
            // Operator ikut memantau ruangan lewat papan pantau. Di kelompok
            // ini sejak rancangan Opsi A 14 Desember 2026.
            ['Pemantauan ujian', '/pengawas', 'pengawas*', 'pantau'],
        ], 'paket'],
        ['Laporan', [
            ['Hasil ujian', '/operator/hasil', 'operator/hasil*', 'hasil'],
            ['Rapor', '/operator/rapor', 'operator/rapor*', 'nilai'],
        ], 'hasil'],
        // Tahun ajaran, tampilan sekolah, langganan, dan akun berbagi satu
        // layar Pengaturan sekolah sejak 4 Oktober 2026.
        ['Pengaturan', [
            ['Pengaturan sekolah', '/operator/pengaturan', 'operator/pengaturan*', 'pengaturan'],
            ['Simulasi', '/operator/simulasi', 'operator/simulasi*', 'simulasi'],
            // Unduh dan pulihkan seluruh data sekolah, 10 Desember 2026.
            ['Cadangan data', '/operator/cadangan', 'operator/cadangan*', 'cadangan'],
        ], 'pengaturan'],
    ];

    // Empat pintu sesuai PRD bagian 11.5. Nilai ditambah 28 Oktober 2026,
    // berisi buku nilai dan, bagi wali kelas, rapor kelasnya.
    private const MENU_GURU = [
        ['', [
            ['Beranda', '/guru', 'guru', 'beranda'],
            ['Paket ujian', '/guru/paket', 'guru/paket*', 'paket'],
            ['Hasil', '/guru/hasil', 'guru/hasil*', 'hasil'],
            ['Nilai', '/guru/nilai', ['guru/nilai*', 'guru/rapor*'], 'nilai'],
        ]],
    ];

    public function share(Request $request): array
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $request->user();

        // Riwayat browser dienkripsi supaya tombol Kembali di PC lab sesudah
        // keluar tidak menampilkan halaman orang sebelumnya. Hanya lewat
        // HTTPS, karena di HTTP biasa browser tidak punya alat enkripsinya
        // dan Inertia berhenti pindah halaman.
        Inertia::encryptHistory($request->secure());

        return [
            ...parent::share($request),
            'pengguna' => $pengguna ? [
                'nama' => $pengguna->nama,
                'peran' => $pengguna->peran->value,
                'sebutan' => $pengguna->peran->label(),
            ] : null,
            'sekolah' => $pengguna?->sekolah ? [
                'nama' => $pengguna->sekolah->nama,
            ] : null,
            // Satu prop saja untuk kepala bilah samping, diputuskan server.
            // Sebelumnya layar yang memilih antara sekolah dan aplikasi lewat
            // rantai ??, dan superadmin kebagian kepala kosong karena prop
            // kosong tidak selalu sampai sebagai null.
            //
            // Sekolah tamu hanya untuk yang belum masuk. Superadmin tidak
            // punya sekolah dan tidak boleh kebagian merek sekolah manapun.
            'merek' => fn () => TampilanSekolah::merek(
                $pengguna ? $pengguna->sekolah : TampilanSekolah::tamu($request)
            ),
            'sebutan' => fn () => TampilanSekolah::sebutan($pengguna?->sekolah),
            // Dibungkus juga sejak 27 November 2026. Dulu tiap tanya papan
            // pantau guru tiap 5 detik dan cek pembaruan tiap menit, yang
            // dibalas JSON, ikut mencari tugas mengawas dan membaca pengaturan.
            'tautan' => fn () => $this->menu($request, $pengguna),
            'pengumuman' => fn () => $this->pengumuman($pengguna),
            // Kartu Ada yang baru, 19 November 2026. Hanya guru dan operator.
            'pembaruan' => fn () => PesanPembaruan::untuk($pengguna),
            // Pop up paket dikembalikan operator, 22 November 2026. Layar
            // menampilkannya sekali per pengembalian di perangkat itu, lewat
            // kunci yang memuat jam pengembaliannya.
            'paketDikembalikan' => fn () => $pengguna?->peran === Peran::Guru
                ? PaketUjian::where('dibuat_oleh', $pengguna->id)
                    ->where('status', 'draf')
                    ->whereNotNull('dikembalikan_pada')
                    ->orderBy('dikembalikan_pada')
                    ->get(['id', 'nama', 'catatan_panitia', 'dikembalikan_pada'])
                    ->map(fn (PaketUjian $paket) => [
                        'id' => $paket->id,
                        'nama' => $paket->nama,
                        'catatan' => $paket->catatan_panitia,
                        'kunci' => $paket->id.':'.$paket->dikembalikan_pada->timestamp,
                    ])
                    ->all()
                : [],
            'pesan' => fn () => $request->session()->get('pesan'),
            'berhasil' => fn () => $request->session()->get('berhasil'),
            // Alamat tombol Urungkan di kabar berhasil, misalnya sesudah soal
            // dikeluarkan dari paket.
            'urungkan' => fn () => $request->session()->get('urungkan'),
        ];
    }

    // Pengumuman tidak pernah sampai ke layar siswa. Siswa yang membacanya
    // di tengah ujian akan bertanya ke pengawas, dan satu ruangan ikut
    // terganggu.
    private function pengumuman(?Pengguna $pengguna): ?string
    {
        if ($pengguna === null || $pengguna->peran === Peran::Siswa) {
            return null;
        }

        $isi = Pengaturan::ambil('pengumuman');

        return $isi === '' ? null : $isi;
    }

    // Sesi yang dijadwalkan hari ini dan belum ditutup. Sesi kemarin tidak
    // ikut, kalau tidak tombolnya menetap sepanjang semester.
    private static function mengawasHariIni(Pengguna $guru): bool
    {
        // Rentang jam, bukan whereDate, supaya indeks jadwal_mulai terpakai.
        // Sekolah tanpa pengawas hanya menyisakan ruang ulangan harian untuk
        // guru, sama dengan WewenangPengawas, supaya butirnya tidak menuju
        // papan pantau yang menolak.
        return SesiUjian::where('pengawas_id', $guru->id)
            ->where('status', '!=', 'ditutup')
            ->whereBetween('jadwal_mulai', [today(), today()->endOfDay()])
            ->when(! $guru->sekolah->pakaiPengawas(), fn ($isi) => $isi
                ->whereHas('peserta.paket', fn ($paket) => $paket->where('jenis_ujian', PaketUjian::ULANGAN)))
            ->exists();
    }

    private function menu(Request $request, ?Pengguna $pengguna): array
    {
        $menu = match ($pengguna?->peran) {
            Peran::Superadmin => self::MENU_SUPERADMIN,
            Peran::Operator => self::MENU_OPERATOR,
            Peran::Guru => self::MENU_GURU,
            default => [],
        };

        // PRD bagian 3: pengawas bukan jenis akun melainkan penugasan.
        // Butirnya muncul dan hilang sendiri mengikuti penugasan, supaya
        // empat pintu guru tidak bertambah permanen jadi lima.
        //
        // Namanya Pengawasan, sama dengan judul halaman tujuannya, bukan
        // Pemantauan ujian seperti di menu operator. Di HP guru butir ini
        // jadi satu dari lima di nav bawah, dan nama panjang tidak muat.
        if ($pengguna?->peran === Peran::Guru && self::mengawasHariIni($pengguna)) {
            $menu[0][1][] = ['Pengawasan', '/pengawas', 'pengawas*', 'pantau'];
        }

        // Operator latihan simulasi tidak membuat simulasi dan tidak
        // mencadangkan sekolah tiruannya, alamatnya 404.
        if ($pengguna?->peran === Peran::Operator && $pengguna->sekolah?->latihan_untuk_id !== null) {
            $menu = array_map(fn (array $kelompok) => [
                $kelompok[0],
                array_values(array_filter($kelompok[1], fn (array $satu) => ! in_array($satu[1], ['/operator/simulasi', '/operator/cadangan'], true))),
                $kelompok[2] ?? null,
            ], $menu);
        }

        // Kelompok berjudul bisa dilipat di layar. Yang tinggal satu butir,
        // misalnya Pengaturan milik operator latihan, dibuang judul dan
        // ikonnya supaya tidak ada induk berisi satu butir.
        return array_map(fn (array $kelompok) => [
            'judul' => count($kelompok[1]) > 1 ? $kelompok[0] : '',
            'ikon' => count($kelompok[1]) > 1 ? ($kelompok[2] ?? null) : null,
            'butir' => array_map(fn (array $satu) => [
                'nama' => $satu[0],
                'alamat' => $satu[1],
                'sedang' => $request->is(...(array) $satu[2]),
                'ikon' => $satu[3],
            ], $kelompok[1]),
        ], $menu);
    }
}
