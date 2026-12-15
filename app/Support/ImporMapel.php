<?php

namespace App\Support;

use App\Models\Mapel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Mata pelajaran dari Excel berkolom NAMA, KODE, JURUSAN, AGAMA, JENJANG. Tiga
// langkah seperti impor guru, dan periksa() dipanggil lagi saat menyimpan karena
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
            $isi = [
                'nama' => $sel('NAMA', $baris),
                'kode' => $sel('KODE', $baris),
                'jurusan' => $sel('JURUSAN', $baris),
                'agama' => $sel('AGAMA', $baris),
                'jenjang' => $sel('JENJANG', $baris),
            ];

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
            $isiAgama = ImporSiswa::rapikan($satu['agama'] ?? '');
            $agama = SasaranMapel::agama($isiAgama);
            $jenjang = ImporSiswa::rapikan($satu['jenjang'] ?? '');
            [$tingkat, $tidakDikenal] = self::bacaJenjang($jenjang);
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

            if ($isiAgama !== '' && $agama === null) {
                $pesan[] = SasaranMapel::pesanAgama($isiAgama);
            }

            // Sama dengan prohibits:jurusan di formulir mapel.
            if ($jurusan !== '' && $isiAgama !== '') {
                $pesan[] = 'isi JURUSAN atau AGAMA, salah satu saja';
            }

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
                'agama' => $agama,
                // Tulisan aslinya dikirim balik layar saat menyimpan lalu
                // dibaca ulang, karena kiriman layar tidak dipercaya.
                'jenjang' => $jenjang,
                'tingkat' => $tingkat,
                'sebut_jenjang' => (new Mapel(['tingkat' => $tingkat]))->sebutJenjang(),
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
                    'agama' => $satu['agama'],
                    'tingkat' => $satu['tingkat'],
                ]);
            }
        });

        return count($baru);
    }

    // "X, XI" jadi [10, 11]. Kata Kelas dan dan boleh ikut ditulis, dan angka
    // 7 sampai 13 juga diterima. Kosong berarti semua jenjang.
    private static function bacaJenjang(string $isi): array
    {
        $potongan = preg_split('/[\s,;\/]+/', preg_replace('/\b(kelas|dan)\b/i', ' ', $isi), -1, PREG_SPLIT_NO_EMPTY);
        [$dikenal, $tidakDikenal] = collect($potongan)
            ->partition(fn (string $satu) => preg_match('/^(XIII|XII|XI|X|IX|VIII|VII|1[0-3]|[7-9])$/i', $satu) === 1);

        return [$dikenal->map(fn (string $satu) => ImporSiswa::tingkatDariNama($satu))->values()->all(), $tidakDikenal->values()->all()];
    }

    // Sumber yang sama dengan pilihan jurusan di formulir mapel.
    public static function jurusan(int $sekolahId): Collection
    {
        return SasaranMapel::jurusanSekolah($sekolahId);
    }
}
