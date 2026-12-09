<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\HasilUjian;
use App\Support\HasilUjianExcel;
use App\Support\RekapNilaiExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Menu Hasil ujian operator, keputusan pemilik produk 3 Desember 2026: lembar
// Ringkasan lalu satu lembar leger per jenjang berisi satu tabel per kelas,
// boleh diunduh sebelum semua nilai lengkap.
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
                ->where('jenjang', [['tingkat' => 12, 'nama' => 'Kelas XII', 'kelas' => 1, 'siswa' => 1]]));
    }

    // Untuk tombol saring per jurusan, permintaan pemilik produk 8 Desember 2026.
    public function test_tiap_paket_membawa_jurusan_dan_agama_mapelnya(): void
    {
        $this->paket->mapel->update(['jurusan' => 'DKV']);

        $this->actingAs($this->operator)
            ->get('/operator/hasil')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.jurusan', 'DKV')
                ->where('paket.0.agama', null));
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

    // Masih ada siswa yang belum ujian: belum lengkap tetapi tetap boleh
    // dicetak, keputusan pemilik produk 8 Desember 2026. Siswa yang sudah
    // mengerjakan susulan tidak terhitung lagi.
    public function test_paket_yang_siswanya_belum_ujian_semua_belum_lengkap(): void
    {
        $this->kumpulkan(80);
        $this->sesi->update(['status' => 'ditutup']);
        $siti = $this->siswaBaru('Siti', 2);
        $this->sesi->peserta()->create(['siswa_id' => $siti->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);

        $paket = HasilUjian::untuk($this->tahun, 'UAS')['paket']->first();
        $this->assertSame('belum_semua', $paket['keadaan']);
        $this->assertSame(1, $paket['belum_ikut']);
        $this->assertSame('1 belum ujian', $paket['keadaan_teks']);
        $this->assertSame(1, $paket['dikumpulkan']);

        $this->actingAs($this->operator)->get('/operator/hasil/'.$this->paket->id.'/cetak')->assertOk();

        $susulan = $this->sesi->replicate()->fill(['ruangan' => 'Ruang Susulan']);
        $susulan->save();
        $susulan->peserta()->create(['siswa_id' => $siti->id, 'paket_id' => $this->paket->id, 'status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 70]);

        $paket = HasilUjian::untuk($this->tahun, 'UAS')['paket']->first();
        $this->assertSame('lengkap', $paket['keadaan']);
        $this->assertSame(0, $paket['belum_ikut']);
        $this->assertSame(2, $paket['siswa']);
    }

    public function test_berkas_berisi_ringkasan_lalu_leger_per_jenjang(): void
    {
        $bahasa = $this->buatPaketDraf(['nama' => 'UAS Bahasa', 'mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $bahasa->kelas()->attach($this->kelas->id);
        $this->kumpulkan(85);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS');
        $balasan->assertOk()->assertDownload('Nilai UAS Semester Ganjil 2026-2027.xlsx');

        $berkas = $this->buka($balasan);
        $this->assertSame(['Ringkasan', 'Kelas XII'], $berkas->getSheetNames());

        $ringkasan = $berkas->getSheetByName('Ringkasan');
        $this->assertSame('Buka hasil ujian Kelas XII', $ringkasan->getCell('F5')->getValue());
        $this->assertSame("sheet://'Kelas XII'!A1", $ringkasan->getCell('F5')->getHyperlink()->getUrl());
        // Belum lengkap di atas: Bahasa belum ujian, Matematika masih berjalan.
        $this->assertSame(['Bahasa Indonesia', 'Matematika'], [$ringkasan->getCell('B7')->getValue(), $ringkasan->getCell('B8')->getValue()]);

        $leger = $berkas->getSheetByName('Kelas XII');
        $this->assertStringStartsWith('XII DKV 1', (string) $leger->getCell('A5')->getValue());
        $this->assertSame(['NO', 'NISN', 'NAMA SISWA', 'Bahasa Indonesia', 'Matematika', 'CATATAN'], $this->baris($leger, 6, 'F'));
        $this->assertSame(['1', '0051234567', 'Siti Rahma', 'Belum jadwal', '85.00', ''], $this->baris($leger, 7, 'F'));
        $this->assertSame('Rata-rata kelas', $leger->getCell('A8')->getValue());
    }

    public function test_rata_rata_kelas_berupa_rumus_yang_melewati_tulisan(): void
    {
        $this->kumpulkan(80);
        $budi = $this->siswaBaru('Budi Santoso', 2);
        $this->pesertaDikumpulkan($budi, 70);
        $this->pesertaDikumpulkan($this->siswaBaru('Citra Dewi', 3), null);

        $leger = $this->buka($this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS'))->getSheetByName('Kelas XII');

        $this->assertSame('Menunggu', $leger->getCell('D9')->getValue());
        $this->assertStringStartsWith('=IFERROR(AVERAGE(D7:D9)', $leger->getCell('D10')->getValue());
        $this->assertSame('75.00', $leger->getCell('D10')->getFormattedValue());
    }

    public function test_isi_sel_menjelaskan_kenapa_tidak_ada_nilai(): void
    {
        $this->paket->kelas()->attach($this->kelas->id);
        $this->sesi->update(['status' => 'ditutup']);
        $this->siswaBaru('Budi Santoso', 2);

        // Dodi di kelas yang sama tetapi bukan sasaran mapel agama.
        $agama = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);
        $paketAgama = $this->buatPaketDraf(['nama' => 'UAS Agama Kristen', 'mapel_id' => $agama->id, 'status' => 'terkunci']);
        $paketAgama->kelas()->attach($this->kelas->id);
        $this->siswaBaru('Dodi Kristen', 3)->update(['agama' => 'Kristen']);

        $sel = $this->selPerSiswa();
        $mtk = 'm'.$this->mapel->id;

        $this->assertSame('Tidak ikut', $sel['Siti Rahma'][$mtk]['teks']);
        $this->assertSame('Belum jadwal', $sel['Budi Santoso'][$mtk]['teks']);
        $this->assertSame('—', $sel['Siti Rahma'][HasilUjian::AGAMA]['teks']);
        $this->assertSame('Belum jadwal', $sel['Dodi Kristen'][HasilUjian::AGAMA]['teks']);
    }

    public function test_mapel_agama_jadi_satu_kolom_di_depan(): void
    {
        $islam = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAI', 'nama' => 'Agama Islam', 'agama' => 'Islam']);
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);

        $this->siswa->update(['agama' => 'Islam']);
        $budi = $this->siswaBaru('Budi Santoso', 2);
        $budi->update(['agama' => 'Kristen']);

        // Ruang sendiri, karena satu siswa hanya boleh sekali di satu ruang.
        $ruangAgama = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Agama',
            'ruangan' => 'Ruang Agama',
            'jadwal_mulai' => now()->subHours(2),
            'jadwal_selesai' => now()->subHour(),
            'status' => 'ditutup',
        ]);

        foreach ([[$islam, $this->siswa, 90], [$kristen, $budi, 88]] as [$mapel, $siswa, $nilai]) {
            $paket = $this->buatPaketDraf(['nama' => 'UAS '.$mapel->nama, 'mapel_id' => $mapel->id, 'status' => 'terkunci']);
            $ruangAgama->peserta()->create([
                'siswa_id' => $siswa->id,
                'paket_id' => $paket->id,
                'status' => 'dikumpulkan',
                'dikumpulkan_pada' => now(),
                'nilai' => $nilai,
            ]);
        }

        $blok = HasilUjian::untuk($this->tahun, 'UAS', denganLeger: true)['kelas'][0];

        $this->assertSame(['Pendidikan Agama', 'Matematika'], array_column($blok['kolom'], 'judul'));
        $this->assertSame([90.0, 88.0], array_map(fn ($siswa) => $siswa['sel'][HasilUjian::AGAMA]['nilai'], $blok['siswa']));
    }

    public function test_siswa_yang_ikut_susulan_punya_satu_sel_dengan_nilai_susulannya(): void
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

        $blok = HasilUjian::untuk($this->tahun, 'UAS', denganLeger: true)['kelas'][0];

        $this->assertCount(1, $blok['siswa']);
        $this->assertSame(['nilai' => 72.0, 'teks' => null], $blok['siswa'][0]['sel']['m'.$this->mapel->id]);
    }

    public function test_nama_yang_mirip_rumus_tetap_teks_dan_catatan_ikut(): void
    {
        $this->siswa->update(['nama' => '=HYPERLINK("http://contoh.test","Klik")']);
        $this->kumpulkan(80);
        $this->peserta->update(['dari_rumah' => true]);

        $leger = $this->buka($this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS'))->getSheetByName('Kelas XII');

        $this->assertSame(DataType::TYPE_STRING, $leger->getCell('C7')->getDataType());
        $this->assertSame('Matematika: Dari rumah', $leger->getCell('E7')->getValue());
    }

    public function test_jenjang_menyaring_isi_dan_nama_berkas(): void
    {
        $kelasX = Kelas::create(['sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10]);
        $this->buatPaketDraf(['nama' => 'UAS Matematika X', 'tingkat' => 10, 'status' => 'terkunci'])->kelas()->attach($kelasX->id);
        $kelasX->siswa()->attach($this->siswaBaru('Eko Prasetyo', 1, false)->id, ['nomor_absen' => 1]);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS&jenjang=10');

        $balasan->assertDownload('Nilai UAS Kelas X Semester Ganjil 2026-2027.xlsx');
        $this->assertSame(['Ringkasan', 'Kelas X'], $this->buka($balasan)->getSheetNames());

        // Jenjang yang tidak ada berarti semua jenjang, urut dari yang terkecil.
        $this->assertSame(
            ['Ringkasan', 'Kelas X', 'Kelas XII'],
            $this->buka($this->actingAs($this->operator)->get('/operator/hasil/unduh?jenis=UAS&jenjang=99'))->getSheetNames(),
        );
    }

    public function test_nama_berkas_simulasi_menyebut_simulasi(): void
    {
        $latihan = (new Sekolah)->forceFill(['nama' => 'Latihan · SMK Uji', 'latihan_untuk_id' => $this->guru->sekolah_id]);

        $this->assertSame(
            'Nilai simulasi UTS Semester Ganjil 2026-2027.xlsx',
            HasilUjianExcel::namaBerkas($latihan, $this->tahun, 'UTS', null),
        );
    }

    // Laporan resmi berkop surat untuk dicetak sebagai PDF, permintaan pemilik
    // produk 3 Desember 2026. Satu kelas satu lembar, tiap lembar berkop.
    public function test_laporan_cetak_berkop_satu_lembar_per_kelas(): void
    {
        $sekolah = $this->operator->sekolah;
        $sekolah->forceFill(['alamat' => 'Jl. Merdeka 10, Bandung', 'tampilan' => [
            ...($sekolah->tampilan ?? []),
            'logo' => 'logo/sekolah.webp',
            'logo_kedua' => 'logo/dinas.webp',
            'kepala_sekolah' => 'Drs. Hartono',
            'kota' => 'Bandung',
        ]])->save();
        $this->kelas->update(['wali_kelas_id' => $this->guru->id]);

        $kelasX = Kelas::create(['sekolah_id' => $sekolah->id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X TKJ 1', 'tingkat' => 10]);
        $this->buatPaketDraf(['nama' => 'UAS Matematika X', 'tingkat' => 10, 'status' => 'terkunci'])->kelas()->attach($kelasX->id);
        $kelasX->siswa()->attach($this->siswaBaru('Eko Prasetyo', 1, false)->id, ['nomor_absen' => 1]);

        $this->kumpulkan(85);
        $this->pesertaDikumpulkan($this->siswaBaru('Budi Santoso', 2), 70);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/cetak?jenis=UAS');
        $isi = $balasan->assertOk()->getContent();

        $this->assertSame(2, substr_count($isi, 'class="lembar"'));
        $this->assertSame(2, substr_count($isi, 'HASIL UJIAN'));
        $balasan->assertSee('Jl. Merdeka 10, Bandung')
            ->assertSee('/storage/logo/sekolah.webp')
            ->assertSee('/storage/logo/dinas.webp')
            ->assertSee('Tahun Pelajaran '.$this->tahun->nama)
            // Tanda tangan hanya wali kelas, sejak 3 Desember 2026.
            ->assertDontSee('Drs. Hartono')
            ->assertDontSee('Kepala sekolah')
            ->assertSee($this->guru->nama)
            ->assertSee('85,00')
            ->assertSee('77,50')
            ->assertSee('Belum jadwal')
            ->assertDontSee('KETERANGAN')
            ->assertSee('Hasil ujian UAS Semester Ganjil 2026-2027', false);

        // Kelas X lebih dulu dari kelas XII.
        $this->assertLessThan(strpos($isi, 'XII DKV 1'), strpos($isi, 'X TKJ 1'));

        $jenjang = $this->actingAs($this->operator)->get('/operator/hasil/cetak?jenis=UAS&jenjang=12')->assertOk();
        $this->assertSame(1, substr_count($jenjang->getContent(), 'class="lembar"'));
        $jenjang->assertSee('Hasil ujian UAS Kelas XII Semester Ganjil 2026-2027', false)->assertDontSee('Eko Prasetyo');
    }

    public function test_laporan_cetak_menolak_guru_dan_menulis_nama_sebagai_teks(): void
    {
        $this->actingAs($this->guru)->get('/operator/hasil/cetak')->assertRedirect();

        $this->siswa->update(['nama' => '<script>alert(1)</script>']);
        $this->actingAs($this->operator)->get('/operator/hasil/cetak?jenis=UAS')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);

        $this->paket->update(['status' => 'draf']);
        $this->actingAs($this->operator)->get('/operator/hasil/cetak')
            ->assertRedirect('/operator/hasil')
            ->assertSessionHas('pesan');
    }

    public function test_laporan_cetak_simulasi_berkop_sekolah_asli(): void
    {
        $induk = Sekolah::create(['nama' => 'SMK Induk Sejati', 'aktif' => true]);
        $induk->forceFill(['tampilan' => ['logo' => 'logo/induk.webp']])->save();
        $this->operator->sekolah->forceFill(['nama' => 'Latihan · SMK Induk Sejati', 'latihan_untuk_id' => $induk->id])->save();

        $this->actingAs($this->operator->fresh())->get('/operator/hasil/cetak?jenis=UAS')
            ->assertOk()
            ->assertSee('SMK Induk Sejati')
            ->assertDontSee('Latihan · SMK Induk Sejati')
            ->assertSee('/storage/logo/induk.webp')
            ->assertSee('Hasil ujian simulasi UAS', false);
    }

    // Cetak dan unduh di tiap baris mapel sama dengan milik guru, keputusan
    // pemilik produk 7 Desember 2026.
    public function test_cetak_per_paket_sama_dengan_cetak_guru(): void
    {
        $this->kumpulkan(80);
        $this->sesi->update(['status' => 'ditutup']);

        $guru = $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/cetak')
            ->assertOk()->assertViewIs('laporan-nilai');
        $operator = $this->actingAs($this->operator)->get('/operator/hasil/'.$this->paket->id.'/cetak')
            ->assertOk()->assertViewIs('laporan-nilai')->assertViewHas('laporan.0.catatan', null);

        $isi = fn (TestResponse $balasan) => collect($balasan->original->getData()['laporan'][0])
            ->except(['catatan', 'paket'])
            ->map(fn ($nilai) => $nilai instanceof Collection ? $nilai->toArray() : $nilai)
            ->all();

        $this->assertEquals($isi($guru), $isi($operator));
        $operator->assertSeeInOrder(['DAFTAR NILAI PESERTA UJIAN', 'Benar', 'Salah', 'Nilai', 'Waktu', 'Siti Rahma', '('.$this->guru->nama.')']);
    }

    // Operator boleh mencetak sebelum lengkap. Siswa yang sudah mengumpulkan
    // tetap terhitung mengikuti walau nilainya masih ditahan.
    public function test_cetak_per_paket_tetap_bisa_sebelum_lengkap(): void
    {
        $this->kumpulkan(null);

        $this->actingAs($this->operator)->get('/operator/hasil/'.$this->paket->id.'/cetak')
            ->assertOk()
            ->assertViewHas('laporan.0.catatan', 'Ujian belum selesai, nilai di lembar ini belum lengkap.')
            ->assertSeeTextInOrder(['Mengikuti ujian', '1 orang', 'Tidak mengikuti ujian', '0 orang']);

        $this->sesi->update(['status' => 'ditutup']);

        $this->actingAs($this->operator)->get('/operator/hasil/'.$this->paket->id.'/cetak')
            ->assertOk()
            ->assertViewHas('laporan.0.catatan', '1 siswa nilainya menunggu koreksi esai.');
    }

    // Cetak semua mapel satu jenjang, permintaan pemilik produk 9 Desember
    // 2026. Lembarnya sama dengan cetak per mapel, yang belum lengkap ikut,
    // yang belum diujikan dan jenjang lain tidak.
    public function test_cetak_semua_mapel_satu_jenjang(): void
    {
        $this->kumpulkan(80);
        $bahasa = $this->buatPaketDraf(['nama' => 'UAS Bahasa Indonesia', 'mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $this->sesi->peserta()->create(['siswa_id' => $this->siswaBaru('Budi', 2)->id, 'paket_id' => $bahasa->id, 'status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 70]);
        $mapel = fn (string $kode, string $nama) => Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => $kode, 'nama' => $nama])->id;
        $this->buatPaketDraf(['nama' => 'UAS Fisika', 'mapel_id' => $mapel('FIS', 'Fisika'), 'status' => 'terkunci']);
        $sebelas = $this->buatPaketDraf(['nama' => 'UAS Kimia XI', 'mapel_id' => $mapel('KIM', 'Kimia'), 'tingkat' => 11, 'status' => 'terkunci']);
        $this->sesi->peserta()->create(['siswa_id' => $this->siswaBaru('Citra', 3)->id, 'paket_id' => $sebelas->id, 'status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 60]);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/cetak-mapel?jenis=UAS&jenjang=12')
            ->assertOk()
            ->assertViewIs('laporan-nilai')
            ->assertViewHas('laporan', fn (array $laporan) => collect($laporan)->pluck('paket.nama')->all() === ['UAS Bahasa Indonesia', 'UAS Ganjil Matematika'])
            ->assertViewHas('laporan.1.catatan', 'Ujian belum selesai, nilai di lembar ini belum lengkap.')
            ->assertSee('<title>Daftar nilai UAS Kelas XII Semester', false)
            ->assertSeeTextInOrder(['Matematika: Ujian belum selesai', 'Bahasa Indonesia', 'Budi', 'Matematika', 'Siti Rahma'])
            ->assertDontSee('Fisika')
            ->assertDontSee('Kimia');

        $this->assertSame(2, substr_count($balasan->getContent(), 'DAFTAR NILAI PESERTA UJIAN'));
    }

    // Zip satu PDF per mapel, keputusan pemilik produk 9 Desember 2026.
    public function test_unduh_zip_satu_pdf_per_mapel(): void
    {
        $this->kumpulkan(80);
        $bahasa = $this->buatPaketDraf(['nama' => 'UAS Bahasa Indonesia', 'mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $this->sesi->peserta()->create(['siswa_id' => $this->siswaBaru('Budi', 2)->id, 'paket_id' => $bahasa->id, 'status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 70]);
        $this->buatPaketDraf(['nama' => 'UAS Fisika', 'mapel_id' => Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'FIS', 'nama' => 'Fisika'])->id, 'status' => 'terkunci']);

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/unduh-mapel?jenis=UAS&jenjang=12')->assertOk();
        $this->assertStringStartsWith('attachment; filename="Daftar nilai UAS Kelas XII Semester', $balasan->headers->get('content-disposition'));

        $zip = new \ZipArchive;
        $zip->open($balasan->baseResponse->getFile()->getPathname());
        $nama = collect(range(0, $zip->numFiles - 1))->map(fn (int $ke) => $zip->getNameIndex($ke))->all();

        $this->assertSame(['Daftar nilai UAS Bahasa Indonesia.pdf', 'Daftar nilai UAS Ganjil Matematika.pdf'], $nama);
        foreach ($nama as $satu) {
            $this->assertStringStartsWith('%PDF', $zip->getFromName($satu));
        }

        $zip->close();

        $this->actingAs($this->operator)->get('/operator/hasil/unduh-mapel?jenis=UAS&jenjang=10')
            ->assertRedirect('/operator/hasil?jenis=UAS');
        $this->actingAs($this->guru)->get('/operator/hasil/unduh-mapel?jenis=UAS&jenjang=12')->assertRedirect();
    }

    // Folder Umum, jurusan, dan Agama, sama dengan tombol kategori di layar,
    // keputusan pemilik produk 9 Desember 2026.
    public function test_unduh_zip_dipilah_ke_folder_kategori_mapel(): void
    {
        $this->kumpulkan(80);
        $dkv = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DPK', 'nama' => 'Dasar Program Keahlian', 'jurusan' => 'DKV']);
        $kristen = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Agama Kristen', 'agama' => 'Kristen']);

        foreach ([[$dkv, 'UAS DPK DKV', 'Budi', 2], [$kristen, 'UAS Agama Kristen', 'Citra', 3]] as [$mapel, $nama, $siswa, $absen]) {
            $paket = $this->buatPaketDraf(['nama' => $nama, 'mapel_id' => $mapel->id, 'status' => 'terkunci']);
            $this->sesi->peserta()->create(['siswa_id' => $this->siswaBaru($siswa, $absen)->id, 'paket_id' => $paket->id, 'status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 70]);
        }

        $balasan = $this->actingAs($this->operator)->get('/operator/hasil/unduh-mapel?jenis=UAS&jenjang=12')->assertOk();

        $zip = new \ZipArchive;
        $zip->open($balasan->baseResponse->getFile()->getPathname());
        $nama = collect(range(0, $zip->numFiles - 1))->map(fn (int $ke) => $zip->getNameIndex($ke))->sort()->values()->all();

        $this->assertSame([
            'Agama/Daftar nilai UAS Agama Kristen.pdf',
            'DKV/Daftar nilai UAS DPK DKV.pdf',
            'Umum/Daftar nilai UAS Ganjil Matematika.pdf',
        ], $nama);
        foreach ($nama as $satu) {
            $this->assertStringStartsWith('%PDF', $zip->getFromName($satu));
        }

        $zip->close();
    }

    public function test_cetak_semua_mapel_jenjang_tanpa_ujian_dialihkan(): void
    {
        $this->actingAs($this->operator)->get('/operator/hasil/cetak-mapel?jenis=UAS&jenjang=10')
            ->assertRedirect('/operator/hasil?jenis=UAS')
            ->assertSessionHas('pesan', 'Belum ada mapel Kelas X yang sudah diujikan.');

        $this->actingAs($this->operator)->get('/operator/hasil/cetak-mapel?jenis=UAS&jenjang=99')
            ->assertRedirect('/operator/hasil');
        $this->actingAs($this->guru)->get('/operator/hasil/cetak-mapel?jenis=UAS&jenjang=12')->assertRedirect();
    }

    public function test_unduh_per_paket_sama_dengan_unduh_guru(): void
    {
        $this->kumpulkan(80);

        $this->actingAs($this->operator)->get('/operator/hasil/'.$this->paket->id.'/unduh')
            ->assertDownload(RekapNilaiExcel::namaBerkas($this->paket));
    }

    public function test_per_paket_menolak_paket_yang_belum_diujikan(): void
    {
        $belum = $this->buatPaketDraf(['nama' => 'UAS Bahasa', 'mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $draf = $this->buatPaketDraf(['nama' => 'UAS Draf']);
        $ulangan = $this->buatPaketDraf(['nama' => 'Ulangan Bab 1', 'jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']);

        foreach ([$belum, $draf] as $paket) {
            foreach (['cetak', 'unduh'] as $aksi) {
                $this->actingAs($this->operator)->get('/operator/hasil/'.$paket->id.'/'.$aksi)
                    ->assertRedirect('/operator/hasil')
                    ->assertSessionHas('pesan', 'Paket ini belum diujikan.');
            }
        }

        $this->actingAs($this->operator)->get('/operator/hasil/'.$ulangan->id.'/cetak')->assertNotFound();
        $this->actingAs($this->guru)->get('/operator/hasil/'.$this->paket->id.'/cetak')->assertRedirect();
    }

    private function keadaan(): array
    {
        return HasilUjian::untuk($this->tahun, 'UAS')['paket']->pluck('keadaan', 'nama')->all();
    }

    private function selPerSiswa(): array
    {
        return collect(HasilUjian::untuk($this->tahun, 'UAS', denganLeger: true)['kelas'][0]['siswa'])
            ->mapWithKeys(fn (array $siswa) => [$siswa['nama'] => $siswa['sel']])
            ->all();
    }

    private function kumpulkan(?float $nilai): void
    {
        $this->peserta->update(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => $nilai]);
    }

    private function pesertaDikumpulkan(Pengguna $siswa, ?float $nilai): void
    {
        $this->sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'nilai' => $nilai,
        ]);
    }

    private function siswaBaru(string $nama, int $absen, bool $masukKelas = true): Pengguna
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'siswa'.str_replace(' ', '', strtolower($nama)),
            'kata_sandi' => 'rahasia123',
        ]);

        if ($masukKelas) {
            $this->kelas->siswa()->attach($siswa->id, ['nomor_absen' => $absen]);
        }

        return $siswa;
    }

    private function buka(TestResponse $balasan): Spreadsheet
    {
        $berkas = tempnam(sys_get_temp_dir(), 'hasil').'.xlsx';
        file_put_contents($berkas, $balasan->streamedContent());

        return IOFactory::load($berkas);
    }

    private function baris(Worksheet $lembar, int $nomor, string $sampai): array
    {
        return array_map(fn ($isi) => (string) $isi, $lembar->rangeToArray('A'.$nomor.':'.$sampai.$nomor)[0]);
    }
}
