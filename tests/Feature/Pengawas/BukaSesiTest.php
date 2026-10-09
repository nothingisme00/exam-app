<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class BukaSesiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null])->save();
    }

    public function test_pengawas_melihat_sesi_yang_ditugaskan_kepadanya(): void
    {
        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Beranda')
                ->has('sesi', 1)
                ->where('sesi.0.ruangan', 'Ruang 3')
        );
    }

    public function test_guru_lain_tidak_melihat_sesi_itu(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 0)
        );
    }

    public function test_membuka_sesi_menerbitkan_token_enam_angka(): void
    {
        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka')
            ->assertSessionHas('berhasil');

        $this->sesi->refresh();

        $this->assertSame('berjalan', $this->sesi->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->sesi->token);
        $this->assertNotNull($this->sesi->token_dibuka_pada);
    }

    public function test_membuka_sesi_dua_kali_tidak_mengganti_token(): void
    {
        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');
        $token = $this->sesi->fresh()->token;

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');

        $this->assertSame($token, $this->sesi->fresh()->token, 'Token yang sudah ditulis di papan tulis tidak boleh berubah.');
    }

    public function test_yang_bukan_pengawas_tidak_bisa_membuka_sesi(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->post('/pengawas/sesi/'.$this->sesi->id.'/buka')->assertForbidden();

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
    }

    public function test_papan_pantau_hanya_terbuka_untuk_pengawasnya(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Pengawas/PapanPantau')
                ->where('sesi.jam_mulai', $this->sesi->jadwal_mulai->format('H:i'))
        );

        $this->actingAs($lain)->get('/pengawas/sesi/'.$this->sesi->id)->assertForbidden();
    }

    public function test_menutup_sesi_menghapus_tokennya(): void
    {
        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');

        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/tutup')
            ->assertSessionHas('berhasil');

        $this->sesi->refresh();

        $this->assertSame('ditutup', $this->sesi->status);
        $this->assertNull($this->sesi->token);
    }
}
