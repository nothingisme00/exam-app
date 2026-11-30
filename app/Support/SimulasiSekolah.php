<?php

namespace App\Support;

use App\Enums\Peran;
use App\Http\Middleware\PesertaUjianAktif;
use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Gladi bersih untuk operator, guru, pengawas, dan siswa, dibuat operator dari
// menu Simulasi. Keputusan pemilik produk 18 November 2026, diperluas 22
// November 2026 jadi operator latihan dan siswa yang disalin dari kelas asli
// pilihan operator. Sejak 28 November 2026 tiap guru dapat akun latihan, tiap
// kelas punya paket sendiri yang dipegang wali kelasnya, soal contohnya memuat
// cerita bergambar dan rumus, dan ada pantau serta laporan. Sejak 30 November
// 2026 tiap kelas satu ruang di satu jam, supaya pengawas tidak bingung link
// mana yang dipakai. Dulu dua jam per kelas.
//
// Isinya sekolah tersendiri, bukan kelas tiruan di sekolah asli, jadi daftar
// siswa, paket, buku nilai, dan rapor sekolah asli tidak tersentuh. Karena
// terpisah lewat sekolah_id, semua penjaga isolasi sekolah yang sudah ada
// berlaku tanpa diubah, dan alur latihannya sama persis dengan aslinya.
class SimulasiSekolah
{
    // Keputusan pemilik produk 22 November 2026. Menyimpan 500 akun sekitar
    // 30 detik karena bcrypt, di bawah batas 60 detik nginx.
    public const SISWA_PALING_BANYAK = 500;

    public const DURASI_MENIT = 15;

    public const DURASI_PALING_SEDIKIT = 5;

    public const DURASI_PALING_LAMA = 120;

    // Masuk lebih dari sekian menit sesudah jam mulai ruang ditulis terlambat
    // di Laporan gladi.
    public const TERLAMBAT_MENIT = 5;

    // Alamat masuk sekolah latihan. Superadmin menolak kode sekolah sungguhan
    // yang berawalan sama.
    public static function kode(Sekolah $induk): string
    {
        return 'latihan-'.$induk->id;
    }

    /** @param Collection<int, Kelas> $kelasAsli kelas sekolah asli yang dipilih operator */
    public static function siapkan(Sekolah $induk, Collection $kelasAsli, int $durasi, CarbonInterface $mulai, CarbonInterface $selesai): Sekolah
    {
        return DB::transaction(function () use ($induk, $kelasAsli, $durasi, $mulai, $selesai) {
            $latihan = Sekolah::create([
                'nama' => Str::limit('Latihan · '.$induk->nama, 150, ''),
                'aktif' => true,
                'kode' => self::kode($induk),
                'latihan_untuk_id' => $induk->id,
                // Logo tidak disalin. Menghapus logo di sekolah latihan akan
                // ikut menghapus berkas milik sekolah asli.
                'tampilan' => Arr::except($induk->tampilan ?? [], ['logo', 'logo_kedua', 'ttd_kepala']),
            ]);

            $tahunInduk = $induk->tahunAjaran()->where('aktif', true)->first();

            $tahun = TahunAjaran::create([
                'sekolah_id' => $latihan->id,
                'nama' => $tahunInduk?->nama ?? now()->year.'/'.(now()->year + 1),
                'semester' => $tahunInduk?->semester ?? 1,
                'aktif' => true,
            ]);

            $guru = self::akun($latihan, Peran::Guru, 'Guru Latihan');
            $dipakai = [$guru->identitas];

            // Tiap kelas asli disalin bernama sama, jadi satu ruang per kelas
            // seperti bawaan Jadwalkan ujian. Siswanya disalin dengan nama,
            // NISN, jurusan, dan agama asli, tetapi akunnya khusus latihan:
            // username dan kata sandi baru, supaya kartu asli tetap rahasia
            // sampai hari ujian. Akun asli tidak pernah disentuh.
            foreach ($kelasAsli as $asli) {
                $kelas = Kelas::create([
                    'sekolah_id' => $latihan->id,
                    'tahun_ajaran_id' => $tahun->id,
                    'nama' => $asli->nama,
                    'tingkat' => $asli->tingkat,
                    'jurusan' => $asli->jurusan,
                    'wali_kelas_id' => $guru->id,
                ]);

                $anggota = $asli->siswa()
                    ->orderByRaw('anggota_kelas.nomor_absen nulls last')
                    ->orderBy('nama')
                    ->get(['pengguna.id', 'nama', 'nomor_induk', 'jurusan', 'agama']);

                foreach ($anggota as $siswaAsli) {
                    $sandi = KataSandiKartu::buat();
                    $dipakai[] = KataSandiKartu::usernameBaru($latihan->id, $dipakai);

                    $siswa = Pengguna::create([
                        'sekolah_id' => $latihan->id,
                        'peran' => Peran::Siswa,
                        'nama' => $siswaAsli->nama,
                        'nomor_induk' => $siswaAsli->nomor_induk,
                        'jurusan' => $siswaAsli->jurusan,
                        'agama' => $siswaAsli->agama,
                        'identitas' => end($dipakai),
                        'kata_sandi' => $sandi,
                        'kata_sandi_kartu' => $sandi,
                    ]);

                    $kelas->siswa()->attach($siswa->id, ['nomor_absen' => $siswaAsli->pivot->nomor_absen]);
                }
            }

            self::ulangi($latihan, $durasi, $mulai, $selesai);

            return $latihan;
        });
    }

