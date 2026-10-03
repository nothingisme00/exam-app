<?php

namespace Tests\Feature\Siswa;

use App\Enums\Peran;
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
}
