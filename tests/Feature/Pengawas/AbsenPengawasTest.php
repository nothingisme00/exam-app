<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Absen pengawas dicetak operator, satu hari semua ruang, baris terisi dari
// jadwal. Nama pengawas dan tanda tangan dikosongkan untuk diisi tangan.
class AbsenPengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    private Carbon $pagi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::create(2026, 11, 25, 6, 0));
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $this->pagi, 'jadwal_selesai' => $this->pagi->copy()->addMinutes(90)])->save();
    }

    private function alamat(?string $tanggal = null): string
    {
        return '/pengawas/absen-pengawas/'.($tanggal ?? today()->toDateString());
    }

    private function ruangLain(string $ruangan, Carbon $mulai, ?PaketUjian $paket = null, ?Kelas $kelas = null): SesiUjian
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan.' · '.$mulai->format('H:i'),
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ]);

        $this->tempatkan('Siswa '.$ruangan, $paket, $sesi, $kelas);

        return $sesi;
    }

    private function tempatkan(string $nama, ?PaketUjian $paket, SesiUjian $sesi, ?Kelas $kelas = null): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => '00599'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);

        ($kelas ?? $this->kelas)->siswa()->attach($siswa->id, ['nomor_absen' => 2]);
        $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => ($paket ?? $this->paket)->id, 'status' => 'belum_masuk']);
    }

    // Keputusan pemilik produk 1 Desember 2026: enam kolom, kop berlogo, nama
    // ujian dan tahun pelajaran, hari tanggal di atas tabel. Nama pengawas,
    // mata pelajaran, dan tanda tangan diisi tangan, jadi tidak tercetak. Nama
    // siswa juga tidak.
    public function test_operator_mencetak_absen_pengawas_satu_hari(): void
    {
        $this->operator->sekolah->update([
            'alamat' => 'Jl. Galang No. 1, Bekasi',
            'tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp'],
        ]);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', 'DAFTAR HADIR PENGAWAS UJIAN', 'Ujian Akhir Semester · Tahun Pelajaran 2026/2027', 'Jl. Galang No. 1, Bekasi', '/storage/logo/lambang.webp'], false)
            ->assertSeeInOrder(['Hari, tanggal', 'Rabu, 25 November 2026'])
            ->assertSeeInOrder(['Nomor', 'Nama pengawas', 'Ruang', 'Mata pelajaran', 'Kelas', 'Tanda tangan'])
            ->assertSeeInOrder(['Ruang 3', 'XII DKV 1'])
            ->assertDontSee('Matematika')
            ->assertDontSee('Siti Rahma')
            ->assertDontSee('DAFTAR HADIR PESERTA UJIAN');

        $this->assertSame(
            [['nomor' => 1, 'ruang' => 'Ruang 3', 'kelas' => 'XII DKV 1']],
            $balasan->viewData('kelompok')[0]['baris']->all(),
        );
    }

    // Nomor berjalan terus sepanjang hari, dan tiap jam mulai diberi satu
    // baris pemisah di dalam tabel, bukan kolom baru.
    public function test_dua_jam_mulai_diberi_pemisah_dan_nomor_berlanjut(): void
    {
        $this->ruangLain('Ruang 2', $this->pagi->copy());
        $this->ruangLain('Ruang 1', today()->setTime(10, 0));

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Pukul 07:30 - 09:00', 'Ruang 2', 'Ruang 3', 'Pukul 10:00 - 11:30', 'Ruang 1']);

        $kelompok = $balasan->viewData('kelompok');

        $this->assertSame(['07:30 - 09:00', '10:00 - 11:30'], $kelompok->pluck('jam')->all());
        $this->assertSame([1, 2], $kelompok[0]['baris']->pluck('nomor')->all());
        $this->assertSame([3], $kelompok[1]['baris']->pluck('nomor')->all());
    }

    // Mendatar, satu lembar kalau barisnya masih lega (paling pendek 7 mm),
    // selain itu dua lembar dengan baris selega mungkin, paling tinggi 9 mm.
    public function test_tinggi_baris_lega_dulu_lalu_dua_lembar(): void
    {
        $tinggi = function (int $tambahan) {
            foreach (range(1, $tambahan) as $nomor) {
                $this->ruangLain('Ruang '.($nomor + 10 + $this->ruangTambahan), $this->pagi->copy());
            }
            $this->ruangTambahan += $tambahan;

            return $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('tinggiBaris');
        };

        // 1 baris, 18 baris (satu lembar), 40 baris (dua lembar).
        $this->assertEqualsWithDelta(9, $this->actingAs($this->operator)->get($this->alamat())->viewData('tinggiBaris'), 0.001);
        $this->assertEqualsWithDelta(8.1, $tinggi(17), 0.001);
        $this->assertEqualsWithDelta(7.9, $tinggi(22), 0.001);
    }

    // Baris yang kelasnya terlipat dua baris lebih tinggi, jadi baris lain
    // dirapatkan supaya jumlahnya tetap muat. Mata pelajaran kosong, jadi
    // nama mapel yang panjang tidak ikut dihitung.
    public function test_baris_terlipat_membuat_baris_lain_dirapatkan(): void
    {
        $panjang = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DESAIN KOMUNIKASI VISUAL 1',
            'tingkat' => 12,
        ]);
        $mapelPanjang = Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kode' => 'PAI',
            'nama' => 'Pendidikan Agama Islam dan Budi Pekerti, Pendidikan Agama Kristen',
        ]);
        $paket = $this->buatPaketDraf(['mapel_id' => $mapelPanjang->id, 'status' => 'terkunci']);

        // 18 baris, enam di antaranya berkelas panjang. Tanpa itu 8,1 mm
        // (lihat tes sebelumnya). Kalau mapel panjang ikut dihitung, semua
        // baris terlipat dan lembarnya jadi dua.
        foreach (range(1, 17) as $nomor) {
            $this->ruangLain('Ruang '.($nomor + 10), $this->pagi->copy(), $paket, $nomor <= 6 ? $panjang : null);
        }

        $this->assertEqualsWithDelta(7.5, $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('tinggiBaris'), 0.001);
    }

    private int $ruangTambahan = 0;

    // Ruang gabungan dua mapel tetap satu baris, dan nama mapelnya tidak
    // tercetak karena kolomnya diisi pengawas.
    public function test_ruang_campur_dua_mapel_tetap_satu_baris_tanpa_nama_mapel(): void
    {
        $this->tempatkan('Budi', $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']), $this->sesi);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('Bahasa Indonesia')
            ->assertDontSee('Matematika');

        $this->assertSame([['nomor' => 1, 'ruang' => 'Ruang 3', 'kelas' => 'XII DKV 1']], $balasan->viewData('kelompok')[0]['baris']->all());
    }

    // Ulangan harian dijaga gurunya sendiri, ruang tanpa siswa tidak punya
    // yang diawasi, hari lain bukan hari ini, dan sekolah lain bukan urusan.
    public function test_ruang_ulangan_kosong_hari_lain_dan_sekolah_lain_tidak_ikut(): void
    {
        $this->ruangLain('Ruang 6', today()->addDay()->setTime(7, 30));
        $this->ruangLain('Ruang 7', $this->pagi->copy(), $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']));
        SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ruang 8 · 07:30',
            'ruangan' => 'Ruang 8',
            'jadwal_mulai' => $this->pagi,
            'jadwal_selesai' => $this->pagi->copy()->addMinutes(90),
        ]);

        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahun = TahunAjaran::create(['sekolah_id' => $tetangga->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $lain = SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'Ruang Tetangga',
            'ruangan' => 'Ruang Tetangga',
            'jadwal_mulai' => $this->pagi,
            'jadwal_selesai' => $this->pagi->copy()->addMinutes(90),
        ]);
        $lain->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();

        $this->assertSame(['Ruang 3'], $balasan->viewData('kelompok')->flatMap(fn ($satu) => $satu['baris']->pluck('ruang'))->all());
    }

    public function test_hanya_operator_yang_boleh_mencetak(): void
    {
        $this->actingAs($this->guru)->get($this->alamat())->assertForbidden();
    }

    public function test_tanggal_yang_tidak_ada_dibalas_tidak_ditemukan(): void
    {
        $this->actingAs($this->operator)->get($this->alamat('2026-02-31'))->assertNotFound();
    }
}
