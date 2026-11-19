<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\LogAudit;
use App\Models\PaketUjian;
use App\Support\BacaTemplateSoal;
use App\Support\GambarSoal;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Unduh soal paket ke Excel berbentuk template, keputusan pemilik produk 17
// November 2026. Berkasnya wajib bisa diunggah balik tanpa diubah, jadi
// tesnya membaca hasil unduhan lewat pembaca impor yang sama.
class EksporSoalTest extends TestCase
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

        $gambar = GambarSoal::simpanIsi($this->png(40, 20));
        $gambarCerita = GambarSoal::simpanIsi($this->png(30, 30));
        $cerita = $this->paket->stimulus()->create(['teks' => "Bacalah tabel berikut.\nBaris kedua.", 'gambar' => $gambarCerita]);

        // Pilihan C hanya bergambar, sejak 19 November 2026.
        SoalDalamPaket::tulis($this->paket, $this->guru, ['jenis' => 'pg', 'teks' => 'Berapa 7 dikali 8?', 'pilihan' => ['54', '56', ''], 'gambar_pilihan' => [null, null, GambarSoal::simpanIsi($this->png(20, 40))], 'kunci' => 1], $gambar);
        SoalDalamPaket::tulis($this->paket, $this->guru, ['jenis' => 'pg', 'teks' => 'Cerita satu [[x+1/x−2]]', 'pilihan' => ['[[1/2]]', 'B2'], 'kunci' => 0, 'stimulus_id' => $cerita->id]);
        SoalDalamPaket::tulis($this->paket, $this->guru, ['jenis' => 'pg', 'teks' => 'Cerita dua', 'pilihan' => ['A3', 'B3', 'C3', 'D3', 'E3'], 'kunci' => 4, 'stimulus_id' => $cerita->id]);
        SoalDalamPaket::tulis($this->paket, $this->guru, ['jenis' => 'pgk', 'teks' => 'Bilangan prima?', 'pilihan' => ['2', '4', '5'], 'kunci' => [0, 2]]);
        SoalDalamPaket::tulis($this->paket, $this->guru, ['jenis' => 'kategori', 'teks' => 'Danau Toba di Jawa.', 'kunci' => 1]);
        SoalDalamPaket::tulis($this->paket, $this->guru, ['jenis' => 'esai', 'teks' => '=1+1 artinya apa?']);
    }

    public function test_pilihan_ganda_bisa_diunggah_balik_utuh(): void
    {
        $hasil = $this->bacaBalik($this->unduh('pg'));

        $this->assertSame('pg', $hasil['jenis']);
        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame(['Berapa 7 dikali 8?', 'Cerita satu [[x+1/x−2]]', 'Cerita dua'], array_column($hasil['soal'], 'teks'));
        $this->assertSame(['54', '56', '', '', ''], $hasil['soal'][0]['pilihan']);
        // Gambar pilihan ikut di baris pilihannya.
        $this->assertSame([false, false, true, false, false], array_map(fn ($nama) => $nama !== null, $hasil['soal'][0]['gambar_pilihan']));
        $this->assertNull($hasil['soal'][0]['gambar_pilihan'][0]);
        // Tanda pecahan bertumpuk ikut pulang pergi apa adanya.
        $this->assertSame(['[[1/2]]', 'B2', '', '', ''], $hasil['soal'][1]['pilihan']);
        $this->assertSame([1, 0, 4], array_column($hasil['soal'], 'kunci'));

        // Gambar soal ikut, cerita ditulis sekali lalu SAMA beserta gambarnya.
        $this->assertNotNull($hasil['soal'][0]['gambar']);
        $this->assertNull($hasil['soal'][1]['gambar']);
        $this->assertSame([null, "Bacalah tabel berikut.\nBaris kedua.", "Bacalah tabel berikut.\nBaris kedua."], array_column($hasil['soal'], 'cerita'));
        $this->assertNotNull($hasil['soal'][1]['gambar_cerita']);
        $this->assertSame($hasil['soal'][1]['gambar_cerita'], $hasil['soal'][2]['gambar_cerita']);
    }

    public function test_jenis_lain_bisa_diunggah_balik_utuh(): void
    {
        $pgk = $this->bacaBalik($this->unduh('pgk'));
        $this->assertSame('pgk', $pgk['jenis']);
        $this->assertSame([0, 2], $pgk['soal'][0]['kunci']);

        $kategori = $this->bacaBalik($this->unduh('kategori'));
        $this->assertSame('kategori', $kategori['jenis']);
        $this->assertSame(1, $kategori['soal'][0]['kunci']);

        // Teks berawalan tanda sama dengan tetap teks, bukan rumus Excel.
        $esai = $this->bacaBalik($this->unduh('esai'));
        $this->assertSame('esai', $esai['jenis']);
        $this->assertSame(['=1+1 artinya apa?'], array_column($esai['soal'], 'teks'));

        foreach ([$pgk, $kategori, $esai] as $satu) {
            $this->assertSame([], $satu['kesalahan']);
        }
    }

    public function test_halaman_paket_menyebut_jenis_yang_bisa_diunduh(): void
    {
        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('unduhan', [
                ['jenis' => 'pg', 'jumlah' => 3],
                ['jenis' => 'pgk', 'jumlah' => 1],
                ['jenis' => 'kategori', 'jumlah' => 1],
                ['jenis' => 'esai', 'jumlah' => 1],
            ])
        );
    }

    public function test_operator_bisa_mengunduh(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'panitia');

        $this->assertSame('pg', $this->bacaBalik($this->actingAs($operator)->get($this->alamat('operator', 'pg')))['jenis']);

        $this->actingAs($operator)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('unduhan', 4)
        );
    }

    public function test_paket_yang_disegel_tidak_bisa_diunduh(): void
    {
        $this->paket->update(['status' => 'terkunci', 'dikunci_pada' => now()]);
        $operator = $this->buatAkun(Peran::Operator, 'panitia');

        $this->actingAs($this->guru)->get($this->alamat('guru', 'pg'))
            ->assertRedirect()
            ->assertSessionHas('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');
        $this->actingAs($operator)->get($this->alamat('operator', 'pg'))
            ->assertRedirect()
            ->assertSessionHas('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');

        $this->assertSame(2, LogAudit::where('aksi', 'lihat_paket_terkunci')->count());

        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('unduhan', [])
        );
    }

    public function test_yang_tidak_berhak_atau_jenis_kosong_ditolak(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'rina');
        $this->actingAs($lain)->get($this->alamat('guru', 'pg'))->assertNotFound();

        $this->actingAs($this->guru)->get($this->alamat('guru', 'salah'))->assertNotFound();

        $kosong = $this->buatPaketDraf();
        $this->actingAs($this->guru)->get('/guru/paket/'.$kosong->id.'/unduh/pg')->assertNotFound();

        // Ulangan harian milik guru, operator tidak pernah melihatnya.
        $this->paket->update(['jenis_ujian' => 'UH']);
        $this->actingAs($this->buatAkun(Peran::Operator, 'panitia'))->get($this->alamat('operator', 'pg'))->assertNotFound();
    }

    private function unduh(string $jenis): TestResponse
    {
        return $this->actingAs($this->guru)->get($this->alamat('guru', $jenis));
    }

    private function alamat(string $peran, string $jenis): string
    {
        return '/'.$peran.'/paket/'.$this->paket->id.'/unduh/'.$jenis;
    }

    private function bacaBalik(TestResponse $balasan): array
    {
        $balasan->assertOk();
        $balasan->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $jalur = tempnam(sys_get_temp_dir(), 'ekspor');
        file_put_contents($jalur, $balasan->streamedContent());

        try {
            return BacaTemplateSoal::jalankan($jalur);
        } finally {
            unlink($jalur);
        }
    }

    private function png(int $lebar, int $tinggi): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 200, 30, 30));
        ob_start();
        imagepng($gambar);

        return ob_get_clean();
    }
}
