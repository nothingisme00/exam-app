<?php

namespace Tests\Feature;

use App\Support\KeadaanServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Laporan server ke Telegram pemilik aplikasi, keputusan pemilik produk 21
// November 2026. Yang dijaga: satu masalah dikabari sekali, bukan tiap lima
// menit, kabar Pulih menyusul, dan dari Telegram hanya daftar perintah tetap
// yang bisa dijalankan, dari satu chat saja.
class PemantauServerTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private array $mesin = ['disk_persen' => 60, 'disk_gb' => 30.0, 'ram_persen' => 50, 'beban' => 0.5, 'inti' => 3];

    private int $galat = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.token' => 'tok',
            'services.telegram.chat_id' => '777',
            'services.telegram.rahasia' => 'rahasia-bot',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        Process::fake();

        $this->partialMock(KeadaanServer::class, function ($tiruan) {
            $tiruan->shouldReceive('mesin')->andReturnUsing(fn () => $this->mesin);
            $tiruan->shouldReceive('galat')->andReturnUsing(fn () => $this->galat);
        });

        @unlink(KeadaanServer::berkasCatatan());
        touch(KeadaanServer::berkasPenjadwal(), now()->timestamp);
        file_put_contents(KeadaanServer::berkasCadangan(), (string) now()->timestamp);
    }

    protected function tearDown(): void
    {
        @unlink(KeadaanServer::berkasCatatan());
        @unlink(KeadaanServer::berkasPenjadwal());
        @unlink(KeadaanServer::berkasCadangan());
        parent::tearDown();
    }

    private function pesanTerkirim(): array
    {
        return Http::recorded()
            ->map(fn ($pasangan) => $pasangan[0])
            ->filter(fn (Request $r) => str_ends_with($r->url(), '/sendMessage'))
            ->map(fn (Request $r) => $r['text'])
            ->values()
            ->all();
    }

    private function perintah(string $teks, string $rahasia = 'rahasia-bot', string $chat = '777')
    {
        return $this->postJson('/telegram/kabar', ['message' => ['chat' => ['id' => (int) $chat], 'text' => $teks]], [
            'X-Telegram-Bot-Api-Secret-Token' => $rahasia,
        ]);
    }

    public function test_server_sehat_tidak_mengirim_apa_apa(): void
    {
        $this->artisan('ujian:pantau-server')->assertSuccessful();

        $this->assertSame([], $this->pesanTerkirim());
    }

    public function test_masalah_dikabari_sekali_lalu_pulih(): void
    {
        $this->mesin['disk_persen'] = 9;
        $this->mesin['disk_gb'] = 3.5;

        $this->artisan('ujian:pantau-server');
        $this->artisan('ujian:pantau-server');

        $pesan = $this->pesanTerkirim();
        $this->assertCount(1, $pesan, 'Masalah yang sama tidak boleh dikabari tiap lima menit.');
        $this->assertStringContainsString('Disk tinggal 9%', $pesan[0]);

        $this->mesin['disk_persen'] = 40;
        $this->artisan('ujian:pantau-server');

        $pesan = $this->pesanTerkirim();
        $this->assertCount(2, $pesan);
        $this->assertStringContainsString('Pulih', $pesan[1]);
    }

    public function test_masalah_yang_belum_pulih_diingatkan_lagi_sesudah_enam_jam(): void
    {
        $this->mesin['ram_persen'] = 5;
        $this->artisan('ujian:pantau-server');

        $this->travel(5)->hours();
        touch(KeadaanServer::berkasPenjadwal(), now()->timestamp);
        $this->artisan('ujian:pantau-server');
        $this->assertCount(1, $this->pesanTerkirim());

        $this->travel(2)->hours();
        touch(KeadaanServer::berkasPenjadwal(), now()->timestamp);
        $this->artisan('ujian:pantau-server');
        $this->assertCount(2, $this->pesanTerkirim());
    }

    public function test_penjadwal_yang_berhenti_terbaca_masalah(): void
    {
        touch(KeadaanServer::berkasPenjadwal(), now()->subMinutes(12)->timestamp);

        $this->artisan('ujian:pantau-server');

        $this->assertStringContainsString('Penjadwal berhenti', $this->pesanTerkirim()[0]);
    }

    public function test_cadangan_tidak_diperiksa_kalau_dimatikan(): void
    {
        @unlink(KeadaanServer::berkasCadangan());
        config(['services.telegram.pantau_cadangan' => false]);

        $this->artisan('ujian:pantau-server');
        $this->assertSame([], $this->pesanTerkirim());

        config(['services.telegram.pantau_cadangan' => true]);
        $this->artisan('ujian:pantau-server');
        $this->assertStringContainsString('Belum ada cadangan', $this->pesanTerkirim()[0]);
    }

    public function test_masalah_saat_ujian_berjalan_ditandai(): void
    {
        $this->siapkanSesi();
        $this->galat = 50;

        $this->artisan('ujian:pantau-server');

        $this->assertStringStartsWith('SEDANG ADA UJIAN', $this->pesanTerkirim()[0]);
    }

    public function test_status_dijawab_hanya_untuk_chat_pemilik_dengan_rahasia_benar(): void
    {
        $this->perintah('status', rahasia: 'salah')->assertOk();
        $this->perintah('status', chat: '999')->assertOk();
        $this->assertSame([], $this->pesanTerkirim(), 'Orang asing tidak boleh mendapat jawaban apa pun.');

        $this->perintah('Status')->assertOk();
        $this->assertStringContainsString('Disk', $this->pesanTerkirim()[0]);
    }

    public function test_perintah_tidak_dikenal_dibalas_daftar_perintah(): void
    {
        $this->perintah('rm -rf /');

        $this->assertStringContainsString('muat ulang php', $this->pesanTerkirim()[0]);
        Process::assertNothingRan();
    }

    public function test_muat_ulang_php_butuh_ya_lalu_dijalankan_pemantau(): void
    {
        $this->perintah('muat ulang php');
        $this->artisan('ujian:pantau-server');
        Process::assertNothingRan();

        $this->perintah('ya');
        $this->artisan('ujian:pantau-server');

        Process::assertRan(fn ($p) => $p->command === ['sudo', '-n', '/usr/bin/systemctl', 'reload', 'php8.4-fpm']);
    }

    public function test_ya_sesudah_dua_menit_tidak_berlaku(): void
    {
        $this->perintah('muat ulang php');
        $this->travel(3)->minutes();
        $this->perintah('ya');
        $this->artisan('ujian:pantau-server');

        Process::assertNothingRan();
    }

    public function test_muat_ulang_php_ditolak_saat_ujian_berjalan(): void
    {
        $this->siapkanSesi();

        $this->perintah('muat ulang php');
        $this->perintah('ya');
        $this->artisan('ujian:pantau-server');

        Process::assertNothingRan();
        $this->assertStringContainsString('ruang ujian berjalan', $this->pesanTerkirim()[0]);
    }

    public function test_ujian_yang_mulai_sesudah_ya_membatalkan_muat_ulang(): void
    {
        $this->perintah('muat ulang php');
        $this->perintah('ya');
        $this->siapkanSesi();
        $this->artisan('ujian:pantau-server');

        Process::assertNothingRan();
    }

    public function test_ringkasan_pagi_terkirim_tanpa_nama_siswa(): void
    {
        $this->siapkanSesi();
        $this->sesi->update(['jadwal_mulai' => now()->startOfDay()->addMinute(), 'jadwal_selesai' => now()->endOfDay()]);

        $this->artisan('ujian:ringkasan-server')->assertSuccessful();

        $pesan = $this->pesanTerkirim()[0];
        $this->assertStringContainsString('Ujian hari ini', $pesan);
        $this->assertStringNotContainsString($this->siswa->nama, $pesan);
    }

    public function test_telegram_kosong_berarti_tidak_mengirim(): void
    {
        config(['services.telegram.token' => null]);
        $this->mesin['disk_persen'] = 5;

        $this->artisan('ujian:pantau-server')->assertSuccessful();

        $this->assertSame([], $this->pesanTerkirim());
    }
}
