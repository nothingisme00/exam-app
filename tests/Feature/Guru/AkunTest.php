<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Guru boleh mengganti kata sandi dari tabel akun guru, tidak wajib. HP guru
// diingat supaya kata sandi hanya diketik lagi saat ganti perangkat.
class AkunTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $guru;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = $this->buatAkun(Peran::Guru, 'hkrt48217');
        $this->guru->update(['kata_sandi' => 'sandikartu', 'kata_sandi_kartu' => 'sandikartu']);
    }

    public function test_ganti_kata_sandi_mengosongkan_salinan_di_tabel(): void
    {
        $this->actingAs($this->guru)->put('/guru/akun/kata-sandi', [
            'kata_sandi_lama' => 'sandikartu',
            'kata_sandi' => 'sandibarusaya',
        ])->assertSessionHas('berhasil');

        $guru = $this->guru->fresh();

        $this->assertTrue(Hash::check('sandibarusaya', $guru->kata_sandi));
        $this->assertNull($guru->kata_sandi_kartu);
    }

    public function test_kata_sandi_lama_yang_salah_ditolak(): void
    {
        $this->actingAs($this->guru)->put('/guru/akun/kata-sandi', [
            'kata_sandi_lama' => 'bukanini',
            'kata_sandi' => 'sandibarusaya',
        ])->assertSessionHasErrors('kata_sandi_lama');

        $this->assertSame('sandikartu', $this->guru->fresh()->kata_sandi_kartu);
    }

    public function test_guru_diingat_tetapi_siswa_tidak(): void
    {
        $this->post('/masuk', ['identitas' => 'hkrt48217', 'kata_sandi' => 'sandikartu'])
            ->assertRedirect()
            ->assertCookie(auth()->guard()->getRecallerName());

        $this->assertNotNull($this->guru->fresh()->remember_token);

        auth()->logout();

        $siswa = $this->buatAkun(Peran::Siswa, 'pqmn23456');

        $this->post('/masuk', ['identitas' => 'pqmn23456', 'kata_sandi' => 'rahasia123'])
            ->assertRedirect()
            ->assertCookieMissing(auth()->guard()->getRecallerName());

        $this->assertNull($siswa->fresh()->remember_token);
    }
}
