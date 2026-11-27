<?php

namespace App\Console\Commands;

use App\Models\PilihanSoal;
use App\Models\Soal;
use App\Models\Stimulus;
use App\Support\SoalYatim;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

// Guru yang mengunggah gambar di layar pratinjau impor lalu menutup halaman
// tanpa menyimpan meninggalkan berkas tanpa pemilik. Satu musim ujian bisa
// menumpuk ratusan, dan tidak ada yang akan menghapusnya sendiri.
//
// Diberi tenggang sehari supaya pratinjau yang masih dibuka guru tidak ikut
// terbuang di tengah pekerjaannya.
//
// Baris soal yatim disapu lebih dulu, dan urutannya wajib begitu. Soal yang
// sudah lepas dari paket manapun masih mencatat nama gambarnya, jadi selama
// barisnya hidup gambarnya terhitung masih dipakai dan tidak akan pernah
// terbuang.
#[Signature('ujian:bersihkan-gambar {--lihat-saja : Tampilkan saja tanpa menghapus}')]
#[Description('Menghapus soal dan gambar yang tidak dipakai paket manapun')]
class BersihkanGambarSoal extends Command
{
    private const FOLDER = 'soal';

    private const TENGGANG_JAM = 24;

    public function handle(): int
    {
        $this->sapuSoalYatim();

        $cakram = Storage::disk('public');
        // Gambar cerita dan gambar pilihan (sejak 19 November 2026) ikut
        // disimpan di folder yang sama lewat GambarSoal. Tanpa pilihan_soal di
        // sini, semua gambar pilihan terhapus pada Minggu pertama.
        $dipakai = Soal::whereNotNull('gambar')->pluck('gambar')
            ->merge(Stimulus::whereNotNull('gambar')->pluck('gambar'))
            ->merge(PilihanSoal::whereNotNull('gambar')->pluck('gambar'))
            ->flip();
        $batas = now()->subHours(self::TENGGANG_JAM)->timestamp;

        $yatim = collect($cakram->files(self::FOLDER))
            ->reject(fn (string $berkas) => $dipakai->has($berkas))
            ->filter(fn (string $berkas) => $cakram->lastModified($berkas) < $batas)
            ->values();

        if ($yatim->isEmpty()) {
            $this->info('Tidak ada gambar tanpa pemilik.');

            return self::SUCCESS;
        }

        if ($this->option('lihat-saja')) {
            $this->info($yatim->count().' gambar tanpa pemilik ditemukan, tidak ada yang dihapus.');
            $yatim->each(fn (string $berkas) => $this->line('  '.$berkas));

            return self::SUCCESS;
        }

        $cakram->delete($yatim->all());

        $this->info($yatim->count().' gambar tanpa pemilik sudah dihapus.');

        return self::SUCCESS;
    }

    private function sapuSoalYatim(): void
    {
        if ($this->option('lihat-saja')) {
            $this->info(SoalYatim::jumlah().' soal tanpa paket ditemukan, tidak ada yang dihapus.');

            return;
        }

        $jumlah = SoalYatim::bersihkanSemua();

        $this->info($jumlah.' soal tanpa paket sudah dihapus.');
    }
}
