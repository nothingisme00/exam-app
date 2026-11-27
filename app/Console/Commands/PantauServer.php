<?php

namespace App\Console\Commands;

use App\Support\KeadaanServer;
use App\Support\Telegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

// Dijalankan baris cron sendiri tiap lima menit, bukan lewat schedule:run,
// supaya penjadwal yang macet tetap ketahuan. Satu masalah dikabari sekali,
// diingatkan lagi tiap enam jam kalau belum pulih, lalu dikabari Pulih.
//
// Juga menjalankan muat ulang PHP yang sudah disetujui lewat Telegram, karena
// di sini berjalan di CLI, bukan di dalam PHP-FPM yang sedang dimuat ulang.
#[Signature('ujian:pantau-server')]
#[Description('Memeriksa keadaan server dan mengabari Telegram pemilik aplikasi')]
class PantauServer extends Command
{
    public function handle(KeadaanServer $keadaan): int
    {
        $angka = $keadaan->baca();
        $masalah = KeadaanServer::masalah($angka);
        $sekarang = now()->timestamp;
        $kabar = [];

        [$lama, $muatUlang] = KeadaanServer::ubahCatatan(function (array &$catatan) use ($masalah, $sekarang) {
            $lama = $catatan['masalah'] ?? [];
            $catatan['masalah'] = [];
            foreach (array_keys($masalah) as $kode) {
                $terakhir = $lama[$kode] ?? null;
                $catatan['masalah'][$kode] = $terakhir !== null && $sekarang - $terakhir < KeadaanServer::INGATKAN_JAM * 3600
                    ? $terakhir
                    : $sekarang;
            }
            $muatUlang = $catatan['muat_ulang'] ?? false;
            unset($catatan['muat_ulang']);

            return [$lama, $muatUlang];
        });

        foreach ($masalah as $kode => $kalimat) {
            $terakhir = $lama[$kode] ?? null;
            if ($terakhir === null || $sekarang - $terakhir >= KeadaanServer::INGATKAN_JAM * 3600) {
                $kabar[] = 'Masalah: '.$kalimat;
            }
        }
        foreach (array_diff_key($lama, $masalah) as $kode => $_) {
            $kabar[] = 'Pulih: '.(KeadaanServer::NAMA[$kode] ?? $kode).' sudah normal.';
        }

        if ($muatUlang) {
            $kabar[] = $this->muatUlang($keadaan);
        }

        if ($kabar) {
            $awal = $masalah && $angka['ruang_berjalan'] ? "SEDANG ADA UJIAN ({$angka['ruang_berjalan']} ruang)\n" : '';
            Telegram::kirim($awal.KeadaanServer::judul()."\n".implode("\n", $kabar));
        }

        $this->line(KeadaanServer::laporan($angka));

        return self::SUCCESS;
    }

    // Diperiksa lagi di sini, karena ujian bisa sudah mulai di antara YA dan
    // putaran pemantau ini.
    private function muatUlang(KeadaanServer $keadaan): string
    {
        $ruang = $keadaan->ruangBerjalan();
        if ($ruang !== 0) {
            return 'Muat ulang PHP dibatalkan, '.($ruang === null ? 'database tidak terbaca.' : "ada {$ruang} ruang ujian berjalan.");
        }

        $hasil = Process::run(['sudo', '-n', '/usr/bin/systemctl', 'reload', 'php8.4-fpm']);

        return $hasil->successful() ? 'PHP sudah dimuat ulang.' : 'PHP gagal dimuat ulang: '.trim($hasil->errorOutput());
    }
}
