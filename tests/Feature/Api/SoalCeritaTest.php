<?php

namespace Tests\Feature\Api;

use App\Models\Stimulus;
use App\Support\BobotOtomatis;
use App\Support\PaketSoalUntukPerangkat;
use App\Support\PengundiSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Soal cerita berkelompok, keputusan pemilik produk 27 September 2026. Satu
// cerita dipakai beberapa soal. Kelompoknya selalu ikut utuh dan berurutan.
class SoalCeritaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Stimulus $cerita;

    protected function setUp(): void
    {
        parent::setUp();

        // Enam soal. Nomor 2, 4, dan 6 satu cerita, sisanya soal lepas.
        $this->siapkanSesi(6);

        $this->cerita = $this->paket->stimulus()->create(['teks' => 'Bacalah tabel penjualan berikut.']);

        foreach ([1, 3, 5] as $nomor) {
            $this->soalPaket[$nomor]->update(['stimulus_id' => $this->cerita->id]);
        }
    }

    private function idCerita(): array
    {
        return array_map(fn ($nomor) => $this->soalPaket[$nomor]->id, [1, 3, 5]);
    }

    public function test_soal_cerita_selalu_ikut_dan_hanya_soal_lepas_yang_diundi(): void
    {
        $this->paket->update(['jumlah_soal_dikerjakan' => 4]);

        foreach (range(1, 10) as $seed) {
            $this->peserta->forceFill(['seed_acak' => $seed, 'soal_terpilih' => null])->save();
            PengundiSoal::tetapkan($this->peserta->fresh());

            $terpilih = $this->peserta->fresh()->soal_terpilih;

            $this->assertCount(4, $terpilih);
            $this->assertEmpty(array_diff($this->idCerita(), $terpilih));
        }
    }

    public function test_soal_satu_cerita_selalu_berurutan_walau_soal_diacak(): void
    {
        foreach (range(1, 15) as $seed) {
            $this->peserta->forceFill(['seed_acak' => $seed])->save();

            $urutan = array_column(PaketSoalUntukPerangkat::susun($this->peserta->fresh()), 'id');
            $posisi = array_map(fn ($id) => array_search($id, $urutan, true), $this->idCerita());

            sort($posisi);
            $this->assertSame([$posisi[0], $posisi[0] + 1, $posisi[0] + 2], $posisi);
        }
    }

    public function test_cerita_ikut_terkirim_di_tiap_soal_ceritanya(): void
    {
        $soal = collect(PaketSoalUntukPerangkat::susun($this->peserta->fresh()));

        $this->assertSame(3, $soal->whereNotNull('stimulus')->count());
        $this->assertSame('Bacalah tabel penjualan berikut.', $soal->whereNotNull('stimulus')->first()['stimulus']['teks']);
        $this->assertNull($soal->firstWhere('id', $this->soalPaket[0]->id)['stimulus']);
    }

    public function test_tidak_bisa_dikunci_kalau_soal_cerita_melebihi_yang_dikerjakan(): void
    {
        $this->paket->update(['jumlah_soal_dikerjakan' => 2]);

        $this->assertStringContainsString('soal cerita', BobotOtomatis::periksa($this->paket->fresh()));
    }

    public function test_gambar_cerita_yang_sisinya_melewati_batas_ditolak(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Apa judul cerita itu?',
            'pilihan' => ['Satu', 'Dua'],
            'kunci' => 0,
            'cerita' => 'Cerita pendek.',
            'gambar_cerita' => UploadedFile::fake()->image('peta.png', 6000, 10),
        ])->assertSessionHasErrors('gambar_cerita');

        $this->assertSame(0, $paket->stimulus()->count());
    }

    // Cerita ditulis di formulir soal dan tersimpan bersama soal pertamanya,
    // keputusan pemilik produk 3 Oktober 2026.
    public function test_cerita_tersimpan_bersama_soal_pertamanya_lalu_dipakai_soal_berikutnya(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        $soal = fn (array $tambahan) => [
            'jenis' => 'pg',
            'teks' => 'Apa judul cerita itu?',
            'pilihan' => ['Satu', 'Dua'],
            'kunci' => 0,
            ...$tambahan,
        ];

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', $soal(['cerita' => '  Cerita pendek.  ']))
            ->assertSessionHas('berhasil');

        $cerita = $paket->stimulus()->sole();
        $this->assertSame('Cerita pendek.', $cerita->teks);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', $soal(['stimulus_id' => $cerita->id]))
            ->assertSessionHas('berhasil');

        $this->assertSame([$cerita->id, $cerita->id], $paket->soal()->pluck('stimulus_id')->all());
        $this->assertSame(1, $paket->stimulus()->count());
    }

    public function test_soal_yang_ditolak_tidak_meninggalkan_cerita(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Kunci belum dipilih',
            'pilihan' => ['Satu', 'Dua'],
            'cerita' => 'Cerita pendek.',
        ])->assertSessionHasErrors('kunci');

        $this->assertSame(0, $paket->stimulus()->count());
    }

    public function test_cerita_paket_lain_ditolak(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Selundupan',
            'pilihan' => ['Satu', 'Dua'],
            'kunci' => 0,
            'stimulus_id' => $this->cerita->id,
        ])->assertSessionHasErrors('stimulus_id');

        $this->assertSame(0, $paket->soal()->count());
    }

    public function test_menghapus_cerita_membuat_soalnya_jadi_soal_lepas(): void
    {
        $this->paket->update(['status' => 'draf']);

        $this->actingAs($this->guru)
            ->delete('/guru/paket/'.$this->paket->id.'/cerita/'.$this->cerita->id)
            ->assertSessionHas('berhasil');

        $this->assertNull($this->soalPaket[1]->fresh()->stimulus_id);
        $this->assertSame(6, $this->paket->soal()->count());
    }

    // Gambar cerita dulu selalu mendarat di cakram, padahal hanya dipakai saat
    // cerita baru dibuat. Soal yang menumpang cerita lama meninggalkan berkas
    // yatim seketika, dan karena tidak ada baris yang mencatatnya ia baru
    // tersapu paling cepat delapan hari kemudian.
    public function test_gambar_cerita_tidak_tersimpan_kalau_ceritanya_sudah_ada(): void
    {
        Storage::fake('public');

        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita lama']);
        $cerita = $paket->stimulus()->create(['teks' => 'Bacalah tabel penjualan berikut.']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Apa isi tabel itu?',
            'pilihan' => ['Satu', 'Dua'],
            'kunci' => 0,
            'stimulus_id' => $cerita->id,
            'gambar_cerita' => UploadedFile::fake()->image('peta.png', 400, 300),
        ])->assertSessionHas('berhasil');

        $this->assertSame([], Storage::disk('public')->files('soal'), 'Gambar cerita yang tidak dipakai tidak boleh mendarat di cakram.');
        $this->assertNull($cerita->fresh()->gambar, 'Cerita lama tidak boleh ikut berganti gambar.');
    }

    public function test_gambar_cerita_tetap_tersimpan_kalau_ceritanya_baru(): void
    {
        Storage::fake('public');

        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita bergambar']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Apa isi peta itu?',
            'pilihan' => ['Satu', 'Dua'],
            'kunci' => 0,
            'cerita' => 'Perhatikan peta berikut.',
            'gambar_cerita' => UploadedFile::fake()->image('peta.png', 400, 300),
        ])->assertSessionHas('berhasil');

        $gambar = $paket->stimulus()->sole()->gambar;

        $this->assertNotNull($gambar);
        Storage::disk('public')->assertExists($gambar);
    }
}
