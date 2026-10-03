<?php

namespace Tests\Feature\Api;

use App\Models\Jawaban;
use App\Support\AnalisisButir;
use App\Support\BobotOtomatis;
use App\Support\PenilaiOtomatis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Guru menulis soal lebih banyak dari yang dikerjakan siswa. Kelebihannya jadi
// pengacak, jadi tiap siswa mendapat kumpulan berbeda tetapi sama banyaknya.
class SoalPengacakTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lima soal di paket, siswa mengerjakan tiga.
        $this->siapkanSesi(5);
        $this->paket->update(['jumlah_soal_ditulis' => 5, 'jumlah_soal_dikerjakan' => 3]);
        BobotOtomatis::terapkan($this->paket);
    }

    public function test_siswa_menerima_soal_sejumlah_yang_diatur_operator(): void
    {
        $balasan = $this->mulaiUjian();

        $this->assertCount(3, $balasan['soal']);
        $this->assertCount(3, $this->peserta->fresh()->soal_terpilih);
    }

    public function test_masuk_ulang_tidak_mengundi_ulang(): void
    {
        $pertama = collect($this->mulaiUjian()['soal'])->pluck('id')->sort()->values()->all();

        $this->izinkanMasukUlang();
        $kedua = collect($this->mulaiUjian()['soal'])->pluck('id')->sort()->values()->all();

        $this->assertSame($pertama, $kedua);
    }

    public function test_jawaban_untuk_soal_yang_tidak_diterima_diabaikan(): void
    {
        $balasan = $this->mulaiUjian();
        $diterima = collect($balasan['soal'])->pluck('id')->all();
        $luar = collect($this->soalPaket)->first(fn ($soal) => ! in_array($soal->id, $diterima, true));

        $this->kirimSinkron($balasan['token_sesi'], [[
            'soal_id' => $luar->id,
            'pilihan_ids' => [$this->pilihanBenar($luar)],
            'versi_lokal' => 1,
        ]]);

        $this->assertSame(0, Jawaban::where('soal_id', $luar->id)->count());
    }

    // Tiga soal dari lima, masing masing bernilai 100 / 3. Semua benar harus
    // tetap tepat 100, bukan 60 karena dua soal yang tidak diterima ikut
    // dihitung sebagai pembagi.
    public function test_semua_benar_bernilai_seratus(): void
    {
        $this->mulaiUjian();

        foreach ($this->peserta->fresh()->soal_terpilih as $id) {
            $soal = collect($this->soalPaket)->firstWhere('id', $id);

            Jawaban::create([
                'peserta_id' => $this->peserta->id,
                'soal_id' => $id,
                'pilihan_ids' => [$this->pilihanBenar($soal)],
                'versi_lokal' => 1,
            ]);
        }

        PenilaiOtomatis::hitung($this->peserta->fresh());

        $this->assertSame('100.00', $this->peserta->fresh()->nilai);
    }

    // Peserta dari sebelum ada soal pengacak tidak punya daftar soal
    // terpilih, dan tetap dinilai dari seluruh soal paket.
    public function test_peserta_lama_tanpa_daftar_terpilih_menerima_semua_soal(): void
    {
        $this->assertNull($this->peserta->soal_terpilih);
        $this->assertSame(5, $this->peserta->soalDikerjakan()->count());
    }

    public function test_analisis_butir_menghitung_dari_peserta_yang_menerima_soal(): void
    {
        $this->mulaiUjian();
        $this->peserta->fresh()->forceFill(['status' => 'dikumpulkan'])->save();

        $terpilih = $this->peserta->fresh()->soal_terpilih;
        $butir = collect(AnalisisButir::hitung($this->paket->fresh()));

        $luar = $butir->first(fn ($satu) => ! in_array($satu['soal_id'], $terpilih, true));

        // Tidak ada yang menerima soal ini, jadi kesukarannya nol dari nol
        // penerima, bukan nol dari satu peserta.
        $this->assertSame(0, $luar['jumlah_benar']);
        $this->assertCount(5, $butir);
    }
}
