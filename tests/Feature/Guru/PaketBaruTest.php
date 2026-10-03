<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Guru membuat paketnya sendiri sejak 3 Oktober 2026: mapel dari daftar
// operator, jenis ujian, dan kelas tujuan satu jenjang. Hak atas paket
// sesudahnya hanya milik pembuatnya.
class PaketBaruTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Kelas $kelasLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        $this->kelasLain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DKV 2',
            'tingkat' => 12,
        ]);
    }

    public function test_layar_paket_baru_menawarkan_mapel_dan_kelas_per_jenjang(): void
    {
        Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10,
        ]);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/PaketBaru')
                ->where('mapel.0.nama', 'Matematika')
                ->has('jenjang', 2)
                ->where('jenjang.0.nama', 'Kelas X')
                ->where('jenjang.1.nama', 'Kelas XII')
                ->has('jenjang.1.kelas', 2)
        );
    }

    public function test_guru_membuat_paket_untuk_beberapa_kelas_satu_jenjang(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian())
            ->assertRedirect();

        $paket = PaketUjian::sole();

        $this->assertSame($this->guru->id, $paket->dibuat_oleh);
        $this->assertSame('draf', $paket->status);
        $this->assertSame(12, $paket->tingkat);
        $this->assertNull($paket->durasi_menit);
        $this->assertEqualsCanonicalizing([$this->kelas->id, $this->kelasLain->id], $paket->kelas->pluck('id')->all());
    }

    public function test_kelas_dari_dua_jenjang_ditolak(): void
    {
        $kelasX = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10,
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['kelas_ids' => [$this->kelas->id, $kelasX->id]]))
            ->assertSessionHasErrors('kelas_ids');

        $this->assertSame(0, PaketUjian::count());
    }

    public function test_mapel_dan_kelas_sekolah_lain_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['mapel_id' => 999999, 'kelas_ids' => [999999]]))
            ->assertSessionHasErrors(['mapel_id', 'kelas_ids.0']);

        $this->assertSame(0, PaketUjian::count());
    }

    // Tidak ada lagi pengampu, jadi guru lain bermapel sama tidak melihat
    // maupun membuka paket orang lain.
    public function test_guru_lain_tidak_melihat_maupun_membuka_paket_itu(): void
    {
        $paket = $this->buatPaketDraf();
        $lain = $this->buatAkun(Peran::Guru, 'sari');

        $this->actingAs($lain)->get('/guru/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('daftar', 0)
        );

        $this->actingAs($lain)->get('/guru/paket/'.$paket->id)->assertNotFound();
        $this->actingAs($lain)->post('/guru/paket/'.$paket->id.'/soal', $this->isianPilihanGanda())->assertNotFound();
    }

    public function test_daftar_paket_guru_menyebut_kelas_tujuan(): void
    {
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach([$this->kelas->id, $this->kelasLain->id]);

        $this->actingAs($this->guru)->get('/guru/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('daftar.0.kelas', 'XII DKV 1, XII DKV 2')
        );
    }

    private function isian(array $ganti = []): array
    {
        return [
            'nama' => 'UAS Matematika Kelas XII',
            'mapel_id' => $this->mapel->id,
            'jenis_ujian' => 'UAS',
            'kelas_ids' => [$this->kelas->id, $this->kelasLain->id],
            ...$ganti,
        ];
    }
}
