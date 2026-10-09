<?php

namespace Tests\Feature\Siswa;

use App\Enums\Peran;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class BerandaSiswaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_siswa_melihat_ujiannya_hari_ini(): void
    {
        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Siswa/Beranda')
                ->has('ujian', 1)
                ->where('ujian.0.ruangan', 'Ruang 3')
                ->where('ujian.0.mapel', 'Matematika')
                ->where('ujian.0.bisa_mulai', true)
        );
    }

    // Siswa di perangkat baru harus tahu bahwa ruangannya sudah dibuka dan
    // yang dia perlukan adalah pengawas, bukan menunggu.
    public function test_ujian_yang_terbuka_di_perangkat_lain_meminta_pengawas(): void
    {
        $this->mulaiUjian();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.bisa_mulai', false)
                ->where('ujian.0.perlu_izin', true)
        );

        $this->izinkanMasukUlang();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.bisa_mulai', true)
                ->where('ujian.0.perlu_izin', false)
        );
    }

    public function test_sesi_yang_belum_dibuka_belum_bisa_dimulai(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('ujian.0.bisa_mulai', false)
        );
    }

    public function test_yang_sudah_dikumpulkan_ditandai_selesai(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.status', 'dikumpulkan')
                ->where('ujian.0.bisa_mulai', false)
        );
    }

    public function test_siswa_lain_tidak_melihat_ujian_itu(): void
    {
        $lain = $this->buatAkun(Peran::Siswa, '0059999999');

        $this->actingAs($lain)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('ujian', 0)
        );
    }

    public function test_layar_pengerjaan_terbuka_tanpa_data_dari_server(): void
    {
        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Siswa/Ujian')
        );
    }

    // PC lab dipakai bergantian. Kedua halaman memeriksa data ujian di
    // perangkat milik siapa sebelum menampilkannya, audit 9 Oktober 2026.
    public function test_beranda_dan_layar_pengerjaan_tahu_siapa_yang_masuk(): void
    {
        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('siswaId', $this->siswa->id)
        );

        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('siswaId', $this->siswa->id)
        );
    }

    // PRD 7.3: operator yang menentukan apakah siswa boleh melihat nilai
    // sesudah dirilis. Dulu sakelarnya tidak dibaca di mana pun, jadi nilai
    // selalu tampil begitu dirilis. Angkanya tidak dikirim sama sekali, bukan
    // sekadar disembunyikan layar.
    public function test_nilai_tidak_terkirim_kalau_operator_tidak_mengizinkan(): void
    {
        $this->paket->update(['tampilkan_nilai' => false]);
        $this->nilaiDirilis(85);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.nilai_terlihat', false)
                ->where('ujian.0.nilai', null)
                ->where('ujian.0.jumlah_benar', null)
                ->where('ujian.0.nilai_menyusul', false)
        );
    }

    public function test_nilai_terlihat_kalau_dirilis_dan_diizinkan(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        $this->nilaiDirilis(85);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.nilai_terlihat', true)
                ->where('ujian.0.nilai', 85)
        );
    }

    // Beranda hanya berisi ujian mulai kemarin, jadi nilai yang dirilis
    // beberapa hari sesudah ujian dulu tidak pernah terlihat siswa.
    public function test_nilai_ujian_lama_muncul_di_daftar_sebelumnya(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        $this->nilaiDirilis(85);
        $this->ujianBerlaluHariLalu(5);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ujian', 0)
                ->has('nilaiLalu', 1)
                ->where('nilaiLalu.0.mapel', 'Matematika')
                ->where('nilaiLalu.0.nilai', 85)
        );
    }

    public function test_nilai_lama_yang_belum_dirilis_atau_tidak_diizinkan_tidak_muncul(): void
    {
        $this->ujianBerlaluHariLalu(5);
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'nilai' => 85, 'dirilis' => false])->save();
        $this->paket->update(['tampilkan_nilai' => true]);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('nilaiLalu', 0)
        );

        $this->peserta->forceFill(['dirilis' => true])->save();
        $this->paket->update(['tampilkan_nilai' => false]);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('nilaiLalu', 0)
        );
    }

    // Dibatasi tahun ajaran aktif, supaya daftarnya tidak tumbuh selamanya.
    public function test_nilai_dari_tahun_ajaran_lain_tidak_muncul(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        $this->nilaiDirilis(85);
        $this->ujianBerlaluHariLalu(200);

        $lalu = TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => '2025/2026',
            'semester' => 2,
            'aktif' => false,
        ]);
        $this->sesi->update(['tahun_ajaran_id' => $lalu->id]);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('nilaiLalu', 0)
        );
    }

    private function nilaiDirilis(float $nilai): void
    {
        $this->peserta->forceFill([
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'nilai' => $nilai,
            'dirilis' => true,
        ])->save();
    }

    private function ujianBerlaluHariLalu(int $hari): void
    {
        $this->sesi->update([
            'status' => 'ditutup',
            'token' => null,
            'jadwal_mulai' => now()->subDays($hari),
            'jadwal_selesai' => now()->subDays($hari)->addHours(2),
        ]);
    }
}
