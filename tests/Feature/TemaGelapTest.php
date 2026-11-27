<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Mode gelap hanya untuk staf, keputusan pemilik produk 27 November 2026.
// app.blade.php menulis data-tema di halaman pertama supaya tidak berkedip
// putih, dan siswa tidak pernah gelap walaupun perangkatnya pernah dipakai
// staf yang memilih gelap.
class TemaGelapTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_berkuki_gelap_mendapat_halaman_gelap(): void
    {
        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->withUnencryptedCookie('tema', 'gelap')->get('/superadmin')
            ->assertOk()
            ->assertSee('data-tema="gelap"', false);
    }

    public function test_staf_tanpa_kuki_tetap_terang(): void
    {
        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->get('/superadmin')
            ->assertOk()
            ->assertDontSee('data-tema="gelap"', false);
    }

    public function test_siswa_berkuki_gelap_tetap_terang(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Terang', 'aktif' => true]);
        $siswa = Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => 'hkrt48297',
            'kata_sandi' => 'rahasia123',
            'aktif' => true,
        ]);

        $this->actingAs($siswa)->withUnencryptedCookie('tema', 'gelap')->get('/siswa')
            ->assertOk()
            ->assertDontSee('data-tema="gelap"', false);
    }

    public function test_layar_masuk_tetap_terang(): void
    {
        $this->withUnencryptedCookie('tema', 'gelap')->get('/masuk')
            ->assertOk()
            ->assertDontSee('data-tema="gelap"', false);
    }
}
