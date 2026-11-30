<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Buka kembali mengembalikan sisa waktu sejak kabar terakhir HP, dengan
// anggapan HP mati sejak itu. Budi yang menyalakan mode pesawat lalu tetap
// mengerjakan sampai waktunya habis dulu mendapat sisa waktu itu lagi, jadi
// hampir dua kali durasi ujian. HP sekarang melaporkan berapa lama ujiannya
// tetap berjalan tanpa sinyal, dan yang dikembalikan hanya waktu ketika
// halaman ujian tidak berjalan. Keputusan pemilik produk 30 November 2026.
//
// Semua tes di sini: ujian 90 menit mulai 07:30 jadi habis 09:00, HP terakhir
// berkabar 07:40, lalu pengawas menekan Buka kembali pukul 09:05 yang memberi
// 80 menit, sampai 10:25.
class WaktuLuringTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-08 07:30:00'));
        $this->siapkanSesi();
        $tokenSesi = $this->mulaiUjian()['token_sesi'];

        $this->travelTo(Carbon::parse('2026-12-08 07:40:00'));
        $this->kirimSinkron($tokenSesi, [])->assertOk();
    }

    public function test_waktu_yang_dipakai_tanpa_sinyal_tidak_dikembalikan(): void
    {
        $this->bukaKembali();
        $this->masukLagi(luring: 80 * 60);

        // Sisa semenit untuk mengirim jawaban yang tertinggal di HP.
        $this->assertSame('2026-12-08 09:07:00', $this->waktuSelesai());
    }

    public function test_hp_yang_mati_tetap_mendapat_sisa_waktunya(): void
    {
        $this->bukaKembali();
        $this->masukLagi(luring: 0);

        $this->assertSame('2026-12-08 10:25:00', $this->waktuSelesai());
    }

    // Mengerjakan 40 menit tanpa sinyal, lalu HP mati. Yang hilang 46 menit
    // dari 07:40 sampai masuk lagi pukul 09:06, jadi batasnya 09:46.
    public function test_hanya_waktu_hp_tidak_berjalan_yang_dikembalikan(): void
    {
        $this->bukaKembali();
        $this->masukLagi(luring: 40 * 60);

        $this->assertSame('2026-12-08 09:46:00', $this->waktuSelesai());
    }

    // Izinkan masuk ulang tidak mengembalikan waktu, jadi tidak ada yang
    // dipotong walaupun HP sempat tanpa sinyal.
    public function test_izinkan_masuk_ulang_tidak_memotong_waktu(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 08:00:00'));
        $this->actingAs($this->guru)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertOk();

        $this->masukLagi(luring: 20 * 60);

        $this->assertSame('2026-12-08 09:00:00', $this->waktuSelesai());
    }

    // Kiriman buatan hanya bisa memotong waktunya sendiri, tidak pernah
    // melewati waktu yang diberikan pengawas.
    public function test_laporan_hp_tidak_pernah_memperpanjang_waktu(): void
    {
        $this->bukaKembali();
        $this->masukLagi(luring: -500, kabar: '2026-12-08T03:00:00+07:00');

        $this->assertSame('2026-12-08 10:25:00', $this->waktuSelesai());
    }

    // Catatan di HP bisa milik ujian lain yang masih tersimpan.
    public function test_laporan_ujian_lain_diabaikan(): void
    {
        $this->bukaKembali();
        $this->masukLagi(luring: 80 * 60, peserta: $this->peserta->id + 1);

        $this->assertSame('2026-12-08 10:25:00', $this->waktuSelesai());
    }

    // HP dengan skrip lama tidak mengirim catatan apa pun.
    public function test_hp_tanpa_catatan_tetap_mendapat_waktu_buka_kembali(): void
    {
        $this->bukaKembali();

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertOk();

        $this->assertSame('2026-12-08 10:25:00', $this->waktuSelesai());
    }

    private function bukaKembali(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 09:05:00'));

        $this->actingAs($this->guru)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali', ['alasan' => 'jaringan_bermasalah'])
            ->assertOk()
            ->assertJsonPath('waktu_selesai', '2026-12-08T10:25:00+07:00');

        $this->travelTo(Carbon::parse('2026-12-08 09:06:00'));
    }

    private function masukLagi(int $luring, ?int $peserta = null, string $kabar = '2026-12-08T07:40:00+07:00'): void
    {
        $this->actingAs($this->siswa)->postJson('/api/ujian/mulai', [
            'token' => '482913',
            'peserta_id' => $peserta ?? $this->peserta->id,
            'luring_detik' => $luring,
            'waktu_selesai' => '2026-12-08T09:00:00+07:00',
            'kabar_server' => $kabar,
        ])->assertOk();
    }

    private function waktuSelesai(): string
    {
        return $this->peserta->fresh()->waktu_selesai->format('Y-m-d H:i:s');
    }
}
