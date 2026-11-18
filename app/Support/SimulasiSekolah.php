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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Gladi bersih untuk guru, pengawas, dan siswa, dibuat operator dari halaman
// Pengaturan. Keputusan pemilik produk 18 November 2026.
//
// Isinya sekolah tersendiri, bukan kelas tiruan di sekolah asli, jadi daftar
// siswa, paket, buku nilai, dan rapor sekolah asli tidak tersentuh. Karena
// terpisah lewat sekolah_id, semua penjaga isolasi sekolah yang sudah ada
// berlaku tanpa diubah, dan alur latihannya sama persis dengan aslinya.
class SimulasiSekolah
{
    public const SISWA_PALING_BANYAK = 40;

    public const DURASI_MENIT = 30;

    // Ruangnya dibiarkan terbuka sejam lebih lama dari durasi, supaya siswa
    // latihan yang terlambat masih bisa masuk.
    public const LAMA_RUANG_MENIT = 90;

    public const RUANGAN = 'Ruang Latihan';

    // Alamat masuk sekolah latihan. Superadmin menolak kode sekolah sungguhan
    // yang berawalan sama.
    public static function kode(Sekolah $induk): string
    {
        return 'latihan-'.$induk->id;
    }

    public static function siapkan(Sekolah $induk, int $jumlahSiswa, CarbonInterface $mulai): Sekolah
    {
        return DB::transaction(function () use ($induk, $jumlahSiswa, $mulai) {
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

            // Ketentuan supaya guru latihan bisa mencoba Paket baru.
            foreach (PaketUjian::JENIS_UJIAN as $jenis) {
                PeriodeSetoran::create([
                    'tahun_ajaran_id' => $tahun->id,
                    'jenis_ujian' => $jenis,
                    'tenggat' => now()->addWeek()->toDateString(),
                    'jumlah_soal_ditulis' => 5,
                    'durasi_menit' => self::DURASI_MENIT,
                ]);
            }

            Mapel::create(['sekolah_id' => $latihan->id, 'kode' => 'MTK', 'nama' => 'Matematika']);

            $sandiGuru = KataSandiKartu::guru();
            $guru = Pengguna::create([
                'sekolah_id' => $latihan->id,
                'peran' => Peran::Guru,
                'nama' => 'Guru Latihan',
                'identitas' => KataSandiKartu::usernameBaru($latihan->id),
                'kata_sandi' => $sandiGuru,
                'kata_sandi_kartu' => $sandiGuru,
            ]);

            $kelas = Kelas::create([
                'sekolah_id' => $latihan->id,
                'tahun_ajaran_id' => $tahun->id,
                'nama' => 'X Latihan',
                'tingkat' => 10,
                'wali_kelas_id' => $guru->id,
            ]);

            $dipakai = [$guru->identitas];

            for ($nomor = 1; $nomor <= $jumlahSiswa; $nomor++) {
                $sandi = KataSandiKartu::buat();
                $dipakai[] = KataSandiKartu::usernameBaru($latihan->id, $dipakai);

                $siswa = Pengguna::create([
                    'sekolah_id' => $latihan->id,
                    'peran' => Peran::Siswa,
                    // Nol di depan supaya urut nama tetap 01, 02, ... 10,
                    // bukan 1, 10, 11, ... 2 di daftar hadir.
                    'nama' => sprintf('Siswa Latihan %02d', $nomor),
                    'identitas' => end($dipakai),
                    'kata_sandi' => $sandi,
                    'kata_sandi_kartu' => $sandi,
                ]);

                $kelas->siswa()->attach($siswa->id, ['nomor_absen' => $nomor]);
            }

            self::ulangi($latihan, $mulai);

            return $latihan;
        });
    }

