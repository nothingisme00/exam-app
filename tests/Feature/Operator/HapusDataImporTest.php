<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Keputusan pemilik produk 16 November 2026: data yang terlanjur diimpor bisa
// dihapus sekaligus dari tiap halaman impor, supaya berkasnya bisa diunggah
// ulang. Yang sudah dipakai ujian atau nilai selalu dilewati.
class HapusDataImporTest extends TestCase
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

    public function test_hapus_semua_siswa_dan_kelas_kosong_kecuali_yang_sudah_dipakai(): void
    {
        $kosong = $this->kelasBaru('X DKV');
        $siti = $this->siswaDi($kosong, 'Siti', 'sitiaaa22');
        $ahmad = $this->siswaDi($this->kelas, 'Ahmad', 'ahmadaa22');

        // Ahmad sudah ikut ujian, jadi dia dan kelasnya tetap.
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'Ruang 1', 'ruangan' => 'Ruang 1',
            'jadwal_mulai' => now(), 'jadwal_selesai' => now()->addHour(),
        ]);
        $sesi->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $this->buatPaketDraf()->id, 'status' => 'belum_masuk']);

        $lain = $this->sekolahLain();

        $this->actingAs($this->operator)->delete('/operator/siswa/impor')
            ->assertSessionHas('berhasil', '1 siswa dan 1 kelas dihapus. 1 siswa dilewati karena sudah ikut ujian atau punya nilai.');

        $this->assertNull(Pengguna::find($siti->id));
        $this->assertNull(Kelas::find($kosong->id));
        $this->assertNotNull(Pengguna::find($ahmad->id));
        $this->assertNotNull(Kelas::find($this->kelas->id));
        $this->assertNotNull(Pengguna::find($lain['siswa']->id));
    }

    public function test_hapus_semua_guru_kecuali_yang_sudah_bekerja(): void
    {
        $baru = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id, 'peran' => Peran::Guru, 'nama' => 'Guru Baru',
            'identitas' => 'gurubaru', 'kata_sandi' => 'rahasia123', 'aktif' => true,
        ]);
        $this->kelas->update(['wali_kelas_id' => $baru->id]);
        $this->buatPaketDraf();
        $lain = $this->sekolahLain();

        $this->actingAs($this->operator)->delete('/operator/staf/impor')
            ->assertSessionHas('berhasil', '1 guru dihapus. 1 guru dilewati karena sudah membuat paket, memegang buku nilai, atau mengawas.');

        $this->assertNull(Pengguna::find($baru->id));
        $this->assertNull($this->kelas->fresh()->wali_kelas_id);
        $this->assertNotNull(Pengguna::find($this->guru->id));
        $this->assertNotNull(Pengguna::find($this->operator->id));
        $this->assertNotNull(Pengguna::find($lain['guru']->id));
    }

    public function test_hapus_semua_mapel_kecuali_yang_sudah_dipakai(): void
    {
        $this->buatPaketDraf();
        $kosong = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'nama' => 'Seni Budaya', 'kode' => 'SBD']);

        $this->actingAs($this->operator)->delete('/operator/mapel/impor')
            ->assertSessionHas('berhasil', '1 mata pelajaran dihapus. 1 dilewati karena sudah dipakai paket atau buku nilai.');

        $this->assertNull(Mapel::find($kosong->id));
        $this->assertNotNull(Mapel::find($this->mapel->id));
    }

    // Middleware peran mengalihkan guru ke berandanya sendiri.
    public function test_guru_tidak_bisa_menghapus(): void
    {
        $siti = $this->siswaDi($this->kelas, 'Siti', 'sitiaaa22');

        $this->actingAs($this->guru)->delete('/operator/siswa/impor')->assertRedirect();

        $this->assertNotNull(Pengguna::find($siti->id));
    }

    private function kelasBaru(string $nama): Kelas
    {
        return Kelas::create(['sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => 10]);
    }

    private function siswaDi(Kelas $kelas, string $nama, string $identitas, ?int $sekolahId = null): Pengguna
    {
        $akun = Pengguna::create([
            'sekolah_id' => $sekolahId ?? $this->guru->sekolah_id, 'peran' => Peran::Siswa, 'nama' => $nama,
            'identitas' => $identitas, 'kata_sandi' => 'rahasia123',
        ]);
        DB::table('anggota_kelas')->insert(['kelas_id' => $kelas->id, 'siswa_id' => $akun->id]);

        return $akun;
    }

    private function sekolahLain(): array
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahun = TahunAjaran::create(['sekolah_id' => $sekolah->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelas = Kelas::create(['sekolah_id' => $sekolah->id, 'tahun_ajaran_id' => $tahun->id, 'nama' => 'X RPL', 'tingkat' => 10]);

        return [
            'siswa' => $this->siswaDi($kelas, 'Siswa Tetangga', 'tetangga1', $sekolah->id),
            'guru' => Pengguna::create([
                'sekolah_id' => $sekolah->id, 'peran' => Peran::Guru, 'nama' => 'Guru Tetangga',
                'identitas' => 'tetangga2', 'kata_sandi' => 'rahasia123', 'aktif' => true,
            ]),
        ];
    }
}
