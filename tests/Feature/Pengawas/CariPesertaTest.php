<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Siswa yang datang ke meja panitia tidak perlu ditanya duduk di ruang mana.
// Operator mengetik nama atau NISN-nya lalu langsung bisa menolong.
class CariPesertaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_operator_menemukan_siswa_lewat_nama_atau_awalan_nisn(): void
    {
        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=siti')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/CariPeserta')
                ->where('cari', 'siti')
                ->has('peserta', 1)
                ->where('peserta.0.nama', 'Siti Rahma')
                ->where('peserta.0.ruangan', 'Ruang 3')
                ->where('peserta.0.sesi_id', $this->sesi->id)
        );

        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=00512')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('peserta', 1)
        );

        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=34567')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('peserta', 0)
        );
    }

    public function test_pencarian_menjangkau_semua_ruang(): void
    {
        $ruangLain = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 7',
            'ruangan' => 'Ruang 7',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
        ]);

        $this->tempatkan($ruangLain, 'Siti Aminah', '0059999999');

        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=siti')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('peserta', 2)
        );
    }

    public function test_siswa_sekolah_lain_tidak_ikut_tercari(): void
    {
        $sekolahLain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunLain = TahunAjaran::create([
            'sekolah_id' => $sekolahLain->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);
        $sesiLain = SesiUjian::create([
            'tahun_ajaran_id' => $tahunLain->id,
            'nama' => 'UAS Tetangga',
            'ruangan' => 'Ruang 1',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
        ]);

        $this->tempatkan($sesiLain, 'Siti Tetangga', '0058888888', $sekolahLain->id);

        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=siti')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('peserta', 1)
                ->where('peserta.0.nama', 'Siti Rahma')
        );
    }

    public function test_satu_huruf_belum_mencari(): void
    {
        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=s')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('peserta', 0)
        );
    }

    public function test_guru_tidak_membuka_halaman_cari(): void
    {
        $this->actingAs($this->guru)->get('/pengawas/peserta?cari=siti')->assertForbidden();
    }

    public function test_kotak_cari_hanya_ditawarkan_kepada_operator(): void
    {
        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('bisaCari', true)
        );

        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('bisaCari', false)
        );
    }

    // Tanggal langganan bisa terlewat di tengah pekan ujian. Operator tetap
    // harus bisa menolong siswa pada pagi hari ujian.
    public function test_langganan_habis_tidak_mengunci_pertolongan_hari_ujian(): void
    {
        $this->guru->sekolah->update(['berlangganan_sampai' => now()->subMonth()]);
        $this->mulaiUjian();

        $this->actingAs($this->operator)->get('/pengawas/peserta?cari=siti')->assertOk();

        $this->actingAs($this->operator)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/kumpulkan')
            ->assertOk()
            ->assertJsonPath('status', 'dikumpulkan');
    }

    private function tempatkan(SesiUjian $sesi, string $nama, string $nisn, ?int $sekolahId = null): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $sekolahId ?? $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => $nisn,
            'kata_sandi' => 'rahasia123',
        ]);

        $sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);
    }
}
