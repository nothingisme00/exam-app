<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Support\DaftarSekolah;
use App\Support\HapusSekolah;
use App\Support\SimulasiSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Gladi bersih guru, pengawas, dan siswa di sekolah latihan tersendiri,
// dibuat operator dari Pengaturan. Keputusan pemilik produk 18 November 2026.
class SimulasiTest extends TestCase
{
    use RefreshDatabase;

    private Sekolah $sekolah;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sekolah = Sekolah::create(['nama' => 'SMK Uji', 'aktif' => true]);
        $this->operator = $this->operatorDi($this->sekolah, 'operator');
    }

    private function operatorDi(Sekolah $sekolah, string $username): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Operator,
            'nama' => 'Operator',
            'identitas' => $username,
            'kata_sandi' => 'rahasia123',
        ]);
    }

    private function buat(int $siswa = 3): Sekolah
    {
        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'jumlah_siswa' => $siswa,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        return $this->sekolah->fresh()->latihan;
    }

    private function sesi(Sekolah $latihan): SesiUjian
    {
        return SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)->sole();
    }

    public function test_simulasi_berisi_guru_siswa_paket_terkunci_dan_ruang_berlink_pengawas(): void
    {
        $latihan = $this->buat(3);

        $this->assertSame('latihan-'.$this->sekolah->id, $latihan->kode);
        $this->assertSame(1, $latihan->pengguna()->where('peran', Peran::Guru)->count());
        $this->assertSame(3, $latihan->pengguna()->where('peran', Peran::Siswa)->count());

        $terkunci = PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->sole();
        $this->assertSame(9, $terkunci->soal()->count());
        $this->assertSame(1, PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'draf')->count());

        $sesi = $this->sesi($latihan);
        $this->assertSame('terjadwal', $sesi->status);
        $this->assertNotNull($sesi->kunci_pengawas);
        $this->assertSame(3, $sesi->peserta()->where('paket_id', $terkunci->id)->count());

        // Sekolah asli tidak bertambah satu siswa pun.
        $this->assertSame(0, $this->sekolah->pengguna()->where('peran', Peran::Siswa)->count());

        $this->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('latihan.jumlah_siswa', 3)
                ->where('latihan.sesi.keadaan', 'Belum dibuka')
                ->has('latihan.guru.kata_sandi')
        );
    }

    // Hapus logo di sekolah latihan akan menghapus berkas milik sekolah asli.
    public function test_kedua_logo_tidak_disalin_ke_sekolah_latihan(): void
    {
        $this->sekolah->update(['tampilan' => ['warna' => 'ungu', 'logo' => 'logo/a.webp', 'logo_kedua' => 'logo/b.webp', 'ttd_kepala' => 'ttd/c.png']]);

        $this->assertSame(['warna' => 'ungu'], $this->buat()->tampilan);
    }

    public function test_simulasi_kedua_ditolak(): void
    {
        $this->buat();

        $this->post('/operator/simulasi', [
            'jumlah_siswa' => 3,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('pesan');

        $this->assertSame(1, Sekolah::whereNotNull('latihan_untuk_id')->count());
    }

    public function test_jumlah_siswa_dibatasi(): void
    {
        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'jumlah_siswa' => SimulasiSekolah::SISWA_PALING_BANYAK + 1,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('jumlah_siswa');

        $this->assertNull($this->sekolah->fresh()->latihan);
    }

    // Menambah satu langkah di layar masuk siswa pada pagi hari ujian jauh
    // lebih mahal daripada kelihatannya, aturan 20 September 2026.
    public function test_layar_masuk_sekolah_tunggal_tidak_berubah(): void
    {
        $latihan = $this->buat();
        auth()->logout();

        $this->get('/masuk')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sekolah', [])
                ->where('merek.nama', 'SMK Uji')
        );

        $this->post('/masuk', ['identitas' => 'operator', 'kata_sandi' => 'rahasia123'])
            ->assertRedirect(route('operator.beranda'));
        auth()->logout();

        $guru = $latihan->pengguna()->where('peran', Peran::Guru)->firstOrFail();

        $this->get('/'.$latihan->kode)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sekolahId', $latihan->id)
        );

        $this->post('/masuk', [
            'identitas' => $guru->identitas,
            'kata_sandi' => $guru->kata_sandi_kartu,
            'sekolah_id' => $latihan->id,
        ])->assertRedirect(route('guru.beranda'));
    }

    public function test_superadmin_tidak_menghitung_dan_tidak_bisa_membuka_sekolah_latihan(): void
    {
        $latihan = $this->buat();

        $this->assertSame([$this->sekolah->id], array_column(DaftarSekolah::ringkas(), 'id'));
        $this->assertSame(0, DaftarSekolah::ringkasan()['siswa']);

        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->get('/superadmin/sekolah/'.$latihan->id)->assertNotFound();
        $this->get('/superadmin/sekolah/'.$this->sekolah->id)->assertOk();
    }

    public function test_ulangi_membuang_ujian_yang_sudah_dikerjakan_tetapi_akun_tetap(): void
    {
        $latihan = $this->buat();
        $sesiLama = $this->sesi($latihan);
        $peserta = $sesiLama->peserta()->firstOrFail();
        $soal = $peserta->paket->soal()->firstOrFail();

        $peserta->update(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()]);
        $peserta->jawaban()->create(['soal_id' => $soal->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        $akun = $latihan->pengguna()->orderBy('id')->pluck('id')->all();

        $this->post('/operator/simulasi/ulangi', [
            'jadwal_mulai' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        $this->assertNull(SesiUjian::find($sesiLama->id));
        $this->assertNull(PesertaUjian::find($peserta->id));
        $this->assertSame($akun, $latihan->pengguna()->orderBy('id')->pluck('id')->all());
        $this->assertSame('belum_masuk', $this->sesi($latihan)->peserta()->firstOrFail()->status);
    }

    public function test_hapus_simulasi_dan_hapus_sekolah_asli_bersih_walaupun_sudah_diujikan(): void
    {
        $latihan = $this->buat();
        $peserta = $this->sesi($latihan)->peserta()->firstOrFail();
        $peserta->jawaban()->create(['soal_id' => $peserta->paket->soal()->firstOrFail()->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        $this->delete('/operator/simulasi')->assertSessionHas('berhasil');
        $this->assertNull(Sekolah::find($latihan->id));
        $this->assertSame(0, Pengguna::where('sekolah_id', $latihan->id)->count());

        $latihan = $this->buat();
        $peserta = $this->sesi($latihan)->peserta()->firstOrFail();
        $peserta->jawaban()->create(['soal_id' => $peserta->paket->soal()->firstOrFail()->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        HapusSekolah::hapus($this->sekolah->fresh());

        $this->assertSame(0, Sekolah::count());
    }

    public function test_operator_lain_tidak_menyentuh_simulasi_sekolah_ini(): void
    {
        $latihan = $this->buat();
        $lain = $this->operatorDi(Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]), 'operatorlain');

        $this->actingAs($lain)->delete('/operator/simulasi')->assertNotFound();
        $this->post('/operator/simulasi/ulangi', ['jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i')])->assertNotFound();
        $this->get('/operator/simulasi/kartu')->assertNotFound();

        $this->assertNotNull(Sekolah::find($latihan->id));
    }

    public function test_kartu_siswa_latihan_bisa_dicetak(): void
    {
        $latihan = $this->buat(2);

        // QR kartu latihan membuka alamat masuk sekolah latihan, bukan sekolah asli.
        $this->get('/operator/simulasi/kartu')->assertOk()->assertSee('Siswa Latihan 02')
            ->assertSee('data-alamat-masuk="'.url($latihan->kode).'"', false);
    }

    public function test_mengarsipkan_sekolah_asli_mematikan_sekolah_latihannya(): void
    {
        $latihan = $this->buat();

        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->put('/superadmin/sekolah/'.$this->sekolah->id.'/arsip')->assertSessionHas('berhasil');

        $this->assertFalse($latihan->fresh()->aktif);
    }
}
