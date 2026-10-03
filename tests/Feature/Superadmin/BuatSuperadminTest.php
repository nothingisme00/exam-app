<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Di server sungguhan data awal ditolak, jadi superadmin pertama dibuat lewat
// perintah ini. Kata sandinya diketik tersembunyi, tidak pernah tertulis di
// berkas manapun.
class BuatSuperadminTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_pertama_dibuat_lewat_perintah(): void
    {
        $this->artisan('ujian:buat-superadmin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Sistem')
            ->expectsQuestion('Nama pengguna untuk masuk', 'pemilik')
            ->expectsQuestion('Kata sandi, paling sedikit 12 huruf', 'kuda-laut-terbang-99')
            ->assertSuccessful();

        $akun = Pengguna::where('identitas', 'pemilik')->firstOrFail();

        $this->assertSame(Peran::Superadmin, $akun->peran);
        $this->assertNull($akun->sekolah_id);
        $this->assertTrue(Hash::check('kuda-laut-terbang-99', $akun->kata_sandi));
    }

    // Akun ini memegang semua sekolah pelanggan, jadi batasnya lebih ketat
    // dari delapan huruf yang dipakai akun staf.
    public function test_kata_sandi_pendek_ditolak(): void
    {
        $this->artisan('ujian:buat-superadmin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Sistem')
            ->expectsQuestion('Nama pengguna untuk masuk', 'pemilik')
            ->expectsQuestion('Kata sandi, paling sedikit 12 huruf', 'rahasia123')
            ->assertFailed();

        $this->assertSame(0, Pengguna::count());
    }
}
