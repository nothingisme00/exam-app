<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;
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
        $this->tetapkanKetentuan('UAS', 40, 35, 90);

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian())
            ->assertRedirect();

        $paket = PaketUjian::sole();

        $this->assertSame($this->guru->id, $paket->dibuat_oleh);
        $this->assertSame('draf', $paket->status);
        $this->assertSame(12, $paket->tingkat);
        $this->assertEqualsCanonicalizing([$this->kelas->id, $this->kelasLain->id], $paket->kelas->pluck('id')->all());
    }

    // Keputusan pemilik produk 10 Oktober 2026: guru wajib tahu berapa soal
    // yang ditulis dan berapa yang jadi pengacak sebelum mulai, jadi paket
    // belum bisa dibuat selama operator belum menetapkan target soalnya.
    public function test_paket_ditolak_selama_target_soal_belum_ditetapkan(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian())
            ->assertSessionHasErrors('jenis_ujian');

        // Ketentuan jenis ujian lain tidak ikut terbawa.
        $this->tetapkanKetentuan('UTS', 20, 15, 60);
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian())
            ->assertSessionHasErrors('jenis_ujian');

        // Ketentuan tanpa target soal, misalnya hanya tenggat dan durasi.
        $this->tetapkanKetentuan('UAS', null, null, 90);
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian())
            ->assertSessionHasErrors('jenis_ujian');

        $this->assertSame(0, PaketUjian::count());
    }

    // Dikerjakan siswa yang kosong berarti semua soal dikerjakan, jadi guru
    // tetap tahu jumlahnya dan pengacaknya nol.
    public function test_target_tanpa_jumlah_dikerjakan_sudah_cukup(): void
    {
        $this->tetapkanKetentuan('UAS', 30, null, null);

        $this->actingAs($this->guru)->post('/guru/paket', $this->isian())->assertRedirect();

        $paket = PaketUjian::sole();

        $this->assertSame(30, $paket->jumlah_soal_ditulis);
        $this->assertNull($paket->jumlah_soal_dikerjakan);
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

    // Keputusan pemilik produk 13 Oktober 2026: mapel jurusan hanya untuk
    // kelas jurusannya. Layar sudah menyaring kelasnya, ini penjaga
    // terakhir di server.
    public function test_mapel_jurusan_hanya_untuk_kelas_jurusannya(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 90);
        $this->kelas->update(['jurusan' => 'DKV']);
        $this->kelasLain->update(['jurusan' => 'TKJ']);
        $kelasTanpaJurusan = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'XII 3', 'tingkat' => 12,
        ]);
        $desain = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV']);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('mapel.0.jurusan', 'DKV')
                ->where('jenjang.0.kelas.0.jurusan', null)
                ->where('jenjang.0.kelas.1.jurusan', 'DKV')
        );

        foreach ([[$this->kelas->id, $this->kelasLain->id], [$kelasTanpaJurusan->id]] as $kelasIds) {
            $this->actingAs($this->guru)
                ->post('/guru/paket', $this->isian(['mapel_id' => $desain->id, 'kelas_ids' => $kelasIds]))
                ->assertSessionHasErrors('kelas_ids');
        }
        $this->assertSame(0, PaketUjian::count());

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['mapel_id' => $desain->id, 'kelas_ids' => [$this->kelas->id]]))
            ->assertSessionHasNoErrors();

        // Mapel umum tetap boleh untuk kelas jurusan manapun.
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['kelas_ids' => [$this->kelasLain->id, $kelasTanpaJurusan->id]]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, PaketUjian::count());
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

    // Operator menetapkan ketentuan sekali per jenis ujian di awal tahun,
    // lalu tiap paket baru lahir membawa ketiga angkanya. Tanpa ini guru
    // menulis soal tanpa tahu berapa yang diminta.
    public function test_paket_baru_mewarisi_ketentuan_jenis_ujiannya(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 90);

        $this->actingAs($this->guru)->post('/guru/paket', $this->isian())->assertRedirect();

        $paket = PaketUjian::sole();

        $this->assertSame(40, $paket->jumlah_soal_ditulis);
        $this->assertSame(35, $paket->jumlah_soal_dikerjakan);
        $this->assertSame(90, $paket->durasi_menit);
    }

    // Ketentuannya milik tahun ajaran, jadi angka tahun lalu tidak ikut
    // terbawa ke tahun berikutnya.
    public function test_ketentuan_tahun_ajaran_lain_tidak_ikut_terbawa(): void
    {
        $lalu = TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => '2025/2026',
            'semester' => 2,
            'aktif' => false,
        ]);

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $lalu->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => '2025-12-01',
            'jumlah_soal_ditulis' => 40,
        ]);

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian())
            ->assertSessionHasErrors('jenis_ujian');

        $this->assertSame(0, PaketUjian::count());
    }

    public function test_layar_paket_baru_menyebutkan_ketentuan_dari_operator(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 90);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ketentuan', 1)
                ->where('ketentuan.0.jenis_ujian', 'UAS')
                ->where('ketentuan.0.jumlah_soal_ditulis', 40)
                ->where('ketentuan.0.jumlah_soal_dikerjakan', 35)
                ->where('ketentuan.0.durasi_menit', 90)
        );
    }

    private function tetapkanKetentuan(string $jenisUjian, ?int $ditulis, ?int $dikerjakan, ?int $durasi): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => $jenisUjian,
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => $ditulis,
            'jumlah_soal_dikerjakan' => $dikerjakan,
            'durasi_menit' => $durasi,
        ]);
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
