<?php

namespace Tests\Feature\Api;

use App\Support\BobotOtomatis;
use App\Support\PaketSoalUntukPerangkat;
use App\Support\PengundiSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Soal yang ditahan guru tetap di nomornya walaupun acak soal menyala, dan
// jadi pembatas bagi soal lain. Keputusan pemilik produk 30 September 2026.
class SoalBergembokTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanSesi(8);
        $this->paket->update(['acak_soal' => true]);
    }

    private function tahan(int ...$nomor): void
    {
        foreach ($nomor as $satu) {
            $this->paket->soal()->updateExistingPivot($this->soalPaket[$satu]->id, ['tetap' => true]);
        }
    }

    private function urutanUntuk(int $seed): array
    {
        $this->peserta->forceFill(['seed_acak' => $seed])->save();

        return array_column(PaketSoalUntukPerangkat::susun($this->peserta->fresh()), 'id');
    }

    public function test_soal_yang_ditahan_tetap_di_nomornya_walau_soal_diacak(): void
    {
        $this->tahan(0, 7);
        $susunan = [];

        foreach (range(1, 20) as $seed) {
            $urutan = $this->urutanUntuk($seed);

            $this->assertSame($this->soalPaket[0]->id, $urutan[0]);
            $this->assertSame($this->soalPaket[7]->id, $urutan[7]);
            $susunan[implode(',', $urutan)] = true;
        }

        // Soal di antara keduanya tetap benar benar diacak.
        $this->assertGreaterThan(1, count($susunan));
    }

    public function test_soal_yang_ditahan_jadi_pembatas(): void
    {
        $this->tahan(3);
        $atas = array_map(fn ($nomor) => $this->soalPaket[$nomor]->id, [0, 1, 2]);

        foreach (range(1, 20) as $seed) {
            $urutan = $this->urutanUntuk($seed);

            $this->assertEqualsCanonicalizing($atas, array_slice($urutan, 0, 3));
            $this->assertSame($this->soalPaket[3]->id, $urutan[3]);
        }
    }

    // Kalau ditukar seperti gembok pilihan jawaban, blok cerita dua soal yang
    // pindah ke atas soal yang ditahan akan menggeser nomornya.
    public function test_nomor_persis_walau_ada_cerita_di_atasnya(): void
    {
        $cerita = $this->paket->stimulus()->create(['teks' => 'Bacalah tabel berikut.']);
        $this->soalPaket[1]->update(['stimulus_id' => $cerita->id]);
        $this->soalPaket[2]->update(['stimulus_id' => $cerita->id]);
        $this->tahan(5);

        foreach (range(1, 20) as $seed) {
            $this->assertSame($this->soalPaket[5]->id, $this->urutanUntuk($seed)[5]);
        }
    }

    public function test_soal_yang_ditahan_selalu_ikut_undian(): void
    {
        $this->paket->update(['jumlah_soal_dikerjakan' => 4]);
        $this->tahan(6);

        foreach (range(1, 10) as $seed) {
            $this->peserta->forceFill(['seed_acak' => $seed, 'soal_terpilih' => null])->save();
            PengundiSoal::tetapkan($this->peserta->fresh());

            $terpilih = $this->peserta->fresh()->soal_terpilih;

            $this->assertCount(4, $terpilih);
            $this->assertContains($this->soalPaket[6]->id, $terpilih);
        }
    }

    public function test_tidak_bisa_dikunci_kalau_soal_yang_ditahan_melebihi_yang_dikerjakan(): void
    {
        $this->paket->update(['jumlah_soal_dikerjakan' => 2]);
        $this->tahan(0, 1, 2);

        $this->assertStringContainsString('tidak diacak', BobotOtomatis::periksa($this->paket->fresh()));
    }

    public function test_penanda_tetap_tidak_dikirim_ke_perangkat(): void
    {
        $this->tahan(0);

        $soal = PaketSoalUntukPerangkat::susun($this->peserta->fresh())[0];

        $this->assertArrayNotHasKey('tetap', $soal);
        $this->assertSame(['id', 'teks', 'gambar'], array_keys($soal['pilihan'][0]));
    }
}
