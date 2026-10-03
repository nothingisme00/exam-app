<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\Soal;
use App\Support\GambarSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Gambar soal ikut terunduh ke HP siswa di awal ujian. Ukurannya menentukan
// apakah seratus siswa bisa mulai serentak atau tidak, jadi pengecilannya diuji.
class GambarSoalTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $paket;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->siapkanGuru();
        $this->paket = $this->buatPaketDraf();
    }

    public function test_gambar_lebar_dikecilkan_dan_diubah_ke_webp(): void
    {
        $this->tulis(['gambar' => UploadedFile::fake()->image('grafik.png', 1600, 900)]);

        $soal = $this->paket->soal()->firstOrFail();

        $this->assertNotNull($soal->gambar);
        $this->assertStringEndsWith('.webp', $soal->gambar);
        Storage::disk('public')->assertExists($soal->gambar);

        $ukuran = getimagesizefromstring(Storage::disk('public')->get($soal->gambar));

        $this->assertSame(GambarSoal::LEBAR_MAKSIMAL, $ukuran[0]);
        $this->assertSame(450, $ukuran[1], 'Perbandingan sisi harus tetap.');
        $this->assertSame('image/webp', $ukuran['mime']);
    }

    public function test_gambar_kecil_tidak_ikut_diperbesar(): void
    {
        $this->tulis(['gambar' => UploadedFile::fake()->image('kecil.png', 320, 240)]);

        $soal = $this->paket->soal()->firstOrFail();
        $ukuran = getimagesizefromstring(Storage::disk('public')->get($soal->gambar));

        $this->assertSame(320, $ukuran[0]);
    }

    public function test_berkas_yang_bukan_gambar_ditolak(): void
    {
        $this->tulis(['gambar' => UploadedFile::fake()->create('soal.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('gambar');

        $this->assertSame(0, Soal::count());
    }

    // PNG polos berukuran raksasa bisa hanya beberapa kilobita, tetapi GD
    // membukanya utuh di memori dan proses PHP-nya mati kehabisan memori.
    public function test_gambar_yang_sisinya_melewati_batas_ditolak(): void
    {
        $this->tulis(['gambar' => UploadedFile::fake()->image('panjang.png', 6000, 10)])
            ->assertSessionHasErrors('gambar');

        $this->assertSame(0, Soal::count());
    }

    public function test_gambar_yang_sangat_pipih_tetap_tersimpan(): void
    {
        $this->tulis(['gambar' => UploadedFile::fake()->image('garis.png', 4000, 1)])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists($this->paket->soal()->firstOrFail()->gambar);
    }

    // Browser guru mengecilkan foto ke WebP tetapi namanya tetap, supaya impor
    // Excel masih bisa mencocokkan kolom GAMBAR. Isinya yang diperiksa, bukan akhiran namanya.
    public function test_webp_dari_browser_yang_namanya_masih_jpg_diterima(): void
    {
        $gambar = imagecreatetruecolor(800, 600);
        ob_start();
        imagewebp($gambar);
        $jalur = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($jalur, ob_get_clean());

        $this->tulis(['gambar' => new UploadedFile($jalur, 'Foto Kamera.JPG', 'image/webp', null, true)])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists($this->paket->soal()->firstOrFail()->gambar);
    }

    // Foto yang melewati upload_max_filesize dibuang PHP sebelum sampai ke
    // aplikasi. Tanpa pesan sendiri, guru melihat kalimat bahasa Inggris.
    public function test_gambar_yang_gagal_terkirim_diberi_pesan_indonesia(): void
    {
        $gagal = new UploadedFile(__FILE__, 'foto.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

        $this->tulis(['gambar' => $gagal])
            ->assertSessionHasErrors(['gambar' => 'Gambarnya terlalu besar untuk dikirim. Potong atau kecilkan dulu gambarnya.']);

        $this->assertSame(0, Soal::count());
    }

    private function tulis(array $ganti): TestResponse
    {
        return $this->actingAs($this->guru)->post(
            '/guru/paket/'.$this->paket->id.'/soal',
            $this->isianPilihanGanda($ganti),
        );
    }
}
