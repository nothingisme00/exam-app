<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\TampilanSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Tanda tangan kepala sekolah diunggah operator, latarnya dibuang otomatis,
// lalu dipasang di kartu ujian dan rapor. Keputusan pemilik produk 18
// November 2026.
class TandaTanganTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    // Kertas berwarna latar dengan coretan tebal di tengah, seperti foto
    // tanda tangan dari HP.
    private function foto(array $kertas, array $tinta, bool $coret = true): UploadedFile
    {
        $gambar = imagecreatetruecolor(600, 300);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, ...$kertas));

        if ($coret) {
            imagesetthickness($gambar, 8);
            imageline($gambar, 150, 200, 450, 100, imagecolorallocate($gambar, ...$tinta));
        }

        ob_start();
        imagepng($gambar);

        return UploadedFile::fake()->createWithContent('ttd.png', ob_get_clean());
    }

    private function hasil(Sekolah $sekolah): \GdImage
    {
        $jalur = TampilanSekolah::isi($sekolah->fresh())['ttd_kepala'];
        Storage::disk('local')->assertExists($jalur);

        return imagecreatefromstring(Storage::disk('local')->get($jalur));
    }

    private function alpha(\GdImage $gambar, int $x, int $y): int
    {
        return (imagecolorat($gambar, $x, $y) >> 24) & 0x7F;
    }

    public function test_latar_putih_jadi_transparan_dan_terpotong_rapat(): void
    {
        Storage::fake('local');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/tanda-tangan', [
            'ttd' => $this->foto([255, 255, 255], [10, 10, 10]),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $gambar = $this->hasil($operator->sekolah);

        $this->assertSame(127, $this->alpha($gambar, 0, 0), 'Sudut harus transparan.');
        $this->assertLessThan(600, imagesx($gambar));
        $this->assertLessThan(300, imagesy($gambar));
        $this->assertSame(0, $this->alpha($gambar, intdiv(imagesx($gambar), 2), intdiv(imagesy($gambar), 2)), 'Goresan harus buram.');
    }

    // Kertas di foto HP biasanya abu karena bayangan, dan tinta biru tetap biru.
    public function test_kertas_berbayang_tetap_bersih_dan_warna_tinta_tetap(): void
    {
        Storage::fake('local');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/tanda-tangan', [
            'ttd' => $this->foto([185, 185, 180], [20, 40, 160]),
        ])->assertSessionHasNoErrors();

        $gambar = $this->hasil($operator->sekolah);
        $tengah = imagecolorat($gambar, intdiv(imagesx($gambar), 2), intdiv(imagesy($gambar), 2));

        $this->assertSame(127, $this->alpha($gambar, 0, 0));
        $this->assertGreaterThan(($tengah >> 16) & 0xFF, $tengah & 0xFF, 'Tinta biru harus tetap biru.');
    }

    public function test_foto_tanpa_goresan_ditolak(): void
    {
        Storage::fake('local');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/tanda-tangan', [
            'ttd' => $this->foto([240, 240, 240], [0, 0, 0], coret: false),
        ])->assertSessionHasErrors('ttd');

        $this->assertNull(TampilanSekolah::isi($operator->sekolah->fresh())['ttd_kepala']);
    }

    public function test_hapus_tanda_tangan_tidak_menyentuh_logo(): void
    {
        Storage::fake('local');
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['logo' => 'logo/a.webp']]);

        $this->actingAs($operator)->post('/operator/tampilan/tanda-tangan', ['ttd' => $this->foto([255, 255, 255], [0, 0, 0])]);
        $jalur = TampilanSekolah::isi($operator->sekolah->fresh())['ttd_kepala'];

        $this->actingAs($operator)->delete('/operator/tampilan/tanda-tangan')->assertRedirect();

        $isi = TampilanSekolah::isi($operator->sekolah->fresh());
        $this->assertNull($isi['ttd_kepala']);
        $this->assertSame('logo/a.webp', $isi['logo']);
        Storage::disk('local')->assertMissing($jalur);
    }

    public function test_simpan_tampilan_tidak_menghapus_tanda_tangan(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['ttd_kepala' => 'ttd/a.png']]);

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'ungu'])->assertSessionHasNoErrors();

        $this->assertSame('ttd/a.png', TampilanSekolah::isi($operator->sekolah->fresh())['ttd_kepala']);
    }

    // Tanda tangan bisa dipakai memalsukan surat, jadi tidak di cakram public
    // dan hanya disajikan untuk operator dan guru sekolah itu.
    public function test_tanda_tangan_hanya_untuk_operator_dan_guru_sekolah_itu(): void
    {
        Storage::fake('local');
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $siswa = $this->buatAkun(Peran::Siswa, 'siti');

        $this->actingAs($operator)->get('/tanda-tangan-kepala')->assertNotFound();

        $this->actingAs($operator)->post('/operator/tampilan/tanda-tangan', ['ttd' => $this->foto([255, 255, 255], [0, 0, 0])]);

        $this->actingAs($operator)->get('/tanda-tangan-kepala')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($guru)->get('/tanda-tangan-kepala')->assertOk();
        $this->actingAs($siswa)->get('/tanda-tangan-kepala')->assertRedirect();

        $lain = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $operatorLain = Pengguna::create([
            'sekolah_id' => $lain->id, 'peran' => Peran::Operator, 'nama' => 'Operator Lain',
            'identitas' => 'operatorlain', 'kata_sandi' => 'rahasia123',
        ]);
        $this->actingAs($operatorLain)->get('/tanda-tangan-kepala')->assertNotFound();
    }
}
