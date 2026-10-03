<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use Database\Seeders\UjiBebanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

// Data karangan untuk uji beban di server sebelum sekolah sungguhan masuk.
// Seeder ini membuat ribuan akun dengan satu kata sandi, jadi tidak boleh
// pernah jalan di database yang sudah berisi sekolah sungguhan.
class UjiBebanSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_menolak_jalan_kalau_sudah_ada_sekolah(): void
    {
        Sekolah::create(['nama' => 'SMK Sungguhan', 'aktif' => true]);

        $this->assertThrows(fn () => (new UjiBebanSeeder)->run(), RuntimeException::class);
        $this->assertSame(0, Pengguna::count());
    }

    // Daftar akun dipakai skrip k6 di laptop. Kalau akunnya tidak bisa
    // masuk dan mulai, uji beban hanya mengukur penolakan.
    public function test_akun_di_daftar_bisa_masuk_dan_mulai_ujian(): void
    {
        Storage::fake('local');

        $seeder = new UjiBebanSeeder;
        $seeder->jumlahSekolah = 2;
        $seeder->siswaPerSekolah = 40;
        $seeder->run();

        $daftar = json_decode(Storage::disk('local')->get(UjiBebanSeeder::BERKAS), true);

        $this->assertCount(80, $daftar['akun']);
        $this->assertSame(4, SesiUjian::where('status', 'berjalan')->count(), 'Paling banyak 30 siswa per ruang.');

        $satu = $daftar['akun'][79];

        $this->post('/masuk', [
            'identitas' => $satu['identitas'],
            'kata_sandi' => $daftar['kata_sandi'],
            'sekolah_id' => $satu['sekolah_id'],
        ])->assertRedirect('/siswa');

        $this->postJson('/api/ujian/mulai', ['token' => $satu['token']])
            ->assertOk()
            ->assertJsonCount(UjiBebanSeeder::SOAL, 'soal');
    }
}
