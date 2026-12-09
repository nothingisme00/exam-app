<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Jejak superadmin sengaja terpisah dari log_audit. PRD bagian 12 mengunci
// log_audit pada empat kejadian ujian dan tidak boleh bertambah.
class JejakTest extends TestCase
{
    use RefreshDatabase;

    protected Pengguna $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_membuat_sekolah_tercatat_di_jejak_bukan_di_log_audit(): void
    {
        $this->actingAs($this->pemilik)->post('/superadmin/sekolah', [
            'nama' => 'SMK Bina Karya',
            'kode' => 'bina',
            'berlangganan_sampai' => now()->addMonth()->toDateString(),
            'operator_nama' => 'Ibu Sari',
            'operator_identitas' => 'sari',
            'operator_kata_sandi' => 'rahasia123',
        ]);

        $this->assertDatabaseHas('jejak_superadmin', [
            'aksi' => 'sekolah_dibuat',
            'nama_pelaku' => 'Pemilik Sistem',
            'nama_sekolah' => 'SMK Bina Karya',
        ]);

        $this->assertDatabaseCount('log_audit', 0);

        $this->actingAs($this->pemilik)->get('/superadmin/jejak')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Superadmin/Jejak')
                ->has('daftar.data', 1)
        );
    }
}
