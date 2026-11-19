<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Soal;
use App\Models\Stimulus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Salin soal dan Urungkan sesudah soal dikeluarkan, permintaan pemilik produk
// 19 November 2026.
class SalinDanUrungkanTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $paket;

    /** @var array<int, Soal> */
    private array $soal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->paket = $this->buatPaketDraf();
        $this->soal = $this->isiBankSoal(3, 'Aljabar');

        foreach ($this->soal as $nomor => $satu) {
            $this->paket->soal()->attach($satu->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }
    }

    private function urutan(): array
    {
        return $this->paket->soal()->orderBy('paket_soal.urutan')->pluck('soal.teks')->all();
    }

    public function test_salinan_tepat_di_bawah_aslinya_dengan_isi_sama(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[0]->id.'/salin')
            ->assertSessionHas('berhasil');

        $this->assertSame(['Aljabar nomor 1', 'Aljabar nomor 1', 'Aljabar nomor 2', 'Aljabar nomor 3'], $this->urutan());

        $salinan = $this->paket->soal()->orderBy('paket_soal.urutan')->get()[1]->load('pilihan');

        $this->assertNotSame($this->soal[0]->id, $salinan->id);
        $this->assertSame(['Jawaban tepat', 'Jawaban keliru'], $salinan->pilihan->sortBy('urutan')->pluck('teks')->all());
        $this->assertTrue($salinan->pilihan->firstWhere('teks', 'Jawaban tepat')->benar);
    }

    // Tetap di ceritanya, bukan cerita baru seperti salinan bank, dan tanda
    // tidak diacak tidak ikut.
    public function test_salinan_soal_cerita_tetap_di_ceritanya(): void
    {
        $cerita = Stimulus::create(['paket_id' => $this->paket->id, 'teks' => 'Bacaan pendek.']);
        $this->soal[1]->update(['stimulus_id' => $cerita->id]);
        $this->paket->soal()->updateExistingPivot($this->soal[1]->id, ['tetap' => true]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[1]->id.'/salin');

        $salinan = Soal::latest('id')->first();

        $this->assertSame($cerita->id, $salinan->stimulus_id);
        $this->assertSame(1, Stimulus::count());
        $this->assertFalse((bool) $this->paket->soal()->whereKey($salinan->id)->first()->pivot->tetap);
    }

    public function test_salin_ditolak_untuk_paket_bukan_draf_dan_soal_paket_lain(): void
    {
        $lain = $this->buatPaketDraf();
        $soalLain = $this->isiBankSoal(1, 'Lain')[0];
        $lain->soal()->attach($soalLain->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/soal/'.$soalLain->id.'/salin')
            ->assertNotFound();

        $this->paket->update(['status' => 'diajukan']);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[0]->id.'/salin')
            ->assertSessionHas('pesan');

        $this->assertSame(4, Soal::count());
    }

    public function test_urungkan_mengembalikan_soal_ke_nomor_asalnya(): void
    {
        $this->paket->soal()->updateExistingPivot($this->soal[1]->id, ['tetap' => true]);

        $this->actingAs($this->guru)
            ->delete('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[1]->id)
            ->assertSessionHas('berhasil', 'Soal 2 dikeluarkan.')
            ->assertSessionHas('urungkan', '/guru/paket/'.$this->paket->id.'/kembalikan-soal');

        $this->assertSame(['Aljabar nomor 1', 'Aljabar nomor 3'], $this->urutan());

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/kembalikan-soal')
            ->assertSessionHas('berhasil', 'Soal 2 dikembalikan.');

        $this->assertSame(['Aljabar nomor 1', 'Aljabar nomor 2', 'Aljabar nomor 3'], $this->urutan());
        $this->assertTrue((bool) $this->paket->soal()->whereKey($this->soal[1]->id)->first()->pivot->tetap);

        // Sekali saja.
        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/kembalikan-soal')
            ->assertSessionHas('pesan');
    }

    // Soal yang tidak diurungkan dihapus begitu soal berikutnya dikeluarkan.
    public function test_soal_sebelumnya_terhapus_saat_soal_lain_dikeluarkan(): void
    {
        $this->actingAs($this->guru)->delete('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[0]->id);
        $this->assertNotNull(Soal::find($this->soal[0]->id));

        $this->actingAs($this->guru)->delete('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[1]->id);

        $this->assertNull(Soal::find($this->soal[0]->id));
        $this->assertNotNull(Soal::find($this->soal[1]->id));
    }

    // Urungkan hanya membaca catatan sesi guru itu, bukan kiriman layar.
    public function test_urungkan_ditolak_untuk_guru_lain_dan_paket_lain(): void
    {
        $this->actingAs($this->guru)->delete('/guru/paket/'.$this->paket->id.'/soal/'.$this->soal[0]->id);

        $lain = $this->buatPaketDraf();
        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$lain->id.'/kembalikan-soal')
            ->assertSessionHas('pesan');

        $rina = $this->buatAkun(Peran::Guru, 'rina');
        $this->actingAs($rina)->post('/guru/paket/'.$this->paket->id.'/kembalikan-soal')->assertNotFound();

        $this->assertSame(['Aljabar nomor 2', 'Aljabar nomor 3'], $this->urutan());
    }

    // Dua pilihan yang isinya sama, tanpa peduli huruf besar dan spasi.
    public function test_pilihan_kembar_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/soal', [
                'jenis' => 'pg',
                'teks' => 'Hasil dari 12 × 5 adalah ...',
                'pilihan' => ['50', '60', ' 60 ', '70'],
                'kunci' => 1,
            ])
            ->assertSessionHasErrors(['pilihan' => 'Pilihan B dan C isinya sama.']);

        $this->assertSame(3, $this->paket->soal()->count());
    }
}
