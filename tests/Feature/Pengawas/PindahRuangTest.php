<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Fuad mengerjakan di jadwal yang namanya mirip dengan ruang gabungan XII TLM
// + XII DKV, jadi tidak muncul di papan pengawas ruang itu. Operator
// memindahnya tanpa memutus ujiannya, keputusan pemilik produk 3 Desember 2026.
class PindahRuangTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    private SesiUjian $tujuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(9, 0));

        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->tujuan = $this->ruangLain('Ruang 4');
    }

    public function test_operator_memindah_siswa_yang_mengerjakan_tanpa_memutus_ujiannya(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];

        $this->pindah()->assertOk()->assertJson(['ruangan' => 'Ruang 4']);

        $peserta = $this->peserta->fresh();
        $this->assertSame($this->tujuan->id, $peserta->sesi_id);
        $this->assertSame($token, $peserta->token_sesi);
        $this->assertSame('mengerjakan', $peserta->status);

        $this->kirimSinkron($token, [])->assertOk();

        $this->actingAs($this->operator)->getJson('/api/pengawas/sesi/'.$this->tujuan->id.'/pantau')
            ->assertJsonPath('peserta.0.nama', 'Siti Rahma');
        $this->actingAs($this->operator)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonCount(0, 'peserta');
    }

    public function test_guru_pengawas_ditolak(): void
    {
        $this->mulaiUjian();

        $this->actingAs($this->guru)
            ->postJson($this->alamat(), ['sesi_id' => $this->tujuan->id])
            ->assertForbidden();
        $this->actingAs($this->guru)->getJson($this->alamat())->assertForbidden();

        $this->assertSame($this->sesi->id, $this->peserta->fresh()->sesi_id);
    }

    public function test_siswa_yang_belum_mulai_atau_sudah_mengumpulkan_tidak_dipindah(): void
    {
        $this->pindah()->assertStatus(422);

        $this->peserta->forceFill(['status' => 'dikumpulkan'])->save();
        $this->pindah()->assertStatus(422);

        $this->assertSame($this->sesi->id, $this->peserta->fresh()->sesi_id);
    }

    public function test_ruang_tujuan_yang_tidak_berjalan_ditolak(): void
    {
        $this->mulaiUjian();

        foreach ([
            ['status' => 'terjadwal', 'token' => null],
            ['status' => 'ditutup', 'token' => null],
            ['status' => 'berjalan', 'jadwal_mulai' => now()->addMinutes(5)],
        ] as $keadaan) {
            $this->tujuan->forceFill($keadaan)->save();

            $this->pindah()->assertStatus(422);
        }

        $this->assertSame($this->sesi->id, $this->peserta->fresh()->sesi_id);
    }

    public function test_ruang_ulangan_harian_ditolak(): void
    {
        $this->mulaiUjian();

        $ulangan = $this->buatPaketDraf(['nama' => 'UH Aljabar', 'jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']);
        $teman = $this->buatAkun(Peran::Siswa, 'teman');
        $this->tujuan->peserta()->create(['siswa_id' => $teman->id, 'paket_id' => $ulangan->id, 'status' => 'belum_masuk', 'hadir' => true]);

        $this->pindah()->assertStatus(422);
    }

    public function test_ruang_sekolah_lain_404(): void
    {
        $this->mulaiUjian();

        $sekolah = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahun = TahunAjaran::create(['sekolah_id' => $sekolah->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $this->tujuan->forceFill(['tahun_ajaran_id' => $tahun->id])->save();

        $this->pindah()->assertNotFound();
        $this->assertSame($this->sesi->id, $this->peserta->fresh()->sesi_id);
    }

    public function test_pilihan_menaruh_ruang_berisi_teman_sekelas_paling_atas(): void
    {
        $this->mulaiUjian();

        $kosong = $this->ruangLain('Ruang 1');
        $teman = $this->buatAkun(Peran::Siswa, 'teman');
        $this->kelas->siswa()->attach($teman->id, ['nomor_absen' => 2]);
        $this->tujuan->peserta()->create(['siswa_id' => $teman->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk', 'hadir' => true]);

        $pilihan = $this->actingAs($this->operator)->getJson($this->alamat())->assertOk()->json('ruang');

        $this->assertSame([$this->tujuan->id, $kosong->id], array_column($pilihan, 'id'));
        $this->assertTrue($pilihan[0]['kelas_sama']);
        $this->assertSame('482914', $pilihan[0]['token']);
        $this->assertFalse($pilihan[1]['kelas_sama']);
    }

    private function ruangLain(string $nama): SesiUjian
    {
        return SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'ruangan' => $nama,
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
            'token' => $nama === 'Ruang 4' ? '482914' : '482915',
            'token_dibuka_pada' => now()->subMinutes(5),
        ]);
    }

    private function alamat(): string
    {
        return '/pengawas/peserta/'.$this->peserta->id.'/pindah';
    }

    private function pindah()
    {
        return $this->actingAs($this->operator)->postJson($this->alamat(), ['sesi_id' => $this->tujuan->id]);
    }
}
