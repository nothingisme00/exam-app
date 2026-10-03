<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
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
    // Nama, Kelas, Tanda tangan, Keterangan. Mapel sengaja tidak ada.
    public function test_daftar_hadir_memuat_siswa_ruang_itu(): void
    {
        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('DAFTAR HADIR PESERTA UJIAN')
            ->assertSee('Ruang 3')
            ->assertSeeInOrder(['Nomor', 'Username', 'Nama', 'Kelas', 'Tanda tangan', 'Keterangan'])
            ->assertSeeInOrder(['0051234567', 'Siti Rahma', 'XII DKV 1'])
            ->assertDontSee('Matematika');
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
            ->assertViewHas('hadir', fn ($nilai) => $nilai === null)
            ->assertViewHas('tidakHadir', fn ($nilai) => $nilai === null);
    }

    public function test_sesudah_dibuka_yang_tidak_dicentang_sudah_tertulis(): void
    {
        $andi = $this->tempatkan('Andi Saputra');
        $andi->forceFill(['hadir' => false])->save();

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Andi Saputra', 'Tidak hadir'])
            ->assertViewHas('jumlah', 2)
            ->assertViewHas('hadir', 1)
            ->assertViewHas('tidakHadir', 1);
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

    private function tempatkan(string $nama): PesertaUjian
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
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);
    }
}
