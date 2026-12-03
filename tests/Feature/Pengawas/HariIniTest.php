<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Operator melihat semua ruang yang ujian hari ini beserta angkanya, dan
// satu papan berisi semua siswanya. Pengawas tetap hanya ruangnya sendiri.
class HariIniTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_beranda_operator_hanya_berisi_ruang_hari_ini_beserta_angkanya(): void
    {
        $this->buatSesi('Ruang 7', now()->subMinutes(5), 'Andi Saputra', '0057777777');
        $this->buatSesi('Ruang 8', now()->addDay(), 'Besok Saja', '0058888881');
        $this->buatSesi('Ruang 9', now()->subDay(), 'Kemarin Saja', '0059999991');

        $this->mulaiUjian();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Beranda')
                ->has('sesi', 2)
                ->where('sesi.0.ruangan', 'Ruang 3')
                ->where('sesi.0.ringkasan', ['mengerjakan' => 1])
                ->where('sesi.1.ruangan', 'Ruang 7')
                ->where('sesi.1.ringkasan', ['belum_masuk' => 1])
        );
    }

    // Panah pindah ruang di papan pantau dan tanggal untuk tombol cetak hari
    // ini, operator saja, 3 Desember 2026. Ruang hari lain tidak ikut.
    public function test_papan_pantau_operator_menyebut_ruang_sebelum_dan_sesudahnya(): void
    {
        // Jam yang sama, jadi urut nama ruang. Jam lain bisa melewati tengah malam.
        $nanti = $this->buatSesi('Ruang 7', $this->sesi->jadwal_mulai, 'Andi Saputra', '0057777777');
        $this->buatSesi('Ruang 8', now()->addDay(), 'Besok Saja', '0058888881');

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tanggal', today()->toDateString())
        );

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tetangga.sebelum', null)
                ->where('tetangga.sesudah.id', $nanti->id)
                ->where('tetangga.sesudah.ruangan', 'Ruang 7')
        );

        $this->get('/pengawas/sesi/'.$nanti->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tetangga.sebelum.id', $this->sesi->id)
                ->where('tetangga.sesudah', null)
        );

        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tetangga', null)
        );
    }

    // Ruang di jam yang sama urut jenjang dulu, keputusan pemilik produk 30
    // November 2026. Database laptop mengurutkan huruf mentah, jadi tanpa urut
    // jenjang 10 A sebelum 9 A. Tingkat dan jumlah terkunci untuk kotak
    // Urutkan operator.
    public function test_ruang_di_jam_yang_sama_urut_jenjang_dulu(): void
    {
        $mulai = now()->subMinutes(5)->startOfMinute();
        $this->buatSesi('10 A', $mulai, 'Andi Saputra', '0057777777');
        $sembilan = $this->buatSesi('9 A', $mulai, 'Budi Santoso', '0057777778');
        $sembilan->update(['status' => 'berjalan', 'token' => '135790', 'token_dibuka_pada' => $mulai]);
        $sembilan->peserta()->update([
            'status' => 'mengerjakan', 'terkunci' => true, 'mulai_pada' => now(),
            'waktu_selesai' => now()->addHour(), 'terakhir_sinkron' => now(),
        ]);

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sesi.0.ruangan', 'Ruang 3')
                ->where('sesi.0.tingkat', null)
                ->where('sesi.1.ruangan', '9 A')
                ->where('sesi.1.tingkat', 9)
                ->where('sesi.1.terkunci', 1)
                ->where('sesi.2.ruangan', '10 A')
                ->where('sesi.2.terkunci', 0)
        );

        $this->get('/pengawas/hari-ini')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sesi.1.nama', '9 A · '.$mulai->format('H:i'))
                ->where('sesi.2.nama', '10 A · '.$mulai->format('H:i'))
        );
    }

    public function test_beranda_guru_tetap_hanya_sesi_yang_dia_awasi(): void
    {
        $this->buatSesi('Ruang 7', now()->subMinutes(5), 'Andi Saputra', '0057777777');

        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('sesi', 1)
                ->where('sesi.0.ruangan', 'Ruang 3')
                ->where('sesi.0.ringkasan', [])
        );
    }

    public function test_papan_gabungan_berisi_siswa_semua_ruang_hari_ini(): void
    {
        $ruang7 = $this->buatSesi('Ruang 7', now()->subMinutes(5), 'Andi Saputra', '0057777777');
        $this->buatSesi('Ruang 8', now()->addDay(), 'Besok Saja', '0058888881');

        $this->actingAs($this->operator)->get('/pengawas/hari-ini')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/HariIni')
                ->has('sesi', 2)
                ->where('sesi.1.id', $ruang7->id)
                ->has('peserta', 2)
                ->where('peserta.0.nama', 'Andi Saputra')
                // Dipakai kotak cari di layar ini. Papan pantau tidak membawanya.
                ->has('peserta.0.nomor_induk')
                ->where('peserta.0.ruangan', 'Ruang 7')
                ->where('peserta.0.sesi_dibuka', false)
                ->where('peserta.1.nama', 'Siti Rahma')
                ->where('peserta.1.sesi_dibuka', true)
        );
    }

    public function test_siswa_sekolah_lain_tidak_ikut(): void
    {
        $sekolahLain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunLain = TahunAjaran::create([
            'sekolah_id' => $sekolahLain->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);

        $this->buatSesi('Ruang 1', now()->subMinutes(5), 'Siti Tetangga', '0058888888', $tahunLain->id, $sekolahLain->id);

        $this->actingAs($this->operator)->get('/pengawas/hari-ini')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('sesi', 1)
                ->has('peserta', 1)
                ->where('peserta.0.nama', 'Siti Rahma')
        );

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 1)
        );
    }

    // Kedua layar operator bertanya penanda tiap 5 detik sejak 2 Desember
    // 2026. Tanya itu tidak boleh ikut membaca daftar siswa semua ruang.
    public function test_tanya_penanda_tidak_membaca_daftar_ruang(): void
    {
        $this->buatSesi('Ruang 7', now()->subMinutes(5), 'Andi Saputra', '0057777777');

        foreach (['/pengawas' => 'Pengawas/Beranda', '/pengawas/hari-ini' => 'Pengawas/HariIni'] as $alamat => $komponen) {
            DB::enableQueryLog();
            $this->actingAs($this->operator)->get($alamat)->assertOk();
            $penuh = count(DB::getQueryLog());
            DB::flushQueryLog();

            $props = $this->tanyaPenanda($alamat, $komponen);
            $ringan = count(DB::getQueryLog());
            DB::disableQueryLog();
            DB::flushQueryLog();

            $this->assertIsString($props['penanda']);
            $this->assertSame(['penanda'], array_values(array_intersect(array_keys($props), ['penanda', 'sesi', 'jadwal', 'peserta', 'tidakHadir'])));
            $this->assertLessThan($penuh - 3, $ringan, $alamat);
        }
    }

    public function test_penanda_berubah_mengikuti_keadaan_ruang(): void
    {
        $beranda = fn () => $this->tanyaPenanda('/pengawas', 'Pengawas/Beranda')['penanda'];
        $semua = fn () => $this->tanyaPenanda('/pengawas/hari-ini', 'Pengawas/HariIni')['penanda'];

        $awal = [$beranda(), $semua()];
        $token = $this->mulaiUjian()['token_sesi'];
        $mulai = [$beranda(), $semua()];

        $this->assertNotSame($awal[0], $mulai[0]);
        $this->assertNotSame($awal[1], $mulai[1]);

        // Jawaban hanya mengubah Semua siswa hari ini, karena tabel beranda
        // tidak menulis angka terjawab.
        $soal = $this->soalPaket[0];
        $this->kirimSinkron($token, [[
            'soal_id' => $soal->id, 'pilihan_ids' => [$this->pilihanBenar($soal)], 'ragu' => false, 'versi_lokal' => 1,
        ]])->assertOk();

        $this->assertSame($mulai[0], $beranda());
        $this->assertNotSame($mulai[1], $sesudahJawab = $semua());

        $this->peserta->forceFill(['terkunci' => true])->save();
        $this->assertNotSame($mulai[0], $terkunci = $beranda());

        $this->sesi->update(['pengawas_id' => $this->operator->id]);
        $this->assertNotSame($terkunci, $beranda());

        // Ruang sekolah lain tidak ikut terbaca.
        $sekolahLain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunLain = TahunAjaran::create(['sekolah_id' => $sekolahLain->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $sebelum = $semua();
        $this->buatSesi('Ruang 1', now()->subMinutes(5), 'Siti Tetangga', '0058888888', $tahunLain->id, $sekolahLain->id);

        $this->assertSame($sebelum, $semua());
        $this->assertNotSame($sesudahJawab, $sebelum);
    }

    public function test_guru_tidak_menerima_penanda(): void
    {
        $this->assertNull($this->tanyaPenanda('/pengawas', 'Pengawas/Beranda', $this->guru)['penanda']);
    }

    // Seperti router.reload({ only: ['penanda'] }) di layar. ReloadRequest
    // bawaan Inertia tidak mengirim tajuk X-Inertia, jadi ditulis sendiri.
    private function tanyaPenanda(string $alamat, string $komponen, ?Pengguna $orang = null): array
    {
        $orang ??= $this->operator;
        $versi = $this->actingAs($orang)->get($alamat)->viewData('page')['version'];

        if (DB::logging()) {
            DB::flushQueryLog();
        }

        $props = $this->actingAs($orang)->get($alamat, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $versi,
            'X-Inertia-Partial-Component' => $komponen,
            'X-Inertia-Partial-Data' => 'penanda',
        ])->assertOk()->json('props');

        $this->assertArrayHasKey('penanda', $props);

        return $props;
    }

    public function test_guru_tidak_membuka_papan_gabungan(): void
    {
        $this->actingAs($this->guru)->get('/pengawas/hari-ini')->assertForbidden();
    }

    // Tanggal langganan bisa terlewat di tengah pekan ujian.
    public function test_langganan_habis_tidak_mengunci_papan_gabungan(): void
    {
        $this->guru->sekolah->update(['berlangganan_sampai' => now()->subMonth()]);

        $this->actingAs($this->operator)->get('/pengawas/hari-ini')->assertOk();
    }

    private function buatSesi(
        string $ruangan,
        Carbon $mulai,
        string $nama,
        string $nisn,
        ?int $tahunId = null,
        ?int $sekolahId = null,
    ): SesiUjian {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $tahunId ?? $this->tahun->id,
            'nama' => 'UAS '.$ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addHours(2),
            'status' => 'terjadwal',
        ]);

        $siswa = Pengguna::create([
            'sekolah_id' => $sekolahId ?? $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => $nisn,
            'kata_sandi' => 'rahasia123',
        ]);

        $sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);

        return $sesi;
    }
}
