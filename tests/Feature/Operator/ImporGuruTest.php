<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\TemplateGuru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Akun guru dari Excel berisi NIP dan nama saja, keputusan pemilik produk
// 3 Oktober 2026. Username dan kata sandi dibuat sistem.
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

    public function test_template_hanya_nip_dan_nama(): void
    {
        $balasan = $this->actingAs($this->operator)->get('/operator/staf/impor/template');
        $balasan->assertOk();

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        file_put_contents($jalur, $balasan->streamedContent());
        $kertas = IOFactory::load($jalur)->getSheet(0);

        $this->assertSame('NIP (boleh kosong)', $kertas->getCell('B'.TemplateGuru::BARIS_JUDUL)->getValue());
        $this->assertSame('NAMA', $kertas->getCell('C'.TemplateGuru::BARIS_JUDUL)->getValue());
        $this->assertNull($kertas->getCell('D'.TemplateGuru::BARIS_JUDUL)->getValue());
    }

    public function test_semua_kesalahan_tampil_sekaligus_dengan_nomor_baris(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, 'siswa1');
        $siswa->update(['nomor_induk' => '0051234567']);

        $this->actingAs($this->operator)->post('/operator/staf/impor', [
            'berkas' => $this->berkas([
                ['1', '198701012010011001', 'Budi Santoso'],
                ['2', '198701012010011002', ''],
                ['3', '198701012010011001', 'Budi Kembar'],
                ['4', '0051234567', 'Salah Ketik'],
                ['5', '', 'Sari Honorer'],
            ]),
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->component('Operator/ImporGuru')
            ->where('hasil.kesalahan', [
                ['baris' => 10, 'pesan' => 'kolom NAMA masih kosong'],
                ['baris' => 11, 'pesan' => 'NIP 198701012010011001 sudah ada di baris 9'],
                ['baris' => 12, 'pesan' => 'NIP 0051234567 sudah dipakai akun siswa Pengguna Uji'],
            ])
            ->where('hasil.guru.4.nip', '')
            ->where('hasil.guru.4.salah', false));

        $this->assertSame(0, Pengguna::where('peran', Peran::Guru)->count());
    }

    public function test_simpan_membuat_username_dan_kata_sandi_sendiri(): void
    {
        $this->simpan([
            ['198701012010011001', 'Budi Santoso'],
            ['', 'Sari Honorer'],
        ])->assertRedirect('/operator/staf')->assertSessionHas('berhasil');

        $guru = Pengguna::where('peran', Peran::Guru)->orderBy('nama')->get();
        $budi = $guru->first();

        $this->assertCount(2, $guru);
        $this->assertSame('198701012010011001', $budi->nomor_induk);
        $this->assertNull($guru->last()->nomor_induk);
        $guru->each(fn (Pengguna $satu) => $this->assertMatchesRegularExpression('/^[a-z]{4}[2-9]{5}$/', $satu->identitas));
        $this->assertTrue(Hash::check($budi->kata_sandi_kartu, $budi->kata_sandi));
    }

    // Keputusan sadar pemilik produk 3 Oktober 2026: kata sandi guru disimpan
    // terkunci supaya tabel akun guru bisa dibuka kapan saja.
    public function test_kata_sandi_guru_tersimpan_terkunci_dan_bisa_dipakai_masuk(): void
    {
        $this->simpan([['198701012010011001', 'Budi Santoso']]);

        $budi = Pengguna::where('peran', Peran::Guru)->sole();
        $mentah = DB::table('pengguna')->where('id', $budi->id)->value('kata_sandi_kartu');

        $this->assertNotSame($budi->kata_sandi_kartu, $mentah);

        auth()->logout();

        $this->post('/masuk', ['identitas' => $budi->identitas, 'kata_sandi' => $budi->kata_sandi_kartu])
            ->assertRedirect();

        $this->assertAuthenticatedAs($budi);
    }

    public function test_unggah_ulang_tidak_membuat_guru_kembar(): void
    {
        $this->simpan([['198701012010011001', 'Budi Santoso']]);
        $username = Pengguna::where('peran', Peran::Guru)->sole()->identitas;

        $this->simpan([['198701012010011001', 'Budi Santoso']])
            ->assertRedirect('/operator/staf')
            ->assertSessionHas('pesan', 'Semua guru di berkas itu sudah terdaftar.');

        $this->assertSame($username, Pengguna::where('peran', Peran::Guru)->sole()->identitas);
    }

    public function test_simpan_memeriksa_ulang_kiriman_dari_layar(): void
    {
        $this->simpan([['198701012010011001', '']])
            ->assertRedirect('/operator/staf/impor')
            ->assertSessionHas('pesan');

        $this->assertSame(0, Pengguna::where('peran', Peran::Guru)->count());
    }

    private function simpan(array $baris)
    {
        return $this->actingAs($this->operator)->post('/operator/staf/impor/simpan', [
            'guru' => array_map(fn ($isi, $urut) => [
                'baris' => TemplateGuru::BARIS_MULAI + $urut,
                'nip' => $isi[0], 'nama' => $isi[1],
            ], $baris, array_keys($baris)),
        ]);
    }

    private function berkas(array $baris): UploadedFile
    {
        $lembar = TemplateGuru::buat();
        $kertas = $lembar->getActiveSheet();

        foreach ($baris as $urut => $isi) {
            foreach ($isi as $kolom => $nilai) {
                $kertas->setCellValueExplicit([$kolom + 1, TemplateGuru::BARIS_MULAI + $urut], $nilai, DataType::TYPE_STRING);
            }
        }

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        return new UploadedFile($jalur, 'Guru.xlsx', null, null, true);
    }
}
