<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use App\Support\TemplateMapel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Mata pelajaran dari Excel, permintaan pemilik produk 12 November 2026.
// Template polos: NAMA, KODE, JURUSAN, AGAMA, JENJANG di baris 1, isi mulai baris 2.
// AGAMA sejak 28 November 2026, karena mapel agama dari Excel dulu selalu
// jadi Umum dan tidak menyaring siswanya.
class ImporMapelTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');

        $tahun = TahunAjaran::create(['sekolah_id' => $this->operator->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        Kelas::create(['sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => 'X DKV 1', 'tingkat' => 10, 'jurusan' => 'DKV']);
        Kelas::create(['sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10, 'jurusan' => 'TKJ']);
    }

    public function test_template_polos_dengan_pilihan_jurusan(): void
    {
        $balasan = $this->actingAs($this->operator)->get('/operator/mapel/impor/template');
        $balasan->assertOk();

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        file_put_contents($jalur, $balasan->streamedContent());
        $buku = IOFactory::load($jalur);
        $kertas = $buku->getSheet(0);

        $this->assertSame(['NAMA', 'KODE', 'JURUSAN', 'AGAMA', 'JENJANG'], $kertas->rangeToArray('A1:E1')[0]);
        $this->assertNull($kertas->getCell('F1')->getValue());
        $this->assertNull($kertas->getCell('A2')->getValue());

        $this->assertSame(['DKV', 'TKJ'], array_column($buku->getSheetByName('Daftar jurusan')->toArray(), 0));
        $this->assertSame("'Daftar jurusan'!\$A\$1:\$A\$2", $kertas->getCell('C2')->getDataValidation()->getFormula1());

        $this->assertSame(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'], array_column($buku->getSheetByName('Daftar agama')->toArray(), 0));
        $this->assertSame("'Daftar agama'!\$A\$1:\$A\$6", $kertas->getCell('D2')->getDataValidation()->getFormula1());
    }

    public function test_simpan_mapel_agama_dengan_ejaan_daftar(): void
    {
        $this->bacaLaluSimpan([
            ['Pendidikan Agama Islam', 'PAI', '', 'islam'],
            ['Pendidikan Agama Buddha', 'PAB', '', 'budha'],
        ])->assertRedirect('/operator/mapel');

        $this->assertSame('Islam', Mapel::where('kode', 'PAI')->sole()->agama);
        $this->assertSame('Buddha', Mapel::where('kode', 'PAB')->sole()->agama);
    }

    public function test_agama_tidak_dikenal_dan_jurusan_bersama_agama_ditolak(): void
    {
        $this->baca([
            ['Kepercayaan', 'KPC', '', 'Kepercayaan'],
            ['Agama DKV', 'ADKV', 'DKV', 'Islam'],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.kesalahan', [
                ['baris' => 2, 'pesan' => 'agama Kepercayaan tidak ada di daftar, tulis Islam, Kristen, Katolik, Hindu, Buddha, atau Khonghucu', 'berkas' => null],
                ['baris' => 3, 'pesan' => 'isi JURUSAN atau AGAMA, salah satu saja', 'berkas' => null],
            ])
        );
    }

    public function test_semua_kesalahan_tampil_sekaligus_dengan_nomor_baris(): void
    {
        $this->baca([
            ['Matematika', 'MTK', ''],
            ['', 'BIN', ''],
            ['Fisika', '', ''],
            ['Desain Grafis', 'DG', 'Multimedia'],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->component('Operator/ImporMapel')
            ->where('hasil.kesalahan', [
                ['baris' => 3, 'pesan' => 'kolom NAMA masih kosong', 'berkas' => null],
                ['baris' => 4, 'pesan' => 'kolom KODE masih kosong', 'berkas' => null],
                ['baris' => 5, 'pesan' => 'jurusan Multimedia tidak ada di data kelas', 'berkas' => null],
            ])
        );
    }

    public function test_simpan_mapel_umum_dan_jurusan_dengan_ejaan_kelas(): void
    {
        $this->bacaLaluSimpan([
            ['Matematika', 'MTK', ''],
            ['Desain Grafis', 'DG', 'dkv'],
        ])->assertRedirect('/operator/mapel')->assertSessionHas('berhasil', '2 mata pelajaran sudah tersimpan.');

        $this->assertNull(Mapel::where('kode', 'MTK')->sole()->jurusan);
        $this->assertSame('DKV', Mapel::where('kode', 'DG')->sole()->jurusan);
    }

    // Kolom JENJANG sejak 15 Desember 2026, kosong berarti semua jenjang.
    public function test_jenjang_terbaca_dan_yang_salah_ditunjuk_barisnya(): void
    {
        $this->baca([
            ['Sejarah', 'SEJ', '', '', 'X'],
            ['Fisika', 'FIS', '', '', 'Kelas XI, 12'],
            ['Kimia', 'KIM', '', '', 'Q'],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.mapel.0.sebut_jenjang', 'Kelas X')
            ->where('hasil.mapel.1.sebut_jenjang', 'Kelas XI, XII')
            ->where('hasil.kesalahan', [
                ['baris' => 4, 'pesan' => 'jenjang Q tidak dikenal, tulis seperti X atau X, XI', 'berkas' => null],
            ])
        );

        $this->bacaLaluSimpan([
            ['Sejarah', 'SEJ', '', '', 'X dan XI'],
            ['Matematika', 'MTK', '', '', ''],
        ])->assertSessionHas('berhasil');

        $this->assertSame([10, 11], Mapel::where('kode', 'SEJ')->sole()->tingkat);
        $this->assertNull(Mapel::where('kode', 'MTK')->sole()->tingkat);
    }

    // Kode yang sudah ada dilewati, bukan ditolak, supaya berkas yang sama
    // aman diunggah ulang. Kode yang diulang di unggahan yang sama juga.
    public function test_kode_terdaftar_dan_kembar_dilewati(): void
    {
        Mapel::create(['sekolah_id' => $this->operator->sekolah_id, 'kode' => 'MTK', 'nama' => 'Matematika']);

        $this->baca([
            ['Matematika Wajib', 'mtk', ''],
            ['Fisika', 'FIS', ''],
            ['Fisika Lanjut', 'fis', ''],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.kesalahan', [])
            ->where('hasil.mapel.0.terdaftar', 'Matematika')
            ->where('hasil.mapel.1.terdaftar', null)
            ->where('hasil.mapel.1.kembar', null)
            ->where('hasil.mapel.2.kembar', 'baris 3')
        );

        $this->bacaLaluSimpan([['Fisika', 'FIS', '']]);
        $this->bacaLaluSimpan([['Fisika', 'FIS', '']])->assertSessionHas('pesan', 'Semua mata pelajaran di berkas itu sudah terdaftar.');

        $this->assertSame(2, Mapel::count());
    }

    public function test_kolom_yang_tertukar_tetap_terbaca(): void
    {
        $lembar = new Spreadsheet;
        $lembar->getActiveSheet()->fromArray([['KODE', 'Jurusan', 'Nama'], ['MTK', '', 'Matematika']]);

        $this->baca(null, $this->simpanBerkas($lembar))->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.mapel.0.nama', 'Matematika')
            ->where('hasil.mapel.0.kode', 'MTK')
            ->where('hasil.mapel.0.agama', null)
        );
    }

    public function test_simpan_menolak_kiriman_yang_masih_salah(): void
    {
        $this->actingAs($this->operator)->post('/operator/mapel/impor/simpan', [
            'mapel' => [['baris' => 2, 'nama' => '', 'kode' => 'MTK', 'jurusan' => '']],
        ])->assertRedirect('/operator/mapel/impor')->assertSessionHas('pesan');

        $this->assertSame(0, Mapel::count());
    }

    public function test_impor_mapel_hanya_untuk_operator(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'guru1234');

        $this->actingAs($guru)->get('/operator/mapel/impor')->assertRedirect('/guru');
        $this->actingAs($guru)->get('/operator/mapel/impor/template')->assertRedirect('/guru');
    }

    private function baca(?array $baris, ?UploadedFile $berkas = null)
    {
        return $this->actingAs($this->operator)->post('/operator/mapel/impor', [
            'berkas' => [$berkas ?? $this->berkas($baris)],
        ]);
    }

    // Membaca dulu supaya kiriman simpan berbentuk sama dengan layar.
    private function bacaLaluSimpan(array $baris)
    {
        $mapel = null;

        $this->baca($baris)->assertInertia(function (AssertableInertia $halaman) use (&$mapel) {
            $mapel = $halaman->toArray()['props']['hasil']['mapel'];
        });

        return $this->actingAs($this->operator)->post('/operator/mapel/impor/simpan', [
            'mapel' => array_map(fn ($satu) => [
                'baris' => $satu['baris'], 'nama' => $satu['nama'], 'kode' => $satu['kode'],
                'jurusan' => $satu['jurusan'] ?? '', 'agama' => $satu['agama'] ?? '', 'jenjang' => $satu['jenjang'],
            ], $mapel),
        ]);
    }

    private function berkas(array $baris): UploadedFile
    {
        $lembar = TemplateMapel::buat(collect());
        $kertas = $lembar->getActiveSheet();

        foreach ($baris as $urut => $isi) {
            foreach ($isi as $kolom => $nilai) {
                $kertas->setCellValueExplicit([$kolom + 1, 2 + $urut], $nilai, DataType::TYPE_STRING);
            }
        }

        return $this->simpanBerkas($lembar);
    }

    private function simpanBerkas(Spreadsheet $lembar): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        return new UploadedFile($jalur, 'Mapel.xlsx', null, null, true);
    }
}
