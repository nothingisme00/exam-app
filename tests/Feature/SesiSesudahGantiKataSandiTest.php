<?php

namespace Tests\Feature;

use App\Enums\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Mengganti kata sandi wajib mengeluarkan perangkat lain yang sudah masuk,
// audit 9 Oktober 2026. Guru masuk dengan ingat saya yang berlaku lama, jadi
// dulu orang yang sempat masuk memakai kata sandi dari tabel akun guru tetap
// bisa masuk walaupun kata sandinya sudah diganti.
class SesiSesudahGantiKataSandiTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_perangkat_lain_keluar_begitu_kata_sandi_diganti(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $sidikLama = $guru->kata_sandi;

        // Operator menekan Kata sandi baru, atau guru menggantinya dari HP lain.
        $guru->update(['kata_sandi' => 'sandibaru123']);

        $this->actingAs($guru)
            ->withSession(['password_hash_web' => $sidikLama])
            ->get('/guru')
            ->assertRedirect('/masuk');

        $this->assertGuest();
    }

    public function test_perangkat_yang_mengganti_kata_sandinya_sendiri_tetap_masuk(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->actingAs($guru)
            ->withSession(['password_hash_web' => $guru->kata_sandi])
            ->put('/guru/akun/kata-sandi', ['kata_sandi_lama' => 'rahasia123', 'kata_sandi' => 'sandibaru123'])
            ->assertSessionHas('berhasil');

        $this->get('/guru')->assertOk();
    }
}
