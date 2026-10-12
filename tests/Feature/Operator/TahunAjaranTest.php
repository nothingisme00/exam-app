<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class TahunAjaranTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_admin_bisa_menambah_tahun_ajaran(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)
            ->post('/operator/tahun-ajaran', ['nama' => '2026/2027', 'semester' => 1])
            ->assertSessionHas('berhasil');

        $this->assertDatabaseHas('tahun_ajaran', [
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => false,
        ]);
    }

    public function test_tahun_ajaran_yang_sama_tidak_bisa_ditambah_dua_kali(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $isian = ['nama' => '2026/2027', 'semester' => 1];

        $this->actingAs($admin)->post('/operator/tahun-ajaran', $isian);

        $this->actingAs($admin)->post('/operator/tahun-ajaran', $isian)
            ->assertSessionHasErrors('nama');

        $this->assertSame(1, TahunAjaran::count());
    }

    public function test_menyalakan_satu_tahun_ajaran_mematikan_yang_lain(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $lama = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => true,
        ]);

        $baru = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => false,
        ]);

        $this->actingAs($admin)->post("/operator/tahun-ajaran/{$baru->id}/aktifkan");

        $this->assertFalse($lama->fresh()->aktif);
        $this->assertTrue($baru->fresh()->aktif);
    }

    public function test_tahun_ajaran_yang_masih_punya_kelas_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => false,
        ]);

        Kelas::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
        ]);

        $this->actingAs($admin)->delete("/operator/tahun-ajaran/{$tahun->id}")
            ->assertSessionHas('pesan');

        $this->assertDatabaseCount('tahun_ajaran', 1);
    }

    // Tahun ajaran dan tampilan sekolah berbagi satu layar sejak 4 Oktober
    // 2026, jadi daftar tahun ajaran datang bersama prop tampilan.
    // Paket dan jadwal menahan tahun ajarannya lewat kunci asing RESTRICT.
    // Dulu yang diperiksa hanya kelas, jadi operator mendapat halaman galat.
    // Audit 12 Oktober 2026.
    public function test_tahun_ajaran_yang_punya_jadwal_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'UAS Ruang 1',
            'ruangan' => 'Ruang 1',
            'jadwal_mulai' => now()->addDay(),
            'jadwal_selesai' => now()->addDay()->addHours(2),
            'status' => 'terjadwal',
        ]);

        $this->actingAs($admin)->delete("/operator/tahun-ajaran/{$tahun->id}")->assertSessionHas('pesan');

        $this->assertDatabaseHas('tahun_ajaran', ['id' => $tahun->id]);
    }

    public function test_halaman_pengaturan_membawa_daftar_tahun_ajaran(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        Kelas::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
        ]);

        $this->actingAs($admin)->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Pengaturan')
                ->has('tahunAjaran', 1)
                ->where('tahunAjaran.0.nama', '2026/2027')
                ->where('tahunAjaran.0.aktif', true)
                ->where('tahunAjaran.0.jumlah_kelas', 1)
                ->has('pilihanWarna')
        );
    }

    public function test_guru_tidak_bisa_membuka_halaman_admin(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->actingAs($guru)->get('/operator/pengaturan')->assertRedirect('/guru');
    }
}
