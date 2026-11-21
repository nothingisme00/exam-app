<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Siswa yang terlambat, keputusan pemilik produk 4 Oktober 2026. Yang hadir
// sejak awal selalu mendapat waktu penuh walaupun mulainya terlambat. Yang
// datang terlambat dipilihkan pengawas, sampai jam selesai sesi atau penuh.
//
// Dulu jam selesai sesi ikut memotong siswa yang sudah mulai, jadi siswa yang
// waktunya melewati jam sesi ditolak saat mengirim dan mengumpulkan, dan
// jawaban terakhirnya tertahan di HP.
class SiswaTerlambatTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        // Ujian 90 menit, sedangkan jam sesi tinggal 30 menit lagi.
        $this->sesi->forceFill(['jadwal_selesai' => now()->addMinutes(30)])->save();
    }

    public function test_hadir_sejak_awal_tetap_dapat_waktu_penuh_walau_mulai_terlambat(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];

        $this->assertTrue($this->peserta->fresh()->waktu_selesai->gt(now()->addMinutes(89)));

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(10));

        $this->kirimSinkron($token, [$this->jawaban()])->assertOk();
        $this->kirimSinkron($token, [], 'kumpulkan')->assertOk()->assertJsonPath('status', 'dikumpulkan');
    }

    public function test_terlambat_sampai_jam_sesi_berhenti_bersama_jam_sesi(): void
    {
        $this->tandaiHadir(sampaiJamSesi: true)->assertOk();
        $this->mulaiUjian();

        $this->assertSame(
            $this->sesi->jadwal_selesai->getTimestamp(),
            $this->peserta->fresh()->waktu_selesai->getTimestamp(),
        );
    }

    // Kiriman terakhir HP yang dikumpulkan otomatis saat waktunya habis bisa
    // tiba beberapa detik sesudah jam sesi. Kelonggaran satu menit tetap
    // berlaku untuknya.
    public function test_terlambat_sampai_jam_sesi_tetap_dapat_kelonggaran_satu_menit(): void
    {
        $this->tandaiHadir(sampaiJamSesi: true);
        $token = $this->mulaiUjian()['token_sesi'];

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addSeconds(30));

        $this->kirimSinkron($token, [$this->jawaban()], 'kumpulkan')
            ->assertOk()
            ->assertJsonPath('status', 'dikumpulkan');
    }

    public function test_terlambat_sampai_jam_sesi_ditolak_sesudah_kelonggaran(): void
    {
        $this->tandaiHadir(sampaiJamSesi: true);
        $token = $this->mulaiUjian()['token_sesi'];

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(2));

        $this->kirimSinkron($token, [])->assertStatus(422)->assertJson(['kode' => 'waktu_habis']);
    }

    public function test_terlambat_yang_diberi_waktu_penuh_mendapat_durasi_utuh(): void
    {
        $this->tandaiHadir(sampaiJamSesi: false)->assertOk();
        $token = $this->mulaiUjian()['token_sesi'];

        $this->assertTrue($this->peserta->fresh()->waktu_selesai->gt(now()->addMinutes(89)));

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(30));

        $this->kirimSinkron($token, [$this->jawaban()])->assertOk();
    }

    public function test_pilihan_waktu_tidak_mengubah_siswa_yang_sudah_mengerjakan(): void
    {
        $this->mulaiUjian();
        $waktu = $this->peserta->fresh()->waktu_selesai;

        $this->tandaiHadir(sampaiJamSesi: true)->assertOk();

        $this->peserta->refresh();
        $this->assertFalse($this->peserta->sampai_jam_sesi);
        $this->assertSame($waktu->getTimestamp(), $this->peserta->waktu_selesai->getTimestamp());
    }

    public function test_siswa_yang_belum_mulai_tidak_bisa_mulai_sesudah_jam_sesi(): void
    {
        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinute());

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'di_luar_jadwal']);
    }

    // Siswa yang belum mulai ditahan jam ruang dan ikut jadwal susulan, PRD
    // 7.4, keputusan pemilik produk 21 November 2026. Dulu Tandai hadir tetap
    // diterima, dan siswanya tercatat Hadir padahal tidak bisa mengerjakan.
    public function test_tandai_hadir_sesudah_jam_sesi_ditolak(): void
    {
        $this->sesi->forceFill(['jadwal_selesai' => now()->subMinute()])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.masih_bisa_mulai', false);

        $this->tandaiHadir(sampaiJamSesi: false)->assertStatus(422);

        $this->assertFalse($this->peserta->fresh()->hadir);
    }

    // Dulu buka kembali sesudah jam sesi tidak berguna, karena siswanya
    // ditolak di_luar_jadwal begitu mencoba masuk lagi.
    public function test_dibuka_kembali_sesudah_jam_sesi_bisa_masuk_lagi_dan_mengirim(): void
    {
        $this->tandaiHadir(sampaiJamSesi: true);
        $this->mulaiUjian();

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(2));

        $this->actingAs($this->guru)->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali', [
            'alasan' => 'perangkat_rusak',
        ])->assertOk();

        $token = $this->mulaiUjian()['token_sesi'];

        $this->kirimSinkron($token, [$this->jawaban()])->assertOk();
    }

    private function tandaiHadir(bool $sampaiJamSesi): TestResponse
    {
        $this->peserta->forceFill(['hadir' => false])->save();

        return $this->actingAs($this->guru)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang',
            ['sampai_jam_sesi' => $sampaiJamSesi],
        );
    }

    private function jawaban(): array
    {
        $soal = $this->soalPaket[0];

        return ['soal_id' => $soal->id, 'pilihan_ids' => [$this->pilihanBenar($soal)], 'versi_lokal' => 1];
    }
}
