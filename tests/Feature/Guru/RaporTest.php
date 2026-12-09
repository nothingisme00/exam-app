<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Support\NilaiRapor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Rapor wali kelas, PRD bagian 7.11.
class RaporTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $wali;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 90])->save();
        $this->paket->kelas()->attach($this->kelas->id);

        $this->wali = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Guru,
            'nama' => 'Rina Wati',
            'identitas' => 'rina',
            'kata_sandi' => 'rahasia123',
        ]);
        $this->kelas->update(['wali_kelas_id' => $this->wali->id]);
    }

    private function bukuTerkirim(string $jenis = 'akhir'): BukuNilai
    {
        $buku = BukuNilai::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kelas_id' => $this->kelas->id,
            'mapel_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
            'kalimat_atas' => 'Sangat baik memahami aljabar.',
            'kalimat_tengah' => 'Baik.',
            'kalimat_bawah' => 'Perlu bimbingan.',
        ]);

        NilaiRapor::kirim($buku, $jenis);

        return $buku->fresh();
    }

    private function alamat(string $akhiran = ''): string
    {
        return '/guru/rapor/'.$this->kelas->id.$akhiran;
    }

    public function test_bukan_wali_kelas_ditolak(): void
    {
        $buku = $this->bukuTerkirim();

        $this->actingAs($this->guru)->get($this->alamat())->assertNotFound();
        $this->actingAs($this->guru)->get($this->alamat('/cetak'))->assertNotFound();
        $this->actingAs($this->guru)->post($this->alamat('/kembalikan/'.$buku->id), ['jenis' => 'akhir'])->assertNotFound();
        $this->actingAs($this->guru)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir', 'sakit' => 1, 'izin' => 0, 'alpa' => 0, 'ekskul' => [],
        ])->assertNotFound();

        $this->assertNotNull($buku->fresh()->dikirim_akhir_pada);
    }

    // Mapel yang punya paket ujian untuk kelas ini tetapi bukunya belum
    // diambil siapapun tetap terlihat, dan menahan cetak.
    public function test_mapel_yang_belum_dipegang_menahan_cetak(): void
    {
        $this->actingAs($this->wali)->get($this->alamat())
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/RaporKelas')
                ->has('mapel', 0)
                ->where('belumDipegang', ['Matematika'])
                ->where('belumBisaCetak.akhir', 'Mapel Matematika belum dipegang guru.'));

        $this->actingAs($this->wali)->get($this->alamat('/cetak'))
            ->assertRedirect($this->alamat())
            ->assertSessionHas('pesan', 'Mapel Matematika belum dipegang guru.');
    }

    public function test_cetak_menunggu_semua_buku_terkirim(): void
    {
        $this->bukuTerkirim('tengah');

        $this->actingAs($this->wali)->get($this->alamat())
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('belumDipegang', [])
                ->where('belumBisaCetak.tengah', null)
                ->where('belumBisaCetak.akhir', '1 mapel belum dikirim.'));
    }

    public function test_isian_wali_kelas_tersimpan(): void
    {
        $this->actingAs($this->wali)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir',
            'sakit' => 2,
            'izin' => 1,
            'alpa' => 0,
            'catatan' => 'Pertahankan semangat belajarmu.',
            // Semester ganjil tidak punya kenaikan kelas, jadi diabaikan.
            'kenaikan' => 'naik',
            'ekskul' => [['nama' => 'Pramuka', 'predikat' => 'Baik']],
        ])->assertSessionHas('berhasil');

        $this->assertDatabaseHas('rapor_siswa', [
            'kelas_id' => $this->kelas->id, 'siswa_id' => $this->siswa->id, 'jenis' => 'akhir',
            'sakit' => 2, 'izin' => 1, 'catatan' => 'Pertahankan semangat belajarmu.', 'kenaikan' => null,
        ]);
        $this->assertDatabaseHas('ekskul_siswa', ['siswa_id' => $this->siswa->id, 'nama' => 'Pramuka', 'predikat' => 'Baik']);

        // Menyimpan lagi mengganti daftar ekskul, bukan menambah.
        $this->actingAs($this->wali)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir', 'sakit' => 2, 'izin' => 1, 'alpa' => 0, 'ekskul' => [],
        ]);

        $this->assertSame(0, DB::table('ekskul_siswa')->count());
    }

    // Butir ekskul yang membawa kelas_id dan siswa_id sendiri tidak boleh
    // menulis ke kelas atau siswa lain.
    public function test_butir_ekskul_tidak_bisa_menunjuk_kelas_lain(): void
    {
        $this->actingAs($this->wali)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir', 'sakit' => 0, 'izin' => 0, 'alpa' => 0,
            'ekskul' => [['nama' => 'Pramuka', 'predikat' => 'Baik', 'kelas_id' => 999999, 'siswa_id' => $this->wali->id]],
        ])->assertSessionHas('berhasil');

        $this->assertDatabaseHas('ekskul_siswa', ['kelas_id' => $this->kelas->id, 'siswa_id' => $this->siswa->id, 'nama' => 'Pramuka']);
        $this->assertSame(1, DB::table('ekskul_siswa')->count());
    }

    public function test_kenaikan_hanya_di_akhir_semester_genap(): void
    {
        $this->tahun->update(['semester' => 2]);

        $this->actingAs($this->wali)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir', 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'kenaikan' => 'lulus', 'ekskul' => [],
        ]);

        $this->assertDatabaseHas('rapor_siswa', ['jenis' => 'akhir', 'kenaikan' => 'lulus']);

        // XII adalah kelas terakhir, jadi Naik tidak punya kelas tujuan.
        $this->actingAs($this->wali)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir', 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'kenaikan' => 'naik', 'ekskul' => [],
        ])->assertSessionHasErrors('kenaikan');

        $this->assertDatabaseHas('rapor_siswa', ['jenis' => 'akhir', 'kenaikan' => 'lulus']);
    }

    public function test_kembalikan_membuka_buku_lagi(): void
    {
        $buku = $this->bukuTerkirim();

        $this->actingAs($this->wali)->post($this->alamat('/kembalikan/'.$buku->id), ['jenis' => 'akhir'])
            ->assertSessionHas('berhasil', 'Buku nilai Matematika sudah dikembalikan ke Pengguna Uji.');

        $this->assertFalse($buku->fresh()->terkunci());
        $this->assertSame(0, DB::table('nilai_rapor')->where('jenis', 'akhir')->count());
    }

    // Keputusan pemilik produk 13 November 2026: rapor Siti yang Kristen hanya
    // memuat Agama Kristen, bukan Agama Islam dengan nilai kosong.
    public function test_rapor_hanya_memuat_mapel_yang_berlaku_untuk_siswanya(): void
    {
        $this->bukuTerkirim();
        $this->siswa->update(['agama' => 'Kristen']);
        $ahmad = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id, 'peran' => Peran::Siswa, 'nama' => 'Ahmad Fauzi',
            'identitas' => 'ahmd23456', 'kata_sandi' => 'rahasia123', 'agama' => 'Islam',
        ]);
        $this->kelas->siswa()->attach($ahmad->id);

        foreach (['Islam' => 'PAI', 'Kristen' => 'PAK'] as $agama => $kode) {
            $buku = BukuNilai::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'kelas_id' => $this->kelas->id,
                'mapel_id' => Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => $kode, 'nama' => 'Agama '.$agama, 'agama' => $agama])->id,
                'guru_id' => $this->guru->id,
            ]);
            NilaiRapor::kirim($buku, 'akhir');
        }

        $this->actingAs($this->wali)->get($this->alamat('/cetak?jenis=akhir&siswa='.$this->siswa->id))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('Agama Kristen')
            ->assertDontSee('Agama Islam');

        $this->actingAs($this->wali)->get($this->alamat('/cetak?jenis=akhir&siswa='.$ahmad->id))
            ->assertSee('Agama Islam')
            ->assertDontSee('Agama Kristen');
    }

    public function test_rapor_tercetak_lengkap(): void
    {
        $this->bukuTerkirim();
        $this->guru->sekolah->update(['tampilan' => [
            'kepala_sekolah' => 'Drs. Ahmad Fauzi', 'kota' => 'Bekasi',
            'nip_kepala_sekolah' => '123', 'sebutan_nomor_kepala' => 'NUPTK',
            'ttd_kepala' => 'ttd/01JBQF8X2N4VQ7K3RMWZH5PTCD.png',
            'logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp',
        ]]);
        $this->tahun->update(['tanggal_rapor_akhir' => '2026-12-19']);

        $this->actingAs($this->wali)->put($this->alamat('/siswa/'.$this->siswa->id), [
            'jenis' => 'akhir', 'sakit' => 3, 'izin' => 0, 'alpa' => 1, 'catatan' => 'Tingkatkan terus.',
            'ekskul' => [['nama' => 'Pramuka', 'predikat' => 'Sangat baik']],
        ]);

        // Tanpa nilai harian dan UTS, nilai akhir Siti hanya dari UAS 90.
        $this->actingAs($this->wali)->get($this->alamat('/cetak?jenis=akhir'))
            ->assertOk()
            // Kop dua logo dan judul di atas nama sekolah, 9 Desember 2026.
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', '<p class="judul">LAPORAN HASIL BELAJAR</p>', '<p class="sekolah">', '/storage/logo/lambang.webp'], false)
            ->assertSee('Siti Rahma')
            ->assertSee('Matematika')
            ->assertSee('Sangat baik memahami aljabar.')
            ->assertSee('Pramuka')
            ->assertSee('Tingkatkan terus.')
            ->assertSee('3 hari')
            ->assertSee('Drs. Ahmad Fauzi')
            ->assertSee('NUPTK 123')
            ->assertSee('/tanda-tangan-kepala?v=01JBQF8X2N4VQ7K3RMWZH5PTCD')
            ->assertSee('Bekasi, 19 Desember 2026')
            ->assertSee('Rina Wati');
    }
}
