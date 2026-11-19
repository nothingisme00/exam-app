<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\TahunAjaran;

// Tagihan setoran soal, satu baris per paket. Targetnya ditulis operator saat
// membuat paket, yaitu jumlah soal yang harus ditulis guru. Keputusan pemilik
// produk 27 September 2026, menggantikan satu angka minimal untuk semua guru.
//
// Ditaruh di sini, bukan di controller, karena papan pantau dan tahapan di
// beranda operator harus memakai aturan yang sama persis. Dua tempat yang
// menghitung sendiri sendiri pasti berbeda suatu hari.
class SetoranSoal
{
    private const URUTAN_STATUS = ['belum' => 0, 'sebagian' => 1, 'sudah' => 2];

    public static function tagihan(TahunAjaran $tahun): array
    {
        $semua = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('jumlah_soal_ditulis')
            ->with(['pembuat:id,nama', 'mapel:id,nama,jurusan,agama', 'kelas:kelas.id'])
            ->withCount('soal')
            ->get();
        $siswa = SasaranMapel::jumlahSiswaPaket($semua);

        return $semua
            ->map(fn (PaketUjian $paket) => [
                'id' => $paket->id,
                'guru_id' => $paket->dibuat_oleh,
                'guru' => $paket->pembuat?->nama ?? 'Guru sudah dihapus',
                'mapel' => $paket->mapel->nama,
                'paket' => $paket->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'tingkat' => PaketUjian::namaTingkat($paket->tingkat),
                // Kolom Jenjang diurutkan lewat angkanya, karena tulisan romawi
                // menaruh Kelas IX sebelum Kelas VII.
                'tingkat_angka' => $paket->tingkat,
                'jumlah_soal' => $paket->soal_count,
                'minimal' => $paket->jumlah_soal_ditulis,
                'kurang' => max(0, $paket->jumlah_soal_ditulis - $paket->soal_count),
                'status' => self::status($paket->soal_count, $paket->jumlah_soal_ditulis),
                // Untuk perkiraan kertas yang dihemat, lihat lembarKertas di setoran.js.
                'siswa' => $siswa[$paket->id],
            ])
            // Pembanding sortBy menerima dua baris sekaligus. Yang hanya
            // membaca satu baris mengacak urutannya, lihat KeadaanPeserta.
            ->sortBy([
                fn ($a, $b) => self::URUTAN_STATUS[$a['status']] <=> self::URUTAN_STATUS[$b['status']],
                fn ($a, $b) => strcmp($a['guru'], $b['guru']),
            ])
            ->values()
            ->all();
    }

    public static function status(int $jumlah, int $minimal): string
    {
        if ($jumlah === 0) {
            return 'belum';
        }

        return $jumlah >= $minimal ? 'sudah' : 'sebagian';
    }
}
