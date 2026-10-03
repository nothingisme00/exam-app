<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Bank soal otomatis, keputusan pemilik produk 29 September 2026. Guru tetap
// menulis soal di dalam paket, lalu bisa mengambil soalnya sendiri dari paket
// lain bermapel sama, misalnya dari paket kelas X ke paket kelas XI.
class BankSoalTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $asal;

    private PaketUjian $tujuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->asal = $this->buatPaketDraf(['nama' => 'UAS Matematika Kelas X', 'tingkat' => 10]);
        $this->tujuan = $this->buatPaketDraf(['nama' => 'UAS Matematika Kelas XII']);
    }

    public function test_hanya_soal_sendiri_bermapel_sama_yang_tampil(): void
    {
        $milikSendiri = $this->soalDi($this->asal);

        $lain = $this->buatAkun(Peran::Guru, 'sari');
        $this->soalDi($this->buatPaketDraf(['dibuat_oleh' => $lain->id]), $lain, ['teks' => 'Soal milik guru lain']);

        $this->soalDi($this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id]), ganti: ['teks' => 'Soal mapel lain']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->component('Guru/AmbilDariBank')
            ->has('asal', 1)
            ->where('asal.0.id', $this->asal->id)
            ->where('asal.0.jenjang', 'Kelas X')
            ->has('asal.0.soal', 1)
            ->where('asal.0.soal.0.id', $milikSendiri->id)
        );
    }

    // Paket terkunci tidak bisa dibaca siapapun sampai ujiannya mulai. Bank
    // soal tidak boleh jadi pintu belakang untuk membacanya.
    public function test_soal_dari_paket_tersegel_tidak_tampil_dan_tidak_bisa_diambil(): void
    {
        $soal = $this->soalDi($this->asal);
        $this->asal->update(['status' => 'terkunci']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('asal', 0));

        $this->ambil([$soal->id])->assertSessionHasErrors('soal');

        $this->assertSame(0, $this->tujuan->soal()->count());
    }

    public function test_mengambil_membuat_baris_baru_yang_sama_persis(): void
    {
        $sumber = $this->soalDi($this->asal, ganti: ['tetap' => [3]]);
        $sumber->update(['gambar' => 'soal/grafik.webp']);
        $this->soalDi($this->tujuan, ganti: ['teks' => 'Soal yang sudah ada di tujuan']);

        $this->ambil([$sumber->id])
            ->assertRedirect('/guru/paket/'.$this->tujuan->id)
            ->assertSessionHas('berhasil');

        $salinan = $this->tujuan->soal()->where('soal.id', '!=', $sumber->id)->where('teks', $sumber->teks)->firstOrFail();

        $this->assertSame(2, $salinan->pivot->urutan);
        $this->assertSame('soal/grafik.webp', $salinan->gambar);
        $this->assertSame($sumber->sidik_teks, $salinan->sidik_teks);
        $this->assertSame($this->pilihanDari($sumber), $this->pilihanDari($salinan));
        $this->assertSame(1, $this->asal->soal()->count());
    }

    // Alasan utama soal disalin, bukan dipakai bersama. Perbaikan kunci
    // mengubah baris pilihan langsung, jadi baris yang dipakai dua paket akan
    // ikut mengubah kunci paket lain yang nilainya mungkin sudah dirilis.
    public function test_memperbaiki_kunci_salinan_tidak_mengubah_sumber(): void
    {
        $sumber = $this->soalDi($this->asal);
        $kunciAwal = $this->pilihanDari($sumber);

        $this->ambil([$sumber->id]);

        $salinan = $this->tujuan->soal()->firstOrFail();
        $salinan->pilihan()->update(['benar' => false]);
        $salinan->pilihan()->where('urutan', 0)->update(['benar' => true]);

        $this->assertSame($kunciAwal, $this->pilihanDari($sumber->fresh()));
    }

    public function test_soal_cerita_membawa_ceritanya_ke_paket_tujuan(): void
    {
        $cerita = $this->asal->stimulus()->create(['teks' => 'Tabel harga buah di pasar.']);
        $pertama = $this->soalDi($this->asal, ganti: ['stimulus_id' => $cerita->id]);
        $kedua = $this->soalDi($this->asal, ganti: ['stimulus_id' => $cerita->id, 'teks' => 'Buah mana yang paling murah?']);

        $this->ambil([$pertama->id, $kedua->id]);

        $ceritaBaru = $this->tujuan->stimulus()->sole();

        $this->assertSame('Tabel harga buah di pasar.', $ceritaBaru->teks);
        $this->assertSame([$ceritaBaru->id], $this->tujuan->soal()->pluck('stimulus_id')->unique()->values()->all());
        $this->assertSame(1, $this->asal->stimulus()->count());
    }

    public function test_paket_tujuan_yang_bukan_draf_ditolak(): void
    {
        $soal = $this->soalDi($this->asal);
        $this->tujuan->update(['status' => 'diajukan']);

        $this->ambil([$soal->id])->assertSessionHas('pesan');

        $this->assertSame(0, $this->tujuan->soal()->count());
    }

    private function soalDi(PaketUjian $paket, ?Pengguna $pembuat = null, array $ganti = []): Soal
    {
        return SoalDalamPaket::tulis($paket, $pembuat ?? $this->guru, $this->isianPilihanGanda($ganti));
    }

    private function bukaBank()
    {
        return $this->actingAs($this->guru)->get('/guru/paket/'.$this->tujuan->id.'/bank');
    }

    private function ambil(array $idSoal)
    {
        return $this->actingAs($this->guru)
            ->from('/guru/paket/'.$this->tujuan->id.'/bank')
            ->post('/guru/paket/'.$this->tujuan->id.'/bank', ['soal' => $idSoal]);
    }

    private function pilihanDari(Soal $soal): array
    {
        return $soal->pilihan()->orderBy('urutan')->get(['teks', 'benar', 'tetap'])->toArray();
    }
}
