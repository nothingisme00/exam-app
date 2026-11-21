<?php

namespace App\Support;

use App\Models\Mapel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Mata pelajaran dari Excel berkolom NAMA, KODE, JURUSAN, JENJANG. Tiga langkah
// seperti impor guru, dan periksa() dipanggil lagi saat menyimpan karena
// kiriman dari layar tidak dipercaya.
class ImporMapel
{
    // Kolom dikenali lewat judulnya (TemplatePolos::baca), jadi kolom yang tertukar
    // letaknya tetap terbaca.
    public static function baca(string $jalur): array
    {
        $pembaca = IOFactory::createReaderForFile($jalur);
        $pembaca->setReadDataOnly(true);
        $buku = $pembaca->load($jalur);
        $kertas = $buku->getSheetByName('Mapel') ?? $buku->getSheet(0);

        $hasil = [];
        $terakhir = ImporSiswa::barisTerakhir($kertas);
        $judul = TemplatePolos::baca($kertas, ['NAMA', 'KODE'], 'mata pelajaran');

        $sel = fn (string $nama, int $baris) => isset($judul['kolom'][$nama])
            ? ImporSiswa::rapikan($kertas->getCell([$judul['kolom'][$nama], $baris])->getValue())
            : '';

        for ($baris = $judul['mulai']; $baris <= $terakhir; $baris++) {
            $isi = ['nama' => $sel('NAMA', $baris), 'kode' => $sel('KODE', $baris), 'jurusan' => $sel('JURUSAN', $baris), 'jenjang' => $sel('JENJANG', $baris)];

            if (implode('', $isi) !== '') {
                $hasil[] = ['baris' => $baris, ...$isi];
            }
        }

        return $hasil;
    }

    // Kode yang sudah terdaftar atau diulang di unggahan yang sama dilewati,
    // bukan ditolak, supaya berkas yang sama aman diunggah ulang. Aturan yang
    // sama dengan NISN di impor siswa dan nama di impor guru.
    public static function periksa(array $daftar, int $sekolahId): array
    {
        $terdaftar = Mapel::where('sekolah_id', $sekolahId)
            ->pluck('nama', 'kode')
            ->mapWithKeys(fn ($nama, $kode) => [mb_strtolower($kode) => $nama]);

        $jurusanKelas = self::jurusan($sekolahId)->mapWithKeys(fn ($nama) => [mb_strtolower($nama) => $nama]);

        $mapel = [];
        $kesalahan = [];
        $sudahMuncul = [];

        foreach ($daftar as $satu) {
            $baris = (int) ($satu['baris'] ?? 0);
            $nama = ImporSiswa::rapikan($satu['nama'] ?? '');
            $kode = ImporSiswa::rapikan($satu['kode'] ?? '');
            $jurusan = ImporSiswa::rapikan($satu['jurusan'] ?? '');
            $kunci = mb_strtolower($kode);
            $pesan = [];

            if ($nama === '') {
                $pesan[] = 'kolom NAMA masih kosong';
            } elseif (mb_strlen($nama) > 100) {
                $pesan[] = 'nama terlalu panjang, paling banyak 100 huruf';
            }

            if ($kode === '') {
                $pesan[] = 'kolom KODE masih kosong';
            } elseif (mb_strlen($kode) > 20) {
                $pesan[] = 'kode terlalu panjang, paling banyak 20 huruf';
            }

            if ($jurusan !== '' && ! isset($jurusanKelas[mb_strtolower($jurusan)])) {
                $pesan[] = "jurusan {$jurusan} tidak ada di data kelas";
            }

            $jenjang = ImporSiswa::rapikan($satu['jenjang'] ?? '');
            [$tingkat, $tidakDikenal] = self::bacaJenjang($jenjang);

            if ($tidakDikenal !== []) {
                $pesan[] = 'jenjang '.implode(', ', $tidakDikenal).' tidak dikenal, tulis seperti X atau X, XI';
            }

            foreach ($pesan as $isi) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $isi, 'berkas' => $satu['berkas'] ?? null];
            }

            $mapel[] = [
                'baris' => $baris,
                'berkas' => $satu['berkas'] ?? null,
                'nama' => $nama,
                'kode' => $kode,
                // Ditulis dengan ejaan kelasnya, supaya dkv tetap cocok dengan X DKV 1.
                'jurusan' => $jurusan === '' ? null : ($jurusanKelas[mb_strtolower($jurusan)] ?? $jurusan),
                // Tulisan aslinya dikirim balik layar saat menyimpan, lalu
                // dibaca ulang di sini karena kiriman layar tidak dipercaya.
                'jenjang' => $jenjang,
                'tingkat' => $tingkat ?: null,
                'jenjang_terbaca' => Mapel::tulisTingkat($tingkat) ?? 'Semua jenjang',
                'terdaftar' => $terdaftar[$kunci] ?? null,
                'kembar' => $kode === '' ? null : ($sudahMuncul[$kunci] ?? null),
                'salah' => $pesan !== [],
            ];

            if ($kode !== '') {
                $sudahMuncul[$kunci] ??= ImporSiswa::letak($satu);
            }
        }

        return ['mapel' => $mapel, 'kesalahan' => $kesalahan];
    }

    // Menerima hasil periksa() yang sudah bersih.
    public static function simpan(array $hasil, int $sekolahId): int
    {
        $baru = array_filter(
            $hasil['mapel'],
            fn ($satu) => $satu['terdaftar'] === null && $satu['kembar'] === null
        );

        DB::transaction(function () use ($baru, $sekolahId) {
            foreach ($baru as $satu) {
                Mapel::create([
                    'sekolah_id' => $sekolahId,
                    'nama' => $satu['nama'],
                    'kode' => $satu['kode'],
                    'jurusan' => $satu['jurusan'],
                    'tingkat' => $satu['tingkat'],
                ]);
            }
        });

        return count($baru);
    }

    // "X, XI" jadi [10, 11]. Kata Kelas dan dan boleh ikut ditulis, dan angka
    // 10 sampai 13 juga diterima. Kosong berarti semua jenjang.
    public static function bacaJenjang(string $isi): array
    {
        $tingkat = [];
        $tidakDikenal = [];
        $potongan = preg_split('/[\s,;\/]+/', preg_replace('/\b(kelas|dan)\b/i', ' ', $isi), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($potongan as $satu) {
            if (preg_match('/^(XIII|XII|XI|X|IX|VIII|VII|1[0-3]|[7-9])$/i', $satu) === 1) {
                $tingkat[] = ImporSiswa::tingkatDariNama($satu);
            } else {
                $tidakDikenal[] = $satu;
            }
        }

        $tingkat = array_values(array_unique($tingkat));
        sort($tingkat);

        return [$tingkat, $tidakDikenal];
    }

    // Sumber yang sama dengan pilihan jurusan di formulir mapel.
    public static function jurusan(int $sekolahId): Collection
    {
        return SasaranMapel::jurusanSekolah($sekolahId);
    }
}
