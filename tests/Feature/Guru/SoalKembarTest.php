<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\Soal;
use App\Models\Stimulus;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Soal yang isinya sama persis tidak tersimpan dua kali di satu paket,
// keputusan pemilik produk 19 November 2026. Penyebab paling mungkin di
// server: balasan simpan hilang di jaringan lemah, layar menulis belum
// terkirim, dan guru menekan lagi.
class SoalKembarTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $paket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->paket = $this->buatPaketDraf();
    }

    public function test_soal_yang_dikirim_dua_kali_tersimpan_sekali(): void
    {
        $this->tulis()->assertSessionHas('berhasil', 'Soal tersimpan.');
        $this->tulis(['teks' => 'Soal lain', 'pilihan' => ['1', '2'], 'kunci' => 0]);

        $this->tulis()->assertSessionHas('berhasil', 'Soal ini sudah tersimpan di nomor 1.');

        $this->assertSame(2, $this->paket->soal()->count());
        $this->assertSame(2, Soal::count(), 'Baris salinannya tidak tertinggal.');
    }

    public function test_soal_yang_berbeda_sedikit_tetap_tersimpan(): void
    {
        $cerita = Stimulus::create(['paket_id' => $this->paket->id, 'teks' => 'Ani pergi ke pasar.']);

        $this->tulis(['teks' => 'Hasil 7+8 adalah']);
        $this->tulis(['teks' => 'Hasil 7-8 adalah'])->assertSessionHas('berhasil', 'Soal tersimpan.');
        $this->tulis(['teks' => 'Hasil 7+8 adalah', 'kunci' => 0]);
        $this->tulis(['teks' => 'Hasil 7+8 adalah', 'pilihan' => ['54', '57']]);
        $this->tulis(['teks' => 'Hasil 7+8 adalah', 'stimulus_id' => $cerita->id]);
        $this->tulis(['teks' => 'Hasil 7+8 adalah', 'jenis' => 'esai', 'pilihan' => [], 'kunci' => null]);

        $this->assertSame(6, $this->paket->soal()->count());
    }

    public function test_spasi_berlebih_tetap_terbaca_kembar(): void
    {
        $this->tulis();
        $this->tulis(['teks' => '  Berapakah  hasil dari 7 dikali 8? ', 'pilihan' => ['54 ', ' 56']])
            ->assertSessionHas('berhasil', 'Soal ini sudah tersimpan di nomor 1.');

        $this->assertSame(1, $this->paket->soal()->count());
    }

    public function test_soal_sama_di_paket_lain_tetap_tersimpan(): void
    {
        $lain = $this->buatPaketDraf(['nama' => 'UTS Matematika']);
        $this->tulis(paket: $lain);

        $this->tulis()->assertSessionHas('berhasil', 'Soal tersimpan.');

        $this->assertSame(1, $this->paket->soal()->count());
    }

    public function test_impor_berkas_yang_sama_dua_kali_melewati_yang_sudah_ada(): void
    {
        $isi = [
            ['jenis' => 'pg', 'teks' => 'Pertama', 'pilihan' => ['Ya', 'Tidak'], 'kunci' => 0, 'cerita' => 'Ani pergi ke pasar.'],
            ['jenis' => 'pg', 'teks' => 'Kedua', 'pilihan' => ['Ya', 'Tidak'], 'kunci' => 1, 'cerita' => 'Ani pergi ke pasar.'],
            ['jenis' => 'pg', 'teks' => 'Lepas', 'pilihan' => ['Ya', 'Tidak'], 'kunci' => 0],
        ];

        $this->impor($isi)->assertSessionHas('berhasil', '3 soal sudah masuk paket.');
        $this->impor([...$isi, ['jenis' => 'pg', 'teks' => 'Baru', 'pilihan' => ['Ya', 'Tidak'], 'kunci' => 0, 'cerita' => 'Ani pergi ke pasar.']])
            ->assertSessionHas('berhasil', '1 soal sudah masuk paket. 3 soal dilewati karena sudah ada.');

        $this->assertSame(4, $this->paket->soal()->count());
        $this->assertSame(1, $this->paket->stimulus()->count(), 'Cerita yang sama dipakai ulang.');
        $this->assertSame(3, $this->paket->soal()->whereNotNull('stimulus_id')->count());
    }

    public function test_impor_yang_semuanya_sudah_ada(): void
    {
        $isi = [['jenis' => 'pg', 'teks' => 'Pertama', 'pilihan' => ['Ya', 'Tidak'], 'kunci' => 0, 'cerita' => 'Bacaan.']];

        $this->impor($isi);
        $this->impor($isi)->assertSessionHas('berhasil', 'Semua soal di berkas itu sudah ada di paket ini.');

        $this->assertSame(1, $this->paket->soal()->count());
        $this->assertSame(1, $this->paket->stimulus()->count());
    }

    public function test_ambil_dari_bank_melewati_soal_yang_sudah_ada(): void
    {
        $asal = $this->buatPaketDraf(['nama' => 'UAS Matematika Kelas X', 'tingkat' => 10]);
        $satu = SoalDalamPaket::tulis($asal, $this->guru, $this->isianPilihanGanda());
        $dua = SoalDalamPaket::tulis($asal, $this->guru, $this->isianPilihanGanda(['teks' => 'Soal kedua']));

        $this->ambil([$satu->id])->assertSessionHas('berhasil', '1 soal diambil dari bank.');
        $this->ambil([$satu->id, $dua->id])->assertSessionHas('berhasil', '1 soal diambil dari bank. 1 soal dilewati karena sudah ada.');

        $this->assertSame(2, $this->paket->soal()->count());
    }

    public function test_tombol_salin_tetap_membuat_salinan(): void
    {
        $this->tulis();
        $soal = $this->paket->soal()->first();

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/soal/'.$soal->id.'/salin');

        $this->assertSame(2, $this->paket->soal()->count());
    }

    // Perintah sekali jalan untuk soal kembar yang sudah terlanjur ada di
    // server sebelum penjaga di atas dipasang.
    public function test_perintah_menghapus_soal_kembar_di_paket_draf(): void
    {
        $satu = $this->soalLangsung();
        $this->soalLangsung(['teks' => 'Soal lain']);
        $kembar = $this->soalLangsung();

        $this->artisan('ujian:hapus-soal-kembar')->assertSuccessful();

        $sisa = $this->paket->soal()->orderBy('paket_soal.urutan')->get();

        $this->assertSame([$satu->id, $sisa[1]->id], $sisa->pluck('id')->all());
        $this->assertSame([1, 2], $sisa->pluck('pivot.urutan')->all(), 'Nomornya rapat lagi.');
        $this->assertNull(Soal::find($kembar->id), 'Barisnya ikut terhapus.');
    }

    // Tanda tidak diacak berarti tempatnya dipilih guru, jadi yang bertanda
    // yang disimpan.
    public function test_perintah_menyimpan_soal_yang_tidak_diacak(): void
    {
        $satu = $this->soalLangsung();
        $kembar = $this->soalLangsung();
        $this->paket->soal()->updateExistingPivot($kembar->id, ['tetap' => true]);

        $this->artisan('ujian:hapus-soal-kembar')->assertSuccessful();

        $this->assertSame([$kembar->id], $this->paket->soal()->pluck('soal.id')->all());
        $this->assertNull(Soal::find($satu->id));
    }

    // Unggah ulang berkas Excel dulu membuat cerita kedua bertulisan sama.
    public function test_perintah_menghapus_cerita_yang_jadi_kosong(): void
    {
        $cerita = Stimulus::create(['paket_id' => $this->paket->id, 'teks' => 'Ani pergi ke pasar.']);
        $ulang = Stimulus::create(['paket_id' => $this->paket->id, 'teks' => 'Ani pergi ke pasar.']);
        $this->soalLangsung(['stimulus_id' => $cerita->id]);
        $this->soalLangsung(['stimulus_id' => $ulang->id]);

        $this->artisan('ujian:hapus-soal-kembar')->assertSuccessful();

        $this->assertSame(1, $this->paket->soal()->count());
        $this->assertSame([$cerita->id], $this->paket->stimulus()->pluck('id')->all());
    }

    public function test_perintah_tidak_menyentuh_paket_terkunci_dan_lihat_saja(): void
    {
        $this->soalLangsung();
        $this->soalLangsung();
        $terkunci = $this->buatPaketDraf(['nama' => 'UTS Matematika']);
        SoalDalamPaket::tulis($terkunci, $this->guru, $this->isianPilihanGanda());
        SoalDalamPaket::tulis($terkunci, $this->guru, $this->isianPilihanGanda());
        $terkunci->update(['status' => 'terkunci']);

        $this->artisan('ujian:hapus-soal-kembar --lihat-saja')
            ->expectsOutputToContain('UAS Ganjil Matematika')
            ->expectsOutputToContain('UTS Matematika')
            ->assertSuccessful();

        $this->assertSame(2, $this->paket->soal()->count());

        $this->artisan('ujian:hapus-soal-kembar')->assertSuccessful();

        $this->assertSame(1, $this->paket->soal()->count());
        $this->assertSame(2, $terkunci->soal()->count());
    }

    // Paket yang sudah disetor tidak bisa ditambah soalnya oleh guru, jadi
    // yang jadi kurang dikembalikan ke draf dengan catatan, sama dengan
    // tombol Kembalikan milik operator.
    public function test_paket_diajukan_yang_jadi_kurang_dikembalikan_ke_guru(): void
    {
        $this->soalLangsung();
        $this->soalLangsung(['teks' => 'Soal lain']);
        $this->soalLangsung();
        $this->paket->update(['status' => 'diajukan', 'jumlah_soal_ditulis' => 3]);

        $this->artisan('ujian:hapus-soal-kembar')
            ->expectsOutputToContain('dikembalikan ke guru')
            ->assertSuccessful();

        $this->paket->refresh();

        $this->assertSame('draf', $this->paket->status);
        $this->assertSame('Ada 1 soal kembar yang dihapus. Tulis 3 soal dulu, baru 2.', $this->paket->catatan_panitia);
        $this->assertTrue($this->paket->dikembalikan(), 'Guru mendapat pop up dikembalikan.');
    }

    public function test_paket_diajukan_yang_masih_cukup_tetap_diajukan(): void
    {
        $this->soalLangsung();
        $this->soalLangsung(['teks' => 'Soal lain']);
        $this->soalLangsung();
        $this->paket->update(['status' => 'diajukan', 'jumlah_soal_ditulis' => 2, 'jumlah_soal_dikerjakan' => 2]);

        $this->artisan('ujian:hapus-soal-kembar')->assertSuccessful();

        $this->paket->refresh();

        $this->assertSame('diajukan', $this->paket->status);
        $this->assertNull($this->paket->catatan_panitia);
    }

    // Dengan lihat saja tidak ada yang berubah, tetapi keluarannya sudah
    // menyebut paket yang akan dikembalikan.
    public function test_lihat_saja_menyebut_paket_yang_akan_dikembalikan(): void
    {
        $this->soalLangsung();
        $this->soalLangsung();
        $this->paket->update(['status' => 'diajukan', 'jumlah_soal_ditulis' => 2]);

        $this->artisan('ujian:hapus-soal-kembar --lihat-saja')
            ->expectsOutputToContain('akan dikembalikan ke guru')
            ->assertSuccessful();

        $this->assertSame('diajukan', $this->paket->refresh()->status);
    }

    private function soalLangsung(array $ganti = []): Soal
    {
        return SoalDalamPaket::tulis($this->paket, $this->guru, $this->isianPilihanGanda($ganti));
    }

    private function tulis(array $ganti = [], ?PaketUjian $paket = null): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.($paket ?? $this->paket)->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Berapakah hasil dari 7 dikali 8?',
            'pilihan' => ['54', '56'],
            'kunci' => 1,
            ...$ganti,
        ]);
    }

    private function impor(array $soal): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/impor', ['soal' => $soal]);
    }

    private function ambil(array $idSoal): TestResponse
    {
        return $this->actingAs($this->guru)
            ->from('/guru/paket/'.$this->paket->id.'/bank')
            ->post('/guru/paket/'.$this->paket->id.'/bank', ['soal' => $idSoal]);
    }
}
