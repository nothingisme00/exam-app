<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\HasilUjian;
use App\Support\HasilUjianExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Menu Hasil ujian operator, keputusan pemilik produk 3 Desember 2026: satu
// berkas Excel berisi Daftar isi lalu satu lembar per paket, boleh diunduh
// sebelum semua nilai lengkap.
class HasilUjianTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->siswa->update(['nomor_induk' => '0051234567']);
    }

    public function test_halaman_hanya_memuat_ujian_disetujui_sekolah_ini(): void
    {
        $this->buatPaketDraf(['nama' => 'UAS Draf', 'status' => 'draf']);
        $this->buatPaketDraf(['nama' => 'Ulangan Bab 1', 'jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']);

        $lain = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $tahunLain = TahunAjaran::create(['sekolah_id' => $lain->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        PaketUjian::create([
            'sekolah_id' => $lain->id,
            'tahun_ajaran_id' => $tahunLain->id,
            'mapel_id' => Mapel::create(['sekolah_id' => $lain->id, 'kode' => 'MTK', 'nama' => 'Matematika'])->id,
            'nama' => 'UAS Sekolah Lain',
            'jenis_ujian' => 'UAS',
            'status' => 'terkunci',
        ]);

        $this->actingAs($this->operator)
            ->get('/operator/hasil')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/HasilUjian')
                ->where('dipilih', 'UAS')
                ->where('paket', fn ($paket) => collect($paket)->pluck('nama')->all() === ['UAS Ganjil Matematika'])
                ->missing('paket.0.baris'));
    }

    public function test_guru_tidak_bisa_membuka_hasil_ujian_operator(): void
    {
        $this->actingAs($this->guru)->get('/operator/hasil')->assertRedirect();
        $this->actingAs($this->guru)->get('/operator/hasil/unduh')->assertRedirect();
    }

    public function test_keadaan_tiap_paket(): void
    {
        $belum = $this->buatPaketDraf(['nama' => 'UAS Bahasa', 'mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);

        $this->assertSame(
            ['UAS Bahasa' => 'belum_ujian', 'UAS Ganjil Matematika' => 'berjalan'],
            $this->keadaan(),
        );

        // Satu soal esai yang belum diberi skor.
        $esai = $this->isiBankSoal(1, 'Esai')[0];
        $esai->update(['jenis' => 'esai']);
        $this->paket->soal()->attach($esai->id, ['urutan' => 9, 'bobot' => 10]);
        $this->kumpulkan(null);
        $jawaban = $this->peserta->jawaban()->create(['soal_id' => $esai->id, 'teks' => 'Alas kali tinggi dibagi dua']);
        $this->sesi->update(['status' => 'ditutup']);

        $this->assertSame('esai', $this->keadaan()['UAS Ganjil Matematika']);

        $jawaban->update(['skor' => 8]);
        $this->peserta->update(['nilai' => 80]);

        $this->assertSame('lengkap', $this->keadaan()['UAS Ganjil Matematika']);
        $this->assertSame('belum_ujian', $this->keadaan()[$belum->nama]);
    }

    public function test_berkas_berisi_daftar_isi_lalu_satu_lembar_per_paket(): void
    {
        $this->buatPaketDraf(['nama' => 'UAS Bahasa', 'mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $this->kumpulkan(85);
        $this->peserta->jawaban()->create(['soal_id' => $this->soalPaket[0]->id, 'skor' => 1]);
        $this->peserta->jawaban()->create(['soal_id' => $this->soalPaket[1]->id, 'skor' => 0]);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS');

        $balasan->assertOk()->assertDownload('Nilai UAS Semester Ganjil 2026-2027.xlsx');

        $berkas = $this->buka($balasan);

        $this->assertSame(['Daftar isi', '1 Bahasa Indonesia XII', '2 Matematika XII'], $berkas->getSheetNames());

        $daftar = $berkas->getSheetByName('Daftar isi');
        $this->assertSame('UAS Ganjil Matematika', $daftar->getCell('D7')->getValue());
        $this->assertSame("'2 Matematika XII'!A1", ltrim(str_replace('sheet://', '', $daftar->getCell('I7')->getHyperlink()->getUrl()), '#'));

        $lembar = $berkas->getSheetByName('2 Matematika XII');
        $this->assertSame(['1', 'XII DKV 1', '0051234567', 'Siti Rahma', '85', '1', ''], $this->baris($lembar, 6));
    }

    public function test_siswa_yang_ikut_susulan_ditulis_sekali_dengan_nilai_susulannya(): void
    {
        $this->sesi->update(['status' => 'ditutup']);

        $susulan = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Susulan',
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => now()->subHours(2),
            'jadwal_selesai' => now()->subHour(),
            'status' => 'ditutup',
        ]);
        $susulan->peserta()->create([
            'siswa_id' => $this->siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now()->subHour(),
            'nilai' => 72,
        ]);

        $baris = $this->barisPaket();

        $this->assertCount(1, $baris);
        $this->assertSame(72.0, $baris[0]['nilai']);
    }

    public function test_siswa_kelas_tujuan_yang_tidak_pernah_dijadwalkan_ikut_tertulis(): void
    {
        $this->paket->kelas()->attach($this->kelas->id);

        $budi = $this->siswaBaru('Budi Santoso', 2);
        $this->siswaBaru('Citra Dewi', 3);

        // Citra ikut paket lain bermapel sama, jadi ia ada di lembar paket itu.
        $paketB = $this->buatPaketDraf(['nama' => 'UAS Matematika B', 'status' => 'terkunci']);
        $this->sesi->peserta()->create([
            'siswa_id' => Pengguna::where('nama', 'Citra Dewi')->value('id'),
            'paket_id' => $paketB->id,
            'status' => 'belum_masuk',
        ]);

        $baris = collect($this->barisPaket())->keyBy('nama');

        $this->assertSame(['Siti Rahma', 'Budi Santoso'], $baris->keys()->all());
        $this->assertSame('Belum dijadwalkan', $baris['Budi Santoso']['keterangan']);

        // Mapel agama hanya menagih siswa yang seagama.
        $this->mapel->update(['agama' => 'Islam']);
        $budi->update(['agama' => 'Kristen']);
        $this->siswa->update(['agama' => 'Islam']);

        $this->assertSame(['Siti Rahma'], collect($this->barisPaket())->pluck('nama')->all());
    }

    public function test_nilai_yang_ditahan_tertulis_menunggu_dan_nama_tetap_teks(): void
    {
        $this->siswa->update(['nama' => '=HYPERLINK("http://contoh.test","Klik")']);
        $this->kumpulkan(null);

        $lembar = $this->buka($this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS'))
            ->getSheetByName('1 Matematika XII');

        $this->assertSame('Menunggu', $lembar->getCell('E6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('D6')->getDataType());
    }

    public function test_jenjang_menyaring_isi_dan_nama_berkas(): void
    {
        $this->buatPaketDraf(['nama' => 'UAS Matematika X', 'tingkat' => 10, 'status' => 'terkunci']);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS&jenjang=10');

        $balasan->assertDownload('Nilai UAS Kelas X Semester Ganjil 2026-2027.xlsx');
        $this->assertSame(['Daftar isi', '1 Matematika X'], $this->buka($balasan)->getSheetNames());

        // Jenjang yang tidak ada berarti semua jenjang.
        $this->assertCount(3, $this->buka($this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS&jenjang=99'))->getSheetNames());
    }

    public function test_nama_lembar_paling_panjang_31_huruf_dan_tanpa_tanda_terlarang(): void
    {
        $nama = HasilUjianExcel::namaLembar(12, "Kreativitas, Inovasi: dan Kewirausahaan [Dasar] / Siswa's", 'Kelas XII');

        $this->assertLessThanOrEqual(31, mb_strlen($nama));
        $this->assertStringStartsWith('12 Kreativitas', $nama);
        $this->assertStringEndsWith(' XII', $nama);
        $this->assertDoesNotMatchRegularExpression('/[\\\\\/?*\[\]:\']/', $nama);
    }

    public function test_nama_berkas_simulasi_menyebut_simulasi(): void
    {
        $latihan = (new Sekolah)->forceFill(['nama' => 'Latihan · SMK Uji', 'latihan_untuk_id' => $this->guru->sekolah_id]);

        $this->assertSame(
            'Nilai simulasi UTS Semester Ganjil 2026-2027.xlsx',
            HasilUjianExcel::namaBerkas($latihan, $this->tahun, 'UTS', null),
        );
    }

    private function keadaan(): array
    {
        return HasilUjian::untuk($this->tahun, 'UAS')->pluck('keadaan', 'nama')->all();
    }

    private function barisPaket(): array
    {
        return HasilUjian::untuk($this->tahun, 'UAS')->firstWhere('id', $this->paket->id)['baris'];
    }

    private function kumpulkan(?float $nilai): void
    {
        $this->peserta->update(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => $nilai]);
    }

    private function siswaBaru(string $nama, int $absen): Pengguna
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'siswa'.$absen,
            'kata_sandi' => 'rahasia123',
        ]);

        $this->kelas->siswa()->attach($siswa->id, ['nomor_absen' => $absen]);

        return $siswa;
    }

    private function buka(TestResponse $balasan): Spreadsheet
    {
        $berkas = tempnam(sys_get_temp_dir(), 'hasil').'.xlsx';
        file_put_contents($berkas, $balasan->streamedContent());

        return IOFactory::load($berkas);
    }

    private function baris($lembar, int $nomor): array
    {
        return array_map(fn ($isi) => (string) $isi, $lembar->rangeToArray('A'.$nomor.':G'.$nomor)[0]);
    }
}
