<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Console\Command;

// Di server sungguhan data awal ditolak, karena akunnya berkata sandi
// rahasia123 yang tertulis di README. Superadmin pertama dibuat di sini, dan
// kata sandinya diketik tersembunyi sehingga tidak tertinggal di riwayat
// terminal maupun berkas manapun.
class BuatSuperadmin extends Command
{
    protected $signature = 'ujian:buat-superadmin';

    protected $description = 'Membuat akun superadmin di server sungguhan';

    public function handle(): int
    {
        $nama = $this->ask('Nama lengkap');
        $identitas = $this->ask('Nama pengguna untuk masuk');
        $kataSandi = $this->secret('Kata sandi, paling sedikit 12 huruf');

        // Akun ini memegang semua sekolah pelanggan, jadi batasnya lebih
        // ketat dari delapan huruf untuk akun staf.
        if (mb_strlen((string) $kataSandi) < 12) {
            $this->error('Kata sandinya kurang dari 12 huruf. Jalankan lagi dengan kata sandi yang lebih panjang.');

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
