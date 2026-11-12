<?php

namespace Tests\Feature\Api;

use App\Models\Jawaban;
use App\Support\KumpulkanPeserta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class KumpulkanUjianTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private string $tokenSesi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->tokenSesi = $this->mulaiUjian()['token_sesi'];
    }

    public function test_kumpulkan_menutup_pengerjaan_dan_menilai_pilihan_ganda(): void
    {
        $balasan = $this->kirimSinkron($this->tokenSesi, [
            $this->jawab(0, benar: true),
            $this->jawab(1, benar: false),
        ], 'kumpulkan');

        $balasan->assertOk()->assertJsonPath('status', 'dikumpulkan');

        $this->peserta->refresh();

        $this->assertSame('dikumpulkan', $this->peserta->status);
        $this->assertNotNull($this->peserta->dikumpulkan_pada);
        $this->assertSame('1.00', $this->peserta->skor, 'Satu benar dari tiga soal berbobot satu.');
        $this->assertFalse($this->peserta->dirilis, 'Nilai tidak muncul ke siswa sebelum dirilis.');
    }

    public function test_soal_yang_tidak_dijawab_mendapat_nol_bukan_minus(): void
    {
        $this->kirimSinkron($this->tokenSesi, [$this->jawab(0, benar: true)], 'kumpulkan');

        $this->assertSame('1.00', $this->peserta->fresh()->skor);
    }

    public function test_kumpulkan_dua_kali_tidak_mengubah_apapun(): void
    {
        $this->kirimSinkron($this->tokenSesi, [$this->jawab(0, benar: true)], 'kumpulkan')->assertOk();
        $waktu = $this->peserta->fresh()->dikumpulkan_pada;

        $this->travel(1)->minutes();

        // Jawaban baru yang tidak ikut disimpan tidak dibalas berhasil, supaya
        // perangkat tidak menghapusnya. Kiriman ulang yang sama persis tetap
        // berhasil, lihat KumpulkanOlehPengawasTest.
        $this->kirimSinkron($this->tokenSesi, [$this->jawab(1, benar: true)], 'kumpulkan')
            ->assertStatus(422)
            ->assertJson(['kode' => 'sudah_dikumpulkan']);

        $this->peserta->refresh();

        $this->assertSame($waktu->toIso8601String(), $this->peserta->dikumpulkan_pada->toIso8601String());
        $this->assertSame('1.00', $this->peserta->skor, 'Jawaban susulan setelah mengumpulkan diabaikan.');
    }

    // Penjaga idempoten di KumpulkanPeserta tidak pernah menilai ulang siswa
    // yang sudah berstatus dikumpulkan. Kalau status itu terlanjur tersimpan
    // lalu penilaiannya terputus, siswa itu tertahan tanpa nilai selamanya.
    public function test_penilaian_yang_terputus_tidak_meninggalkan_status_dikumpulkan(): void
    {
        $this->kirimSinkron($this->tokenSesi, [$this->jawab(0, benar: true)])->assertOk();

        // Diputus di tingkat query, karena skor ditulis massal tanpa lewat
        // event model.
        DB::listen(function ($query) {
            if (str_contains($query->sql, '"jawaban"') && ! str_starts_with($query->sql, 'select')) {
                throw new RuntimeException('Sambungan database terputus.');
            }
        });

        $this->assertThrows(fn () => KumpulkanPeserta::tutup($this->peserta->fresh()), RuntimeException::class);

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    public function test_sinkron_ditolak_setelah_dikumpulkan(): void
    {
        $this->kirimSinkron($this->tokenSesi, [], 'kumpulkan')->assertOk();

        $this->kirimSinkron($this->tokenSesi, [$this->jawab(0, benar: true)])
            ->assertStatus(422)
            ->assertJson(['kode' => 'sudah_dikumpulkan']);

        $this->assertSame(0, Jawaban::count());
    }

    public function test_skor_menghitung_bobot_tiap_soal(): void
    {
        $this->paket->soal()->updateExistingPivot($this->soalPaket[0]->id, ['bobot' => 5]);

        $this->kirimSinkron($this->tokenSesi, [$this->jawab(0, benar: true)], 'kumpulkan');

        $this->assertSame('5.00', $this->peserta->fresh()->skor);
    }

    private function jawab(int $nomor, bool $benar): array
    {
        $soal = $this->soalPaket[$nomor];

        return [
            'soal_id' => $soal->id,
            'pilihan_ids' => [$benar ? $this->pilihanBenar($soal) : $this->pilihanSalah($soal)],
            'ragu' => false,
            'versi_lokal' => 1,
        ];
    }
}