    // Ujiannya dibuat baru, akunnya tetap, jadi kartu yang sudah dicetak tetap
    // berlaku. Semua yang dibuat guru latihan ikut terbuang.
    public static function ulangi(Sekolah $latihan, CarbonInterface $mulai): void
    {
        DB::transaction(function () use ($latihan, $mulai) {
            HapusSekolah::hapusUjian($latihan);

            $tahun = $latihan->tahunAjaran()->where('aktif', true)->firstOrFail();
            $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)->firstOrFail();
            $mapel = $latihan->mapel()->firstOrFail();
            $guru = $latihan->pengguna()->where('peran', Peran::Guru)->orderBy('id')->firstOrFail();
            $sebutan = TampilanSekolah::sebutan($latihan);

            $baru = fn (string $jenis, array $lain) => PaketUjian::create([
                'sekolah_id' => $latihan->id,
                'tahun_ajaran_id' => $tahun->id,
                'mapel_id' => $mapel->id,
                'nama' => $sebutan[$jenis].' - '.$mapel->nama.' - Kelas X',
                'jenis_ujian' => $jenis,
                'tingkat' => 10,
                'durasi_menit' => self::DURASI_MENIT,
                'dibuat_oleh' => $guru->id,
                'status' => 'draf',
                ...$lain,
            ]);

            // Paket kosong untuk guru latihan mencoba menulis soal.
            $baru('UAS', ['jumlah_soal_ditulis' => 5])->kelas()->attach($kelas->id);

            $paket = $baru('UTS', ['tampilkan_nilai' => true]);
            $paket->kelas()->attach($kelas->id);

            foreach (self::SOAL as $isian) {
                SoalDalamPaket::tulis($paket, $guru, $isian, rapikan: false);
            }

            UrutanSoal::rapikan($paket);
            KunciPaket::kunci($paket, $guru);

            $sesi = SesiUjian::create([
                'tahun_ajaran_id' => $tahun->id,
                'nama' => SesiUjian::susunNama($sebutan['UTS'], self::RUANGAN, $mulai),
                'ruangan' => self::RUANGAN,
                'jadwal_mulai' => $mulai,
                'jadwal_selesai' => $mulai->copy()->addMinutes(self::LAMA_RUANG_MENIT),
                'status' => 'terjadwal',
            ]);

            // Link pengawas langsung siap, karena sekolah latihan tidak punya
            // operator yang bisa menekan Buat link.
            $sesi->forceFill(['kunci_pengawas' => LinkPengawas::kunciRuang()])->save();

            foreach ($kelas->siswa()->pluck('pengguna.id') as $siswaId) {
                $sesi->peserta()->create([
                    'siswa_id' => $siswaId,
                    'paket_id' => $paket->id,
                    'status' => 'belum_masuk',
                ]);
            }
        });
    }

    // Untuk bagian Simulasi di Pengaturan operator.
    public static function ringkasan(Sekolah $latihan): array
    {
        $guru = $latihan->pengguna()->where('peran', Peran::Guru)->orderBy('id')->first();
        $sesi = SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)
            ->where('ruangan', self::RUANGAN)
            ->latest('id')
            ->first();

        return [
            'alamat' => TampilanSekolah::alamatMasuk($latihan),
            'guru' => $guru ? [
                'username' => $guru->identitas,
                'kata_sandi' => $guru->kata_sandi_kartu,
            ] : null,
            'jumlah_siswa' => $latihan->pengguna()->where('peran', Peran::Siswa)->count(),
            'sesi' => $sesi ? [
                'link' => $sesi->kunci_pengawas ? url(LinkPengawas::ruang($sesi->kunci_pengawas)) : null,
                'hari' => $sesi->jadwal_mulai->translatedFormat('l, j F Y'),
                'jam' => $sesi->jadwal_mulai->format('H.i').' sampai '.$sesi->jadwal_selesai->format('H.i'),
                'keadaan' => match (true) {
                    $sesi->status === 'ditutup' => 'Sudah ditutup',
                    $sesi->status === 'berjalan' => 'Sedang berjalan',
                    default => 'Belum dibuka',
                },
            ] : null,
        ];
    }

    // Soal contoh. Mudah supaya yang mencoba memperhatikan layarnya, bukan
    // soalnya. Ada satu tiap jenis supaya semua bentuk layar ikut terlihat.
    private const SOAL = [
        ['jenis' => 'pg', 'teks' => 'Hasil dari 12 × 5 adalah ...', 'pilihan' => ['50', '60', '65', '70', '75'], 'kunci' => 1],
        ['jenis' => 'pg', 'teks' => 'Jika x + 7 = 15, maka nilai x adalah ...', 'pilihan' => ['6', '7', '8', '9', '22'], 'kunci' => 2],
        ['jenis' => 'pg', 'teks' => 'Satu jam sama dengan ... menit.', 'pilihan' => ['30', '45', '60', '90', '100'], 'kunci' => 2],
        ['jenis' => 'pg', 'teks' => 'Bilangan prima terkecil di antara 10 dan 20 adalah ...', 'pilihan' => ['11', '12', '13', '15', '17'], 'kunci' => 0],
        ['jenis' => 'pg', 'teks' => 'Keliling persegi dengan sisi 6 cm adalah ...', 'pilihan' => ['12 cm', '18 cm', '24 cm', '36 cm', '42 cm'], 'kunci' => 2],
        ['jenis' => 'pgk', 'teks' => 'Manakah yang termasuk bilangan genap? Pilih semua yang benar.', 'pilihan' => ['3', '8', '10', '15', '22'], 'kunci' => [1, 2, 4]],
        ['jenis' => 'kategori', 'teks' => 'Jumlah sudut dalam segitiga adalah 180°.', 'kunci' => 0],
        ['jenis' => 'kategori', 'teks' => 'Angka 9 termasuk bilangan prima.', 'kunci' => 1],
        ['jenis' => 'esai', 'teks' => 'Jelaskan cara menghitung luas persegi panjang, lalu beri satu contoh.'],
    ];
}
