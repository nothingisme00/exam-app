<?php

namespace App\Console\Commands;

use App\Models\SesiUjian;
use App\Support\TutupSesi;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Sesi yang lupa ditutup pengawas ditutup sendiri, keputusan pemilik produk 5
// Oktober 2026. Tanpa ini siswa yang HP-nya mati saat waktunya habis tertahan
// berstatus mengerjakan tanpa nilai selamanya, paketnya tidak bisa dibuang
// jawabannya, dan sesinya tidak terlihat lagi di beranda Papan pantau begitu
// harinya lewat.
//
// Aturannya di App\Support\TutupSesi, bukan di sini, karena tombol Tutup sesi
// memakai aturan yang sama.
#[Signature('ujian:tutup-sesi-lewat')]
#[Description('Menutup sesi ujian yang lupa ditutup pengawas')]
class TutupSesiLewat extends Command
{
    public function handle(): int
    {
        // Disaring dulu di database lewat jam selesai sesi, karena akhir tugas
        // tidak pernah lebih awal dari jam itu. Jadi tiap jam yang dibaca utuh
        // hanya sesi yang memang sudah lewat.
        $sesi = SesiUjian::where('status', 'berjalan')
            ->where('jadwal_selesai', '<', now()->subMinutes(TutupSesi::JEDA_MENIT))
            ->get()
            ->filter(fn (SesiUjian $satu) => TutupSesi::sudahLewat($satu));

        $siswa = $sesi->sum(fn (SesiUjian $satu) => TutupSesi::tutup($satu)->count());

        // Sesudah menutup, supaya ruang yang baru saja ditutup ikut tersapu.
        $siswa += TutupSesi::kumpulkanTertahanDiRuangTertutup()->count();

        $this->info($sesi->count().' sesi ditutup, '.$siswa.' siswa yang waktunya habis ikut dikumpulkan.');

        return self::SUCCESS;
    }
}
