<?php

namespace Tests\Feature;

use App\Support\BacaTemplateSoal;
use App\Support\ImporGuru;
use App\Support\ImporSiswa;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

// Berkas Excel 6 KB dengan satu sel di baris 8000 dulu makan 25 detik CPU,
// karena baris terakhir dihitung ulang di setiap putaran dan tiap putaran
// menambah sel kosong. Satu server dipakai semua sekolah. Audit November 2026.
class BatasBarisImporTest extends TestCase
{
    private function berkasSatuSelJauh(string $namaLembar, string $judul): string
    {
        $buku = new Spreadsheet;
        $kertas = $buku->getActiveSheet()->setTitle($namaLembar);
        $kertas->setCellValue('A1', $judul);
        $kertas->setCellValue('B20001', 'x');

        $jalur = tempnam(sys_get_temp_dir(), 'impor').'.xlsx';
        (new Xlsx($buku))->save($jalur);

        return $jalur;
    }

    private function ditolakCepat(callable $baca): void
    {
        $mulai = microtime(true);

        try {
            $baca();
            $this->fail('Berkas sepanjang ini wajib ditolak.');
        } catch (ValidationException $salah) {
            $this->assertStringContainsString('terlalu panjang', $salah->errors()['berkas'][0]);
        }

        $this->assertLessThan(5, microtime(true) - $mulai, 'Penolakan tidak boleh membaca seluruh baris.');
    }

    public function test_impor_siswa_menolak_berkas_terlalu_panjang(): void
    {
        $this->ditolakCepat(fn () => ImporSiswa::baca($this->berkasSatuSelJauh('Siswa', 'NO')));
    }

    public function test_impor_guru_menolak_berkas_terlalu_panjang(): void
    {
        $this->ditolakCepat(fn () => ImporGuru::baca($this->berkasSatuSelJauh('Guru', 'NO')));
    }

    public function test_template_soal_menolak_berkas_terlalu_panjang(): void
    {
        $this->ditolakCepat(fn () => BacaTemplateSoal::jalankan($this->berkasSatuSelJauh('ESAI', 'SOAL')));
    }
}
