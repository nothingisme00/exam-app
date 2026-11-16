<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Kelas;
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
            $wali = $sel('WALI KELAS', $baris);

            if ($nama !== '' || $wali !== '' || $sel('NO', $baris) !== '') {
                $hasil[] = ['baris' => $baris, 'nama' => $nama, 'wali_kelas' => $wali];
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
    //
    // WALI KELAS sejak 16 November 2026: kelas tahun ajaran aktif yang
    // diwalikan guru itu. Guru yang sudah terdaftar tetap dilewati, tetapi
    // wali kelasnya diisi, dan wali lama di kelas itu ditimpa isi berkas.
    public static function periksa(array $daftar, int $sekolahId): array
    {
        $terdaftar = Pengguna::where('sekolah_id', $sekolahId)
            ->where('peran', Peran::Guru)
            ->get(['id', 'nama', 'aktif'])
            ->keyBy(fn (Pengguna $satu) => mb_strtolower($satu->nama));

        $kelas = ImporSiswa::kelasAktif($sekolahId);
        $waliSekarang = Kelas::whereIn('id', array_column($kelas, 'id'))
            ->whereNotNull('wali_kelas_id')
            ->with('waliKelas:id,nama')
            ->get()
            ->mapWithKeys(fn (Kelas $satu) => [$satu->id => $satu->waliKelas]);

        $guru = [];
        $kesalahan = [];
        $sudahMuncul = [];
        $waliMuncul = [];

        foreach ($daftar as $satu) {
            $baris = (int) ($satu['baris'] ?? 0);
            $nama = ImporSiswa::rapikan($satu['nama'] ?? '');
            $kunci = mb_strtolower($nama);
            $isiWali = ImporSiswa::rapikan($satu['wali_kelas'] ?? '');
            $tujuan = $isiWali === '' ? null : ($kelas[ImporSiswa::kunciKelas($isiWali)] ?? null);
            $lama = $terdaftar[$kunci] ?? null;
            $pesan = [];

            if ($nama === '') {
                $pesan[] = 'kolom NAMA masih kosong';
            } elseif (mb_strlen($nama) > 150) {
                $pesan[] = 'nama terlalu panjang, paling banyak 150 huruf';
            }

            if ($isiWali !== '' && ! $tujuan) {
                $pesan[] = 'kelas '.$isiWali.' belum ada, impor siswa dulu';
            } elseif ($tujuan && isset($waliMuncul[$tujuan['id']])) {
                $pesan[] = 'kelas '.$tujuan['nama'].' sudah diwalikan guru di '.$waliMuncul[$tujuan['id']];
            } elseif ($tujuan && $lama && ! $lama->aktif) {
                $pesan[] = 'akun guru '.$lama->nama.' tidak aktif, jadi tidak bisa jadi wali kelas';
            }

            foreach ($pesan as $isi) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $isi, 'berkas' => $satu['berkas'] ?? null];
            }

            // Nama yang diulang di dalam satu unggahan ikut dilewati, termasuk
            // di berkas lain. Tanpa ini sekali unggah sudah membuat dua akun
            // yang sama persis.
            $kembar = $nama === '' ? null : ($sudahMuncul[$kunci] ?? null);
            $waliLama = $tujuan ? ($waliSekarang[$tujuan['id']] ?? null) : null;

            $guru[] = [
                'baris' => $baris,
                'berkas' => $satu['berkas'] ?? null,
                'nama' => $nama,
                'terdaftar' => $lama?->nama,
                'kembar' => $kembar,
                // Baris kembar dilewati utuh, termasuk wali kelasnya.
                'wali_kelas' => $kembar ? null : $tujuan['nama'] ?? null,
                'kelas_id' => $kembar ? null : $tujuan['id'] ?? null,
                // Wali yang akan ditimpa, kecuali gurunya sendiri.
                'wali_lama' => $waliLama && $waliLama->id !== $lama?->id ? $waliLama->nama : null,
                'salah' => $pesan !== [],
            ];

            if ($nama !== '') {
                $sudahMuncul[$kunci] ??= ImporSiswa::letak($satu);
            }

            if ($tujuan && ! $kembar) {
                $waliMuncul[$tujuan['id']] ??= ImporSiswa::letak($satu);
            }
        }

        return ['guru' => $guru, 'kesalahan' => $kesalahan];
    }

    // Menerima hasil periksa() yang sudah bersih.
    //
    // Kata sandi ikut disimpan di kata_sandi_kartu supaya tabel akun guru
    // bisa dibuka kapan saja. Ini keputusan sadar pemilik produk 3 Oktober
    // 2026, walaupun siapapun yang memegang tabel itu bisa membaca soal guru.
    //
    // Mengembalikan jumlah guru baru dan jumlah wali kelas yang diatur.
    public static function simpan(array $hasil, int $sekolahId): array
    {
        $baru = array_filter(
            $hasil['guru'],
            fn ($satu) => $satu['terdaftar'] === null && $satu['kembar'] === null
        );

        return DB::transaction(function () use ($hasil, $baru, $sekolahId) {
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

            $idGuru = Pengguna::where('sekolah_id', $sekolahId)
                ->where('peran', Peran::Guru)
                ->get(['id', 'nama'])
                ->mapWithKeys(fn (Pengguna $satu) => [mb_strtolower($satu->nama) => $satu->id]);

            $wali = 0;

            foreach ($hasil['guru'] as $satu) {
                if ($satu['kelas_id'] !== null) {
                    $wali += Kelas::where('sekolah_id', $sekolahId)->whereKey($satu['kelas_id'])
                        ->where(fn ($kelas) => $kelas->whereNull('wali_kelas_id')
                            ->orWhere('wali_kelas_id', '!=', $idGuru[mb_strtolower($satu['nama'])]))
                        ->update(['wali_kelas_id' => $idGuru[mb_strtolower($satu['nama'])]]);
                }
            }

            return ['baru' => count($baru), 'wali' => $wali];
        });
    }
}
