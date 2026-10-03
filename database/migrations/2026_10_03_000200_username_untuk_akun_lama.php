<?php

use App\Support\KataSandiKartu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan pemilik produk 3 Oktober 2026, menyusul migrasi pagi harinya:
// tidak ada lagi yang masuk dengan NISN atau NIP. Siswa dan guru lama yang
// identitasnya masih sama dengan nomor induknya dibuatkan username baru.
// Kata sandinya tetap, tapi kartu siswa lama wajib dicetak ulang.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pengguna')
            ->whereIn('peran', ['siswa', 'guru'])
            ->whereColumn('identitas', 'nomor_induk')
            ->orderBy('id')
            ->get(['id', 'sekolah_id'])
            ->each(fn ($akun) => DB::table('pengguna')->where('id', $akun->id)->update([
                'identitas' => KataSandiKartu::usernameBaru($akun->sekolah_id),
            ]));
    }

    // Tidak dikembalikan. Sesudah impor berikutnya username lama tidak bisa
    // dibedakan lagi dari username buatan sistem.
    public function down(): void {}
};
