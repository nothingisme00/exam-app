<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Tabel guru di menu Guru, permintaan pemilik produk 12 November 2026. Guru
// apa dibaca sendiri dari buku nilai, paket, dan wali kelas di tahun ajaran
// aktif, tanpa daftar siapa mengajar apa. Kata sandi baru dikirim saat ikon
// mata diketuk.
class DaftarGuruTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->guru->update(['nama' => 'Budi Santoso', 'kata_sandi_kartu' => 'sandibudi']);
    }

    public function test_mapel_dan_wali_kelas_terbaca_dari_tahun_aktif(): void
    {
        $bahasa = $this->mapelLain();
        $this->kelas->update(['wali_kelas_id' => $this->guru->id]);

        BukuNilai::create(['sekolah_id' => $this->guru->sekolah_id, 'kelas_id' => $this->kelas->id, 'mapel_id' => $bahasa->id, 'guru_id' => $this->guru->id]);
        BukuNilai::create(['sekolah_id' => $this->guru->sekolah_id, 'kelas_id' => $this->kelas->id, 'mapel_id' => $this->mapel->id, 'guru_id' => $this->guru->id]);
        $this->buatPaketDraf();

        // Paket tahun lalu tidak ikut menyebut mapelnya.
        $lama = TahunAjaran::create(['sekolah_id' => $this->guru->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        $fisika = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'FIS', 'nama' => 'Fisika']);
        $this->buatPaketDraf(['tahun_ajaran_id' => $lama->id, 'mapel_id' => $fisika->id]);

        $this->actingAs($this->operator)->get('/operator/staf')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('daftar', 1)
                ->where('daftar.0.mapel', ['Bahasa Indonesia', 'Matematika'])
                ->where('daftar.0.wali', ['XII DKV 1'])
                ->where('daftar.0.jumlah_paket', 2)
                ->where('daftar.0.sandi_tersimpan', true)
                ->missing('daftar.0.kata_sandi_kartu')
        );
    }

    public function test_kata_sandi_tidak_ikut_saat_halaman_dibuka(): void
    {
        $this->actingAs($this->operator)->get('/operator/staf')
            ->assertOk()
            ->assertDontSee('sandibudi');
    }

    public function test_kata_sandi_dikirim_hanya_untuk_guru_yang_diketuk(): void
    {
        $this->assertSame(['id' => $this->guru->id, 'kata_sandi' => 'sandibudi'], $this->sandi($this->guru->id));
    }

    public function test_kata_sandi_operator_dan_guru_sekolah_lain_tidak_dikirim(): void
    {
        $lain = Pengguna::create([
            'sekolah_id' => Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true])->id,
            'peran' => Peran::Guru,
            'nama' => 'Guru Lain',
            'identitas' => 'lain12345',
            'kata_sandi' => 'sandilain1',
            'kata_sandi_kartu' => 'sandilain1',
        ]);

        $this->assertNull($this->sandi($lain->id));
        $this->assertNull($this->sandi($this->operator->id));
    }

    // Permintaan sebagian seperti router.reload({ only: ['sandi'] }) di layar.
    // ReloadRequest bawaan Inertia tidak mengirim tajuk X-Inertia, jadi
    // tajuknya ditulis sendiri.
    private function sandi(int $id): ?array
    {
        $alamat = '/operator/staf?lihat='.$id;
        $versi = $this->actingAs($this->operator)->get($alamat)->viewData('page')['version'];

        $props = $this->actingAs($this->operator)->get($alamat, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $versi,
            'X-Inertia-Partial-Component' => 'Operator/Staf',
            'X-Inertia-Partial-Data' => 'sandi',
        ])->assertOk()->json('props');

        // Kalau tidak dijaga, prop yang belum ada pun terbaca null.
        $this->assertArrayHasKey('sandi', $props);

        return $props['sandi'];
    }
}
