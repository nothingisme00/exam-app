<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Impor siswa seluruh sekolah dari satu berkas Excel. Tiga langkah seperti
// impor soal: baca, periksa, lalu simpan setelah operator melihat hasilnya.
// Kelas yang belum ada ikut dibuat, jenjangnya dibaca dari awal nama kelas.
// Username dan kata sandi dibuat sistem.
//
// periksa() dipanggil dua kali, saat berkas dibaca dan lagi saat disimpan,
// karena isi yang dikirim balik dari layar tidak boleh dipercaya.
class ImporSiswa
{
    private const ROMAWI = ['XIII' => 13, 'XII' => 12, 'XI' => 11, 'X' => 10, 'IX' => 9, 'VIII' => 8, 'VII' => 7];

    // Jauh di atas satu sekolah atau 100 soal template, tetapi cukup kecil
    // supaya berkas buatan tidak menahan proses server bersama.
    public const BATAS_BARIS = 5000;

    // Dihitung sekali sebelum loop. Di dalam syarat loop, PhpSpreadsheet
    // menghitungnya ulang dari semua sel di tiap putaran sementara getCell
    // menambah sel kosong, jadi satu sel di baris 8000 dulu makan 25 detik.
    // Dipakai juga ImporGuru dan BacaTemplateSoal. Audit November 2026.
    public static function barisTerakhir(Worksheet $kertas): int
    {
        $terakhir = $kertas->getHighestDataRow();

        if ($terakhir > self::BATAS_BARIS) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas terlalu panjang. Paling banyak '.self::BATAS_BARIS.' baris. Hapus baris kosong di bawah data lalu unggah lagi.',
            ]);
        }

        return $terakhir;
    }

    public static function baca(string $jalur): array
    {
        $pembaca = IOFactory::createReaderForFile($jalur);
        $pembaca->setReadDataOnly(true);
        $buku = $pembaca->load($jalur);
        $kertas = $buku->getSheetByName('Siswa') ?? $buku->getSheet(0);

        $hasil = [];
        $terakhir = self::barisTerakhir($kertas);

        for ($baris = TemplateSiswa::BARIS_MULAI; $baris <= $terakhir; $baris++) {
            $ambil = fn (int $kolom) => $kertas->getCell([$kolom, $baris])->getValue();

            $satu = [
                'baris' => $baris,
                'nisn' => self::nisn($ambil(2)),
                'nama' => self::rapikan($ambil(3)),
                'kelas' => self::rapikan($ambil(4)),
                'jurusan' => self::rapikan($ambil(5)),
            ];

            if (implode('', array_slice($satu, 1)) !== '') {
                $hasil[] = $satu;
            }
        }

        return $hasil;
    }

    // X TKJ 1 berarti jenjang 10, XII-DKV berarti 12, 7A berarti 7. Romawi
    // yang lebih panjang dicoba lebih dulu supaya XI tidak terbaca X.
    public static function tingkatDariNama(string $nama): ?int
    {
        $pola = '/^(?:(XIII|XII|XI|X|IX|VIII|VII)(?![A-Z])|(1[0-3]|[7-9])(?!\d))/i';

        if (preg_match($pola, self::rapikan($nama), $cocok) !== 1) {
            return null;
        }

        return $cocok[1] !== '' ? self::ROMAWI[strtoupper($cocok[1])] : (int) $cocok[2];
    }

    public static function periksa(array $daftar, int $sekolahId): array
    {
        $kelas = self::kelasAktif($sekolahId);

        $terdaftar = Pengguna::where('sekolah_id', $sekolahId)
            ->whereIn('nomor_induk', array_map(fn ($satu) => self::rapikan($satu['nisn'] ?? ''), $daftar))
            ->pluck('nama', 'nomor_induk');

        // Jurusan satu kelas cukup ditulis di salah satu barisnya. Yang
        // dipakai adalah tulisan pertama yang ditemukan.
        $jurusan = [];

        foreach ($daftar as $satu) {
            $kunci = self::kunciKelas($satu['kelas'] ?? '');
            $isi = self::rapikan($satu['jurusan'] ?? '');

            if ($kunci !== '' && $isi !== '') {
                $jurusan[$kunci] ??= ['nama' => $isi, 'letak' => self::letak($satu)];
            }
        }

        $siswa = [];
        $kesalahan = [];
        $kelasBaru = [];
        $sudahMuncul = [];

        foreach ($daftar as $satu) {
            $baris = (int) ($satu['baris'] ?? 0);
            $nisn = self::rapikan($satu['nisn'] ?? '');
            $nama = self::rapikan($satu['nama'] ?? '');
            $namaKelas = self::rapikan($satu['kelas'] ?? '');
            $isiJurusan = self::rapikan($satu['jurusan'] ?? '');
            $kunci = self::kunciKelas($namaKelas);
            $lama = $kelas[$kunci] ?? null;
            $tingkat = $lama['tingkat'] ?? self::tingkatDariNama($namaKelas);
            $pesan = [];

            if ($nisn === '') {
                $pesan[] = 'kolom NISN masih kosong';
            } elseif (mb_strlen($nisn) > 50) {
                $pesan[] = 'NISN terlalu panjang';
            } elseif (isset($sudahMuncul[$nisn])) {
                $pesan[] = 'NISN '.$nisn.' sudah ada di '.$sudahMuncul[$nisn];
            }

            if ($nama === '') {
                $pesan[] = 'kolom NAMA masih kosong';
            } elseif (mb_strlen($nama) > 150) {
                $pesan[] = 'nama terlalu panjang, paling banyak 150 huruf';
            }

            if ($namaKelas === '') {
                $pesan[] = 'kolom KELAS masih kosong';
            } elseif (mb_strlen($namaKelas) > 50) {
                $pesan[] = 'nama kelas terlalu panjang, paling banyak 50 huruf';
            } elseif ($tingkat === null) {
                $pesan[] = 'nama kelas '.$namaKelas.' harus diawali jenjang, misalnya X TKJ 1 atau 7A';
            } elseif (! $lama) {
                $kelasBaru[$kunci] ??= ['nama' => $namaKelas, 'tingkat' => $tingkat, 'jumlah' => 0];
                $kelasBaru[$kunci]['jumlah']++;
            }

            if (mb_strlen($isiJurusan) > 50) {
                $pesan[] = 'jurusan terlalu panjang, paling banyak 50 huruf';
            } elseif ($isiJurusan !== '' && isset($jurusan[$kunci]) && $isiJurusan !== $jurusan[$kunci]['nama']) {
                $pesan[] = 'jurusan kelas '.$namaKelas.' ditulis '.$isiJurusan.', di '
                    .$jurusan[$kunci]['letak'].' ditulis '.$jurusan[$kunci]['nama'];
            }

            foreach ($pesan as $isi) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $isi, 'berkas' => $satu['berkas'] ?? null];
            }

            if ($nisn !== '') {
                $sudahMuncul[$nisn] ??= self::letak($satu);
            }

            $siswa[] = [
                'baris' => $baris,
                'berkas' => $satu['berkas'] ?? null,
                'nisn' => $nisn,
                'nama' => $nama,
                'kelas' => $lama['nama'] ?? $kelasBaru[$kunci]['nama'] ?? $namaKelas,
                'kelas_id' => $lama['id'] ?? null,
                'kelas_baru' => ! $lama && isset($kelasBaru[$kunci]),
                'tingkat' => $tingkat,
                'jurusan' => $jurusan[$kunci]['nama'] ?? null,
                'terdaftar' => $terdaftar[$nisn] ?? null,
                'salah' => $pesan !== [],
            ];
        }

        return ['siswa' => $siswa, 'kesalahan' => $kesalahan, 'kelas_baru' => array_values($kelasBaru)];
    }

    // Menerima hasil periksa() yang sudah bersih. Siswa yang sudah terdaftar
    // dilewati, jadi berkas yang sama aman diunggah ulang. Kelas baru hanya
    // dibuat kalau ada siswa baru yang masuk ke sana.
    public static function simpan(array $hasil, int $sekolahId): int
    {
        $baru = array_filter($hasil['siswa'], fn ($satu) => $satu['terdaftar'] === null);
        $tahun = TahunAjaran::aktif($sekolahId);

        DB::transaction(function () use ($baru, $sekolahId, $tahun) {
            $dibuat = [];
            $username = [];

            foreach ($baru as $satu) {
                $kunci = self::kunciKelas($satu['kelas']);
                $kelasId = $satu['kelas_id'];

                if ($satu['kelas_baru']) {
                    $dibuat[$kunci] ??= Kelas::create([
                        'sekolah_id' => $sekolahId,
                        'tahun_ajaran_id' => $tahun->id,
                        'nama' => $satu['kelas'],
                        'tingkat' => $satu['tingkat'],
                        'jurusan' => $satu['jurusan'],
                    ])->id;
                    $kelasId = $dibuat[$kunci];
                } elseif ($satu['jurusan'] !== null && ! isset($dibuat[$kunci])) {
                    // Jurusan kelas lama hanya diisi kalau masih kosong.
                    Kelas::whereKey($kelasId)->whereNull('jurusan')->update(['jurusan' => $satu['jurusan']]);
                    $dibuat[$kunci] = $kelasId;
                }

                $kartu = KataSandiKartu::buat();
                $username[] = KataSandiKartu::usernameBaru($sekolahId, $username);

                $akun = Pengguna::create([
                    'sekolah_id' => $sekolahId,
                    'peran' => Peran::Siswa,
                    'nama' => $satu['nama'],
                    'identitas' => end($username),
                    'nomor_induk' => $satu['nisn'],
                    'kata_sandi' => $kartu,
                    'kata_sandi_kartu' => $kartu,
                    'aktif' => true,
                ]);

                DB::table('anggota_kelas')->insert([
                    'kelas_id' => $kelasId,
                    'siswa_id' => $akun->id,
                ]);
            }
        });

        return count($baru);
    }

    public static function namaKelas(int $sekolahId): array
    {
        return array_column(self::kelasAktif($sekolahId), 'nama');
    }

    public static function kelasAktif(int $sekolahId): array
    {
        $tahun = TahunAjaran::aktif($sekolahId);

        if (! $tahun) {
            return [];
        }

        return Kelas::where('tahun_ajaran_id', $tahun->id)
            ->orderBy('tingkat')->orderBy('nama')
            ->get(['id', 'nama', 'tingkat'])
            ->mapWithKeys(fn (Kelas $satu) => [self::kunciKelas($satu->nama) => [
                'id' => $satu->id, 'nama' => $satu->nama, 'tingkat' => $satu->tingkat,
            ]])
            ->all();
    }

    // Tempat satu baris disebut di pesan. Nama berkas hanya ikut kalau yang
    // diunggah lebih dari satu berkas, karena nomor barisnya bisa sama.
    public static function letak(array $satu): string
    {
        return ltrim(($satu['berkas'] ?? '').' baris '.(int) ($satu['baris'] ?? 0));
    }

    // X TKJ 1, x tkj 1, dan X  TKJ 1 dianggap kelas yang sama.
    public static function kunciKelas(string $nama): string
    {
        return mb_strtolower(self::rapikan($nama));
    }

    public static function rapikan(mixed $nilai): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $nilai));
    }

    // NISN selalu sepuluh angka. Kalau Excel menyimpannya sebagai bilangan,
    // nol di depannya sudah hilang dan dikembalikan di sini.
    private static function nisn(mixed $nilai): string
    {
        if (is_int($nilai) || is_float($nilai)) {
            return str_pad((string) (int) $nilai, 10, '0', STR_PAD_LEFT);
        }

        return self::rapikan($nilai);
    }
}
