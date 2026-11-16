<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use App\Support\TemplateGuru;
use App\Support\TemplatePolos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Akun guru dari Excel berisi nama saja. Kolom NIP dibuang 3 Oktober 2026
// atas keputusan pemilik produk. Username dan kata sandi dibuat sistem.
class ImporGuruTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    // Polos sejak 12 November 2026: judul di baris 1, tanpa NO dan tanpa
    // baris contoh, keterangan di lembar kedua. Kolom WALI KELAS sejak 16
    // November 2026, dengan daftar kelas tahun ajaran aktif.
    public function test_template_nama_dan_wali_kelas(): void
    {
        $this->buatKelas('X DKV');

        $balasan = $this->actingAs($this->operator)->get('/operator/staf/impor/template');
        $balasan->assertOk();

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        file_put_contents($jalur, $balasan->streamedContent());
        $buku = IOFactory::load($jalur);
        $kertas = $buku->getSheet(0);

        $this->assertSame(['NAMA', 'WALI KELAS'], $kertas->rangeToArray('A1:B1')[0]);
        $this->assertNull($kertas->getCell('C1')->getValue());
        $this->assertNull($kertas->getCell('A2')->getValue());
        $this->assertSame('Cara mengisi', $buku->getSheet(1)->getTitle());
        $this->assertSame('X DKV', $buku->getSheetByName('Daftar kelas')->getCell('A1')->getValue());
        $this->assertSame("'Daftar kelas'!\$A\$1:\$A\$1", $kertas->getCell('B2')->getDataValidation()->getFormula1());
    }

    public function test_guru_baru_menjadi_wali_kelas(): void
    {
        $dkv = $this->buatKelas('X DKV');

        $this->simpanWali([['Rina Wulandari', 'x dkv'], ['Budi Santoso', '']])
            ->assertSessionHas('berhasil', '2 guru sudah tersimpan. Username dan kata sandinya ada di tabel akun guru. 1 wali kelas sudah diatur.');

        $this->assertSame('Rina Wulandari', $dkv->fresh()->waliKelas->nama);
    }

    // Guru yang sudah terdaftar tidak dibuat ulang, tetapi wali kelasnya diisi,
    // menimpa wali kelas lama di kelas itu.
    public function test_guru_terdaftar_mendapat_wali_kelas_tanpa_akun_baru(): void
    {
        $this->simpan(['Rina Wulandari', 'Budi Santoso']);
        $dkv = $this->buatKelas('X DKV');
        $dkv->update(['wali_kelas_id' => Pengguna::where('nama', 'Budi Santoso')->value('id')]);

        $this->actingAs($this->operator)->post('/operator/staf/impor', [
            'berkas' => [$this->berkas([['Rina Wulandari', 'X DKV']])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.guru.0.terdaftar', 'Rina Wulandari')
            ->where('hasil.guru.0.wali_kelas', 'X DKV')
            ->where('hasil.guru.0.wali_lama', 'Budi Santoso'));

        $this->simpanWali([['Rina Wulandari', 'X DKV']])
            ->assertSessionHas('berhasil', '1 wali kelas sudah diatur.');

        $this->assertSame(2, Pengguna::where('peran', Peran::Guru)->count());
        $this->assertSame('Rina Wulandari', $dkv->fresh()->waliKelas->nama);
    }

    public function test_kelas_wali_yang_tidak_ada_atau_ganda_jadi_kesalahan(): void
    {
        $this->buatKelas('X DKV');

        $this->actingAs($this->operator)->post('/operator/staf/impor', [
            'berkas' => [$this->berkas([
                ['Rina Wulandari', 'X DKV'],
                ['Budi Santoso', 'x dkv'],
                ['Sari Dewi', 'XII TKJ'],
            ])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.kesalahan', [
                ['baris' => 3, 'pesan' => 'kelas X DKV sudah diwalikan guru di baris 2', 'berkas' => null],
                ['baris' => 4, 'pesan' => 'kelas XII TKJ belum ada, impor siswa dulu', 'berkas' => null],
            ]));

        $this->assertSame(0, Pengguna::where('peran', Peran::Guru)->count());
    }

    // Template lama berjudul NO dan NAMA di baris 7 dengan baris contoh di
    // baris 8. Sekolah mungkin masih menyimpannya, dan baris contohnya tidak
    // boleh ikut jadi akun guru.
    public function test_template_lama_tetap_terbaca_tanpa_baris_contoh(): void
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet()->setTitle('Guru');
        $kertas->setCellValue('A1', 'TEMPLATE AKUN GURU');
        $kertas->fromArray([['NO', 'NAMA'], ['1', 'Budi Santoso'], ['1', 'Sari Honorer'], ['2', '']], null, 'A7');

        $this->actingAs($this->operator)->post('/operator/staf/impor', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->has('hasil.guru', 2)
                ->where('hasil.guru.0.nama', 'Sari Honorer')
                ->where('hasil.kesalahan', [['baris' => 10, 'pesan' => 'kolom NAMA masih kosong', 'berkas' => null]]));
    }

    public function test_berkas_yang_bukan_template_ditolak(): void
    {
        $lembar = new Spreadsheet;
        $lembar->getActiveSheet()->fromArray([['NISN', 'KELAS'], ['0051234567', 'X TKJ 1']]);

        $this->actingAs($this->operator)->post('/operator/staf/impor', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertSessionHasErrors(['berkas' => 'Berkas ini bukan template guru. Unduh templatenya lalu salin isinya ke sana.']);
    }

    public function test_semua_kesalahan_tampil_sekaligus_dengan_nomor_baris(): void
    {
        $this->actingAs($this->operator)->post('/operator/staf/impor', [
            'berkas' => [$this->berkas([
                ['Budi Santoso'],
                [str_repeat('a', 151)],
            ])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->component('Operator/ImporGuru')
            ->where('hasil.kesalahan', [
                ['baris' => 3, 'pesan' => 'nama terlalu panjang, paling banyak 150 huruf', 'berkas' => null],
            ])
            ->where('hasil.guru.0.salah', false));

        $this->assertSame(0, Pengguna::where('peran', Peran::Guru)->count());
    }

    public function test_simpan_membuat_username_dan_kata_sandi_sendiri(): void
    {
        $this->simpan(['Budi Santoso', 'Sari Honorer'])
            ->assertRedirect('/operator/staf')
            ->assertSessionHas('berhasil');

        $guru = Pengguna::where('peran', Peran::Guru)->orderBy('nama')->get();

        $this->assertCount(2, $guru);
        $guru->each(fn (Pengguna $satu) => $this->assertMatchesRegularExpression('/^[a-z]{4}[2-9]{5}$/', $satu->identitas));
        $guru->each(fn (Pengguna $satu) => $this->assertMatchesRegularExpression('/^[a-z]+[2-9]{2}$/', $satu->kata_sandi_kartu));
        $this->assertTrue(Hash::check($guru->first()->kata_sandi_kartu, $guru->first()->kata_sandi));
    }

    // Keputusan sadar pemilik produk 3 Oktober 2026: kata sandi guru disimpan
    // terkunci supaya tabel akun guru bisa dibuka kapan saja.
    public function test_kata_sandi_guru_tersimpan_terkunci_dan_bisa_dipakai_masuk(): void
    {
        $this->simpan(['Budi Santoso']);

        $budi = Pengguna::where('peran', Peran::Guru)->sole();
        $mentah = DB::table('pengguna')->where('id', $budi->id)->value('kata_sandi_kartu');

        $this->assertNotSame($budi->kata_sandi_kartu, $mentah);

        auth()->logout();

        $this->post('/masuk', ['identitas' => $budi->identitas, 'kata_sandi' => $budi->kata_sandi_kartu])
            ->assertRedirect();

        $this->assertAuthenticatedAs($budi);
    }

    // Tanpa NIP, nama yang sudah terdaftar yang menjaga berkas sama tetap
    // aman diunggah ulang. Ini pengganti jaminan yang dulu dijaga NIP.
    public function test_unggah_ulang_tidak_membuat_guru_kembar(): void
    {
        $this->simpan(['Budi Santoso']);
        $username = Pengguna::where('peran', Peran::Guru)->sole()->identitas;

        $this->simpan(['budi santoso'])
            ->assertRedirect('/operator/staf')
            ->assertSessionHas('pesan', 'Semua guru di berkas itu sudah terdaftar.');

        $this->assertSame($username, Pengguna::where('peran', Peran::Guru)->sole()->identitas);
    }

    // Nama yang diulang di dalam satu berkas juga dilewati, kalau tidak sekali
    // unggah sudah membuat dua akun yang sama persis.
    public function test_nama_kembar_dalam_satu_berkas_hanya_dibuat_sekali(): void
    {
        $this->simpan(['Budi Santoso', 'Sari Honorer', 'Budi Santoso']);

        $this->assertSame(2, Pengguna::where('peran', Peran::Guru)->count());
        $this->assertSame(1, Pengguna::where('peran', Peran::Guru)->where('nama', 'Budi Santoso')->count());
    }

    public function test_layar_periksa_menandai_baris_yang_dilewati(): void
    {
        $this->simpan(['Budi Santoso']);

        $this->actingAs($this->operator)->post('/operator/staf/impor', [
            'berkas' => [$this->berkas([
                ['Budi Santoso'],
                ['Sari Honorer'],
                ['Sari Honorer'],
            ])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.guru.0.terdaftar', 'Budi Santoso')
            ->where('hasil.guru.1.terdaftar', null)
            ->where('hasil.guru.1.kembar', null)
            ->where('hasil.guru.2.kembar', 'baris 3'));
    }

    public function test_nama_kembar_di_berkas_lain_menyebut_nama_berkasnya(): void
    {
        $this->actingAs($this->operator)->post('/operator/staf/impor', [
            'berkas' => [
                $this->berkas([['Sari Honorer']], 'guru-a.xlsx'),
                $this->berkas([['Sari Honorer']], 'guru-b.xlsx'),
            ],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('namaBerkas', 'guru-a.xlsx, guru-b.xlsx')
            ->where('hasil.guru.1.berkas', 'guru-b.xlsx')
            ->where('hasil.guru.1.kembar', 'guru-a.xlsx baris 2'));
    }

    public function test_simpan_memeriksa_ulang_kiriman_dari_layar(): void
    {
        $this->simpan([''])
            ->assertRedirect('/operator/staf/impor')
            ->assertSessionHas('pesan');

        $this->assertSame(0, Pengguna::where('peran', Peran::Guru)->count());
    }

    public function test_simpan_menolak_lebih_dari_lima_ratus_guru(): void
    {
        $this->simpan(array_map(fn ($urut) => "Guru $urut", range(1, 501)))->assertSessionHasErrors("guru");

        $this->assertSame(0, Pengguna::where("peran", Peran::Guru)->count());
    }

    private function simpan(array $nama)
    {
        return $this->actingAs($this->operator)->post('/operator/staf/impor/simpan', [
            'guru' => array_map(fn ($isi, $urut) => [
                'baris' => TemplatePolos::BARIS_MULAI + $urut,
                'nama' => $isi,
            ], $nama, array_keys($nama)),
        ]);
    }

    private function simpanWali(array $baris)
    {
        return $this->actingAs($this->operator)->post('/operator/staf/impor/simpan', [
            'guru' => array_map(fn ($isi, $urut) => [
                'baris' => TemplatePolos::BARIS_MULAI + $urut,
                'nama' => $isi[0],
                'wali_kelas' => $isi[1],
            ], $baris, array_keys($baris)),
        ]);
    }

    private function buatKelas(string $nama): Kelas
    {
        $tahun = TahunAjaran::firstOrCreate(
            ['sekolah_id' => $this->operator->sekolah_id, 'aktif' => true],
            ['nama' => '2026/2027', 'semester' => 1],
        );

        return Kelas::create([
            'sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => $nama, 'tingkat' => 10,
        ]);
    }

    private function berkas(array $baris, string $nama = 'Guru.xlsx'): UploadedFile
    {
        $lembar = TemplateGuru::buat(collect());
        $kertas = $lembar->getActiveSheet();

        foreach ($baris as $urut => $isi) {
            foreach ($isi as $kolom => $nilai) {
                $kertas->setCellValueExplicit([$kolom + 1, TemplatePolos::BARIS_MULAI + $urut], $nilai, DataType::TYPE_STRING);
            }
        }

        return $this->simpanBerkas($lembar, $nama);
    }

    private function simpanBerkas(Spreadsheet $lembar, string $nama = 'Guru.xlsx'): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        return new UploadedFile($jalur, $nama, null, null, true);
    }
}
