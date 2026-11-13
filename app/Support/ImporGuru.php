<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Akun guru dari satu berkas Excel berisi nama saja. Kolom NIP dibuang
// 3 Oktober 2026 atas keputusan pemilik produk, karena guru sekolah swasta
// kebanyakan tidak punya NIP. Mapel dan kelas tidak ditanyakan, karena guru
// sendiri yang memilihnya saat membuat paket. Username dan kata sandi dibuat
// sistem.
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
        $terakhir = ImporSiswa::barisTerakhir($kertas);
        $judul = TemplatePolos::baca($kertas, ['NAMA'], 'guru');

        // Kolom NO ikut dibaca kalau ada, yaitu di template lama, supaya baris
        // yang bernomor tetapi namanya kosong tetap dilaporkan.
        $sel = fn (string $nama, int $baris) => isset($judul['kolom'][$nama])
            ? ImporSiswa::rapikan($kertas->getCell([$judul['kolom'][$nama], $baris])->getValue())
            : '';

        for ($baris = $judul['mulai']; $baris <= $terakhir; $baris++) {
            $nama = $sel('NAMA', $baris);

            if ($nama !== '' || $sel('NO', $baris) !== '') {
                $hasil[] = ['baris' => $baris, 'nama' => $nama];
            }
        }

        return $hasil;
    }

    // Tanpa NIP, satu satunya tanda pengenal guru tinggal namanya. Nama yang
    // sudah terdaftar dilewati, bukan ditolak, supaya berkas yang sama aman
    // diunggah ulang. Aturan yang sama dengan NISN di impor siswa.
    //
    // Akibatnya dua guru yang namanya sama persis dianggap satu orang. Layar
    // periksa menampilkannya sebagai dilewati sebelum disimpan, jadi operator
    // melihatnya dulu dan bisa membedakan namanya di berkas.
    public static function periksa(array $daftar, int $sekolahId): array
    {
        $terdaftar = Pengguna::where('sekolah_id', $sekolahId)
            ->where('peran', Peran::Guru)
            ->pluck('nama')
            ->mapWithKeys(fn ($nama) => [mb_strtolower($nama) => $nama]);

        $guru = [];
        $kesalahan = [];
        $sudahMuncul = [];

        foreach ($daftar as $satu) {
            $baris = (int) ($satu['baris'] ?? 0);
            $nama = ImporSiswa::rapikan($satu['nama'] ?? '');
            $kunci = mb_strtolower($nama);
            $pesan = [];

            if ($nama === '') {
                $pesan[] = 'kolom NAMA masih kosong';
            } elseif (mb_strlen($nama) > 150) {
                $pesan[] = 'nama terlalu panjang, paling banyak 150 huruf';
            }

            foreach ($pesan as $isi) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $isi, 'berkas' => $satu['berkas'] ?? null];
            }

            // Nama yang diulang di dalam satu unggahan ikut dilewati, termasuk
            // di berkas lain. Tanpa ini sekali unggah sudah membuat dua akun
            // yang sama persis.
            $guru[] = [
                'baris' => $baris,
                'berkas' => $satu['berkas'] ?? null,
                'nama' => $nama,
                'terdaftar' => $terdaftar[$kunci] ?? null,
                'kembar' => $nama === '' ? null : ($sudahMuncul[$kunci] ?? null),
                'salah' => $pesan !== [],
            ];

            if ($nama !== '') {
                $sudahMuncul[$kunci] ??= ImporSiswa::letak($satu);
            }
        }

        return ['guru' => $guru, 'kesalahan' => $kesalahan];
    }

    // Menerima hasil periksa() yang sudah bersih.
    //
    // Kata sandi ikut disimpan di kata_sandi_kartu supaya tabel akun guru
    // bisa dibuka kapan saja. Ini keputusan sadar pemilik produk 3 Oktober
    // 2026, walaupun siapapun yang memegang tabel itu bisa membaca soal guru.
    public static function simpan(array $hasil, int $sekolahId): int
    {
        $baru = array_filter(
            $hasil['guru'],
            fn ($satu) => $satu['terdaftar'] === null && $satu['kembar'] === null
        );

        DB::transaction(function () use ($baru, $sekolahId) {
            $username = [];

            foreach ($baru as $satu) {
                $kataSandi = KataSandiKartu::guru();
                $username[] = KataSandiKartu::usernameBaru($sekolahId, $username);

                Pengguna::create([
                    'sekolah_id' => $sekolahId,
                    'peran' => Peran::Guru,
                    'nama' => $satu['nama'],
                    'identitas' => end($username),
                    'kata_sandi' => $kataSandi,
                    'kata_sandi_kartu' => $kataSandi,
                    'aktif' => true,
                ]);
            }
        });

        return count($baru);
    }
}
