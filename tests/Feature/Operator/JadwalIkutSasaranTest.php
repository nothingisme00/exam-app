<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\JadwalSiswa;
use App\Support\TemplatePolos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Jadwal dan daftar hadir ikut agama dan jurusan siswa, keputusan pemilik
// produk 29 November 2026. Dulu baris jadwal dibuat sekali saat Jadwalkan
// ujian, jadi siswa yang agamanya diubah tetap di daftar hadir Agama Islam.
class JadwalIkutSasaranTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    private Carbon $mulai;

    private PaketUjian $islam;

    private PaketUjian $kristen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->operator = $this->buatAkun(Peran::Operator, 'panitia');
        $this->mulai = now()->addDay()->setTime(7, 45);
        $this->islam = $this->paket($this->mapelSasaran('PAI', 'Pendidikan Agama Islam', agama: 'Islam'));
        $this->kristen = $this->paket($this->mapelSasaran('PAK', 'Pendidikan Agama Kristen', agama: 'Kristen'));
    }

    public function test_pindah_ke_ruang_teman_sekelas_yang_seagama(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $andi = $this->siswa($this->kelas, 'Andi Saputra', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');

        $kelas = $this->ruang('XII DKV 1');
        $lab = $this->ruang('Lab Agama');
        $this->tempatkan($kelas, $siti, $this->islam);
        $this->tempatkan($kelas, $andi, $this->islam);
        $this->tempatkan($lab, $yohanes, $this->kristen);

        $this->ubah($siti, ['agama' => 'Kristen'])
            ->assertSessionHas('berhasil', 'Data siswa sudah diperbarui. Siti Rahma masuk daftar hadir Pendidikan Agama Kristen di Lab Agama.');

        $baris = PesertaUjian::where('siswa_id', $siti->id)->sole();
        $this->assertSame($lab->id, $baris->sesi_id);
        $this->assertSame($this->kristen->id, $baris->paket_id);

        $lembar = $this->actingAs($this->operator)->get('/pengawas/sesi/'.$lab->id.'/daftar-hadir')
            ->viewData('ruang')[0]['lembar'][0];
        $this->assertSame('Pendidikan Agama Kristen', $lembar['mapel']);
        $this->assertSame(['Siti Rahma', 'Yohanes Putra'], $lembar['peserta']->pluck('nama')->all());
    }

    public function test_satu_satunya_yang_seagama_di_kelasnya_tetap_di_ruangnya(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $andi = $this->siswa($this->kelas, 'Andi Saputra', 'Islam');
        $tetangga = $this->siswa($this->buatKelas('XII DKV 2'), 'Yohanes Putra', 'Kristen');

        $kelas = $this->ruang('XII DKV 1');
        $this->tempatkan($kelas, $siti, $this->islam);
        $this->tempatkan($kelas, $andi, $this->islam);
        $this->tempatkan($this->ruang('XII DKV 2'), $tetangga, $this->kristen);

        $this->ubah($siti, ['agama' => 'Kristen'])->assertSessionMissing('pesan');

        $baris = PesertaUjian::where('siswa_id', $siti->id)->sole();
        $this->assertSame($kelas->id, $baris->sesi_id);
        $this->assertSame($this->kristen->id, $baris->paket_id);
    }

    public function test_tanpa_jadwal_pengganti_dikeluarkan_dan_operator_diberi_tahu(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $andi = $this->siswa($this->kelas, 'Andi Saputra', 'Islam');
        $kelas = $this->ruang('XII DKV 1');
        $this->tempatkan($kelas, $siti, $this->islam);
        $this->tempatkan($kelas, $andi, $this->islam);

        $this->ubah($siti, ['agama' => 'Kristen'])
            ->assertSessionHas('pesan', 'Siti Rahma keluar dari daftar hadir Pendidikan Agama Islam. Ujian penggantinya belum dijadwalkan.');

        $this->assertFalse(PesertaUjian::where('siswa_id', $siti->id)->exists());
        $this->assertTrue(SesiUjian::whereKey($kelas->id)->exists());
    }

    public function test_ruang_yang_sudah_dibuka_tidak_diubah(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $kelas = $this->ruang('XII DKV 1');
        $kelas->forceFill(['status' => 'berjalan', 'token' => '123456', 'token_dibuka_pada' => now()])->save();
        $this->tempatkan($kelas, $siti, $this->islam);
        $this->tempatkan($this->ruang('Lab Agama'), $yohanes, $this->kristen);

        $this->ubah($siti, ['agama' => 'Kristen'])
            ->assertSessionHas('pesan', 'XII DKV 1 sudah dibuka, jadi Siti Rahma tetap ujian Pendidikan Agama Islam di sana.');

        $this->assertSame($this->islam->id, PesertaUjian::where('siswa_id', $siti->id)->sole()->paket_id);
    }

    // Ruang yang jamnya sudah lewat tanpa pernah dibuka tidak dipakai lagi,
    // audit 29 November 2026. Dulu Siti dipindah ke Lab Agama kemarin dengan
    // kabar daftar hadir yang sudah tidak berguna, dan baris lamanya dihapus.
    public function test_ruang_yang_jamnya_sudah_lewat_tidak_dipakai(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $kemarin = now()->subDay()->setTime(7, 45);

        $lama = $this->tempatkan($this->ruang('XII DKV 1', $kemarin), $siti, $this->islam);
        $this->tempatkan($this->ruang('Lab Agama', $kemarin), $yohanes, $this->kristen);

        $this->ubah($siti, ['agama' => 'Kristen'])
            ->assertSessionHas('berhasil', 'Data siswa sudah diperbarui.')
            ->assertSessionMissing('pesan');

        $this->assertSame([$lama->id], PesertaUjian::where('siswa_id', $siti->id)->pluck('id')->all());
    }

    public function test_agama_dikosongkan_jadwal_tetap(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $kelas = $this->ruang('XII DKV 1');
        $this->tempatkan($kelas, $siti, $this->islam);

        $this->ubah($siti, ['agama' => null])->assertSessionHas('berhasil', 'Data siswa sudah diperbarui.');

        $this->assertSame($this->islam->id, PesertaUjian::where('siswa_id', $siti->id)->sole()->paket_id);
    }

    public function test_jurusan_berganti_mengikuti_semua_mapel_jurusan_barunya(): void
    {
        $campur = $this->buatKelas('X CAMPUR');
        $rina = $this->siswa($campur, 'Rina Wati', jurusan: 'DKV');
        $budi = $this->siswa($campur, 'Budi Pratama', jurusan: 'TLM');

        $dpkDkv = $this->paket($this->mapelSasaran('DPKD', 'DPK DKV', jurusan: 'DKV'));
        $dpkTlm = $this->paket($this->mapelSasaran('DPKT', 'DPK TLM', jurusan: 'TLM'));
        $kkDkv = $this->paket($this->mapelSasaran('KKD', 'KK DKV', jurusan: 'DKV'));
        $kkTlm = $this->paket($this->mapelSasaran('KKT', 'KK TLM', jurusan: 'TLM'));

        $senin = $this->ruang('X CAMPUR');
        $selasa = $this->ruang('X CAMPUR', $this->mulai->copy()->addDay());

        foreach ([[$senin, $dpkDkv, $dpkTlm], [$selasa, $kkDkv, $kkTlm]] as [$ruang, $dkv, $tlm]) {
            $this->tempatkan($ruang, $rina, $dkv);
            $this->tempatkan($ruang, $budi, $tlm);
        }

        $this->ubah($rina, ['kelas_id' => $campur->id, 'jurusan' => 'TLM'])->assertSessionMissing('pesan');

        $this->assertEqualsCanonicalizing(
            [[$senin->id, $dpkTlm->id], [$selasa->id, $kkTlm->id]],
            PesertaUjian::where('siswa_id', $rina->id)->get()->map(fn ($satu) => [$satu->sesi_id, $satu->paket_id])->all(),
        );
    }

    // Siswa yang agamanya dulu kosong saat dijadwalkan cukup disimpan sekali
    // lagi di Ubah siswa.
    public function test_simpan_ulang_tanpa_mengubah_apapun_melengkapi_jadwal(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Kristen');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $lab = $this->ruang('Lab Agama');
        $this->tempatkan($lab, $yohanes, $this->kristen);

        $this->ubah($siti, [])
            ->assertSessionHas('berhasil', 'Data siswa sudah diperbarui. Siti Rahma masuk daftar hadir Pendidikan Agama Kristen di Lab Agama.');

        $this->assertSame($lab->id, PesertaUjian::where('siswa_id', $siti->id)->sole()->sesi_id);
    }

    public function test_ruang_yang_jadi_kosong_dihapus(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $sendiri = $this->ruang('Ruang Islam');
        $this->tempatkan($sendiri, $siti, $this->islam);
        $this->tempatkan($this->ruang('Lab Agama'), $yohanes, $this->kristen);

        $this->ubah($siti, ['agama' => 'Kristen']);

        $this->assertFalse(SesiUjian::whereKey($sendiri->id)->exists());
    }

    public function test_yang_sudah_mengerjakan_tidak_disentuh(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $kelas = $this->ruang('XII DKV 1');
        $this->tempatkan($kelas, $siti, $this->islam, 'dikumpulkan');
        $this->tempatkan($this->ruang('Lab Agama'), $yohanes, $this->kristen);

        $this->ubah($siti, ['agama' => 'Kristen'])->assertSessionMissing('pesan');

        $this->assertSame([$this->islam->id], PesertaUjian::where('siswa_id', $siti->id)->pluck('paket_id')->all());
    }

    public function test_impor_yang_melengkapi_agama_ikut_teman_sekelas(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $lab = $this->ruang('Lab Agama');
        $this->tempatkan($lab, $yohanes, $this->kristen);

        $this->actingAs($this->operator)->post('/operator/siswa/impor/simpan', [
            'siswa' => [[
                'baris' => TemplatePolos::BARIS_MULAI, 'nisn' => $siti->nomor_induk, 'nama' => 'Siti Rahma',
                'kelas' => 'XII DKV 1', 'jurusan' => '', 'agama' => 'Kristen', 'rombel' => '',
            ]],
        ])->assertSessionHas('berhasil', '1 siswa dilengkapi agama atau jurusannya. Siti Rahma masuk daftar hadir Pendidikan Agama Kristen di Lab Agama.');

        $this->assertSame($lab->id, PesertaUjian::where('siswa_id', $siti->id)->sole()->sesi_id);
    }

    public function test_ganti_kategori_mapel_memindah_siswa_agama_lain(): void
    {
        $umum = $this->mapelSasaran('PABP', 'Pendidikan Agama dan Budi Pekerti');
        $paketUmum = $this->paket($umum);
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');
        $maria = $this->siswa($this->kelas, 'Maria Ulfa', 'Kristen');

        $kelas = $this->ruang('XII DKV 1');
        $lab = $this->ruang('Lab Agama');
        $this->tempatkan($kelas, $siti, $paketUmum);
        $this->tempatkan($kelas, $yohanes, $paketUmum);
        $this->tempatkan($lab, $maria, $this->kristen);

        // Kartu tanya di layar Mata pelajaran memakai angka ini.
        $this->actingAs($this->operator)->get('/operator/mapel')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where(
                'daftar',
                fn ($daftar) => collect($daftar)->firstWhere('id', $umum->id)['jumlah_terjadwal'] === 2,
            )
        );

        $this->actingAs($this->operator)->put('/operator/mapel/'.$umum->id, [
            'kode' => 'PABP', 'nama' => 'Pendidikan Agama Islam dan Budi Pekerti', 'jurusan' => null, 'agama' => 'Islam',
        ])->assertSessionHas('berhasil', 'Mata pelajaran sudah diperbarui. Yohanes Putra masuk daftar hadir Pendidikan Agama Kristen di Lab Agama.');

        $this->assertSame($kelas->id, PesertaUjian::where('siswa_id', $siti->id)->sole()->sesi_id);
        $baris = PesertaUjian::where('siswa_id', $yohanes->id)->sole();
        $this->assertSame([$lab->id, $this->kristen->id], [$baris->sesi_id, $baris->paket_id]);
    }

    // Dipakai migrasi 29 November 2026 untuk siswa yang agamanya terlanjur
    // diubah sebelum perbaikan ini.
    public function test_baris_lama_yang_tidak_cocok_dibetulkan_sekaligus(): void
    {
        $siti = $this->siswa($this->kelas, 'Siti Rahma', 'Kristen');
        $andi = $this->siswa($this->kelas, 'Andi Saputra', 'Islam');
        $yohanes = $this->siswa($this->kelas, 'Yohanes Putra', 'Kristen');

        $kelas = $this->ruang('XII DKV 1');
        $lab = $this->ruang('Lab Agama');
        $this->tempatkan($kelas, $siti, $this->islam);
        $this->tempatkan($kelas, $andi, $this->islam);
        $this->tempatkan($lab, $yohanes, $this->kristen);

        $hasil = JadwalSiswa::ikutiSasaranSemua($this->tahun);

        $this->assertCount(1, $hasil['masuk']);
        $this->assertSame($lab->id, PesertaUjian::where('siswa_id', $siti->id)->sole()->sesi_id);
        $this->assertSame($kelas->id, PesertaUjian::where('siswa_id', $andi->id)->sole()->sesi_id);
    }

    private function ubah(Pengguna $siswa, array $isian)
    {
        return $this->actingAs($this->operator)->put('/operator/siswa/'.$siswa->id, [
            'nama' => $siswa->nama,
            'nomor_induk' => $siswa->nomor_induk,
            'kelas_id' => $this->kelas->id,
            'jurusan' => $siswa->jurusan,
            'agama' => $siswa->agama,
            ...$isian,
        ]);
    }

    private function mapelSasaran(string $kode, string $nama, ?string $agama = null, ?string $jurusan = null): Mapel
    {
        return Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id, 'kode' => $kode, 'nama' => $nama, 'agama' => $agama, 'jurusan' => $jurusan,
        ]);
    }

    private function paket(Mapel $mapel): PaketUjian
    {
        return $this->buatPaketDraf([
            'mapel_id' => $mapel->id, 'nama' => 'UAS '.$mapel->nama, 'status' => 'terkunci', 'dikunci_pada' => now(),
        ]);
    }

    private function ruang(string $ruangan, ?Carbon $mulai = null): SesiUjian
    {
        $mulai ??= $this->mulai;

        return SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ]);
    }

    private function buatKelas(string $nama): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => 12,
        ]);
    }

    private function siswa(Kelas $kelas, string $nama, ?string $agama = null, ?string $jurusan = null): Pengguna
    {
        $akun = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'abcd'.random_int(10000, 99999),
            'nomor_induk' => (string) random_int(1000000000, 9999999999),
            'agama' => $agama,
            'jurusan' => $jurusan,
            'kata_sandi' => 'rahasia123',
        ]);

        $kelas->siswa()->attach($akun->id);

        return $akun;
    }

    private function tempatkan(SesiUjian $sesi, Pengguna $siswa, PaketUjian $paket, string $status = 'belum_masuk'): PesertaUjian
    {
        return $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $paket->id, 'status' => $status]);
    }
}
