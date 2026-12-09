<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\LogAudit;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\AnalisisButir;
use App\Support\KumpulkanPeserta;
use App\Support\RekapNilaiExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Siswa yang sakit atau berhalangan mengerjakan dari rumah, keputusan pemilik
// produk 5 Oktober 2026. Tidak ada yang mengawasi. Pengawas yang pertama tahu
// kursinya kosong, jadi laporannya adalah centang yang dihapus di daftar
// hadir, lalu operator yang mengizinkan. Siswanya tetap di ruang semula dengan
// paket yang sama dan waktu penuh, dan nilainya hanya diberi tanda.
class DariRumahTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');

        // Tidak datang ke ruang, jadi pengawas tidak mencentangnya.
        $this->peserta->forceFill(['hadir' => false])->save();
    }

    public function test_operator_mengizinkan_siswa_mengerjakan_dari_rumah(): void
    {
        $this->izinkanDariRumah($this->operator)->assertOk();

        $this->peserta->refresh();
        $this->assertTrue($this->peserta->dari_rumah);
        $this->assertTrue($this->peserta->hadir);
    }

    // Pengawas tidak tahu siswa yang tidak datang itu sakit atau membolos.
    // Yang tahu adalah sekolah lewat surat orang tua, jadi hanya operator.
    public function test_pengawas_ruang_dan_pengawas_dari_link_tidak_boleh_mengizinkan(): void
    {
        $this->izinkanDariRumah($this->guru)->assertForbidden();

        $dariLink = $this->buatAkun(Peran::Pengawas, 'pengawas-link');
        $this->sesi->forceFill(['pengawas_id' => $dariLink->id])->save();

        $this->izinkanDariRumah($dariLink)->assertForbidden();

        $this->assertFalse($this->peserta->fresh()->dari_rumah);
    }

    public function test_siswa_yang_sudah_mulai_tidak_bisa_dipindah_ke_rumah(): void
    {
        $this->peserta->forceFill(['hadir' => true])->save();
        $this->mulaiUjian();

        $this->izinkanDariRumah($this->operator)->assertStatus(422);

        $this->assertFalse($this->peserta->fresh()->dari_rumah);
    }

    // Sebelum ruangnya dibuka belum ada yang tahu siapa yang tidak datang.
    public function test_belum_bisa_diizinkan_sebelum_ruangnya_dibuka(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();

        $this->izinkanDariRumah($this->operator)->assertStatus(422);

        $this->assertFalse($this->peserta->fresh()->dari_rumah);
    }

    // Centang yang terlanjur diberi tidak bisa dihapus sesudah ruang dibuka,
    // misalnya ruang yang dibuka operator langsung dari beranda. Siswa yang
    // belum masuk tetap boleh diizinkan dari rumah, keputusan pemilik produk
    // 3 Desember 2026.
    public function test_siswa_yang_dicentang_tapi_belum_masuk_tetap_bisa_dari_rumah(): void
    {
        $this->peserta->forceFill(['hadir' => true])->save();

        $this->izinkanDariRumah($this->operator)->assertOk();

        $this->assertTrue($this->peserta->fresh()->dari_rumah);
        $this->mulaiTanpaToken()->assertOk();
    }

    // Laporan pengawas adalah centang yang dihapus. Operator melihatnya dari
    // pita di layar Pengawasan, lalu daftar yang langsung tersaring. Pita
    // baru menghitungnya 15 menit sesudah jam mulai, keputusan pemilik produk
    // 22 November 2026, tetapi lencana dan tombolnya sudah ada sejak awal.
    public function test_operator_melihat_siswa_yang_tidak_dicentang_pengawas(): void
    {
        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.tidak_hadir', true)
            ->assertJsonPath('peserta.0.perlu_keputusan', false);

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tidakHadir', 0)
        );

        $this->travelTo($this->sesi->jadwal_mulai->copy()->addMinutes(15));

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tidakHadir', 1)
        );

        $this->actingAs($this->operator)->get('/pengawas/hari-ini?tidak-hadir=1')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('hanyaTidakHadir', true)
                ->where('peserta.0.tidak_hadir', true)
                ->where('peserta.0.perlu_keputusan', true)
        );

        $this->izinkanDariRumah($this->operator)->assertOk();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tidakHadir', 0)
        );
    }

    // Ruang yang sudah ditutup tidak bisa ditolong lagi, jadi tidak ikut
    // dihitung di pita.
    public function test_siswa_tidak_hadir_di_ruang_yang_ditutup_tidak_dihitung(): void
    {
        $this->travelTo($this->sesi->jadwal_mulai->copy()->addMinutes(15));
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tidakHadir', 0)
        );
    }

    // Siswa yang belum mulai ditahan jam ruang, jadi izin sesudah jam selesai
    // ruang tidak berguna. Untuk dia jadwal susulan, PRD 7.4. Pita operator
    // juga tidak menghitungnya lagi.
    public function test_sesudah_jam_selesai_ruang_tidak_bisa_diizinkan_dan_tidak_dihitung(): void
    {
        $this->travelTo($this->sesi->jadwal_mulai->copy()->addMinutes(15));
        $this->sesi->forceFill(['jadwal_selesai' => now()->subMinute()])->save();

        $this->izinkanDariRumah($this->operator)->assertStatus(422);
        $this->assertFalse($this->peserta->fresh()->dari_rumah);

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tidakHadir', 0)
        );
    }

    public function test_siswa_dari_rumah_mulai_tanpa_token(): void
    {
        $this->izinkanDariRumah($this->operator);

        $this->mulaiTanpaToken()->assertOk();

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    // Siswa yang sakit seharian diizinkan dari rumah untuk ujian pagi dan
    // siang. Ruang pagi belum ditutup waktu ruang siang dibuka, dan tanpa
    // nomor ujian pintu tanpa token mengambil kepesertaan pagi yang sudah
    // dikumpulkan, lalu siswa dibalas "Ujian ini sudah dikumpulkan".
    public function test_dua_ujian_dari_rumah_sehari_membuka_ujian_yang_dipilih(): void
    {
        $this->izinkanDariRumah($this->operator)->assertOk();
        $this->mulaiTanpaToken()->assertOk();
        KumpulkanPeserta::tutup($this->peserta->fresh());

        $siang = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 2 Ruang 5',
            'ruangan' => 'Ruang 5',
            'pengawas_id' => $this->guru->id,
            'jadwal_mulai' => now()->subMinutes(2),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
            'token' => '771204',
            'token_dibuka_pada' => now()->subMinute(),
        ]);

        $pesertaSiang = $siang->peserta()->create([
            'siswa_id' => $this->siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
            'hadir' => true,
            'dari_rumah' => true,
        ]);

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '', 'tujuan' => $pesertaSiang->id])
            ->assertOk()
            ->assertJsonPath('peserta_id', $pesertaSiang->id);

        $this->assertSame('mengerjakan', $pesertaSiang->fresh()->status);
        $this->assertSame('dikumpulkan', $this->peserta->fresh()->status);
    }

    public function test_siswa_dari_rumah_ditolak_sesudah_ruangnya_ditutup(): void
    {
        $this->izinkanDariRumah($this->operator);
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->mulaiTanpaToken()->assertStatus(422)->assertJson(['kode' => 'token_salah']);
    }

    public function test_siswa_biasa_tanpa_token_tetap_ditolak(): void
    {
        $this->peserta->forceFill(['hadir' => true])->save();

        $this->mulaiTanpaToken()->assertStatus(422)->assertJson(['kode' => 'token_salah']);
    }

    public function test_perangkat_kedua_siswa_dari_rumah_tetap_ditolak_dan_tercatat(): void
    {
        $this->izinkanDariRumah($this->operator);
        $this->mulaiTanpaToken()->assertOk();

        $this->mulaiTanpaToken()->assertStatus(422)->assertJson(['kode' => 'sesi_pindah']);

        $this->assertSame(1, LogAudit::where('aksi', 'perangkat_baru')->count());
    }

    // PRD 12: siswa yang membuka aplikasi lain dicatat dan ditampilkan. Angka
    // dari perangkat selalu diambil yang terbesar, karena kiriman bisa
    // diulang atau tiba tidak berurutan.
    public function test_jumlah_keluar_halaman_tersimpan_dan_tidak_pernah_turun(): void
    {
        $this->peserta->forceFill(['hadir' => true])->save();
        $token = $this->mulaiUjian()['token_sesi'];

        $this->kirimKeluar($token, 3)->assertOk();
        $this->assertSame(3, $this->peserta->fresh()->jumlah_keluar);

        $this->kirimKeluar($token, 1)->assertOk();
        $this->assertSame(3, $this->peserta->fresh()->jumlah_keluar);

        $this->kirimKeluar($token, 5, 'kumpulkan')->assertOk();
        $this->assertSame(5, $this->peserta->fresh()->jumlah_keluar);
    }

    // Perangkat baru melanjutkan hitungan, bukan mulai dari nol lalu kalah
    // oleh angka lama di server.
    public function test_perangkat_baru_menerima_jumlah_keluar_dari_server(): void
    {
        $this->peserta->forceFill(['hadir' => true, 'jumlah_keluar' => 4])->save();

        $this->assertSame(4, $this->mulaiUjian()['jumlah_keluar']);
    }

    public function test_tanda_dari_rumah_sampai_ke_papan_pantau_beranda_dan_rekap(): void
    {
        $this->izinkanDariRumah($this->operator);
        $this->peserta->forceFill(['jumlah_keluar' => 3])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.dari_rumah', true)
            ->assertJsonPath('peserta.0.jumlah_keluar', 3)
            // Tombol izin tidak ditawarkan untuk ruang yang sudah ditutup.
            ->assertJsonPath('peserta.0.sesi_ditutup', false);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('ujian.0.dari_rumah', true)
        );

        $rekap = AnalisisButir::rekap($this->paket);
        $this->assertTrue($rekap[0]['dari_rumah']);
        $this->assertSame(3, $rekap[0]['jumlah_keluar']);

        $catatan = RekapNilaiExcel::buat($this->paket, $rekap)->getActiveSheet()->getCell('L11')->getValue();
        $this->assertStringContainsString('Dari rumah', $catatan);
        $this->assertStringContainsString('Keluar halaman 3 kali', $catatan);
    }

    public function test_daftar_hadir_cetak_menulis_dari_rumah(): void
    {
        $this->izinkanDariRumah($this->operator);

        $this->actingAs($this->operator)
            ->get('/pengawas/sesi/'.$this->sesi->id.'/daftar-hadir')
            ->assertOk()
            ->assertSeeInOrder(['Siti Rahma', 'Dari rumah']);
    }

    private function izinkanDariRumah(Pengguna $oleh): TestResponse
    {
        return $this->actingAs($oleh)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang',
            ['dari_rumah' => true],
        );
    }

    private function mulaiTanpaToken(): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson('/api/ujian/mulai', ['token' => '']);
    }

    private function kirimKeluar(string $tokenSesi, int $keluar, string $alamat = 'sinkron'): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson(
            '/api/ujian/'.$alamat,
            ['perubahan' => [], 'keluar' => $keluar],
            ['X-Token-Sesi' => $tokenSesi],
        );
    }
}
