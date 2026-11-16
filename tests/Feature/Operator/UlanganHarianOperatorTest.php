<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\BerandaOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Operator tidak mengurus ulangan harian, keputusan pemilik produk 30 Oktober
// 2026. Paket dan ruangnya tidak tampil di layar operator, kecuali di
// Pengawasan, supaya operator tetap bisa menolong siswa di hari itu.
class UlanganHarianOperatorTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    private PaketUjian $ulangan;

    private SesiUjian $ruang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator1');

        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => 'siti1',
            'kata_sandi' => 'rahasia123',
        ]);
        $this->kelas->siswa()->attach($siswa->id, ['nomor_absen' => 1]);

        $this->ulangan = $this->buatPaketDraf([
            'nama' => 'UH Aljabar', 'jenis_ujian' => 'UH', 'status' => 'terkunci', 'dikunci_pada' => now(), 'durasi_menit' => 60,
        ]);
        $this->ulangan->kelas()->attach($this->kelas->id);

        $this->ruang = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ulangan harian · XII DKV 1 · 07:30',
            'ruangan' => 'XII DKV 1',
            'pengawas_id' => $this->guru->id,
            'jadwal_mulai' => today()->setTime(7, 30),
            'jadwal_selesai' => today()->setTime(8, 30),
            'status' => 'terjadwal',
        ]);
        $this->ruang->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $this->ulangan->id, 'status' => 'belum_masuk']);
    }

    public function test_paket_ulangan_tidak_tampil_di_paket_ujian_dan_beranda(): void
    {
        $this->actingAs($this->operator)->get('/operator/paket')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->has('menunggu', 0)
                ->has('lainnya', 0));

        $beranda = BerandaOperator::untuk($this->guru->sekolah_id);

        $this->assertSame([], $beranda['paket']);
        $this->assertSame([], $beranda['perluTindakan']);
    }

    public function test_alamat_paket_ulangan_milik_operator_ditolak(): void
    {
        $alamat = '/operator/paket/'.$this->ulangan->id;

        $this->actingAs($this->operator)->get($alamat)->assertNotFound();
        $this->actingAs($this->operator)->post($alamat.'/kembalikan')->assertNotFound();
        $this->actingAs($this->operator)->delete($alamat)->assertNotFound();

        $this->assertSame('terkunci', $this->ulangan->fresh()->status);
    }

    public function test_ruang_ulangan_tidak_tampil_di_jadwal_ujian_dan_tidak_bisa_diubah(): void
    {
        $this->actingAs($this->operator)->get('/operator/sesi')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('daftar', 0));

        $this->actingAs($this->operator)->get('/operator/sesi/jadwalkan')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('paket', 0));

        $this->actingAs($this->operator)->get('/operator/sesi/'.$this->ruang->id)->assertNotFound();
        $this->actingAs($this->operator)->delete('/operator/sesi/'.$this->ruang->id)->assertNotFound();

        $this->assertDatabaseHas('sesi_ujian', ['id' => $this->ruang->id]);
    }

    // Link pengawas mengosongkan pengawas ruangnya, jadi guru yang menjaga
    // kelasnya akan tercopot.
    public function test_link_pengawas_tidak_dibuat_untuk_ruang_ulangan(): void
    {
        $this->actingAs($this->operator)->post('/pengawas/sesi/'.$this->ruang->id.'/link')->assertForbidden();

        $this->assertSame($this->guru->id, $this->ruang->fresh()->pengawas_id);
    }

    public function test_paket_uts_tidak_bisa_menumpang_ke_ruang_ulangan(): void
    {
        $uts = $this->buatPaketDraf(['jenis_ujian' => 'UTS', 'status' => 'terkunci', 'dikunci_pada' => now()]);
        $budi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id, 'peran' => Peran::Siswa, 'nama' => 'Budi', 'identitas' => 'budi1', 'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($this->operator)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $uts->id,
            'ruangan' => 'XII DKV 1',
            'sesi' => [['jadwal_mulai' => today()->setTime(7, 30)->format('Y-m-d\TH:i'), 'siswa_id' => [$budi->id]]],
        ])->assertSessionHasErrors('ruangan');

        $this->assertSame(1, $this->ruang->peserta()->count());
    }

    public function test_operator_tidak_bisa_menjadwalkan_paket_ulangan(): void
    {
        $this->actingAs($this->operator)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $this->ulangan->id,
            'ruangan' => 'Ruang 9',
            'sesi' => [['jadwal_mulai' => today()->setTime(10, 0)->format('Y-m-d\TH:i'), 'siswa_id' => [$this->ruang->peserta()->value('siswa_id')]]],
        ])->assertSessionHasErrors('paket_id');
    }

    public function test_ruang_ulangan_tetap_tampil_di_pengawasan_operator(): void
    {
        $this->actingAs($this->operator)->get('/pengawas')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->has('sesi', 1)
                ->where('sesi.0.id', $this->ruang->id));
    }
}
