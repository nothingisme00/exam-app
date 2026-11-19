<?php

namespace Tests\Feature;

use App\Models\Soal;
use App\Support\SoalDalamPaket;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Guru yang mengunggah gambar lalu meninggalkan layar pratinjau impor
// meninggalkan berkas tanpa pemilik. Satu musim ujian bisa menumpuk ratusan.
class BersihkanGambarTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_gambar_tanpa_pemilik_yang_sudah_lama_dihapus(): void
    {
        Storage::disk('public')->put('soal/yatim.webp', 'isi');
        touch(Storage::disk('public')->path('soal/yatim.webp'), now()->subDays(3)->timestamp);

        $this->artisan('ujian:bersihkan-gambar')
            ->expectsOutputToContain('1 gambar')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing('soal/yatim.webp');
    }

    public function test_gambar_yang_masih_dipakai_soal_tidak_disentuh(): void
    {
        Storage::disk('public')->put('soal/dipakai.webp', 'isi');
        touch(Storage::disk('public')->path('soal/dipakai.webp'), now()->subDays(3)->timestamp);

        $this->siapkanGuru();

        // Harus benar benar di dalam paket. Soal yang tidak dipakai paket
        // manapun ikut disapu perintah ini, dan gambarnya menyusul.
        $soal = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'pg',
            'teks' => 'Perhatikan gambar berikut.',
            'gambar' => 'soal/dipakai.webp',
            'bobot' => 1,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $this->buatPaketDraf()->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        Storage::disk('public')->assertExists('soal/dipakai.webp');
    }

    // Gambar cerita ikut disimpan di folder soal, tetapi kolomnya ada di
    // tabel stimulus. Kalau tidak ikut dihitung, bacaan cerita kehilangan
    // gambarnya sehari sesudah diunggah.
    public function test_gambar_soal_cerita_tidak_disentuh(): void
    {
        Storage::disk('public')->put('soal/cerita.webp', 'isi');
        touch(Storage::disk('public')->path('soal/cerita.webp'), now()->subDays(3)->timestamp);

        $this->siapkanGuru();
        $this->buatPaketDraf()->stimulus()->create(['teks' => 'Bacalah teks berikut.', 'gambar' => 'soal/cerita.webp']);

        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        Storage::disk('public')->assertExists('soal/cerita.webp');
    }

    // Gambar pilihan, sejak 19 November 2026, kolomnya di pilihan_soal.
    // Kalau tidak ikut dihitung, semua gambar pilihan terhapus Minggu pertama.
    public function test_gambar_pilihan_tidak_disentuh(): void
    {
        Storage::disk('public')->put('soal/pilihan.webp', 'isi');
        touch(Storage::disk('public')->path('soal/pilihan.webp'), now()->subDays(3)->timestamp);

        $this->siapkanGuru();
        $paket = $this->buatPaketDraf();
        SoalDalamPaket::tulis($paket, $this->guru, [
            'jenis' => 'pg',
            'teks' => 'Bangun mana yang segitiga?',
            'pilihan' => ['Lingkaran', ''],
            'gambar_pilihan' => [null, 'soal/pilihan.webp'],
            'kunci' => 1,
        ]);

        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        Storage::disk('public')->assertExists('soal/pilihan.webp');
    }

    public function test_gambar_yang_baru_diunggah_diberi_tenggang(): void
    {
        Storage::disk('public')->put('soal/baru.webp', 'isi');

        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        Storage::disk('public')->assertExists('soal/baru.webp');
    }

    public function test_pembersih_berjalan_sendiri_tiap_pekan(): void
    {
        $terjadwal = collect(app(Schedule::class)->events())
            ->contains(fn ($tugas) => str_contains($tugas->command, 'ujian:bersihkan-gambar'));

        $this->assertTrue($terjadwal);
    }

    public function test_mode_lihat_saja_tidak_menghapus_apapun(): void
    {
        Storage::disk('public')->put('soal/yatim.webp', 'isi');
        touch(Storage::disk('public')->path('soal/yatim.webp'), now()->subDays(3)->timestamp);

        $this->artisan('ujian:bersihkan-gambar --lihat-saja')->assertSuccessful();

        Storage::disk('public')->assertExists('soal/yatim.webp');
    }
}
