<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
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
// November 2026 jadi dua sesi, operator latihan, dan siswa yang disalin dari
// kelas asli pilihan operator.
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

    // Ruang tetap terbuka sesudah durasi habis, supaya siswa latihan yang
    // terlambat masih bisa masuk.
    public const LONGGAR_MENIT = 15;

    // Antara ruang Sesi 1 ditutup dan Sesi 2 mulai.
    public const JEDA_SESI_MENIT = 15;

    // Alamat masuk sekolah latihan. Superadmin menolak kode sekolah sungguhan
    // yang berawalan sama.
    public static function kode(Sekolah $induk): string
    {
        return 'latihan-'.$induk->id;
    }

    /** @param Collection<int, Kelas> $kelasAsli kelas sekolah asli yang dipilih operator */
    public static function siapkan(Sekolah $induk, Collection $kelasAsli, int $durasi, CarbonInterface $mulai): Sekolah
    {
        return DB::transaction(function () use ($induk, $kelasAsli, $durasi, $mulai) {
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

            self::ulangi($latihan, $durasi, $mulai);

            return $latihan;
        });
    }

    // Ujiannya dibuat baru, akunnya tetap, jadi kartu yang sudah dicetak tetap
    // berlaku. Semua yang dibuat guru dan operator latihan ikut terbuang.
    public static function ulangi(Sekolah $latihan, int $durasi, CarbonInterface $mulai): void
    {
        DB::transaction(function () use ($latihan, $durasi, $mulai) {
            HapusSekolah::hapusUjian($latihan);

            $tahun = $latihan->tahunAjaran()->where('aktif', true)->firstOrFail();

            // Ruang dari kelas yang punya siswa, jadi siswa yang dipindah
            // operator latihan lewat Pindah kelas ikut ke ruangnya.
            $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)
                ->whereHas('siswa')
                ->with('siswa:pengguna.id')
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

            $guru = $latihan->pengguna()->where('peran', Peran::Guru)->orderBy('id')->firstOrFail();
            $sebutan = TampilanSekolah::sebutan($latihan);

            // Jenjang paket hanya kalau semua kelas satu jenjang, sama dengan
            // aturan paket guru.
            $jenjang = $kelas->pluck('tingkat')->unique();
            $tingkat = $jenjang->count() === 1 ? $jenjang->first() : null;
            $namaTingkat = $tingkat ? ' - '.PaketUjian::namaTingkat($tingkat) : '';

            $baru = function (string $jenis, string $akhiran, array $lain) use ($latihan, $tahun, $mapel, $durasi, $guru, $sebutan, $kelas, $tingkat, $namaTingkat) {
                $paket = PaketUjian::create([
                    'sekolah_id' => $latihan->id,
                    'tahun_ajaran_id' => $tahun->id,
                    'mapel_id' => $mapel->id,
                    'nama' => $sebutan[$jenis].' - '.$mapel->nama.$namaTingkat.$akhiran,
                    'jenis_ujian' => $jenis,
                    'tingkat' => $tingkat,
                    'durasi_menit' => $durasi,
                    'dibuat_oleh' => $guru->id,
                    'status' => 'draf',
                    ...$lain,
                ]);
                $paket->kelas()->attach($kelas->pluck('id'));

                return $paket;
            };

            // Paket kosong untuk guru latihan mencoba menulis soal. Dibuat lebih
            // dulu, karena judul kartu ujian membaca jenis paket terbaru.
            $baru('UAS', '', ['jumlah_soal_ditulis' => 5]);

            $lamaRuang = $durasi + self::LONGGAR_MENIT;

            foreach ([self::SOAL_SESI_1, self::SOAL_SESI_2] as $urut => $daftarSoal) {
                $paket = $baru('UTS', ' · Sesi '.($urut + 1), ['tampilkan_nilai' => true]);

                foreach ($daftarSoal as $isian) {
                    SoalDalamPaket::tulis($paket, $guru, $isian, rapikan: false);
                }

                UrutanSoal::rapikan($paket);
                KunciPaket::kunci($paket, $guru);

                $jam = $mulai->copy()->addMinutes($urut * ($lamaRuang + self::JEDA_SESI_MENIT));

                foreach ($kelas as $satu) {
                    $sesi = SesiUjian::create([
                        'tahun_ajaran_id' => $tahun->id,
                        'nama' => SesiUjian::susunNama($sebutan['UTS'], $satu->nama, $jam),
                        'ruangan' => $satu->nama,
                        'jadwal_mulai' => $jam,
                        'jadwal_selesai' => $jam->copy()->addMinutes($lamaRuang),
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
            }
        });
    }

    // Untuk bagian Simulasi di Pengaturan operator.
    public static function ringkasan(Sekolah $latihan): array
    {
        $akun = fn (Peran $peran) => ($orang = $latihan->pengguna()->where('peran', $peran)->orderBy('id')->first())
            ? ['username' => $orang->identitas, 'kata_sandi' => $orang->kata_sandi_kartu]
            : null;

        $sesi = SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)
            ->orderBy('jadwal_mulai')
            ->orderBy('ruangan')
            ->get();
        $nomor = NomorSesi::untuk($sesi);

        $kelas = Kelas::where('sekolah_id', $latihan->id)
            ->whereRelation('tahunAjaran', 'aktif', true)
            ->withCount('siswa')
            ->orderBy('nama')
            ->get();

        return [
            'alamat' => TampilanSekolah::alamatMasuk($latihan),
            'guru' => $akun(Peran::Guru),
            'operator' => $akun(Peran::Operator),
            'jumlah_siswa' => $latihan->pengguna()->where('peran', Peran::Siswa)->count(),
            'durasi' => PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->orderBy('id')->value('durasi_menit') ?? self::DURASI_MENIT,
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
                        'link' => $satu->kunci_pengawas ? url(LinkPengawas::ruang($satu->kunci_pengawas)) : null,
                        'keadaan' => match (true) {
                            $satu->status === 'ditutup' => 'Sudah ditutup',
                            $satu->status === 'berjalan' => 'Sedang berjalan',
                            default => 'Belum dibuka',
                        },
                    ])->values(),
                ])
                ->values(),
        ];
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

    // Soal contoh Pengetahuan Umum, keputusan pemilik produk 22 November 2026.
    // Mudah supaya yang mencoba memperhatikan layarnya, bukan soalnya. Ada
    // satu tiap jenis supaya semua bentuk layar ikut terlihat.
    private const SOAL_SESI_1 = [
        ['jenis' => 'pg', 'teks' => 'Lambang negara Indonesia adalah ...', 'pilihan' => ['Garuda Pancasila', 'Elang Jawa', 'Komodo', 'Harimau Sumatra', 'Burung Merak'], 'kunci' => 0],
        ['jenis' => 'pg', 'teks' => 'Hari Kemerdekaan Indonesia diperingati setiap tanggal ...', 'pilihan' => ['1 Juni', '17 Agustus', '28 Oktober', '10 November', '2 Mei'], 'kunci' => 1],
        ['jenis' => 'pg', 'teks' => 'Satu minggu terdiri dari ... hari.', 'pilihan' => ['5', '6', '7', '8', '10'], 'kunci' => 2],
        ['jenis' => 'pg', 'teks' => 'Warna bendera Indonesia adalah ...', 'pilihan' => ['Merah biru', 'Putih hijau', 'Kuning merah', 'Merah putih', 'Biru putih'], 'kunci' => 3],
        ['jenis' => 'pg', 'teks' => 'Hewan yang bernapas dengan insang adalah ...', 'pilihan' => ['Kucing', 'Ayam', 'Sapi', 'Kambing', 'Ikan'], 'kunci' => 4],
        ['jenis' => 'pgk', 'teks' => 'Manakah yang termasuk buah? Pilih semua yang benar.', 'pilihan' => ['Mangga', 'Bayam', 'Pisang', 'Wortel', 'Jeruk'], 'kunci' => [0, 2, 4]],
        ['jenis' => 'kategori', 'teks' => 'Matahari terbit dari arah timur.', 'kunci' => 0],
        ['jenis' => 'kategori', 'teks' => 'Air membeku pada suhu 100 °C.', 'kunci' => 1],
        ['jenis' => 'esai', 'teks' => 'Sebutkan dua kegiatan yang biasa dilakukan saat upacara bendera.'],
    ];

    private const SOAL_SESI_2 = [
        ['jenis' => 'pg', 'teks' => 'Hari Sumpah Pemuda diperingati setiap tanggal ...', 'pilihan' => ['17 Agustus', '28 Oktober', '10 November', '21 April', '1 Oktober'], 'kunci' => 1],
        ['jenis' => 'pg', 'teks' => 'Lagu kebangsaan Indonesia adalah ...', 'pilihan' => ['Indonesia Raya', 'Garuda Pancasila', 'Halo-Halo Bandung', 'Tanah Airku', 'Bagimu Negeri'], 'kunci' => 0],
        ['jenis' => 'pg', 'teks' => 'Satu tahun terdiri dari ... bulan.', 'pilihan' => ['10', '11', '12', '13', '14'], 'kunci' => 2],
        ['jenis' => 'pg', 'teks' => 'Dasar negara Indonesia adalah ...', 'pilihan' => ['Bhinneka Tunggal Ika', 'Sumpah Pemuda', 'Proklamasi', 'Pancasila', 'Garuda'], 'kunci' => 3],
        ['jenis' => 'pg', 'teks' => 'Alat untuk mengukur suhu badan adalah ...', 'pilihan' => ['Penggaris', 'Timbangan', 'Jam', 'Kompas', 'Termometer'], 'kunci' => 4],
        ['jenis' => 'pgk', 'teks' => 'Manakah yang termasuk hewan berkaki empat? Pilih semua yang benar.', 'pilihan' => ['Kucing', 'Ayam', 'Kambing', 'Bebek', 'Sapi'], 'kunci' => [0, 2, 4]],
        ['jenis' => 'kategori', 'teks' => 'Januari adalah bulan pertama dalam setahun.', 'kunci' => 0],
        ['jenis' => 'kategori', 'teks' => 'Ikan bernapas dengan paru-paru.', 'kunci' => 1],
        ['jenis' => 'esai', 'teks' => 'Ceritakan secara singkat cara menjaga kebersihan kelas.'],
    ];
}
