<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\BukaKembali;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Tombol buka kembali wajib ada, karena tanpanya satu perangkat rusak berarti
// satu siswa kehilangan ujiannya. Sekaligus fitur yang paling mungkin
// disalahgunakan, jadi wewenangnya dipisah dan setiap penekanan dicatat.
class PengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->panitia = $this->buatAkun(Peran::Operator, 'panitia');
    }

    public function test_papan_pantau_menampilkan_status_tiap_peserta(): void
    {
        $this->mulaiUjian();

        $balasan = $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau');

        $balasan->assertOk()
            ->assertJsonPath('peserta.0.nama', 'Siti Rahma')
            ->assertJsonPath('peserta.0.keadaan', 'mengerjakan')
            ->assertJsonPath('ringkasan.mengerjakan', 1);

        $this->assertNotEmpty($balasan->json('waktu_server'));
    }

    // Siswa yang datang terlambat ditandai hadir lewat dua tombol menit,
    // misalnya 30 menit sampai jam sesi atau 90 menit penuh. Dua tombol itu
    // hanya muncul kalau waktu penuhnya memang melewati jam sesi.
    public function test_siswa_terlambat_mendapat_dua_pilihan_menit(): void
    {
        $this->peserta->forceFill(['hadir' => false])->save();
        $this->sesi->forceFill(['jadwal_selesai' => now()->addMinutes(30)->addSeconds(30)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.waktu_bisa_dipotong', true)
            ->assertJsonPath('peserta.0.menit_sampai_jam_sesi', 30)
            ->assertJsonPath('peserta.0.durasi_menit', 90)
            ->assertJsonPath('peserta.0.jam_selesai_sesi', $this->sesi->jadwal_selesai->format('H:i'));

        $this->sesi->forceFill(['jadwal_selesai' => now()->addHours(2)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.waktu_bisa_dipotong', false);
    }

    public function test_perangkat_yang_lebih_dua_menit_diam_ditandai_terputus(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinutes(3)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.keadaan', 'terputus')
            ->assertJsonPath('peserta.0.diam_menit', 3)
            ->assertJsonPath('ringkasan.terputus', 1);
    }

    public function test_menit_diam_hanya_untuk_yang_terputus(): void
    {
        $this->mulaiUjian();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.keadaan', 'mengerjakan')
            ->assertJsonPath('peserta.0.diam_menit', null);
    }

    // Layar tidak menggambar tombol Buka kembali yang pasti ditolak untuk
    // pengawas. Tandanya dihitung dari aturan yang sama dengan wewenangnya.
    public function test_tanda_buka_kembali_pengawas_mengikuti_wewenangnya(): void
    {
        $tanda = fn () => $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta.0.pengawas_boleh_buka_kembali');

        $this->mulaiUjian();
        $this->assertTrue($tanda());

        $this->peserta->forceFill(['jumlah_buka_kembali' => 2])->save();
        $this->assertFalse($tanda());

        $this->peserta->forceFill(['jumlah_buka_kembali' => 0, 'status' => 'dikumpulkan'])->save();
        $this->assertFalse($tanda());
    }

    public function test_yang_bermasalah_naik_ke_atas_lalu_urut_nama(): void
    {
        foreach ([['Andi', 0], ['Zaki', 3], ['Bayu', 3], ['Yuni', 0]] as [$nama, $diamMenit]) {
            $siswa = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $nama,
                'identitas' => 'nisn-'.strtolower($nama),
                'kata_sandi' => 'rahasia123',
            ]);

            $this->sesi->peserta()->create([
                'siswa_id' => $siswa->id,
                'paket_id' => $this->paket->id,
                'status' => 'mengerjakan',
                'mulai_pada' => now()->subHour(),
                'terakhir_sinkron' => now()->subMinutes($diamMenit),
            ]);
        }

        $urutan = $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta.*.nama');

        $this->assertSame(['Bayu', 'Zaki', 'Siti Rahma', 'Andi', 'Yuni'], $urutan);
    }

    public function test_yang_bukan_pengawas_sesi_itu_ditolak(): void
    {
        $orangLain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($orangLain)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertForbidden();
    }

    public function test_izinkan_masuk_ulang_mengosongkan_token_sesi(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];

        $this->actingAs($this->guru)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertOk();

        $this->assertNull($this->peserta->fresh()->token_sesi);

        $this->kirimSinkron($token, [])->assertStatus(422)->assertJson(['kode' => 'token_salah']);
    }

    public function test_pengawas_membuka_kembali_ujian_yang_belum_dikumpulkan(): void
    {
        $this->mulaiUjian();
        $lama = $this->peserta->fresh()->waktu_selesai;

        $this->actingAs($this->guru)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'perangkat_rusak', 'tambahan_menit' => 15],
        )->assertOk();

        $this->peserta->refresh();

        $this->assertSame('mengerjakan', $this->peserta->status);
        $this->assertSame(1, $this->peserta->jumlah_buka_kembali);
        $this->assertNull($this->peserta->token_sesi, 'Token baru wajib supaya perangkat lama mati.');
        $this->assertEqualsWithDelta(15 * 60, $lama->diffInSeconds($this->peserta->waktu_selesai), 5);

        $catatan = BukaKembali::firstOrFail();

        $this->assertSame('perangkat_rusak', $catatan->alasan);
        $this->assertSame($this->guru->id, $catatan->oleh_id);
        $this->assertIsArray($catatan->jawaban_beku);

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'buka_kembali',
            'obyek_id' => $this->peserta->id,
        ]);
    }

    public function test_pengawas_tidak_boleh_membuka_ujian_yang_sudah_dikumpulkan(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->actingAs($this->guru)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'salah_tekan_kumpulkan', 'tambahan_menit' => 10],
        )->assertForbidden();

        $this->assertSame('dikumpulkan', $this->peserta->fresh()->status);
    }

    public function test_panitia_boleh_membuka_ujian_yang_sudah_dikumpulkan(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->actingAs($this->panitia)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'salah_tekan_kumpulkan', 'tambahan_menit' => 10],
        )->assertOk();

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    public function test_alasan_lainnya_wajib_disertai_catatan(): void
    {
        $this->mulaiUjian();

        $this->actingAs($this->guru)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'lainnya', 'tambahan_menit' => 10],
        )->assertStatus(422);

        $this->assertSame(0, BukaKembali::count());
    }

    public function test_tambahan_menit_wajib_diisi_dan_ada_batasnya(): void
    {
        $this->mulaiUjian();
        $alamat = '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali';

        $this->actingAs($this->guru)->postJson($alamat, ['alasan' => 'listrik_padam'])->assertStatus(422);
        $this->actingAs($this->guru)
            ->postJson($alamat, ['alasan' => 'listrik_padam', 'tambahan_menit' => 90])
            ->assertStatus(422);
    }

    public function test_lebih_dari_dua_kali_ditolak_dan_meminta_admin(): void
    {
        $this->mulaiUjian();
        $alamat = '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali';
        $isian = ['alasan' => 'jaringan_bermasalah', 'tambahan_menit' => 5];

        $this->actingAs($this->guru)->postJson($alamat, $isian)->assertOk();
        $this->actingAs($this->guru)->postJson($alamat, $isian)->assertOk();
        $this->actingAs($this->guru)->postJson($alamat, $isian)->assertForbidden();

        $this->assertSame(2, BukaKembali::count());

        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)->postJson($alamat, $isian)->assertOk();
        $this->assertSame(3, $this->peserta->fresh()->jumlah_buka_kembali);
    }

    public function test_salinan_beku_menyimpan_jawaban_pada_detik_sebelum_dibuka(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];
        $soal = $this->soalPaket[0];

        $this->kirimSinkron($token, [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 1,
        ]]);

        $this->actingAs($this->guru)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'perangkat_rusak', 'tambahan_menit' => 5],
        )->assertOk();

        $beku = BukaKembali::firstOrFail()->jawaban_beku;

        $this->assertCount(1, $beku);
        $this->assertSame($soal->id, $beku[0]['soal_id']);
    }
}
