<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class SiswaKartuTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_siswa_baru_mendapat_kata_sandi_acak_yang_bisa_dicetak(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma',
            'nomor_induk' => '0051234567',
            'kelas_id' => $kelas->id,
            'nomor_absen' => 1,
        ])->assertSessionHas('berhasil');

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();

        $this->assertSame(Peran::Siswa, $siswa->peran);
        $this->assertNotNull($siswa->kata_sandi_kartu);
        $this->assertTrue(Hash::check($siswa->kata_sandi_kartu, $siswa->kata_sandi));
        $this->assertDatabaseHas('anggota_kelas', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'nomor_absen' => 1,
        ]);
    }

    public function test_nisn_yang_sudah_terpakai_ditolak(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $isian = ['nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id];

        $this->actingAs($admin)->post('/operator/siswa', $isian);

        $this->actingAs($admin)
            ->post('/operator/siswa', [...$isian, 'nama' => 'Siti Rahmah'])
            ->assertSessionHasErrors('nomor_induk');

        $this->assertSame(1, Pengguna::where('peran', Peran::Siswa)->count());
    }

    public function test_daftar_siswa_urut_menurut_nomor_absen(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Yusuf Maulana', 'nomor_induk' => '0052', 'kelas_id' => $kelas->id, 'nomor_absen' => 2,
        ]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Ahmad Fauzi', 'nomor_induk' => '0051', 'kelas_id' => $kelas->id, 'nomor_absen' => 1,
        ]);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Siswa')
                ->has('siswa', 2)
                ->where('siswa.0.nama', 'Ahmad Fauzi')
                ->where('siswa.1.nama', 'Yusuf Maulana')
        );
    }

    // Dulu Ubah siswa memakai sync, yang membuang kelas siswa itu di semester
    // lalu juga, jadi daftar hadir dan ekspor ujian lama kehilangan kelasnya.
    // Yang diganti hanya kelas di tahun ajaran yang sama. Audit 12 Oktober 2026.
    public function test_ubah_siswa_tidak_membuang_kelas_semester_lalu(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $lalu = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false,
        ]);
        $kelasLalu = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $lalu->id, 'nama' => 'XI DKV 1', 'tingkat' => 11,
        ]);
        $kelasLain = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => 'XII DKV 2', 'tingkat' => 12,
        ]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();
        $siswa->kelas()->attach($kelasLalu->id);

        $this->actingAs($admin)->put("/operator/siswa/{$siswa->id}", [
            'nama' => 'Siti Rahmah', 'nomor_induk' => '0051234567', 'kelas_id' => $kelasLain->id, 'nomor_absen' => 3,
        ])->assertSessionHas('berhasil');

        $this->assertEqualsCanonicalizing(
            [$kelasLalu->id, $kelasLain->id],
            $siswa->kelas()->pluck('kelas.id')->all(),
            'Kelas semester lalu tetap, kelas tahun ini berganti.',
        );
    }

    public function test_kata_sandi_baru_mengganti_isi_kartu(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();
        $lama = $siswa->kata_sandi_kartu;

        $this->actingAs($admin)->put("/operator/siswa/{$siswa->id}/kata-sandi");

        $baru = $siswa->fresh();

        $this->assertNotSame($lama, $baru->kata_sandi_kartu);
        $this->assertTrue(Hash::check($baru->kata_sandi_kartu, $baru->kata_sandi));
    }

    public function test_kartu_ujian_memuat_username_nisn_dan_kata_sandi_tanpa_token(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'nomor_absen' => 1,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertSee('0051234567')
            ->assertSee($siswa->identitas)
            ->assertSee($siswa->kata_sandi_kartu)
            ->assertDontSee('Token ruangan:');
    }

    public function test_kartu_ujian_memakai_catatan_sekolah(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => ['catatan_kartu' => 'Bawa kartu ini setiap hari ujian.']]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('Bawa kartu ini setiap hari ujian.');
    }

    // Kartu berkop sejak 13 Oktober 2026 atas permintaan pemilik produk, dan
    // alamat masuk sengaja tidak dicetak lagi.
    public function test_kartu_ujian_berkop_tanpa_alamat_masuk(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['kode' => 'uji']);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('KARTU PESERTA UJIAN')
            ->assertSee('Tahun Pelajaran 2026/2027')
            ->assertDontSee('Masuk lewat')
            ->assertDontSee('/uji');
    }

    // Bingkai ganda dengan tanda tangan kepala sekolah sejak 18 November
    // 2026. Ruang dan sesi tidak dicetak, karena berbeda tiap mapel.
    public function test_kartu_ujian_bertanda_tangan_kepala_sekolah_dan_logo_kedua(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => [
            'logo_kedua' => 'logo/tutwuri.webp',
            'kepala_sekolah' => 'Drs. Ahmad Yani, M.Pd.',
            'nip_kepala_sekolah' => '196501011990031001',
            'kota' => 'Binjai',
        ]]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('/storage/logo/tutwuri.webp')
            ->assertSee('Drs. Ahmad Yani, M.Pd.')
            ->assertSee('NIP 196501011990031001')
            ->assertSee('Binjai, '.now()->translatedFormat('j F Y'))
            ->assertSee('Kepala Sekolah,')
            ->assertDontSee('Ruang')
            ->assertDontSee('Sesi');
    }

    public function test_kartu_ujian_membawa_logo_sekolah(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp']]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('/storage/logo/lambang.webp');
    }

    public function test_kata_sandi_kartu_tersimpan_terkunci_di_database(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();
        $mentah = \DB::table('pengguna')->where('id', $siswa->id)->value('kata_sandi_kartu');

        $this->assertNotSame($siswa->kata_sandi_kartu, $mentah);
    }

    // Kelas diurus dari layar ini sejak 4 Oktober 2026, jadi formulir Ubah
    // kelas butuh tingkat dan jurusannya ikut terkirim bersama daftar kelas.
    public function test_daftar_kelas_membawa_tingkat_dan_jurusan(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $kelas->update(['jurusan' => 'Desain Komunikasi Visual']);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('kelas.0.nama', 'XII DKV 1')
                ->where('kelas.0.tingkat', 12)
                ->where('kelas.0.jurusan', 'Desain Komunikasi Visual')
        );
    }

    // Keputusan pemilik produk 13 November 2026: jurusan dan agama diisi per
    // siswa. Jurusan yang dikosongkan mengikuti jurusan kelasnya.
    public function test_jurusan_dan_agama_siswa_lewat_formulir(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $kelas->update(['jurusan' => 'DKV']);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'jurusan' => '', 'agama' => 'Kristen',
        ])->assertSessionHas('berhasil');

        $siti = Pengguna::where('nomor_induk', '0051234567')->sole();
        $this->assertSame(['DKV', 'Kristen'], [$siti->jurusan, $siti->agama]);

        $this->actingAs($admin)->put('/operator/siswa/'.$siti->id, [
            'nama' => 'Siti', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'jurusan' => 'TLM', 'agama' => 'Lain',
        ])->assertSessionHasErrors('agama');

        $this->actingAs($admin)->put('/operator/siswa/'.$siti->id, [
            'nama' => 'Siti', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'jurusan' => 'TLM', 'agama' => null,
        ])->assertSessionHas('berhasil');

        $siti->refresh();
        $this->assertSame(['TLM', null], [$siti->jurusan, $siti->agama]);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('siswa.0.jurusan', 'TLM')
                ->where('siswa.0.agama', null)
                ->where('kelas.0.jurusan_siswa', ['TLM'])
                ->where('pilihanJurusan', ['DKV', 'TLM'])
                ->has('pilihanAgama', 6)
        );
    }

    private function dataAwal(): array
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

        return [$admin, $kelas];
    }
}
