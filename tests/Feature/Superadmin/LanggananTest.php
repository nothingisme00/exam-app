<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\PerpanjangLangganan;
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

    private function catat(Sekolah $sekolah, PaketLangganan $paket): void
    {
        $this->actingAs($this->pemilik)
            ->post('/superadmin/sekolah/'.$sekolah->id.'/langganan', [
                'paket_id' => $paket->id,
                'dibayar_pada' => now()->toDateString(),
            ]);
    }

    public function test_hanya_periode_terakhir_yang_bisa_dibatalkan(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Semester', 'harga' => 1500000, 'lama_bulan' => 6]);
        $sekolah = $this->sekolah();
        $sekolah->update(['berlangganan_sampai' => '2026-12-31']);
        $this->catat($sekolah, $paket);
        $this->catat($sekolah, $paket);
        [$pertama, $kedua] = Langganan::orderBy('sampai')->get()->all();

        $this->actingAs($this->pemilik)
            ->delete('/superadmin/sekolah/'.$sekolah->id.'/langganan/'.$pertama->id)
            ->assertSessionHas('pesan', 'Hanya periode terakhir yang bisa dibatalkan.');
        $this->assertSame(2, Langganan::count());

        $this->actingAs($this->pemilik)
            ->delete('/superadmin/sekolah/'.$sekolah->id.'/langganan/'.$kedua->id)
            ->assertSessionHas('berhasil');
        $this->assertSame('2027-06-30', $sekolah->fresh()->berlangganan_sampai->toDateString());
    }

    // Dulu membatalkan satu satunya periode mengosongkan tanggal berlaku, dan
    // kosong berarti tanpa batas.
    public function test_membatalkan_periode_terakhir_yang_tersisa_tidak_jadi_tanpa_batas(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Semester', 'harga' => 1500000, 'lama_bulan' => 6]);
        $sekolah = $this->sekolah();
        $this->catat($sekolah, $paket);

        $this->actingAs($this->pemilik)
            ->delete('/superadmin/sekolah/'.$sekolah->id.'/langganan/'.Langganan::first()->id);

        $sekolah->refresh();
        $this->assertSame(now()->subDay()->toDateString(), $sekolah->berlangganan_sampai->toDateString());
        $this->assertFalse($sekolah->langgananBerlaku());
    }

    public function test_pembayaran_tripay_tidak_bisa_dibatalkan(): void
    {
        $sekolah = $this->sekolah();
        $langganan = PerpanjangLangganan::tambah($sekolah, null, null, [
            'nama_paket' => 'Semester', 'lama_bulan' => 6, 'referensi_bayar' => 'T0001ABC',
        ]);

        $this->actingAs($this->pemilik)
            ->delete('/superadmin/sekolah/'.$sekolah->id.'/langganan/'.$langganan->id)
            ->assertSessionHas('pesan', 'Pembayaran lewat Tripay tidak bisa dibatalkan.');

        $this->assertSame(1, Langganan::count());
        $this->actingAs($this->pemilik)->get('/superadmin/sekolah/'.$sekolah->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('riwayat.0.referensi', 'T0001ABC')
                ->where('riwayat.0.bisa_dibatalkan', false));
    }

    public function test_superadmin_memilih_paket_sekolah_tanpa_mencatat_periode(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Semester', 'harga' => 1500000, 'lama_bulan' => 6]);
        $sekolah = $this->sekolah();

        $this->actingAs($this->pemilik)
            ->put('/superadmin/sekolah/'.$sekolah->id.'/paket', ['paket_id' => $paket->id])
            ->assertSessionHas('berhasil');

        $this->assertSame($paket->id, $sekolah->fresh()->paket_id);
        $this->assertSame(0, Langganan::count());
        $this->assertDatabaseHas('jejak_superadmin', ['aksi' => 'paket_sekolah_diubah']);
    }

    public function test_pilihan_paket_menyebut_tanggal_berlaku_barunya(): void
    {
        PaketLangganan::create(['nama' => 'Semester', 'harga' => 1500000, 'lama_bulan' => 6]);
        $sekolah = $this->sekolah();
        $sekolah->update(['berlangganan_sampai' => '2026-12-31']);

        $this->actingAs($this->pemilik)->get('/superadmin/sekolah/'.$sekolah->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.sampai_baru', '30 Juni 2027')
                ->where('hariIni', now()->toDateString())
                ->has('keadaan.keadaan'));
    }

    public function test_pembayaran_terbaru_dan_paket_terpakai_tidak_bisa_dihapus(): void
    {
        $paket = PaketLangganan::create(['nama' => 'Semester', 'harga' => 1500000, 'lama_bulan' => 6]);
        PaketLangganan::create(['nama' => 'Kosong', 'harga' => 1, 'lama_bulan' => 1]);
        $this->catat($this->sekolah('SMK Harapan'), $paket);

        $this->actingAs($this->pemilik)->get('/superadmin/langganan')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('terbaru.0.sekolah', 'SMK Harapan')
                ->where('terbaru.0.harga', 1500000)
                ->where('terbaru.0.tripay', false));

        $this->actingAs($this->pemilik)->get('/superadmin/paket')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('daftar.0.nama', 'Kosong')
                ->where('daftar.0.bisa_dihapus', true)
                ->where('daftar.1.bisa_dihapus', false));
    }
}
