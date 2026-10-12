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
            ->expectsQuestion('Username untuk masuk, 4 sampai 12 huruf', 'pemilik')
            ->expectsQuestion('Kata sandi, 8 sampai 20 huruf', 'kuda-laut-terbang-99')
            ->assertSuccessful();

        $akun = Pengguna::where('identitas', 'pemilik')->firstOrFail();

        $this->assertSame(Peran::Superadmin, $akun->peran);
        $this->assertNull($akun->sekolah_id);
        $this->assertTrue(Hash::check('kuda-laut-terbang-99', $akun->kata_sandi));
    }

    // Batasnya sama dengan semua akun sejak 12 Oktober 2026. Dulu superadmin
    // paling sedikit 12 huruf.
    public function test_kata_sandi_pendek_ditolak(): void
    {
        $this->artisan('ujian:buat-superadmin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Sistem')
            ->expectsQuestion('Username untuk masuk, 4 sampai 12 huruf', 'pemilik')
            ->expectsQuestion('Kata sandi, 8 sampai 20 huruf', 'rahasia')
            ->assertFailed();

        $this->assertSame(0, Pengguna::count());
    }
}
