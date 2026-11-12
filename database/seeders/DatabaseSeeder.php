<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Langganan;
use App\Models\Mapel;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use RuntimeException;

// Data secukupnya supaya keempat peran bisa dicoba masuk dan layar admin tidak
// kosong melompong. Bukan data sungguhan. Kata sandi keempat akun sama yaitu
// rahasia123.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun di sini berkata sandi rahasia123 yang tertulis di PANDUAN.md. Di
        // server sungguhan superadmin dibuat lewat ujian:buat-superadmin.
        if (app()->isProduction()) {
            throw new RuntimeException('Data awal hanya untuk laptop. Di server, jalankan php artisan ujian:buat-superadmin.');
        }

        $sekolah = Sekolah::create([
            'nama' => 'SMK Swasta Galang Insan Mandiri',
            'aktif' => true,
        ]);

        // Tiga paket contoh. Angkanya karangan, ganti sebelum dipakai
        // sungguhan.
        $paket = null;

        foreach ([
            ['Kecil', 1500000, 12, 200],
            ['Menengah', 3500000, 12, 500],
            ['Besar', 6000000, 12, null],
        ] as [$nama, $harga, $bulan, $batas]) {
            $dibuat = PaketLangganan::create([
                'nama' => $nama,
                'harga' => $harga,
                'lama_bulan' => $bulan,
                'batas_siswa' => $batas,
            ]);

            $paket ??= $dibuat;
        }

        $sekolah->update(['paket_id' => $paket->id]);

        Langganan::create([
            'sekolah_id' => $sekolah->id,
            'paket_id' => $paket->id,
            'nama_paket' => $paket->nama,
            'mulai' => now()->startOfYear()->toDateString(),
            'sampai' => now()->endOfYear()->toDateString(),
            'harga' => $paket->harga,
            'dibayar_pada' => now()->startOfYear()->toDateString(),
            'cara_bayar' => 'transfer',
        ]);

        $sekolah->update(['berlangganan_sampai' => now()->endOfYear()->toDateString()]);

        $tahun = TahunAjaran::create([
            'sekolah_id' => $sekolah->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);

        $akun = [];

        foreach ([
            [Peran::Operator, 'Operator Sekolah', 'operator', null],
            [Peran::Guru, 'Budi Santoso', 'budi', null],
            [Peran::Siswa, 'Siti Rahma', 'kmnt23456', '0051234567'],
        ] as [$peran, $nama, $identitas, $nomorInduk]) {
            $akun[$identitas] = Pengguna::create([
                'sekolah_id' => $sekolah->id,
                'peran' => $peran,
                'nama' => $nama,
                'identitas' => $identitas,
                'nomor_induk' => $nomorInduk,
                'kata_sandi' => 'rahasia123',
                // Kartu siswa dan tabel akun guru bisa dicetak ulang.
                'kata_sandi_kartu' => $peran === Peran::Operator ? null : 'rahasia123',
            ]);
        }

        Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'superadmin',
            'kata_sandi' => 'rahasia123',
        ]);

        $kelas = Kelas::create([
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
            'jurusan' => 'Desain Komunikasi Visual',
            'wali_kelas_id' => $akun['budi']->id,
        ]);

        $kelas->siswa()->attach($akun['kmnt23456']->id, ['nomor_absen' => 1]);

        foreach ([['MTK', 'Matematika'], ['BIN', 'Bahasa Indonesia'], ['DKV', 'Desain Komunikasi Visual']] as [$kode, $nama]) {
            Mapel::create(['sekolah_id' => $sekolah->id, 'kode' => $kode, 'nama' => $nama]);
        }
    }
}
