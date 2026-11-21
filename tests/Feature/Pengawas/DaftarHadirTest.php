<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Daftar hadir kertas ditandatangani siswa dan pengawas lalu diarsipkan.
// Dicetak sebelum sesi dibuka, kolom kehadirannya kosong untuk diisi tangan.
// Dicetak sesudahnya, yang tidak dicentang pengawas sudah tertulis.
class DaftarHadirTest extends TestCase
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

    private function alamat(): string
    {
        return '/pengawas/sesi/'.$this->sesi->id.'/daftar-hadir';
    }

    // Kolomnya keputusan pemilik produk 30 September 2026: Nomor, Username,
    // Nama, Kelas, Tanda tangan, Keterangan. Mapel dan sesi ditulis sekali di
    // atas tabel sejak 9 Oktober 2026, bukan kolom.
    public function test_daftar_hadir_memuat_siswa_ruang_itu(): void
    {
        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('DAFTAR HADIR PESERTA UJIAN')
            ->assertSeeInOrder(['Mata pelajaran', 'Matematika', 'Ruang 3', 'Sesi', 'Pukul'])
            ->assertSeeInOrder(['Nomor', 'Username', 'Nama', 'Kelas', 'Tanda tangan', 'Keterangan'])
            ->assertSeeInOrder(['0051234567', 'Siti Rahma', 'XII DKV 1']);
    }

    // Sesi 1 untuk semua ruang yang mulai pukul 07:30, Sesi 2 untuk yang
    // mulai pukul 10:00. Ruang lain di jam yang sama tidak menambah nomor.
    public function test_nomor_sesi_mengikuti_urutan_jam_mulai_hari_itu(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();

        $buat = fn (string $ruang, $mulai) => SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS · '.$ruang,
            'ruangan' => $ruang,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ]);

        $sebelah = $buat('Ruang 4', $pagi->copy());
        $siang = $buat('Ruang 5', today()->setTime(10, 0));

        foreach ([[$this->sesi, 1], [$sebelah, 1], [$siang, 2]] as [$sesi, $nomor]) {
            $this->actingAs($this->operator)->get('/pengawas/sesi/'.$sesi->id.'/daftar-hadir')
                ->assertOk()
                ->assertViewHas('nomorSesi', $nomor);
        }
    }

    public function test_kop_daftar_hadir_membawa_logo_sekolah(): void
    {
        $this->operator->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp']]);

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('/storage/logo/lambang.webp');
    }

    public function test_sebelum_sesi_dibuka_kolom_kehadiran_masih_kosong(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();
        $this->peserta->forceFill(['hadir' => false])->save();

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('Tidak hadir</td>', false)
            ->assertViewHas('lembar', fn ($lembar) => $lembar[0]['hadir'] === null && $lembar[0]['tidakHadir'] === null);
    }

    public function test_sesudah_dibuka_yang_tidak_dicentang_sudah_tertulis(): void
    {
        $andi = $this->tempatkan('Andi Saputra');
        $andi->forceFill(['hadir' => false])->save();

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Andi Saputra', 'Tidak hadir'])
            ->assertSeeTextInOrder([
                'Jumlah peserta yang seharusnya hadir', '2 orang',
                'Jumlah peserta yang tidak hadir', '1 orang',
                'Jumlah peserta hadir', '1 orang',
            ])
            ->assertViewHas('jumlah', 2)
            ->assertViewHas('lembar', fn ($lembar) => $lembar[0]['jumlah'] === 2
                && $lembar[0]['hadir'] === 1 && $lembar[0]['tidakHadir'] === 1);
    }

    public function test_nama_pengawas_tercetak(): void
    {
        $this->actingAs($this->operator)->get($this->alamat())->assertSee('('.$this->guru->nama.')');
    }

    public function test_guru_yang_bukan_pengawas_ruang_itu_ditolak(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->get($this->alamat())->assertForbidden();
    }

    public function test_pengawas_lewat_link_di_luar_jam_tugas_ditolak(): void
    {
        $pengawas = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Pengawas,
            'nama' => 'Pak Andi',
            'identitas' => 'pengawas-uji',
            'kata_sandi' => 'acak-sekali',
        ]);
        $this->sesi->forceFill(['pengawas_id' => $pengawas->id])->save();

        $this->actingAs($pengawas)->get($this->alamat())->assertOk();

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinute());

        $this->actingAs($pengawas)->get($this->alamat())->assertForbidden();
    }

    // Daftar hadir sekolah biasanya per mapel yang diujikan, keputusan pemilik
    // produk 18 November 2026. Ruang gabungan dua mapel jadi dua lembar, tiap
    // lembar dengan nomor, jumlah, dan tanda tangan pengawasnya sendiri.
    public function test_ruang_dua_mapel_jadi_dua_lembar(): void
    {
        $bahasa = $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $this->tempatkan('Andi Saputra', $bahasa);
        $this->tempatkan('Budi Santoso', $bahasa);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();

        $balasan->assertViewHas('lembar', fn ($lembar) => $lembar->count() === 2
            && $lembar[0]['mapel'] === 'Bahasa Indonesia' && $lembar[0]['jumlah'] === 2
            && $lembar[1]['mapel'] === 'Matematika' && $lembar[1]['jumlah'] === 1);
        $balasan->assertSeeTextInOrder([
            'Bahasa Indonesia', 'Andi Saputra', 'Budi Santoso', 'Pengawas',
            'Matematika', 'Siti Rahma', 'Pengawas',
        ]);
        $this->assertSame(2, substr_count($balasan->getContent(), 'class="lembar"'));
    }

    // Dua kelas satu mapel tetap selembar, kolom Kelas yang membedakannya.
    public function test_dua_kelas_satu_mapel_tetap_selembar(): void
    {
        $kelasLain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DKV 2',
            'tingkat' => 12,
        ]);
        $andi = $this->tempatkan('Andi Saputra');
        $this->kelas->siswa()->detach($andi->siswa_id);
        $kelasLain->siswa()->attach($andi->siswa_id, ['nomor_absen' => 1]);

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertViewHas('lembar', fn ($lembar) => $lembar->count() === 1)
            ->assertSeeInOrder(['Siti Rahma', 'XII DKV 1', 'Andi Saputra', 'XII DKV 2']);
    }

    // Nomor di papan pantau dihitung lewat localeCompare yang tidak membedakan
    // huruf besar. Lembar cetak dan urutan papan dulu memakai pembanding bawaan
    // PHP, jadi ANDI SAPUTRA mendahului Ahmad Fauzi dan nomornya tertukar.
    public function test_urutan_nama_tidak_membedakan_huruf_besar(): void
    {
        $this->tempatkan('ANDI SAPUTRA');
        $this->tempatkan('Ahmad Fauzi');

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Ahmad Fauzi', 'ANDI SAPUTRA', 'Siti Rahma']);

        $papan = $this->actingAs($this->operator)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau');

        $this->assertSame(['Ahmad Fauzi', 'ANDI SAPUTRA', 'Siti Rahma'], array_column($papan->json('peserta'), 'nama'));
    }

    private function tempatkan(string $nama, ?PaketUjian $paket = null): PesertaUjian
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => '00599'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);

        $this->kelas->siswa()->attach($siswa->id, ['nomor_absen' => 2]);

        return $this->sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => ($paket ?? $this->paket)->id,
            'status' => 'belum_masuk',
        ]);
    }
}
