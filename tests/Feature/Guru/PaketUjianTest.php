<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\PilihanSoal;
use App\Support\GambarSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    // Layar menahan tombol Kirim lewat soal/kirimPaket.js dengan aturan yang
    // sama. Guru yang menahan semua soal supaya urutannya tetap pernah lolos
    // dari layar lalu ditolak di sini tanpa tahu harus berbuat apa.
    public function test_soal_tidak_diacak_melebihi_yang_dikerjakan_tidak_bisa_diajukan(): void
    {
        $paket = $this->buatPaketDraf(['jumlah_soal_ditulis' => 3, 'jumlah_soal_dikerjakan' => 2]);

        foreach (['Soal satu', 'Soal dua', 'Soal tiga'] as $teks) {
            $this->tulisSoal($paket, ['teks' => $teks]);
        }

        foreach ($paket->soal()->pluck('soal.id') as $id) {
            $paket->soal()->updateExistingPivot($id, ['tetap' => true]);
        }

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan')
            ->assertSessionHas('pesan');

        $this->assertSame('draf', $paket->fresh()->status);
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
                ->where('soal.0.pilihan', [
                    ['teks' => '54', 'gambar' => null, 'gambar_nama' => null, 'benar' => false, 'tetap' => false],
                    ['teks' => '56', 'gambar' => null, 'gambar_nama' => null, 'benar' => true, 'tetap' => false],
                ])
        );
    }

    // Nomor di papan nomor diketuk, soalnya muncul lagi di formulir, lalu
    // disimpan di barisnya sendiri. Permintaan pemilik produk 16 Oktober 2026.
    public function test_guru_mengubah_soal_yang_sudah_ditulis(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['teks' => 'Soal satu']);
        $this->tulisSoal($paket, ['teks' => 'Soal dua']);
        $soal = $paket->soal()->orderBy('pivot_urutan')->firstOrFail();

        $this->ubahSoal($paket, $soal->id, [
            'teks' => 'Berapakah 6 dikali 9?',
            'pilihan' => ['54', '56', '63'],
            'kunci' => 0,
        ])->assertSessionHas('berhasil');

        $isi = $paket->soal()->orderBy('pivot_urutan')->get();

        $this->assertSame([$soal->id, 'Berapakah 6 dikali 9?'], [$isi[0]->id, $isi[0]->teks]);
        $this->assertSame(1, $isi[0]->pivot->urutan);
        $this->assertSame('54', $isi[0]->pilihan()->where('benar', true)->value('teks'));
        $this->assertSame(3, $isi[0]->pilihan()->count());
        $this->assertSame('Soal dua', $isi[1]->teks);
    }

    // Bobot di paket_soal ikut berganti, karena layar Kirim dan BobotOtomatis
    // membaca bobot esai dari sana.
    public function test_pilihan_ganda_yang_diubah_jadi_esai_bernilai_sepuluh(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket);
        $soal = $paket->soal()->firstOrFail();

        $this->ubahSoal($paket, $soal->id, ['jenis' => 'esai', 'teks' => 'Jelaskan perkalian.', 'kunci' => null])
            ->assertSessionHasNoErrors();

        $soal = $paket->soal()->firstOrFail();

        $this->assertSame('esai', $soal->jenis);
        $this->assertEquals(10, $soal->bobot);
        $this->assertEquals(10, $soal->pivot->bobot);
        $this->assertSame(0, $soal->pilihan()->count());
    }

    public function test_gambar_soal_tetap_diganti_atau_dibuang_saat_diubah(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['gambar' => UploadedFile::fake()->image('grafik.png', 400, 300)]);
        $soal = $paket->soal()->firstOrFail();
        $lama = $soal->gambar;

        $this->ubahSoal($paket, $soal->id, ['teks' => 'Tanpa menyentuh gambar']);
        $this->assertSame($lama, $soal->fresh()->gambar);

        $this->ubahSoal($paket, $soal->id, ['gambar' => UploadedFile::fake()->image('peta.png', 500, 300)]);
        $this->assertNotSame($lama, $soal->fresh()->gambar);
        $this->assertNotNull($soal->fresh()->gambar);

        $this->ubahSoal($paket, $soal->id, ['hapus_gambar' => true]);
        $this->assertNull($soal->fresh()->gambar);
    }

    // Gambar di pilihan jawaban, keputusan pemilik produk 19 November 2026.
    // Pilihan bergambar saja tetap disimpan dan boleh jadi kunci.
    public function test_pilihan_bergambar_saja_tersimpan_dan_bisa_jadi_kunci(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf();

        $this->tulisSoal($paket, [
            'pilihan' => ['Lingkaran', ''],
            'gambar_pilihan_baru' => [1 => UploadedFile::fake()->image('segitiga.png', 300, 300)],
            'kunci' => 1,
        ])->assertSessionHasNoErrors();

        $pilihan = $paket->soal()->firstOrFail()->pilihan()->orderBy('urutan')->get();

        $this->assertSame(['Lingkaran', ''], $pilihan->pluck('teks')->all());
        $this->assertNull($pilihan[0]->gambar);
        $this->assertTrue(GambarSoal::sah($pilihan[1]->gambar));
        $this->assertTrue((bool) $pilihan[1]->benar);
    }

    public function test_kunci_ke_pilihan_tanpa_tulisan_dan_gambar_ditolak(): void
    {
        $paket = $this->buatPaketDraf();

        $this->tulisSoal($paket, ['pilihan' => ['Lingkaran', 'Segitiga', ''], 'kunci' => 2])
            ->assertSessionHasErrors('kunci');
    }

    // Baris pilihan ditulis ulang tiap disimpan, jadi gambar lama dikirim
    // balik lewat namanya. Hanya nama milik soal itu yang diterima.
    public function test_gambar_pilihan_dipertahankan_diganti_atau_dibuang_saat_diubah(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['gambar_pilihan_baru' => [0 => UploadedFile::fake()->image('a.png', 300, 300)]]);
        $soal = $paket->soal()->firstOrFail();
        $lama = $soal->pilihan()->where('urutan', 0)->value('gambar');
        $gambarPilihan = fn () => $soal->pilihan()->orderBy('urutan')->pluck('gambar')->all();

        $this->ubahSoal($paket, $soal->id, ['gambar_pilihan_lama' => [0 => $lama]])->assertSessionHasNoErrors();
        $this->assertSame([$lama, null], $gambarPilihan());

        // Tulisan A dikosongkan, pilihannya tetap karena bergambar.
        $this->ubahSoal($paket, $soal->id, ['pilihan' => ['', '56'], 'gambar_pilihan_lama' => [0 => $lama], 'kunci' => 1])->assertSessionHasNoErrors();
        $this->assertSame([$lama, null], $gambarPilihan());

        $this->ubahSoal($paket, $soal->id, ['gambar_pilihan_baru' => [1 => UploadedFile::fake()->image('b.png', 400, 300)]])->assertSessionHasNoErrors();
        [$a, $b] = $gambarPilihan();
        $this->assertNull($a, 'Tanpa nama lama, gambar A dibuang.');
        $this->assertTrue(GambarSoal::sah($b));
    }

    public function test_nama_gambar_pilihan_milik_soal_lain_tidak_diterima(): void
    {
        Storage::fake('public');
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['teks' => 'Soal bergambar', 'gambar_pilihan_baru' => [0 => UploadedFile::fake()->image('a.png', 300, 300)]]);
        $this->tulisSoal($paket, ['teks' => 'Soal kedua']);
        [$satu, $dua] = $paket->soal()->orderBy('pivot_urutan')->get();
        $milikLain = $satu->pilihan()->whereNotNull('gambar')->value('gambar');

        $this->ubahSoal($paket, $dua->id, ['gambar_pilihan_lama' => [0 => $milikLain]]);
        $this->tulisSoal($paket, ['teks' => 'Soal ketiga', 'gambar_pilihan_lama' => [0 => $milikLain]]);

        $this->assertSame(1, PilihanSoal::where('gambar', $milikLain)->count());
    }

    // Soal tetap di ceritanya. Kiriman cerita dari layar tidak dibaca.
    public function test_soal_cerita_tetap_di_ceritanya_saat_diubah(): void
    {
        $paket = $this->buatPaketDraf();
        $cerita = $paket->stimulus()->create(['teks' => 'Budi membeli 3 apel.']);
        $this->tulisSoal($paket, ['stimulus_id' => $cerita->id]);
        $soal = $paket->soal()->firstOrFail();

        $this->ubahSoal($paket, $soal->id, ['teks' => 'Berapa apel Budi?', 'stimulus_id' => null, 'cerita' => 'Cerita selundupan'])
            ->assertSessionHasNoErrors();

        $this->assertSame($soal->stimulus_id, $soal->fresh()->stimulus_id);
        $this->assertSame(1, $paket->stimulus()->count());
    }

    public function test_soal_paket_yang_sudah_diajukan_tidak_bisa_diubah(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['teks' => 'Soal asli']);
        $soal = $paket->soal()->firstOrFail();
        $paket->update(['status' => 'diajukan']);

        $this->ubahSoal($paket, $soal->id, ['teks' => 'Soal selundupan'])->assertSessionHas('pesan');

        $this->assertSame('Soal asli', $soal->fresh()->teks);
    }

    public function test_soal_milik_paket_lain_tidak_bisa_diubah_lewat_paket_ini(): void
    {
        $paket = $this->buatPaketDraf();
        $lain = $this->buatPaketDraf(['nama' => 'UTS Ganjil Matematika', 'jenis_ujian' => 'UTS']);
        $this->tulisSoal($lain, ['teks' => 'Soal paket lain']);

        $this->ubahSoal($paket, $lain->soal()->firstOrFail()->id, ['teks' => 'Soal selundupan'])->assertNotFound();
    }

    // Hanya mungkin di data dari sebelum 29 September 2026, waktu bank soal
    // masih memakai satu baris soal bersama. Menimpanya ikut mengubah paket lain.
    public function test_soal_yang_dipakai_paket_lain_tidak_ditimpa(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket, ['teks' => 'Soal bersama']);
        $soal = $paket->soal()->firstOrFail();
        $this->kunciKeDalamPaket($soal);

        $this->ubahSoal($paket, $soal->id, ['teks' => 'Soal diubah'])->assertSessionHas('pesan');

        $this->assertSame('Soal bersama', $soal->fresh()->teks);
    }

    // PG kategori, keputusan pemilik produk 16 November 2026. Pilihannya
    // selalu Benar lalu Salah dan keduanya ditahan, apapun isi kiriman,
    // supaya tidak pernah bertukar tempat di HP siswa.
    public function test_soal_pg_kategori_selalu_berpilihan_benar_lalu_salah(): void
    {
        $paket = $this->buatPaketDraf();

        $this->tulisSoal($paket, [
            'jenis' => 'kategori',
            'teks' => 'Danau Toba ada di Sumatera Utara.',
            'pilihan' => ['Ya', 'Tidak', 'Mungkin'],
            'kunci' => 1,
            'tetap' => [],
        ])->assertSessionHasNoErrors();

        $soal = $paket->soal()->firstOrFail();
        $pilihan = $soal->pilihan()->orderBy('urutan')->get();

        $this->assertSame('kategori', $soal->jenis);
        $this->assertEquals(1, $soal->pivot->bobot);
        $this->assertSame(['Benar', 'Salah'], $pilihan->pluck('teks')->all());
        $this->assertSame([true, true], $pilihan->pluck('tetap')->all());
        $this->assertSame('Salah', $pilihan->firstWhere('benar', true)->teks);
    }

    public function test_soal_pg_kategori_wajib_berkunci_benar_atau_salah(): void
    {
        $paket = $this->buatPaketDraf();

        $this->tulisSoal($paket, ['jenis' => 'kategori', 'pilihan' => [], 'kunci' => 2])
            ->assertSessionHasErrors(['kunci' => 'Pilih Benar atau Salah sebagai kunci.']);
        $this->tulisSoal($paket, ['jenis' => 'kategori', 'pilihan' => [], 'kunci' => null])
            ->assertSessionHasErrors('kunci');

        $this->assertSame(0, $paket->soal()->count());
    }

    public function test_pilihan_ganda_yang_diubah_jadi_pg_kategori(): void
    {
        $paket = $this->buatPaketDraf();
        $this->tulisSoal($paket);
        $soal = $paket->soal()->firstOrFail();

        $this->ubahSoal($paket, $soal->id, ['jenis' => 'kategori', 'teks' => '7 dikali 8 sama dengan 56.', 'kunci' => 0])
            ->assertSessionHasNoErrors();

        $pilihan = $soal->pilihan()->orderBy('urutan')->get();

        $this->assertSame('kategori', $soal->fresh()->jenis);
        $this->assertSame(['Benar', 'Salah'], $pilihan->pluck('teks')->all());
        $this->assertSame('Benar', $pilihan->firstWhere('benar', true)->teks);
    }

    private function ubahSoal(PaketUjian $paket, int $soal, array $ganti = []): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal/'.$soal, [
            'jenis' => 'pg',
            'teks' => 'Berapakah hasil dari 7 dikali 8?',
            'pilihan' => ['54', '56'],
            'kunci' => 1,
            ...$ganti,
        ]);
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
