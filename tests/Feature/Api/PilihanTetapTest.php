<?php

namespace Tests\Feature\Api;

use App\Models\PaketUjian;
use App\Models\PilihanSoal;
use App\Support\PaketSoalUntukPerangkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Pilihan seperti "Semua jawaban benar" ditahan guru di posisinya. Pilihan
// lain tetap diacak, keputusan pemilik produk 27 September 2026.
class PilihanTetapTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi(1);
    }

    public function test_pilihan_yang_ditahan_tetap_di_posisinya_untuk_banyak_seed(): void
    {
        $soal = $this->soalPaket[0];
        $soal->pilihan()->create(['urutan' => 2, 'teks' => 'Jawaban lain', 'benar' => false]);
        $terakhir = $soal->pilihan()->create(['urutan' => 3, 'teks' => 'Semua jawaban benar', 'benar' => false, 'tetap' => true]);

        $posisiLain = [];

        foreach (range(1, 20) as $seed) {
            $this->peserta->forceFill(['seed_acak' => $seed])->save();

            $pilihan = PaketSoalUntukPerangkat::susun($this->peserta->fresh())[0]['pilihan'];

            $this->assertSame($terakhir->id, end($pilihan)['id']);
            $posisiLain[] = $pilihan[0]['id'];
        }

        // Pilihan yang tidak ditahan tetap berpindah pindah.
        $this->assertGreaterThan(1, count(array_unique($posisiLain)));
    }

    public function test_penanda_tetap_tidak_dikirim_ke_perangkat(): void
    {
        $this->soalPaket[0]->pilihan()->update(['tetap' => true]);

        $pilihan = $this->mulaiUjian()['soal'][0]['pilihan'][0];

        $this->assertSame(['id', 'teks', 'gambar'], array_keys($pilihan));
    }

    // Pilihan kosong dibuang lalu dinomori ulang. Tanda tetap harus ikut
    // pindah ke nomor barunya, bukan tertinggal di nomor lama.
    public function test_guru_menahan_pilihan_lewat_layar_tulis_soal(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Paket tulis']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Manakah yang termasuk bilangan prima?',
            'pilihan' => ['2', '', '3', 'Semua jawaban benar'],
            'kunci' => 3,
            'tetap' => [3],
        ])->assertSessionHas('berhasil');

        $pilihan = PaketUjian::find($paket->id)->soal()->first()->pilihan()->orderBy('urutan')->get();

        $this->assertSame([false, false, true], $pilihan->pluck('tetap')->all());
        $this->assertSame('Semua jawaban benar', $pilihan[2]->teks);
    }

    public function test_bawaan_pilihan_tidak_ditahan(): void
    {
        $this->assertSame(0, PilihanSoal::where('tetap', true)->count());
    }
}
