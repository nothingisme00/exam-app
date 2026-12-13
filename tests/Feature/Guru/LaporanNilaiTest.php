<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Support\AnalisisButir;
use App\Support\RekapNilaiExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Daftar nilai kertas untuk wali kelas, keputusan pemilik produk 16 Oktober
// 2026: satu kelas satu lembar, tanda tangan guru saja, dan baru bisa dicetak
// sesudah ujiannya selesai dan semua esai diberi skor.
class LaporanNilaiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 80])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();
    }

    private function alamat(): string
    {
        return '/guru/hasil/'.$this->paket->id.'/cetak';
    }

    private function tempatkan(string $nama, Kelas $kelas, array $isi = []): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => '00599'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);

        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => 2]);

        $this->sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'dikumpulkan',
            'hadir' => true,
            ...$isi,
        ]);
    }

    public function test_tiap_kelas_satu_lembar_urut_nama(): void
    {
        $dua = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DKV 2',
            'tingkat' => 12,
        ]);

        $this->tempatkan('Andi Saputra', $this->kelas, ['nilai' => 70]);
        $this->tempatkan('Bayu Pratama', $dua, ['nilai' => 90]);

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder([
                'DAFTAR NILAI PESERTA UJIAN', 'Semester Ganjil · Tahun Pelajaran 2026/2027',
                'Mata pelajaran', 'Matematika', 'XII DKV 1',
                'Nomor', 'NISN', 'Nama', 'Benar', 'Salah', 'Nilai', 'Nilai Bulat', 'Waktu',
                'Andi Saputra', 'Siti Rahma', 'Rata rata nilai kelas', '75', '('.$this->guru->nama.')',
                'DAFTAR NILAI PESERTA UJIAN', 'XII DKV 2', 'Bayu Pratama', '90',
            ]);
    }

    public function test_siswa_yang_tidak_masuk_tidak_ikut_rata_rata(): void
    {
        $this->tempatkan('Andi Saputra', $this->kelas, ['status' => 'belum_masuk', 'hadir' => false]);

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Andi Saputra', 'Siti Rahma'])
            ->assertSeeTextInOrder([
                'Jumlah siswa', '2 orang',
                'Mengikuti ujian', '1 orang',
                'Tidak mengikuti ujian', '1 orang',
                'Rata rata nilai kelas', '80',
            ]);
    }

    // Kolom Keterangan diganti Waktu, keputusan pemilik produk 4 Desember
    // 2026. Catatan dari rumah dan keluar halaman tetap ada di Excel.
    public function test_kolom_waktu_menulis_lama_mengerjakan(): void
    {
        $this->peserta->forceFill([
            'dari_rumah' => true,
            'jumlah_keluar' => 2,
            'mulai_pada' => now()->subMinutes(45),
            'dikumpulkan_pada' => now(),
        ])->save();

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertSeeInOrder(['<th class="waktu">Waktu</th>', 'Siti Rahma', '<td class="waktu">45 menit</td>'], false)
            ->assertDontSee('Dari rumah')
            ->assertDontSee('Keterangan</th>', false);
    }

    public function test_belum_bisa_dicetak_selama_ruang_belum_ditutup(): void
    {
        $this->sesi->forceFill(['status' => 'berjalan'])->save();

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertRedirect('/guru/hasil/'.$this->paket->id.'/rekap')
            ->assertSessionHas('pesan', 'Laporan bisa dicetak sesudah ujiannya selesai.');

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('belumBisaCetak', 'Laporan bisa dicetak sesudah ujiannya selesai.')
        );
    }

    public function test_belum_bisa_dicetak_selama_esai_belum_diberi_skor(): void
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

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertRedirect('/guru/hasil/'.$this->paket->id.'/rekap')
            ->assertSessionHas('pesan', '1 jawaban esai belum dikoreksi.');

        Jawaban::where('soal_id', $esai->id)->update(['skor' => 7]);

        $this->actingAs($this->guru)->get($this->alamat())->assertOk();
        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('belumBisaCetak', null)
        );
    }

    // Kolom Salah, permintaan pemilik produk 4 Desember 2026: soal yang
    // dikerjakan dikurangi yang benar, jadi soal yang dikosongkan ikut salah.
    public function test_kolom_salah_adalah_soal_dikurangi_yang_benar(): void
    {
        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $this->soalPaket[0]->id,
            'pilihan_ids' => [$this->pilihanBenar($this->soalPaket[0])],
            'skor' => 1,
            'versi_lokal' => 1,
        ]);

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder([
                '<th class="angka">Benar</th>', '<th class="angka">Salah</th>', '<th class="angka">Nilai</th>',
                'Siti Rahma', '<td class="angka">1</td>', '<td class="angka">2</td>', '<td class="angka">80</td>',
            ], false);
    }

    // Benar dan Salah per tipe soal di cetak dan Excel, permintaan pemilik
    // produk 13 Desember 2026. Esai berupa jumlah skornya.
    public function test_kolom_per_tipe_di_cetak_dan_excel(): void
    {
        $this->soalPaket[1]->forceFill(['jenis' => 'kategori'])->save();
        $this->soalPaket[2]->forceFill(['jenis' => 'esai'])->save();
        $this->paket->soal()->updateExistingPivot($this->soalPaket[2]->id, ['bobot' => 10]);
        foreach ([1, 0, 7] as $urut => $skor) {
            Jawaban::create([
                'peserta_id' => $this->peserta->id,
                'soal_id' => $this->soalPaket[$urut]->id,
                'skor' => $skor,
                'versi_lokal' => 1,
            ]);
        }

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder([
                '<th colspan="2">PG</th>', '<th colspan="2">PG kategori</th>',
                '<th colspan="1">Esai</th>', '<th class="total" colspan="2">Semua soal</th>', 'Skor /10',
                'Siti Rahma', '<td class="angka">1</td>', '<td class="angka">0</td>',
                '<td class="angka">0</td>', '<td class="angka">1</td>', '<td class="angka">7</td>',
                '<td class="angka total">1</td>', '<td class="angka total">2</td>', '<td class="angka">80</td>',
            ], false);

        $kertas = RekapNilaiExcel::buat($this->paket->fresh(), AnalisisButir::rekap($this->paket))->getActiveSheet();
        $this->assertSame(
            ['PG BENAR', 'PG SALAH', 'PG KATEGORI BENAR', 'PG KATEGORI SALAH', 'ESAI (SKOR DARI 10)', 'SEMUA SOAL BENAR', 'SEMUA SOAL SALAH', 'NILAI'],
            $kertas->rangeToArray('F10:M10', null, true, false)[0],
        );
        $this->assertEquals([1, 0, 0, 1, 7, 1, 2, 80], $kertas->rangeToArray('F11:M11', null, true, false)[0]);
        $this->assertTrue($kertas->getStyle('K11')->getFont()->getBold());
    }

    // PG kompleks yang bernilai sebagian punya kolom sendiri, dan Semua soal
    // ikut, permintaan pemilik produk 13 Desember 2026.
    public function test_pg_kompleks_sebagian_di_cetak_dan_excel(): void
    {
        $this->soalPaket[1]->forceFill(['jenis' => 'pgk'])->save();
        $this->soalPaket[2]->forceFill(['jenis' => 'esai'])->save();
        $this->paket->soal()->updateExistingPivot($this->soalPaket[2]->id, ['bobot' => 10]);
        foreach ([1, 0.5, 7] as $urut => $skor) {
            Jawaban::create([
                'peserta_id' => $this->peserta->id,
                'soal_id' => $this->soalPaket[$urut]->id,
                'skor' => $skor,
                'versi_lokal' => 1,
            ]);
        }

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder([
                '<th colspan="3">PG kompleks</th>', '<th class="total" colspan="3">Semua soal</th>',
                '<th class="angka sebagian">Sebagian</th>', '<th class="angka total sebagian">Sebagian</th>',
                'Siti Rahma', '<td class="angka">1</td>', '<td class="angka">0</td>',
                '<td class="angka">0</td>', '<td class="angka">1</td>', '<td class="angka">0</td>',
                '<td class="angka">7</td>',
                '<td class="angka total">1</td>', '<td class="angka total">1</td>', '<td class="angka total">1</td>',
            ], false);

        $kertas = RekapNilaiExcel::buat($this->paket->fresh(), AnalisisButir::rekap($this->paket))->getActiveSheet();
        $this->assertSame(
            ['PG BENAR', 'PG SALAH', 'PG KOMPLEKS BENAR', 'PG KOMPLEKS SEBAGIAN', 'PG KOMPLEKS SALAH', 'ESAI (SKOR DARI 10)', 'SEMUA SOAL BENAR', 'SEMUA SOAL SEBAGIAN', 'SEMUA SOAL SALAH', 'NILAI'],
            $kertas->rangeToArray('F10:O10', null, true, false)[0],
        );
        $this->assertEquals([1, 0, 0, 1, 0, 7, 1, 1, 1, 80], $kertas->rangeToArray('F11:O11', null, true, false)[0]);
    }

    // Kolom Excel mengikuti daftar nilai cetak ditambah kelas, absen, status,
    // keterangan, dan ringkasan per kelas, keputusan pemilik produk 9 Desember
    // 2026. Urut kelas lalu nama, nomor mulai lagi di tiap kelas.
    public function test_excel_mengikuti_kolom_cetak_dan_lebih_lengkap(): void
    {
        $dua = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DKV 2',
            'tingkat' => 12,
        ]);
        $this->tempatkan('Andi Saputra', $this->kelas, ['nilai' => 76.5]);
        $this->tempatkan('Bayu Pratama', $this->kelas, ['status' => 'belum_masuk', 'hadir' => false]);
        $this->tempatkan('Citra Lestari', $dua, ['nilai' => 90]);

        $kertas = RekapNilaiExcel::buat($this->paket->fresh(), AnalisisButir::rekap($this->paket))->getActiveSheet();
        $baris = fn (int $nomor) => $kertas->rangeToArray('A'.$nomor.':L'.$nomor, null, true, false)[0];

        $this->assertSame('DAFTAR NILAI PESERTA UJIAN', $kertas->getCell('A1')->getValue());
        $this->assertSame(
            ['NO', 'NISN', 'NAMA', 'KELAS', 'NO ABSEN', 'BENAR', 'SALAH', 'NILAI', 'NILAI BULAT', 'WAKTU (MENIT)', 'STATUS', 'KETERANGAN'],
            $baris(10),
        );
        $this->assertSame([1, 'Andi Saputra', $this->kelas->nama], [$baris(11)[0], $baris(11)[2], $baris(11)[3]]);
        $this->assertSame([76.5, 77, 'Selesai'], [$baris(11)[7], $baris(11)[8], $baris(11)[10]]);
        $this->assertSame([2, 'Bayu Pratama', null, null, 'Tidak ikut ujian'], [$baris(12)[0], $baris(12)[2], $baris(12)[5], $baris(12)[7], $baris(12)[10]]);
        $this->assertSame([3, 'Siti Rahma'], [$baris(13)[0], $baris(13)[2]]);
        $this->assertSame([1, 'Citra Lestari', 'XII DKV 2'], [$baris(14)[0], $baris(14)[2], $baris(14)[3]]);

        // Ringkasan per kelas: jumlah, mengikuti, tidak mengikuti, rata-rata.
        $ringkas = fn (int $nomor) => [$baris($nomor)[0], ...array_slice($baris($nomor), 3, 3)];
        $this->assertSame(['KELAS', 'JUMLAH SISWA', 'IKUT UJIAN', 'TIDAK IKUT'], $ringkas(17));
        $this->assertSame('RATA-RATA', $kertas->getCell('G17')->getValue());
        $this->assertSame([$this->kelas->nama, 3, 2, 1], $ringkas(18));
        $this->assertEquals(78.25, $kertas->getCell('G18')->getCalculatedValue());
        $this->assertSame(['Semua kelas', 4, 3, 1], $ringkas(20));
    }

    // Permintaan pemilik produk 9 Desember 2026: judul lembar di baris
    // paling atas kop, nama sekolah di bawahnya, dan kolom Nilai Bulat yang
    // membulatkan ke bilangan terdekat dengan setengah ke atas.
    public function test_kop_berjudul_di_atas_dan_nilai_dibulatkan(): void
    {
        $this->peserta->forceFill(['nilai' => 76.5])->save();
        $this->tempatkan('Andi Saputra', $this->kelas, ['nilai' => 76.4]);
        $this->tempatkan('Bayu Pratama', $this->kelas, ['status' => 'belum_masuk', 'hadir' => false]);
        $this->guru->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp']]);

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', '<p class="judul">DAFTAR NILAI PESERTA UJIAN</p>', '<p class="sekolah">', '/storage/logo/lambang.webp'], false)
            ->assertSeeInOrder([
                '<th class="angka">Nilai</th>', '<th class="angka">Nilai Bulat</th>',
                'Andi Saputra', '<td class="angka">76.4', '<td class="angka">76</td>',
                'Bayu Pratama', '<td class="angka">-</td>', '<td class="angka">-</td>',
                'Siti Rahma', '<td class="angka">76.5', '<td class="angka">77</td>',
            ], false);
    }

    // Jumlah benar dihitung dari jawaban mentah, jadi kolomnya hilang sesudah
    // dibuang. Nilainya tetap tercetak.
    public function test_kolom_benar_hilang_sesudah_jawaban_dibuang(): void
    {
        $this->paket->forceFill(['jawaban_dibuang_pada' => now()])->save();

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('<th class="angka">Benar</th>', false)
            ->assertSeeInOrder(['Siti Rahma', '80']);
    }

    public function test_guru_lain_ditolak(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->get($this->alamat())->assertNotFound();
    }
}
