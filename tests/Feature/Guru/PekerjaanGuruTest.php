<?php

namespace Tests\Feature\Guru;

use App\Models\Jawaban;
use App\Models\PeriodeSetoran;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_tanpa_pekerjaan_daftarnya_kosong(): void
    {
        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Guru/Beranda')->has('pekerjaan', 0)
        );
    }

    // Guru yang baru pertama kali masuk belum punya paket. Begitu operator
    // menetapkan target soal suatu jenis ujian, Berandanya menagih paket itu.
    public function test_guru_tanpa_paket_ditagih_membuat_paket(): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => now()->addDays(12)->toDateString(),
            'jumlah_soal_ditulis' => 30,
        ]);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) {
                $buat = collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'buat_paket');

                $this->assertNotNull($buat);
                $this->assertSame('Paket soal UTS belum dibuat', $buat['judul']);
                $this->assertSame(30, $buat['diminta']);
                $this->assertSame(12, $buat['sisa_hari']);
                $this->assertSame('/guru/paket/baru', $buat['alamat']);
            }
        );
    }

    // Paket UAS sudah ada dari setUp, jadi ketentuan UAS tidak menagih lagi.
    public function test_tagihan_buat_paket_hilang_kalau_paket_jenis_itu_sudah_ada(): void
    {
        $this->assertSame('UAS', $this->paket->fresh()->jenis_ujian);

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->addDays(5)->toDateString(),
            'jumlah_soal_ditulis' => 20,
        ]);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $this->assertNull(
                collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'buat_paket')
            )
        );
    }

    // Tanpa target soal guru memang belum bisa membuat paket, jadi tidak ditagih.
    public function test_ketentuan_tanpa_target_soal_tidak_menagih_paket(): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('pekerjaan', 0)
        );
    }
}
