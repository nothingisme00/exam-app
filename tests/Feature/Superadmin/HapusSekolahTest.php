<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\Jawaban;
use App\Models\JejakSuperadmin;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Support\NilaiRapor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Sekolah yang berhenti berlangganan dihapus manual oleh superadmin, tanpa
// tenggang otomatis, keputusan pemilik produk 4 Oktober 2026. Mengarsipkan
// tetap tidak menghapus apapun dan tetap bisa dibatalkan.
//
// Ini satu satunya tuas yang membebaskan disk dalam jumlah besar, dan juga
// satu satunya yang tidak bisa dibatalkan, jadi urutan hapusnya diuji sampai
// tidak ada baris sisa.
class HapusSekolahTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $pemilik;

    private Sekolah $sekolah;

    protected function setUp(): void
    {
        parent::setUp();

        // Satu sekolah lengkap yang sudah pernah menggelar ujian, karena
        // justru itu keadaan yang ditolak database kalau urutannya salah.
        $this->siapkanSesi(3);
        $this->sekolah = $this->guru->sekolah;

        $this->peserta->jawaban()->create([
            'soal_id' => $this->soalPaket[0]->id,
            'pilihan_ids' => [$this->soalPaket[0]->pilihan()->firstOrFail()->id],
            'versi_lokal' => 1,
        ]);

        $this->pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_sekolah_aktif_tidak_bisa_dihapus(): void
    {
        $this->hapus()->assertSessionHas('pesan');

        $this->assertNotNull(Sekolah::find($this->sekolah->id));
    }

    // Keadaan yang dulu ditolak database, karena peserta_ujian.siswa_id
    // memakai RESTRICT dan memblokir kaskade penghapusan pengguna.
    public function test_sekolah_arsip_yang_sudah_pernah_ujian_benar_benar_terhapus(): void
    {
        $this->arsipkan();

        $this->hapus()->assertSessionHas('berhasil');

        $this->assertNull(Sekolah::find($this->sekolah->id));
    }

    public function test_tidak_ada_baris_sisa(): void
    {
        $this->arsipkan();
        $this->hapus()->assertSessionHas('berhasil');

        $this->assertSame(0, Jawaban::count(), 'jawaban');
        $this->assertSame(0, PesertaUjian::count(), 'peserta_ujian');
        $this->assertSame(0, SesiUjian::count(), 'sesi_ujian');
        $this->assertSame(0, PaketUjian::count(), 'paket_ujian');
        $this->assertSame(0, Soal::count(), 'soal');
        $this->assertSame(0, Pengguna::where('sekolah_id', $this->sekolah->id)->count(), 'pengguna');
    }

    // buku_nilai.mapel_id sengaja NO ACTION, bukan RESTRICT, jadi ikut terhapus
    // lewat rantai CASCADE dari sekolah tanpa langkah tambahan di HapusSekolah.
    public function test_buku_nilai_dan_rapor_ikut_terhapus(): void
    {
        $buku = BukuNilai::create([
            'sekolah_id' => $this->sekolah->id, 'kelas_id' => $this->kelas->id,
            'mapel_id' => $this->mapel->id, 'guru_id' => $this->guru->id,
        ]);
        $kolom = $buku->kolom()->create(['nama' => 'Harian 1', 'urutan' => 1]);
        DB::table('nilai_harian')->insert(['kolom_id' => $kolom->id, 'siswa_id' => $this->siswa->id, 'nilai' => 80]);
        NilaiRapor::kirim($buku, 'akhir');
        DB::table('rapor_siswa')->insert(['kelas_id' => $this->kelas->id, 'siswa_id' => $this->siswa->id, 'jenis' => 'akhir']);

        $this->arsipkan();
        $this->hapus()->assertSessionHas('berhasil');

        foreach (['buku_nilai', 'kolom_nilai', 'nilai_harian', 'nilai_rapor', 'rapor_siswa'] as $tabel) {
            $this->assertSame(0, DB::table($tabel)->count(), $tabel);
        }
    }

    // Jaring yang paling penting. Satu sekolah terhapus tidak boleh menyentuh
    // sekolah lain, dan urutan hapus yang terlalu longgar gampang melebar.
    public function test_sekolah_lain_tidak_tersentuh(): void
    {
        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $operatorLain = Pengguna::create([
            'sekolah_id' => $lain->id,
            'peran' => Peran::Operator,
            'nama' => 'Operator Tetangga',
            'identitas' => 'tetangga',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->arsipkan();
        $this->hapus()->assertSessionHas('berhasil');

        $this->assertNotNull(Sekolah::find($lain->id));
        $this->assertNotNull(Pengguna::find($operatorLain->id));
    }

    // Nama sekolahnya disalin ke jejak, jadi jejaknya tetap terbaca sesudah
    // sekolahnya hilang. FK-nya SET NULL, bukan CASCADE.
    public function test_tercatat_di_jejak_superadmin_dan_jejaknya_tetap_ada(): void
    {
        $this->arsipkan();
        $this->hapus()->assertSessionHas('berhasil');

        $jejak = JejakSuperadmin::where('aksi', 'hapus_sekolah')->sole();

        $this->assertSame('SMK Uji', $jejak->nama_sekolah);
        $this->assertNull($jejak->sekolah_id);
    }

    // Operatornya dari sekolah lain yang masih aktif, supaya yang menolak
    // benar benar pemeriksaan peran dan bukan pintu masuk.
    public function test_operator_tidak_bisa_menghapus_sekolah(): void
    {
        $this->arsipkan();

        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $operator = Pengguna::create([
            'sekolah_id' => $lain->id,
            'peran' => Peran::Operator,
            'nama' => 'Operator Tetangga',
            'identitas' => 'tetangga',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($operator)
            ->delete('/superadmin/sekolah/'.$this->sekolah->id)
            ->assertRedirect('/operator');

        $this->assertNotNull(Sekolah::find($this->sekolah->id));
    }

    private function arsipkan(): void
    {
        $this->sekolah->forceFill(['diarsipkan_pada' => now(), 'aktif' => false])->save();
    }

    private function hapus()
    {
        return $this->actingAs($this->pemilik)
            ->from('/superadmin/sekolah/'.$this->sekolah->id)
            ->delete('/superadmin/sekolah/'.$this->sekolah->id);
    }
}
