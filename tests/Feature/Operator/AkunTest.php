<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Operator mengganti kata sandinya sendiri dari kartu Akun saya di
// Pengaturan. Dulu lewat baris dirinya di daftar Guru, yang sejak 12 November
// 2026 hanya berisi guru.
class AkunTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_pengaturan_menampilkan_akun_sendiri(): void
    {
        $this->actingAs($this->operator)->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('akun.nama', 'Pengguna Uji')
                ->where('akun.username', 'operator')
        );
    }

    public function test_ganti_kata_sandi_sendiri(): void
    {
        $this->actingAs($this->operator)->put('/operator/akun/kata-sandi', [
            'kata_sandi_lama' => 'rahasia123',
            'kata_sandi' => 'sandibarusaya',
        ])->assertSessionHas('berhasil');

        $operator = $this->operator->fresh();

        $this->assertTrue(Hash::check('sandibarusaya', $operator->kata_sandi));
        $this->assertNull($operator->kata_sandi_kartu);

        // Perangkat yang mengganti tetap masuk.
        $this->get('/operator/pengaturan')->assertOk();
    }

    public function test_kata_sandi_lama_yang_salah_ditolak(): void
    {
        $this->actingAs($this->operator)->put('/operator/akun/kata-sandi', [
            'kata_sandi_lama' => 'bukanini1',
            'kata_sandi' => 'sandibarusaya',
        ])->assertSessionHasErrors('kata_sandi_lama');

        $this->assertTrue(Hash::check('rahasia123', $this->operator->fresh()->kata_sandi));
    }
}
