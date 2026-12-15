<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\Soal;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Salin paket ke jenjang lain, keputusan pemilik produk 17 November 2026.
// Tiap jenjang yang dicentang jadi satu paket draf berisi salinan soalnya.
class SalinPaketTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $asal;

    private Kelas $kelasX;

    private Kelas $kelasXi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        $this->kelasX = $this->kelasBaru('X TKJ 1', 10);
        $this->kelasXi = $this->kelasBaru('XI TKJ 1', 11);

        $this->asal = $this->buatPaketDraf();
        $this->asal->kelas()->attach($this->kelas->id);

        $cerita = $this->asal->stimulus()->create(['teks' => 'Bacalah tabel berikut.', 'gambar' => 'tabel.webp']);
        SoalDalamPaket::tulis($this->asal, $this->guru, ['jenis' => 'pg', 'teks' => 'Soal satu', 'pilihan' => ['A1', 'B1', 'C1'], 'kunci' => 2, 'tetap' => [0]], 'satu.webp');
        SoalDalamPaket::tulis($this->asal, $this->guru, ['jenis' => 'pg', 'teks' => 'Cerita satu', 'pilihan' => ['A2', 'B2'], 'kunci' => 0, 'stimulus_id' => $cerita->id]);
        SoalDalamPaket::tulis($this->asal, $this->guru, ['jenis' => 'pg', 'teks' => 'Cerita dua', 'pilihan' => ['A3', 'B3'], 'kunci' => 1, 'stimulus_id' => $cerita->id]);
        SoalDalamPaket::tulis($this->asal, $this->guru, ['jenis' => 'esai', 'teks' => 'Jelaskan']);

        $this->asal->soal()->updateExistingPivot(Soal::where('teks', 'Jelaskan')->value('id'), ['tetap' => true]);
        $this->ketentuan('UAS', 30);
    }

    public function test_dua_jenjang_sekaligus_jadi_dua_paket_berisi_salinan_soal(): void
    {
        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id, $this->kelasXi->id]])
            ->assertRedirect('/guru/paket');

        $baru = PaketUjian::whereKeyNot($this->asal->id)->orderBy('tingkat')->get();

        $this->assertSame(['UAS - Matematika - Kelas X', 'UAS - Matematika - Kelas XI'], $baru->pluck('nama')->all());
        $this->assertSame([10, 11], $baru->pluck('tingkat')->all());
        $this->assertSame([[$this->kelasX->id], [$this->kelasXi->id]], $baru->map(fn ($satu) => $satu->kelas->pluck('id')->all())->all());

        foreach ($baru as $satu) {
            $this->assertSame('draf', $satu->status);
            $this->assertSame(30, $satu->jumlah_soal_ditulis);

            $soal = $satu->soal()->with('pilihan')->orderBy('pivot_urutan')->get();

            $this->assertSame(['Soal satu', 'Cerita satu', 'Cerita dua', 'Jelaskan'], $soal->pluck('teks')->all());
            $this->assertEmpty(array_intersect($soal->pluck('id')->all(), $this->asal->soal()->pluck('soal.id')->all()));
            $this->assertSame('satu.webp', $soal[0]->gambar);
            $this->assertSame('C1', $soal[0]->pilihan->firstWhere('benar', true)->teks);
            $this->assertTrue($soal[0]->pilihan->firstWhere('urutan', 0)->tetap);
            $this->assertSame([false, false, false, true], $soal->map(fn ($satu) => (bool) $satu->pivot->tetap)->all());

            // Satu cerita disalin sekali, dan kedua soalnya menunjuk ke sana.
            $this->assertSame(1, $satu->stimulus()->count());
            $this->assertSame('tabel.webp', $satu->stimulus()->value('gambar'));
            $this->assertSame($soal[1]->stimulus_id, $soal[2]->stimulus_id);
        }

        $this->assertSame(4, $this->asal->soal()->count());
    }

    public function test_jenjang_di_luar_mapelnya_tidak_bisa_jadi_tujuan(): void
    {
        $this->mapel->update(['tingkat' => [10, 12]]);

        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id, $this->kelasXi->id]])
            ->assertSessionHasErrors(['kelas_ids' => 'Matematika hanya untuk Kelas X, XII.']);

        $this->assertSame(1, PaketUjian::count());
    }

    public function test_salinan_memakai_durasi_jenjang_tujuannya(): void
    {
        PeriodeSetoran::where('jenis_ujian', 'UAS')->update([
            'durasi_menit' => 45,
            'durasi_per_tingkat' => json_encode(['11' => 30]),
        ]);

        $this->actingAs($this->guru)->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id, $this->kelasXi->id]]);

        $this->assertSame([10 => 45, 11 => 30], PaketUjian::whereKeyNot($this->asal->id)->pluck('durasi_menit', 'tingkat')->all());
    }

    public function test_satu_jenjang_langsung_ke_paket_barunya(): void
    {
        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertRedirect('/guru/paket/'.PaketUjian::where('tingkat', 10)->value('id'));
    }

    public function test_halaman_paket_menawarkan_jenjang_lain_saja(): void
    {
        // ReloadRequest bawaan Inertia tidak mengirim tajuk X-Inertia, jadi
        // tajuknya ditulis sendiri seperti di BankSoalTest.
        $alamat = '/guru/paket/'.$this->asal->id;
        $versi = $this->actingAs($this->guru)->get($alamat)->viewData('page')['version'];

        $this->actingAs($this->guru)
            ->get($alamat, [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $versi,
                'X-Inertia-Partial-Component' => 'Guru/PerakitanPaket',
                'X-Inertia-Partial-Data' => 'pilihanSalin',
            ])
            ->assertOk()
            ->assertJsonPath('props.pilihanSalin.0.nama', 'Kelas X')
            ->assertJsonPath('props.pilihanSalin.1.nama', 'Kelas XI')
            ->assertJsonCount(2, 'props.pilihanSalin');
    }

    public function test_paket_yang_disegel_tidak_bisa_disalin(): void
    {
        $this->asal->update(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertSessionHas('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');

        $this->assertSame(1, PaketUjian::count());
        $this->assertSame(1, LogAudit::where('aksi', 'lihat_paket_terkunci')->count());
    }

    public function test_paket_yang_diajukan_boleh_disalin(): void
    {
        $this->asal->update(['status' => 'diajukan']);

        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(4, PaketUjian::where('tingkat', 10)->sole()->soal()->count());
    }

    public function test_paket_guru_lain_tidak_bisa_disalin(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'rina');

        $this->actingAs($lain)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertNotFound();
    }

    public function test_jenjang_paket_asal_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id, $this->kelas->id]])
            ->assertSessionHasErrors(['kelas_ids' => 'Pilih jenjang selain Kelas XII.']);

        $this->assertSame(1, PaketUjian::count());
    }

    public function test_mapel_agama_ke_kelas_tanpa_siswa_cocok_ditolak(): void
    {
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);
        $this->asal->update(['mapel_id' => $kristen->id]);

        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertSessionHasErrors(['kelas_ids' => 'X TKJ 1 tidak punya siswa Kristen.']);
    }

    public function test_tanpa_target_soal_ditolak_kecuali_ulangan_harian(): void
    {
        PeriodeSetoran::query()->delete();

        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertSessionHasErrors('jenis_ujian');
        $this->assertSame(1, PaketUjian::count());

        $this->asal->update(['jenis_ujian' => 'UH']);

        $this->actingAs($this->guru)
            ->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame('Ulangan harian - Matematika - Kelas X', PaketUjian::where('tingkat', 10)->value('nama'));
    }

    // Nama salinan menyebut tujuan kelasnya, keputusan pemilik produk 28
    // November 2026, lewat PaketUjian::namaUsulan yang sama dengan layar.
    public function test_salinan_untuk_sebagian_kelas_menyebut_kelasnya(): void
    {
        $this->kelasBaru('X DKV 1', 10);

        $this->actingAs($this->guru)->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id]])->assertSessionHasNoErrors();

        $this->assertSame('UAS - Matematika - X TKJ 1', PaketUjian::where('tingkat', 10)->value('nama'));
    }

    public function test_salinan_mapel_jurusan_menyebut_jurusannya(): void
    {
        $dpk = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DPK', 'nama' => 'Dasar Program Keahlian', 'jurusan' => 'TKJ']);
        $this->asal->update(['mapel_id' => $dpk->id]);
        $tkj2 = $this->kelasBaru('X TKJ 2', 10);
        $this->siswaDi($this->kelasX, 'ani1', 'TKJ');
        $this->siswaDi($tkj2, 'budi1', 'TKJ');
        $this->siswaDi($this->kelasBaru('X DKV 1', 10), 'citra1', 'DKV');

        $this->actingAs($this->guru)->post($this->alamat(), ['kelas_ids' => [$this->kelasX->id, $tkj2->id]])->assertSessionHasNoErrors();
        $this->actingAs($this->guru)->post($this->alamat(), ['kelas_ids' => [$tkj2->id]])->assertSessionHasNoErrors();

        $this->assertSame(
            ['UAS - Dasar Program Keahlian - Kelas X TKJ', 'UAS - Dasar Program Keahlian - X TKJ 2'],
            PaketUjian::where('tingkat', 10)->orderBy('id')->pluck('nama')->all(),
        );
    }

    private function siswaDi(Kelas $kelas, string $username, string $jurusan): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, $username);
        $siswa->update(['jurusan' => $jurusan]);
        $kelas->siswa()->attach($siswa->id);
    }

    private function alamat(): string
    {
        return '/guru/paket/'.$this->asal->id.'/salin';
    }

    private function kelasBaru(string $nama, int $tingkat): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => $tingkat,
        ]);
    }

    private function ketentuan(string $jenis, int $ditulis): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => $jenis,
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => $ditulis,
        ]);
    }
}
