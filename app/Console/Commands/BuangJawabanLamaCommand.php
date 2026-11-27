<?php

namespace App\Console\Commands;

use App\Models\PaketUjian;
use App\Support\BuangJawabanLama;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Jawaban mentah siswa dibuang sebulan sesudah ujian terakhir paket itu
// selesai, keputusan pemilik produk 4 Oktober 2026. Operator boleh menekan
// lebih awal dari layar Hasil, dan perintah ini jaring supaya paket yang
// terlupakan tidak menumpuk selamanya.
//
// Aturannya di App\Support\BuangJawabanLama, bukan di sini, karena tombol
// operator memakai penjaga yang sama.
#[Signature('ujian:buang-jawaban-lama {--lihat-saja : Tampilkan saja tanpa membuang}')]
#[Description('Membuang jawaban mentah siswa dari ujian yang sudah lama selesai')]
class BuangJawabanLamaCommand extends Command
{
    public function handle(): int
    {
        // Paket yang sudah pernah dibuang disaring di database supaya tabel
        // paket tidak dibaca utuh tiap pekan.
        $calon = PaketUjian::whereNull('jawaban_dibuang_pada')
            ->whereIn('status', ['terkunci', 'selesai'])
            ->get()
            ->filter(fn (PaketUjian $paket) => BuangJawabanLama::bolehDibuang($paket));

        if ($calon->isEmpty()) {
            $this->info('Tidak ada paket yang jawabannya perlu dibuang.');

            return self::SUCCESS;
        }

        if ($this->option('lihat-saja')) {
            $this->info($calon->count().' paket siap dibuang, tidak ada yang disentuh.');
            $calon->each(fn (PaketUjian $paket) => $this->line('  '.$paket->nama));

            return self::SUCCESS;
        }

        $jawaban = $calon->sum(fn (PaketUjian $paket) => BuangJawabanLama::buang($paket));

        $this->info($calon->count().' paket dibuang jawabannya, '.$jawaban.' baris jawaban terhapus.');

        return self::SUCCESS;
    }
}
