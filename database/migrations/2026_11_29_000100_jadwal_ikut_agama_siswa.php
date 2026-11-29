<?php

use App\Models\TahunAjaran;
use App\Support\JadwalSiswa;
use Illuminate\Database\Migrations\Migration;

// Jadwal ikut agama dan jurusan siswa, keputusan pemilik produk 29 November
// 2026. Siswa yang agamanya terlanjur diubah sebelum hari itu masih di daftar
// hadir ujian agama lamanya, jadi dibetulkan sekali di sini lewat pintu yang
// sama dengan Ubah siswa. Hanya siswa yang belum masuk di ruang yang belum
// dibuka, jadi tidak ada jawaban maupun nilai yang tersentuh. Jalankan di luar
// jam ujian.
//
// Turunnya kosong, karena baris yang dipindah memang salah.
return new class extends Migration
{
    public function up(): void
    {
        TahunAjaran::where('aktif', true)->each(fn (TahunAjaran $tahun) => JadwalSiswa::ikutiSasaranSemua($tahun));
    }

    public function down(): void {}
};
