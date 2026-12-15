<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\SoalDalamPaket;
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

    // Kartu Buat paket di beranda guru membawa jenis ujian yang ditagih.
    public function test_jenis_ujian_dari_alamat_jadi_pilihan_awal(): void
    {
        foreach (['UTS' => 'UTS', 'UH' => null, 'TKA' => null] as $jenis => $harapan) {
            $this->actingAs($this->guru)->get('/guru/paket/baru?jenis='.$jenis)->assertInertia(
                fn (AssertableInertia $halaman) => $halaman->where('jenisAwal', $harapan)
            );
        }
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
    // jurusannya. Sejak 13 November 2026 jurusan dibaca dari siswanya, karena
    // satu kelas boleh berisi beberapa jurusan. Kelas yang dipilih wajib punya
    // siswa yang cocok. Layar sudah menyaring kelasnya, ini penjaga terakhir.
    public function test_mapel_jurusan_hanya_untuk_kelas_yang_punya_siswa_jurusannya(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 90);
        $this->siswaDi($this->kelas, 'ani1', 'DKV', 'Islam');
        $this->siswaDi($this->kelas, 'budi1', 'TKJ', 'Islam');
        $this->siswaDi($this->kelasLain, 'citra1', 'TKJ', 'Islam');
        $kelasTanpaJurusan = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'XII 3', 'tingkat' => 12,
        ]);
        $desain = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV']);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('mapel.0.jurusan', 'DKV')
                ->where('jenjang.0.kelas.0.ringkas.jumlah', 0)
                ->where('jenjang.0.kelas.1.ringkas.jurusan', ['DKV' => 1, 'TKJ' => 1])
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

    // Mapel agama ditandai operator, keputusan pemilik produk 13 November
    // 2026. Agama Kristen hanya untuk kelas yang punya siswa Kristen.
    public function test_mapel_agama_hanya_untuk_kelas_yang_punya_siswa_agamanya(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 90);
        $this->siswaDi($this->kelas, 'siti1', null, 'Kristen');
        $this->siswaDi($this->kelasLain, 'ani1', null, 'Islam');
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('mapel.0.agama', 'Kristen')
        );

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['mapel_id' => $kristen->id, 'kelas_ids' => [$this->kelas->id, $this->kelasLain->id]]))
            ->assertSessionHasErrors(['kelas_ids' => 'XII DKV 2 tidak punya siswa Kristen.']);

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['mapel_id' => $kristen->id, 'kelas_ids' => [$this->kelas->id]]))
            ->assertSessionHasNoErrors();
    }

    // Mapel berjenjang, keputusan pemilik produk 15 Desember 2026. Layar
    // menyembunyikannya, dan ini penjaga terakhirnya.
    public function test_mapel_hanya_untuk_jenjangnya(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 90);
        $sejarah = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'SEJ', 'nama' => 'Sejarah', 'tingkat' => [10, 11]]);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('mapel.0.tingkat', null)
                ->where('mapel.1.tingkat', [10, 11])
        );

        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['mapel_id' => $sejarah->id]))
            ->assertSessionHasErrors(['kelas_ids' => 'Sejarah hanya untuk Kelas X, XI.']);

        $paket = $this->buatPaketDraf();
        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'A', 'mapel_id' => $sejarah->id, 'kelas_ids' => [$this->kelas->id]])
            ->assertSessionHasErrors('kelas_ids');

        $sejarah->update(['tingkat' => [12]]);
        $this->actingAs($this->guru)
            ->post('/guru/paket', $this->isian(['mapel_id' => $sejarah->id]))
            ->assertSessionHasNoErrors();
    }

    private function siswaDi(Kelas $kelas, string $username, ?string $jurusan, ?string $agama): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, $username);
        $siswa->update(['jurusan' => $jurusan, 'agama' => $agama]);
        $kelas->siswa()->attach($siswa->id);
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

    // Batang soal dan tombol status Dikembalikan di daftar paket guru,
    // 19 November 2026.
    public function test_daftar_paket_guru_membawa_target_dan_tanda_dikembalikan(): void
    {
        $this->buatPaketDraf(['jumlah_soal_ditulis' => 30, 'catatan_panitia' => 'Kunci nomor 3 keliru.', 'dikembalikan_pada' => now()]);

        $this->actingAs($this->guru)->get('/guru/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('daftar.0.target', 30)
                ->where('daftar.0.dikembalikan', true)
                ->missing('daftar.0.catatan_panitia')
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

    public function test_paket_baru_memakai_durasi_jenjangnya(): void
    {
        $this->tetapkanKetentuan('UAS', 40, 35, 45);
        PeriodeSetoran::where('jenis_ujian', 'UAS')->update(['durasi_per_tingkat' => json_encode(['12' => 30])]);

        $this->actingAs($this->guru)->post('/guru/paket', $this->isian())->assertRedirect();

        $this->assertSame(30, PaketUjian::sole()->durasi_menit);

        $this->actingAs($this->guru)->get('/guru/paket/baru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('ketentuan.0.durasi_per_tingkat', ['12' => 30])
        );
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

    // Keputusan pemilik produk 13 November 2026: kelas tujuan terlihat di
    // halaman paket beserta jumlah siswa yang ikut, dan bisa diubah selama
    // paket masih draf.
    public function test_halaman_paket_menyebut_kelas_tujuan_dan_jumlah_siswa_cocok(): void
    {
        $this->siswaDi($this->kelas, 'siti1', null, 'Kristen');
        $this->siswaDi($this->kelas, 'ani1', null, 'Islam');
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);
        $paket = $this->buatPaketDraf(['mapel_id' => $kristen->id]);
        $paket->kelas()->attach($this->kelas->id);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('untuk.kelas', 'XII DKV 1')
                ->where('untuk.kelas_ids', [$this->kelas->id])
                ->where('untuk.tingkat', 12)
                ->where('untuk.siswa', 1)
                ->where('untuk.mapel.agama', 'Kristen')
                ->missing('pilihanKelas')
        );

        $pilihan = $this->pilihanKelas($paket);
        $this->assertSame('Kelas XII', $pilihan[0]['nama']);
        $this->assertCount(2, $pilihan[0]['kelas']);
    }

    public function test_guru_mengubah_kelas_tujuan_dan_jenjang_paket_draf(): void
    {
        $kelasX = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10,
        ]);
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach([$this->kelas->id, $this->kelasLain->id]);

        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'UAS - Matematika - Kelas X', 'kelas_ids' => [$kelasX->id]])
            ->assertSessionHasNoErrors();

        $paket->refresh();
        $this->assertSame(10, $paket->tingkat);
        $this->assertSame('UAS - Matematika - Kelas X', $paket->nama);
        $this->assertSame([$kelasX->id], $paket->kelas()->pluck('kelas.id')->all());
    }

    public function test_ubah_kelas_tujuan_memakai_aturan_yang_sama_dengan_buat_paket(): void
    {
        $kelasX = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10,
        ]);
        $this->siswaDi($this->kelas, 'siti1', null, 'Kristen');
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);
        $paket = $this->buatPaketDraf(['mapel_id' => $kristen->id]);
        $paket->kelas()->attach($this->kelas->id);
        $alamat = '/guru/paket/'.$paket->id;

        $this->actingAs($this->guru)->put($alamat, ['nama' => 'A', 'kelas_ids' => [$this->kelas->id, $kelasX->id]])
            ->assertSessionHasErrors('kelas_ids');
        $this->actingAs($this->guru)->put($alamat, ['nama' => 'A', 'kelas_ids' => [$this->kelasLain->id]])
            ->assertSessionHasErrors(['kelas_ids' => 'XII DKV 2 tidak punya siswa Kristen.']);
        $this->actingAs($this->guru)->put($alamat, ['nama' => 'A', 'kelas_ids' => []])
            ->assertSessionHasErrors('kelas_ids');

        $this->assertSame([$this->kelas->id], $paket->kelas()->pluck('kelas.id')->all());
    }

    public function test_kelas_tujuan_paket_yang_sudah_diajukan_tidak_bisa_diubah(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);
        $paket->kelas()->attach($this->kelas->id);

        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'Baru', 'kelas_ids' => [$this->kelasLain->id]])
            ->assertSessionHas('pesan');

        $this->assertSame('UAS Ganjil Matematika', $paket->refresh()->nama);
        $this->assertSame([$this->kelas->id], $paket->kelas()->pluck('kelas.id')->all());

        $lain = $this->buatAkun(Peran::Guru, 'sari');
        $this->actingAs($lain)->put('/guru/paket/'.$paket->id, ['nama' => 'Baru', 'kelas_ids' => [$this->kelas->id]])
            ->assertNotFound();

        $bin = $this->mapelLain();
        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'Baru', 'mapel_id' => $bin->id, 'kelas_ids' => [$this->kelas->id]])
            ->assertSessionHas('pesan');
        $this->assertSame($this->mapel->id, $paket->refresh()->mapel_id);
    }

    // Mapel paket draf bisa diganti, keputusan pemilik produk 21 November
    // 2026. Soalnya ikut pindah mapel, supaya mapel yang salah dipilih bisa
    // dihapus operator dan bank soal mapel baru membacanya.
    public function test_guru_mengubah_mapel_paket_draf(): void
    {
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach($this->kelas->id);
        $soal = SoalDalamPaket::tulis($paket, $this->guru, $this->isianPilihanGanda());
        $bin = $this->mapelLain();

        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'UAS - Bahasa Indonesia - Kelas XII', 'mapel_id' => $bin->id, 'kelas_ids' => [$this->kelas->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', 'Mapel dan kelas tujuan tersimpan.');

        $paket->refresh();
        $this->assertSame($bin->id, $paket->mapel_id);
        $this->assertSame('UAS - Bahasa Indonesia - Kelas XII', $paket->nama);
        $this->assertSame($bin->id, $soal->fresh()->mapel_id);
        $this->assertFalse($this->mapel->soal()->exists());
    }

    public function test_mapel_baru_memeriksa_kelas_tujuan(): void
    {
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach($this->kelas->id);
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);

        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'A', 'mapel_id' => $kristen->id, 'kelas_ids' => [$this->kelas->id]])
            ->assertSessionHasErrors(['kelas_ids' => 'XII DKV 1 tidak punya siswa Kristen.']);

        $this->assertSame($this->mapel->id, $paket->refresh()->mapel_id);
    }

    public function test_mapel_sekolah_lain_ditolak_saat_mengubah_paket(): void
    {
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach($this->kelas->id);
        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $mapelLain = Mapel::create(['sekolah_id' => $lain->id, 'kode' => 'MTK', 'nama' => 'Matematika']);

        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'A', 'mapel_id' => $mapelLain->id, 'kelas_ids' => [$this->kelas->id]])
            ->assertSessionHasErrors('mapel_id');

        $this->assertSame($this->mapel->id, $paket->refresh()->mapel_id);
    }

    // Satu baris soal di dua paket hanya ada di data dari sebelum 29 September
    // 2026. Baris itu tidak bisa bermapel dua, jadi mapelnya tidak diganti.
    public function test_mapel_paket_dengan_soal_bersama_tidak_bisa_diganti(): void
    {
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach($this->kelas->id);
        $soal = SoalDalamPaket::tulis($paket, $this->guru, $this->isianPilihanGanda());
        $this->buatPaketDraf()->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->guru)
            ->put('/guru/paket/'.$paket->id, ['nama' => 'A', 'mapel_id' => $this->mapelLain()->id, 'kelas_ids' => [$this->kelas->id]])
            ->assertSessionHasErrors('mapel_id');

        $this->assertSame($this->mapel->id, $paket->refresh()->mapel_id);
        $this->assertSame($this->mapel->id, $soal->fresh()->mapel_id);
    }

    public function test_daftar_mapel_untuk_kartu_ubah_diambil_saat_diketuk(): void
    {
        $paket = $this->buatPaketDraf();
        $paket->kelas()->attach($this->kelas->id);
        $this->mapelLain();

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->missing('pilihanMapel')
                ->where('untuk.mapel.id', $this->mapel->id)
                ->where('untuk.mapel.nama', 'Matematika')
        );

        $mapel = $this->propSebagian($paket, 'pilihanMapel');
        $this->assertSame(['Bahasa Indonesia', 'Matematika'], array_column($mapel, 'nama'));
    }

    // ReloadRequest bawaan Inertia tidak mengirim tajuk X-Inertia, jadi
    // tajuknya ditulis sendiri, sama dengan DaftarGuruTest.
    private function pilihanKelas(PaketUjian $paket): array
    {
        return $this->propSebagian($paket, 'pilihanKelas');
    }

    private function propSebagian(PaketUjian $paket, string $nama): array
    {
        $alamat = '/guru/paket/'.$paket->id;
        $versi = $this->actingAs($this->guru)->get($alamat)->viewData('page')['version'];

        $props = $this->actingAs($this->guru)->get($alamat, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $versi,
            'X-Inertia-Partial-Component' => 'Guru/PerakitanPaket',
            'X-Inertia-Partial-Data' => $nama,
        ])->assertOk()->json('props');

        // Kalau tidak dijaga, prop yang belum ada pun terbaca null.
        $this->assertArrayHasKey($nama, $props);

        return $props[$nama];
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
