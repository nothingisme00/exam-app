<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Tiap sekolah punya alamat masuk sendiri, misalnya namadomain.id/gim,
// keputusan pemilik produk 30 September 2026. Layar masuk langsung memakai
// logo dan warna sekolah itu, dan pilihan sekolah tidak perlu muncul lagi.
class AlamatMasukTest extends TestCase
{
    use RefreshDatabase;

    private Sekolah $gim;

    protected function setUp(): void
    {
        parent::setUp();

        Sekolah::create(['nama' => 'SMK Bina Karya', 'aktif' => true]);
        $this->gim = Sekolah::create([
            'nama' => 'SMK Galang Insan Mandiri',
            'aktif' => true,
            'kode' => 'gim',
            'tampilan' => ['warna' => 'ungu'],
        ]);
    }

    private function superadmin(): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_alamat_sekolah_membawa_merek_sekolah_itu_tanpa_pilihan_sekolah(): void
    {
        $this->get('/gim')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Masuk')
                ->where('merek.nama', 'SMK Galang Insan Mandiri')
                ->where('merek.warna', 'ungu')
                ->where('sekolah', [])
        );
    }

    public function test_petunjuk_layar_masuk_memakai_pesan_sekolah(): void
    {
        $this->gim->update(['tampilan' => ['pesan_masuk' => 'Kartu hilang? Datang ke ruang TU.']]);

        $this->get('/gim')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('petunjuk', 'Kartu hilang? Datang ke ruang TU.')
        );
    }

    // NISN bisa saja kembar di dua sekolah. Dari /gim, yang masuk selalu
    // akun sekolah gim.
    public function test_masuk_dari_alamat_sekolah_memakai_sekolah_itu(): void
    {
        $this->get('/gim')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sekolahId', $this->gim->id)
        );
    }

    // Sekolah tunggal tidak butuh alamat sendiri. Layar masuk biasa sudah
    // pasti milik sekolah itu.
    public function test_sekolah_tunggal_memakai_mereknya_di_layar_masuk_biasa(): void
    {
        Sekolah::where('nama', 'SMK Bina Karya')->update(['aktif' => false]);

        $this->get('/masuk')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('merek.nama', 'SMK Galang Insan Mandiri')
                ->where('merek.warna', 'ungu')
                ->where('sekolah', [])
        );
    }

    public function test_kode_tidak_dikenal_dan_sekolah_nonaktif_tidak_ditemukan(): void
    {
        Sekolah::create(['nama' => 'SMK Lama', 'aktif' => false, 'kode' => 'lama']);

        $this->get('/tidakada')->assertNotFound();
        $this->get('/lama')->assertNotFound();
    }

    public function test_superadmin_menetapkan_alamat_masuk_sekolah(): void
    {
        $bina = Sekolah::where('nama', 'SMK Bina Karya')->firstOrFail();

        $this->actingAs($this->superadmin())->put('/superadmin/sekolah/'.$bina->id, [
            'nama' => 'SMK Bina Karya',
            'aktif' => true,
            'kode' => 'Bina-Karya',
        ])->assertSessionHasNoErrors();

        $this->assertSame('bina-karya', $bina->fresh()->kode);
    }

    // Alamat aplikasi selalu menang atas alamat sekolah, jadi sekolah berkode
    // siswa tidak akan pernah bisa dibuka layar masuknya.
    public function test_kode_yang_sama_dengan_alamat_aplikasi_ditolak(): void
    {
        $bina = Sekolah::where('nama', 'SMK Bina Karya')->firstOrFail();
        $pemilik = $this->superadmin();

        foreach (['masuk', 'Siswa', 'up'] as $kode) {
            $this->actingAs($pemilik)->put('/superadmin/sekolah/'.$bina->id, [
                'nama' => 'SMK Bina Karya',
                'aktif' => true,
                'kode' => $kode,
            ])->assertSessionHasErrors('kode');
        }

        $this->assertNull($bina->fresh()->kode);
    }

    // PC lab dipakai bergantian oleh siswa sekolah yang sama. Sesudah keluar,
    // layar masuknya harus tetap layar sekolah itu, bukan layar polos
    // dengan pilihan semua sekolah.
    public function test_keluar_kembali_ke_alamat_masuk_sekolahnya(): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->gim->id,
            'peran' => Peran::Siswa,
            'nama' => 'Siswa Uji',
            'identitas' => '0012345678',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($siswa)->post('/keluar')->assertRedirect('/gim');
    }

    public function test_rinci_sekolah_superadmin_membawa_kodenya(): void
    {
        $this->actingAs($this->superadmin())->get('/superadmin/sekolah/'.$this->gim->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sekolah.kode', 'gim')
        );
    }

    public function test_kode_berisi_spasi_atau_tanda_baca_ditolak(): void
    {
        $bina = Sekolah::where('nama', 'SMK Bina Karya')->firstOrFail();
        $pemilik = $this->superadmin();

        foreach (['smk bina', 'bina.karya', 'b'] as $kode) {
            $this->actingAs($pemilik)->put('/superadmin/sekolah/'.$bina->id, [
                'nama' => 'SMK Bina Karya',
                'aktif' => true,
                'kode' => $kode,
            ])->assertSessionHasErrors('kode');
        }

        $this->assertNull($bina->fresh()->kode);
    }

    public function test_kode_yang_sudah_dipakai_sekolah_lain_ditolak(): void
    {
        $bina = Sekolah::where('nama', 'SMK Bina Karya')->firstOrFail();

        $this->actingAs($this->superadmin())->put('/superadmin/sekolah/'.$bina->id, [
            'nama' => 'SMK Bina Karya',
            'aktif' => true,
            'kode' => 'GIM',
        ])->assertSessionHasErrors('kode');

        $this->assertNull($bina->fresh()->kode);
    }

    // Siswa mengetik alamatnya dari kartu ujian, dan papan ketik HP sering
    // membesarkan huruf pertama sendiri.
    public function test_alamat_berhuruf_besar_tetap_ketemu(): void
    {
        $this->get('/GIM')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('merek.nama', 'SMK Galang Insan Mandiri')
        );
    }
}
