<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Kepala bilah samping menampilkan nama sekolah. Superadmin bukan warga
// sekolah manapun, jadi yang tampil untuknya nama aplikasi.
class MerekBilahTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_mendapat_nama_aplikasi_sebagai_ganti_sekolah(): void
    {
        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('merek.nama', 'Ujian Sekolah')
        );
    }

    // Layar masuk bersekolah tunggal memakai merek sekolah itu. Superadmin
    // yang sudah masuk tidak boleh ikut kebagian, karena dia bukan warga
    // sekolah itu.
    public function test_superadmin_di_pemasangan_sekolah_tunggal_tetap_melihat_nama_aplikasi(): void
    {
        Sekolah::create(['nama' => 'SMK Satu Satunya', 'aktif' => true]);
        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('merek.nama', 'Ujian Sekolah')
        );
    }
}
