<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Absen pengawas dicetak operator, satu hari semua ruang, baris terisi dari
// jadwal. Nama pengawas dan tanda tangan dikosongkan untuk diisi tangan.
class AbsenPengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    private Carbon $pagi;

    private int $urutSiswa = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::create(2026, 11, 25, 6, 0));
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $this->pagi, 'jadwal_selesai' => $this->pagi->copy()->addMinutes(90)])->save();
    }

    private function alamat(?string $tanggal = null): string
    {
        return '/pengawas/absen-pengawas/'.($tanggal ?? today()->toDateString());
    }

    private function ruangLain(string $ruangan, Carbon $mulai, ?PaketUjian $paket = null, ?Kelas $kelas = null): SesiUjian
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan.' · '.$mulai->format('H:i'),
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ]);

        $this->tempatkan('Siswa '.$ruangan, $paket, $sesi, $kelas);

        return $sesi;
    }

    private function tempatkan(string $nama, ?PaketUjian $paket, SesiUjian $sesi, ?Kelas $kelas = null): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            // Berurutan, bukan acak: dengan 40 siswa identitas acak sempat kembar.
            'identitas' => '00599'.(10000 + ++$this->urutSiswa),
            'kata_sandi' => 'rahasia123',
        ]);

        ($kelas ?? $this->kelas)->siswa()->attach($siswa->id, ['nomor_absen' => 2]);
        $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => ($paket ?? $this->paket)->id, 'status' => 'belum_masuk']);
    }

    // Keputusan pemilik produk 1 Desember 2026: enam kolom, kop berlogo, nama
    // ujian dan tahun pelajaran, hari tanggal di atas tabel. Nama pengawas,
    // mata pelajaran, dan tanda tangan diisi tangan, jadi tidak tercetak. Nama
    // siswa juga tidak.
    public function test_operator_mencetak_absen_pengawas_satu_hari(): void
    {
        $this->operator->sekolah->update([
            'alamat' => 'Jl. Galang No. 1, Bekasi',
            'tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp'],
        ]);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', 'DAFTAR HADIR PENGAWAS UJIAN', 'Ujian Akhir Semester · Tahun Pelajaran 2026/2027', 'Jl. Galang No. 1, Bekasi', '/storage/logo/lambang.webp'], false)
            ->assertSeeInOrder(['Hari, tanggal', 'Rabu, 25 November 2026'])
            ->assertSeeInOrder(['<th class="no">NO</th>', '>WAKTU</th>', '>PENGAWAS</th>', '>KELAS</th>', '>RUANG</th>', '>MATA PELAJARAN</th>', '>TTD</th>'], false)
            ->assertSeeInOrder(['07:30 - 09:00', 'XII DKV 1', 'Ruang 3'])
            ->assertDontSee('Matematika')
            ->assertDontSee('Siti Rahma')
            ->assertDontSee('DAFTAR HADIR PESERTA UJIAN');

        $this->assertSame(
            [['nomor' => 1, 'waktu' => '07:30 - 09:00', 'ruang' => 'Ruang 3', 'kelas' => [['nama' => 'XII DKV 1', 'bagian' => null]]]],
            $balasan->viewData('kelompok')[0]['baris']->all(),
        );
    }

    private function kelasSepuluh(string $nama = 'X TKJ 1'): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'tingkat' => 10,
        ]);
    }

    // Dibagi per jenjang, bukan per jam, keputusan pemilik produk 1 Desember
    // 2026. Baris pemisah berisi jenjangnya, urut X dulu, dan nomornya
    // berjalan terus sepanjang hari.
    public function test_dibagi_per_jenjang_dengan_nomor_berlanjut(): void
    {
        $sepuluh = $this->kelasSepuluh();
        $this->ruangLain('Ruang 9', today()->setTime(10, 0), null, $sepuluh);
        $this->ruangLain('Ruang 2', $this->pagi->copy());

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('Pukul');

        $kelompok = $balasan->viewData('kelompok');

        $this->assertSame(['Kelas X', 'Kelas XII'], $kelompok->pluck('nama')->all());
        $this->assertSame([['nomor' => 1, 'waktu' => '10:00 - 11:30', 'ruang' => 'Ruang 9', 'kelas' => [['nama' => 'X TKJ 1', 'bagian' => null]]]], $kelompok[0]['baris']->all());
        $this->assertSame(['Ruang 2', 'Ruang 3'], $kelompok[1]['baris']->pluck('ruang')->all());
        $this->assertSame([2, 3], $kelompok[1]['baris']->pluck('nomor')->all());
    }

    // Satu ruang satu baris seharian selama kelasnya sama, jamnya dari mulai
    // pertama sampai selesai terakhir, sesuai gambar contoh pemilik produk 1
    // Desember 2026. Jeda istirahat ikut masuk rentang.
    public function test_kelas_yang_sama_seharian_jadi_satu_baris(): void
    {
        $this->ruangLain('Ruang 3', today()->setTime(10, 0));

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('07:30 - 11:30')
            ->assertDontSee('10:00 - 11:30');

        $this->assertSame(
            [['nomor' => 1, 'waktu' => '07:30 - 11:30', 'ruang' => 'Ruang 3', 'kelas' => [['nama' => 'XII DKV 1', 'bagian' => null]]]],
            $balasan->viewData('kelompok')[0]['baris']->all(),
        );
    }

    // Ruang yang di jam berikutnya dipakai kelas lain jadi baris sendiri,
    // bersebelahan dengan baris ruang itu yang pertama.
    public function test_ruang_dipakai_kelas_lain_di_jam_berikutnya_jadi_baris_sendiri(): void
    {
        $tkj = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII TKJ 1',
            'tingkat' => 12,
        ]);
        $this->ruangLain('Ruang 3', today()->setTime(10, 0), null, $tkj);

        $baris = $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('kelompok')[0]['baris'];

        $this->assertSame(
            [[1, '07:30 - 09:00', 'Ruang 3', 'XII DKV 1'], [2, '10:00 - 11:30', 'Ruang 3', 'XII TKJ 1']],
            $baris->map(fn ($satu) => [$satu['nomor'], $satu['waktu'], $satu['ruang'], $satu['kelas'][0]['nama']])->all(),
        );
    }

    // Ruang campur jenjang masuk jenjang terkecil siswanya, sama dengan tab
    // jenjang daftar hadir siswa. Satu kelompok saja tanpa baris pemisah.
    public function test_ruang_campur_jenjang_masuk_jenjang_terkecil(): void
    {
        $this->tempatkan('Budi', null, $this->sesi, $this->kelasSepuluh());

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();
        $kelompok = $balasan->viewData('kelompok');

        $this->assertSame(['Kelas X'], $kelompok->pluck('nama')->all());
        $this->assertSame(['X TKJ 1', 'XII DKV 1'], array_column($kelompok[0]['baris'][0]['kelas'], 'nama'));
        $this->assertStringNotContainsString('class="pemisah"', $balasan->getContent());
    }

    // Mendatar, satu lembar kalau barisnya masih lega (paling pendek 7 mm),
    // selain itu dua lembar dengan baris selega mungkin, paling tinggi 9 mm.
    public function test_tinggi_baris_lega_dulu_lalu_dua_lembar(): void
    {
        $tinggi = function (int $tambahan) {
            foreach (range(1, $tambahan) as $nomor) {
                $this->ruangLain('Ruang '.($nomor + 10 + $this->ruangTambahan), $this->pagi->copy());
            }
            $this->ruangTambahan += $tambahan;

            return $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('tinggiBaris');
        };

        // 1 baris, 18 baris (satu lembar), 40 baris (dua lembar).
        $this->assertEqualsWithDelta(9, $this->actingAs($this->operator)->get($this->alamat())->viewData('tinggiBaris'), 0.001);
        $this->assertEqualsWithDelta(8.1, $tinggi(17), 0.001);
        $this->assertEqualsWithDelta(7.9, $tinggi(22), 0.001);
    }

    // Baris yang kelasnya terlipat dua baris lebih tinggi, jadi baris lain
    // dirapatkan supaya jumlahnya tetap muat. Mata pelajaran kosong, jadi
    // nama mapel yang panjang tidak ikut dihitung.
    public function test_baris_terlipat_membuat_baris_lain_dirapatkan(): void
    {
        $panjang = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DESAIN KOMUNIKASI VISUAL 1',
            'tingkat' => 12,
        ]);
        $mapelPanjang = Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kode' => 'PAI',
            'nama' => 'Pendidikan Agama Islam dan Budi Pekerti, Pendidikan Agama Kristen',
        ]);
        $paket = $this->buatPaketDraf(['mapel_id' => $mapelPanjang->id, 'status' => 'terkunci']);

        // 18 baris, enam di antaranya berkelas panjang. Tanpa itu 8,1 mm
        // (lihat tes sebelumnya). Kalau mapel panjang ikut dihitung, semua
        // baris terlipat dan lembarnya jadi dua.
        foreach (range(1, 17) as $nomor) {
            $this->ruangLain('Ruang '.($nomor + 10), $this->pagi->copy(), $paket, $nomor <= 6 ? $panjang : null);
        }

        $this->assertEqualsWithDelta(7.5, $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('tinggiBaris'), 0.001);
    }

    private int $ruangTambahan = 0;

    // Ruang gabungan dua mapel tetap satu baris, dan nama mapelnya tidak
    // tercetak karena kolomnya diisi pengawas.
    public function test_ruang_campur_dua_mapel_tetap_satu_baris_tanpa_nama_mapel(): void
    {
        $this->tempatkan('Budi', $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']), $this->sesi);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('Bahasa Indonesia')
            ->assertDontSee('Matematika');

        $this->assertSame([['nomor' => 1, 'waktu' => '07:30 - 09:00', 'ruang' => 'Ruang 3', 'kelas' => [['nama' => 'XII DKV 1', 'bagian' => null]]]], $balasan->viewData('kelompok')[0]['baris']->all());
    }

    // Kelas yang dipecah ke dua ruang di jam yang sama ditandai (1) dan (2)
    // dan ditebalkan, keputusan pemilik produk 1 Desember 2026. Nomornya
    // menurut absen terkecil di ruang itu, bukan nama ruang: Ruang 9 berisi
    // absen 1, jadi (1), walaupun Ruang 2 urut lebih dulu.
    public function test_kelas_dipecah_dua_ruang_ditandai_menurut_absen(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $sembilan = $this->ruangLain('Ruang 9', $this->pagi->copy(), null, $farmasi);
        $this->tempatkan('Ani', null, $sembilan, $farmasi);
        $dua = $this->ruangLain('Ruang 2', $this->pagi->copy(), null, $farmasi);
        $this->tempatkan('Zaki', null, $dua, $farmasi);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('<strong>X FARMASI A (1)</strong>', false)
            ->assertSee('<strong>X FARMASI A (2)</strong>', false);

        $baris = $balasan->viewData('kelompok')[0]['baris'];

        $this->assertSame(['Ruang 2', 'Ruang 9'], $baris->pluck('ruang')->all());
        $this->assertSame([['nama' => 'X FARMASI A', 'bagian' => 2]], $baris[0]['kelas']);
        $this->assertSame([['nama' => 'X FARMASI A', 'bagian' => 1]], $baris[1]['kelas']);
    }

    // Ruang yang namanya sama dengan kelasnya selalu (1), walaupun absen
    // terkecil duduk di ruang lain. Pemilik produk bingung melihat XI LAYKES A
    // (2) di ruang XI LAYKES A, 1 Desember 2026.
    public function test_ruang_bernama_kelas_itu_selalu_bagian_satu(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $sendiri = $this->ruangLain('X FARMASI A', $this->pagi->copy(), null, $farmasi);
        $this->tempatkan('Zaki', null, $sendiri, $farmasi);
        $lab = $this->ruangLain('Lab 1', $this->pagi->copy(), null, $farmasi);
        $this->tempatkan('Ani', null, $lab, $farmasi);

        $baris = $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('kelompok')[0]['baris'];

        $this->assertSame(['X FARMASI A', 'Lab 1'], $baris->pluck('ruang')->all());
        $this->assertSame([['nama' => 'X FARMASI A', 'bagian' => 1]], $baris[0]['kelas']);
        $this->assertSame([['nama' => 'X FARMASI A', 'bagian' => 2]], $baris[1]['kelas']);
    }

    // Siswa yang pindah ruang karena ujian mapel lain di jam yang sama,
    // misalnya Agama Kristen, bukan hasil Bagi kelas, jadi tanpa tanda.
    public function test_pindah_ruang_untuk_mapel_lain_tidak_ditandai(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $sendiri = $this->ruangLain('X FARMASI A', $this->pagi->copy(), null, $farmasi);
        $this->tempatkan('Zaki', null, $sendiri, $farmasi);
        $this->ruangLain('Ruang 9', $this->pagi->copy(), $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']), $farmasi);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('<strong>X FARMASI A', false);

        $this->assertSame([[null], [null]], $balasan->viewData('kelompok')[0]['baris']->map(fn ($satu) => array_column($satu['kelas'], 'bagian'))->all());
    }

    // Ruang tempat empat siswa kelas itu mengerjakan ujian utamanya. Siswa
    // pertama dibuat ruangLain, sisanya tempatkan.
    private function ruangKelas(string $ruangan, Kelas $kelas, int $jumlah = 4): SesiUjian
    {
        $sesi = $this->ruangLain($ruangan, $this->pagi->copy(), null, $kelas);

        foreach (range(2, $jumlah) as $ke) {
            $this->tempatkan('Siswa '.$kelas->nama.' '.$ke, null, $sesi, $kelas);
        }

        return $sesi;
    }

    // Kelas hanya ditulis di ruang tempat operator menaruhnya, keputusan
    // pemilik produk 1 Desember 2026. Rina dari X FARMASI A yang ujian agama
    // lain di ruang X FARMASI A tidak membuat kelasnya tertulis di sana, karena
    // teman sekelasnya mengerjakan ujian utamanya di X TLM.
    public function test_kelas_hanya_ditulis_di_ruang_ujian_utamanya(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $this->ruangKelas('X TLM', $farmasi);
        $ruangFarmasi = $this->ruangKelas('X FARMASI A', $this->kelasSepuluh('X LAYKES A'));
        $this->tempatkan('Rina', $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']), $ruangFarmasi, $farmasi);

        $baris = $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('kelompok')[0]['baris'];

        $this->assertSame(
            [['X FARMASI A', ['X LAYKES A']], ['X TLM', ['X FARMASI A']]],
            $baris->map(fn ($satu) => [$satu['ruang'], array_column($satu['kelas'], 'nama')])->all(),
        );
    }

    // Ruang yang isinya hanya siswa ujian lain, misalnya Lab 1 khusus agama
    // lain, tetap menulis kelas mereka supaya kolom Kelas tidak kosong.
    public function test_ruang_berisi_siswa_ujian_lain_saja_tetap_menulis_kelasnya(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $laykes = $this->kelasSepuluh('X LAYKES A');
        $this->ruangKelas('X FARMASI A', $farmasi);
        $this->ruangKelas('X LAYKES A', $laykes);

        $agama = $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $lab = $this->ruangLain('Lab 1', $this->pagi->copy(), $agama, $farmasi);
        $this->tempatkan('Sinta', $agama, $lab, $laykes);

        $baris = $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('kelompok')[0]['baris'];

        $this->assertSame(
            [['X FARMASI A', ['X FARMASI A']], ['X LAYKES A', ['X LAYKES A']], ['Lab 1', ['X FARMASI A', 'X LAYKES A']]],
            $baris->map(fn ($satu) => [$satu['ruang'], array_column($satu['kelas'], 'nama')])->all(),
        );
    }

    // Tanda dihitung per jam: kelas yang dibagi pukul 07:30 tetapi utuh pukul
    // 10:00 di ruang yang sama hanya bertanda di baris 07:30.
    public function test_tanda_bagi_kelas_hanya_di_jam_yang_dibagi(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $this->ruangLain('X FARMASI A', $this->pagi->copy(), null, $farmasi);
        $this->ruangLain('Ruang 9', $this->pagi->copy(), null, $farmasi);

        $siang = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'X FARMASI A · 10:00',
            'ruangan' => 'X FARMASI A',
            'jadwal_mulai' => today()->setTime(10, 0),
            'jadwal_selesai' => today()->setTime(11, 30),
        ]);
        $paketSiang = $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        foreach ($farmasi->siswa as $siswa) {
            $siang->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $paketSiang->id, 'status' => 'belum_masuk']);
        }

        $baris = $this->actingAs($this->operator)->get($this->alamat())->assertOk()->viewData('kelompok')[0]['baris'];

        $this->assertSame(
            [['07:30 - 09:00', 'X FARMASI A', 1], ['10:00 - 11:30', 'X FARMASI A', null], ['07:30 - 09:00', 'Ruang 9', 2]],
            $baris->map(fn ($satu) => [$satu['waktu'], $satu['ruang'], $satu['kelas'][0]['bagian']])->all(),
        );
    }

    // Kelas utuh yang pindah ruang di jam lain bukan dipecah, jadi tanpa tanda.
    public function test_kelas_utuh_pindah_ruang_di_jam_lain_tidak_ditandai(): void
    {
        $farmasi = $this->kelasSepuluh('X FARMASI A');
        $this->ruangLain('Ruang 9', $this->pagi->copy(), null, $farmasi);

        $siang = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Lab 1 · 10:00',
            'ruangan' => 'Lab 1',
            'jadwal_mulai' => today()->setTime(10, 0),
            'jadwal_selesai' => today()->setTime(11, 30),
        ]);
        $siswa = $farmasi->siswa()->first();
        $siang->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci'])->id,
            'status' => 'belum_masuk',
        ]);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('<strong>X FARMASI A', false);

        $farmasiBaris = $balasan->viewData('kelompok')[0]['baris'];

        $this->assertSame(['Lab 1', 'Ruang 9'], $farmasiBaris->pluck('ruang')->all());
        $this->assertSame([null, null], $farmasiBaris->map(fn ($satu) => $satu['kelas'][0]['bagian'])->all());
    }

    // Ulangan harian dijaga gurunya sendiri, ruang tanpa siswa tidak punya
    // yang diawasi, hari lain bukan hari ini, dan sekolah lain bukan urusan.
    public function test_ruang_ulangan_kosong_hari_lain_dan_sekolah_lain_tidak_ikut(): void
    {
        $this->ruangLain('Ruang 6', today()->addDay()->setTime(7, 30));
        $this->ruangLain('Ruang 7', $this->pagi->copy(), $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']));
        SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ruang 8 · 07:30',
            'ruangan' => 'Ruang 8',
            'jadwal_mulai' => $this->pagi,
            'jadwal_selesai' => $this->pagi->copy()->addMinutes(90),
        ]);

        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahun = TahunAjaran::create(['sekolah_id' => $tetangga->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $lain = SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'Ruang Tetangga',
            'ruangan' => 'Ruang Tetangga',
            'jadwal_mulai' => $this->pagi,
            'jadwal_selesai' => $this->pagi->copy()->addMinutes(90),
        ]);
        $lain->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();

        $this->assertSame(['Ruang 3'], $balasan->viewData('kelompok')->flatMap(fn ($satu) => $satu['baris']->pluck('ruang'))->all());
    }

    public function test_hanya_operator_yang_boleh_mencetak(): void
    {
        $this->actingAs($this->guru)->get($this->alamat())->assertForbidden();
    }

    public function test_tanggal_yang_tidak_ada_dibalas_tidak_ditemukan(): void
    {
        $this->actingAs($this->operator)->get($this->alamat('2026-02-31'))->assertNotFound();
    }
}
