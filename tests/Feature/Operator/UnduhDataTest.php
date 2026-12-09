<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\EksporSekolah;
use App\Support\RekapNilaiExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Data ujian milik sekolah, jadi sekolah yang berhenti berlangganan harus bisa
// membawanya pergi. Yang mengunduh operatornya sendiri, bukan superadmin,
// karena PRD bagian 3 melarang superadmin menyentuh soal dan nilai.
class UnduhDataTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    public function test_operator_mengunduh_seluruh_data_sekolahnya(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)
            ->get('/operator/unduh-data')
            ->assertOk()
            ->assertDownload('Data SMK Uji.xlsx');
    }

    // Paket terkunci tidak boleh dibaca siapapun termasuk operator sampai
    // ujiannya mulai. Berkas unduhan tidak boleh jadi pintu belakangnya.
    public function test_soal_dari_paket_tersegel_tidak_ikut_terunduh(): void
    {
        $this->siapkanGuru();
        [$rahasia, $biasa] = $this->isiBankSoal(2, 'Aljabar');
        $this->kunciKeDalamPaket($rahasia);
        $this->buatPaketDraf()->soal()->attach($biasa->id, ['urutan' => 1, 'bobot' => 1]);

        $teks = collect(EksporSekolah::buat($this->guru->sekolah)->getSheetByName('Bank Soal')->toArray())->pluck(5);

        $this->assertContains($biasa->teks, $teks);
        $this->assertNotContains($rahasia->teks, $teks);
    }

    // Nama dan teks soal diketik orang, dan yang diawali tanda sama dengan
    // akan dijalankan Excel sebagai rumus begitu berkasnya dibuka.
    public function test_isian_yang_mirip_rumus_ditulis_sebagai_teks(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        Pengguna::create([
            'sekolah_id' => $operator->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => '=HYPERLINK("http://contoh.test","Klik")',
            'identitas' => '0051234567',
            'kata_sandi' => 'rahasia123',
        ]);

        $sel = EksporSekolah::buat($operator->sekolah)->getSheetByName('Siswa')->getCell('B2');

        $this->assertSame(DataType::TYPE_STRING, $sel->getDataType());
    }

    // Rekap nilai yang diunduh guru membawa nama siswa yang sama.
    public function test_nama_di_rekap_nilai_guru_juga_ditulis_sebagai_teks(): void
    {
        $this->siapkanGuru();

        $lembar = RekapNilaiExcel::buat($this->buatPaketDraf(), [[
            'identitas' => '0051234567',
            'nama' => '=HYPERLINK("http://contoh.test","Klik")',
            'nilai' => 80,
            'jumlah_benar' => 8,
            'lama_menit' => 60,
            'pernah_dibuka_kembali' => false,
            'dari_rumah' => false,
            'jumlah_keluar' => 0,
        ]]);

        $this->assertSame('=HYPERLINK("http://contoh.test","Klik")', $lembar->getActiveSheet()->getCell('C11')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getActiveSheet()->getCell('C11')->getDataType());
    }
}
