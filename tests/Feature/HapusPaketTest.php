<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\BukaKembali;
use App\Models\Jawaban;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\Stimulus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Guru boleh menghapus paket draf miliknya yang belum dipakai siswa. Operator
// boleh menghapus paket apapun termasuk yang sudah diujikan, keputusan pemilik
// produk 5 Oktober 2026 yang menggantikan keputusan 27 September bahwa paket
// seperti itu tidak bisa dihapus siapapun.
class HapusPaketTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        // Sekalian menyiapkan satu paket yang sudah dipakai peserta.
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_guru_menghapus_paket_draf_beserta_soal_dan_ceritanya(): void
    {
        $paket = $this->paketBerisi(['status' => 'draf']);
        $idSoal = $paket->soal()->pluck('soal.id')->all();

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id)
            ->assertRedirect('/guru/paket');

        $this->assertNull(PaketUjian::find($paket->id));
        $this->assertSame(0, Soal::whereIn('id', $idSoal)->count());
        $this->assertSame(0, Stimulus::count());
    }

    public function test_guru_tidak_bisa_menghapus_paket_yang_sudah_diajukan(): void
    {
        $paket = $this->paketBerisi(['status' => 'diajukan']);

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id)->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($paket->id));
    }

    public function test_guru_yang_tidak_mengampu_mapel_itu_tidak_bisa_menghapus(): void
    {
        $paket = $this->paketBerisi(['status' => 'draf']);
        $lain = $this->buatAkun(Peran::Guru, 'sari');

        $this->actingAs($lain)->delete('/guru/paket/'.$paket->id)->assertNotFound();

        $this->assertNotNull(PaketUjian::find($paket->id));
    }

    public function test_guru_tidak_bisa_menghapus_paket_terkunci(): void
    {
        $paket = $this->paketBerisi(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id)->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($paket->id));
    }

    // Walaupun statusnya dikembalikan ke draf, paket yang sudah punya peserta
    // tetap bukan urusan guru.
    public function test_guru_tidak_bisa_menghapus_paket_yang_sudah_dipakai_peserta(): void
    {
        $this->paket->update(['status' => 'draf']);

        $this->actingAs($this->guru)->delete('/guru/paket/'.$this->paket->id)->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($this->paket->id));
    }

    public function test_operator_menghapus_paket_yang_sudah_diajukan(): void
    {
        $paket = $this->paketBerisi(['status' => 'diajukan']);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNull(PaketUjian::find($paket->id));
    }

    public function test_operator_menghapus_paket_terkunci_yang_belum_diujikan(): void
    {
        $paket = $this->paketBerisi(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNull(PaketUjian::find($paket->id));
    }

    // Peserta lebih dulu, karena peserta_ujian.paket_id memakai RESTRICT.
    // Jawaban dan salinan beku buka kembali ikut lewat CASCADE dari peserta.
    public function test_operator_menghapus_paket_yang_sudah_diujikan_beserta_pesertanya(): void
    {
        $this->peserta->update(['status' => 'dikumpulkan']);
        $this->jawab($this->peserta, $this->soalPaket[0]);

        BukaKembali::create([
            'peserta_id' => $this->peserta->id,
            'oleh_id' => $this->guru->id,
            'alasan' => 'listrik_mati',
            'tambahan_menit' => 15,
            'jawaban_beku' => [],
        ]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNull(PaketUjian::find($this->paket->id));
        $this->assertNull(PesertaUjian::find($this->peserta->id));
        $this->assertSame(0, Jawaban::count());
        $this->assertSame(0, BukaKembali::count());
    }

    // Penjaga terpenting di sini. Paket menempel di tiap peserta, bukan di
    // sesinya, karena satu ruang boleh berisi siswa dari beberapa paket. Jadi
    // menghapus satu paket tidak boleh menyentuh ruangnya maupun siswa paket
    // lain yang duduk di ruang yang sama.
    public function test_sesi_dan_peserta_paket_lain_di_ruang_yang_sama_tetap_utuh(): void
    {
        $paketLain = $this->paketBerisi(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $siswaLain = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Bagus Pratama',
            'identitas' => 'bgsp23456',
            'kata_sandi' => 'rahasia123',
        ]);

        $pesertaLain = $this->sesi->peserta()->create([
            'siswa_id' => $siswaLain->id,
            'paket_id' => $paketLain->id,
            'status' => 'dikumpulkan',
            'hadir' => true,
        ]);

        $this->jawab($pesertaLain, $paketLain->soal()->first());

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNotNull(SesiUjian::find($this->sesi->id));
        $this->assertNotNull(PaketUjian::find($paketLain->id));
        $this->assertNotNull(PesertaUjian::find($pesertaLain->id));
        $this->assertSame(1, Jawaban::where('peserta_id', $pesertaLain->id)->count());
    }

    // Menghapus paket di tengah ujian membuat perangkat siswa kehilangan
    // kepesertaannya saat itu juga. Ini satu satunya yang menahan operator.
    public function test_operator_ditolak_selama_masih_ada_siswa_yang_mengerjakan(): void
    {
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->addMinutes(30)]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)
            ->assertSessionHas('pesan', 'Masih ada siswa yang mengerjakan paket ini. Kumpulkan dulu atau tunggu sampai selesai.');

        $this->assertNotNull(PaketUjian::find($this->paket->id));
        $this->assertNotNull(PesertaUjian::find($this->peserta->id));
    }

    // Kiriman terakhir perangkat masih boleh sampai selama kelonggaran
    // PesertaUjianAktif::KELONGGARAN_DETIK, jadi siswa yang waktunya baru saja
    // habis masih dihitung mengerjakan.
    public function test_operator_ditolak_selama_kelonggaran_waktu_belum_lewat(): void
    {
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->subSeconds(30)]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)
            ->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($this->paket->id));
    }

    // Statusnya tertahan di mengerjakan karena sesinya tidak pernah ditutup,
    // padahal PesertaUjianAktif sudah menolak setiap kiriman perangkatnya sejak
    // waktunya habis. Siswa seperti ini tidak sedang mengerjakan apapun. Ini
    // pernah terjadi di database dev: waktunya habis 3 Oktober malam, dan dua
    // hari kemudian paketnya masih tidak bisa dihapus.
    public function test_siswa_yang_waktunya_sudah_lama_habis_tidak_menahan_operator(): void
    {
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->subDays(2)]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNull(PaketUjian::find($this->paket->id));
    }

    // Jawabannya hilang lebih dulu, jadi soal yang pernah dijawab bebas
    // dibersihkan. Kalau urutannya terbalik, soal itu tinggal jadi yatim. Soal
    // yang masih dipakai paket lain tetap tinggal.
    public function test_soal_yang_pernah_dijawab_ikut_terhapus_kecuali_masih_dipakai_paket_lain(): void
    {
        $this->peserta->update(['status' => 'dikumpulkan']);

        foreach ($this->soalPaket as $soal) {
            $this->jawab($this->peserta, $soal);
        }

        [$dipakaiBersama, $milikSendiri] = [$this->soalPaket[0], $this->soalPaket[1]];

        $paketLain = $this->buatPaketDraf();
        $paketLain->soal()->attach($dipakaiBersama->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNotNull(Soal::find($dipakaiBersama->id));
        $this->assertNull(Soal::find($milikSendiri->id));
    }

    // Kedua alasan wajib sama persis selama ada siswa yang mengerjakan, karena
    // layar menulisnya sekali saja kalau kembar. Kalau salah satunya diubah
    // sendiri, dua kalimat hampir sama bertumpuk lagi di layar.
    public function test_layar_periksa_paket_menyebut_alasan_belum_bisa_dihapus(): void
    {
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->addMinutes(30)]);
        $kalimat = 'Masih ada siswa yang mengerjakan paket ini. Kumpulkan dulu atau tunggu sampai selesai.';

        $this->actingAs($this->operator)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn ($halaman) => $halaman
                ->where('belumBisaHapus', $kalimat)
                ->where('belumBisaBuangJawaban', $kalimat)
        );

        // Siswa yang tertahan karena sesinya tidak pernah ditutup. Paketnya
        // boleh dihapus, tetapi jawabannya tidak boleh dibuang, karena belum
        // pernah dinilai.
        $this->peserta->update(['waktu_selesai' => now()->subDays(2)]);

        $this->actingAs($this->operator)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn ($halaman) => $halaman
                ->where('belumBisaHapus', null)
                ->where('belumBisaBuangJawaban', $kalimat)
        );

        $this->peserta->update(['status' => 'dikumpulkan']);

        $this->actingAs($this->operator)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn ($halaman) => $halaman->where('belumBisaHapus', null)
        );
    }

    private function paketBerisi(array $ganti): PaketUjian
    {
        $paket = $this->buatPaketDraf($ganti);

        foreach ($this->isiBankSoal(2, 'Aljabar') as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        $cerita = $paket->stimulus()->create(['teks' => 'Bacaan.']);
        $paket->soal()->first()->update(['stimulus_id' => $cerita->id]);

        return $paket;
    }

    private function jawab(PesertaUjian $peserta, Soal $soal): void
    {
        Jawaban::create([
            'peserta_id' => $peserta->id,
            'soal_id' => $soal->id,
            'teks' => 'Jawaban siswa.',
            'versi_lokal' => 1,
        ]);
    }
}
