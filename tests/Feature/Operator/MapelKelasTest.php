<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class MapelKelasTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_admin_bisa_menambah_mata_pelajaran(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'MTK', 'nama' => 'Matematika'])
            ->assertSessionHas('berhasil');

        $this->assertDatabaseHas('mapel', ['kode' => 'MTK', 'nama' => 'Matematika']);
    }

    public function test_kode_mata_pelajaran_tidak_boleh_kembar(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)->post('/operator/mapel', ['kode' => 'MTK', 'nama' => 'Matematika']);

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'MTK', 'nama' => 'Matematika Wajib'])
            ->assertSessionHasErrors('kode');

        $this->assertSame(1, Mapel::count());
    }

    public function test_kelas_ikut_tahun_ajaran_yang_sedang_dipakai(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        // Wali kelas tidak lagi diisi dari layar sejak 4 Oktober 2026, karena
        // tidak ada satupun layar yang membacanya. Kolomnya masih ada, tetapi
        // kiriman untuk kolom itu diabaikan.
        $this->actingAs($admin)->post('/operator/kelas', [
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
            'jurusan' => 'Desain Komunikasi Visual',
            'wali_kelas_id' => $guru->id,
        ])->assertSessionHas('berhasil');

        $this->assertDatabaseHas('kelas', [
            'nama' => 'XII DKV 1',
            'tahun_ajaran_id' => $tahun->id,
            'wali_kelas_id' => null,
        ]);
    }

    public function test_kelas_tidak_bisa_dibuat_sebelum_ada_tahun_ajaran_yang_dipakai(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)
            ->post('/operator/kelas', ['nama' => 'XII DKV 1', 'tingkat' => 12])
            ->assertStatus(409);

        $this->assertSame(0, Kelas::count());
    }

    // Paket kosong buatan guru tetap menahan mapelnya lewat kunci asing
    // RESTRICT. Dulu yang diperiksa hanya soal, jadi operator mendapat
    // halaman galat. Audit 12 Oktober 2026.
    public function test_mapel_yang_dipakai_paket_kosong_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);
        $mapel = Mapel::create(['sekolah_id' => $admin->sekolah_id, 'kode' => 'MTK', 'nama' => 'Matematika']);

        PaketUjian::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
            'mapel_id' => $mapel->id,
            'nama' => 'UTS Matematika',
            'jenis_ujian' => 'UTS',
            'status' => 'draf',
            'dibuat_oleh' => $guru->id,
        ]);

        $this->actingAs($admin)->delete("/operator/mapel/{$mapel->id}")->assertSessionHas('pesan');

        $this->assertDatabaseHas('mapel', ['id' => $mapel->id]);
    }

    public function test_kelas_yang_masih_ada_siswanya_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        $kelas = Kelas::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
        ]);

        $siswa = Pengguna::create([
            'sekolah_id' => $admin->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => '0051234567',
            'kata_sandi' => 'rahasia123',
        ]);

        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => 1]);

        $this->actingAs($admin)->delete("/operator/kelas/{$kelas->id}")->assertSessionHas('pesan');

        $this->assertDatabaseCount('kelas', 1);
    }
}
