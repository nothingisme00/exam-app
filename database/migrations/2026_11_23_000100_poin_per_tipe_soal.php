<?php

use App\Models\PaketUjian;
use App\Support\BobotOtomatis;
use Illuminate\Database\Migrations\Migration;

// Poin per tipe soal, keputusan pemilik produk 23 November 2026. Paket yang
// sudah dikunci tetapi belum ada siswa yang mulai ikut dihitung ulang, supaya
// ujian berikutnya langsung memakai aturan baru. Paket yang sudah dikerjakan
// siswa tidak disentuh, karena bobot ujian yang sudah berjalan tidak boleh
// berubah (PRD 7.3). Paket draf dan diajukan dihitung saat dikunci.
//
// Jalankan di luar jam ujian. Turunnya kosong, karena poin lama sama rata
// bisa dihitung lagi kapan saja dan tidak ada data yang hilang.
return new class extends Migration
{
    public function up(): void
    {
        PaketUjian::where('status', 'terkunci')
            ->whereDoesntHave('peserta', fn ($peserta) => $peserta->where('status', '!=', 'belum_masuk'))
            ->each(fn (PaketUjian $paket) => BobotOtomatis::terapkan($paket));
    }

    public function down(): void {}
};
