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

    // Guru matematika menempel gambar rumus yang sama di banyak paket, dan
    // nama acak membuat tiap unggahan jadi berkas baru. Namanya sekarang
    // diambil dari sidik isi gambarnya, jadi yang kembar menyatu sendiri.
    public function test_gambar_yang_isinya_sama_jadi_satu_berkas(): void
    {
        $this->tulis(['gambar' => $this->berkasTetap('rumus.png')])->assertSessionHasNoErrors();
        // Teksnya beda, karena soal yang sama persis tidak tersimpan dua kali.
        $this->tulis(['teks' => 'Soal kedua bergambar sama', 'gambar' => $this->berkasTetap('rumus-salinan.png')])->assertSessionHasNoErrors();

        $soal = $this->paket->soal()->orderBy('soal.id')->get();

        $this->assertCount(2, $soal, 'Dua soal tetap dua baris soal.');
        $this->assertSame($soal[0]->gambar, $soal[1]->gambar, 'Keduanya menunjuk berkas yang sama.');
        $this->assertCount(1, Storage::disk('public')->files('soal'), 'Berkasnya hanya satu.');
    }

    public function test_gambar_yang_isinya_beda_tetap_dua_berkas(): void
    {
        $this->tulis(['gambar' => $this->berkasTetap('satu.png', 400)]);
        $this->tulis(['gambar' => $this->berkasTetap('dua.png', 401)]);

        $this->assertCount(2, Storage::disk('public')->files('soal'));
    }

    // Nama yang dikirim balik dari layar pratinjau impor tidak dipercaya, tapi
    // gambar yang sudah tersimpan sebelum penamaan ini berubah wajib tetap
    // sah. Kalau tidak, seluruh soal lama kehilangan gambarnya.
    public function test_nama_berkas_lama_tetap_dianggap_sah(): void
    {
        $lama = 'soal/01JBQF8X2N4VQ7K3RMWZH5PTCD.webp';
        Storage::disk('public')->put($lama, 'isi');

        $this->assertTrue(GambarSoal::sah($lama));
    }

    public function test_nama_berkas_sidik_baru_dianggap_sah(): void
    {
        $baru = 'soal/'.hash('sha256', 'isi').'.webp';
        Storage::disk('public')->put($baru, 'isi');

        $this->assertTrue(GambarSoal::sah($baru));
    }

    public function test_nama_berkas_yang_dikarang_ditolak(): void
    {
        Storage::disk('public')->put('soal/sembarang.webp', 'isi');

        $this->assertFalse(GambarSoal::sah('soal/sembarang.webp'));
        $this->assertFalse(GambarSoal::sah('logo/01JBQF8X2N4VQ7K3RMWZH5PTCD.webp'));
    }

    // Gambar yang ditempel di template Excel tidak lewat aturan unggah, jadi
    // yang tidak terbaca atau terlalu besar ditolak di sini, bukan melempar
    // galat. Word kadang ikut menyalin gambar sebagai EMF.
    public function test_gambar_dari_excel_yang_tidak_terbaca_atau_terlalu_besar_ditolak(): void
    {
        $this->assertNull(GambarSoal::simpanIsi("\x01\x00\x00\x00 EMF bukan gambar web"));
        $this->assertNull(GambarSoal::simpanIsi(file_get_contents($this->berkasTetap('pipih.png', 6000)->getRealPath())));

        $nama = GambarSoal::simpanIsi(file_get_contents($this->berkasTetap('grafik.png')->getRealPath()));

        $this->assertTrue(GambarSoal::sah($nama));
    }

    // Excel menyimpan gambar yang ditempel sebagai PNG berpalet warna, dan
    // imagewebp menolak gambar berpalet. Ketahuan saat mencoba tempel gambar
    // lewat Excel sungguhan, 12 Oktober 2026.
    public function test_gambar_berpalet_warna_tetap_tersimpan(): void
    {
        $gambar = imagecreate(300, 200);
        imagecolorallocate($gambar, 30, 90, 200);

        ob_start();
        imagepng($gambar);
        $isi = ob_get_clean();

        $this->assertTrue(GambarSoal::sah(GambarSoal::simpanIsi($isi)));
    }

    // Dibuat sendiri dengan GD supaya isinya sama persis di dua unggahan, tidak
    // bergantung pada cara Laravel mengarang gambar palsu.
    private function berkasTetap(string $nama, int $lebar = 400): UploadedFile
    {
        $gambar = imagecreatetruecolor($lebar, 300);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 10, 20, 30));

        ob_start();
        imagepng($gambar);
        $isi = ob_get_clean();
        imagedestroy($gambar);

        $jalur = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($jalur, $isi);

        return new UploadedFile($jalur, $nama, 'image/png', null, true);
    }
}
