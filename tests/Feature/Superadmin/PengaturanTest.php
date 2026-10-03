<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected Pengguna $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::lupakan();

        $this->pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_superadmin_menyimpan_pengaturan_seluruh_aplikasi(): void
    {
        $this->actingAs($this->pemilik)->put('/superadmin/pengaturan', [
            'nama_aplikasi' => 'Ujian GIM',
            'kontak_bantuan' => '0812 3456 7890',
            'ambang_peringatan_hari' => '45',
        ])->assertRedirect();

        Pengaturan::lupakan();

        $this->assertSame('Ujian GIM', Pengaturan::ambil('nama_aplikasi'));
        $this->assertSame(45, Pengaturan::angka('ambang_peringatan_hari'));
    }

    // Mode perawatan menahan staf, tetapi tidak pernah menyentuh siswa yang
    // sedang mengerjakan. Menyalakan perawatan di tengah ujian adalah
    // kesalahan yang paling mungkin terjadi, dan akibatnya paling mahal.
    public function test_mode_perawatan_tidak_menghentikan_ujian_siswa(): void
    {
        $this->siapkanSesi();

        Pengaturan::simpan(['mode_perawatan' => '1']);

        $mulai = $this->mulaiUjian();
        $this->kirimSinkron($mulai['token_sesi'], [])->assertOk();
        $this->kirimSinkron($mulai['token_sesi'], [], 'kumpulkan')->assertOk();

        $this->actingAs($this->guru)->get('/guru/paket')->assertRedirect('/perawatan');
    }

    public function test_layar_pengaturan_membawa_seluruh_nilai_beserta_bawaannya(): void
    {
        $this->actingAs($this->pemilik)->get('/superadmin/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Superadmin/Pengaturan')
                ->where('nilai.nama_aplikasi', 'Ujian Sekolah')
                ->where('nilai.ambang_peringatan_hari', '30')
        );
    }

    // Pengumuman ikut di setiap halaman staf, tetapi tidak pernah sampai ke
    // layar siswa. Siswa yang membaca pengumuman di tengah ujian akan
    // bertanya ke pengawas, dan satu ruangan ikut terganggu.
    public function test_pengumuman_sampai_ke_staf_tetapi_tidak_ke_siswa(): void
    {
        $this->siapkanSesi();

        Pengaturan::simpan(['pengumuman' => 'Server dipindah Sabtu malam.']);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pengumuman', 'Server dipindah Sabtu malam.')
        );

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pengumuman', null)
        );
    }
}
