<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

class PaketUjianTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
    }

    // Keputusan pemilik produk 21 September 2026: soal ditulis langsung di
    // dalam paket, tidak lagi lewat bank soal yang dipakai ulang. Menulis dan
    // memasukkannya ke paket jadi satu langkah.
    public function test_guru_menulis_soal_langsung_ke_dalam_paket(): void
    {
        $paket = $this->buatPaketDraf();

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Berapakah hasil dari 7 dikali 8?',
            'pilihan' => ['54', '56', '63', '48'],
            'kunci' => 1,
        ])->assertRedirect();

        $soal = $paket->soal()->firstOrFail();

        $this->assertSame('Berapakah hasil dari 7 dikali 8?', $soal->teks);
        $this->assertSame($this->mapel->id, $soal->mapel_id);
        $this->assertSame(1, $soal->pivot->urutan);
        $this->assertSame('56', $soal->pilihan()->where('benar', true)->value('teks'));
    }

    public function test_soal_berikutnya_dapat_nomor_urut_berikutnya(): void
    {
        $paket = $this->buatPaketDraf();

        $this->tulisSoal($paket, ['teks' => 'Soal pertama']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pgk',
            'teks' => 'Soal kedua, pilih semua yang benar',
            'pilihan' => ['Satu', 'Dua', 'Tiga'],
            'kunci' => [0, 2],
        ]);

        $isi = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertSame([1, 2], $isi->pluck('pivot.urutan')->all());
        $this->assertSame(
            ['Satu', 'Tiga'],
            $isi[1]->pilihan()->where('benar', true)->orderBy('urutan')->pluck('teks')->all(),
        );
    }

    // Guru tidak lagi menulis skor tertinggi esai sejak 12 Oktober 2026. Tiap
    // esai bernilai 10, dan bobot yang masih ikut terkirim diabaikan.
    public function test_soal_esai_masuk_paket_bernilai_sepuluh_tanpa_skor_tertinggi(): void
    {
        $paket = $this->buatPaketDraf();

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga beserta contohnya.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari keliling lingkaran.',
            'bobot' => 15,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $soal = $paket->soal()->orderBy('paket_soal.urutan')->get();

        $this->assertCount(2, $soal);

        foreach ($soal as $satu) {
            $this->assertSame('esai', $satu->jenis);
            $this->assertEquals(10, $satu->bobot);
            $this->assertEquals(10, $satu->pivot->bobot);
            $this->assertCount(0, $satu->pilihan);
        }
    }

    // Bobot dihitung otomatis saat operator mengunci, jadi guru hanya
    // mengatur urutan. Bobot yang ikut terkirim diabaikan.
    public function test_guru_mengatur_urutan_tanpa_menyentuh_bobot(): void
    {
        $paket = $this->buatPaketDraf();

        foreach (['Soal satu', 'Soal dua', 'Soal tiga'] as $teks) {
            $this->tulisSoal($paket, ['teks' => $teks]);
        }

        $soal = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->actingAs($this->guru)->put('/guru/paket/'.$paket->id.'/susun', [
            'soal' => [
                ['id' => $soal[2]->id, 'bobot' => 50],
                ['id' => $soal[0]->id],
                ['id' => $soal[1]->id],
            ],
        ])->assertSessionHas('berhasil');

        $urut = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertSame($soal[2]->id, $urut[0]->id);
        $this->assertEquals(1, $urut[0]->pivot->bobot);
    }

    public function test_susun_menyimpan_soal_yang_ditahan(): void
    {
        $paket = $this->buatPaketDraf();

        foreach (['Soal satu', 'Soal dua'] as $teks) {
            $this->tulisSoal($paket, ['teks' => $teks]);
        }

        $soal = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->actingAs($this->guru)->put('/guru/paket/'.$paket->id.'/susun', [
            'soal' => [
                ['id' => $soal[0]->id, 'tetap' => true],
                ['id' => $soal[1]->id, 'tetap' => false],
            ],
        ])->assertSessionHas('berhasil');

        $this->assertSame([true, false], $paket->soal()->orderBy('pivot_urutan')->get()->pluck('pivot.tetap')->all());
    }

    // Siswa selalu menerima soal satu cerita berurutan. Kalau di layar guru
    // terpencar, nomor yang disebut guru berbeda dengan nomor di layar siswa.
    public function test_soal_satu_cerita_disimpan_bersebelahan(): void
    {
        $paket = $this->buatPaketDraf();
        $cerita = $paket->stimulus()->create(['teks' => 'Bacaan pendek.']);

        $this->tulisSoal($paket, ['teks' => 'Cerita satu', 'stimulus_id' => $cerita->id]);
        $this->tulisSoal($paket, ['teks' => 'Lepas']);
        $this->tulisSoal($paket, ['teks' => 'Cerita dua', 'stimulus_id' => $cerita->id]);

        $soal = $paket->soal()->get()->keyBy('teks');

        $this->actingAs($this->guru)->put('/guru/paket/'.$paket->id.'/susun', [
            'soal' => [
                ['id' => $soal['Cerita dua']->id],
                ['id' => $soal['Lepas']->id],
                ['id' => $soal['Cerita satu']->id],
            ],
        ])->assertSessionHas('berhasil');

        $this->assertSame(
            ['Cerita dua', 'Cerita satu', 'Lepas'],
            $paket->soal()->orderBy('paket_soal.urutan')->pluck('teks')->all(),
        );
    }

    public function test_soal_cerita_baru_masuk_di_akhir_ceritanya(): void
    {
        $paket = $this->buatPaketDraf();
        $cerita = $paket->stimulus()->create(['teks' => 'Bacaan pendek.']);

        $this->tulisSoal($paket, ['teks' => 'Cerita satu', 'stimulus_id' => $cerita->id]);
        $this->tulisSoal($paket, ['teks' => 'Lepas']);
        $this->tulisSoal($paket, ['teks' => 'Cerita dua', 'stimulus_id' => $cerita->id]);

        $isi = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertSame(['Cerita satu', 'Cerita dua', 'Lepas'], $isi->pluck('teks')->all());
        $this->assertSame([1, 2, 3], $isi->pluck('pivot.urutan')->all());
    }

    // Paket yang ditulis sebelum 30 September bisa menyimpan soal cerita
    // terpencar. Layar tetap menampilkannya sebagai satu blok.
    public function test_layar_perakitan_menampilkan_cerita_lama_sebagai_satu_blok(): void
    {
        $paket = $this->buatPaketDraf();
        $cerita = $paket->stimulus()->create(['teks' => 'Bacaan pendek.']);

        foreach (['Cerita satu', 'Lepas', 'Cerita dua'] as $teks) {
            $this->tulisSoal($paket, ['teks' => $teks]);
        }

        // Keadaan lama: cerita dipasang sesudah soalnya berurutan terpencar.
        foreach ($paket->soal()->where('teks', 'like', 'Cerita%')->get() as $soal) {
            $soal->update(['stimulus_id' => $cerita->id]);
        }

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('soal.0.teks', 'Cerita satu')
                ->where('soal.1.teks', 'Cerita dua')
                ->where('soal.2.teks', 'Lepas')
                ->where('soal.0.tetap', false)
        );
    }

    public function test_paket_belum_bisa_diajukan_sebelum_target_operator_tercapai(): void
    {
        $paket = $this->buatPaketDraf(['jumlah_soal_ditulis' => 3, 'jumlah_soal_dikerjakan' => 2]);
        $this->tulisSoal($paket, ['teks' => 'Soal satu']);
        $this->tulisSoal($paket, ['teks' => 'Soal dua']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan')
            ->assertSessionHas('pesan', 'Tulis 3 soal dulu, baru 2.');

        $this->tulisSoal($paket, ['teks' => 'Soal tiga']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan')
            ->assertSessionHas('berhasil');
    }

    // Nomor soal yang meloncat membuat guru dan pengawas menyebut soal yang
    // berbeda dengan nomor yang sama saat ujian berlangsung.
    public function test_soal_yang_dikeluarkan_membuat_nomor_sisanya_rapat_lagi(): void
    {
        $paket = $this->buatPaketDraf();

        foreach (['Soal satu', 'Soal dua', 'Soal tiga'] as $teks) {
            $this->tulisSoal($paket, ['teks' => $teks]);
        }

        $tengah = $paket->soal()->orderBy('pivot_urutan')->get()[1];

        $this->actingAs($this->guru)
            ->delete('/guru/paket/'.$paket->id.'/soal/'.$tengah->id)
            ->assertSessionHas('berhasil');

        $sisa = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertSame([1, 2], $sisa->pluck('pivot.urutan')->all());
        $this->assertSame(['Soal satu', 'Soal tiga'], $sisa->pluck('teks')->all());
    }

    public function test_paket_kosong_tidak_bisa_diajukan(): void
    {
        $paket = $this->buatPaketDraf();

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan')
            ->assertSessionHas('pesan');

        $this->assertSame('draf', $paket->fresh()->status);
    }

    public function test_paket_berisi_soal_bisa_diajukan_ke_panitia(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['teks' => 'Soal satu']);
        $this->tulisSoal($paket, ['teks' => 'Soal dua']);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan')
            ->assertSessionHas('berhasil');

        $this->assertSame('diajukan', $paket->fresh()->status);
    }

    public function test_paket_yang_sudah_diajukan_tidak_bisa_diubah_guru(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->tulisSoal($paket, ['teks' => 'Soal selundupan'])->assertSessionHas('pesan');

        $this->assertCount(0, $paket->soal()->get());
    }

    public function test_paket_terkunci_ditampilkan_terkunci(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/PerakitanPaket')
                ->where('paket.status', 'terkunci')
                ->where('bisaDiubah', false)
        );
    }

    // Daftar soal di layar perakitan bisa dibuka untuk memeriksa kunci. Ini
    // layar guru pemilik paket, bukan perangkat siswa.
    public function test_layar_perakitan_mengirim_pilihan_beserta_kuncinya(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['pilihan' => ['54', '56'], 'kunci' => 1]);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('soal.0.pilihan', [['teks' => '54', 'benar' => false, 'tetap' => false], ['teks' => '56', 'benar' => true, 'tetap' => false]])
        );
    }

    private function tulisSoal(PaketUjian $paket, array $ganti = []): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Berapakah hasil dari 7 dikali 8?',
            'pilihan' => ['54', '56'],
            'kunci' => 1,
            ...$ganti,
        ]);
    }
}
