<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\DataSiswaExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;
use ZipArchive;

// Unduh data siswa berslicer dari menu Siswa, keputusan pemilik produk 8
// Desember 2026.
class UnduhDataSiswaTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_berisi_semua_siswa_aktif_urut_jenjang_kelas_dan_absen(): void
    {
        [$admin, $tahun] = $this->dataAwal();
        $dua = $this->kelas($admin, $tahun, 'XII DKV 1', 12, 'DKV');
        $satu = $this->kelas($admin, $tahun, 'X TKJ 1', 10, 'TKJ');
        $lalu = $this->kelas($admin, TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false,
        ]), 'XI Lama', 11, null);

        $this->siswa($dua, 'Rudi Hartono', '0081234502', 2);
        $this->siswa($dua, '=HYPERLINK("x")', '0081234501', 1, kataSandi: null);
        $this->siswa($satu, 'Siti Rahma', '0081234503', 1, jurusan: null);
        $this->siswa($lalu, 'Lulus Lama', '0081234504', 1);

        $lainSekolah = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $lainTahun = TahunAjaran::create(['sekolah_id' => $lainSekolah->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $this->siswa(Kelas::create([
            'sekolah_id' => $lainSekolah->id, 'tahun_ajaran_id' => $lainTahun->id, 'nama' => 'X Lain', 'tingkat' => 10,
        ]), 'Orang Lain', '0081234599', 1);

        $jawaban = $this->actingAs($admin)->get('/operator/siswa/unduh')->assertOk();
        $this->assertStringContainsString('Data siswa 2026-2027.xlsx', $jawaban->headers->get('content-disposition'));

        $kertas = $this->baca($jawaban)->getActiveSheet();
        // Baris 1 sampai 3 kop, tabelnya mulai baris 5.
        $this->assertSame(['DATA SISWA', $admin->sekolah->nama], [$kertas->getCell('A1')->getValue(), $kertas->getCell('A2')->getValue()]);
        $baris = $kertas->rangeToArray('A5:I'.$kertas->getHighestDataRow(), null, false, false);

        $this->assertSame(['Jenjang', 'Kelas', 'No absen', 'NISN', 'Nama', 'Jurusan', 'Agama', 'Username', 'Kata sandi'], $baris[0]);
        $this->assertCount(4, $baris);
        $this->assertSame(['Kelas X', 'X TKJ 1', 1, '0081234503', 'Siti Rahma', 'TKJ'], array_slice($baris[1], 0, 6));
        $this->assertSame('rahasia123', $baris[1][8]);
        // Nama berawalan tanda sama dengan tetap teks, kata sandi kosong ditulis.
        $this->assertSame([1, '=HYPERLINK("x")'], [$baris[2][2], $baris[2][4]]);
        $this->assertSame('Tidak tersimpan', $baris[2][8]);
        $this->assertSame([2, 'Rudi Hartono'], [$baris[3][2], $baris[3][4]]);
    }

    public function test_berkas_membawa_tiga_slicer_tabel(): void
    {
        [$admin, $tahun] = $this->dataAwal();
        $this->siswa($this->kelas($admin, $tahun, 'X TKJ 1', 10, 'TKJ'), 'Siti Rahma', '0081234503', 1);

        $jalur = $this->actingAs($admin)->get('/operator/siswa/unduh')->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $zip->open($jalur);

        foreach ([1 => 'Jenjang', 2 => 'Jurusan', 3 => 'Kelas'] as $nomor => $judul) {
            $this->assertStringContainsString("sourceName=\"{$judul}\"", $zip->getFromName("xl/slicerCaches/slicerCache{$nomor}.xml"));
        }
        $this->assertStringContainsString('x15:tableSlicerCache tableId="1" column="6"', $zip->getFromName('xl/slicerCaches/slicerCache2.xml'));
        $this->assertStringContainsString('<x15:slicerCaches', $zip->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('<definedName name="Slicer_Kelas">', $zip->getFromName('xl/workbook.xml'));
        $lembar = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('<drawing r:id="rIdIrisanGambar"/><tableParts', $lembar);
        $this->assertStringContainsString('<x14:slicerList', $lembar);
        $this->assertStringContainsString('application/vnd.ms-excel.slicer+xml', $zip->getFromName('[Content_Types].xml'));
        $zip->close();
        unlink($jalur);
    }

    public function test_tanpa_siswa_tidak_ada_yang_diunduh(): void
    {
        [$admin, $tahun] = $this->dataAwal();
        $this->kelas($admin, $tahun, 'X Kosong', 10, null);

        $this->actingAs($admin)->get('/operator/siswa/unduh')->assertNotFound();
    }

    public function test_guru_tidak_bisa_mengunduh(): void
    {
        [$admin, $tahun] = $this->dataAwal();
        $this->siswa($this->kelas($admin, $tahun, 'X TKJ 1', 10, 'TKJ'), 'Siti Rahma', '0081234503', 1);

        $this->actingAs($this->buatAkun(Peran::Guru, 'guru'))->get('/operator/siswa/unduh')->assertRedirect();
    }

    public function test_nama_berkas_simulasi_menyebut_simulasi(): void
    {
        $latihan = (new Sekolah)->forceFill(['latihan_untuk_id' => 1]);

        $this->assertSame('Data siswa simulasi 2026-2027.xlsx', DataSiswaExcel::namaBerkas($latihan, '2026/2027'));
    }

    private function dataAwal(): array
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        return [$admin, TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ])];
    }

    private function kelas(Pengguna $admin, TahunAjaran $tahun, string $nama, int $tingkat, ?string $jurusan): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => $nama, 'tingkat' => $tingkat, 'jurusan' => $jurusan,
        ]);
    }

    private function siswa(Kelas $kelas, string $nama, string $nisn, int $absen, ?string $jurusan = 'DKV', ?string $kataSandi = 'rahasia123'): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $kelas->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 's'.$nisn,
            'nomor_induk' => $nisn,
            'jurusan' => $jurusan,
            'agama' => 'Islam',
            'kata_sandi' => 'rahasia123',
            'kata_sandi_kartu' => $kataSandi,
        ]);
        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => $absen]);
    }

    private function baca($jawaban)
    {
        $jalur = $jawaban->baseResponse->getFile()->getPathname();
        $lembar = IOFactory::load($jalur);
        unlink($jalur);

        return $lembar;
    }
}
