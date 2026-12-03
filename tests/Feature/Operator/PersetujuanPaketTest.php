<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

class PersetujuanPaketTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->panitia = $this->buatAkun(Peran::Operator, 'panitia');
    }

    public function test_panitia_melihat_paket_yang_menunggu_diperiksa(): void
    {
        $this->buatPaketDraf(['nama' => 'Masih draf', 'catatan_panitia' => 'Kuncinya keliru.', 'dikembalikan_pada' => now()]);
        $this->buatPaketDraf(['nama' => 'Menunggu panitia', 'status' => 'diajukan']);

        $this->actingAs($this->panitia)->get('/operator/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PaketUjian')
                ->has('menunggu', 1)
                ->where('menunggu.0.nama', 'Menunggu panitia')
                ->where('menunggu.0.dikembalikan', false)
                ->where('lainnya.0.dikembalikan', true)
        );
    }

    // Paket terbaru dibuat paling atas di kedua tabel, permintaan pemilik
    // produk 21 November 2026.
    public function test_daftar_paket_terbaru_dibuat_paling_atas(): void
    {
        $pertama = $this->buatPaketDraf(['nama' => 'Pertama']);
        $diajukanLama = $this->buatPaketDraf(['nama' => 'Diajukan lama', 'status' => 'diajukan']);
        $kedua = $this->buatPaketDraf(['nama' => 'Kedua', 'status' => 'terkunci']);
        $diajukanBaru = $this->buatPaketDraf(['nama' => 'Diajukan baru', 'status' => 'diajukan']);

        $this->actingAs($this->panitia)->get('/operator/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('menunggu', fn ($isi) => collect($isi)->pluck('id')->all() === [$diajukanBaru->id, $diajukanLama->id])
                ->where('lainnya', fn ($isi) => collect($isi)->pluck('id')->all() === [$kedua->id, $pertama->id])
        );
    }

    public function test_panitia_mengunci_paket_yang_diajukan(): void
    {
        $soal = $this->isiBankSoal(2, 'Aljabar');
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);
        $paket->soal()->attach($soal[0]->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->panitia)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('berhasil');

        $paket->refresh();

        $this->assertSame('terkunci', $paket->status);
        $this->assertNotNull($paket->dikunci_pada);
        $this->assertSame($this->panitia->id, $paket->disetujui_oleh);
    }

    // Periksa paket beruntun, keputusan pemilik produk 3 Desember 2026:
    // sesudah Setujui atau Kembalikan langsung ke paket menunggu berikutnya.
    // Paket terakhir tetap di halamannya, yang menawarkan Jadwalkan.
    public function test_setujui_dan_kembalikan_pindah_ke_paket_menunggu_berikutnya(): void
    {
        $soal = $this->isiBankSoal(2, 'Aljabar');
        $lama = $this->buatPaketDraf(['nama' => 'Lama', 'status' => 'diajukan']);
        $baru = $this->buatPaketDraf(['nama' => 'Baru', 'status' => 'diajukan']);
        $baru->soal()->attach($soal[0]->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->panitia)->get('/operator/paket/'.$baru->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('berikutnya.id', $lama->id)
                ->where('berikutnya.sisa', 1)
        );

        $this->from('/operator/paket/'.$baru->id)->post('/operator/paket/'.$baru->id.'/kunci')
            ->assertRedirect('/operator/paket/'.$lama->id)
            ->assertSessionHas('berhasil', 'Baru disetujui. Ini paket berikutnya.');

        $this->get('/operator/paket/'.$lama->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('berikutnya', null)
        );

        $this->from('/operator/paket/'.$lama->id)->post('/operator/paket/'.$lama->id.'/kembalikan')
            ->assertRedirect('/operator/paket/'.$lama->id);
    }

    public function test_paket_yang_masih_draf_tidak_bisa_dikunci(): void
    {
        $paket = $this->buatPaketDraf();

        $this->actingAs($this->panitia)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('pesan');

        $this->assertSame('draf', $paket->fresh()->status);
    }

    public function test_paket_kosong_tidak_bisa_dikunci(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->actingAs($this->panitia)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('pesan');

        $this->assertSame('diajukan', $paket->fresh()->status);
    }

    public function test_panitia_mengembalikan_paket_supaya_guru_bisa_memperbaiki(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->actingAs($this->panitia)->post('/operator/paket/'.$paket->id.'/kembalikan')
            ->assertSessionHas('berhasil');

        $this->assertSame('draf', $paket->fresh()->status);
    }

    public function test_catatan_panitia_ikut_tersimpan_saat_paket_dikembalikan(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->actingAs($this->panitia)->post('/operator/paket/'.$paket->id.'/kembalikan', [
            'catatan_panitia' => 'Soal nomor 3 dan 7 kuncinya sama. Tolong diperiksa lagi.',
        ])->assertSessionHas('berhasil');

        $this->assertSame(
            'Soal nomor 3 dan 7 kuncinya sama. Tolong diperiksa lagi.',
            $paket->fresh()->catatan_panitia,
        );
    }

    public function test_catatan_panitia_hilang_setelah_guru_mengajukan_ulang(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar');
        $paket = $this->buatPaketDraf(['catatan_panitia' => 'Kuncinya keliru.']);
        $paket->soal()->attach($soal[0]->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan');

        $this->assertNull($paket->fresh()->catatan_panitia);
    }

    public function test_paket_terkunci_yang_sudah_dipakai_peserta_tidak_bisa_dikembalikan(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar');
        $paket = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now()]);
        $paket->soal()->attach($soal[0]->id, ['urutan' => 1, 'bobot' => 1]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => now()->addDay(),
            'jadwal_selesai' => now()->addDay()->addHours(2),
        ]);

        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');
        $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $paket->id]);

        $this->actingAs($this->panitia)->post('/operator/paket/'.$paket->id.'/kembalikan')
            ->assertSessionHas('pesan');

        $this->assertSame('terkunci', $paket->fresh()->status);
    }

    public function test_panitia_bisa_melihat_isi_paket_beserta_kuncinya(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar');
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);
        $paket->soal()->attach($soal[0]->id, ['urutan' => 1, 'bobot' => 1]);
        $paket->kelas()->attach($this->kelas->id);

        $this->actingAs($this->panitia)->get('/operator/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PeriksaPaket')
                ->has('soal', 1)
                ->where('soal.0.pilihan.0.benar', true)
                ->where('paket.kelas', 'XII DKV 1')
                ->where('paket.jumlah_kelas', 1)
        );
    }

    // Kartu detail soal operator menampilkan soal utuh beserta gambarnya,
    // keputusan pemilik produk 17 November 2026. Dulu gambar tidak dikirim.
    public function test_operator_menerima_gambar_soal_dan_cerita(): void
    {
        $soal = $this->isiBankSoal(1, 'Aljabar')[0];
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);
        $cerita = $paket->stimulus()->create(['teks' => 'Bacalah tabel berikut.', 'gambar' => 'tabel.webp']);
        $soal->update(['gambar' => 'grafik.webp', 'stimulus_id' => $cerita->id]);
        $paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->panitia)->get('/operator/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('soal.0.stimulus_id', $cerita->id)
                ->where('soal.0.gambar', fn ($alamat) => str_ends_with($alamat, 'grafik.webp'))
                ->where('soal.0.cerita.teks', 'Bacalah tabel berikut.')
                ->where('soal.0.cerita.gambar', fn ($alamat) => str_ends_with($alamat, 'tabel.webp'))
        );

        // Isi tetap tidak dikirim selama paketnya disegel.
        $paket->update(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->panitia)->get('/operator/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', true)->has('soal', 0)
        );
    }

    public function test_guru_tidak_bisa_membuka_halaman_panitia(): void
    {
        $this->actingAs($this->guru)->get('/operator/paket')->assertRedirect('/guru');
    }
}
