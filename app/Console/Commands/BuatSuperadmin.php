<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\BatasAkun;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Di server sungguhan data awal ditolak, karena akunnya berkata sandi
// rahasia123 yang tertulis di PANDUAN.md. Superadmin pertama dibuat di sini, dan
// kata sandinya diketik tersembunyi sehingga tidak tertinggal di riwayat
// terminal maupun berkas manapun.
#[Signature('ujian:buat-superadmin')]
#[Description('Membuat akun superadmin di server sungguhan')]
class BuatSuperadmin extends Command
{
    public function handle(): int
    {
        $nama = $this->ask('Nama lengkap');
        $identitas = $this->ask('Username untuk masuk, 4 sampai 12 huruf');
        $kataSandi = $this->secret('Kata sandi, 8 sampai 20 huruf');

        // Batasnya sama dengan semua akun sejak 12 Oktober 2026, keputusan
        // pemilik produk. Dulu kata sandi superadmin paling sedikit 12 huruf.
        $pemeriksa = validator(
            ['identitas' => $identitas, 'kata_sandi' => $kataSandi],
            ['identitas' => ['required', ...BatasAkun::username()], 'kata_sandi' => ['required', ...BatasAkun::kataSandi()]],
            BatasAkun::pesan('identitas', 'kata_sandi'),
        );

        if ($pemeriksa->fails()) {
            $this->error($pemeriksa->errors()->first());

            return self::FAILURE;
        }

        Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => $nama,
            'identitas' => $identitas,
            'kata_sandi' => $kataSandi,
        ]);

        $this->info('Superadmin '.$identitas.' sudah dibuat.');

        return self::SUCCESS;
    }
}
