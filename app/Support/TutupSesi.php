<?php

namespace App\Support;

use App\Http\Middleware\PesertaUjianAktif;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Collection;

// Satu pintu menutup sesi ujian, dipakai tombol Tutup sesi milik pengawas dan
// operator, dan penutup otomatis ujian:tutup-sesi-lewat. Dua jalan yang
// menulis sendiri siapa yang ikut dikumpulkan pasti berbeda pendapat suatu
// hari.
class TutupSesi
{
    // Jeda sesudah akhir tugas sebelum sesi ditutup sendiri, supaya pengawas
    // masih sempat menekan Buka kembali. Sesudah sesi ditutup, wewenang itu
    // tinggal milik operator.
    public const JEDA_MENIT = 60;

    // Mengembalikan siswa yang ikut dikumpulkan karena waktunya habis.
    public static function tutup(SesiUjian $sesi): Collection
    {
        $sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        // Siswa yang HP-nya mati saat waktunya habis tidak bisa mengumpulkan
        // sendiri lagi, jadi tanpa ini dia tertahan tanpa nilai selamanya.
        // Pengumpulnya sengaja kosong, karena ini persis yang akan dilakukan
        // perangkatnya sendiri begitu waktunya habis.
        return $sesi->peserta()
            ->where('status', 'mengerjakan')
            ->where('waktu_selesai', '<', now()->subSeconds(PesertaUjianAktif::KELONGGARAN_DETIK))
            ->with('paket')
            ->get()
            ->each(fn (PesertaUjian $satu) => KumpulkanPeserta::tutup($satu));
    }

    // Akhir tugas, bukan jam selesai sesi, karena siswa yang dibuka kembali
    // boleh mengerjakan melewati jam sesi, dan ruang yang dibuka lagi operator
    // sesudah jamnya selesai dihitung dari saat dibuka lagi.
    public static function sudahLewat(SesiUjian $sesi): bool
    {
        return now()->gt(WewenangPengawas::akhirTugas($sesi)->copy()->addMinutes(self::JEDA_MENIT));
    }
}
