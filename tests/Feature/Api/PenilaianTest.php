<?php

namespace Tests\Feature\Api;

use App\Models\Jawaban;
use App\Models\Soal;
use App\Support\PenilaiOtomatis;
use App\Support\PenulisSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Nilai akhir memakai satu rumus untuk semua ujian, yaitu total skor dibagi
// total bobot dikali seratus. Tidak ada sistem nilai minus.
class PenilaianTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_pilihan_ganda_benar_dapat_bobot_penuh_salah_dapat_nol(): void
    {
        $this->jawab($this->soalPaket[0], [$this->pilihanBenar($this->soalPaket[0])]);
        $this->jawab($this->soalPaket[1], [$this->pilihanSalah($this->soalPaket[1])]);

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertSame('1.00', $this->peserta->fresh()->skor);
    }

    public function test_pilihan_ganda_kompleks_dinilai_proporsional(): void
    {
        $soal = $this->soalPgk();
        $kunci = $soal->pilihan()->where('benar', true)->pluck('id')->all();

        // Dua dari dua kunci dipilih, tidak ada yang salah ikut dipilih.
        $this->jawab($soal, $kunci);

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertSame('4.00', Jawaban::where('soal_id', $soal->id)->first()->skor);
    }

    public function test_memilih_satu_kunci_saja_dapat_separuh(): void
    {
        $soal = $this->soalPgk();
        $kunci = $soal->pilihan()->where('benar', true)->pluck('id')->all();

        $this->jawab($soal, [$kunci[0]]);

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertSame('2.00', Jawaban::where('soal_id', $soal->id)->first()->skor);
    }

    public function test_ikut_memilih_yang_salah_mengurangi_perolehan(): void
    {
        $soal = $this->soalPgk();
        $kunci = $soal->pilihan()->where('benar', true)->pluck('id')->all();
        $salah = $soal->pilihan()->where('benar', false)->value('id');

        $this->jawab($soal, [...$kunci, $salah]);

        PenilaiOtomatis::hitung($this->peserta);

        // 2 benar dibagi (2 kunci + 1 salah), dikali bobot 4.
        $this->assertSame('2.67', Jawaban::where('soal_id', $soal->id)->first()->skor);
    }

    public function test_mencentang_semua_pilihan_tidak_dapat_penuh(): void
    {
        $soal = $this->soalPgk();

        $this->jawab($soal, $soal->pilihan()->pluck('id')->all());

        PenilaiOtomatis::hitung($this->peserta);

        // 2 benar dibagi (2 kunci + 2 salah), dikali bobot 4.
        $this->assertSame('2.00', Jawaban::where('soal_id', $soal->id)->first()->skor);
    }

    public function test_tidak_ada_nilai_minus(): void
    {
        $soal = $this->soalPgk();
        $salah = $soal->pilihan()->where('benar', false)->pluck('id')->all();

        $this->jawab($soal, $salah);

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertSame('0.00', Jawaban::where('soal_id', $soal->id)->first()->skor);
    }

    public function test_nilai_akhir_dihitung_dari_total_bobot(): void
    {
        foreach ($this->soalPaket as $soal) {
            $this->jawab($soal, [$this->pilihanBenar($soal)]);
        }

        PenilaiOtomatis::hitung($this->peserta);

        $this->peserta->refresh();

        $this->assertSame('3.00', $this->peserta->skor);
        $this->assertSame('100.00', $this->peserta->nilai);
    }

    public function test_nilai_belum_keluar_selama_masih_ada_esai_yang_belum_dikoreksi(): void
    {
        $esai = $this->soalEsai();

        foreach ($this->soalPaket as $soal) {
            $this->jawab($soal, [$this->pilihanBenar($soal)]);
        }

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $esai->id,
            'teks' => 'Jawaban esai yang belum dikoreksi.',
            'versi_lokal' => 1,
        ]);

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertNull($this->peserta->fresh()->nilai);

        Jawaban::where('soal_id', $esai->id)->update(['skor' => 5]);
        PenilaiOtomatis::hitung($this->peserta);

        $this->peserta->refresh();

        $this->assertSame('8.00', $this->peserta->skor);
        // Total bobot tiga soal pilihan ganda ditambah esai berbobot sepuluh.
        $this->assertSame('61.54', $this->peserta->nilai);
    }

    public function test_esai_yang_tidak_dijawab_tetap_dianggap_perlu_dikoreksi(): void
    {
        $this->soalEsai();

        foreach ($this->soalPaket as $soal) {
            $this->jawab($soal, [$this->pilihanBenar($soal)]);
        }

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertNull($this->peserta->fresh()->nilai, 'Guru tetap harus memberi nol secara sadar.');
    }

    public function test_pg_kategori_benar_dapat_bobot_penuh_salah_dapat_nol(): void
    {
        $benar = $this->soalKategori(0);
        $salah = $this->soalKategori(1);

        $this->jawab($benar, [$this->pilihanBenar($benar)]);
        $this->jawab($salah, [$this->pilihanSalah($salah)]);

        PenilaiOtomatis::hitung($this->peserta);

        $this->assertSame('1.00', Jawaban::where('soal_id', $benar->id)->first()->skor);
        $this->assertSame('0.00', Jawaban::where('soal_id', $salah->id)->first()->skor);
    }

    private function soalKategori(int $kunci): Soal
    {
        $soal = PenulisSoal::tulis(new Soal([
            'sekolah_id' => $this->guru->sekolah_id,
            'pembuat_id' => $this->guru->id,
        ]), [
            'mapel_id' => $this->mapel->id,
            'jenis' => 'kategori',
            'teks' => 'Pernyataan nomor '.$kunci,
            'kunci' => $kunci,
            'bobot' => 1,
        ]);

        $this->paket->soal()->attach($soal->id, ['urutan' => 80 + $kunci, 'bobot' => 1]);

        return $soal;
    }

    private function jawab(Soal $soal, array $pilihanIds): void
    {
        Jawaban::updateOrCreate(
            ['peserta_id' => $this->peserta->id, 'soal_id' => $soal->id],
            ['pilihan_ids' => $pilihanIds, 'versi_lokal' => 1],
        );
    }

    private function soalPgk(): Soal
    {
        $soal = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'pgk',
            'teks' => 'Manakah yang termasuk bilangan prima?',
            'bobot' => 4,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        foreach ([['2', true], ['4', false], ['5', true], ['9', false]] as $urut => [$teks, $benar]) {
            $soal->pilihan()->create(['urutan' => $urut, 'teks' => $teks, 'benar' => $benar]);
        }

        $this->paket->soal()->attach($soal->id, ['urutan' => 90, 'bobot' => 4]);

        return $soal;
    }

    private function soalEsai(): Soal
    {
        $soal = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 10,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $this->paket->soal()->attach($soal->id, ['urutan' => 91, 'bobot' => 10]);

        return $soal;
    }
}
