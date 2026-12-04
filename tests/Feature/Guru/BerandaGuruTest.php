<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Beranda guru lebih berisi, keputusan pemilik produk 4 Desember 2026:
// ringkasan angka, ujian terdekat, hasil ujian terakhir, dan kalender yang
// menulis satu baris per ujian, bukan satu baris per ruang.
class BerandaGuruTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Jam tetap, supaya ruang besok tidak jatuh ke hari yang salah.
        $this->travelTo('2026-11-25 09:00:00');
        $this->siapkanSesi();
    }

    private function props(): array
    {
        $hasil = null;

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) use (&$hasil) {
                $hasil = $halaman->toArray()['props'];
            }
        );

        return $hasil;
    }

    // Satu siswa baru di kelas baru, ditempatkan di ruang baru pada jam yang
    // sama dengan ruang dari siapkanSesi.
    private function ruangLain(string $namaKelas, ?PaketUjian $paket = null, array $sesi = []): SesiUjian
    {
        $kelas = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $namaKelas,
            'tingkat' => 12,
        ]);
        $siswa = $this->buatSiswa();
        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => 1]);

        $ruang = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ruang '.$namaKelas,
            'ruangan' => $namaKelas,
            'jadwal_mulai' => $this->sesi->jadwal_mulai,
            'jadwal_selesai' => $this->sesi->jadwal_selesai,
            'status' => 'terjadwal',
            ...$sesi,
        ]);
        $ruang->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => ($paket ?? $this->paket)->id,
        ]);

        return $ruang;
    }

    private function buatSiswa(): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siswa '.random_int(1000, 9999),
            'identitas' => '00599'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_kalender_satu_baris_per_ujian_bukan_per_ruang(): void
    {
        $this->ruangLain('XII DKV 2');
        $this->ruangLain('XII TKJ 1');

        $ujian = collect($this->props()['tanggal'])->where('teks', 'UAS Ganjil Matematika')->values();

        $this->assertCount(1, $ujian);
        $this->assertSame('3 kelas · 08:50', $ujian[0]['keterangan']);
    }

    public function test_ujian_terdekat_yang_sedang_berlangsung(): void
    {
        $besok = $this->buatPaketDraf(['nama' => 'UTS Fisika', 'status' => 'terkunci']);
        $this->ruangLain('XII DKV 2', $besok, [
            'jadwal_mulai' => now()->addDay()->setTime(7, 30),
            'jadwal_selesai' => now()->addDay()->setTime(9, 0),
        ]);

        $terdekat = $this->props()['terdekat'];

        $this->assertSame('Rabu, 25 November 2026', $terdekat['hari']);
        $this->assertSame('Sedang berlangsung', $terdekat['keadaan']);
        $this->assertSame(['UAS Ganjil Matematika'], array_column($terdekat['ujian'], 'nama'));
        $this->assertSame('08:50 - 11:00', $terdekat['ujian'][0]['jam']);
        $this->assertSame(1, $terdekat['ujian'][0]['siswa']);
    }

    public function test_ruang_yang_ditutup_dilewati_ujian_terdekat(): void
    {
        $this->sesi->forceFill(['status' => 'ditutup'])->save();
        $besok = $this->buatPaketDraf(['nama' => 'UTS Fisika', 'status' => 'terkunci']);
        $this->ruangLain('XII DKV 2', $besok, [
            'jadwal_mulai' => now()->addDay()->setTime(7, 30),
            'jadwal_selesai' => now()->addDay()->setTime(9, 0),
        ]);

        $terdekat = $this->props()['terdekat'];

        $this->assertSame('Besok', $terdekat['keadaan']);
        $this->assertSame(['UTS Fisika'], array_column($terdekat['ujian'], 'nama'));
    }

    public function test_tanpa_ujian_mendatang_terdekat_kosong(): void
    {
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        $this->assertNull($this->props()['terdekat']);
    }

    public function test_angka_hanya_milik_guru_dan_siswa_dihitung_sekali(): void
    {
        $lain = $this->buatPaketDraf(['nama' => 'UTS Fisika', 'status' => 'terkunci']);
        $ruang = $this->ruangLain('XII DKV 2', $lain);
        $ruang->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $lain->id]);
        $this->buatPaketDraf(['nama' => 'Milik guru lain', 'dibuat_oleh' => $this->buatAkun(Peran::Guru, 'rina')->id]);

        // Siti ikut dua paket, jadi siswanya dua: Siti dan siswa XII DKV 2.
        $this->assertSame(['paket' => 2, 'soal' => 3, 'siswa' => 2], $this->props()['angka']);
    }

    public function test_hasil_terakhir_rata_rata_dari_yang_mengumpulkan(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 80])->save();
        $this->sesi->peserta()->create(['siswa_id' => $this->buatSiswa()->id, 'paket_id' => $this->paket->id]);

        $hasil = $this->props()['hasil'];

        $this->assertCount(1, $hasil);
        $this->assertSame($this->paket->id, $hasil[0]['id']);
        $this->assertEquals(80, $hasil[0]['rata_rata']);
        $this->assertSame(1, $hasil[0]['dikumpulkan']);
        $this->assertSame(2, $hasil[0]['peserta']);
        $this->assertSame(1, $hasil[0]['belum_dirilis']);
    }

    public function test_hasil_terakhir_tanpa_paket_tersegel_paling_banyak_tiga_terbaru_dulu(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'nilai' => 70])->save();

        foreach ([1, 2, 3] as $hari) {
            $paket = $this->buatPaketDraf(['nama' => 'Ulangan '.$hari, 'status' => 'terkunci']);
            $ruang = $this->ruangLain('Kelas '.$hari, $paket, [
                'jadwal_mulai' => now()->subDays(10 - $hari),
                'jadwal_selesai' => now()->subDays(10 - $hari)->addHour(),
                'status' => 'ditutup',
                'token_dibuka_pada' => now()->subDays(10 - $hari),
            ]);
            $ruang->peserta()->update(['status' => 'dikumpulkan', 'nilai' => 60]);
        }

        // Belum pernah dibuka, jadi masih disegel.
        $segel = $this->buatPaketDraf(['nama' => 'Masih disegel', 'status' => 'terkunci']);
        $ruang = $this->ruangLain('Kelas segel', $segel, ['jadwal_mulai' => now()->addDay(), 'jadwal_selesai' => now()->addDay()->addHour()]);
        $ruang->peserta()->update(['status' => 'dikumpulkan']);

        $this->assertSame(
            ['UAS Ganjil Matematika', 'Ulangan 3', 'Ulangan 2'],
            array_column($this->props()['hasil'], 'nama'),
        );
    }
}
