<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// PRD bagian 9.5: siswa yang pindah perangkat mengambil jawaban terakhirnya
// dari server. Tanpa itu perangkat baru mulai dari nomor versi satu, dan
// server diam diam mengabaikan setiap jawaban yang diganti di sana.
class PindahPerangkatTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_mulai_pertama_kali_belum_membawa_jawaban(): void
    {
        $this->assertSame([], $this->mulaiUjian()['jawaban']);
    }

    public function test_perangkat_baru_menerima_jawaban_yang_sudah_tersimpan(): void
    {
        $lama = $this->mulaiUjian();
        $soal = $this->soalPaket[0];
        $pilihan = $this->pilihanSalah($soal);

        $this->kirimSinkron($lama['token_sesi'], [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$pilihan],
            'ragu' => true,
            'versi_lokal' => 5,
        ]])->assertOk();

        $this->izinkanMasukUlang();
        $baru = $this->mulaiUjian();

        $this->assertSame([[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$pilihan],
            'teks' => null,
            'ragu' => true,
            'versi_lokal' => 5,
        ]], $baru['jawaban']);
    }

    // Sesudah dikumpulkan lalu dibuka kembali, tiap jawaban sudah punya skor.
    // Skor itu membocorkan benar atau salahnya, jadi tidak boleh ikut.
    public function test_jawaban_yang_dibawa_tidak_membocorkan_skor(): void
    {
        $lama = $this->mulaiUjian();
        $soal = $this->soalPaket[0];

        $this->kirimSinkron($lama['token_sesi'], [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 1,
        ]], 'kumpulkan')->assertOk();

        $this->peserta->forceFill(['status' => 'mengerjakan', 'token_sesi' => null])->save();

        $baru = $this->mulaiUjian();

        $this->assertSame(['soal_id', 'pilihan_ids', 'teks', 'ragu', 'versi_lokal'], array_keys($baru['jawaban'][0]));
        $this->assertStringNotContainsString('skor', json_encode($baru));
    }

    public function test_jawaban_yang_diganti_di_perangkat_baru_diterima(): void
    {
        $lama = $this->mulaiUjian();
        $soal = $this->soalPaket[0];

        $this->kirimSinkron($lama['token_sesi'], [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanSalah($soal)],
            'ragu' => false,
            'versi_lokal' => 5,
        ]]);

        $this->izinkanMasukUlang();
        $baru = $this->mulaiUjian();

        // Perangkat baru melanjutkan nomor versi dari jawaban yang dia terima.
        $versi = $baru['jawaban'][0]['versi_lokal'] + 1;

        $this->kirimSinkron($baru['token_sesi'], [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => $versi,
        ]])->assertOk();

        $this->assertSame(
            [$this->pilihanBenar($soal)],
            $this->peserta->jawaban()->where('soal_id', $soal->id)->first()->pilihan_ids,
        );
    }
}
