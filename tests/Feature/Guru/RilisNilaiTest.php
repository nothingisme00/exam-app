<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Rilis nilai menunggu ujiannya selesai, termasuk ruang susulan, sama dengan
// cetak daftar nilai. Dikerjakan 25 November 2026. Dulu paket tanpa esai bisa
// dirilis selagi ruang susulan belum mulai.
class RilisNilaiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        // Siti sudah mengumpulkan dan ruangnya sudah ditutup.
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 80])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();
    }

    private function susulan(string $ruang, string $status): PesertaUjian
    {
        $budi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Budi Santoso',
            'identitas' => 'budi1',
            'kata_sandi' => 'rahasia123',
        ]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS · Ruang Susulan',
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => now()->subHour(),
            'jadwal_selesai' => now()->addHour(),
            'status' => $ruang,
        ]);

        $peserta = $sesi->peserta()->create(['siswa_id' => $budi->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk', 'hadir' => true]);
        $peserta->forceFill(['status' => $status, 'dikumpulkan_pada' => $status === 'dikumpulkan' ? now() : null, 'nilai' => $status === 'dikumpulkan' ? 70 : null])->save();

        return $peserta;
    }

    public function test_nilai_tidak_bisa_dirilis_selama_ruang_susulan_belum_selesai(): void
    {
        $this->susulan('berjalan', 'belum_masuk');

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('pesan', 'Nilai bisa dirilis sesudah ujiannya selesai, termasuk ruang susulan.');

        $this->assertFalse($this->peserta->fresh()->dirilis);
    }

    // Dulu daftar Hasil menganggap paket sudah dirilis begitu ada satu siswa
    // yang dirilis, jadi tombol Rilis hilang dan siswa susulan yang
    // mengumpulkan sesudahnya tidak pernah bisa dirilis.
    public function test_siswa_susulan_dirilis_lewat_tombol_yang_sama(): void
    {
        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('berhasil', 'Nilai 1 siswa sudah dirilis.');

        $budi = $this->susulan('ditutup', 'dikumpulkan');

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.dirilis', false)
        );

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('berhasil', 'Nilai 1 siswa sudah dirilis.');

        $this->assertTrue($budi->fresh()->dirilis);

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.dirilis', true)
        );
    }
}
