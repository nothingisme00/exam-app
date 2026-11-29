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
        $judul = TemplatePolos::baca($kertas, ['NISN', 'NAMA', 'KELAS'], 'siswa');

        for ($baris = $judul['mulai']; $baris <= $terakhir; $baris++) {
            $ambil = fn (string $nama) => isset($judul['kolom'][$nama])
                ? $kertas->getCell([$judul['kolom'][$nama], $baris])->getValue()
                : null;

            $satu = [
                'baris' => $baris,
                'nisn' => self::nisn($ambil('NISN')),
                'nama' => self::rapikan($ambil('NAMA')),
                'kelas' => self::rapikan($ambil('KELAS')),
                'jurusan' => self::rapikan($ambil('JURUSAN')),
                'rombel' => self::rapikan($ambil('ROMBEL')),
                'agama' => self::rapikan($ambil('AGAMA')),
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
            ->get(['nama', 'nomor_induk', 'jurusan', 'agama'])
            ->keyBy('nomor_induk');

        $tujuan = array_map(fn ($satu) => self::kelasTujuan(
            self::rapikan($satu['kelas'] ?? ''), self::rapikan($satu['jurusan'] ?? ''), self::rapikan($satu['rombel'] ?? ''), $kelas,
        ), $daftar);

        // Jurusan menempel di tiap siswa sejak 13 November 2026, karena satu
        // kelas boleh berisi beberapa jurusan. Baris yang JURUSAN-nya kosong
        // mewarisi jurusan kelas lama, atau satu satunya jurusan yang ditulis
        // untuk kelas itu di berkas, seperti berkas lama yang menulisnya sekali.
        $jurusanDiBerkas = [];

        foreach ($daftar as $urut => $satu) {
            $kunci = self::kunciKelas($tujuan[$urut][0]);
            $isi = self::rapikan($satu['jurusan'] ?? '');

            if ($kunci !== '' && $isi !== '') {
                $jurusanDiBerkas[$kunci][$isi] = true;
            }
        }

        $jurusanKelas = fn (string $kunci) => ($kelas[$kunci]['jurusan'] ?? null)
            ?? (count($jurusanDiBerkas[$kunci] ?? []) === 1 ? array_key_first($jurusanDiBerkas[$kunci]) : null);

        $siswa = [];
        $kesalahan = [];
        $kelasBaru = [];
        $sudahMuncul = [];

        foreach ($daftar as $urut => $satu) {
            $baris = (int) ($satu['baris'] ?? 0);
            $nisn = self::rapikan($satu['nisn'] ?? '');
            $nama = self::rapikan($satu['nama'] ?? '');
            [$namaKelas, $pesanKelas] = $tujuan[$urut];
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
            } elseif ($pesanKelas !== null) {
                $pesan[] = $pesanKelas;
            } elseif (! $lama) {
                $kelasBaru[$kunci] ??= ['nama' => $namaKelas, 'tingkat' => $tingkat, 'jumlah' => 0];
                $kelasBaru[$kunci]['jumlah']++;
            }

            if (mb_strlen($isiJurusan) > 50) {
                $pesan[] = 'jurusan terlalu panjang, paling banyak 50 huruf';
            }

            $isiAgama = self::rapikan($satu['agama'] ?? '');
            $agama = SasaranMapel::agama($isiAgama);

            if ($isiAgama !== '' && $agama === null) {
                $pesan[] = SasaranMapel::pesanAgama($isiAgama);
            }

            $jurusan = $isiJurusan !== '' ? $isiJurusan : $jurusanKelas($kunci);

            // Siswa lama hanya dilengkapi bagian yang masih kosong.
            $lamaSiswa = $terdaftar[$nisn] ?? null;
            $lengkapi = $lamaSiswa ? array_keys(array_filter([
                'jurusan' => $lamaSiswa->jurusan === null && $jurusan !== null,
                'agama' => $lamaSiswa->agama === null && $agama !== null,
            ])) : [];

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
                'jurusan' => $jurusan,
                'agama' => $agama,
                // Jurusan kelas hanya diisi kalau kelasnya baru atau masih
                // kosong, dan isinya satu jurusan.
                'jurusan_kelas' => ($lama['jurusan'] ?? null) !== null ? null : $jurusanKelas($kunci),
                'terdaftar' => $lamaSiswa?->nama,
                'lengkapi' => $lengkapi,
                'salah' => $pesan !== [],
            ];
        }

        return ['siswa' => $siswa, 'kesalahan' => $kesalahan, 'kelas_baru' => array_values($kelasBaru)];
    }

    // Keputusan pemilik produk 16 November 2026. KELAS yang hanya jenjang
    // digabung dengan JURUSAN, jadi X dan DKV masuk X DKV, atau satu satunya
    // kelas berakhiran huruf atau angka seperti X DKV 1. Kalau ada beberapa
    // seperti X FARMASI A dan B, barisnya ditolak dan nama kelasnya tetap X,
    // supaya kiriman ulang dari layar juga tetap ditolak. Membagi rata hanya
    // menebak, padahal kelas tercetak di kartu ujian dan daftar hadir.
    //
    // ROMBEL sejak 16 November 2026: huruf atau nomor kelas paralel yang
    // ditambahkan ke nama kelas dan dicocokkan persis, tanpa tebakan. KELAS
    // yang sudah berakhiran rombel itu tidak ditambah lagi, karena layar
    // mengirim balik nama kelas yang sudah tersusun.
    //
    // Mengembalikan nama kelas tujuan dan pesan salahnya.
    private static function kelasTujuan(string $namaKelas, string $jurusan, string $rombel, array $kelas): array
    {
        if ($rombel !== '' && preg_match('/^[\p{L}\p{N}]{1,5}$/u', $rombel) !== 1) {
            return [$namaKelas, 'ROMBEL '.$rombel.' hanya boleh huruf atau angka, paling banyak 5'];
        }

        $jenjangSaja = preg_match('/^(XIII|XII|XI|X|IX|VIII|VII|1[0-3]|[7-9])$/i', $namaKelas) === 1;
        $dasar = $jenjangSaja && $jurusan !== '' ? $namaKelas.' '.$jurusan : $namaKelas;

        if ($rombel !== '') {
            $nama = str_ends_with(self::kunciKelas($dasar), ' '.self::kunciKelas($rombel)) ? $dasar : $dasar.' '.$rombel;

            return [$kelas[self::kunciKelas($nama)]['nama'] ?? $nama, null];
        }

        if ($dasar === $namaKelas) {
            return [$namaKelas, null];
        }

        $calon = $dasar;
        $kunci = self::kunciKelas($calon);

        if (isset($kelas[$kunci])) {
            return [$kelas[$kunci]['nama'], null];
        }

        $pola = '/^'.preg_quote($kunci, '/').'[ -]?([a-z]|\d{1,2})$/u';
        $mirip = array_column(array_filter($kelas, fn ($satu) => preg_match($pola, self::kunciKelas($satu['nama'])) === 1), 'nama');

        // Huruf rombel tiap kelas yang mirip, misalnya A dari X FARMASI A.
        $huruf = array_map(fn ($nama) => ltrim(mb_substr($nama, mb_strlen($calon)), ' -'), $mirip);

        return match (count($mirip)) {
            0 => [$calon, null],
            1 => [$mirip[0], null],
            default => [$namaKelas, $calon.' punya '.count($mirip).' kelas, isi ROMBEL '
                .implode(', ', array_slice($huruf, 0, -1)).' atau '.end($huruf)],
        };
    }

    // Menerima hasil periksa() yang sudah bersih. Siswa yang sudah terdaftar
    // dilewati, jadi berkas yang sama aman diunggah ulang, kecuali jurusan dan
    // agamanya yang masih kosong. Kelas baru hanya dibuat kalau ada siswa baru
    // yang masuk ke sana. Mengembalikan jumlah siswa baru dan yang dilengkapi.
    public static function simpan(array $hasil, int $sekolahId): array
    {
        $baru = array_filter($hasil['siswa'], fn ($satu) => $satu['terdaftar'] === null);
        $lengkapi = array_filter($hasil['siswa'], fn ($satu) => $satu['terdaftar'] !== null && $satu['lengkapi'] !== []);
        $tahun = TahunAjaran::aktif($sekolahId);

        DB::transaction(function () use ($baru, $lengkapi, $sekolahId, $tahun) {
            foreach ($lengkapi as $satu) {
                foreach ($satu['lengkapi'] as $kolom) {
                    Pengguna::where('sekolah_id', $sekolahId)->where('nomor_induk', $satu['nisn'])
                        ->whereNull($kolom)->update([$kolom => $satu[$kolom]]);
                }
            }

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
                        'jurusan' => $satu['jurusan_kelas'],
                    ])->id;
                    $kelasId = $dibuat[$kunci];
                } elseif ($satu['jurusan_kelas'] !== null && ! isset($dibuat[$kunci])) {
                    // Jurusan kelas lama hanya diisi kalau masih kosong.
                    Kelas::whereKey($kelasId)->whereNull('jurusan')->update(['jurusan' => $satu['jurusan_kelas']]);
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
                    'jurusan' => $satu['jurusan'],
                    'agama' => $satu['agama'],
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

        // Jadwal dan daftar hadir ikut agama dan jurusan yang baru diisi, 29
        // November 2026.
        $jadwal = JadwalSiswa::ikutiSasaran($lengkapi === [] ? collect() : Pengguna::where('sekolah_id', $sekolahId)
            ->whereIn('nomor_induk', array_column($lengkapi, 'nisn'))->get());

        return ['baru' => count($baru), 'dilengkapi' => count($lengkapi), 'jadwal' => $jadwal];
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
            ->get(['id', 'nama', 'tingkat', 'jurusan'])
            ->mapWithKeys(fn (Kelas $satu) => [self::kunciKelas($satu->nama) => [
                'id' => $satu->id, 'nama' => $satu->nama, 'tingkat' => $satu->tingkat, 'jurusan' => $satu->jurusan,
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
