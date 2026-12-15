<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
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

    // Keputusan pemilik produk 13 Oktober 2026: mapel jurusan menyebut
    // jurusannya, dipilih dari jurusan yang sudah tertulis di data kelas.
    // Mapel tanpa jurusan adalah mapel umum.
    public function test_mapel_jurusan_memakai_jurusan_dari_data_kelas(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);
        Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => 'X DKV 1', 'tingkat' => 10, 'jurusan' => 'DKV',
        ]);

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV'])
            ->assertSessionHas('berhasil');
        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'MTK', 'nama' => 'Matematika', 'jurusan' => null])
            ->assertSessionHas('berhasil');

        $this->assertDatabaseHas('mapel', ['kode' => 'DG', 'jurusan' => 'DKV']);
        $this->assertDatabaseHas('mapel', ['kode' => 'MTK', 'jurusan' => null]);

        $this->actingAs($admin)->get('/operator/mapel')->assertInertia(
            fn ($halaman) => $halaman
                ->where('pilihanJurusan', ['DKV'])
                ->where('daftar.0.jurusan', 'DKV')
        );
    }

    // Keputusan pemilik produk 13 November 2026: operator menandai mapel agama
    // seperti mapel jurusan. Satu mapel paling banyak satu sasaran.
    public function test_mapel_agama_dan_tidak_boleh_dua_sasaran(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $siswa = $this->buatAkun(Peran::Siswa, 'siti');
        $siswa->update(['jurusan' => 'DKV']);

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen'])
            ->assertSessionHas('berhasil');
        $this->assertDatabaseHas('mapel', ['kode' => 'PAK', 'agama' => 'Kristen', 'jurusan' => null]);

        // Jurusan yang hanya tertulis di siswa, bukan di kelas, tetap bisa dipilih.
        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV'])
            ->assertSessionHas('berhasil');

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'X1', 'nama' => 'Campur', 'jurusan' => 'DKV', 'agama' => 'Islam'])
            ->assertSessionHasErrors('agama');
        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'X2', 'nama' => 'Lain', 'agama' => 'Kepercayaan'])
            ->assertSessionHasErrors('agama');

        $this->actingAs($admin)->get('/operator/mapel')->assertInertia(
            fn ($halaman) => $halaman
                ->where('pilihanJurusan', ['DKV'])
                ->where('pilihanAgama', ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'])
                ->where('daftar.0.agama', 'Kristen')
        );
    }

    // Jenjang mapel, keputusan pemilik produk 15 Desember 2026. Kosong
    // berarti semua jenjang, jadi mapel lama tidak berubah.
    public function test_jenjang_mapel_tersimpan_urut_dan_kosong_berarti_semua(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'SEJ', 'nama' => 'Sejarah', 'tingkat' => [12, '10', 10]])
            ->assertSessionHas('berhasil');
        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'MTK', 'nama' => 'Matematika', 'tingkat' => null])
            ->assertSessionHas('berhasil');

        $sejarah = Mapel::where('kode', 'SEJ')->sole();
        $matematika = Mapel::where('kode', 'MTK')->sole();

        $this->assertSame([10, 12], $sejarah->tingkat);
        $this->assertSame('Kelas X, XII', $sejarah->sebutJenjang());
        $this->assertTrue($sejarah->diJenjang(10));
        $this->assertFalse($sejarah->diJenjang(11));
        $this->assertNull($matematika->tingkat);
        $this->assertTrue($matematika->diJenjang(11));

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'FIS', 'nama' => 'Fisika', 'tingkat' => []])
            ->assertSessionHasErrors(['tingkat' => 'Pilih minimal satu jenjang.']);
        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'FIS', 'nama' => 'Fisika', 'tingkat' => [6]])
            ->assertSessionHasErrors('tingkat.0');
    }

    // Sekolah baru mengisi mapel sebelum siswa, jadi pilihannya tetap ada
    // walaupun belum punya satu kelas pun.
    public function test_pilihan_jenjang_dari_kelas_dan_mapel(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $jenjang = fn () => array_column($this->actingAs($admin)->get('/operator/mapel')->viewData('page')['props']['pilihanJenjang'], 'nama', 'tingkat');

        $this->assertSame([10 => 'Kelas X', 11 => 'Kelas XI', 12 => 'Kelas XII'], $jenjang());

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);
        Kelas::create(['sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'nama' => 'X DKV 1', 'tingkat' => 10]);
        Mapel::create(['sekolah_id' => $admin->sekolah_id, 'kode' => 'PKL', 'nama' => 'PKL', 'tingkat' => [13]]);

        $this->assertSame([10 => 'Kelas X', 13 => 'Kelas XIII'], $jenjang());
    }

    // Tombol X, XI, XII di daftar. Hanya jenjangnya yang berubah, dan paket
    // yang sudah ada tetap dipakai.
    public function test_jenjang_diubah_langsung_dari_daftar(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);
        // Jurusannya sudah tidak ada di data siswa, dan itu tidak menghalangi.
        $mapel = Mapel::create(['sekolah_id' => $admin->sekolah_id, 'kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV']);
        PaketUjian::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $tahun->id, 'mapel_id' => $mapel->id,
            'nama' => 'UTS', 'jenis_ujian' => 'UTS', 'tingkat' => 11, 'status' => 'draf', 'dibuat_oleh' => $guru->id,
        ]);

        $this->actingAs($admin)->put("/operator/mapel/{$mapel->id}/jenjang", ['tingkat' => [10]])
            ->assertSessionHas('berhasil', 'Desain Grafis untuk Kelas X. 1 paket di jenjang lain tetap dipakai.');

        $this->assertSame([10], $mapel->refresh()->tingkat);
        $this->assertSame('DKV', $mapel->jurusan);

        $this->actingAs($admin)->put("/operator/mapel/{$mapel->id}/jenjang", ['tingkat' => []])
            ->assertSessionHasErrors('tingkat');
        $this->assertSame([10], $mapel->refresh()->tingkat);

        $this->actingAs($admin)->put("/operator/mapel/{$mapel->id}/jenjang", ['tingkat' => null])
            ->assertSessionHas('berhasil', 'Desain Grafis untuk semua jenjang.');
        $this->assertNull($mapel->refresh()->tingkat);
    }

    public function test_jurusan_yang_tidak_ada_di_kelas_sekolah_ini_ditolak(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $lain = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $tahunLain = TahunAjaran::create([
            'sekolah_id' => $lain->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);
        Kelas::create([
            'sekolah_id' => $lain->id, 'tahun_ajaran_id' => $tahunLain->id, 'nama' => 'X TKJ 1', 'tingkat' => 10, 'jurusan' => 'TKJ',
        ]);

        $this->actingAs($admin)
            ->post('/operator/mapel', ['kode' => 'JD', 'nama' => 'Jaringan Dasar', 'jurusan' => 'TKJ'])
            ->assertSessionHasErrors('jurusan');

        $this->assertSame(0, Mapel::count());
    }

    public function test_kelas_ikut_tahun_ajaran_yang_sedang_dipakai(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        // Wali kelas dipilih lagi sejak 28 Oktober 2026, karena rapor wali
        // kelas membacanya.
        $this->actingAs($admin)->post('/operator/kelas', [
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
            'jurusan' => 'Desain Komunikasi Visual',
            'wali_kelas_id' => $guru->id,
        ])->assertSessionHas('berhasil');

        $this->assertDatabaseHas('kelas', [
            'nama' => 'XII DKV 1',
            'tahun_ajaran_id' => $tahun->id,
            'wali_kelas_id' => $guru->id,
        ]);
    }

    public function test_wali_kelas_hanya_guru_sekolah_ini(): void
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');
        $siswa = $this->buatAkun(Peran::Siswa, 'siti');

        TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        $this->actingAs($admin)->post('/operator/kelas', [
            'nama' => 'XII DKV 1', 'tingkat' => 12, 'wali_kelas_id' => $siswa->id,
        ])->assertSessionHasErrors('wali_kelas_id');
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
