<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LanggananTest extends TestCase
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

    protected function sekolah(string $nama = 'SMK Uji'): Sekolah
    {
        return Sekolah::create(['nama' => $nama, 'aktif' => true]);
    }

    public function test_superadmin_membuat_paket_langganan(): void
    {
        $this->actingAs($this->pemilik)->post('/superadmin/paket', [
            'nama' => 'Menengah',
            'harga' => 3500000,
            'lama_bulan' => 12,
            'batas_siswa' => 500,
            'keterangan' => 'Untuk sekolah sampai 500 siswa.',
        ])->assertRedirect();

        $this->assertDatabaseHas('paket_langganan', [
            'nama' => 'Menengah',
            'harga' => 3500000,
            'lama_bulan' => 12,
            'batas_siswa' => 500,
        ]);
    }

    public function test_daftar_paket_menunjukkan_berapa_sekolah_memakainya(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Tahunan', 'harga' => 3000000, 'lama_bulan' => 12]);
        $this->sekolah()->update(['paket_id' => $paket->id]);

        $this->actingAs($this->pemilik)->get('/superadmin/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Superadmin/Paket')
                ->where('daftar.0.jumlah_sekolah', 1)
        );
    }

    // Perpanjangan menyambung dari akhir periode yang masih berjalan, bukan
    // menimpanya. Sekolah yang membayar lebih awal tidak boleh kehilangan
    // sisa hari yang sudah dibayarnya.
    public function test_perpanjangan_menyambung_dari_akhir_periode_yang_masih_berjalan(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Tahunan', 'harga' => 3000000, 'lama_bulan' => 12]);
        $sekolah = $this->sekolah();
        $sekolah->update(['berlangganan_sampai' => now()->addMonths(2)->toDateString()]);

        $this->actingAs($this->pemilik)
            ->post('/superadmin/sekolah/'.$sekolah->id.'/langganan', [
                'paket_id' => $paket->id,
                'dibayar_pada' => now()->toDateString(),
                'cara_bayar' => 'transfer',
            ])->assertRedirect();

        $sekolah->refresh();

        $this->assertSame(
            now()->addMonths(2)->addYear()->toDateString(),
            $sekolah->berlangganan_sampai->toDateString(),
        );

        $this->assertDatabaseHas('langganan', [
            'sekolah_id' => $sekolah->id,
            'nama_paket' => 'Tahunan',
            'harga' => 3000000,
        ]);
    }

    // Sekolah yang telat membayar tidak ditagih hari hari yang sudah lewat.
    // Periodenya mulai hari ini.
    public function test_perpanjangan_setelah_habis_mulai_hari_ini(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Tahunan', 'harga' => 3000000, 'lama_bulan' => 12]);
        $sekolah = $this->sekolah();
        $sekolah->update(['berlangganan_sampai' => now()->subMonths(3)->toDateString()]);

        $this->actingAs($this->pemilik)
            ->post('/superadmin/sekolah/'.$sekolah->id.'/langganan', ['paket_id' => $paket->id]);

        $sekolah->refresh();

        $this->assertSame(
            now()->startOfDay()->addYear()->subDay()->toDateString(),
            $sekolah->berlangganan_sampai->toDateString(),
        );
    }

    public function test_halaman_sekolah_membawa_riwayat_langganan_dan_pemakaian(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Tahunan', 'harga' => 3000000, 'lama_bulan' => 12]);
        $sekolah = $this->sekolah();

        $this->actingAs($this->pemilik)
            ->post('/superadmin/sekolah/'.$sekolah->id.'/langganan', ['paket_id' => $paket->id]);

        $this->actingAs($this->pemilik)
            ->get('/superadmin/sekolah/'.$sekolah->id)
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->component('Superadmin/SekolahRinci')
                    ->has('riwayat', 1)
                    ->where('riwayat.0.nama_paket', 'Tahunan')
                    ->has('pemakaian')
                    ->has('paket')
            );
    }

    // Layar langganan hanya berisi yang jatuh tempo, bukan seluruh sekolah.
    // Kalau semuanya ditampilkan, yang mendesak tenggelam.
    public function test_layar_langganan_hanya_memuat_yang_jatuh_tempo(): void
    {
        $this->sekolah('SMK Aman')->update(['berlangganan_sampai' => now()->addYear()]);
        $this->sekolah('SMK Segera')->update(['berlangganan_sampai' => now()->addDays(5)]);

        $this->actingAs($this->pemilik)->get('/superadmin/langganan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Superadmin/Langganan')
                ->has('jatuhTempo', 1)
                ->where('jatuhTempo.0.nama', 'SMK Segera')
                ->has('pemasukan')
        );
    }
}
