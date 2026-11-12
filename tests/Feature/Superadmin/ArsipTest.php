<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ArsipTest extends TestCase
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

    // Sekolah yang berhenti berlangganan diarsipkan, bukan dihapus. Nilai
    // ujian adalah catatan resmi sekolah, dan menghapusnya karena urusan
    // pembayaran tidak bisa dibenarkan.
    public function test_sekolah_diarsipkan_tidak_bisa_dimasuki_tetapi_datanya_utuh(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Pergi', 'aktif' => true]);
        Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Operator,
            'nama' => 'Ibu Sari',
            'identitas' => 'sari',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($this->pemilik)
            ->put('/superadmin/sekolah/'.$sekolah->id.'/arsip')
            ->assertRedirect();

        $this->post('/keluar');

        $this->post('/masuk', [
            'identitas' => 'sari',
            'kata_sandi' => 'rahasia123',
        ])->assertSessionHasErrors('identitas');

        $this->assertNotNull($sekolah->fresh()->diarsipkan_pada);
        $this->assertDatabaseHas('pengguna', ['identitas' => 'sari']);
    }

    // Formulir Keterangan membawa sakelar aktif. Dulu menyimpannya untuk
    // sekolah yang diarsipkan diam diam menyalakannya lagi, padahal layar
    // superadmin tetap menyebutnya diarsipkan. Hanya Pulihkan yang boleh
    // menyalakan sekolah arsip. Audit November 2026.
    public function test_menyimpan_keterangan_tidak_menyalakan_sekolah_arsip(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Pergi', 'aktif' => false]);
        $sekolah->forceFill(['diarsipkan_pada' => now()])->save();

        $this->actingAs($this->pemilik)->put('/superadmin/sekolah/'.$sekolah->id, [
            'nama' => 'SMK Pergi',
            'aktif' => true,
        ])->assertRedirect();

        $this->assertFalse($sekolah->fresh()->aktif);
    }

    // Mengarsipkan sekaligus mematikan. Akun sekolah itu yang masih
    // memegang sesi ikut dikeluarkan di permintaan berikutnya.
    public function test_operator_yang_sedang_masuk_dikeluarkan_saat_sekolahnya_diarsipkan(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Pergi', 'aktif' => true]);
        $operator = Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Operator,
            'nama' => 'Ibu Sari',
            'identitas' => 'sari',
            'kata_sandi' => 'rahasia123',
        ]);

        $sekolah->update(['aktif' => false, 'diarsipkan_pada' => now()]);

        $this->actingAs($operator)->get('/operator')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_daftar_sekolah_menandai_yang_diarsipkan(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Pergi', 'aktif' => true]);
        $this->actingAs($this->pemilik)->put('/superadmin/sekolah/'.$sekolah->id.'/arsip');

        $this->actingAs($this->pemilik)->get('/superadmin/sekolah')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Superadmin/Sekolah')
                ->where('daftar.0.diarsipkan', true)
        );
    }

    // Berkasnya berisi teks soal dan nilai, dan PRD bagian 3 melarang
    // superadmin menyentuh keduanya. Operator sekolah itu yang mengunduhnya,
    // lihat UnduhDataTest.
    public function test_superadmin_tidak_bisa_mengunduh_data_sekolah(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Pergi', 'aktif' => true]);

        $this->actingAs($this->pemilik)
            ->get('/superadmin/sekolah/'.$sekolah->id.'/unduh')
            ->assertNotFound();
    }
}
