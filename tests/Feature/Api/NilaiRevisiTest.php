<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\LogAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// PRD bagian 7.6: kalau nilai sudah dirilis lalu ujiannya dibuka kembali,
// nilai lama tidak ditimpa melainkan disimpan, dan nilai baru tercatat sebagai
// revisi dengan tanggalnya.
class NilaiRevisiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_membuka_kembali_ujian_yang_nilainya_sudah_dirilis_menyimpan_nilai_lama(): void
    {
        $this->mulaiUjian();

        $this->peserta->forceFill([
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'skor' => 3,
            'nilai' => 100,
            'dirilis' => true,
        ])->save();

        $this->actingAs($this->guru)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'salah_tekan_kumpulkan', 'tambahan_menit' => 10],
        )->assertForbidden();

        $panitia = $this->buatAkun(Peran::Operator, 'panitia');

        $this->actingAs($panitia)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'salah_tekan_kumpulkan', 'tambahan_menit' => 10],
        )->assertOk();

        $catatan = LogAudit::where('aksi', 'ubah_nilai')->firstOrFail();

        $this->assertSame('peserta_ujian', $catatan->obyek_tipe);
        $this->assertSame($this->peserta->id, $catatan->obyek_id);
        $this->assertSame('100.00', $catatan->rincian['nilai_lama']);
        $this->assertSame('revisi_setelah_buka_kembali', $catatan->rincian['sebab']);
        $this->assertNotNull($catatan->created_at);
    }

    public function test_nilai_yang_belum_dirilis_tidak_perlu_dicatat_sebagai_revisi(): void
    {
        $this->mulaiUjian();

        $this->peserta->forceFill([
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'nilai' => 80,
            'dirilis' => false,
        ])->save();

        $panitia = $this->buatAkun(Peran::Operator, 'panitia');

        $this->actingAs($panitia)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'perangkat_rusak', 'tambahan_menit' => 10],
        )->assertOk();

        $this->assertSame(0, LogAudit::where('aksi', 'ubah_nilai')->count());
    }

    public function test_penanda_dirilis_dimatikan_supaya_siswa_tidak_melihat_nilai_lama(): void
    {
        $this->mulaiUjian();

        $this->peserta->forceFill([
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'nilai' => 100,
            'dirilis' => true,
        ])->save();

        $panitia = $this->buatAkun(Peran::Operator, 'panitia');

        $this->actingAs($panitia)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali',
            ['alasan' => 'salah_tekan_kumpulkan', 'tambahan_menit' => 10],
        );

        $this->peserta->refresh();

        $this->assertFalse($this->peserta->dirilis);
        $this->assertNull($this->peserta->nilai, 'Nilai dihitung ulang setelah siswa selesai lagi.');
    }
}
