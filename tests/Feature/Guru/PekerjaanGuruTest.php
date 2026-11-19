<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\Jawaban;
use App\Models\PeriodeSetoran;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Halaman utama guru adalah daftar pekerjaan, bukan dasbor statistik. Guru
// hanya memakai aplikasi ini beberapa kali setahun, jadi yang dia butuhkan
// adalah jawaban atas satu pertanyaan, sekarang harus apa.
class PekerjaanGuruTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    // Target soal ditulis operator per paket. Tagihan muncul untuk paket draf
    // yang soalnya belum mencapai target itu.
    public function test_tagihan_setoran_soal_muncul_beserta_tenggatnya(): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->addDays(8)->toDateString(),
        ]);

        $this->paketDrafBerisi(3, 40);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $kerja = collect($halaman->toArray()['props']['pekerjaan']);
                $setoran = $kerja->firstWhere('jenis', 'setoran');

                $this->assertNotNull($setoran);
                $this->assertSame('Matematika', $setoran['mapel']);
                $this->assertSame(3, $setoran['terkumpul']);
                $this->assertSame(40, $setoran['diminta']);
                $this->assertSame(8, $setoran['sisa_hari']);
            }
        );
    }

    // Periode setoran satu baris per jenis ujian. Dulu yang dibaca baris
    // pertama saja, jadi paket UAS memakai tenggat UTS.
    public function test_tenggat_tagihan_mengikuti_jenis_ujian_paketnya(): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => now()->addDays(2)->toDateString(),
        ]);
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->addDays(20)->toDateString(),
        ]);

        $this->paketDrafBerisi(3, 40);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $setoran = collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'setoran');

                $this->assertSame(20, $setoran['sisa_hari']);
            }
        );
    }

    public function test_tagihan_tanpa_periode_jenis_ujiannya_tidak_bertenggat(): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => now()->addDays(2)->toDateString(),
        ]);

        $this->paketDrafBerisi(3, 40);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $setoran = collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'setoran');

                $this->assertNull($setoran['sisa_hari']);
                $this->assertNull($setoran['tenggat']);
            }
        );
    }

    public function test_tagihan_hilang_begitu_soalnya_cukup(): void
    {
        $this->paketDrafBerisi(3, 2);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('pekerjaan', 0)
        );
    }

    private function paketDrafBerisi(int $jumlahSoal, int $target): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'UTS Matematika', 'jumlah_soal_ditulis' => $target]);

        foreach ($this->isiBankSoal($jumlahSoal, 'Aljabar') as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }
    }

    public function test_esai_yang_menunggu_koreksi_muncul_dengan_jumlahnya(): void
    {
        $esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 5,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $this->paket->soal()->attach($esai->id, ['urutan' => 9, 'bobot' => 5]);
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $esai->id,
            'teks' => 'Setengah kali alas kali tinggi.',
            'versi_lokal' => 1,
        ]);

        // Selama ruangnya masih berjalan esai belum boleh dinilai, jadi
        // beranda tidak menyuruh guru mulai mengoreksi.
        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $this->assertNull(
                collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'koreksi')
            )
        );

        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $koreksi = collect($halaman->toArray()['props']['pekerjaan'])
                    ->firstWhere('jenis', 'koreksi');

                $this->assertNotNull($koreksi);
                $this->assertSame(1, $koreksi['jumlah']);
                $this->assertSame('UAS Ganjil Matematika', $koreksi['paket']);
                // Langsung ke layar koreksi, bukan ke daftar Hasil.
                $this->assertSame('/guru/hasil/'.$this->paket->id.'/koreksi', $koreksi['alamat']);
            }
        );
    }

    public function test_paket_yang_dikembalikan_panitia_muncul_beserta_catatannya(): void
    {
        $this->paket->forceFill([
            'status' => 'draf',
            'dikunci_pada' => null,
            'catatan_panitia' => 'Soal nomor tiga kuncinya keliru.',
        ])->save();

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $ditolak = collect($halaman->toArray()['props']['pekerjaan'])
                    ->firstWhere('jenis', 'dikembalikan');

                $this->assertNotNull($ditolak);
                $this->assertSame('Soal nomor tiga kuncinya keliru.', $ditolak['catatan']);
            }
        );
    }

    // Guru tanpa paket dulu melihat "Tidak ada yang perlu dikerjakan" padahal
    // operator sudah menagih soal. Guru di sini sudah punya paket UAS dari
    // siapkanSesi, jadi tes menagih UTS.
    public function test_jenis_ujian_bertarget_tanpa_paket_menagih_buat_paket(): void
    {
        $this->periode('UTS', 30, 8);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $baru = collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'paket_baru');

                $this->assertNotNull($baru);
                $this->assertSame('Buat paket UTS', $baru['judul']);
                $this->assertSame(30, $baru['diminta']);
                $this->assertSame(8, $baru['sisa_hari']);
                $this->assertSame('/guru/paket/baru?jenis=UTS', $baru['alamat']);
            }
        );
    }

    // Tanpa target guru belum bisa membuat paket, jadi tidak ditagih.
    public function test_jenis_ujian_tanpa_target_tidak_menagih_buat_paket(): void
    {
        $this->periode('UTS', null, 8);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('pekerjaan', 0)
        );
    }

    // Satu paket jenis itu sudah cukup, apapun mapel dan statusnya. Paket UAS
    // dari siapkanSesi sudah terkunci.
    public function test_tagihan_buat_paket_hilang_begitu_ada_satu_paket_jenis_itu(): void
    {
        $this->periode('UTS', 20, 3);
        $this->periode('UAS', 30, 8);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $baru = collect($halaman->toArray()['props']['pekerjaan'])->where('jenis', 'paket_baru')->values();

                $this->assertCount(1, $baru);
                $this->assertSame('/guru/paket/baru?jenis=UTS', $baru[0]['alamat']);
            }
        );

        $this->buatPaketDraf(['jenis_ujian' => 'UTS', 'jumlah_soal_ditulis' => null]);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('pekerjaan', 0)
        );
    }

    public function test_tagihan_buat_paket_memakai_sebutan_sekolah(): void
    {
        $this->guru->sekolah->forceFill(['tampilan' => ['sebutan_uts' => 'PTS']])->save();
        $this->periode('UTS', 30, 8);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pekerjaan.0.judul', 'Buat paket PTS')
        );
    }

    private function periode(string $jenis, ?int $target, int $hari): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => $jenis,
            'tenggat' => now()->addDays($hari)->toDateString(),
            'jumlah_soal_ditulis' => $target,
        ]);
    }

    public function test_tanpa_pekerjaan_daftarnya_kosong(): void
    {
        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Guru/Beranda')->has('pekerjaan', 0)
        );
    }

    // Baris esai yang dikosongkan siswa baru dibuat saat daftar Hasil dibuka.
    // Dulu beranda tidak menghitungnya, 19 November 2026.
    public function test_esai_yang_dikosongkan_siswa_ikut_menunggu_koreksi(): void
    {
        $this->tambahEsai();
        $this->kumpulkanDanTutup();

        $this->assertSame(1, $this->pekerjaan()->firstWhere('jenis', 'koreksi')['jumlah']);
        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'rilis'));
    }

    public function test_nilai_siap_dirilis_sesudah_ujian_selesai_dan_hilang_sesudah_dirilis(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        // Ruangnya masih berjalan.
        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'rilis'));

        $this->sesi->forceFill(['status' => 'ditutup'])->save();
        $rilis = $this->pekerjaan()->firstWhere('jenis', 'rilis');

        $this->assertSame('Nilai UAS Ganjil Matematika siap dirilis', $rilis['judul']);
        $this->assertSame(1, $rilis['jumlah']);
        $this->assertSame('/guru/hasil', $rilis['alamat']);

        $this->peserta->forceFill(['dirilis' => true])->save();

        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'rilis'));
    }

    // Tagihan buku nilai baru muncul sesudah operator mengisi tanggal rapor,
    // pilihan pemilik produk 19 November 2026.
    public function test_buku_nilai_ditagih_sejak_tanggal_rapor_diisi(): void
    {
        $buku = $this->buatBuku();

        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'buku_nilai'));

        $this->tahun->forceFill(['tanggal_rapor_tengah' => now()->addDays(10)->toDateString()])->save();
        $tagihan = $this->pekerjaan()->firstWhere('jenis', 'buku_nilai');

        $this->assertSame('Kirim buku nilai Matematika XII DKV 1', $tagihan['judul']);
        $this->assertSame('tengah semester', $tagihan['rapor']);
        $this->assertSame(10, $tagihan['sisa_hari']);
        $this->assertSame('/guru/nilai/'.$buku->id, $tagihan['alamat']);

        $buku->forceFill(['dikirim_tengah_pada' => now()])->save();
        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'buku_nilai'));

        // Tanggal tengah sudah lewat, sekarang menagih rapor akhir.
        $this->tahun->forceFill([
            'tanggal_rapor_tengah' => now()->subDays(30)->toDateString(),
            'tanggal_rapor_akhir' => now()->addDays(20)->toDateString(),
        ])->save();
        $tagihan = $this->pekerjaan()->firstWhere('jenis', 'buku_nilai');

        $this->assertSame('akhir semester', $tagihan['rapor']);
        $this->assertSame(20, $tagihan['sisa_hari']);
    }

    public function test_rapor_wali_kelas_menyebut_mapel_dan_siswa_yang_belum(): void
    {
        $this->kelas->forceFill(['wali_kelas_id' => $this->guru->id])->save();
        $buku = $this->buatBuku();

        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'rapor'));

        $this->tahun->forceFill(['tanggal_rapor_akhir' => now()->addDays(5)->toDateString()])->save();
        $rapor = $this->pekerjaan()->firstWhere('jenis', 'rapor');

        $this->assertSame('Rapor akhir semester XII DKV 1', $rapor['judul']);
        $this->assertSame(1, $rapor['mapel_belum']);
        $this->assertSame(1, $rapor['siswa_belum']);
        $this->assertSame('/guru/rapor/'.$this->kelas->id, $rapor['alamat']);

        $buku->forceFill(['dikirim_akhir_pada' => now()])->save();
        DB::table('rapor_siswa')->insert([
            'kelas_id' => $this->kelas->id,
            'siswa_id' => $this->siswa->id,
            'jenis' => 'akhir',
        ]);

        $this->assertNull($this->pekerjaan()->firstWhere('jenis', 'rapor'));
    }

    // Kartu paket di atas daftar pekerjaan: paket milik guru yang belum
    // selesai, draf paling dulu, paling banyak enam.
    public function test_kartu_paket_hanya_milik_guru_dan_belum_selesai(): void
    {
        $draf = $this->buatPaketDraf(['nama' => 'UTS Matematika', 'jenis_ujian' => 'UTS', 'jumlah_soal_ditulis' => 30]);
        $this->buatPaketDraf(['nama' => 'Lama', 'status' => 'selesai']);
        $this->buatPaketDraf(['nama' => 'Milik guru lain', 'dibuat_oleh' => $this->buatAkun(Peran::Guru, 'rina')->id]);

        foreach (range(1, 6) as $nomor) {
            $this->buatPaketDraf(['nama' => 'Ulangan '.$nomor, 'jenis_ujian' => 'UH', 'status' => 'terkunci']);
        }

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) use ($draf) {
                $paket = $halaman->toArray()['props']['paket'];

                // Enam ulangan, satu draf, dan paket UAS dari siapkanSesi.
                $this->assertSame(8, $paket['jumlah']);
                $this->assertCount(6, $paket['daftar']);
                $this->assertSame($draf->id, $paket['daftar'][0]['id']);
                $this->assertSame(30, $paket['daftar'][0]['target']);
                $this->assertNotContains('Lama', array_column($paket['daftar'], 'nama'));
                $this->assertNotContains('Milik guru lain', array_column($paket['daftar'], 'nama'));
                // Ulangan harian terjadwal rumahnya halaman Jadwal.
                $this->assertStringEndsWith('/jadwal', $paket['daftar'][1]['alamat']);
            }
        );
    }

    private function pekerjaan(): Collection
    {
        $hasil = null;

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) use (&$hasil) {
                $hasil = collect($halaman->toArray()['props']['pekerjaan']);
            }
        );

        return $hasil;
    }

    private function tambahEsai(): void
    {
        $esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 10,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $this->paket->soal()->attach($esai->id, ['urutan' => 9, 'bobot' => 10]);
    }

    private function kumpulkanDanTutup(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();
    }

    private function buatBuku(): BukuNilai
    {
        return BukuNilai::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kelas_id' => $this->kelas->id,
            'mapel_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
        ]);
    }
}
