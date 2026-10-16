<?php

namespace Tests\Feature\Api;

use App\Models\PaketUjian;
use App\Models\Stimulus;
use App\Support\BobotOtomatis;
use App\Support\PaketSoalUntukPerangkat;
use App\Support\PengundiSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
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

    // Formulir tulis soal hanya menulis soal lepas sejak 16 Oktober 2026.
    // Cerita yang masih ikut terkirim dari layar lama tidak dibaca.
    public function test_formulir_soal_tidak_lagi_membuat_cerita(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Apa judul cerita itu?',
            'pilihan' => ['Satu', 'Dua'],
            'kunci' => 0,
            'cerita' => 'Cerita pendek.',
        ])->assertSessionHas('berhasil');

        $this->assertSame(0, $paket->stimulus()->count());
        $this->assertNull($paket->soal()->sole()->stimulus_id);
    }

    // Soal dihubungkan ke cerita sesudah ditulis, keputusan pemilik produk
    // 16 Oktober 2026. Soal yang terpisah jadi bersebelahan di tempat anggota
    // pertamanya, supaya nomor guru sama dengan nomor siswa.
    public function test_soal_lepas_dijadikan_satu_cerita_dan_bersebelahan(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        [$a, , $c] = $this->tulisLepas($paket, ['A', 'B', 'C']);

        $this->aturCerita($paket, ['teks' => '  Bacaan pendek.  ', 'soal' => [$a, $c]])->assertSessionHas('berhasil');

        $cerita = $paket->stimulus()->sole();

        $this->assertSame('Bacaan pendek.', $cerita->teks);
        $this->assertSame(['A', 'C', 'B'], $paket->soal()->orderBy('paket_soal.urutan')->pluck('teks')->all());
        $this->assertSame([$cerita->id, $cerita->id], $paket->soal()->whereKey([$a, $c])->pluck('stimulus_id')->all());
    }

    public function test_cerita_lama_diubah_teksnya_ditambah_dan_dilepas_soalnya(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        [$a, $b, $c] = $this->tulisLepas($paket, ['A', 'B', 'C']);
        $this->aturCerita($paket, ['teks' => 'Bacaan lama.', 'soal' => [$a, $b]]);
        $cerita = $paket->stimulus()->sole();

        $this->aturCerita($paket, ['teks' => 'Bacaan baru.', 'soal' => [$b, $c]], $cerita)->assertSessionHas('berhasil');

        $this->assertSame('Bacaan baru.', $cerita->fresh()->teks);
        $this->assertSame(1, $paket->stimulus()->count());
        $this->assertSame(
            ['A' => null, 'B' => $cerita->id, 'C' => $cerita->id],
            $paket->soal()->pluck('stimulus_id', 'teks')->sortKeys()->all(),
        );
    }

    public function test_soal_cerita_lain_atau_paket_lain_ditolak(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        [$a, $b] = $this->tulisLepas($paket, ['A', 'B']);
        $this->aturCerita($paket, ['teks' => 'Bacaan satu.', 'soal' => [$a]]);

        $this->aturCerita($paket, ['teks' => 'Bacaan dua.', 'soal' => [$a, $b]])->assertSessionHasErrors('soal');
        $this->aturCerita($paket, ['teks' => 'Bacaan dua.', 'soal' => [$b, $this->soalPaket[0]->id]])->assertSessionHasErrors('soal');

        $this->assertSame(1, $paket->stimulus()->count());
        $this->assertNull($paket->soal()->whereKey($b)->value('stimulus_id'));
    }

    public function test_cerita_tanpa_teks_atau_tanpa_soal_ditolak(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        [$a] = $this->tulisLepas($paket, ['A']);

        $this->aturCerita($paket, ['teks' => '  ', 'soal' => [$a]])->assertSessionHasErrors('teks');
        $this->aturCerita($paket, ['teks' => 'Bacaan pendek.', 'soal' => []])->assertSessionHasErrors('soal');

        $this->assertSame(0, $paket->stimulus()->count());
    }

    public function test_cerita_paket_bukan_draf_atau_paket_lain_ditolak(): void
    {
        $this->aturCerita($this->paket, ['teks' => 'Selundupan.', 'soal' => [$this->soalPaket[0]->id]])->assertSessionHas('pesan');
        $this->assertSame(1, $this->paket->stimulus()->count());

        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        [$a] = $this->tulisLepas($paket, ['A']);

        $this->aturCerita($paket, ['teks' => 'Selundupan.', 'soal' => [$a]], $this->cerita)->assertNotFound();
        $this->assertSame('Bacalah tabel penjualan berikut.', $this->cerita->fresh()->teks);
    }

    public function test_gambar_cerita_tersimpan_lalu_bisa_dibuang(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita bergambar']);
        [$a] = $this->tulisLepas($paket, ['A']);

        $this->aturCerita($paket, ['teks' => 'Perhatikan peta berikut.', 'soal' => [$a], 'gambar' => UploadedFile::fake()->image('peta.png', 400, 300)]);
        $cerita = $paket->stimulus()->sole();

        $this->assertNotNull($cerita->gambar);
        Storage::disk('public')->assertExists($cerita->gambar);

        $this->aturCerita($paket, ['teks' => 'Perhatikan peta berikut.', 'soal' => [$a]], $cerita);
        $this->assertNotNull($cerita->fresh()->gambar, 'Tanpa gambar baru dan tanpa hapus, gambarnya tetap.');

        $this->aturCerita($paket, ['teks' => 'Perhatikan peta berikut.', 'soal' => [$a], 'hapus_gambar' => true], $cerita);
        $this->assertNull($cerita->fresh()->gambar);
    }

    public function test_gambar_cerita_yang_sisinya_melewati_batas_ditolak(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf(['nama' => 'Paket cerita']);
        [$a] = $this->tulisLepas($paket, ['A']);

        $this->aturCerita($paket, [
            'teks' => 'Cerita pendek.',
            'soal' => [$a],
            'gambar' => UploadedFile::fake()->image('peta.png', 6000, 10),
        ])->assertSessionHasErrors('gambar');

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

    // Soal lepas ditulis lewat formulir seperti guru, lalu id-nya dikembalikan
    // sesuai urutan teks yang diminta.
    private function tulisLepas(PaketUjian $paket, array $daftarTeks): array
    {
        foreach ($daftarTeks as $teks) {
            $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
                'jenis' => 'pg',
                'teks' => $teks,
                'pilihan' => ['Satu', 'Dua'],
                'kunci' => 0,
            ])->assertSessionHas('berhasil');
        }

        return array_map(fn (string $teks) => $paket->soal()->where('teks', $teks)->value('soal.id'), $daftarTeks);
    }

    private function aturCerita(PaketUjian $paket, array $isian, ?Stimulus $cerita = null): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/cerita'.($cerita ? '/'.$cerita->id : ''), $isian);
    }
}
