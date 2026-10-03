<?php

namespace Tests\Feature;

use App\Enums\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class HakPeranTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_guru_yang_membuka_halaman_admin_dikembalikan_ke_halamannya_sendiri(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->actingAs($guru)->get('/operator')->assertRedirect('/guru');
    }

    public function test_siswa_hanya_bisa_membuka_halaman_siswa(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');

        $this->actingAs($siswa)->get('/guru')->assertRedirect('/siswa');
        $this->actingAs($siswa)->get('/operator')->assertRedirect('/siswa');
    }

    public function test_admin_tidak_bisa_membuka_halaman_siswa(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)->get('/siswa')->assertRedirect('/operator');
    }

    public function test_yang_belum_masuk_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/guru')->assertRedirect('/masuk');
    }

    public function test_halaman_depan_mengantar_ke_beranda_sesuai_peran(): void
    {
        $panitia = $this->buatAkun(Peran::Operator, 'panitia');

        $this->get('/')->assertRedirect('/masuk');
        $this->actingAs($panitia)->get('/')->assertRedirect('/operator');
    }
}
