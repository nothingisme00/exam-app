<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Nama paket menyebut tujuan kelasnya, keputusan pemilik produk 28 November
// 2026. Contohnya sama dengan namaPaket di tests/js/mapel.test.js.
class NamaPaketTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    /** @var array<string, Kelas> */
    private array $x = [];

    private Mapel $dpk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        foreach (['X DKV' => 'DKV', 'X FARMASI A' => 'FARMASI', 'X FARMASI B' => 'FARMASI', 'X SPA' => 'SPA', 'X TLM' => 'TLM'] as $nama => $jurusan) {
            $this->x[$nama] = Kelas::create([
                'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => 10,
            ]);
            $siswa = $this->buatAkun(Peran::Siswa, strtolower(str_replace(' ', '', $nama)));
            $siswa->update(['jurusan' => $jurusan, 'agama' => 'Islam']);
            $this->x[$nama]->siswa()->attach($siswa->id);
        }

        $this->dpk = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DPK', 'nama' => 'Dasar Program Keahlian', 'jurusan' => 'FARMASI']);
    }

    public function test_semua_kelas_dan_sebagian_kelas(): void
    {
        $this->assertSame('UAS - Matematika - Kelas X', $this->usulan($this->mapel, array_keys($this->x)));
        $this->assertSame('UAS - Matematika - X DKV + X SPA', $this->usulan($this->mapel, ['X SPA', 'X DKV']));
        $this->assertSame('UAS - Matematika - X DKV + X FARMASI A + 2 kelas lain', $this->usulan($this->mapel, ['X DKV', 'X FARMASI A', 'X FARMASI B', 'X SPA']));
        $this->assertSame('UAS - Matematika - Kelas X', $this->usulan($this->mapel, []));
    }

    public function test_mapel_jurusan(): void
    {
        $this->assertSame('UAS - Dasar Program Keahlian - Kelas X FARMASI', $this->usulan($this->dpk, ['X FARMASI A', 'X FARMASI B']));
        $this->assertSame('UAS - Dasar Program Keahlian - X FARMASI B', $this->usulan($this->dpk, ['X FARMASI B']));
        // Kelas yang tidak punya siswa Farmasi tidak ikut dihitung.
        $this->assertSame('UAS - Dasar Program Keahlian - Kelas X FARMASI', $this->usulan($this->dpk, ['X DKV', 'X FARMASI A', 'X FARMASI B']));

        $this->dpk->update(['nama' => 'DPK Farmasi']);
        $this->assertSame('UAS - DPK Farmasi - Kelas X', $this->usulan($this->dpk, ['X FARMASI A', 'X FARMASI B']));
    }

    public function test_migrasi_mengganti_nama_buatan_aplikasi_saja(): void
    {
        $farmasiA = $this->paket($this->dpk, 'UAS - Dasar Program Keahlian - Kelas X', ['X FARMASI A']);
        $farmasi = $this->paket($this->dpk, 'UAS - Dasar Program Keahlian - Kelas X', ['X FARMASI A', 'X FARMASI B'], 'terkunci');
        $semua = $this->paket($this->mapel, 'UAS - Matematika - Kelas X', array_keys($this->x));
        $sebagian = $this->paket($this->mapel, 'Ulangan harian - Matematika - Kelas X', ['X DKV', 'X SPA'], jenis: 'UH');
        $ketikan = $this->paket($this->mapel, 'Matematika Bu Rina', ['X DKV']);
        $tanpaJenjang = $this->paket($this->mapel, 'UAS - Matematika - Kelas X', ['X DKV'], tingkat: null);

        (require database_path('migrations/2026_11_28_000200_tujuan_kelas_di_nama_paket.php'))->up();

        $this->assertSame('UAS - Dasar Program Keahlian - X FARMASI A', $farmasiA->fresh()->nama);
        $this->assertSame('UAS - Dasar Program Keahlian - Kelas X FARMASI', $farmasi->fresh()->nama);
        $this->assertSame('UAS - Matematika - Kelas X', $semua->fresh()->nama);
        $this->assertSame('Ulangan harian - Matematika - X DKV + X SPA', $sebagian->fresh()->nama);
        $this->assertSame('Matematika Bu Rina', $ketikan->fresh()->nama);
        $this->assertSame('UAS - Matematika - Kelas X', $tanpaJenjang->fresh()->nama);
    }

    private function usulan(Mapel $mapel, array $kelas): string
    {
        $ids = array_map(fn (string $nama) => $this->x[$nama]->id, $kelas);

        return PaketUjian::namaUsulan('UAS', $mapel, $this->tahun->id, 10, $ids);
    }

    private function paket(Mapel $mapel, string $nama, array $kelas, string $status = 'draf', string $jenis = 'UAS', ?int $tingkat = 10): PaketUjian
    {
        $paket = $this->buatPaketDraf([
            'mapel_id' => $mapel->id, 'nama' => $nama, 'status' => $status, 'jenis_ujian' => $jenis, 'tingkat' => $tingkat,
        ]);
        $paket->kelas()->attach(array_map(fn (string $satu) => $this->x[$satu]->id, $kelas));

        return $paket;
    }
}
