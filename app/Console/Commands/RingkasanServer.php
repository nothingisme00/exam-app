<?php

namespace App\Console\Commands;

use App\Models\SesiUjian;
use App\Support\KeadaanServer;
use App\Support\Telegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

// Ringkasan pagi ke Telegram pemilik aplikasi, pukul 06.00 lewat penjadwal.
// Ujian hari ini hanya jumlah ruang per sekolah, tanpa nama siswa.
#[Signature('ujian:ringkasan-server')]
#[Description('Mengirim ringkasan pagi keadaan server ke Telegram')]
class RingkasanServer extends Command
{
    public function handle(KeadaanServer $keadaan): int
    {
        $teks = KeadaanServer::laporan($keadaan->baca());

        try {
            $ukuran = DB::selectOne('select pg_database_size(current_database()) as besar')->besar;
            $teks .= "\nUkuran database: ".round($ukuran / 1024 ** 3, 2).' GB';

            $ujian = SesiUjian::query()
                ->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'sesi_ujian.tahun_ajaran_id')
                ->join('sekolah', 'sekolah.id', '=', 'tahun_ajaran.sekolah_id')
                ->whereNull('sekolah.latihan_untuk_id')
                ->whereDate('sesi_ujian.jadwal_mulai', today())
                ->groupBy('sekolah.nama')
                ->orderBy('sekolah.nama')
                ->selectRaw('sekolah.nama, count(*) as jumlah')
                ->pluck('jumlah', 'nama');

            $teks .= "\n\nUjian hari ini: ".($ujian->isEmpty()
                ? 'tidak ada'
                : "\n".$ujian->map(fn ($jumlah, $nama) => "{$nama}: {$jumlah} ruang")->implode("\n"));
        } catch (Throwable) {
            // Database mati sudah tertulis di laporannya.
        }

        Telegram::kirim("Ringkasan pagi\n".$teks);
        $this->line($teks);

        return self::SUCCESS;
    }
}
