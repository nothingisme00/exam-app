<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Siswa yang keluar halaman ujian terkunci sampai pengawas menekan Izinkan
// lanjut, keputusan pemilik produk 12 November 2026. Membukanya lewat alamat
// izinkan masuk ulang yang sudah ada, jadi alamat API tetap tujuh.
class KunciKeluarTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private string $tokenSesi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->tokenSesi = $this->mulaiUjian()['token_sesi'];
    }

    public function test_keluar_halaman_mengunci_siswa(): void
    {
        $this->kirimKeluar(1)->assertOk();

        $this->assertTrue($this->peserta->fresh()->terkunci);
    }

    public function test_kiriman_tanpa_keluar_baru_tidak_mengunci(): void
    {
        $this->kirimKeluar(0)->assertOk();

        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    // Sebelum pengawas mengizinkan, HP tidak bisa membuka dirinya sendiri
    // lewat token ruang.
    public function test_belum_diizinkan_masuk_lagi_ditolak(): void
    {
        $this->kirimKeluar(1);

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertJsonPath('kode', 'sesi_pindah');
    }

    public function test_izinkan_lanjut_membuka_kunci_dan_hp_bisa_masuk_lagi(): void
    {
        $this->kirimKeluar(1);

        $this->izinkan($this->guru)->assertOk();
        $this->assertFalse($this->peserta->fresh()->terkunci);

        $this->mulaiUjian();
    }

    public function test_papan_pantau_menyebut_siswa_yang_terkunci(): void
    {
        $this->kirimKeluar(1);

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.terkunci', true);
    }

    // Siswa dari rumah tidak terlihat pengawas ruang, jadi yang membukanya
    // operator, sama dengan yang memberi izinnya.
    public function test_siswa_dari_rumah_yang_terkunci_hanya_dibuka_operator(): void
    {
        $this->peserta->forceFill(['dari_rumah' => true])->save();
        $this->kirimKeluar(1);

        $this->izinkan($this->guru)->assertForbidden();
        $this->assertTrue($this->peserta->fresh()->terkunci);

        $this->izinkan($this->buatAkun(Peran::Operator, 'operator'))->assertOk();
        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    private function kirimKeluar(int $keluar): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson(
            '/api/ujian/sinkron',
            ['perubahan' => [], 'keluar' => $keluar],
            ['X-Token-Sesi' => $this->tokenSesi],
        );
    }

    private function izinkan(Pengguna $oleh): TestResponse
    {
        return $this->actingAs($oleh)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang');
    }
}
