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

    private function buat(int $siswa = 3, bool $duaRuang = false, int $durasi = 15): Sekolah
    {
        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'jumlah_siswa' => $siswa,
            'dua_ruang' => $duaRuang,
            'durasi_menit' => $durasi,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        return $this->sekolah->fresh()->latihan;
    }

    private function sesi(Sekolah $latihan)
    {
        return SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)
            ->orderBy('jadwal_mulai')->orderBy('ruangan')->get();
    }

    private function operatorLatihan(Sekolah $latihan): Pengguna
    {
        return $latihan->pengguna()->where('peran', Peran::Operator)->sole();
    }

    public function test_simulasi_satu_ruang_berisi_guru_operator_siswa_dan_dua_sesi(): void
    {
        $latihan = $this->buat(3);

        $this->assertSame('latihan-'.$this->sekolah->id, $latihan->kode);
        $this->assertNotNull($latihan->kunci_pengawas);
        $this->assertSame(1, $latihan->pengguna()->where('peran', Peran::Guru)->count());
        $this->assertNotNull($this->operatorLatihan($latihan)->kata_sandi_kartu);
        $this->assertSame(3, $latihan->pengguna()->where('peran', Peran::Siswa)->count());
        $this->assertSame(['Pengetahuan Umum'], $latihan->mapel()->pluck('nama')->all());

        $terkunci = PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->orderBy('id')->get();
        $this->assertCount(2, $terkunci);
        $this->assertSame([9, 9], $terkunci->map(fn ($paket) => $paket->soal()->count())->all());
        $this->assertSame([15, 15], $terkunci->pluck('durasi_menit')->all());
        $this->assertSame(1, PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'draf')->count());

        $sesi = $this->sesi($latihan);
        $this->assertSame(['X Latihan', 'X Latihan'], $sesi->pluck('ruangan')->all());
        $this->assertSame(['terjadwal', 'terjadwal'], $sesi->pluck('status')->all());
        $this->assertSame(3, $sesi[0]->peserta()->where('paket_id', $terkunci[0]->id)->count());
        $this->assertSame(3, $sesi[1]->peserta()->where('paket_id', $terkunci[1]->id)->count());

        // Sekolah asli tidak bertambah satu siswa pun.
        $this->assertSame(0, $this->sekolah->pengguna()->where('peran', Peran::Siswa)->count());

        // Menu sendiri sejak 22 November 2026, bukan bagian Pengaturan lagi.
        $this->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->missing('latihan')->where('adalahLatihan', false)
        );

        $this->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Simulasi')
                ->where('paling', SimulasiSekolah::SISWA_PALING_BANYAK)
                ->where('latihan.jumlah_siswa', 3)
                ->where('latihan.durasi', 15)
                ->where('latihan.sesi.0.nomor', 1)
                ->where('latihan.sesi.1.nomor', 2)
                ->where('latihan.sesi.0.ruang.0.keadaan', 'Belum dibuka')
                ->has('latihan.guru.kata_sandi')
                ->has('latihan.operator.kata_sandi')
                ->has('latihan.link_bersama')
        );
    }

    public function test_halaman_simulasi_kosong_sebelum_dibuat_dan_ada_di_menu_data_induk(): void
    {
        $this->actingAs($this->operator)->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Simulasi')
                ->where('latihan', null)
                ->where('tautan.2.judul', 'Data induk')
                ->where('tautan.2.butir.3.nama', 'Simulasi')
                ->where('tautan.2.butir.3.sedang', true)
        );
    }

    public function test_dua_ruang_membagi_siswa_dan_sesi_kedua_menyusul_sesudah_durasi(): void
    {
        $latihan = $this->buat(5, duaRuang: true, durasi: 20);
        $mulai = now()->addHour()->startOfMinute();

        $kelas = $latihan->kelas()->orderBy('nama')->withCount('siswa')->get();
        $this->assertSame(['X Latihan 1', 'X Latihan 2'], $kelas->pluck('nama')->all());
        $this->assertSame([3, 2], $kelas->pluck('siswa_count')->all());

        $sesi = $this->sesi($latihan);
        $this->assertSame(['X Latihan 1', 'X Latihan 2', 'X Latihan 1', 'X Latihan 2'], $sesi->pluck('ruangan')->all());
        $this->assertTrue($sesi[0]->jadwal_mulai->eq($mulai));
        $this->assertTrue($sesi[0]->jadwal_selesai->eq($mulai->copy()->addMinutes(35)));
        $this->assertTrue($sesi[2]->jadwal_mulai->eq($mulai->copy()->addMinutes(50)));
        $this->assertTrue($sesi[2]->jadwal_selesai->eq($mulai->copy()->addMinutes(85)));
        $this->assertCount(4, $sesi->pluck('kunci_pengawas')->filter()->unique());

        // Tiap siswa duduk di ruang kelasnya untuk kedua sesi, dengan paket berbeda.
        $siswa = $kelas[1]->siswa()->firstOrFail();
        $miliknya = PesertaUjian::where('siswa_id', $siswa->id)->with('sesi')->get();
        $this->assertSame(['X Latihan 2', 'X Latihan 2'], $miliknya->pluck('sesi.ruangan')->all());
        $this->assertCount(2, $miliknya->pluck('paket_id')->unique());

        $this->assertSame([20, 20], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('durasi_menit')->all());
    }

    public function test_dua_ruang_butuh_dua_siswa_dan_durasi_dibatasi(): void
    {
        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'jumlah_siswa' => 1,
            'dua_ruang' => true,
            'durasi_menit' => 4,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['jumlah_siswa', 'durasi_menit']);

        $this->post('/operator/simulasi', [
            'jumlah_siswa' => 2,
            'durasi_menit' => 121,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('durasi_menit');

        $this->assertNull($this->sekolah->fresh()->latihan);

        $this->buat();

        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => 121,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('durasi_menit');
    }

    public function test_operator_latihan_memantau_ruang_latihan_saja(): void
    {
        $latihan = $this->buat(2);
        $operator = $this->operatorLatihan($latihan);
        auth()->logout();

        $this->post('/masuk', [
            'identitas' => $operator->identitas,
            'kata_sandi' => $operator->kata_sandi_kartu,
            'sekolah_id' => $latihan->id,
        ])->assertRedirect(route('operator.beranda'));

        $this->actingAs($operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->count('sesi', 2)
                ->where('sesi.0.ruangan', 'X Latihan')
                ->where('sesi.0.nomor_sesi', 1)
                ->where('sesi.1.nomor_sesi', 2)
        );

        // Alamatnya 404 untuk operator latihan, jadi butirnya tidak ada.
        $this->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('adalahLatihan', true)
                ->where('tautan.2.butir', fn ($butir) => ! collect($butir)->contains('nama', 'Simulasi'))
        );

        $this->get('/operator/simulasi')->assertNotFound();
    }

    // Tanpa penjaga ini Operator Latihan membuat latihan di dalam latihan,
    // atau membuat tagihan Tripay untuk sekolah tiruan.
    public function test_operator_latihan_tidak_bisa_membuat_simulasi_atau_membayar(): void
    {
        $operator = $this->operatorLatihan($this->buat());
        $jam = now()->addHour()->format('Y-m-d\TH:i');

        $this->actingAs($operator)
            ->post('/operator/simulasi', ['jumlah_siswa' => 2, 'durasi_menit' => 15, 'jadwal_mulai' => $jam])
            ->assertNotFound();
        $this->post('/operator/simulasi/ulangi', ['durasi_menit' => 15, 'jadwal_mulai' => $jam])->assertNotFound();
        $this->delete('/operator/simulasi')->assertNotFound();
        $this->get('/operator/simulasi/kartu')->assertNotFound();
        $this->post('/operator/langganan/bayar', ['metode' => 'QRIS', 'surel' => 'a@b.id'])->assertNotFound();

        $this->assertSame(1, Sekolah::whereNotNull('latihan_untuk_id')->count());
    }

    public function test_kata_sandi_operator_latihan_yang_diganti_tidak_tampil_lagi(): void
    {
        $latihan = $this->buat();
        $operator = $this->operatorLatihan($latihan);

        $this->actingAs($operator)->put('/operator/akun/kata-sandi', [
            'kata_sandi_lama' => $operator->kata_sandi_kartu,
            'kata_sandi' => 'sandibaru123',
        ])->assertSessionHas('berhasil');

        $this->assertNull(SimulasiSekolah::ringkasan($latihan->fresh())['operator']['kata_sandi']);
    }

    // Simulasi dari sebelum 22 November 2026 tanpa operator latihan dan tanpa
    // link pengawas bersama.
    public function test_ulangi_simulasi_lama_menambah_operator_dan_mengganti_durasi(): void
    {
        $latihan = $this->buat();
        $this->operatorLatihan($latihan)->delete();
        $latihan->forceFill(['kunci_pengawas' => null])->save();

        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => 45,
            'jadwal_mulai' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        $this->assertNotNull($this->operatorLatihan($latihan));
        $this->assertNotNull($latihan->fresh()->kunci_pengawas);
        $this->assertSame([45, 45], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('durasi_menit')->all());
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
            'durasi_menit' => 15,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('pesan');

        $this->assertSame(1, Sekolah::whereNotNull('latihan_untuk_id')->count());
    }

    public function test_jumlah_siswa_dibatasi(): void
    {
        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'jumlah_siswa' => SimulasiSekolah::SISWA_PALING_BANYAK + 1,
            'durasi_menit' => 15,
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
        $sesiLama = $this->sesi($latihan)->first();
        $peserta = $sesiLama->peserta()->firstOrFail();
        $soal = $peserta->paket->soal()->firstOrFail();

        $peserta->update(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()]);
        $peserta->jawaban()->create(['soal_id' => $soal->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        $akun = $latihan->pengguna()->orderBy('id')->pluck('id')->all();

        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => 15,
            'jadwal_mulai' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        $this->assertNull(SesiUjian::find($sesiLama->id));
        $this->assertNull(PesertaUjian::find($peserta->id));
        $this->assertSame($akun, $latihan->pengguna()->orderBy('id')->pluck('id')->all());
        $this->assertSame('belum_masuk', $this->sesi($latihan)->first()->peserta()->firstOrFail()->status);
    }

    public function test_hapus_simulasi_dan_hapus_sekolah_asli_bersih_walaupun_sudah_diujikan(): void
    {
        $latihan = $this->buat();
        $peserta = $this->sesi($latihan)->first()->peserta()->firstOrFail();
        $peserta->jawaban()->create(['soal_id' => $peserta->paket->soal()->firstOrFail()->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        $this->delete('/operator/simulasi')->assertSessionHas('berhasil');
        $this->assertNull(Sekolah::find($latihan->id));
        $this->assertSame(0, Pengguna::where('sekolah_id', $latihan->id)->count());

        $latihan = $this->buat();
        $peserta = $this->sesi($latihan)->first()->peserta()->firstOrFail();
        $peserta->jawaban()->create(['soal_id' => $peserta->paket->soal()->firstOrFail()->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        HapusSekolah::hapus($this->sekolah->fresh());

        $this->assertSame(0, Sekolah::count());
    }

    public function test_operator_lain_tidak_menyentuh_simulasi_sekolah_ini(): void
    {
        $latihan = $this->buat();
        $lain = $this->operatorDi(Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]), 'operatorlain');

        $this->actingAs($lain)->delete('/operator/simulasi')->assertNotFound();
        $this->post('/operator/simulasi/ulangi', ['durasi_menit' => 15, 'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i')])->assertNotFound();
        $this->get('/operator/simulasi/kartu')->assertNotFound();

        $this->assertNotNull(Sekolah::find($latihan->id));
    }

    public function test_kartu_siswa_latihan_dicetak_per_kelas(): void
    {
        $latihan = $this->buat(3, duaRuang: true);
        $kedua = $latihan->kelas()->where('nama', 'X Latihan 2')->sole();

        // QR kartu latihan membuka alamat masuk sekolah latihan, bukan sekolah asli.
        $this->get('/operator/simulasi/kartu')->assertOk()->assertSee('Siswa Latihan 01')
            ->assertDontSee('Siswa Latihan 03')
            ->assertSee('data-alamat-masuk="'.url($latihan->kode).'"', false);
        $this->get('/operator/simulasi/kartu?kelas='.$kedua->id)->assertOk()->assertSee('Siswa Latihan 03');

        $lain = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $tahun = $lain->tahunAjaran()->create(['nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelasLain = $lain->kelas()->create(['tahun_ajaran_id' => $tahun->id, 'nama' => 'X A', 'tingkat' => 10]);

        $this->get('/operator/simulasi/kartu?kelas='.$kelasLain->id)->assertNotFound();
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
