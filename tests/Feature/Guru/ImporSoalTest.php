<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Soal;
use App\Support\GambarSoal;
use App\Support\TemplateSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Jalur yang paling banyak dipakai guru. Isian yang salah harus ketahuan di
// layar pratinjau, bukan saat siswa sudah mengerjakan.
class ImporSoalTest extends TestCase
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

    public function test_guru_bisa_mengunduh_template_pilihan_ganda(): void
    {
        $balasan = $this->actingAs($this->guru)->get('/guru/paket/template/pg');

        $balasan->assertOk();
        $balasan->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
    }

    public function test_template_yang_terisi_terbaca_jadi_pratinjau(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Berapa hasil 7 dikali 8?', '54', '56', '63', '48', '', 'B', '', 'Perkalian', 'Pengetahuan'],
            ['2', 'Berapa hasil 9 dikali 9?', '81', '18', '72', '99', '', 'A', '', 'Perkalian', 'Aplikasi'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pg',
                'berkas' => $berkas,
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->component('Guru/PratinjauImpor')
                    ->has('soal', 2)
                    ->has('kesalahan', 0)
                    ->where('soal.0.teks', 'Berapa hasil 7 dikali 8?')
                    ->where('soal.0.kunci', 1)
                    ->where('soal.0.bab', 'Perkalian')
                    ->where('soal.1.kunci', 0)
            );

        $this->assertSame(0, Soal::count(), 'Impor tidak boleh menyimpan sebelum guru menekan simpan.');
    }

    public function test_semua_kesalahan_ditampilkan_sekaligus_dengan_nomor_barisnya(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Berapa hasil 7 dikali 8?', '54', '56', '', '', '', 'E', '', 'Perkalian', ''],
            ['2', '', '81', '18', '', '', '', 'A', '', 'Perkalian', ''],
            ['3', 'Berapa hasil 2 dikali 3?', '6', '5', '', '', '', '', '', 'Perkalian', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pg',
                'berkas' => $berkas,
            ])
            ->assertInertia(function (AssertableInertia $halaman) {
                $kesalahan = collect($halaman->toArray()['props']['kesalahan']);

                $this->assertCount(3, $kesalahan, 'Ketiganya harus muncul sekaligus.');
                $this->assertSame(
                    [TemplateSoal::BARIS_MULAI, TemplateSoal::BARIS_MULAI + 1, TemplateSoal::BARIS_MULAI + 2],
                    $kesalahan->pluck('baris')->all(),
                );
                $this->assertStringContainsString('pilihan E', $kesalahan[0]['pesan']);
                $this->assertStringContainsString('SOAL masih kosong', $kesalahan[1]['pesan']);
                $this->assertStringContainsString('KUNCI', $kesalahan[2]['pesan']);
            });
    }

    public function test_gambar_dicocokkan_lewat_nama_berkas(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Perhatikan grafik berikut.', 'Naik', 'Turun', '', '', '', 'A', 'grafik.png', 'Statistika', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pg',
                'berkas' => $berkas,
                'gambar' => [UploadedFile::fake()->image('grafik.png', 1600, 900)],
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->whereNot('soal.0.gambar', null)
            );
    }

    public function test_gambar_yang_disebut_tetapi_tidak_diunggah_jadi_kesalahan(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Perhatikan grafik berikut.', 'Naik', 'Turun', '', '', '', 'A', 'grafik.png', '', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pg',
                'berkas' => $berkas,
            ])
            ->assertInertia(function (AssertableInertia $halaman) {
                $kesalahan = $halaman->toArray()['props']['kesalahan'];

                $this->assertCount(1, $kesalahan);
                $this->assertStringContainsString('grafik.png', $kesalahan[0]['pesan']);
            });
    }

    // Template esai tanpa kolom SKOR MAKSIMAL sejak 12 Oktober 2026, karena
    // skor esai diberi guru sesudah ujian.
    public function test_template_esai_terbaca_tanpa_kolom_skor(): void
    {
        $berkas = $this->templateTerisi('esai', [
            ['1', 'Jelaskan cara mencari luas segitiga.', '', 'Bangun Datar', 'Penalaran', 'Ani punya kebun.'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'esai',
                'berkas' => $berkas,
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->has('soal', 1)
                    ->where('soal.0.jenis', 'esai')
                    ->where('soal.0.bab', 'Bangun Datar')
                    ->where('soal.0.level', 'penalaran')
                    ->where('soal.0.cerita', 'Ani punya kebun.')
                    ->missing('soal.0.bobot')
            );
    }

    // Berkas esai yang sudah diisi guru dengan template lama, yang masih punya
    // kolom SKOR MAKSIMAL, tetap terbaca dan angkanya diabaikan.
    public function test_template_esai_lama_berkolom_skor_tetap_terbaca(): void
    {
        $berkas = $this->templateTerisi('esai', [
            ['1', 'Jelaskan cara mencari luas segitiga.', '20', '', 'Bangun Datar', 'Penalaran', 'Ani punya kebun.'],
            ['2', 'Jelaskan cara mencari keliling persegi.', '', '', '', '', ''],
        ], kolomSkorLama: true);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'esai',
                'berkas' => $berkas,
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->has('soal', 2)
                    ->where('soal.0.bab', 'Bangun Datar')
                    ->where('soal.0.level', 'penalaran')
                    ->where('soal.0.cerita', 'Ani punya kebun.')
                    ->where('soal.0.nama_gambar', null)
                    ->missing('soal.0.bobot')
                    ->where('soal.1.teks', 'Jelaskan cara mencari keliling persegi.')
            );
    }

    public function test_menyimpan_esai_hasil_impor_bernilai_sepuluh(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'esai',
            'soal' => [[
                'teks' => 'Jelaskan cara mencari luas segitiga.',
                'pilihan' => ['', '', '', '', ''],
                'kunci' => null,
                'bab' => null,
                'level' => null,
                'gambar' => null,
            ]],
        ])->assertSessionHasNoErrors()->assertSessionHas('berhasil');

        $soal = $this->paket->soal()->firstOrFail();

        $this->assertSame('esai', $soal->jenis);
        $this->assertEquals(10, $soal->pivot->bobot);
    }

    public function test_kolom_cerita_terbaca_di_pratinjau(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Siapa tokoh utamanya?', 'Ani', 'Budi', '', '', '', 'A', '', '', '', 'Ani pergi ke pasar.'],
            ['2', 'Berapa hasil 9 dikali 9?', '81', '18', '', '', '', 'A', '', '', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['jenis' => 'pg', 'berkas' => $berkas])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->where('soal.0.cerita', 'Ani pergi ke pasar.')
                    ->where('soal.1.cerita', null)
            );
    }

    public function test_soal_yang_ceritanya_sama_jadi_satu_cerita(): void
    {
        $soal = fn (string $teks, ?string $cerita) => [
            'teks' => $teks,
            'pilihan' => ['Ya', 'Tidak', '', '', ''],
            'kunci' => 0,
            'bobot' => 1,
            'gambar' => null,
            'cerita' => $cerita,
        ];

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [
                $soal('Pertama', 'Ani pergi ke pasar.'),
                $soal('Lepas', null),
                $soal('Kedua', ' Ani pergi ke pasar. '),
                $soal('Lain', 'Tabel penjualan.'),
            ],
        ])->assertSessionHas('berhasil');

        $this->assertSame(2, $this->paket->stimulus()->count());

        $isi = $this->paket->soal()->orderBy('pivot_urutan')->get();
        $cerita = $this->paket->stimulus()->where('teks', 'Ani pergi ke pasar.')->value('id');

        $this->assertSame(['Pertama', 'Kedua', 'Lepas', 'Lain'], $isi->pluck('teks')->all(), 'Soal satu cerita bersebelahan.');
        $this->assertSame([$cerita, $cerita], $isi->take(2)->pluck('stimulus_id')->all());
        $this->assertNull($isi[2]->stimulus_id);
    }

    public function test_menyimpan_pratinjau_memasukkan_semua_soal_ke_paket(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [
                [
                    'teks' => 'Berapa hasil 7 dikali 8?',
                    'pilihan' => ['54', '56', '63', '48', ''],
                    'kunci' => 1,
                    'bab' => 'Perkalian',
                    'level' => 'pengetahuan',
                    'bobot' => 1,
                    'gambar' => null,
                ],
                [
                    'teks' => 'Berapa hasil 9 dikali 9?',
                    'pilihan' => ['81', '18', '', '', ''],
                    'kunci' => 0,
                    'bab' => 'Perkalian',
                    'level' => null,
                    'bobot' => 1,
                    'gambar' => null,
                ],
            ],
        ])->assertSessionHas('berhasil');

        $isi = $this->paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertCount(2, $isi, 'Soal hasil impor langsung masuk paket.');
        $this->assertSame($this->mapel->id, $isi[0]->mapel_id, 'Mata pelajarannya ikut paket.');
        $this->assertSame([1, 2], $isi->pluck('pivot.urutan')->all());
        $this->assertSame('56', $isi[0]->pilihan()->where('benar', true)->value('teks'));
    }

    // Kolom bab hanya 100 huruf. Dulu materi yang lebih panjang membuat
    // seluruh berkas gagal disimpan dengan halaman galat. Bab tidak dipakai
    // layar manapun lagi, jadi cukup dipotong. Audit 12 Oktober 2026.
    public function test_materi_panjang_dipotong_bukan_menggagalkan_impor(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [[
                'teks' => 'Berapa hasil 7 dikali 8?',
                'pilihan' => ['54', '56', '', '', ''],
                'kunci' => 1,
                'bab' => str_repeat('Perkalian bilangan cacah ', 6),
                'gambar' => null,
            ]],
        ])->assertSessionHas('berhasil');

        $this->assertSame(100, mb_strlen($this->paket->soal()->firstOrFail()->bab));
    }

    public function test_menyimpan_ditolak_kalau_masih_ada_yang_salah(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [
                ['teks' => '', 'pilihan' => ['54', '56', '', '', ''], 'kunci' => 1, 'bobot' => 1],
            ],
        ])->assertSessionHasErrors();

        $this->assertSame(0, Soal::count());
    }

    // Nama gambar datang dari layar pratinjau dan bisa disunting siapapun
    // sebelum dikirim. Hanya nama yang dibuat GambarSoal yang diterima, supaya
    // soal tidak bisa menunjuk berkas lain seperti logo sekolah lain atau ../.
    public function test_nama_gambar_yang_bukan_buatan_aplikasi_ditolak(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [[
                'teks' => 'Perhatikan gambar berikut.',
                'pilihan' => ['54', '56', '', '', ''],
                'kunci' => 1,
                'bobot' => 1,
                'gambar' => 'soal/../../../.env',
            ]],
        ])->assertSessionHasErrors();

        $this->assertSame(0, Soal::count());
    }

    // Berkas xlsx adalah zip. Yang besar bisa mengembang berlipat saat dibaca
    // dan menghabiskan memori server di tengah pekan guru menyetor soal.
    public function test_template_yang_terlalu_besar_ditolak_sebelum_dibaca(): void
    {
        $berkas = UploadedFile::fake()->create('soal.xlsx', 3000, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['jenis' => 'pg', 'berkas' => $berkas])
            ->assertSessionHasErrors('berkas');
    }

    public function test_gambar_impor_yang_sisinya_melewati_batas_ditolak(): void
    {
        Storage::fake('public');
        $berkas = UploadedFile::fake()->create('soal.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/unggah', [
            'jenis' => 'pg',
            'berkas' => $berkas,
            'gambar' => [UploadedFile::fake()->image('peta.png', 6000, 10)],
        ])->assertSessionHasErrors('gambar.0');
    }

    public function test_nama_gambar_buatan_aplikasi_tetap_diterima(): void
    {
        Storage::fake('public');
        $nama = GambarSoal::simpan(UploadedFile::fake()->image('peta.png', 1200, 900));

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [[
                'teks' => 'Perhatikan gambar berikut.',
                'pilihan' => ['54', '56', '', '', ''],
                'kunci' => 1,
                'bobot' => 1,
                'gambar' => $nama,
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertSame($nama, Soal::value('gambar'));
    }

    // Hak guru lewat pembuat paket sejak 3 Oktober 2026. Guru lain bermapel
    // sama tidak boleh mengisi paket orang lain.
    public function test_guru_tidak_bisa_mengimpor_ke_paket_buatan_guru_lain(): void
    {
        $paket = $this->buatPaketDraf(['dibuat_oleh' => $this->buatAkun(Peran::Guru, 'sari')->id]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/unggah', [
            'jenis' => 'pg',
            'berkas' => $this->templateTerisi('pg', [['1', 'Soal apa saja.', 'A', 'B', '', '', '', 'A', '', '', '']]),
        ])->assertNotFound();
    }

    // Paket yang sudah diajukan ke panitia tidak boleh kedatangan soal baru
    // lewat pintu belakang impor.
    public function test_impor_ditolak_kalau_paketnya_bukan_draf(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/impor', [
            'jenis' => 'pg',
            'soal' => [[
                'teks' => 'Berapa hasil 7 dikali 8?',
                'pilihan' => ['54', '56', '', '', ''],
                'kunci' => 1,
                'bobot' => 1,
                'gambar' => null,
            ]],
        ])->assertSessionHas('pesan');

        $this->assertCount(0, $paket->soal()->get());
    }

    public function test_template_pilihan_ganda_kompleks_bisa_diunduh(): void
    {
        $this->actingAs($this->guru)->get('/guru/paket/template/pgk')->assertOk();
    }

    public function test_kunci_pgk_ditulis_beberapa_huruf_dipisah_koma(): void
    {
        $berkas = $this->templateTerisi('pgk', [
            ['1', 'Manakah yang termasuk bilangan prima?', '2', '4', '5', '9', '', 'A,C', '', 'Bilangan', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pgk',
                'berkas' => $berkas,
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->where('soal.0.jenis', 'pgk')
                    ->where('soal.0.kunci', [0, 2])
            );
    }

    public function test_kunci_pgk_yang_menunjuk_pilihan_kosong_jadi_kesalahan(): void
    {
        $berkas = $this->templateTerisi('pgk', [
            ['1', 'Manakah yang termasuk bilangan prima?', '2', '4', '', '', '', 'A,C', '', '', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pgk',
                'berkas' => $berkas,
            ])
            ->assertInertia(function (AssertableInertia $halaman) {
                $kesalahan = $halaman->toArray()['props']['kesalahan'];

                $this->assertCount(1, $kesalahan);
                $this->assertStringContainsString('pilihan C', $kesalahan[0]['pesan']);
            });
    }

    public function test_menyimpan_pgk_hasil_impor_menyimpan_semua_kuncinya(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'jenis' => 'pgk',
            'soal' => [[
                'teks' => 'Manakah yang termasuk bilangan prima?',
                'pilihan' => ['2', '4', '5', '9', ''],
                'kunci' => [0, 2],
                'bab' => 'Bilangan',
                'level' => null,
                'bobot' => 2,
                'gambar' => null,
            ]],
        ])->assertSessionHas('berhasil');

        $soal = $this->paket->soal()->with('pilihan')->firstOrFail();

        $this->assertSame('pgk', $soal->jenis);
        $this->assertSame(2, $soal->pilihan->where('benar', true)->count());
    }

    // Guru menulis pangkat dan indeks lewat format sel Excel. Dulu template
    // dibaca dengan setReadDataOnly, yang membuang format itu jadi x2 dan H2O.
    public function test_pangkat_dan_indeks_berformat_di_sel_terbaca(): void
    {
        $soal = new RichText;
        $soal->createText('Massa molekul H');
        $soal->createTextRun('2')->getFont()->setSubscript(true);
        $soal->createText('O adalah');

        $pilihan = new RichText;
        $pilihan->createText('x');
        $pilihan->createTextRun('n+1')->getFont()->setSuperscript(true);

        $berkas = $this->templateTerisi('pg', [
            ['1', $soal, '18', $pilihan, '', '', '', 'A', '', '', '', "Grafik 𝑦 = 𝑥\u{00A0}+ 1"],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'jenis' => 'pg',
                'berkas' => $berkas,
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->where('soal.0.teks', 'Massa molekul H₂O adalah')
                    ->where('soal.0.pilihan.1', 'xⁿ⁺¹')
                    ->where('soal.0.cerita', 'Grafik y = x + 1')
            );
    }

    // kolomSkorLama meniru template esai sebelum 12 Oktober 2026, yang punya
    // kolom SKOR MAKSIMAL di antara SOAL dan GAMBAR.
    private function templateTerisi(string $jenis, array $baris, bool $kolomSkorLama = false): UploadedFile
    {
        $lembar = TemplateSoal::buat($jenis);
        $kertas = $lembar->getActiveSheet();
        $nomor = TemplateSoal::BARIS_MULAI;

        if ($kolomSkorLama) {
            $kertas->insertNewColumnBefore('C');
            $kertas->setCellValue([3, TemplateSoal::BARIS_JUDUL], 'SKOR MAKSIMAL');
        }

        foreach ($baris as $isi) {
            foreach (array_values($isi) as $kolom => $nilai) {
                $nilai instanceof RichText
                    ? $kertas->setCellValue([$kolom + 1, $nomor], $nilai)
                    : $kertas->setCellValueExplicit([$kolom + 1, $nomor], $nilai, DataType::TYPE_STRING);
            }

            $nomor++;
        }

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        return new UploadedFile($jalur, 'Template.xlsx', null, null, true);
    }
}
