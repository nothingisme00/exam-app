<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Soal;
use App\Support\GambarSoal;
use App\Support\TemplateSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls as XlsLama;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;
use ZipArchive;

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

    // Bentuk menurun seperti soal di Word sejak sore 12 Oktober 2026: satu
    // soal satu blok, nomor dan nama bagian sudah tertulis dan dikunci, guru
    // hanya mengetik di kolom ISI. ISI berformat teks, karena sel General
    // membuat 1/2 jadi tanggal dan 50% jadi 0,5.
    public function test_template_berbentuk_menurun_dan_hanya_kolom_isi_yang_bisa_diketik(): void
    {
        $kertas = TemplateSoal::buat('pg')->getActiveSheet();
        $awal = TemplateSoal::barisBlok('pg', 1);

        $this->assertSame(['NO', 'BAGIAN', 'ISI'], $kertas->rangeToArray('A'.TemplateSoal::BARIS_JUDUL.':C'.TemplateSoal::BARIS_JUDUL)[0]);
        $this->assertSame(
            ['CERITA', 'SOAL', 'GAMBAR', 'A', 'B', 'C', 'D', 'E', 'KUNCI'],
            array_column($kertas->rangeToArray('B'.$awal.':B'.($awal + 8)), 0),
        );
        $this->assertEquals(1, $kertas->getCell('A'.$awal)->getValue());
        $this->assertEquals(TemplateSoal::JUMLAH_BLOK, $kertas->getCell('A'.TemplateSoal::barisBlok('pg', TemplateSoal::JUMLAH_BLOK))->getValue());

        $this->assertTrue($kertas->getProtection()->getSheet(), 'Lembar dikunci.');
        $this->assertFalse($kertas->getProtection()->getObjects(), 'Gambar tetap boleh ditempel.');
        $this->assertSame(Protection::PROTECTION_UNPROTECTED, $kertas->getStyle('C'.($awal + 1))->getProtection()->getLocked());
        $this->assertNotSame(Protection::PROTECTION_UNPROTECTED, $kertas->getStyle('B'.($awal + 1))->getProtection()->getLocked());
        $this->assertNotSame(
            Protection::PROTECTION_UNPROTECTED,
            $kertas->getStyle('C'.(TemplateSoal::BARIS_CONTOH + 1))->getProtection()->getLocked(),
            'Blok contoh ikut terkunci.',
        );
        $this->assertSame(NumberFormat::FORMAT_TEXT, $kertas->getStyle('C'.($awal + 3))->getNumberFormat()->getFormatCode());

        // Tanpa SKOR MAKSIMAL sejak 12 Oktober 2026. Skor esai diberi guru
        // sesudah ujian dan tiap esai bernilai 10.
        $esai = TemplateSoal::buat('esai')->getActiveSheet();
        $awalEsai = TemplateSoal::barisBlok('esai', 1);

        $this->assertSame(
            ['CERITA', 'SOAL', 'GAMBAR', 'CERITA'],
            array_column($esai->rangeToArray('B'.$awalEsai.':B'.($awalEsai + 3)), 0),
            'Blok esai tiga baris, lalu blok soal berikutnya.',
        );
    }

    public function test_template_yang_terisi_terbaca_jadi_pratinjau(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Berapa hasil 7 dikali 8?', '54', '56', '63', '48', '', 'B'],
            ['2', 'Berapa hasil 9 dikali 9?', '81', '18', '72', '99', '', 'A'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->component('Guru/PratinjauImpor')
                    ->has('soal', 2)
                    ->has('kesalahan', 0)
                    ->where('soal.0.teks', 'Berapa hasil 7 dikali 8?')
                    ->where('soal.0.kunci', 1)
                    // Bobot PG dihitung saat paket dikunci, bukan ditulis guru.
                    ->missing('soal.0.bobot')
                    ->where('soal.1.kunci', 0)
            );

        $this->assertSame(0, Soal::count(), 'Impor tidak boleh menyimpan sebelum guru menekan simpan.');
    }

    // Bentuk menurun seperti menulis soal di Word, sejak sore 12 Oktober 2026.
    // Satu soal satu blok baris, dan blok yang ISI-nya kosong dilewati.
    public function test_soal_berbentuk_menurun_terbaca(): void
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Soal Pilihan Ganda');
        $kertas->fromArray([
            ['NO', 'BAGIAN', 'ISI'],
            ['1', 'CERITA', ''],
            ['', 'SOAL', 'Berapa hasil 7 dikali 8?'],
            ['', 'GAMBAR', ''],
            ['', 'A', '54'],
            ['', 'B', '56'],
            ['', 'C', '63'],
            ['', 'D', ''],
            ['', 'E', ''],
            ['', 'KUNCI', 'B'],
            ['2', 'CERITA', ''],
            ['', 'SOAL', ''],
            ['', 'GAMBAR', ''],
            ['', 'A', ''],
            ['', 'B', ''],
            ['', 'KUNCI', ''],
        ], null, 'A7');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertSessionHasNoErrors()
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.jenis', 'pg')
                    ->has('soal', 1)
                    ->has('kesalahan', 0)
                    ->where('soal.0.baris', 9)
                    ->where('soal.0.teks', 'Berapa hasil 7 dikali 8?')
                    ->where('soal.0.pilihan', ['54', '56', '63', '', ''])
                    ->where('soal.0.kunci', 1)
            );
    }

    // Dulu guru memilih jenis soal sebelum mengunggah, dan berkas PG biasa yang
    // dibaca sebagai PG kompleks tersimpan diam diam sebagai PG kompleks.
    // Sekarang jenisnya dibaca dari berkas, apapun yang dikirim layar.
    public function test_jenis_soal_dibaca_dari_berkasnya(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Ibu kota Jawa Barat adalah', 'Bandung', 'Bogor', '', '', '', 'A'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['jenis' => 'pgk', 'berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.jenis', 'pg')
                    ->where('soal.0.kunci', 0)
            );
    }

    public function test_berkas_yang_bukan_template_soal_ditolak(): void
    {
        $lembar = new Spreadsheet;
        $lembar->getActiveSheet()->fromArray([['NO', 'NISN', 'NAMA'], ['1', '0051234567', 'Siti Rahma']]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertSessionHasErrors('berkas');
    }

    // PhpSpreadsheet 5.12 menggambar WMF dan EMF lewat pustaka phpoffice/wmf
    // saat berkas dibuka, sebelum GambarSoal::simpanIsi memeriksa sisinya, dan
    // hasilnya tetap tidak bisa disimpan. Jadi berkasnya ditolak sebelum
    // dibuka. Gambar pratinjau Excel di docProps tidak pernah dibaca, jadi
    // dibiarkan. Audit 27 November 2026.
    public function test_berkas_berisi_gambar_wmf_atau_emf_ditolak_sebelum_dibuka(): void
    {
        // Kepala EMF terkecil yang dikenali pustakanya: catatan EMR_HEADER
        // sepanjang 88 byte dengan tanda " EMF" di byte ke 40.
        $emf = pack('V2', 1, 88).str_repeat("\0", 32).pack('V', 0x464D4520).str_repeat("\0", 44);
        $berkas = fn (string $nama) => tap(
            $this->templateTerisi('pg', [['1', 'Soal apa saja.', 'A', 'B', '', '', '', 'A']]),
            function (UploadedFile $berkas) use ($nama, $emf) {
                $zip = new ZipArchive;
                $zip->open($berkas->getRealPath());
                $zip->addFromString($nama, $emf);
                $zip->close();
            },
        );

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas('docProps/thumbnail.emf')]])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('Guru/PratinjauImpor')->has('soal', 1));

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas('xl/media/image1.emf')]])
            ->assertSessionHasErrors([
                'berkas' => 'Berkas Template.xlsx berisi gambar yang tidak bisa dibaca. Simpan gambarnya sebagai JPG atau PNG, tempel lagi, lalu unggah.',
            ]);
    }

    // Tiga template terpisah, jadi guru yang sudah mengisi PG dan esai di
    // rumah mengunggah keduanya sekaligus. Soalnya jadi satu daftar periksa,
    // tiap soal membawa jenis dan nama berkasnya sendiri.
    public function test_berkas_pg_dan_esai_sekaligus_jadi_satu_daftar(): void
    {
        $pg = $this->simpanBerkas($this->templateLembar('pg', [
            ['1', 'Berapa hasil 7 dikali 8?', '54', '56', '', '', '', 'B'],
        ]), 'soal-pg.xlsx');
        $esai = $this->simpanBerkas($this->templateLembar('esai', [
            ['1', 'Jelaskan cara mencari luas segitiga.'],
        ]), 'soal-esai.xlsx');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$pg, $esai]])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/PratinjauImpor')
                ->where('namaBerkas', 'soal-pg.xlsx, soal-esai.xlsx')
                ->has('soal', 2)
                ->where('soal.0.jenis', 'pg')
                ->where('soal.0.berkas', 'soal-pg.xlsx')
                ->where('soal.1.jenis', 'esai')
                ->where('soal.1.berkas', 'soal-esai.xlsx'));

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', [
            'soal' => [
                ['jenis' => 'pg', 'teks' => 'Berapa hasil 7 dikali 8?', 'pilihan' => ['54', '56', '', '', ''], 'kunci' => 1],
                ['jenis' => 'esai', 'teks' => 'Jelaskan cara mencari luas segitiga.'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['pg', 'esai'], $this->paket->soal()->orderBy('paket_soal.urutan')->pluck('jenis')->all());
    }

    public function test_berkas_tunggal_tidak_membawa_nama_berkas_di_tiap_soal(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$this->templateTerisi('pg', [['1', 'Soal apa saja.', 'A', 'B', '', '', '', 'A']])],
            ])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('soal.0.berkas', null));
    }

    public function test_paling_banyak_tiga_berkas_sekali_unggah(): void
    {
        $berkas = fn () => $this->templateTerisi('pg', [['1', 'Soal apa saja.', 'A', 'B', '', '', '', 'A']]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas(), $berkas(), $berkas(), $berkas()]])
            ->assertSessionHasErrors(['berkas' => 'Paling banyak 3 berkas sekali unggah.']);
    }

    // Semua berkas yang salah disebut sekaligus, supaya guru tidak bolak balik
    // mengunggah untuk menemukan yang berikutnya.
    public function test_berkas_yang_bukan_template_disebut_namanya(): void
    {
        $siswa = new Spreadsheet;
        $siswa->getActiveSheet()->fromArray([['NO', 'NISN', 'NAMA'], ['1', '0051234567', 'Siti Rahma']]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [
                $this->simpanBerkas($this->templateLembar('pg', [['1', 'Soal apa saja.', 'A', 'B', '', '', '', 'A']]), 'soal.xlsx'),
                $this->simpanBerkas($siswa, 'siswa.xlsx'),
            ]])
            ->assertSessionHasErrors(['berkas' => 'Berkas siswa.xlsx bukan template soal. Unduh template dari halaman ini lalu isi lagi.']);

        $this->assertSame(0, Soal::count());
    }

    // Layar periksa bisa mengirim apa saja, termasuk jenis yang tidak ada.
    public function test_jenis_soal_dari_layar_periksa_diperiksa(): void
    {
        $this->simpanImpor('tka', [['teks' => 'Soal apa saja.', 'pilihan' => ['A', 'B'], 'kunci' => 0]])
            ->assertSessionHasErrors('soal.0.jenis');

        $this->assertSame(0, Soal::count());
    }

    // Berkas yang diunduh sebelum 12 Oktober 2026 masih punya MATERI dan
    // LEVEL di antara GAMBAR dan CERITA. Guru yang sudah mengisinya di rumah
    // tidak boleh dipaksa mengetik ulang.
    // Berkas esai yang diisi sebelum SKOR MAKSIMAL dibuang tetap terbaca
    // sebagai esai walaupun nama lembarnya sudah diganti guru, dan angkanya
    // diabaikan karena tiap esai bernilai 10.
    public function test_berkas_esai_lama_dengan_skor_maksimal_tetap_terbaca(): void
    {
        $lembar = new Spreadsheet;
        $lembar->getActiveSheet()->setTitle('Lembar1')->fromArray([
            ['NO', 'SOAL', 'SKOR MAKSIMAL', 'GAMBAR (boleh kosong)', 'MATERI (boleh kosong)', 'LEVEL (boleh kosong)', 'CERITA (boleh kosong)'],
            ['1', 'Jelaskan tiga dampak letak geografis Indonesia terhadap iklimnya.', '10', '', '', '', ''],
            ['1', 'Jelaskan cara mencari luas segitiga.', '20', '', 'Bangun Datar', 'Penalaran', 'Ani punya kebun.'],
        ], null, 'A7');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.jenis', 'esai')
                    ->has('kesalahan', 0)
                    ->has('soal', 1)
                    ->where('soal.0.teks', 'Jelaskan cara mencari luas segitiga.')
                    ->where('soal.0.cerita', 'Ani punya kebun.')
                    ->missing('soal.0.bobot')
            );
    }

    public function test_berkas_lama_dengan_kolom_materi_dan_level_tetap_terbaca(): void
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Soal Pilihan Ganda Kompleks');
        $kertas->setCellValue('A1', 'TEMPLATE SOAL PILIHAN GANDA KOMPLEKS');
        $kertas->fromArray([
            ['NO', 'SOAL', 'PILIHAN A', 'PILIHAN B', 'PILIHAN C', 'PILIHAN D', 'PILIHAN E',
                'KUNCI', 'GAMBAR (boleh kosong)', 'MATERI (boleh kosong)', 'LEVEL (boleh kosong)', 'CERITA (boleh kosong)'],
            ['1', 'Manakah yang termasuk pulau besar di Indonesia?', 'Sumatera', 'Bali', 'Kalimantan',
                'Madura', '', 'A,C', '', 'Geografi Indonesia', 'Aplikasi', ''],
            ['1', 'Siapa tokoh utamanya?', 'Ani', 'Budi', 'Cici', '', '', 'A,B', '', 'Membaca', 'Penalaran', 'Ani pergi ke pasar.'],
        ], null, 'A7');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('soal', 1)
                    ->has('kesalahan', 0)
                    ->where('soal.0.kunci', [0, 1])
                    ->where('soal.0.cerita', 'Ani pergi ke pasar.')
            );
    }

    // Guru yang menimpa baris contoh dengan soal pertamanya dulu kehilangan
    // soal itu tanpa tanda, karena baris contoh tidak pernah dibaca.
    public function test_baris_contoh_yang_ditimpa_ikut_terbaca(): void
    {
        $lembar = $this->lembarMendatar('pg', []);
        $lembar->getActiveSheet()->fromArray(
            ['1', 'Ibu kota Jawa Barat adalah', 'Bandung', 'Bogor', '', '', '', 'A'],
            null,
            'A8',
        );

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('soal', 1)
                    ->where('soal.0.baris', 8)
                    ->where('soal.0.teks', 'Ibu kota Jawa Barat adalah')
            );
    }

    // Kolom dulu dibaca menurut letaknya, jadi satu baris tambahan di atas
    // membuat baris contoh ikut terbaca sebagai soal.
    public function test_baris_yang_disisipkan_di_atas_tidak_menggeser_bacaan(): void
    {
        $lembar = $this->lembarMendatar('pg', [['1', 'Berapa hasil 7 dikali 8?', '54', '56', '', '', '', 'E']]);
        $kertas = $lembar->getActiveSheet();
        $kertas->insertNewRowBefore(1);
        $kertas->setCellValue('A1', 'Soal UTS Matematika kelas X, Pak Budi');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('soal', 1)
                    ->where('kesalahan.0.baris', 10)
            );
    }

    public function test_semua_kesalahan_ditampilkan_sekaligus_dengan_nomor_barisnya(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Berapa hasil 7 dikali 8?', '54', '56', '', '', '', 'E'],
            ['2', '', '81', '18', '', '', '', 'A'],
            ['3', 'Berapa hasil 2 dikali 3?', '6', '5', '', '', '', ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
            ])
            ->assertInertia(function (AssertableInertia $halaman) {
                $kesalahan = collect($halaman->toArray()['props']['kesalahan']);

                $this->assertCount(3, $kesalahan, 'Ketiganya harus muncul sekaligus.');
                $this->assertSame(
                    [$this->barisSoal(1), $this->barisSoal(2), $this->barisSoal(3)],
                    $kesalahan->pluck('baris')->all(),
                );
                $this->assertStringContainsString('pilihan E', $kesalahan[0]['pesan']);
                $this->assertStringContainsString('SOAL masih kosong', $kesalahan[1]['pesan']);
                $this->assertStringContainsString('KUNCI', $kesalahan[2]['pesan']);
            });
    }

    // Cara lama menulis nama gambar di GAMBAR lalu mengunggahnya terpisah
    // dihapus 12 Oktober 2026. Berkas yang terlanjur diisi begitu disuruh
    // menempel gambarnya, dan pesannya ikut menahan Simpan karena tidak bisa
    // dibetulkan di layar periksa.
    public function test_nama_gambar_di_kolom_gambar_disuruh_ditempel(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Perhatikan grafik berikut.', 'Naik', 'Turun', '', '', '', 'A', 'grafik.png'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
            ])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->has('kesalahan', 1)
                ->where('kesalahan.0.pesan', 'GAMBAR berisi nama grafik.png. Tempel gambarnya langsung di Excel')
                ->where('soal.0.pesan_berkas', ['GAMBAR berisi nama grafik.png. Tempel gambarnya langsung di Excel'])
                ->where('soal.0.gambar', null)
                ->missing('soal.0.nama_gambar'));
    }

    // Template esai tanpa SKOR MAKSIMAL sejak 12 Oktober 2026, jadi esai
    // dikenali dari nama lembarnya, sama seperti PG kompleks.
    // Tipe soal dari operator, 22 November 2026. Berkas tipe terlarang
    // ditolak saat dibaca, kiriman periksa yang dipalsukan ditolak saat
    // disimpan.
    public function test_berkas_dan_kiriman_tipe_soal_terlarang_ditolak(): void
    {
        $this->paket->update(['jenis_soal_boleh' => ['pg']]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$this->templateTerisi('esai', [['1', 'Jelaskan cara mencari luas segitiga.']])],
            ])
            ->assertSessionHasErrors(['berkas' => 'Berkas Template.xlsx berisi Esai. Ketentuan UAS tanpa Esai.']);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/impor', ['soal' => [['jenis' => 'esai', 'teks' => 'Jelaskan.']]])
            ->assertRedirect('/guru/paket/'.$this->paket->id)
            ->assertSessionHas('pesan', 'Ketentuan UAS tanpa Esai. Tidak ada soal yang masuk.');

        $this->assertSame(0, $this->paket->soal()->count());
    }

    public function test_template_esai_terbaca_tanpa_skor(): void
    {
        $berkas = $this->templateTerisi('esai', [
            ['1', 'Jelaskan cara mencari luas segitiga.'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.jenis', 'esai')
                    ->has('kesalahan', 0)
                    ->has('soal', 1)
                    ->missing('soal.0.bobot')
            );
    }

    public function test_kolom_cerita_terbaca_di_pratinjau(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Siapa tokoh utamanya?', 'Ani', 'Budi', '', '', '', 'A', 'CERITA' => 'Ani pergi ke pasar.'],
            ['2', 'Berapa hasil 9 dikali 9?', '81', '18', '', '', '', 'A'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->where('soal.0.cerita', 'Ani pergi ke pasar.')
                    ->where('soal.1.cerita', null)
            );
    }

    // Cerita yang disalin ke tiap baris sering berselisih spasi, dan selisih
    // itu memecahnya jadi dua cerita tanpa guru sadar.
    public function test_cerita_yang_berselisih_spasi_terbaca_sama(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Siapa tokoh utamanya?', 'Ani', 'Budi', '', '', '', 'A', 'CERITA' => "Ani pergi  ke pasar.\r\nIa membeli apel. "],
            ['2', 'Apa yang dibeli?', 'Apel', 'Jeruk', '', '', '', 'A', 'CERITA' => "Ani pergi ke pasar. \n Ia  membeli apel."],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.cerita', "Ani pergi ke pasar.\nIa membeli apel.")
                    ->where('soal.1.cerita', "Ani pergi ke pasar.\nIa membeli apel.")
            );
    }

    // Di bentuk menurun cerita panjang yang disalin ke tiap soal memakan banyak
    // tempat, jadi soal berikutnya cukup ditulis SAMA.
    public function test_cerita_sama_memakai_cerita_soal_sebelumnya(): void
    {
        $berkas = $this->templateTerisi('pg', [
            ['1', 'Siapa tokoh utamanya?', 'Ani', 'Budi', '', '', '', 'A', 'CERITA' => 'Ani pergi ke pasar.'],
            ['2', 'Apa yang dibeli Ani?', 'Apel', 'Jeruk', '', '', '', 'A', 'CERITA' => 'sama'],
            ['3', 'Berapa hasil 9 dikali 9?', '81', '18', '', '', '', 'A'],
            ['4', 'Siapa penulisnya?', 'Ani', 'Budi', '', '', '', 'A', 'CERITA' => 'SAMA'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.cerita', 'Ani pergi ke pasar.')
                    ->where('soal.1.cerita', 'Ani pergi ke pasar.')
                    ->where('soal.2.cerita', null)
                    ->where('soal.3.cerita', null)
                    ->where('soal.3.pesan_berkas', ['CERITA ditulis SAMA tetapi soal sebelumnya tidak punya cerita'])
                    ->has('kesalahan', 1)
                    ->where('kesalahan.0.baris', $this->barisSoal(4))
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

        $this->simpanImpor('pg', [
            $soal('Pertama', 'Ani pergi ke pasar.'),
            $soal('Lepas', null),
            $soal('Kedua', ' Ani pergi ke pasar. '),
            $soal('Lain', 'Tabel penjualan.'),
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
        $this->simpanImpor('pg', [
            [
                'teks' => 'Berapa hasil 7 dikali 8?',
                'pilihan' => ['54', '56', '63', '48', ''],
                'kunci' => 1,
                'gambar' => null,
            ],
            [
                'teks' => 'Berapa hasil 9 dikali 9?',
                'pilihan' => ['81', '18', '', '', ''],
                'kunci' => 0,
                'gambar' => null,
            ],
        ])->assertSessionHas('berhasil');

        $isi = $this->paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertCount(2, $isi, 'Soal hasil impor langsung masuk paket.');
        $this->assertSame($this->mapel->id, $isi[0]->mapel_id, 'Mata pelajarannya ikut paket.');
        $this->assertSame([1, 2], $isi->pluck('pivot.urutan')->all());
        $this->assertSame('56', $isi[0]->pilihan()->where('benar', true)->value('teks'));
    }

    // Layar periksa bisa mengirim apa saja. Bobot PG dihitung saat mengunci,
    // dan bab, level, serta tingkat sudah tidak ditanyakan sejak 21 September.
    public function test_menyimpan_hanya_memakai_isian_yang_memang_ditanyakan(): void
    {
        $this->simpanImpor('pg', [[
            'teks' => 'Berapa hasil 7 dikali 8?',
            'pilihan' => ['54', '56', '', '', ''],
            'kunci' => 1,
            'bobot' => 50,
            'bab' => 'Perkalian',
            'level' => 'pengetahuan',
            'tingkat' => 12,
            'gambar' => null,
        ]])->assertSessionHas('berhasil');

        $soal = Soal::firstOrFail();

        $this->assertSame(1, $soal->bobot);
        $this->assertNull($soal->bab);
        $this->assertNull($soal->level);
        $this->assertNull($soal->tingkat);
    }

    // Layar periksa tidak lagi mengirim skor esai sejak 12 Oktober 2026.
    // Tiap esai bernilai 10, dan skor yang masih ikut terkirim diabaikan.
    public function test_menyimpan_esai_hasil_impor_bernilai_sepuluh(): void
    {
        $this->simpanImpor('esai', [
            ['teks' => 'Jelaskan cara mencari luas segitiga.', 'gambar' => null],
            ['teks' => 'Jelaskan cara mencari keliling lingkaran.', 'bobot' => 25, 'gambar' => null],
        ])->assertSessionHasNoErrors()->assertSessionHas('berhasil');

        $this->assertSame(['10.00', '10.00'], $this->paket->soal()->orderBy('paket_soal.urutan')->get()->pluck('pivot.bobot')->all());
    }

    public function test_menyimpan_ditolak_kalau_masih_ada_yang_salah(): void
    {
        $this->simpanImpor('pg', [
            ['teks' => '', 'pilihan' => ['54', '56', '', '', ''], 'kunci' => 1, 'bobot' => 1],
        ])->assertSessionHasErrors();

        $this->assertSame(0, Soal::count());
    }

    // Nama gambar datang dari layar pratinjau dan bisa disunting siapapun
    // sebelum dikirim. Hanya nama yang dibuat GambarSoal yang diterima, supaya
    // soal tidak bisa menunjuk berkas lain seperti logo sekolah lain atau ../.
    public function test_nama_gambar_yang_bukan_buatan_aplikasi_ditolak(): void
    {
        $this->simpanImpor('pg', [[
            'teks' => 'Perhatikan gambar berikut.',
            'pilihan' => ['54', '56', '', '', ''],
            'kunci' => 1,
            'bobot' => 1,
            'gambar' => 'soal/../../../.env',
        ]])->assertSessionHasErrors();

        $this->assertSame(0, Soal::count());
    }

    // Berkas xlsx adalah zip. Yang besar bisa mengembang berlipat saat dibaca
    // dan menghabiskan memori server di tengah pekan guru menyetor soal.
    // Batasnya 10 MB sejak gambar boleh ditempel langsung di Excel, 12 Oktober
    // 2026. Dulu 2 MB karena gambar selalu diunggah terpisah.
    public function test_template_yang_terlalu_besar_ditolak_sebelum_dibaca(): void
    {
        $berkas = UploadedFile::fake()->create('soal.xlsx', 11000, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertSessionHasErrors(['berkas.0' => 'Ada berkas yang lebih dari 10 MB. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.']);
    }

    // Pembaca xls membuka gambar di dalamnya lewat GD sebelum batas sisi
    // gambar diperiksa. Template yang diunduh selalu xlsx, jadi xls ditolak,
    // termasuk berkas xls yang namanya diganti jadi xlsx.
    public function test_berkas_xls_ditolak(): void
    {
        $lembar = $this->templateLembar('pg', [['1', 'Ibu kota Indonesia?', 'Jakarta', 'Bandung', '', '', '', 'A']]);

        foreach (['soal.xls', 'soal.xlsx'] as $nama) {
            $jalur = tempnam(sys_get_temp_dir(), 'uji');
            (new XlsLama($lembar))->save($jalur);

            $this->actingAs($this->guru)
                ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [new UploadedFile($jalur, $nama, null, null, true)]])
                ->assertSessionHasErrors(['berkas.0' => 'Ada berkas yang bukan Excel. Pakai berkas berakhiran xlsx.']);
        }
    }

    public function test_gambar_yang_ditempel_di_excel_jadi_gambar_soal(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Perhatikan grafik berikut.', 'Naik', 'Turun', '', '', '', 'A'],
        ]);
        $this->tempelGambar($lembar, 1, 'GAMBAR', 1600);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(function (AssertableInertia $halaman) {
                $soal = $halaman->toArray()['props']['soal'][0];

                $this->assertSame([], $halaman->toArray()['props']['kesalahan']);
                $this->assertTrue(GambarSoal::sah($soal['gambar']), 'Tersimpan lewat GambarSoal, jadi sudah WebP.');
                $this->assertNull($soal['gambar_cerita']);
            });
    }

    // Sel "Place in Cell" terbaca sebagai objek gambar. Dulu objek itu diubah
    // paksa jadi teks dan guru mendapat halaman galat.
    public function test_gambar_place_in_cell_jadi_gambar_soal(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Perhatikan grafik berikut.', 'Naik', 'Turun', '', '', '', 'A'],
        ]);
        $this->tempelGambar($lembar, 1, 'GAMBAR', dalamSel: true);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(function (AssertableInertia $halaman) {
                $this->assertSame([], $halaman->toArray()['props']['kesalahan']);
                $this->assertTrue(GambarSoal::sah($halaman->toArray()['props']['soal'][0]['gambar']));
            });
    }

    public function test_gambar_di_cerita_jadi_gambar_cerita_dan_ikut_soal_sama(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Kapan penjualan paling tinggi?', 'Senin', 'Selasa', '', '', '', 'A', 'CERITA' => 'Perhatikan grafik penjualan berikut.'],
            ['2', 'Kapan penjualan paling rendah?', 'Senin', 'Selasa', '', '', '', 'B', 'CERITA' => 'SAMA'],
        ]);
        $this->tempelGambar($lembar, 1, 'CERITA');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(function (AssertableInertia $halaman) {
                [$satu, $dua] = $halaman->toArray()['props']['soal'];

                $this->assertTrue(GambarSoal::sah($satu['gambar_cerita']));
                $this->assertSame($satu['gambar_cerita'], $dua['gambar_cerita']);
                $this->assertNull($satu['gambar'], 'Gambar cerita bukan gambar soal.');
            });
    }

    public function test_dua_gambar_di_satu_soal_jadi_kesalahan(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Perhatikan grafik berikut.', 'Naik', 'Turun', '', '', '', 'A'],
        ]);
        // Gambar di baris A jadi gambar pilihan sejak 19 November 2026, jadi
        // gambar keduanya di baris SOAL.
        $this->tempelGambar($lembar, 1, 'GAMBAR');
        $this->tempelGambar($lembar, 1, 'SOAL', 500);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.pesan_berkas', ['ada lebih dari satu gambar di soal ini, sisakan satu'])
                    ->where('kesalahan.0.baris', $this->barisSoal(1))
            );
    }

    // Gambar di pilihan jawaban, keputusan pemilik produk 19 November 2026.
    // Pilihan yang hanya bergambar tetap terhitung terisi dan boleh jadi kunci.
    public function test_gambar_di_baris_pilihan_jadi_gambar_pilihan(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Bangun mana yang segitiga?', 'Lingkaran', '', '', '', '', 'B'],
        ]);
        $this->tempelGambar($lembar, 1, 'A');
        $this->tempelGambar($lembar, 1, 'B', 500);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(function (AssertableInertia $halaman) {
                $soal = $halaman->toArray()['props']['soal'][0];

                $this->assertSame([], $halaman->toArray()['props']['kesalahan']);
                $this->assertNull($soal['gambar'], 'Gambar pilihan bukan gambar soal.');
                $this->assertTrue(GambarSoal::sah($soal['gambar_pilihan'][0]));
                $this->assertTrue(GambarSoal::sah($soal['gambar_pilihan'][1]));
                $this->assertSame([null, null, null], array_slice($soal['gambar_pilihan'], 2));
                $this->assertSame(1, $soal['kunci']);
            });
    }

    public function test_dua_gambar_di_satu_pilihan_jadi_kesalahan(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Bangun mana yang segitiga?', 'Lingkaran', 'Segitiga', '', '', '', 'B'],
        ]);
        $this->tempelGambar($lembar, 1, 'B');
        $this->tempelGambar($lembar, 1, 'B', 500);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.pesan_berkas', ['ada lebih dari satu gambar di pilihan B, sisakan satu'])
            );
    }

    public function test_menyimpan_gambar_pilihan_ke_pilihannya(): void
    {
        $nama = GambarSoal::simpan(UploadedFile::fake()->image('segitiga.png', 300, 300));
        $soal = fn (array $gambar) => [
            'teks' => 'Bangun mana yang segitiga?',
            'pilihan' => ['Lingkaran', '', '', '', ''],
            'gambar_pilihan' => $gambar,
            'kunci' => 1,
            'gambar' => null,
        ];

        $this->simpanImpor('pg', [$soal([null, $nama, null, null, null])])->assertSessionHas('berhasil');

        $pilihan = Soal::firstOrFail()->pilihan()->orderBy('urutan')->get();
        $this->assertSame(['Lingkaran', ''], $pilihan->pluck('teks')->all());
        $this->assertSame([null, $nama], $pilihan->pluck('gambar')->all());
        $this->assertTrue((bool) $pilihan[1]->benar);

        // Nama yang bukan buatan aplikasi ditolak.
        $this->simpanImpor('pg', [$soal([null, 'soal/../../../.env', null, null, null])])->assertSessionHasErrors();
    }

    // Cerita wajib bertulisan, sama dengan formulir tulis soal.
    public function test_gambar_di_cerita_tanpa_tulisan_cerita_jadi_kesalahan(): void
    {
        $lembar = $this->templateLembar('pg', [
            ['1', 'Kapan penjualan paling tinggi?', 'Senin', 'Selasa', '', '', '', 'A'],
        ]);
        $this->tempelGambar($lembar, 1, 'CERITA');

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$this->simpanBerkas($lembar)]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.gambar_cerita', null)
                    ->where('soal.0.pesan_berkas', ['gambar di CERITA butuh tulisan ceritanya, misalnya Perhatikan grafik berikut'])
            );
    }

    public function test_menyimpan_gambar_cerita_ke_ceritanya(): void
    {
        $nama = GambarSoal::simpan(UploadedFile::fake()->image('grafik.png', 600, 400));
        $soal = fn (string $teks, ?string $gambarCerita) => [
            'teks' => $teks,
            'pilihan' => ['Senin', 'Selasa', '', '', ''],
            'kunci' => 0,
            'gambar' => null,
            'cerita' => 'Perhatikan grafik penjualan berikut.',
            'gambar_cerita' => $gambarCerita,
        ];

        $this->simpanImpor('pg', [$soal('Paling tinggi?', $nama), $soal('Paling rendah?', $nama)])->assertSessionHas('berhasil');

        $this->assertSame([$nama], $this->paket->stimulus()->pluck('gambar')->all());

        $this->simpanImpor('pg', [$soal('Paling tinggi?', 'soal/../../../.env')])->assertSessionHasErrors();
    }

    public function test_nama_gambar_buatan_aplikasi_tetap_diterima(): void
    {
        Storage::fake('public');
        $nama = GambarSoal::simpan(UploadedFile::fake()->image('peta.png', 1200, 900));

        $this->simpanImpor('pg', [[
            'teks' => 'Perhatikan gambar berikut.',
            'pilihan' => ['54', '56', '', '', ''],
            'kunci' => 1,
            'bobot' => 1,
            'gambar' => $nama,
        ]])->assertSessionHasNoErrors();

        $this->assertSame($nama, Soal::value('gambar'));
    }

    // Hak guru lewat pembuat paket sejak 3 Oktober 2026. Guru lain bermapel
    // sama tidak boleh mengisi paket orang lain.
    public function test_guru_tidak_bisa_mengimpor_ke_paket_buatan_guru_lain(): void
    {
        $paket = $this->buatPaketDraf(['dibuat_oleh' => $this->buatAkun(Peran::Guru, 'sari')->id]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/unggah', [
            'berkas' => [$this->templateTerisi('pg', [['1', 'Soal apa saja.', 'A', 'B', '', '', '', 'A']])],
        ])->assertNotFound();
    }

    // Paket yang sudah diajukan ke panitia tidak boleh kedatangan soal baru
    // lewat pintu belakang impor.
    public function test_impor_ditolak_kalau_paketnya_bukan_draf(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->simpanImpor('pg', [[
            'teks' => 'Berapa hasil 7 dikali 8?',
            'pilihan' => ['54', '56', '', '', ''],
            'kunci' => 1,
            'bobot' => 1,
            'gambar' => null,
        ]], $paket)->assertSessionHas('pesan');

        $this->assertCount(0, $paket->soal()->get());
    }

    public function test_template_pilihan_ganda_kompleks_bisa_diunduh(): void
    {
        $this->actingAs($this->guru)->get('/guru/paket/template/pgk')->assertOk();
    }

    public function test_kunci_pgk_ditulis_beberapa_huruf_dipisah_koma(): void
    {
        $berkas = $this->templateTerisi('pgk', [
            ['1', 'Manakah yang termasuk bilangan prima?', '2', '4', '5', '9', '', 'A,C'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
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
            ['1', 'Manakah yang termasuk bilangan prima?', '2', '4', '', '', '', 'A,C'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
            ])
            ->assertInertia(function (AssertableInertia $halaman) {
                $kesalahan = $halaman->toArray()['props']['kesalahan'];

                $this->assertCount(1, $kesalahan);
                $this->assertStringContainsString('pilihan C', $kesalahan[0]['pesan']);
            });
    }

    public function test_kunci_pgk_boleh_dipisah_spasi_atau_titik_koma(): void
    {
        $berkas = $this->templateTerisi('pgk', [
            ['1', 'Manakah yang termasuk bilangan prima?', '2', '4', '5', '9', '', 'a c'],
            ['2', 'Manakah yang lebih dari 3?', '2', '4', '5', '9', '', 'B; C; D.'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->where('soal.0.kunci', [0, 2])
                    ->where('soal.1.kunci', [1, 2, 3])
            );
    }

    // Dulu kunci A,C dengan pilihan C kosong terbaca A saja. Layar periksa
    // menghitung ulang, melihat A sah, dan soalnya tersimpan dengan satu kunci
    // tanpa peringatan.
    public function test_kunci_pgk_yang_sebagian_salah_dikosongkan_seluruhnya(): void
    {
        $berkas = $this->templateTerisi('pgk', [
            ['1', 'Manakah yang termasuk bilangan prima?', '2', '4', '', '', '', 'A,C'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->where('soal.0.kunci', [])
                    ->where('soal.0.pesan_kunci', 'kunci jawabannya C tetapi pilihan C kosong')
            );
    }

    public function test_menyimpan_pgk_hasil_impor_menyimpan_semua_kuncinya(): void
    {
        $this->simpanImpor('pgk', [[
            'teks' => 'Manakah yang termasuk bilangan prima?',
            'pilihan' => ['2', '4', '5', '9', ''],
            'kunci' => [0, 2],
            'bab' => 'Bilangan',
            'level' => null,
            'bobot' => 2,
            'gambar' => null,
        ]])->assertSessionHas('berhasil');

        $soal = $this->paket->soal()->with('pilihan')->firstOrFail();

        $this->assertSame('pgk', $soal->jenis);
        $this->assertSame(2, $soal->pilihan->where('benar', true)->count());
    }

    public function test_template_pg_kategori_bisa_diunduh(): void
    {
        $this->actingAs($this->guru)->get('/guru/paket/template/kategori')
            ->assertOk()
            ->assertDownload('Template_Soal_PG_Kategori.xlsx');
    }

    // Huruf B di template kategori berarti Benar, bukan pilihan B.
    public function test_kunci_pg_kategori_ditulis_benar_atau_salah(): void
    {
        $berkas = $this->templateTerisi('kategori', [
            ['SOAL' => 'Danau Toba ada di Sumatera Utara.', 'KUNCI' => 'Benar'],
            ['SOAL' => 'Medan ibu kota Aceh.', 'KUNCI' => 'salah'],
            ['SOAL' => 'Bali sebuah pulau.', 'KUNCI' => 'B'],
            ['SOAL' => 'Binjai sebuah provinsi.', 'KUNCI' => 's'],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->has('soal', 4)
                    ->where('soal.0.jenis', 'kategori')
                    ->where('soal.0.pilihan', ['Benar', 'Salah'])
                    ->where('soal.0.kunci', 0)
                    ->where('soal.1.kunci', 1)
                    ->where('soal.2.kunci', 0)
                    ->where('soal.3.kunci', 1)
            );
    }

    public function test_kunci_pg_kategori_selain_benar_salah_jadi_kesalahan(): void
    {
        $berkas = $this->templateTerisi('kategori', [
            ['SOAL' => 'Danau Toba ada di Sumatera Utara.', 'KUNCI' => 'A'],
            ['SOAL' => 'Medan ibu kota Aceh.', 'KUNCI' => ''],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', ['berkas' => [$berkas]])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 2)
                    ->where('soal.0.kunci', null)
                    ->where('soal.0.pesan_kunci', 'kuncinya ditulis A, seharusnya Benar atau Salah')
                    ->where('soal.1.pesan_kunci', 'KUNCI masih kosong, isi Benar atau Salah')
            );
    }

    public function test_menyimpan_pg_kategori_hasil_impor(): void
    {
        $this->simpanImpor('kategori', [[
            'teks' => 'Medan ibu kota Aceh.',
            'pilihan' => ['Ya', 'Tidak'],
            'kunci' => 1,
            'gambar' => null,
        ]])->assertSessionHas('berhasil');

        $soal = $this->paket->soal()->with('pilihan')->firstOrFail();

        $this->assertSame('kategori', $soal->jenis);
        $this->assertSame(['Benar', 'Salah'], $soal->pilihan->sortBy('urutan')->pluck('teks')->values()->all());
        $this->assertSame('Salah', $soal->pilihan->firstWhere('benar', true)->teks);

        $this->simpanImpor('kategori', [['teks' => 'Tanpa kunci.', 'kunci' => null, 'gambar' => null]])
            ->assertSessionHasErrors('soal.0');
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
            ['1', $soal, '18', $pilihan, '', '', '', 'A', 'CERITA' => "Grafik 𝑦 = 𝑥\u{00A0}+ 1"],
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/unggah', [
                'berkas' => [$berkas],
            ])
            ->assertInertia(
                fn (AssertableInertia $halaman) => $halaman
                    ->has('kesalahan', 0)
                    ->where('soal.0.teks', 'Massa molekul H₂O adalah')
                    ->where('soal.0.pilihan.1', 'xⁿ⁺¹')
                    ->where('soal.0.cerita', 'Grafik y = x + 1')
            );
    }

    // Mengisi kolom ISI template sungguhan, satu larik satu blok soal. Isian
    // berkunci angka mengikuti urutan NO, SOAL, A sampai E, KUNCI, GAMBAR
    // (esai NO, SOAL, GAMBAR), isian berkunci nama ditulis ke
    // bagian itu, misalnya 'CERITA'.
    private function templateTerisi(string $jenis, array $soal): UploadedFile
    {
        return $this->simpanBerkas($this->templateLembar($jenis, $soal));
    }

    private function templateLembar(string $jenis, array $soal): Spreadsheet
    {
        $lembar = TemplateSoal::buat($jenis);
        $kertas = $lembar->getActiveSheet();

        foreach (array_values($soal) as $urut => $isi) {
            $awal = TemplateSoal::barisBlok($jenis, $urut + 1);

            foreach ($this->namai($jenis, $isi) as $bagian => $nilai) {
                if ($bagian !== 'NO') {
                    $this->tulis($kertas, [3, $awal + array_search($bagian, TemplateSoal::BAGIAN[$jenis], true)], $nilai);
                }
            }
        }

        return $lembar;
    }

    // Nomor baris SOAL milik soal ke sekian di berkas templateTerisi.
    private function barisSoal(int $nomor): int
    {
        return TemplateSoal::barisBlok('pg', $nomor) + array_search('SOAL', TemplateSoal::BAGIAN['pg'], true);
    }

    // Seperti guru menekan Ctrl+V: gambar melayang yang pojok kiri atasnya di
    // kolom ISI baris bagian itu, di blok soal ke sekian template PG. Dengan
    // $dalamSel, gambar "Place in Cell" Excel 365 yang jadi isi selnya.
    private function tempelGambar(Spreadsheet $lembar, int $nomor, string $bagian, int $lebar = 400, bool $dalamSel = false): void
    {
        $gambar = imagecreatetruecolor($lebar, 300);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, $lebar % 256, 120, 200));
        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.png';
        imagepng($gambar, $jalur);

        $sel = 'C'.(TemplateSoal::barisBlok('pg', $nomor) + array_search($bagian, TemplateSoal::BAGIAN['pg'], true));
        $tempel = new Drawing;
        $tempel->setPath($jalur);
        $tempel->setCoordinates($sel);
        $tempel->setInCell($dalamSel);
        $tempel->setWorksheet($lembar->getActiveSheet());

        if ($dalamSel) {
            $lembar->getActiveSheet()->getCell($sel)->setValueExplicit($tempel, DataType::TYPE_DRAWING_IN_CELL);
        }
    }

    private function namai(string $jenis, array $isi): array
    {
        $urutan = $jenis === 'esai'
            ? ['NO', 'SOAL', 'GAMBAR']
            : ['NO', 'SOAL', 'A', 'B', 'C', 'D', 'E', 'KUNCI', 'GAMBAR'];
        $hasil = [];

        foreach ($isi as $kunci => $nilai) {
            $hasil[is_int($kunci) ? $urutan[$kunci] : $kunci] = $nilai;
        }

        return $hasil;
    }

    // Bentuk mendatar satu baris satu soal, dipakai template sampai siang 12
    // Oktober 2026: judul di baris 7, contoh di baris 8, soal mulai baris 9.
    private function lembarMendatar(string $jenis, array $soal): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle(['pg' => 'Soal Pilihan Ganda', 'pgk' => 'Soal Pilihan Ganda Kompleks', 'esai' => 'Soal Esai'][$jenis]);

        $bagian = $jenis === 'esai'
            ? ['NO', 'SOAL', 'SKOR MAKSIMAL', 'GAMBAR', 'CERITA']
            : ['NO', 'SOAL', 'A', 'B', 'C', 'D', 'E', 'KUNCI', 'GAMBAR', 'CERITA'];
        $contoh = $jenis === 'esai'
            ? ['1', 'Jelaskan tiga dampak letak geografis Indonesia terhadap iklimnya.', 'SKOR MAKSIMAL' => '10']
            : ['1', 'Ibu kota Provinsi Sumatera Utara adalah', 'Medan', 'Binjai', 'Pematang Siantar', 'Tebing Tinggi', '', 'A'];

        $kertas->fromArray(array_map(fn ($nama) => strlen($nama) === 1 ? 'PILIHAN '.$nama : $nama, $bagian), null, 'A7');

        foreach ([$contoh, ...array_values($soal)] as $urut => $isi) {
            $isi = $this->namai($jenis, $isi);

            foreach ($bagian as $kolom => $nama) {
                $this->tulis($kertas, [$kolom + 1, 8 + $urut], $isi[$nama] ?? '');
            }
        }

        return $lembar;
    }

    private function tulis(Worksheet $kertas, array $sel, string|RichText $nilai): void
    {
        $nilai instanceof RichText
            ? $kertas->setCellValue($sel, $nilai)
            : $kertas->setCellValueExplicit($sel, $nilai, DataType::TYPE_STRING);
    }

    private function simpanBerkas(Spreadsheet $lembar, string $nama = 'Template.xlsx'): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        return new UploadedFile($jalur, $nama, null, null, true);
    }

    // Urutan dulu dirapikan sesudah tiap soal, jadi soal cerita yang
    // berselang seling membuat jumlah UPDATE tumbuh kuadratik: 80 baris jadi
    // 819 pernyataan. Sekarang dirapikan sekali sesudah semua soal masuk.
    // Audit November 2026.
    public function test_menyimpan_impor_merapikan_urutan_sekali(): void
    {
        $soal = array_map(fn (int $nomor) => [
            'teks' => 'Soal '.$nomor,
            'cerita' => $nomor % 2 === 0 ? 'Cerita A' : null,
            'gambar' => null,
        ], range(1, 40));

        $tulisUrutan = 0;
        DB::listen(function ($query) use (&$tulisUrutan) {
            if (str_starts_with($query->sql, 'update "paket_soal"')) {
                $tulisUrutan++;
            }
        });

        $this->simpanImpor('esai', $soal)->assertSessionHas('berhasil');

        $this->assertLessThanOrEqual(40, $tulisUrutan);
        $isi = $this->paket->soal()->orderBy('paket_soal.urutan')->get();
        $this->assertSame(range(1, 40), $isi->pluck('pivot.urutan')->all());
        $this->assertSame(20, $isi->whereNotNull('stimulus_id')->count());
        // Anggota pertamanya soal 2, jadi blok cerita menempati nomor 2 sampai 21.
        $this->assertSame(
            range(2, 21),
            $isi->keys()->filter(fn (int $posisi) => $isi[$posisi]->stimulus_id !== null)->map(fn (int $posisi) => $posisi + 1)->values()->all(),
            'Soal satu cerita tetap bersebelahan di tempat anggota pertamanya.',
        );
    }

    public function test_impor_menolak_kiriman_di_atas_tiga_ratus_soal(): void
    {
        $soal = array_map(fn (int $nomor) => ['teks' => 'Soal '.$nomor, 'gambar' => null], range(1, 301));

        $this->simpanImpor('esai', $soal)->assertSessionHasErrors('soal');
        $this->assertSame(0, $this->paket->soal()->count());
    }

    // Layar periksa mengirim jenis di tiap soal, karena satu kiriman boleh
    // berisi berkas PG, PG kompleks, dan esai sekaligus.
    private function simpanImpor(string $jenis, array $soal, ?PaketUjian $paket = null): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.($paket ?? $this->paket)->id.'/impor', [
            'soal' => array_map(fn (array $satu) => ['jenis' => $jenis, ...$satu], $soal),
        ]);
    }
}
