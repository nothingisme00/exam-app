<?php

namespace Tests\Feature\Guru;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Satu baris soal yang dipakai dua paket hanya ada di data dari sebelum 29
// September 2026. ubahSoal sudah menolaknya, karena mengubah baris itu ikut
// mengubah paket lain. Jalur tulis lain wajib menolak dengan cara yang sama.
// Audit November 2026.
class SoalBersamaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_perbaiki_kunci_menolak_soal_yang_dipakai_paket_lain(): void
    {
        $soal = $this->soalPaket[0];
        $this->buatPaketDraf()->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$this->pilihanSalah($soal)],
        ])->assertSessionHas('pesan');

        $this->assertSame($this->pilihanBenar($soal), $soal->pilihan()->where('benar', true)->value('id'));
    }

    public function test_atur_cerita_menolak_soal_yang_dipakai_paket_lain(): void
    {
        $soal = $this->soalPaket[0];
        $draf = $this->buatPaketDraf();
        $draf->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$draf->id.'/cerita', [
            'teks' => 'Cerita baru',
            'soal' => [$soal->id],
        ])->assertSessionHasErrors('soal');

        $this->assertNull($soal->fresh()->stimulus_id);
    }

    public function test_hapus_cerita_menolak_kalau_anggotanya_dipakai_paket_lain(): void
    {
        $soal = $this->soalPaket[0];
        $draf = $this->buatPaketDraf();
        $draf->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);
        $cerita = $draf->stimulus()->create(['teks' => 'Cerita lama']);
        $soal->forceFill(['stimulus_id' => $cerita->id])->save();

        $this->actingAs($this->guru)->delete('/guru/paket/'.$draf->id.'/cerita/'.$cerita->id)
            ->assertSessionHas('pesan');

        $this->assertSame($cerita->id, $soal->fresh()->stimulus_id);
    }
}
