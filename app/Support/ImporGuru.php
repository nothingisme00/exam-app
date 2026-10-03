<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Akun guru dari satu berkas Excel berisi NIP dan nama saja, keputusan
// pemilik produk 3 Oktober 2026. Biasanya diisi TU atau operator Dapodik.
// Mapel dan kelas tidak ditanyakan, karena guru sendiri yang memilihnya saat
// membuat paket. Username dan kata sandi dibuat sistem.
//
// Tiga langkah seperti impor siswa, dan periksa() dipanggil lagi saat
// menyimpan karena kiriman dari layar tidak dipercaya.
class ImporGuru
{
    public static function baca(string $jalur): array
    {
        $pembaca = IOFactory::createReaderForFile($jalur);
        $pembaca->setReadDataOnly(true);
        $buku = $pembaca->load($jalur);
        $kertas = $buku->getSheetByName('Guru') ?? $buku->getSheet(0);

        $hasil = [];

        for ($baris = TemplateGuru::BARIS_MULAI; $baris <= $kertas->getHighestDataRow(); $baris++) {
            $ambil = fn (int $kolom) => $kertas->getCell([$kolom, $baris])->getValue();

            $satu = [
                'baris' => $baris,
                'nip' => self::nip($ambil(2)),
                'nama' => ImporSiswa::rapikan($ambil(3)),
            ];

            if ($satu['nip'].$satu['nama'] !== '') {
                $hasil[] = $satu;
            }
        }

        return $hasil;
    }

    public static function periksa(array $daftar, int $sekolahId): array
    {
        $terdaftar = Pengguna::where('sekolah_id', $sekolahId)
            ->whereIn('nomor_induk', array_filter(array_map(fn ($satu) => ImporSiswa::rapikan($satu['nip'] ?? ''), $daftar)))
            ->get(['nama', 'nomor_induk', 'peran'])
            ->keyBy('nomor_induk');

        // Guru tanpa NIP tidak bisa dikenali ulang, jadi nama yang sama persis
        // dengan guru yang sudah ada hanya ditandai supaya operator melihatnya.
        $namaGuru = Pengguna::where('sekolah_id', $sekolahId)->where('peran', Peran::Guru)
            ->pluck('nama')
            ->mapWithKeys(fn ($nama) => [mb_strtolower($nama) => true]);

        $guru = [];
        $kesalahan = [];
        $sudahMuncul = [];

        foreach ($daftar as $satu) {
            $baris = (int) ($satu['baris'] ?? 0);
            $nip = ImporSiswa::rapikan($satu['nip'] ?? '');
            $nama = ImporSiswa::rapikan($satu['nama'] ?? '');
            $lama = $terdaftar[$nip] ?? null;
            $pesan = [];

            if (mb_strlen($nip) > 50) {
                $pesan[] = 'NIP terlalu panjang';
            } elseif ($nip !== '' && isset($sudahMuncul[$nip])) {
                $pesan[] = 'NIP '.$nip.' sudah ada di baris '.$sudahMuncul[$nip];
            } elseif ($lama && $lama->peran !== Peran::Guru) {
                $pesan[] = 'NIP '.$nip.' sudah dipakai akun '.strtolower($lama->peran->label()).' '.$lama->nama;
            }

            if ($nama === '') {
                $pesan[] = 'kolom NAMA masih kosong';
            } elseif (mb_strlen($nama) > 150) {
                $pesan[] = 'nama terlalu panjang, paling banyak 150 huruf';
            }

            foreach ($pesan as $isi) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $isi];
            }

            if ($nip !== '') {
                $sudahMuncul[$nip] ??= $baris;
            }

            $guru[] = [
                'baris' => $baris,
                'nip' => $nip,
                'nama' => $nama,
                'terdaftar' => $lama?->peran === Peran::Guru ? $lama->nama : null,
                'nama_sama' => ! $lama && $nip === '' && isset($namaGuru[mb_strtolower($nama)]),
                'salah' => $pesan !== [],
            ];
        }

        return ['guru' => $guru, 'kesalahan' => $kesalahan];
    }

    // Menerima hasil periksa() yang sudah bersih. Guru yang NIP-nya sudah
    // terdaftar dilewati, jadi berkas yang sama aman diunggah ulang.
    //
    // Kata sandi ikut disimpan di kata_sandi_kartu supaya tabel akun guru
    // bisa dibuka kapan saja. Ini keputusan sadar pemilik produk 3 Oktober
    // 2026, walaupun siapapun yang memegang tabel itu bisa membaca soal guru.
    public static function simpan(array $hasil, int $sekolahId): int
    {
        $baru = array_filter($hasil['guru'], fn ($satu) => $satu['terdaftar'] === null);

        DB::transaction(function () use ($baru, $sekolahId) {
            $username = [];

            foreach ($baru as $satu) {
                $kataSandi = KataSandiKartu::buat();
                $username[] = KataSandiKartu::usernameBaru($sekolahId, $username);

                Pengguna::create([
                    'sekolah_id' => $sekolahId,
                    'peran' => Peran::Guru,
                    'nama' => $satu['nama'],
                    'identitas' => end($username),
                    'nomor_induk' => $satu['nip'] === '' ? null : $satu['nip'],
                    'kata_sandi' => $kataSandi,
                    'kata_sandi_kartu' => $kataSandi,
                    'aktif' => true,
                ]);
            }
        });

        return count($baru);
    }

    // NIP delapan belas angka yang terbaca bilangan sudah dibulatkan Excel,
    // jadi yang bisa diselamatkan hanya bilangan bulat biasa.
    private static function nip(mixed $nilai): string
    {
        if (is_int($nilai) || is_float($nilai)) {
            return sprintf('%.0f', $nilai);
        }

        return ImporSiswa::rapikan($nilai);
    }
}
