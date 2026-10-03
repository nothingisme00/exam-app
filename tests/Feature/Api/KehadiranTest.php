<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Token ditulis di papan tulis, jadi siapapun di ruangan bisa memotretnya
// dan mengirimnya ke teman di rumah. Yang membuktikan siswa benar benar ada
// di ruangan adalah daftar hadir dari pengawas yang melihatnya langsung.
class KehadiranTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_siswa_yang_tidak_dicentang_ditolak_walaupun_tahu_tokennya(): void
    {
        $andi = $this->tempatkan('Andi');
        $this->bukaSesiDenganTidakHadir([$andi->id]);

        $this->mulaiSebagai($andi, $this->sesi->fresh()->token)
            ->assertStatus(422)
            ->assertJson(['kode' => 'belum_hadir']);

        $this->assertSame('belum_masuk', $andi->fresh()->status);
    }

    public function test_membuka_sesi_menandai_yang_lain_hadir(): void
    {
        $andi = $this->tempatkan('Andi');
        $this->bukaSesiDenganTidakHadir([$andi->id]);

        $this->assertTrue($this->peserta->fresh()->hadir);
        $this->assertFalse($andi->fresh()->hadir);

        $this->mulaiUjian($this->sesi->fresh()->token);
    }

    public function test_membuka_sesi_tanpa_daftar_berarti_semua_hadir(): void
    {
        $andi = $this->tempatkan('Andi');
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka')->assertSessionHas('berhasil');

        $this->assertTrue($andi->fresh()->hadir);
    }

    public function test_menekan_buka_dua_kali_tidak_mengubah_daftar_hadir(): void
    {
        $andi = $this->tempatkan('Andi');
        $this->bukaSesiDenganTidakHadir([$andi->id]);

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['tidak_hadir' => []]);

        $this->assertFalse($andi->fresh()->hadir);
    }

    public function test_siswa_terlambat_bisa_mulai_setelah_ditandai_hadir(): void
    {
        $andi = $this->tempatkan('Andi');
        $this->bukaSesiDenganTidakHadir([$andi->id]);

        $this->actingAs($this->guru)
            ->postJson('/api/pengawas/peserta/'.$andi->id.'/izinkan-masuk-ulang')
            ->assertOk();

        $this->mulaiSebagai($andi, $this->sesi->fresh()->token)->assertOk();
    }

    // Peserta yang ditambahkan operator sesudah sesi dibuka belum pernah
    // dilihat pengawas, jadi harus ditandai dulu.
    public function test_peserta_yang_ditambahkan_sesudah_dibuka_harus_ditandai(): void
    {
        $andi = $this->tempatkan('Andi');

        $this->mulaiSebagai($andi, '482913')->assertStatus(422)->assertJson(['kode' => 'belum_hadir']);
    }

    // Token hanya enam angka acak. Dua ruang yang berjalan bersamaan bisa
    // saja mendapat token yang sama, dan itu tidak boleh menolak siapapun.
    public function test_dua_ruang_dengan_token_sama_tidak_saling_menolak(): void
    {
        $ruangLain = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 7',
            'ruangan' => 'Ruang 7',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
            'token' => '482913',
        ]);

        $andi = $this->tempatkan('Andi', $ruangLain);
        $andi->forceFill(['hadir' => true])->save();

        $this->mulaiSebagai($andi, '482913')->assertOk()->assertJsonPath('peserta_id', $andi->id);
        $this->assertSame($this->peserta->id, $this->mulaiUjian()['peserta_id']);
    }

    public function test_token_ruang_sekolah_lain_dianggap_salah(): void
    {
        $sekolahLain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunLain = TahunAjaran::create([
            'sekolah_id' => $sekolahLain->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);
        SesiUjian::create([
            'tahun_ajaran_id' => $tahunLain->id,
            'nama' => 'UAS Tetangga',
            'ruangan' => 'Ruang 1',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
            'token' => '777777',
        ]);

        $this->mulaiSebagai($this->siswa, '777777')->assertStatus(422)->assertJson(['kode' => 'token_salah']);
    }

    public function test_papan_pantau_menyebut_kehadiran(): void
    {
        $andi = $this->tempatkan('Andi');
        $this->bukaSesiDenganTidakHadir([$andi->id]);

        $baris = collect($this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta'))->keyBy('nama');

        $this->assertFalse($baris['Andi']['hadir']);
        $this->assertTrue($baris['Siti Rahma']['hadir']);
    }

    private function tempatkan(string $nama, ?SesiUjian $sesi = null): PesertaUjian
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'nisn-'.strtolower($nama),
            'kata_sandi' => 'rahasia123',
        ]);

        return ($sesi ?? $this->sesi)->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);
    }

    private function bukaSesiDenganTidakHadir(array $tidakHadir): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();
        $this->peserta->forceFill(['hadir' => false])->save();

        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['tidak_hadir' => $tidakHadir])
            ->assertSessionHas('berhasil');
    }

    private function mulaiSebagai(PesertaUjian|Pengguna $orang, string $token): TestResponse
    {
        $siswa = $orang instanceof PesertaUjian ? $orang->siswa : $orang;

        return $this->actingAs($siswa)->postJson('/api/ujian/mulai', ['token' => $token]);
    }
}
