<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\KopExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;
use ZipArchive;

// Kop berkas Excel unduhan, keputusan pemilik produk 9 Desember 2026: judul,
// nama sekolah, logo kedua di kiri, dan logo sekolah di kanan.
class KopExcelTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        foreach (['logo/lambang.webp', 'logo/tutwuri.webp'] as $jalur) {
            $gambar = imagecreatetruecolor(40, 40);
            ob_start();
            imagepng($gambar);
            Storage::disk('public')->put($jalur, ob_get_clean());
        }
    }

    private function sekolahBerlogo(): Sekolah
    {
        return Sekolah::create([
            'nama' => 'SMK Contoh',
            'aktif' => true,
            'tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp'],
        ]);
    }

    public function test_judul_di_atas_dan_logo_kedua_kiri_logo_sekolah_kanan(): void
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->getColumnDimension('F')->setWidth(16);

        KopExcel::pasang($kertas, $this->sekolahBerlogo(), 6, ['DAFTAR', 'SMK Contoh', 'UAS']);

        $this->assertSame(['DAFTAR', 'SMK Contoh', 'UAS'], [
            $kertas->getCell('A1')->getValue(), $kertas->getCell('A2')->getValue(), $kertas->getCell('A3')->getValue(),
        ]);
        $this->assertArrayHasKey('A1:F1', $kertas->getMergeCells());

        $gambar = $kertas->getDrawingCollection();
        $this->assertSame(['A1', 'F1'], [$gambar[0]->getCoordinates(), $gambar[1]->getCoordinates()]);
        $this->assertGreaterThan(0, $gambar[1]->getOffsetX());
    }

    public function test_tanpa_logo_kopnya_tulisan_saja(): void
    {
        $lembar = new Spreadsheet;

        KopExcel::pasang($lembar->getActiveSheet(), Sekolah::create(['nama' => 'SMK Polos', 'aktif' => true]), 6, ['DAFTAR', 'SMK Polos']);

        $this->assertCount(0, $lembar->getActiveSheet()->getDrawingCollection());
    }

    public function test_sekolah_latihan_memakai_nama_dan_logo_sekolah_asli(): void
    {
        $asli = $this->sekolahBerlogo();
        $latihan = Sekolah::forceCreate(['nama' => 'Latihan · SMK Contoh', 'aktif' => true, 'latihan_untuk_id' => $asli->id]);
        $lembar = new Spreadsheet;

        KopExcel::pasang($lembar->getActiveSheet(), $latihan, 6, ['DAFTAR', KopExcel::namaSekolah($latihan)]);

        $this->assertSame('Simulasi SMK Contoh', $lembar->getActiveSheet()->getCell('A2')->getValue());
        $this->assertCount(2, $lembar->getActiveSheet()->getDrawingCollection());
    }

    // Slicer menumpang berkas gambar logo, karena satu lembar hanya boleh
    // punya satu drawing.
    public function test_data_siswa_berlogo_tetap_berslicer_dan_terbaca(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $admin->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp']]);
        $tahun = TahunAjaran::create(['sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelas = Kelas::create(['sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10]);
        $siswa = Pengguna::create([
            'sekolah_id' => $admin->sekolah_id, 'peran' => Peran::Siswa, 'nama' => 'Siti Rahma',
            'identitas' => 'siti1234', 'kata_sandi' => 'rahasia123',
        ]);
        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => 1]);

        $jalur = $this->actingAs($admin)->get('/operator/siswa/unduh')->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $zip->open($jalur);
        $gambar = $zip->getFromName('xl/drawings/drawing1.xml');
        $this->assertSame(2, substr_count($gambar, '<xdr:pic>'));
        $this->assertStringContainsString('<sle:slicer', $gambar);
        $this->assertSame(1, substr_count($zip->getFromName('xl/worksheets/sheet1.xml'), '<drawing '));
        $zip->close();

        $kertas = IOFactory::load($jalur)->getActiveSheet();
        unlink($jalur);
        $this->assertSame(['DATA SISWA', 'Siti Rahma'], [$kertas->getCell('A1')->getValue(), $kertas->getCell('E6')->getValue()]);
    }
}