    // Ujiannya dibuat baru, akunnya tetap, jadi kartu yang sudah dicetak tetap
    // berlaku. Semua yang dibuat guru dan operator latihan ikut terbuang.
    public static function ulangi(Sekolah $latihan, int $durasi, CarbonInterface $mulai, CarbonInterface $selesai): void
    {
        DB::transaction(function () use ($latihan, $durasi, $mulai, $selesai) {
            HapusSekolah::hapusUjian($latihan);

            $tahun = $latihan->tahunAjaran()->where('aktif', true)->firstOrFail();

            // Ruang dari kelas yang punya siswa, jadi siswa yang dipindah
            // operator latihan lewat Pindah kelas ikut ke ruangnya.
            $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)
                ->whereHas('siswa')
                ->with('siswa:pengguna.id')
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get();

            if ($kelas->isEmpty()) {
                throw ValidationException::withMessages(['jadwal_mulai' => 'Kelas latihan sudah kosong. Hapus simulasi lalu buat lagi.']);
            }

            // Simulasi dari sebelum 22 November 2026 bermapel Matematika dan
            // tanpa operator latihan maupun link pengawas bersama.
            $mapel = Mapel::firstOrCreate(['sekolah_id' => $latihan->id, 'kode' => 'PU'], ['nama' => 'Pengetahuan Umum']);

            if (! $latihan->pengguna()->where('peran', Peran::Operator)->exists()) {
                self::akun($latihan, Peran::Operator, 'Operator Latihan');
            }

            // Gladi bersih mengikuti mode pengawas sekolah asli saat dibuat dan
            // saat diulang, supaya sama dengan hari ujian sungguhan. 27
            // November 2026.
            $latihan->forceFill([
                'kunci_pengawas' => $latihan->kunci_pengawas ?? LinkPengawas::kunciBersama(),
                'pakai_pengawas' => Sekolah::find($latihan->latihan_untuk_id)?->pakaiPengawas() ?? true,
            ])->save();

            // Ketentuan supaya guru latihan bisa mencoba Paket baru.
            foreach (PaketUjian::JENIS_UJIAN as $jenis) {
                PeriodeSetoran::updateOrCreate(
                    ['tahun_ajaran_id' => $tahun->id, 'jenis_ujian' => $jenis],
                    ['tenggat' => now()->addWeek()->toDateString(), 'jumlah_soal_ditulis' => 5, 'durasi_menit' => $durasi],
                );
            }

            // Guru Latihan selalu guru pertama, dibuat siapkan sebelum siswa.
            $guru = $latihan->pengguna()->where('peran', Peran::Guru)->orderBy('id')->firstOrFail();
            self::lengkapiGuru($latihan, $guru, $kelas);

            // Lembar jawaban tiap kelas dipegang wali kelasnya, keputusan
            // pemilik produk 28 November 2026, karena koreksi esai dan rilis
            // nilai hanya milik guru pembuat paket. Kelas tanpa wali dipegang
            // Guru Latihan.
            $guruAktif = $latihan->pengguna()->where('peran', Peran::Guru)->where('aktif', true)->get()->keyBy('id');
            $sebutan = TampilanSekolah::sebutan($latihan);

            $baru = function (string $jenis, string $nama, ?int $tingkat, Pengguna $pembuat, Collection $tujuan, array $lain) use ($latihan, $tahun, $mapel, $durasi) {
                $paket = PaketUjian::create([
                    'sekolah_id' => $latihan->id,
                    'tahun_ajaran_id' => $tahun->id,
                    'mapel_id' => $mapel->id,
                    'nama' => Str::limit($nama, 150, ''),
                    'jenis_ujian' => $jenis,
                    'tingkat' => $tingkat,
                    'durasi_menit' => $durasi,
                    'dibuat_oleh' => $pembuat->id,
                    'status' => 'draf',
                    ...$lain,
                ]);
                $paket->kelas()->attach($tujuan->pluck('id'));

                return $paket;
            };

            // Paket kosong untuk Guru Latihan mencoba menulis soal. Dibuat
            // lebih dulu, karena judul kartu ujian membaca jenis paket
            // terbaru. Jenjangnya hanya kalau semua kelas satu jenjang, sama
            // dengan aturan paket guru.
            $jenjang = $kelas->pluck('tingkat')->unique();
            $tingkat = $jenjang->count() === 1 ? $jenjang->first() : null;
            $baru('UAS', $sebutan['UAS'].' - '.$mapel->nama.($tingkat ? ' - '.PaketUjian::namaTingkat($tingkat) : ''), $tingkat, $guru, $kelas, ['jumlah_soal_ditulis' => 5]);

            // Nama berkas gambar adalah sidik isinya, jadi semua paket dan
            // simulasi berikutnya memakai berkas yang sama.
            $gambar = collect(range(1, 4))->mapWithKeys(fn (int $diwarnai) => [$diwarnai => self::gambarKue($diwarnai)]);
            // Jam selesai ruang dipilih operator sejak 30 November 2026, paling
            // cepat sesudah durasi habis, misalnya 07.00 sampai 08.00 dengan
            // durasi 30 menit. Siswa hanya bisa mulai sampai jam itu, dan yang
            // sudah mulai tetap mendapat durasi penuh, sama dengan hari ujian.
            // Bukan kelonggaran diam diam seperti 15 menit sebelum 29
            // November, yang membuat pemilik produk membaca durasi 75 menit
            // dengan jam 14.45 - 16.15 sebagai salah.
            foreach ($kelas as $satu) {
                $pemegang = $guruAktif->get($satu->wali_kelas_id) ?? $guru;
                $paket = $baru('UTS', $sebutan['UTS'].' - '.$mapel->nama.' - '.$satu->nama, $satu->tingkat, $pemegang, collect([$satu]), [
                    'tampilkan_nilai' => true,
                    'jumlah_soal_ditulis' => count(self::SOAL['soal']) + count(self::SOAL['cerita']['soal']),
                    'jumlah_soal_dikerjakan' => self::SOAL_DIKERJAKAN,
                ]);

                self::tulisSoal($paket, $pemegang, self::SOAL, $gambar);
                KunciPaket::kunci($paket, $pemegang);

                $sesi = SesiUjian::create([
                    'tahun_ajaran_id' => $tahun->id,
                    'nama' => SesiUjian::susunNama($sebutan['UTS'], $satu->nama, $mulai),
                    'ruangan' => $satu->nama,
                    'jadwal_mulai' => $mulai,
                    'jadwal_selesai' => $selesai,
                    'status' => 'terjadwal',
                ]);

                // Link pengawas langsung siap, supaya operator latihan
                // tinggal membagikannya.
                $sesi->forceFill(['kunci_pengawas' => LinkPengawas::kunciRuang()])->save();

                foreach ($satu->siswa as $siswa) {
                    $sesi->peserta()->create([
                        'siswa_id' => $siswa->id,
                        'paket_id' => $paket->id,
                        'status' => 'belum_masuk',
                    ]);
                }
            }
        });
    }

    // Untuk halaman Simulasi operator sekolah asli. Disegarkan tiap 30 detik
    // selama tab Gladi terbuka.
    public static function ringkasan(Sekolah $latihan): array
    {
        $akun = fn (Peran $peran) => ($orang = $latihan->pengguna()->where('peran', $peran)->orderBy('id')->first())
            ? ['username' => $orang->identitas, 'kata_sandi' => $orang->kata_sandi_kartu]
            : null;

        $sesi = UrutKelas::ruang(SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)
            ->with('pengawas:id,nama')
            ->withCount('peserta')
            ->get());
        $nomor = NomorSesi::untuk($sesi);

        // Pantau gladi, keputusan pemilik produk 28 November 2026. Lewat pintu
        // yang sama dengan papan pantau dan beranda Pengawasan, supaya
        // terputus di sini berarti terputus di sana. Ruang yang belum dibuka
        // tidak dibaca, karena semua siswanya pasti belum masuk.
        $dibuka = $sesi->where('status', '!=', 'terjadwal')->pluck('id');
        $keadaan = $dibuka->isEmpty()
            ? collect()
            : KeadaanPeserta::daftar(PesertaUjian::whereIn('sesi_id', $dibuka))->groupBy('sesi_id');
        $angka = fn (Collection $baris) => [
            'belum_masuk' => $baris->where('keadaan', 'belum_masuk')->count(),
            'mengerjakan' => $baris->where('keadaan', 'mengerjakan')->count(),
            'terputus' => $baris->where('keadaan', 'terputus')->count(),
            'terkunci' => $baris->where('terkunci', true)->count(),
            'selesai' => $baris->where('keadaan', 'selesai')->count(),
        ];

        // Tombol Pulihkan ruang di tab Gladi, aturan yang sama dengan beranda
        // Pengawasan, keputusan pemilik produk 30 November 2026. Simulasi
        // tidak punya ulangan harian.
        $sudahMulai = fn (SesiUjian $satu) => $keadaan->get($satu->id, collect())
            ->whereIn('keadaan', ['mengerjakan', 'terputus', 'selesai'])
            ->count();
        $pulihkan = function (SesiUjian $satu) use ($sudahMulai, $latihan): ?string {
            $mode = PulihkanRuang::mode($satu, $sudahMulai($satu) > 0);

            return $mode === 'lepas' && ($satu->pengawas_id === null || ! $latihan->pakaiPengawas()) ? null : $mode;
        };

        $kelas = Kelas::where('sekolah_id', $latihan->id)
            ->whereRelation('tahunAjaran', 'aktif', true)
            ->withCount('siswa')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        return [
            'alamat' => TampilanSekolah::alamatMasuk($latihan),
            'guru' => $akun(Peran::Guru),
            'operator' => $akun(Peran::Operator),
            'jumlah_siswa' => $latihan->pengguna()->where('peran', Peran::Siswa)->count(),
            'jumlah_guru' => $latihan->pengguna()->where('peran', Peran::Guru)->count(),
            'durasi' => PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->orderBy('id')->value('durasi_menit') ?? self::DURASI_MENIT,
            // Menit dari jam mulai sampai jam selesai ruang, untuk isian Ulangi.
            'lama' => ($pertama = $sesi->first()) ? (int) $pertama->jadwal_mulai->diffInMinutes($pertama->jadwal_selesai) : null,
            'kelas' => $kelas->map(fn (Kelas $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'jumlah_siswa' => $satu->siswa_count,
            ])->values(),
            'link_bersama' => $latihan->kunci_pengawas ? url(LinkPengawas::bersama($latihan->kunci_pengawas)) : null,
            // Tanpa pengawas, bagian Link pengawas diganti satu baris.
            'pakai_pengawas' => $latihan->pakaiPengawas(),
            'sesi' => $sesi->groupBy(fn (SesiUjian $satu) => $satu->jadwal_mulai->getTimestamp())
                ->map(fn ($sejam) => [
                    'nomor' => $nomor[$sejam->first()->id],
                    'hari' => $sejam->first()->jadwal_mulai->translatedFormat('l, j F Y'),
                    'jam' => $sejam->first()->jadwal_mulai->format('H.i').' - '.$sejam->first()->jadwal_selesai->format('H.i'),
                    'ruang' => $sejam->map(fn (SesiUjian $satu) => [
                        'id' => $satu->id,
                        'nama' => $satu->ruangan,
                        // Untuk kotak Urutkan, keputusan pemilik produk 30
                        // November 2026.
                        'tingkat' => ImporSiswa::tingkatDariNama($satu->ruangan),
                        'link' => $satu->kunci_pengawas ? url(LinkPengawas::ruang($satu->kunci_pengawas)) : null,
                        'keadaan' => self::keadaanRuang($satu),
                        'pengawas' => $satu->pengawas?->nama,
                        'siswa' => $satu->peserta_count,
                        'angka' => $satu->status === 'terjadwal' ? null : $angka($keadaan->get($satu->id, collect())),
                        'ditutup_awal' => $satu->status === 'ditutup' && now()->lt($satu->jadwal_selesai),
                        'sudah_mulai' => $sudahMulai($satu),
                        'pulihkan' => $pulihkan($satu),
                    ])->values(),
                ])
                ->values(),
        ];
    }

    // Tulisan lencana tiap ruang, sama di tab Gladi dan Laporan.
    private static function keadaanRuang(SesiUjian $sesi): string
    {
        return match (true) {
            $sesi->status === 'ditutup' => 'Sudah ditutup',
            TutupSesi::waktuHabis($sesi) => 'Waktu habis',
            $sesi->status === 'berjalan' => 'Sedang berjalan',
            default => 'Belum dibuka',
        };
    }

    // Laporan gladi, keputusan pemilik produk 28 November 2026, dipakai tab
    // Laporan dan halaman cetaknya. Isinya hanya yang sudah tercatat server,
    // supaya operator membereskan HP dan jaringan sebelum ujian sungguhan.
    // Ruang yang belum terjadi tidak ikut, yaitu belum dibuka dan jamnya
    // belum lewat.
    public static function laporan(Sekolah $latihan): array
    {
        $sesi = UrutKelas::ruang(SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)->get());
        $nomor = NomorSesi::untuk($sesi);
        $terjadi = $sesi->filter(fn (SesiUjian $satu) => $satu->status !== 'terjadwal' || $satu->jadwal_selesai->isPast())->keyBy('id');

        $peserta = PesertaUjian::whereIn('sesi_id', $terjadi->keys())
            ->with(['siswa:id,nama', 'siswa.kelas:id,nama,tahun_ajaran_id', 'dikumpulkanOleh:id,nama'])
            ->withCount('jawaban')
            ->get()
            ->each(fn (PesertaUjian $satu) => $satu->setRelation('sesi', $terjadi[$satu->sesi_id]));

        $soalPaket = PaketUjian::whereIn('id', $peserta->pluck('paket_id')->unique())->withCount('soal')->pluck('soal_count', 'id');

        // Pindah HP sudah tercatat sebagai satu dari empat kejadian wajib
        // log_audit, jadi cukup dibaca, tidak dicatat lagi.
        $pindahHp = LogAudit::where('sekolah_id', $latihan->id)
            ->where('aksi', 'perangkat_baru')
            ->where('obyek_tipe', 'peserta_ujian')
            ->whereIn('obyek_id', $peserta->pluck('id'))
            ->groupBy('obyek_id')
            ->selectRaw('obyek_id, count(*) as jumlah')
            ->pluck('jumlah', 'obyek_id');

        $tidakMasuk = fn (PesertaUjian $satu) => $satu->status === 'belum_masuk'
            && ($satu->sesi->status === 'ditutup' || $satu->sesi->jadwal_selesai->isPast());

        $catatan = function (PesertaUjian $satu) use ($tidakMasuk, $pindahHp, $soalPaket): array {
            if ($tidakMasuk($satu)) {
                return ['Tidak masuk'];
            }

            if ($satu->status === 'belum_masuk') {
                return [];
            }

            $baris = [];
            $telat = $satu->mulai_pada ? (int) floor($satu->sesi->jadwal_mulai->diffInMinutes($satu->mulai_pada, false)) : 0;

            if ($telat > self::TERLAMBAT_MENIT) {
                $baris[] = "Masuk terlambat {$telat} menit";
            }
            if ($satu->jumlah_terputus > 0) {
                $baris[] = "Terputus {$satu->jumlah_terputus} kali";
            }
            if ($satu->jumlah_keluar > 0) {
                $baris[] = "Keluar halaman {$satu->jumlah_keluar} kali";
            }
            if ($pindahHp->has($satu->id)) {
                $baris[] = 'Pindah HP '.$pindahHp[$satu->id].' kali';
            }
            if ($satu->jumlah_buka_kembali > 0) {
                $baris[] = "Dibuka kembali {$satu->jumlah_buka_kembali} kali";
            }

            if ($satu->status === 'dikumpulkan') {
                // Pengumpul kosong dan jamnya lewat kelonggaran berarti
                // penutup yang mengumpulkan, karena HP-nya tidak mengirim
                // saat waktu habis.
                if ($satu->dikumpulkanOleh) {
                    $baris[] = 'Dikumpulkan oleh '.$satu->dikumpulkanOleh->nama;
                } elseif ($satu->waktu_selesai && $satu->dikumpulkan_pada?->gt($satu->waktu_selesai->copy()->addSeconds(PesertaUjianAktif::KELONGGARAN_DETIK))) {
                    $baris[] = 'Dikumpulkan otomatis';
                }

                $kosong = ($satu->soal_terpilih === null ? $soalPaket[$satu->paket_id] : count($satu->soal_terpilih)) - $satu->jawaban_count;

                if ($kosong > 0) {
                    $baris[] = "{$kosong} soal tidak dijawab";
                }
            }

            return $baris;
        };

        $perSiswa = $peserta->groupBy('siswa_id');
        $perSesi = $peserta->groupBy('sesi_id');

        return [
            // Siswa berbeda, karena satu siswa bisa punya beberapa ruang:
            // simulasi dari sebelum 30 November 2026 masih dua jam sampai
            // diulang, dan operator latihan boleh menambah jadwal sendiri.
            'jumlah' => [
                'siswa' => $perSiswa->count(),
                'tidak_masuk' => $perSiswa->filter(fn ($baris) => $baris->contains($tidakMasuk))->count(),
                'terputus' => $perSiswa->filter(fn ($baris) => $baris->contains(fn (PesertaUjian $satu) => $satu->jumlah_terputus > 0))->count(),
                'keluar' => $perSiswa->filter(fn ($baris) => $baris->contains(fn (PesertaUjian $satu) => $satu->jumlah_keluar > 0))->count(),
                'pindah_hp' => $perSiswa->filter(fn ($baris) => $baris->contains(fn (PesertaUjian $satu) => $pindahHp->has($satu->id)))->count(),
            ],
            'sesi' => $terjadi->groupBy(fn (SesiUjian $satu) => $satu->jadwal_mulai->getTimestamp())
                ->map(fn ($sejam) => [
                    'nomor' => $nomor[$sejam->first()->id],
                    'jam' => $sejam->first()->jadwal_mulai->format('H.i').' - '.$sejam->first()->jadwal_selesai->format('H.i'),
                    'ruang' => $sejam->map(function (SesiUjian $satu) use ($perSesi, $tidakMasuk, $catatan) {
                        $baris = $perSesi->get($satu->id, collect());
                        $selesai = $baris->where('status', 'dikumpulkan');
                        // Nilai ditahan selama esai belum dikoreksi guru
                        // pemegangnya, jadi rata ratanya juga.
                        $menunggu = $selesai->contains(fn (PesertaUjian $siswa) => $siswa->nilai === null);

                        return [
                            'id' => $satu->id,
                            'ruang' => $satu->ruangan,
                            // Tiga kunci ini untuk kotak Urutkan, keputusan
                            // pemilik produk 30 November 2026. Perhatian
                            // sama dengan jumlah siswa ruang ini di daftar
                            // siswa yang perlu diperhatikan.
                            'tingkat' => ImporSiswa::tingkatDariNama($satu->ruangan),
                            'keadaan' => self::keadaanRuang($satu),
                            'perhatian' => $baris->filter(fn (PesertaUjian $siswa) => $catatan($siswa) !== [])->count(),
                            'siswa' => $baris->count(),
                            'masuk' => $baris->where('status', '!=', 'belum_masuk')->count(),
                            'tidak_masuk' => $baris->filter($tidakMasuk)->count(),
                            'selesai' => $selesai->count(),
                            'rata_rata' => $menunggu || $selesai->isEmpty() ? null : round($selesai->avg(fn (PesertaUjian $siswa) => (float) $siswa->nilai), 1),
                            'menunggu_koreksi' => $menunggu,
                        ];
                    })->values(),
                ])
                ->values(),
            'perhatian' => $peserta
                ->map(fn (PesertaUjian $satu) => [
                    'id' => $satu->id,
                    'nama' => $satu->siswa->nama,
                    'kelas' => $satu->siswa->kelas->firstWhere('tahun_ajaran_id', $satu->sesi->tahun_ajaran_id)?->nama ?? '',
                    'sesi' => $nomor[$satu->sesi_id],
                    'pukul' => $satu->sesi->jadwal_mulai->format('H.i'),
                    'ruang' => $satu->sesi->ruangan,
                    'catatan' => $catatan($satu),
                ])
                ->filter(fn (array $baris) => $baris['catatan'])
                ->sortBy([
                    fn ($a, $b) => $a['sesi'] <=> $b['sesi'],
                    fn ($a, $b) => UrutKelas::banding($a['ruang'], $b['ruang']),
                    fn ($a, $b) => strnatcasecmp($a['nama'], $b['nama']),
                ])
                ->values()
                ->all(),
        ];
    }

    // Tiap guru aktif sekolah asli dapat akun latihan sendiri, keputusan
    // pemilik produk 28 November 2026. Dicocokkan lewat nama dan dipanggil
    // tiap Ulangi, jadi simulasi yang sudah ada ikut lengkap tanpa akun siswa
    // baru dan kartu yang sudah dicetak tetap berlaku.
    //
    // Wali kelas latihan diambil dari wali kelas asli bernama sama. Hanya
    // kelas yang walinya masih Guru Latihan atau kosong, supaya wali yang
    // diganti operator latihan tidak ditimpa.
    private static function lengkapiGuru(Sekolah $latihan, Pengguna $guruLatihan, Collection $kelas): void
    {
        $kunci = fn (string $nama) => Str::lower(Str::squish($nama));

        $salinan = $latihan->pengguna()->where('peran', Peran::Guru)->get(['id', 'nama'])
            ->keyBy(fn (Pengguna $satu) => $kunci($satu->nama));

        $asli = Pengguna::where('sekolah_id', $latihan->latihan_untuk_id)
            ->where('peran', Peran::Guru)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        foreach ($asli as $satu) {
            if (! $salinan->has($kunci($satu->nama))) {
                $salinan[$kunci($satu->nama)] = self::akun($latihan, Peran::Guru, $satu->nama);
            }
        }

        $namaGuru = $asli->pluck('nama', 'id');
        $waliAsli = Kelas::where('sekolah_id', $latihan->latihan_untuk_id)
            ->whereRelation('tahunAjaran', 'aktif', true)
            ->whereIn('nama', $kelas->pluck('nama'))
            ->pluck('wali_kelas_id', 'nama');

        foreach ($kelas as $satu) {
            $wali = $namaGuru->get($waliAsli->get($satu->nama));

            if ($wali && in_array($satu->wali_kelas_id, [null, $guruLatihan->id], true)) {
                $satu->update(['wali_kelas_id' => $salinan[$kunci($wali)]->id]);
            }
        }
    }

    // Soal lepas dulu, lalu dua soal satu cerita bergambar. Soal cerita selalu
    // ikut seperti esai, jadi tiap siswa pasti melihat gambar, pecahan, dan
    // pilihan bergambar walaupun dua soal lepas diundi keluar.
    private static function tulisSoal(PaketUjian $paket, Pengguna $guru, array $isi, Collection $gambar): void
    {
        foreach ($isi['soal'] as $isian) {
            SoalDalamPaket::tulis($paket, $guru, $isian, rapikan: false);
        }

        $cerita = SoalDalamPaket::ceritaDi($paket, $isi['cerita']['teks'], $gambar[$isi['cerita']['diwarnai']]);

        foreach ($isi['cerita']['soal'] as $isian) {
            SoalDalamPaket::tulis($paket, $guru, [
                ...Arr::except($isian, 'gambar_kue'),
                'stimulus_id' => $cerita,
                'gambar_pilihan' => array_map(fn (int $diwarnai) => $gambar[$diwarnai], $isian['gambar_kue'] ?? []),
            ], rapikan: false);
        }

        UrutanSoal::rapikan($paket);
    }

    // Lingkaran dipotong empat dengan sebagian berwarna, digambar GD supaya
    // tidak ada berkas gambar di repo. Lewat GambarSoal seperti gambar guru,
    // jadi WebP kecil yang ikut tersimpan di HP siswa.
    private static function gambarKue(int $diwarnai): ?string
    {
        $kanvas = imagecreatetruecolor(320, 320);
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        $garis = imagecolorallocate($kanvas, 51, 65, 85);

        imagefilledellipse($kanvas, 160, 160, 288, 288, $garis);

        foreach (range(0, 3) as $potong) {
            $warna = $potong < $diwarnai ? imagecolorallocate($kanvas, 245, 158, 11) : imagecolorallocate($kanvas, 241, 245, 249);
            imagefilledarc($kanvas, 160, 160, 280, 280, $potong * 90 - 90, $potong * 90, $warna, IMG_ARC_PIE);
        }

        imagesetthickness($kanvas, 4);
        imageline($kanvas, 160, 16, 160, 304, $garis);
        imageline($kanvas, 16, 160, 304, 160, $garis);

        ob_start();
        imagepng($kanvas);
        $isi = ob_get_clean();
        imagedestroy($kanvas);

        return GambarSoal::simpanIsi($isi);
    }

    // Kata sandi akun latihan disimpan apa adanya supaya tampil di Pengaturan
    // operator sekolah asli. Akunnya hanya bisa membuka sekolah latihan.
    private static function akun(Sekolah $latihan, Peran $peran, string $nama): Pengguna
    {
        $sandi = KataSandiKartu::guru();

        return Pengguna::create([
            'sekolah_id' => $latihan->id,
            'peran' => $peran,
            'nama' => $nama,
            'identitas' => KataSandiKartu::usernameBaru($latihan->id),
            'kata_sandi' => $sandi,
            'kata_sandi_kartu' => $sandi,
        ]);
    }

    // Siswa tetap mengerjakan sembilan soal pendek, keputusan pemilik produk
    // 28 November 2026. Guru menulis sebelas, jadi dua soal pengacak diundi
    // per tipe seperti ujian sungguhan.
    private const SOAL_DIKERJAKAN = 9;

    // Soal contoh Pengetahuan Umum, keputusan pemilik produk 22 November 2026.
    // Mudah supaya yang mencoba memperhatikan layarnya, bukan soalnya. Sejak
    // 28 November 2026 ditambah dua soal satu cerita bergambar, pilihan
    // bergambar, pecahan, dan pangkat, supaya semua bentuk layar yang ada
    // sekarang ikut terlihat. Angka di gambar_kue dan diwarnai adalah berapa
    // potong dari empat yang berwarna di gambarKue. Sampai 30 November 2026 ada
    // set kedua untuk jam kedua.
    private const SOAL = [
        'soal' => [
            ['jenis' => 'pg', 'teks' => 'Lambang negara Indonesia adalah ...', 'pilihan' => ['Garuda Pancasila', 'Elang Jawa', 'Komodo', 'Harimau Sumatra', 'Burung Merak'], 'kunci' => 0],
            ['jenis' => 'pg', 'teks' => 'Hari Kemerdekaan Indonesia diperingati setiap tanggal ...', 'pilihan' => ['1 Juni', '17 Agustus', '28 Oktober', '10 November', '2 Mei'], 'kunci' => 1],
            ['jenis' => 'pg', 'teks' => 'Hasil dari 2^(3) adalah ...', 'pilihan' => ['5', '6', '8', '9', '12'], 'kunci' => 2],
            ['jenis' => 'pg', 'teks' => 'Warna bendera Indonesia adalah ...', 'pilihan' => ['Merah biru', 'Putih hijau', 'Kuning merah', 'Merah putih', 'Biru putih'], 'kunci' => 3],
            ['jenis' => 'pg', 'teks' => 'Hewan yang bernapas dengan insang adalah ...', 'pilihan' => ['Kucing', 'Ayam', 'Sapi', 'Kambing', 'Ikan'], 'kunci' => 4],
            ['jenis' => 'pgk', 'teks' => 'Manakah yang termasuk buah? Pilih semua yang benar.', 'pilihan' => ['Mangga', 'Bayam', 'Pisang', 'Wortel', 'Jeruk'], 'kunci' => [0, 2, 4]],
            ['jenis' => 'kategori', 'teks' => 'Matahari terbit dari arah timur.', 'kunci' => 0],
            ['jenis' => 'kategori', 'teks' => 'Air membeku pada suhu 100 °C.', 'kunci' => 1],
            ['jenis' => 'esai', 'teks' => 'Sebutkan dua kegiatan yang biasa dilakukan saat upacara bendera.'],
        ],
        'cerita' => [
            'teks' => 'Ibu memotong kue bolu menjadi 4 bagian sama besar. Bagian yang berwarna kuning sudah dimakan Budi dan adiknya.',
            'diwarnai' => 3,
            'soal' => [
                ['jenis' => 'pg', 'teks' => 'Berapa bagian kue yang sudah dimakan?', 'pilihan' => ['[[1/4]]', '[[2/4]]', '[[3/4]]', '[[4/4]]'], 'kunci' => 2],
                ['jenis' => 'pg', 'teks' => 'Manakah gambar yang menunjukkan [[1/2]] bagian berwarna?', 'pilihan' => ['', '', '', ''], 'gambar_kue' => [1, 2, 3, 4], 'kunci' => 1],
            ],
        ],
    ];
}
