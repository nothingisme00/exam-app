<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Support\SasaranMapel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Satu kelas berisi beberapa jurusan, keputusan pemilik produk 13 November
// 2026. Mapel jurusan dan mapel agama hanya untuk siswa yang cocok, mapel umum
// untuk seluruh kelas.
class SasaranMapelTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->kelas->update(['nama' => 'X TLM/DKV/SPA', 'tingkat' => 10]);

        foreach ([['Ani', 'DKV', 'Islam'], ['Budi', 'DKV', 'Kristen'], ['Citra', 'TLM', 'Islam'], ['Dewi', null, null]] as [$nama, $jurusan, $agama]) {
            $this->siswa($nama, $jurusan, $agama);
        }
    }

    public function test_mapel_umum_untuk_seluruh_kelas(): void
    {
        $this->assertSame(['Ani', 'Budi', 'Citra', 'Dewi'], $this->nama($this->mapel));
    }

    public function test_mapel_jurusan_dan_agama_hanya_siswa_yang_cocok(): void
    {
        $desain = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV']);
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);

        $this->assertSame(['Ani', 'Budi'], $this->nama($desain));
        $this->assertSame(['Budi'], $this->nama($kristen));

        $budi = Pengguna::where('nama', 'Budi')->sole();
        $this->assertTrue(SasaranMapel::berlaku($kristen, $budi));
        $this->assertFalse(SasaranMapel::berlaku($kristen, Pengguna::where('nama', 'Ani')->sole()));
        $this->assertTrue(SasaranMapel::berlaku($this->mapel, $budi));
    }

    public function test_ringkasan_kelas_menghitung_jurusan_dan_agama(): void
    {
        $ringkas = SasaranMapel::ringkasKelas([$this->kelas->id])[$this->kelas->id];

        $this->assertSame(4, $ringkas['jumlah']);
        $this->assertSame(['DKV' => 2, 'TLM' => 1], $ringkas['jurusan']);
        $this->assertSame(['Islam' => 2, 'Kristen' => 1], $ringkas['agama']);
    }

    // Dipakai perkiraan kertas yang dihemat di Setoran soal dan beranda
    // operator. Paket agama hanya menghitung siswa beragama itu.
    public function test_jumlah_siswa_tiap_paket_mengikuti_sasaran_mapel(): void
    {
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);
        $umum = $this->buatPaketDraf();
        $agama = $this->buatPaketDraf(['mapel_id' => $kristen->id, 'nama' => 'UAS Agama Kristen']);
        $kosong = $this->buatPaketDraf(['nama' => 'Tanpa kelas']);
        $umum->kelas()->attach($this->kelas->id);
        $agama->kelas()->attach($this->kelas->id);

        $siswa = SasaranMapel::jumlahSiswaPaket(PaketUjian::with(['mapel', 'kelas:kelas.id'])->get());

        $this->assertSame([$umum->id => 4, $agama->id => 1, $kosong->id => 0], $siswa);
    }

    public function test_ejaan_agama_dirapikan(): void
    {
        $this->assertSame('Buddha', SasaranMapel::agama('budha'));
        $this->assertSame('Khonghucu', SasaranMapel::agama('Konghucu'));
        $this->assertSame('Katolik', SasaranMapel::agama(' KATOLIK '));
        $this->assertNull(SasaranMapel::agama('Kepercayaan'));
    }

    private function nama(Mapel $mapel): array
    {
        return SasaranMapel::saring($this->kelas->siswa(), $mapel)->orderBy('nama')->pluck('nama')->all();
    }

    private function siswa(string $nama, ?string $jurusan, ?string $agama): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, mb_strtolower($nama).'1');
        $siswa->update(['nama' => $nama, 'jurusan' => $jurusan, 'agama' => $agama]);
        $this->kelas->siswa()->attach($siswa->id);
    }
}
