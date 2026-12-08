<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\KeadaanPeserta;
use App\Support\KelasRuang;
use App\Support\PindahRuang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Susulan serentak, keputusan pemilik produk 7 Desember 2026: siswa yang
// bolong beberapa ujian mengerjakannya satu per satu di jadwal susulan yang
// sama, lalu langsung lanjut tanpa menunggu dan tanpa token baru. Siti punya
// Matematika (baris pertama) dan Bahasa Indonesia (baris kedua) di satu ruang.
class UjianBeruntunTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private PaketUjian $paketKedua;

    private PesertaUjian $kedua;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        $this->paketKedua = $this->buatPaketDraf([
            'nama' => 'UAS Ganjil Bahasa Indonesia',
            'mapel_id' => $this->mapelLain()->id,
            'status' => 'terkunci',
            'dikunci_pada' => now(),
            'durasi_menit' => 60,
        ]);

        foreach ($this->isiBankSoal(2, 'Teks') as $nomor => $soal) {
            $this->paketKedua->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        // Belum dicentang hadir: centangnya baru menyusul begitu ujian
        // pertamanya dikumpulkan.
        $this->kedua = $this->sesi->peserta()->create([
            'siswa_id' => $this->siswa->id,
            'paket_id' => $this->paketKedua->id,
            'status' => 'belum_masuk',
        ]);
    }

    public function test_ujian_kedua_menunggu_yang_pertama_lalu_dimulai_tanpa_token(): void
    {
        $this->mulai('482913', $this->kedua)->assertStatus(422)->assertJsonPath('kode', 'ujian_sebelumnya');

        $tokenSesi = $this->mulai('482913', $this->peserta)->assertOk()->json('token_sesi');

        $this->mulai('', $this->kedua)->assertStatus(422)->assertJsonPath('kode', 'ujian_sebelumnya');

        $this->kirimSinkron($tokenSesi, [], 'kumpulkan')->assertOk();

        $this->assertTrue($this->kedua->fresh()->hadir);

        $this->mulai('', $this->kedua)->assertOk();
        $this->assertSame('mengerjakan', $this->kedua->fresh()->status);
    }

    // Token kosong hanya sah untuk ujian lanjutan dan siswa dari rumah.
    public function test_ujian_pertama_tetap_wajib_token(): void
    {
        $this->mulai('', $this->peserta)->assertStatus(422)->assertJsonPath('kode', 'token_salah');
    }

    // HP lama tanpa tujuan mengambil ujian yang belum dikumpulkan dan paling
    // awal, bukan acak.
    public function test_tanpa_tujuan_yang_pertama_diambil(): void
    {
        $this->mulaiUjian();

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
        $this->assertSame('belum_masuk', $this->kedua->fresh()->status);
    }

    public function test_beranda_dan_halaman_selesai_mengantar_ke_ujian_berikutnya(): void
    {
        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('ujian.0.antre', null)
            ->where('ujian.1.antre', 'Matematika')
            ->where('ujian.1.bisa_mulai', false)
            ->where('ujian.1.lanjutan', false));

        $tokenSesi = $this->mulaiUjian()['token_sesi'];
        $this->kirimSinkron($tokenSesi, [], 'kumpulkan')->assertOk();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('ujian.1.antre', null)
            ->where('ujian.1.bisa_mulai', true)
            ->where('ujian.1.lanjutan', true));

        $this->actingAs($this->siswa)->get('/siswa/selesai')->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('berikutnya.mapel', 'Bahasa Indonesia'));
    }

    // Papan pantau hanya menampilkan Siti sekali, di ujian yang sedang
    // gilirannya, supaya daftar hadir dan angkanya tidak menghitung dua kali.
    public function test_papan_pantau_menyembunyikan_ujian_yang_antre(): void
    {
        $daftar = KeadaanPeserta::daftar($this->sesi->peserta());

        $this->assertSame([$this->peserta->id], $daftar->pluck('id')->all());
        $this->assertSame([
            ['mapel' => 'Matematika', 'selesai' => false, 'ini' => true, 'terjawab' => 0, 'jumlah_soal' => 3, 'keluar' => 0],
            ['mapel' => 'Bahasa Indonesia', 'selesai' => false, 'ini' => false, 'terjawab' => 0, 'jumlah_soal' => 2, 'keluar' => 0],
        ], $daftar[0]['urutan']);

        $tokenSesi = $this->mulaiUjian()['token_sesi'];
        $this->kirimSinkron($tokenSesi, [[
            'soal_id' => $this->soalPaket[0]->id,
            'pilihan_ids' => [$this->pilihanBenar($this->soalPaket[0])],
            'versi_lokal' => 1,
        ]], 'kumpulkan')->assertOk();
        $this->peserta->update(['jumlah_keluar' => 1]);

        $daftar = KeadaanPeserta::daftar($this->sesi->peserta())->keyBy('id');

        $this->assertCount(2, $daftar);
        $this->assertFalse($daftar[$this->kedua->id]['tidak_hadir']);
        $this->assertSame([
            ['mapel' => 'Matematika', 'selesai' => true, 'ini' => false, 'terjawab' => 1, 'jumlah_soal' => 3, 'keluar' => 1],
            ['mapel' => 'Bahasa Indonesia', 'selesai' => false, 'ini' => true, 'terjawab' => 0, 'jumlah_soal' => 2, 'keluar' => 0],
        ], $daftar[$this->kedua->id]['urutan']);
    }

    public function test_siswa_satu_ujian_tanpa_urutan(): void
    {
        $this->kedua->delete();

        $this->assertNull(KeadaanPeserta::daftar($this->sesi->peserta())->first()['urutan']);
    }

    // Rinci jadwal operator menulis Ujian ke-2 dari 3 di samping nama, supaya
    // urutannya terbaca sebelum hari ujian. 8 Desember 2026.
    public function test_rinci_jadwal_menyebut_urutan_ujian_siswa(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->sesi->update(['status' => 'terjadwal', 'token' => null]);

        $this->actingAs($operator)->get('/operator/sesi/'.$this->sesi->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('kelompok', fn ($kelompok) => collect($kelompok)
                    ->mapWithKeys(fn ($satu) => [$satu['paket_id'] => [$satu['peserta'][0]['ke'], $satu['peserta'][0]['dari']]])
                    ->all() == [$this->paket->id => [1, 2], $this->paketKedua->id => [2, 2]]));
    }

    // HP hanya memegang satu ujian, jadi dua ujian tidak boleh berjalan
    // bersamaan lewat Buka kembali.
    public function test_buka_kembali_ditolak_selagi_ujian_lain_dikerjakan(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $tokenSesi = $this->mulaiUjian()['token_sesi'];
        $this->kirimSinkron($tokenSesi, [], 'kumpulkan')->assertOk();
        $this->mulai('', $this->kedua)->assertOk();

        $this->actingAs($operator)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali', ['alasan' => 'perangkat_rusak'])
            ->assertStatus(422);

        $this->assertSame('dikumpulkan', $this->peserta->fresh()->status);
    }

    public function test_pindah_ruang_membawa_ujian_berikutnya(): void
    {
        $this->mulaiUjian();

        $tujuan = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Lab 1',
            'ruangan' => 'Lab 1',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(3),
            'status' => 'berjalan',
            'token' => '111222',
        ]);

        $this->assertNull(PindahRuang::pindah($this->peserta->fresh(), $tujuan));

        $this->assertSame($tujuan->id, $this->peserta->fresh()->sesi_id);
        $this->assertSame($tujuan->id, $this->kedua->fresh()->sesi_id);
    }

    // Kelas siswa yang bolong lima ujian tetap tertulis di link pengawas dan
    // absen pengawas. Dulu seperempat dihitung dari baris, jadi tiap paket
    // hanya 1 dari 5 baris dan kelasnya hilang, laporan pemilik produk 7
    // Desember 2026.
    public function test_kelas_siswa_dengan_banyak_ujian_tetap_tertulis_di_ruangnya(): void
    {
        foreach (range(1, 3) as $nomor) {
            $paket = $this->buatPaketDraf(['nama' => 'Ujian '.$nomor, 'status' => 'terkunci', 'dikunci_pada' => now()]);
            $this->sesi->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
        }

        $lain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII TKJ 1',
            'tingkat' => 12,
        ]);
        $budi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Budi Santoso',
            'identitas' => 'budi12345',
            'kata_sandi' => 'rahasia123',
        ]);
        $lain->siswa()->attach($budi->id, ['nomor_absen' => 1]);
        $this->sesi->peserta()->create(['siswa_id' => $budi->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);

        $kelas = KelasRuang::untuk(collect([$this->sesi]))[$this->sesi->id];

        $this->assertSame(['XII DKV 1', 'XII TKJ 1'], array_column($kelas, 'nama'));
    }

    private function mulai(string $token, PesertaUjian $tujuan): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson('/api/ujian/mulai', ['token' => $token, 'tujuan' => $tujuan->id]);
    }
}
