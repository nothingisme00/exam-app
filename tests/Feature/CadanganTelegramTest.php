<?php

namespace Tests\Feature;

use App\Support\KeadaanServer;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\TestCase;

// Cadangan malam dikirim ke chat Telegram pemilik aplikasi, keputusan pemilik
// produk 21 November 2026, karena paket VPS Domainesia tidak punya snapshot.
// Yang dijaga: semuanya terenkripsi sebelum keluar server, berkas di atas
// batas Telegram dipotong, gambar hanya yang baru, dan penanda berhasil hanya
// ditulis kalau semua bagian terkirim.
class CadanganTelegramTest extends TestCase
{
    private array $perintah = [];

    private bool $telegramMenolak = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.token' => 'tok',
            'services.telegram.chat_id' => '777',
            'services.telegram.cadangan_sandi' => 'sandi-cadangan-panjang',
        ]);
        Http::fake(fn () => $this->telegramMenolak
            ? Http::response(['ok' => false], 400)
            : Http::response(['ok' => true]));
        Sleep::fake();
        Storage::fake('public');

        // Tiap perintah menulis berkas keluarannya sendiri, supaya alurnya
        // berjalan tanpa pg_dump, tar, dan openssl sungguhan.
        Process::fake(function (PendingProcess $proses) {
            $this->perintah[] = $proses->command;
            foreach (['-f', '-cf', '-out'] as $tanda) {
                $letak = array_search($tanda, $proses->command, true);
                if ($letak !== false) {
                    file_put_contents($proses->command[$letak + 1], str_repeat('x', 1000));
                }
            }

            return Process::result();
        });

        @unlink(KeadaanServer::berkasCadangan());
        @unlink(storage_path('app/cadangan-telegram.json'));
    }

    protected function tearDown(): void
    {
        @unlink(KeadaanServer::berkasCadangan());
        @unlink(storage_path('app/cadangan-telegram.json'));
        parent::tearDown();
    }

    private function berkasTerkirim(): array
    {
        return Http::recorded()
            ->map(fn ($pasangan) => $pasangan[0])
            ->filter(fn (Request $r) => str_ends_with($r->url(), '/sendDocument'))
            ->values()
            ->all();
    }

    public function test_database_dan_gambar_terkirim_terenkripsi_lalu_penanda_ditulis(): void
    {
        Storage::disk('public')->put('soal/abc.webp', 'gambar');

        $this->artisan('ujian:cadangan-telegram')->assertSuccessful();

        $this->assertCount(2, $this->berkasTerkirim(), 'Satu untuk database, satu untuk gambar.');
        $enkripsi = array_filter($this->perintah, fn ($p) => $p[0] === 'openssl');
        $this->assertCount(2, $enkripsi, 'Tidak ada berkas yang keluar tanpa dikunci.');
        $this->assertFileExists(KeadaanServer::berkasCadangan());
    }

    public function test_gambar_yang_sudah_terkirim_tidak_dikirim_lagi(): void
    {
        Storage::disk('public')->put('soal/lama.webp', 'gambar');
        touch(Storage::disk('public')->path('soal/lama.webp'), now()->subDay()->timestamp);

        $this->artisan('ujian:cadangan-telegram');
        $this->assertCount(2, $this->berkasTerkirim());

        $this->travel(1)->days();
        $this->artisan('ujian:cadangan-telegram');

        $this->assertCount(3, $this->berkasTerkirim(), 'Malam kedua hanya database, tanpa gambar baru.');
    }

    public function test_berkas_besar_dipotong_beberapa_bagian(): void
    {
        config(['services.telegram.cadangan_bagian_byte' => 400]);

        $this->artisan('ujian:cadangan-telegram')->assertSuccessful();

        $this->assertCount(3, $this->berkasTerkirim(), 'Berkas 1000 byte jadi tiga bagian 400 byte.');
    }

    public function test_gagal_terkirim_tidak_menulis_penanda(): void
    {
        $this->telegramMenolak = true;

        $this->artisan('ujian:cadangan-telegram')->assertFailed();

        $this->assertFileDoesNotExist(KeadaanServer::berkasCadangan());
    }

    public function test_tanpa_kata_sandi_menolak_mengirim(): void
    {
        config(['services.telegram.cadangan_sandi' => null]);

        $this->artisan('ujian:cadangan-telegram')->assertFailed();

        $this->assertSame([], $this->berkasTerkirim());
        $this->assertSame([], $this->perintah);
    }

    // Kunci 24 jam bawaan Laravel membuat cadangan yang mati paksa ikut
    // menahan cadangan malam berikutnya. Audit 29 November 2026.
    public function test_kunci_cadangan_lepas_sebelum_malam_berikutnya(): void
    {
        $tugas = collect(app(Schedule::class)->events())
            ->first(fn ($satu) => str_contains($satu->command, 'ujian:cadangan-telegram'));

        $this->assertTrue($tugas->withoutOverlapping);
        $this->assertSame(120, $tugas->expiresAt);
    }
}
