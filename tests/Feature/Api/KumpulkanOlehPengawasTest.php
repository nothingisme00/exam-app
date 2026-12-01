<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Support\KumpulkanPeserta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Siswa yang sudah selesai menjawab lalu terlempar dari halaman ujian cukup
// bilang ke pengawas. Dia tidak perlu masuk lagi hanya untuk menekan
// Kumpulkan. Siswa yang HP-nya mati saat waktu habis ikut dikumpulkan waktu
// sesinya ditutup, kalau tidak dia tertahan tanpa nilai selamanya.
class KumpulkanOlehPengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    private function kumpulkanOleh(Pengguna $orang, ?PesertaUjian $peserta = null)
    {
        return $this->actingAs($orang)
            ->postJson('/api/pengawas/peserta/'.($peserta ?? $this->peserta)->id.'/kumpulkan');
    }

    public function test_pengawas_mengumpulkan_ujian_siswa_yang_terlempar(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];
        $soal = $this->soalPaket[0];

        $this->kirimSinkron($token, [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 1,
        ]])->assertOk();

        $this->kumpulkanOleh($this->guru)->assertOk()->assertJsonPath('status', 'dikumpulkan');

        $this->peserta->refresh();

        $this->assertSame('dikumpulkan', $this->peserta->status);
        $this->assertNotNull($this->peserta->dikumpulkan_pada);
        $this->assertSame($this->guru->id, $this->peserta->dikumpulkan_oleh_id);
        $this->assertEquals(1.0, (float) $this->peserta->skor, 'Jawaban yang sudah tersimpan di server ikut dinilai.');
    }

    public function test_perangkat_siswa_berhenti_sesudah_dikumpulkan_pengawas(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];

        $this->kumpulkanOleh($this->guru)->assertOk();

        $this->kirimSinkron($token, [])->assertStatus(422)->assertJson(['kode' => 'sudah_dikumpulkan']);

        // Siswa yang tetap menekan Kumpulkan di perangkatnya diterima tanpa
        // mengubah apapun, karena mengumpulkan wajib idempoten.
        $this->kirimSinkron($token, [], 'kumpulkan')->assertOk()->assertJsonPath('status', 'dikumpulkan');

        $this->assertSame($this->guru->id, $this->peserta->fresh()->dikumpulkan_oleh_id);
    }

    // Kalau dibalas berhasil, HP menghapus jawaban yang belum pernah sampai ke
    // server. Penolakan membuat HP menyimpannya dan menyuruh memanggil
    // pengawas, lalu Buka kembali mengirimnya.
    public function test_jawaban_baru_sesudah_dikumpulkan_pengawas_ditolak(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];
        $this->kumpulkanOleh($this->guru)->assertOk();

        $soal = $this->soalPaket[1];
        $this->kirimSinkron($token, [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 1,
        ]], 'kumpulkan')->assertStatus(422)->assertJson(['kode' => 'sudah_dikumpulkan']);

        $this->assertSame(0, $this->peserta->jawaban()->count());
    }

    public function test_kiriman_ulang_jawaban_yang_sudah_tersimpan_tetap_diterima(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];
        $soal = $this->soalPaket[0];
        $jawaban = [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 2,
        ]];

        $this->kirimSinkron($token, $jawaban, 'kumpulkan')->assertOk();
        $this->kirimSinkron($token, $jawaban, 'kumpulkan')->assertOk()->assertJsonPath('status', 'dikumpulkan');
    }

    public function test_menekan_dua_kali_tidak_mengubah_apapun(): void
    {
        $this->mulaiUjian();

        $this->kumpulkanOleh($this->guru)->assertOk();
        $waktu = $this->peserta->fresh()->dikumpulkan_pada;

        $this->kumpulkanOleh($this->operator)->assertOk()->assertJsonPath('status', 'dikumpulkan');

        $this->peserta->refresh();

        $this->assertSame($this->guru->id, $this->peserta->dikumpulkan_oleh_id);
        $this->assertEquals($waktu, $this->peserta->dikumpulkan_pada);
    }

    // Pengawas, penutup otomatis, dan HP siswa bisa menutup pada detik yang
    // sama, masing masing memegang salinan peserta yang dibaca sebelum yang
    // lain menyimpan. Salinan basi tidak boleh menilai ulang atau
    // mengosongkan pengumpulnya.
    public function test_salinan_basi_tidak_menimpa_pengumpul(): void
    {
        $this->mulaiUjian();
        $basi = $this->peserta->fresh();

        $this->kumpulkanOleh($this->guru)->assertOk();
        $waktu = $this->peserta->fresh()->dikumpulkan_pada;

        $this->travel(5)->seconds();
        KumpulkanPeserta::tutup($basi);

        $this->peserta->refresh();

        $this->assertSame($this->guru->id, $this->peserta->dikumpulkan_oleh_id);
        $this->assertEquals($waktu, $this->peserta->dikumpulkan_pada);
        $this->assertSame('dikumpulkan', $basi->status, 'Pemanggil ikut membaca keadaan terbaru.');
    }

    public function test_guru_yang_bukan_pengawas_ruang_itu_ditolak(): void
    {
        $this->mulaiUjian();
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->kumpulkanOleh($lain)->assertForbidden();

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    public function test_setelah_sesi_ditutup_hanya_operator_yang_boleh(): void
    {
        $this->mulaiUjian();
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->kumpulkanOleh($this->guru)->assertForbidden();
        $this->kumpulkanOleh($this->operator)->assertOk();

        $this->assertSame($this->operator->id, $this->peserta->fresh()->dikumpulkan_oleh_id);
    }

    public function test_siswa_yang_belum_mulai_tidak_bisa_dikumpulkan(): void
    {
        $this->kumpulkanOleh($this->guru)->assertStatus(422);

        $this->assertSame('belum_masuk', $this->peserta->fresh()->status);
    }

    public function test_buka_kembali_menghapus_penanda_pengumpul(): void
    {
        $this->mulaiUjian();
        $this->kumpulkanOleh($this->guru)->assertOk();

        $this->actingAs($this->operator)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'salah_tekan_kumpulkan'],
        )->assertOk();

        $this->assertNull($this->peserta->fresh()->dikumpulkan_oleh_id);
    }

    public function test_papan_pantau_menyebut_jumlah_soal_dan_pengumpulnya(): void
    {
        $this->mulaiUjian();
        $this->kumpulkanOleh($this->guru)->assertOk();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.jumlah_soal', 3)
            ->assertJsonPath('peserta.0.dikumpulkan_oleh', $this->guru->nama)
            ->assertJsonPath('peserta.0.ruangan', 'Ruang 3');
    }

    public function test_menutup_sesi_mengumpulkan_siswa_yang_waktunya_sudah_habis(): void
    {
        $habis = $this->pesertaMengerjakan('Andi', now()->subMinutes(5));
        $masihJalan = $this->pesertaMengerjakan('Bayu', now()->addMinutes(20));

        // Baru lewat beberapa detik. Kiriman terakhir perangkatnya mungkin
        // masih di jalan, jadi belum boleh ditutup dari server.
        $baruLewat = $this->pesertaMengerjakan('Citra', now()->subSeconds(20));

        // Operator, karena pengawas baru bisa menutup sesudah siswa terakhir
        // selesai, sedangkan Bayu masih mengerjakan.
        $this->actingAs($this->operator)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/tutup')
            ->assertSessionHas('berhasil', fn ($pesan) => str_contains($pesan, '1 siswa'));

        $habis->refresh();

        $this->assertSame('dikumpulkan', $habis->status);
        $this->assertNull($habis->dikumpulkan_oleh_id, 'Waktu habis sama dengan yang dilakukan perangkat sendiri.');
        $this->assertNotNull($habis->skor);

        $this->assertSame('mengerjakan', $masihJalan->fresh()->status);
        $this->assertSame('mengerjakan', $baruLewat->fresh()->status);
    }

    private function pesertaMengerjakan(string $nama, $waktuSelesai): PesertaUjian
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'nisn-'.strtolower($nama),
            'kata_sandi' => 'rahasia123',
        ]);

        return $this->sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'mengerjakan',
            'mulai_pada' => now()->subHour(),
            'waktu_selesai' => $waktuSelesai,
        ]);
    }
}
