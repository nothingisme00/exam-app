<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Ulangan harian dipegang guru dari awal sampai akhir, keputusan pemilik
// produk 30 Oktober 2026. Guru menjadwalkan sendiri, paketnya terkunci saat
// itu juga, dan guru itu yang menjaga kelasnya.
class UlanganHarianTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $siti;

    private Pengguna $budi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        $this->siti = $this->siswaBaru('Siti Rahma', 'siti1');
        $this->budi = $this->siswaBaru('Budi Santoso', 'budi1');
        $this->kelas->siswa()->attach($this->siti->id, ['nomor_absen' => 1]);
        $this->kelas->siswa()->attach($this->budi->id, ['nomor_absen' => 2]);
    }

    private function siswaBaru(string $nama, string $identitas): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => $identitas,
            'kata_sandi' => 'rahasia123',
        ]);
    }

    private function ulangan(int $jumlahSoal = 2): PaketUjian
    {
        $paket = $this->buatPaketDraf(['nama' => 'UH Matematika', 'jenis_ujian' => 'UH', 'durasi_menit' => null]);
        $paket->kelas()->attach($this->kelas->id);

        foreach ($this->isiBankSoal($jumlahSoal, 'Aljabar') as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        return $paket;
    }

    private function jadwalkan(PaketUjian $paket, array $ganti = [])
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/jadwal', [
            'kelas_id' => $this->kelas->id,
            'jadwal_mulai' => now()->addDay()->setTime(7, 30)->format('Y-m-d\TH:i'),
            'durasi_menit' => 60,
            'siswa_id' => [$this->siti->id, $this->budi->id],
            ...$ganti,
        ]);
    }

    public function test_guru_membuat_ulangan_tanpa_ketentuan_operator(): void
    {
        $this->actingAs($this->guru)->post('/guru/paket', [
            'nama' => 'UH Aljabar',
            'mapel_id' => $this->mapel->id,
            'jenis_ujian' => 'UH',
            'kelas_ids' => [$this->kelas->id],
        ])->assertSessionHasNoErrors();

        $paket = PaketUjian::firstOrFail();

        $this->assertSame('UH', $paket->jenis_ujian);
        $this->assertNull($paket->jumlah_soal_ditulis);
        $this->assertNull($paket->durasi_menit);
        $this->assertFalse($paket->tampilkan_nilai);
    }

    public function test_ulangan_tidak_diajukan_ke_operator(): void
    {
        $paket = $this->ulangan();

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan')->assertSessionHas('pesan');

        $this->assertSame('draf', $paket->fresh()->status);
    }

    public function test_menjadwalkan_mengunci_paket_dan_guru_yang_menjaga(): void
    {
        $paket = $this->ulangan();

        $this->jadwalkan($paket)->assertRedirect('/guru/paket/'.$paket->id.'/jadwal');

        $paket->refresh();
        $this->assertSame('terkunci', $paket->status);
        $this->assertSame(60, $paket->durasi_menit);
        $this->assertNotNull($paket->dikunci_pada);
        $this->assertEquals([50, 50], $paket->soal()->pluck('paket_soal.bobot')->map(fn ($b) => (float) $b)->all());

        $sesi = SesiUjian::firstOrFail();
        $this->assertSame('XII DKV 1', $sesi->ruangan);
        $this->assertSame($this->guru->id, $sesi->pengawas_id);
        $this->assertSame('terjadwal', $sesi->status);
        $this->assertSame('Ulangan harian · XII DKV 1 · 07:30', $sesi->nama);
        $this->assertSame('08:30', $sesi->jadwal_selesai->format('H:i'));
        $this->assertSame(2, $sesi->peserta()->where('paket_id', $paket->id)->count());
    }

    // Ulangan hari ini yang belum dibuka mendapat tombol Buka token,
    // keputusan pemilik produk 1 Desember 2026.
    public function test_jadwal_menandai_ulangan_hari_ini(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $paket = $this->ulangan();
        $this->jadwalkan($paket, ['jadwal_mulai' => now()->setTime(11, 0)->format('Y-m-d\TH:i')]);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id.'/jadwal')
            ->assertInertia(fn ($halaman) => $halaman->where('jadwal.0.hari_ini', true));

        $this->travelTo(today()->subDay()->setTime(9, 0));

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id.'/jadwal')
            ->assertInertia(fn ($halaman) => $halaman->where('jadwal.0.hari_ini', false));
    }

    public function test_ruang_ulangan_yang_lewat_ditulis_waktu_habis(): void
    {
        $paket = $this->ulangan();
        $this->jadwalkan($paket);

        SesiUjian::firstOrFail()->update([
            'status' => 'berjalan',
            'token' => '123456',
            'jadwal_mulai' => now()->subHours(2),
            'jadwal_selesai' => now()->subMinutes(10),
            'token_dibuka_pada' => now()->subHours(2),
        ]);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id.'/jadwal')
            ->assertInertia(fn ($halaman) => $halaman->where('jadwal.0.waktu_habis', true));
    }

    public function test_siswa_kelas_lain_dilewati(): void
    {
        $paket = $this->ulangan();
        $lain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'XII TKJ 1', 'tingkat' => 12,
        ]);
        $andi = $this->siswaBaru('Andi', 'andi1');
        $lain->siswa()->attach($andi->id);

        $this->jadwalkan($paket, ['siswa_id' => [$this->siti->id, $andi->id]]);

        $this->assertSame([$this->siti->id], SesiUjian::firstOrFail()->peserta()->pluck('siswa_id')->all());
    }

    // Mapel agama di kelas campuran, keputusan pemilik produk 13 November 2026.
    public function test_ulangan_agama_hanya_siswa_agamanya(): void
    {
        $this->mapel->update(['agama' => 'Kristen']);
        $this->siti->update(['agama' => 'Kristen']);
        $this->budi->update(['agama' => 'Islam']);
        $paket = $this->ulangan();

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id.'/jadwal')->assertInertia(
            fn ($halaman) => $halaman->has('kelas.0.siswa', 1)->where('kelas.0.siswa.0.id', $this->siti->id)
        );

        $this->jadwalkan($paket);

        $this->assertSame([$this->siti->id], SesiUjian::firstOrFail()->peserta()->pluck('siswa_id')->all());
    }

    public function test_kelas_di_luar_tujuan_paket_ditolak(): void
    {
        $paket = $this->ulangan();
        $lain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'XII TKJ 1', 'tingkat' => 12,
        ]);

        $this->jadwalkan($paket, ['kelas_id' => $lain->id])->assertSessionHasErrors('kelas_id');

        $this->assertSame(0, SesiUjian::count());
        $this->assertSame('draf', $paket->fresh()->status);
    }

    public function test_paket_kosong_tidak_bisa_dijadwalkan(): void
    {
        $paket = $this->ulangan(0);

        $this->jadwalkan($paket)->assertSessionHasErrors('jadwal_mulai');

        $this->assertSame(0, SesiUjian::count());
        $this->assertSame('draf', $paket->fresh()->status);
    }

    public function test_kelas_dan_jam_yang_sama_ditolak(): void
    {
        $paket = $this->ulangan();
        $this->jadwalkan($paket);

        $this->jadwalkan($paket)->assertSessionHasErrors('jadwal_mulai');

        $this->assertSame(1, SesiUjian::count());
    }

    // Audit 25 November 2026. Dulu hanya jam mulai yang persis sama yang
    // ditolak, jadi ulangan 08.00 bisa menumpuk di atas jadwal kelas itu 07.30.
    public function test_kelas_yang_jamnya_bertumpuk_ditolak(): void
    {
        $this->jadwalkan($this->ulangan());

        $this->jadwalkan($this->ulangan(), [
            'jadwal_mulai' => now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['jadwal_mulai' => 'XII DKV 1 sudah punya jadwal di jam itu.']);

        $this->assertSame(1, SesiUjian::count());
    }

    // Siswa yang sudah punya ujian lain di jam itu ditolak, sama dengan jadwal
    // operator. Audit 25 November 2026.
    public function test_siswa_yang_ada_ujian_lain_di_jam_itu_ditolak(): void
    {
        $lab = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS · Lab 1 · 07:00',
            'ruangan' => 'Lab 1',
            'jadwal_mulai' => now()->addDay()->setTime(7, 0),
            'jadwal_selesai' => now()->addDay()->setTime(8, 0),
        ]);
        $lab->peserta()->create([
            'siswa_id' => $this->siti->id,
            'paket_id' => $this->buatPaketDraf(['status' => 'terkunci'])->id,
            'status' => 'belum_masuk',
        ]);
        $paket = $this->ulangan();

        $this->jadwalkan($paket)->assertSessionHasErrors(['siswa_id' => 'Siti Rahma sudah ada ujian lain di jam itu.']);

        $this->assertSame(1, SesiUjian::count());
        $this->assertSame('draf', $paket->fresh()->status);
    }

    // Siswa yang tidak datang di ruang yang sudah ditutup bisa dijadwalkan
    // lagi. Yang sudah mengumpulkan tidak.
    public function test_susulan_hanya_untuk_siswa_yang_belum_mengerjakan(): void
    {
        $paket = $this->ulangan();
        $this->jadwalkan($paket);

        $sesi = SesiUjian::firstOrFail();
        $sesi->update(['status' => 'ditutup']);
        $sesi->peserta()->where('siswa_id', $this->siti->id)->update(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()]);

        $this->jadwalkan($paket, [
            'jadwal_mulai' => now()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'durasi_menit' => null,
        ])->assertSessionHasNoErrors();

        $susulan = SesiUjian::whereKeyNot($sesi->id)->firstOrFail();
        $this->assertSame([$this->budi->id], $susulan->peserta()->pluck('siswa_id')->all());
        $this->assertSame('10:00', $susulan->jadwal_selesai->format('H:i'));
    }

    public function test_batalkan_jadwal_mengembalikan_paket_ke_draf(): void
    {
        $paket = $this->ulangan();
        $this->jadwalkan($paket);
        $sesi = SesiUjian::firstOrFail();

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id.'/jadwal/'.$sesi->id)
            ->assertRedirect('/guru/paket/'.$paket->id);

        $this->assertSame(0, SesiUjian::count());
        $this->assertSame('draf', $paket->fresh()->status);
        $this->assertNull($paket->fresh()->dikunci_pada);
    }

    public function test_jadwal_yang_tokennya_sudah_dibuka_tidak_bisa_dibatalkan(): void
    {
        $paket = $this->ulangan();
        $this->jadwalkan($paket);
        $sesi = SesiUjian::firstOrFail();
        $sesi->update(['status' => 'berjalan', 'token' => '482913']);

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id.'/jadwal/'.$sesi->id)->assertSessionHas('pesan');

        $this->assertSame(1, SesiUjian::count());
        $this->assertSame('terkunci', $paket->fresh()->status);
    }

    public function test_jadwal_paket_lain_tidak_bisa_dibatalkan_lewat_paket_ini(): void
    {
        $paket = $this->ulangan();
        $lain = $this->ulangan();
        $this->jadwalkan($lain);

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id.'/jadwal/'.SesiUjian::firstOrFail()->id)->assertNotFound();

        $this->assertSame(1, SesiUjian::count());
    }

    public function test_jalur_jadwal_hanya_untuk_ulangan_harian(): void
    {
        $uts = $this->buatPaketDraf(['jenis_ujian' => 'UTS']);
        $uts->kelas()->attach($this->kelas->id);

        $this->jadwalkan($uts)->assertNotFound();
        $this->actingAs($this->guru)->get('/guru/paket/'.$uts->id.'/jadwal')->assertNotFound();
    }

    // Paket yang sudah dijadwalkan disegel sampai jam ulangan. Halaman jadwal
    // tidak membawa soal, jadi membukanya tidak tercatat sebagai percobaan.
    public function test_halaman_jadwal_tidak_membawa_soal_dan_tidak_tercatat(): void
    {
        $paket = $this->ulangan();
        $this->jadwalkan($paket);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id.'/jadwal')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/JadwalUlangan')
                ->where('bolehLihatSoal', false)
                ->has('jadwal', 1)
                ->where('jadwal.0.bisa_dibatalkan', true)
                ->missing('soal'));

        $this->assertSame(0, DB::table('log_audit')->count());
    }

    public function test_guru_mengatur_sendiri_siswa_boleh_melihat_nilai(): void
    {
        $paket = $this->ulangan();

        $this->actingAs($this->guru)->put('/guru/paket/'.$paket->id.'/tampilkan-nilai', ['tampilkan_nilai' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($paket->fresh()->tampilkan_nilai);
    }

    // Guru menjaga kelasnya dengan akunnya sendiri: membuka token, lalu siswa
    // mulai mengerjakan begitu jam ulangannya tiba.
    public function test_guru_membuka_token_lalu_siswa_mulai(): void
    {
        $paket = $this->ulangan();
        $mulai = now()->addMinutes(5)->startOfMinute();
        $this->jadwalkan($paket, ['jadwal_mulai' => $mulai->format('Y-m-d\TH:i')]);
        $sesi = SesiUjian::firstOrFail();

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$sesi->id.'/buka', ['tidak_hadir' => [$this->budi->id]])
            ->assertSessionHasNoErrors();

        $sesi->refresh();
        $this->assertSame('berjalan', $sesi->status);

        $this->travelTo($mulai->copy()->addMinute());

        $this->actingAs($this->siti)->postJson('/api/ujian/mulai', ['token' => $sesi->token])->assertOk();
    }
}
