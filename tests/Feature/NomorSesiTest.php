<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Keputusan pemilik produk 16 November 2026: ruang yang mulai pada jam yang
// sama di hari yang sama satu sesi. Ruang 07.30 Sesi 1, ruang 10.00 Sesi 2.
// Nomornya dihitung, tidak disimpan, dan tampil di layar operator selain di
// daftar hadir.
class NomorSesiTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_daftar_jadwal_menomori_sesi_per_jam_mulai_tiap_hari(): void
    {
        $this->ruang('Ruang 1', '2026-12-01 07:30');
        $this->ruang('Ruang 2', '2026-12-01 07:30');
        $this->ruang('Ruang 1', '2026-12-01 10:00');
        $this->ruang('Ruang 1', '2026-12-02 07:30');

        $this->actingAs($this->operator)->get('/operator/sesi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('daftar.0.nomor_sesi', 1)
                ->where('daftar.1.nomor_sesi', 1)
                ->where('daftar.2.nomor_sesi', 2)
                ->where('daftar.3.nomor_sesi', 1)
        );
    }

    // Ulangan harian dijadwalkan gurunya sendiri, kapan saja. Jamnya tidak
    // boleh menggeser nomor sesi ujian sekolah.
    public function test_ruang_ulangan_tidak_bernomor_dan_tidak_menggeser_sesi(): void
    {
        $hariIni = today()->format('Y-m-d');
        $ulangan = $this->ruang('X DKV 1', $hariIni.' 06:30');
        $this->isiUlangan($ulangan);
        $pagi = $this->ruang('Ruang 1', $hariIni.' 07:30');
        $siang = $this->ruang('Ruang 1', $hariIni.' 10:00');

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(function (AssertableInertia $halaman) use ($ulangan, $pagi, $siang) {
            $nomor = collect($halaman->toArray()['props']['sesi'])->pluck('nomor_sesi', 'id');

            $this->assertNull($nomor[$ulangan->id]);
            $this->assertSame(1, $nomor[$pagi->id]);
            $this->assertSame(2, $nomor[$siang->id]);
        });
    }

    // Guru hanya melihat ruangnya sendiri, tetapi nomornya tetap dihitung dari
    // semua ruang sekolah hari itu.
    public function test_guru_yang_hanya_mengawasi_ruang_siang_melihat_sesi_dua(): void
    {
        $hariIni = today()->format('Y-m-d');
        $this->ruang('Ruang 1', $hariIni.' 07:30');
        $siang = $this->ruang('Ruang 2', $hariIni.' 10:00');
        $siang->forceFill(['pengawas_id' => $this->guru->id])->save();

        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('sesi', 1)
                ->where('sesi.0.nomor_sesi', 2)
        );
    }

    private function ruang(string $ruangan, string $mulai): SesiUjian
    {
        $mulai = Carbon::parse($mulai);

        return SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ]);
    }

    private function isiUlangan(SesiUjian $sesi): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => 'njxq82742',
            'kata_sandi' => 'rahasia123',
        ]);

        $sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci'])->id,
            'status' => 'belum_masuk',
        ]);
    }
}
