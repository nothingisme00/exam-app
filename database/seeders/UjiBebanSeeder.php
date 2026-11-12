<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

// Data karangan untuk uji beban di server sebelum sekolah sungguhan masuk.
// Cara memakainya ada di PANDUAN.md bagian Uji beban.
//
// Bentuknya meniru puncak yang diperhitungkan PRD bagian 5.3, yaitu lima
// sekolah yang ujian di jam yang sama, 500 siswa masing masing, 30 siswa per
// ruang. Semua ruang sudah berjalan dan semua siswa sudah tercentang hadir.
class UjiBebanSeeder extends Seeder
{
    public const SOAL = 40;

    public const PER_RUANG = 30;

    // Dibaca skrip tests/beban/ujian.js sesudah disalin ke laptop.
    public const BERKAS = 'uji-beban.json';

    public int $jumlahSekolah = 5;

    public int $siswaPerSekolah = 500;

    public function run(): void
    {
        // Ribuan akun berkata sandi sama tidak boleh tercampur dengan data
        // sekolah sungguhan.
        if (Sekolah::exists()) {
            throw new RuntimeException('Uji beban hanya untuk database kosong. Di sini sudah ada sekolah.');
        }

        // Satu kata sandi untuk semua siswa, di-hash sekali. Menghitung bcrypt
        // 2.500 kali membuat seeder ini berjalan belasan menit.
        $kataSandi = Str::random(16);
        $hash = Hash::make($kataSandi);
        $akun = [];

        for ($nomor = 1; $nomor <= $this->jumlahSekolah; $nomor++) {
            array_push($akun, ...$this->sekolah($nomor, $hash));
        }

        Storage::disk('local')->put(self::BERKAS, json_encode(['kata_sandi' => $kataSandi, 'akun' => $akun]));

        $this->command?->info(count($akun).' akun siswa siap. Daftarnya di storage/app/private/'.self::BERKAS);
    }

    private function sekolah(int $nomor, string $hash): array
    {
        $sekolah = Sekolah::create(['nama' => 'Sekolah Uji Beban '.$nomor, 'aktif' => true]);

        $tahun = TahunAjaran::create([
            'sekolah_id' => $sekolah->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);

        $mapel = Mapel::create(['sekolah_id' => $sekolah->id, 'kode' => 'MTK', 'nama' => 'Matematika']);

        $guru = Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Guru,
            'nama' => 'Guru Uji Beban',
            'identitas' => 'gurubeban'.$nomor,
            'kata_sandi' => $hash,
        ]);

        $kelas = Kelas::create([
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'X Uji Beban',
            'tingkat' => 10,
        ]);

        $paket = $this->paket($sekolah, $tahun, $mapel, $guru);
        $siswa = $this->siswa($sekolah, $kelas, $nomor, $hash);

        return $this->ruang($tahun, $guru, $paket, $siswa, $sekolah->id);
    }

    private function paket(Sekolah $sekolah, TahunAjaran $tahun, Mapel $mapel, Pengguna $guru): PaketUjian
    {
        $paket = PaketUjian::create([
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahun->id,
            'mapel_id' => $mapel->id,
            'nama' => 'UTS Uji Beban',
            'jenis_ujian' => 'UTS',
            'tingkat' => 10,
            'durasi_menit' => 90,
            'status' => 'terkunci',
            'dikunci_pada' => now(),
            'dibuat_oleh' => $guru->id,
        ]);

        for ($urutan = 1; $urutan <= self::SOAL; $urutan++) {
            $soal = Soal::create([
                'sekolah_id' => $sekolah->id,
                'mapel_id' => $mapel->id,
                'jenis' => 'pg',
                'teks' => 'Soal uji beban nomor '.$urutan.'. Berapakah '.$urutan.' ditambah '.$urutan.'?',
                'bobot' => 1,
                'status' => 'aktif',
                'pembuat_id' => $guru->id,
            ]);

            $soal->pilihan()->createMany([
                ['urutan' => 0, 'teks' => (string) ($urutan * 2), 'benar' => true],
                ['urutan' => 1, 'teks' => (string) ($urutan * 2 + 1), 'benar' => false],
                ['urutan' => 2, 'teks' => (string) ($urutan * 3), 'benar' => false],
                ['urutan' => 3, 'teks' => (string) ($urutan + 1), 'benar' => false],
            ]);

            $paket->soal()->attach($soal->id, ['urutan' => $urutan, 'bobot' => 100 / self::SOAL]);
        }

        return $paket;
    }

    // Identitas siswa dibuat urut supaya gampang dicari di papan pantau,
    // misalnya beban20417 untuk siswa ke-417 sekolah kedua.
    private function siswa(Sekolah $sekolah, Kelas $kelas, int $nomor, string $hash): array
    {
        $baris = [];

        for ($urut = 1; $urut <= $this->siswaPerSekolah; $urut++) {
            $baris[] = [
                'sekolah_id' => $sekolah->id,
                'peran' => Peran::Siswa->value,
                'nama' => 'Siswa Uji '.$nomor.'-'.$urut,
                'identitas' => sprintf('beban%d%04d', $nomor, $urut),
                'kata_sandi' => $hash,
            ];
        }

        foreach (array_chunk($baris, 500) as $potongan) {
            DB::table('pengguna')->insert($potongan);
        }

        $siswa = Pengguna::where('sekolah_id', $sekolah->id)
            ->where('peran', Peran::Siswa)
            ->orderBy('identitas')
            ->pluck('id', 'identitas')
            ->all();

        DB::table('anggota_kelas')->insert(array_map(
            fn (int $id) => ['kelas_id' => $kelas->id, 'siswa_id' => $id],
            array_values($siswa),
        ));

        return $siswa;
    }

    private function ruang(TahunAjaran $tahun, Pengguna $guru, PaketUjian $paket, array $siswa, int $sekolahId): array
    {
        $akun = [];

        foreach (array_chunk($siswa, self::PER_RUANG, true) as $nomorRuang => $isi) {
            $sesi = SesiUjian::create([
                'tahun_ajaran_id' => $tahun->id,
                'nama' => 'UTS Uji Beban Ruang '.($nomorRuang + 1),
                'ruangan' => 'Ruang '.($nomorRuang + 1),
                'pengawas_id' => $guru->id,
                'jadwal_mulai' => now()->subMinutes(5),
                'jadwal_selesai' => now()->addHours(3),
                'status' => 'berjalan',
                'token' => sprintf('%06d', random_int(0, 999999)),
                'token_dibuka_pada' => now(),
            ]);

            DB::table('peserta_ujian')->insert(array_map(fn (int $id) => [
                'sesi_id' => $sesi->id,
                'siswa_id' => $id,
                'paket_id' => $paket->id,
                'status' => 'belum_masuk',
                'hadir' => true,
            ], array_values($isi)));

            foreach (array_keys($isi) as $identitas) {
                $akun[] = ['identitas' => $identitas, 'sekolah_id' => $sekolahId, 'token' => $sesi->token];
            }
        }

        return $akun;
    }
}
