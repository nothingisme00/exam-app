<?php

namespace App\Support;

use App\Models\Jawaban;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Halaman utama guru menjawab sekarang harus apa, karena guru memakai
// aplikasi ini beberapa kali setahun dan pasti lupa caranya setiap kali.
// Sejak 19 November 2026 di atasnya ada kartu paket milik guru, tiap kartu
// satu tautan ke paketnya, jadi tetap bisa ditindaklanjuti dari kartunya.
class PekerjaanGuru
{
    public const KARTU_PAKET = 6;

    public static function untuk(Pengguna $guru): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return [];
        }

        // Tagihan kirim buku nilai dan rapor wali kelas sempat ada di sini
        // 19 November 2026 dan dibatalkan pemilik produk di hari yang sama.
        // Jangan dikembalikan tanpa bertanya.
        return [
            ...self::paketDikembalikan($guru, $tahun),
            ...self::hasilUjian($guru, $tahun),
            ...self::belumAdaPaket($guru, $tahun),
            ...self::setoranSoal($guru, $tahun),
        ];
    }

    // Kartu paket di beranda guru, mengikuti gambar contoh pemilik produk 4
    // Desember 2026: lima langkah dari soal disusun sampai nilai dirilis, lalu
    // tiga angka. Paket pertama adalah paket milik pekerjaan paling atas,
    // supaya kartu dan Langkah berikutnya membicarakan hal yang sama. Paket
    // selesai tetap ada di menu Paket ujian.
    public static function paketSaya(Pengguna $guru, Collection $jadwal, ?int $dulu = null): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return ['daftar' => [], 'jumlah' => 0];
        }

        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->where('status', '!=', 'selesai')
            ->with('mapel:id,kode,nama')
            ->withCount([
                'soal',
                'peserta as jumlah_peserta',
                'peserta as dikumpulkan' => fn ($isi) => $isi->where('status', 'dikumpulkan'),
                'peserta as belum_dirilis' => fn ($isi) => $isi->where('status', 'dikumpulkan')->where('dirilis', false),
                'soal as jumlah_esai' => fn ($isi) => $isi->where('jenis', 'esai'),
                // Siswa di bawah KKM paket, 8 Desember 2026. KKM kosong
                // membuat perbandingannya null, jadi hitungannya nol.
                'peserta as di_bawah_kkm' => fn ($isi) => $isi->where('status', 'dikumpulkan')
                    ->whereColumn('peserta_ujian.nilai', '<', 'paket_ujian.kkm'),
            ])
            ->withAvg(['peserta as rata_rata' => fn ($isi) => $isi->where('status', 'dikumpulkan')], 'nilai')
            ->orderByRaw('case when id = ? then 0 else 1 end', [$dulu ?? 0])
            ->orderByRaw("case status when 'draf' then 0 when 'diajukan' then 1 else 2 end")
            ->orderByDesc('id')
            ->get();
        $tampil = $paket->take(self::KARTU_PAKET);
        $segel = SegelPaket::tersegelBanyak($tampil);
        $kelas = self::rekapKelas($tampil->filter(fn (PaketUjian $satu) => $satu->dikumpulkan > 0 && ! $segel->get($satu->id, false)), $tahun);
        $sebutan = TampilanSekolah::sebutan($guru->sekolah);
        $namaLengkap = TampilanSekolah::namaLengkap($guru->sekolah) + [PaketUjian::ULANGAN => 'Ulangan harian'];

        return [
            'jumlah' => $paket->count(),
            'daftar' => $tampil->map(function (PaketUjian $satu) use ($jadwal, $segel, $sebutan, $namaLengkap, $kelas) {
                $pertama = $jadwal->firstWhere('paket_id', $satu->id);
                $diujikan = $satu->dikumpulkan > 0 && KoreksiEsai::alasanBelumBisa($satu) === null;
                $esaiBelum = $diujikan ? self::esaiBelum($satu) : null;

                return [
                    'id' => $satu->id,
                    'label' => $satu->labelJudul($namaLengkap[$satu->jenis_ujian] ?? $satu->jenis_ujian),
                    'judul' => $satu->judulMapel(),
                    'singkat' => $satu->namaSingkat($sebutan),
                    'meta' => implode(' · ', array_filter([
                        $pertama ? $pertama['mulai']->translatedFormat('j M, H:i') : null,
                        $pertama ? JadwalGuru::isi($pertama) : null,
                        $satu->soal_count.' soal',
                    ])),
                    'langkah' => self::langkah($satu, $pertama, $diujikan, $esaiBelum),
                    'angka' => [
                        'rata_rata' => $satu->rata_rata === null ? null : round((float) $satu->rata_rata, 2),
                        'dikumpulkan' => $satu->dikumpulkan,
                        'peserta' => $satu->jumlah_peserta,
                        'esai_belum' => $esaiBelum,
                        'kkm' => $satu->kkm,
                        'di_bawah_kkm' => $satu->kkm === null ? null : $satu->di_bawah_kkm,
                    ],
                    // Rekap per kelas, urut rata-rata terendah sesuai gambar
                    // contoh. Kosong sebelum ada yang mengumpulkan.
                    'kelas' => $kelas->get($satu->id, []),
                    'rekap' => $satu->dikumpulkan > 0 && ! $segel->get($satu->id, false) ? '/guru/hasil/'.$satu->id.'/rekap' : null,
                    // Paket yang sudah ada yang mengumpulkan rumahnya rekap.
                    // Ulangan harian yang sudah dijadwalkan disegel sampai jam
                    // ulangan, jadi rumahnya halaman Jadwal, sama dengan
                    // daftar Paket ujian.
                    'alamat' => match (true) {
                        $satu->dikumpulkan > 0 && ! $segel->get($satu->id, false) => '/guru/hasil/'.$satu->id.'/rekap',
                        $satu->jenis_ujian === PaketUjian::ULANGAN && $satu->status !== 'draf' => '/guru/paket/'.$satu->id.'/jadwal',
                        default => '/guru/paket/'.$satu->id,
                    },
                ];
            })->values()->all(),
        ];
    }

    // Enam langkah satu paket, mengikuti gambar contoh pemilik produk 8
    // Desember 2026 (dulu lima). Yang sekarang adalah langkah pertama yang
    // belum selesai, sisanya belum. Siap dirilis dan Dirilis sama sama selesai
    // begitu nilainya dirilis, jadi Siap dirilis yang tertulis sekarang selama
    // nilainya menunggu guru.
    private static function langkah(PaketUjian $paket, ?array $pertama, bool $diujikan, ?int $esaiBelum): array
    {
        $ulangan = $paket->jenis_ujian === PaketUjian::ULANGAN;
        $dikirim = $paket->status !== 'draf';
        $disetujui = in_array($paket->status, ['terkunci', 'selesai'], true);
        $dikoreksi = $diujikan && $esaiBelum === 0;
        $dirilis = $dikoreksi && $paket->belum_dirilis === 0;

        $daftar = [
            [
                'judul' => 'Draf',
                'keterangan' => $paket->soal_count.($paket->jumlah_soal_ditulis ? '/'.$paket->jumlah_soal_ditulis : '').' soal',
                'selesai' => $dikirim,
            ],
            [
                'judul' => $ulangan ? 'Dijadwalkan' : 'Disetujui',
                'keterangan' => match (true) {
                    $disetujui => $ulangan ? 'Sudah dijadwalkan' : 'Paket final',
                    $dikirim => 'Menunggu operator',
                    $paket->dikembalikan() => 'Dikembalikan',
                    default => $ulangan ? 'Belum dijadwalkan' : 'Belum dikirim',
                },
                'selesai' => $disetujui,
            ],
            [
                'judul' => 'Diujikan',
                'keterangan' => $pertama ? $pertama['mulai']->translatedFormat('j M, H:i') : 'Belum dijadwalkan',
                'selesai' => $diujikan,
            ],
            [
                'judul' => 'Dikoreksi',
                'keterangan' => match (true) {
                    $paket->jumlah_esai === 0 => 'Tanpa esai',
                    ! $diujikan => 'Sesudah ujian',
                    $esaiBelum > 0 => $esaiBelum.' menunggu',
                    default => $paket->dikumpulkan.' siswa',
                },
                'selesai' => $dikoreksi,
            ],
            [
                'judul' => 'Siap dirilis',
                'keterangan' => $dikoreksi ? 'Menunggu Anda' : 'Sesudah koreksi',
                'selesai' => $dirilis,
            ],
            [
                'judul' => 'Dirilis',
                'keterangan' => $dirilis ? 'Siswa bisa melihat nilai' : 'Belum dirilis',
                'selesai' => $dirilis,
            ],
        ];

        $sekarang = collect($daftar)->search(fn (array $satu) => ! $satu['selesai']);

        return collect($daftar)->map(fn (array $satu, int $urut) => [
            'judul' => $satu['judul'],
            'keterangan' => $satu['keterangan'],
            'keadaan' => $satu['selesai'] ? 'selesai' : ($urut === $sekarang ? 'sekarang' : 'belum'),
        ])->all();
    }

    // Rekap per kelas tiap paket, satu query untuk semua paket kartu. Siswa
    // dihitung berbeda, karena siswa susulan punya dua baris di satu paket.
    // Kelas dibaca di tahun ajaran aktif, sama dengan kartu paketnya.
    private static function rekapKelas(Collection $paket, TahunAjaran $tahun): Collection
    {
        if ($paket->isEmpty()) {
            return collect();
        }

        $kkm = $paket->pluck('kkm', 'id');

        return DB::table('peserta_ujian as pu')
            ->join('anggota_kelas as ak', 'ak.siswa_id', '=', 'pu.siswa_id')
            ->join('kelas as k', fn ($join) => $join->on('k.id', '=', 'ak.kelas_id')->where('k.tahun_ajaran_id', $tahun->id))
            ->join('paket_ujian as p', 'p.id', '=', 'pu.paket_id')
            ->whereIn('pu.paket_id', $paket->pluck('id'))
            ->groupBy('pu.paket_id', 'k.id', 'k.nama', 'k.tingkat')
            ->selectRaw("pu.paket_id, k.nama, k.tingkat,
                count(distinct pu.siswa_id) as peserta,
                count(distinct pu.siswa_id) filter (where pu.status = 'dikumpulkan') as dikumpulkan,
                avg(pu.nilai) filter (where pu.status = 'dikumpulkan') as rata_rata,
                count(*) filter (where pu.status = 'dikumpulkan' and pu.nilai < p.kkm) as di_bawah_kkm")
            ->get()
            ->groupBy('paket_id')
            ->map(fn ($baris, $paketId) => $baris
                ->map(fn ($satu) => [
                    'nama' => $satu->nama,
                    'peserta' => (int) $satu->peserta,
                    'dikumpulkan' => (int) $satu->dikumpulkan,
                    'rata_rata' => $satu->rata_rata === null ? null : round((float) $satu->rata_rata, 2),
                    'di_bawah_kkm' => $kkm[$paketId] === null ? null : (int) $satu->di_bawah_kkm,
                ])
                ->sort(fn ($a, $b) => [$a['rata_rata'] === null, $a['rata_rata']] <=> [$b['rata_rata'] === null, $b['rata_rata']]
                    ?: strnatcasecmp($a['nama'], $b['nama']))
                ->values()
                ->all());
    }

    // Tiga ujian terdekat yang belum mulai, untuk kotak Ujian berikutnya di
    // bawah kalender beranda guru, 8 Desember 2026.
    public static function berikutnya(Collection $jadwal): array
    {
        return $jadwal
            ->filter(fn (array $satu) => $satu['mulai']->isFuture())
            ->take(3)
            ->map(fn (array $satu) => [
                'judul' => $satu['singkat'],
                'kapan' => $satu['mulai']->translatedFormat('D, j M · H:i'),
                'isi' => JadwalGuru::isi($satu),
            ])
            ->values()
            ->all();
    }

    // Aktivitas terbaru di beranda guru, 8 Desember 2026. Aplikasi tidak
    // mencatat aktivitas, jadi disusun dari data paket yang sudah ada: tanggal
    // dikirim, dikembalikan, disetujui, jam ujian yang sudah lewat, dan esai
    // yang sudah selesai dikoreksi (bertanggal skor terakhir). Paling banyak
    // lima, terbaru di atas.
    public static function aktivitas(Pengguna $guru, Collection $jadwal): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return [];
        }

        $sebutan = TampilanSekolah::sebutan($guru->sekolah);
        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->with('mapel:id,kode,nama')
            ->withCount([
                'soal',
                'peserta as dikumpulkan' => fn ($isi) => $isi->where('status', 'dikumpulkan'),
                'soal as jumlah_esai' => fn ($isi) => $isi->where('jenis', 'esai'),
            ])
            ->get()
            ->keyBy('id');
        $kejadian = [];

        foreach ($paket as $satu) {
            $nama = $satu->namaSingkat($sebutan);
            $ulangan = $satu->jenis_ujian === PaketUjian::ULANGAN;

            foreach ([
                ['diajukan_pada', 'Paket dikirim ke operator', $nama.' · '.$satu->soal_count.' soal'],
                ['dikembalikan_pada', 'Paket dikembalikan operator', $nama],
                ['dikunci_pada', $ulangan ? 'Ulangan dijadwalkan' : 'Paket ujian disetujui', $nama.' · '.$satu->soal_count.' soal'],
            ] as [$kolom, $judul, $isi]) {
                if ($satu->{$kolom}) {
                    $kejadian[] = ['judul' => $judul, 'isi' => $isi, 'waktu' => CarbonImmutable::parse($satu->{$kolom})];
                }
            }

            // Esai selesai hanya kalau ujiannya sudah boleh dikoreksi dan
            // tidak ada lagi yang menunggu, bertanggal skor terakhir.
            if ($satu->jumlah_esai > 0 && $satu->dikumpulkan > 0 && $satu->jawaban_dibuang_pada === null
                && KoreksiEsai::alasanBelumBisa($satu) === null && self::esaiBelum($satu) === 0) {
                $terakhir = Jawaban::whereIn('soal_id', $satu->soal()->where('jenis', 'esai')->select('soal.id'))
                    ->whereIn('peserta_id', $satu->peserta()->where('status', 'dikumpulkan')->select('id'))
                    ->max('diperbarui_pada');

                if ($terakhir) {
                    $kejadian[] = [
                        'judul' => 'Semua esai selesai dikoreksi',
                        'isi' => $nama.' · '.$satu->dikumpulkan.' siswa',
                        'waktu' => CarbonImmutable::parse($terakhir),
                    ];
                }
            }
        }

        foreach ($jadwal->filter(fn (array $satu) => $satu['mulai']->isPast()) as $satu) {
            $kejadian[] = [
                'judul' => 'Ujian dilaksanakan',
                'isi' => $satu['singkat'].' · '.JadwalGuru::isi($satu),
                'waktu' => $satu['mulai'],
            ];
        }

        return collect($kejadian)
            ->sortByDesc(fn (array $satu) => $satu['waktu']->getTimestamp())
            ->take(5)
            ->map(fn (array $satu) => [
                'judul' => $satu['judul'],
                'isi' => $satu['isi'],
                'kapan' => $satu['waktu']->translatedFormat('j M, H:i'),
            ])
            ->values()
            ->all();
    }

    // Angka kecil di atas beranda, sejak 4 Desember 2026. Siswa dihitung dari
    // yang sudah dijadwalkan di paket guru, bukan siswa sasaran, karena
    // sasaran UTS dan UAS kelas yang sama akan terhitung dua kali.
    public static function angka(Pengguna $guru): ?array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return null;
        }

        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->with('mapel:id,kode')
            ->withCount('soal')
            ->get(['id', 'mapel_id']);

        return [
            'paket' => $paket->count(),
            'soal' => (int) $paket->sum('soal_count'),
            'siswa' => PesertaUjian::whereIn('paket_id', $paket->pluck('id'))->distinct()->count('siswa_id'),
            // Untuk kotak nama di kanan atas, misalnya Guru KKA.
            'mapel' => $paket->pluck('mapel.kode')->unique()->sort()->values()->all(),
        ];
    }

    // Satu tagihan per jenis ujian yang targetnya sudah ditetapkan operator
    // tetapi belum punya satu paket pun dari guru ini. Satu paket sudah cukup,
    // karena aplikasi tidak tahu guru mengajar mapel apa saja. Tanpa target
    // guru belum bisa membuat paket, jadi tidak ditagih.
    private static function belumAdaPaket(Pengguna $guru, TahunAjaran $tahun): array
    {
        $sudahAda = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->distinct()
            ->pluck('jenis_ujian');
        $sebutan = TampilanSekolah::sebutan($guru->sekolah);

        return PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('jumlah_soal_ditulis')
            ->whereNotIn('jenis_ujian', $sudahAda)
            ->orderBy('tenggat')
            ->get()
            ->map(fn (PeriodeSetoran $periode) => [
                'jenis' => 'paket_baru',
                'judul' => 'Buat paket '.($sebutan[$periode->jenis_ujian] ?? $periode->jenis_ujian),
                'diminta' => $periode->jumlah_soal_ditulis,
                ...self::tenggat($periode->tenggat),
                'alamat' => '/guru/paket/baru?jenis='.$periode->jenis_ujian,
                'tombol' => 'Buat paket',
            ])
            ->all();
    }

    private static function tenggat($tenggat): array
    {
        return [
            'sisa_hari' => $tenggat ? (int) now()->startOfDay()->diffInDays($tenggat, false) : null,
            'tenggat' => $tenggat?->translatedFormat('j F Y'),
        ];
    }

    // Paling atas karena guru tidak bisa melanjutkan apapun sebelum ini
    // diperbaiki.
    private static function paketDikembalikan(Pengguna $guru, TahunAjaran $tahun): array
    {
        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->where('status', 'draf')
            ->whereNotNull('dikembalikan_pada')
            ->orderByDesc('dikembalikan_pada')
            ->get()
            ->map(fn (PaketUjian $paket) => [
                'jenis' => 'dikembalikan',
                'paket_id' => $paket->id,
                'judul' => 'Paket '.$paket->nama.' dikembalikan operator',
                'catatan' => $paket->catatan_panitia,
                'alamat' => '/guru/paket/'.$paket->id,
                'tombol' => 'Perbaiki paket',
            ])
            ->all();
    }

    // Esai yang menunggu koreksi, lalu nilai yang siap dirilis. Keduanya hanya
    // sesudah ujiannya selesai, karena layar koreksi masih menolak sebelum itu.
    //
    // Esai yang belum dinilai dihitung dari pasangan siswa dan soal esai
    // dikurangi jawaban yang sudah berskor, bukan dari baris tanpa skor. Baris
    // esai yang dikosongkan siswa baru dibuat saat daftar Hasil dibuka, jadi
    // dulu beranda tidak menghitungnya dan bisa menyebut nilai siap dirilis.
    private static function hasilUjian(Pengguna $guru, TahunAjaran $tahun): array
    {
        $koreksi = [];
        $rilis = [];

        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->whereNull('jawaban_dibuang_pada')
            ->withCount([
                'peserta as dikumpulkan' => fn ($isi) => $isi->where('status', 'dikumpulkan'),
                'peserta as belum_dirilis' => fn ($isi) => $isi->where('status', 'dikumpulkan')->where('dirilis', false),
                'soal as jumlah_esai' => fn ($isi) => $isi->where('jenis', 'esai'),
            ])
            ->get();

        foreach ($paket as $satu) {
            if ($satu->dikumpulkan === 0 || KoreksiEsai::alasanBelumBisa($satu) !== null) {
                continue;
            }

            $belum = self::esaiBelum($satu);

            if ($belum > 0) {
                $koreksi[] = [
                    'jenis' => 'koreksi',
                    'paket_id' => $satu->id,
                    'judul' => $belum.' jawaban esai menunggu koreksi',
                    'paket' => $satu->nama,
                    'jumlah' => $belum,
                    'alamat' => '/guru/hasil/'.$satu->id.'/koreksi',
                    'tombol' => 'Mulai koreksi',
                ];
            } elseif ($satu->belum_dirilis > 0) {
                $rilis[] = [
                    'jenis' => 'rilis',
                    'paket_id' => $satu->id,
                    'judul' => 'Nilai '.$satu->nama.' siap dirilis',
                    'paket' => $satu->nama,
                    'jumlah' => $satu->belum_dirilis,
                    'alamat' => '/guru/hasil/'.$satu->id.'/rekap',
                    'tombol' => 'Buka rekap',
                ];
            }
        }

        return [...$koreksi, ...$rilis];
    }

    // Esai yang belum diberi skor, dari pasangan siswa yang mengumpulkan dan
    // soal esai dikurangi jawaban esai yang sudah berskor. Satu rumus untuk
    // pekerjaan koreksi dan kartu paket, jadi keduanya tidak berbeda
    // pendapat. Paket wajib membawa hitungan dikumpulkan dan jumlah_esai.
    private static function esaiBelum(PaketUjian $paket): int
    {
        if ($paket->jumlah_esai === 0) {
            return 0;
        }

        return $paket->dikumpulkan * $paket->jumlah_esai
            - Jawaban::whereIn('soal_id', $paket->soal()->where('jenis', 'esai')->select('soal.id'))
                ->whereIn('peserta_id', $paket->peserta()->where('status', 'dikumpulkan')->select('id'))
                ->whereNotNull('skor')
                ->count();
    }

    // Satu tagihan per paket draf yang soalnya belum mencapai target dari
    // operator. Tenggatnya dari periode setoran jenis ujian paket itu, kalau
    // sudah ditetapkan. Dulu baris pertama saja, jadi paket UAS bisa
    // bertenggat UTS.
    private static function setoranSoal(Pengguna $guru, TahunAjaran $tahun): array
    {
        $periode = PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->get()->keyBy('jenis_ujian');

        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('status', 'draf')
            ->whereNotNull('jumlah_soal_ditulis')
            ->where('dibuat_oleh', $guru->id)
            ->with('mapel:id,nama')
            ->withCount('soal')
            ->get()
            ->filter(fn (PaketUjian $paket) => $paket->soal_count < $paket->jumlah_soal_ditulis)
            ->map(function (PaketUjian $paket) use ($periode) {
                $tenggat = $periode->get($paket->jenis_ujian)?->tenggat;

                return [
                    'jenis' => 'setoran',
                    'paket_id' => $paket->id,
                    'judul' => 'Soal '.$paket->nama.' belum lengkap',
                    'mapel' => $paket->mapel->nama,
                    'terkumpul' => $paket->soal_count,
                    'diminta' => $paket->jumlah_soal_ditulis,
                    ...self::tenggat($tenggat),
                    'alamat' => '/guru/paket/'.$paket->id,
                    'tombol' => 'Tulis soal',
                ];
            })
            ->values()
            ->all();
    }
}
