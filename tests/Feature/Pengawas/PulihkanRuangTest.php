<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Support\TutupSesi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Guru salah memilih ruang lewat link bersama, membuka sesinya, lalu menutupnya.
// Guru yang seharusnya mengawasi tidak bisa masuk lagi. Operator memulihkan
// ruangnya, keputusan pemilik produk 30 November 2026.
class PulihkanRuangTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    private string $kunci;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(9, 0));

        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->sesi->forceFill(['pengawas_id' => null])->save();

        $this->kunci = str_repeat('b', 32);
        $this->guru->sekolah->forceFill(['kunci_pengawas' => $this->kunci])->save();
    }

    public function test_ruang_yang_belum_dikerjakan_kembali_belum_dibuka_dan_bisa_dipilih_pengawas_lain(): void
    {
        $this->salahPilihLaluTutup();

        $this->actingAs($this->operator)
            ->post($this->alamatPulihkan())
            ->assertSessionHas('berhasil');

        $sesi = $this->sesi->fresh();
        $this->assertSame('terjadwal', $sesi->status);
        $this->assertNull($sesi->token);
        $this->assertNull($sesi->token_dibuka_pada);
        $this->assertNull($sesi->pengawas_id);
        $this->assertNull($sesi->perangkat_pengawas);
        $this->assertFalse($this->peserta->fresh()->hadir);

        Auth::logout();
        $this->flushSession();

        $this->pilih('Pak Budi')->assertRedirect('/pengawas/sesi/'.$this->sesi->id);
        $budi = Pengguna::where('nama', 'Pak Budi')->firstOrFail();
        $this->assertSame($budi->id, $this->sesi->fresh()->pengawas_id);

        $this->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['hadir' => [$this->peserta->id]])
            ->assertSessionHas('berhasil');
        $this->assertSame('berjalan', $this->sesi->fresh()->status);
        $this->assertTrue($this->peserta->fresh()->hadir);
    }

    public function test_ruang_yang_sudah_dikerjakan_dibuka_lagi_dan_pengawasnya_dilepas(): void
    {
        $rina = $this->salahPilihLaluTutup();
        $this->peserta->forceFill([
            'status' => 'mengerjakan',
            'mulai_pada' => now()->subMinutes(5),
            'waktu_selesai' => now()->addMinutes(85),
            'token_sesi' => str_repeat('s', 32),
        ])->save();

        $this->actingAs($this->operator)
            ->post($this->alamatPulihkan(), ['kosongkan_pengawas' => true])
            ->assertSessionHas('berhasil');

        $sesi = $this->sesi->fresh();
        $this->assertSame('berjalan', $sesi->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $sesi->token);
        $this->assertNull($sesi->pengawas_id);
        $this->assertSame(str_repeat('s', 32), $this->peserta->fresh()->token_sesi);
        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);

        $this->actingAs($rina)->get('/pengawas/sesi/'.$this->sesi->id)->assertForbidden();
    }

    public function test_pengawas_tetap_kalau_tidak_diminta_dikosongkan(): void
    {
        $rina = $this->salahPilihLaluTutup();
        $this->peserta->forceFill(['status' => 'mengerjakan', 'mulai_pada' => now(), 'waktu_selesai' => now()->addHour()])->save();

        $this->actingAs($this->operator)->post($this->alamatPulihkan(), ['kosongkan_pengawas' => false]);

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
        $this->assertSame($rina->id, $this->sesi->fresh()->pengawas_id);
    }

    // Guru salah ruang yang membuka tetapi belum menutup. Tokennya sudah di
    // papan tulis, jadi hanya pengawasnya yang dilepas.
    public function test_ruang_berjalan_hanya_dilepas_pengawasnya(): void
    {
        $this->pilih('Bu Rina');
        $this->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['hadir' => [$this->peserta->id]]);
        $token = $this->sesi->fresh()->token;

        $this->actingAs($this->operator)->post($this->alamatPulihkan())->assertSessionHas('berhasil');

        $sesi = $this->sesi->fresh();
        $this->assertSame('berjalan', $sesi->status);
        $this->assertSame($token, $sesi->token);
        $this->assertNull($sesi->pengawas_id);
    }

    public function test_jam_selesai_lewat_tanpa_siswa_mulai_ditolak(): void
    {
        $this->salahPilihLaluTutup();
        $this->travel(3)->hours();

        $this->actingAs($this->operator)
            ->post($this->alamatPulihkan())
            ->assertSessionHas('pesan', 'Jam ujian ruang ini sudah selesai. Pakai jadwal susulan.');

        $this->assertSame('ditutup', $this->sesi->fresh()->status);
    }

    public function test_hanya_operator(): void
    {
        $rina = $this->salahPilihLaluTutup();
        $this->sesi->forceFill(['pengawas_id' => $this->guru->id])->save();

        $this->actingAs($this->guru)->post($this->alamatPulihkan())->assertForbidden();
        $this->actingAs($rina)->post($this->alamatPulihkan())->assertForbidden();

        $this->assertSame('ditutup', $this->sesi->fresh()->status);
    }

    // Ruang ulangan harian dijaga gurunya sendiri.
    public function test_ruang_ulangan_harian_tidak_dilepas_pengawasnya(): void
    {
        $this->paket->forceFill(['jenis_ujian' => PaketUjian::ULANGAN])->save();
        $this->sesi->forceFill(['pengawas_id' => $this->guru->id, 'status' => 'ditutup', 'token' => null])->save();

        $this->actingAs($this->operator)->post($this->alamatPulihkan())->assertSessionHas('berhasil');

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
        $this->assertSame($this->guru->id, $this->sesi->fresh()->pengawas_id);
    }

    public function test_beranda_operator_menandai_ruang_yang_ditutup_lebih_awal(): void
    {
        $this->salahPilihLaluTutup();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sesi.0.ditutup_awal', true)
                ->where('sesi.0.sudah_mulai', 0)
                ->where('sesi.0.pulihkan', 'ulang')
        );

        $this->travel(3)->hours();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sesi.0.ditutup_awal', false)
                ->where('sesi.0.pulihkan', null)
        );
    }

    // Bu Rina salah memilih ruang ini lewat link bersama dan membukanya, lalu
    // ruangnya tertutup. Sejak 1 Desember 2026 pengawas tidak bisa menutup
    // sebelum jamnya, jadi ditutup lewat pintu yang sama dengan tombol
    // operator.
    private function salahPilihLaluTutup(): Pengguna
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null])->save();
        $this->peserta->forceFill(['hadir' => false])->save();

        $this->pilih('Bu Rina');
        $papan = '/pengawas/sesi/'.$this->sesi->id;
        $this->post($papan.'/buka', ['hadir' => [$this->peserta->id]])->assertSessionHas('berhasil');
        TutupSesi::tutup($this->sesi->fresh());

        $this->assertSame('ditutup', $this->sesi->fresh()->status);

        $rina = Pengguna::where('nama', 'Bu Rina')->firstOrFail();
        Auth::logout();
        $this->flushSession();

        return $rina;
    }

    private function alamatPulihkan(): string
    {
        return '/pengawas/sesi/'.$this->sesi->id.'/pulihkan';
    }

    private function pilih(string $nama): TestResponse
    {
        return $this->post('/j/'.$this->kunci, ['nama' => $nama, 'sesi_id' => $this->sesi->id]);
    }
}
