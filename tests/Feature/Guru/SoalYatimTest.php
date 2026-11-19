<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\PilihanSoal;
use App\Models\SesiUjian;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Tombol keluarkan soal dulu hanya melepas kaitannya ke paket. Baris soalnya
// tinggal selamanya tanpa terlihat layar manapun, dan karena baris itu masih
// mencatat nama gambarnya, pembersih mingguan menyangka gambarnya masih
// dipakai lalu menyimpannya selamanya juga.
class SoalYatimTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $paket;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->siapkanGuru();
        $this->paket = $this->buatPaketDraf();
    }

    // Sejak 19 November 2026 soalnya baru dihapus saat soal berikutnya
    // dikeluarkan atau saat penyapu mingguan jalan, supaya Urungkan bisa
    // memasangnya lagi. Yang tetap dijaga: soal itu tidak tinggal selamanya.
    public function test_soal_yang_dikeluarkan_dari_paket_draf_benar_benar_terhapus(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar')[0];
        $this->paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->keluarkan($soal)->assertSessionHasNoErrors();
        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        $this->assertNull(Soal::find($soal->id), 'Soal yang dikeluarkan harus ikut terhapus.');
        $this->assertSame(0, PilihanSoal::where('soal_id', $soal->id)->count());
    }

    // Nomor soal di alamat dulu tidak dicocokkan dengan paketnya, jadi guru bisa
    // menghapus soal yatim milik sekolah lain lewat paket drafnya sendiri.
    // Audit 9 Oktober 2026.
    public function test_soal_yang_bukan_milik_paket_ini_ditolak(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar')[0];

        $this->keluarkan($soal)->assertNotFound();

        $this->assertNotNull(Soal::find($soal->id));
    }

    public function test_soal_yang_masih_dipakai_paket_lain_dibiarkan(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar')[0];
        $this->paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $lain = $this->buatPaketDraf(['nama' => 'UTS Ganjil Matematika']);
        $lain->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->keluarkan($soal);

        $this->assertNotNull(Soal::find($soal->id), 'Soal yang masih dipakai paket lain tidak boleh hilang.');
        $this->assertSame(1, $lain->soal()->count());
    }

    // Tanpa penjaga ini, menghapus soal yang pernah dijawab ditolak database
    // karena jawaban.soal_id memakai RESTRICT, dan guru melihat galat.
    public function test_soal_yang_sudah_pernah_dijawab_dibiarkan(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar')[0];
        $this->paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);
        $this->jawabSekali($soal);

        $this->keluarkan($soal)->assertSessionHasNoErrors();

        $this->assertNotNull(Soal::find($soal->id), 'Soal yang sudah dijawab tidak boleh hilang.');
        $this->assertSame(0, $this->paket->soal()->count(), 'Tapi tetap keluar dari paketnya.');
    }

    // Inilah kebocoran yang menumpuk: gambarnya baru bebas sesudah baris
    // pemiliknya hilang, jadi urutannya soal dulu baru gambar.
    public function test_gambar_ikut_bebas_sesudah_soalnya_terhapus(): void
    {
        $this->actingAs($this->guru)->post(
            '/guru/paket/'.$this->paket->id.'/soal',
            $this->isianPilihanGanda(['gambar' => UploadedFile::fake()->image('rumus.png', 400, 300)]),
        );

        $soal = $this->paket->soal()->firstOrFail();
        $gambar = $soal->gambar;
        Storage::disk('public')->assertExists($gambar);

        $this->keluarkan($soal);

        $this->travel(2)->days();
        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        Storage::disk('public')->assertMissing($gambar);
    }

    // Soal yatim dari sebelum perbaikan ini tidak punya paket lagi, jadi tidak
    // akan tersentuh jalur keluarkan soal. Penyapu mingguan yang membereskannya.
    public function test_soal_yatim_lama_ikut_disapu_penyapu_mingguan(): void
    {
        $yatim = $this->isiBankSoal(1, 'Peninggalan')[0];
        $dipakai = $this->isiBankSoal(1, 'Terpakai')[0];
        $this->paket->soal()->attach($dipakai->id, ['urutan' => 1, 'bobot' => 1]);

        $this->artisan('ujian:bersihkan-gambar')->assertSuccessful();

        $this->assertNull(Soal::find($yatim->id), 'Soal tanpa paket harus tersapu.');
        $this->assertNotNull(Soal::find($dipakai->id), 'Soal yang masih dipakai paket tidak boleh tersapu.');
    }

    private function keluarkan(Soal $soal)
    {
        return $this->actingAs($this->guru)
            ->delete('/guru/paket/'.$this->paket->id.'/soal/'.$soal->id);
    }

    private function jawabSekali(Soal $soal): void
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => now()->subHours(3),
            'jadwal_selesai' => now()->subHours(1),
            'status' => 'ditutup',
            'token' => '482913',
        ]);

        $peserta = $sesi->peserta()->create([
            'siswa_id' => $this->guru->id,
            'paket_id' => $this->paket->id,
            'status' => 'dikumpulkan',
            'hadir' => true,
        ]);

        $peserta->jawaban()->create([
            'soal_id' => $soal->id,
            'pilihan_ids' => [$soal->pilihan()->firstOrFail()->id],
            'versi_lokal' => 1,
        ]);
    }
}
