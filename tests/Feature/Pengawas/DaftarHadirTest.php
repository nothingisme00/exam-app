<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\TutupSesi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Daftar hadir kertas ditandatangani siswa dan pengawas lalu diarsipkan.
// Dicetak sebelum sesi dibuka, kolom kehadirannya kosong untuk diisi tangan.
// Dicetak sesudahnya, yang tidak dicentang pengawas sudah tertulis.
class DaftarHadirTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    private function alamat(): string
    {
        return '/pengawas/sesi/'.$this->sesi->id.'/daftar-hadir';
    }

    // Kolomnya keputusan pemilik produk 30 September 2026: Nomor, Username,
    // Nama, Kelas, Tanda tangan, Keterangan. Mapel dan sesi ditulis sekali di
    // atas tabel sejak 9 Oktober 2026, bukan kolom. Ruang di baris sendiri dan
    // jam bergaris sejak 27 November 2026, supaya nama ruang gabungan tidak
    // terlipat. Di hari yang sama Username diganti NISN, karena username
    // separuh kunci masuk siswa dan kertas ini beredar di ruang.
    public function test_daftar_hadir_memuat_siswa_ruang_itu(): void
    {
        $this->siswa->forceFill(['nomor_induk' => '0099887766'])->save();
        $jam = $this->sesi->jadwal_mulai->format('H:i').' - '.$this->sesi->jadwal_selesai->format('H:i');

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('DAFTAR HADIR PESERTA UJIAN')
            ->assertSeeInOrder(['Mata pelajaran', 'Matematika', 'Pukul', $jam, 'Ruang', 'Ruang 3'])
            ->assertDontSee(' sampai ')
            ->assertSeeInOrder(['Nomor', 'NISN', 'Nama', 'Kelas', 'Tanda tangan', 'Keterangan'])
            ->assertSeeInOrder(['0099887766', 'Siti Rahma', 'XII DKV 1'])
            ->assertDontSee('Username')
            ->assertDontSee($this->siswa->identitas);
    }

    // Sesi 1 untuk semua ruang yang mulai pukul 07:30, Sesi 2 untuk yang
    // mulai pukul 10:00. Ruang lain di jam yang sama tidak menambah nomor.
    public function test_nomor_sesi_mengikuti_urutan_jam_mulai_hari_itu(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();

        $sebelah = $this->ruangLain('Ruang 4', $pagi->copy());
        $siang = $this->ruangLain('Ruang 5', today()->setTime(10, 0));

        foreach ([[$this->sesi, 1], [$sebelah, 1], [$siang, 2]] as [$sesi, $nomor]) {
            $this->actingAs($this->operator)->get('/pengawas/sesi/'.$sesi->id.'/daftar-hadir')
                ->assertOk()
                ->assertViewHas('ruang', fn ($ruang) => $ruang[0]['nomorSesi'] === $nomor);
        }
    }

    public function test_kop_daftar_hadir_membawa_logo_sekolah(): void
    {
        $this->operator->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp']]);

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('/storage/logo/lambang.webp');
    }

    // Kop lebih padat sejak 28 November 2026: logo kedua di kiri, nama ujian
    // dan tahun pelajaran, lalu alamat yang diisi operator. Ruang tebal.
    public function test_kop_membawa_ujian_tahun_pelajaran_alamat_dan_logo_kedua(): void
    {
        $this->operator->sekolah->update([
            'alamat' => 'Jl. Galang No. 1, Bekasi',
            'tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp'],
        ]);

        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', 'DAFTAR HADIR PESERTA UJIAN', 'Ujian Akhir Semester · Tahun Pelajaran 2026/2027', 'Jl. Galang No. 1, Bekasi', '/storage/logo/lambang.webp'], false)
            ->assertSee('<strong>Ruang 3</strong>', false);
    }

    public function test_kop_tanpa_alamat_dan_logo_kedua_tetap_tercetak(): void
    {
        $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSee('Ujian Akhir Semester · Tahun Pelajaran 2026/2027', false)
            ->assertDontSee('class="alamat"', false)
            ->assertDontSee('<img', false);
    }

    public function test_sebelum_sesi_dibuka_kolom_kehadiran_masih_kosong(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();
        $this->peserta->forceFill(['hadir' => false])->save();

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertDontSee('Tidak hadir</td>', false);

        $lembar = $this->lembar($balasan);
        $this->assertNull($lembar[0]['hadir']);
        $this->assertNull($lembar[0]['tidakHadir']);
    }

    public function test_sesudah_dibuka_yang_tidak_dicentang_sudah_tertulis(): void
    {
        $andi = $this->tempatkan('Andi Saputra');
        $andi->forceFill(['hadir' => false])->save();

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Andi Saputra', 'Tidak hadir'])
            ->assertSeeTextInOrder([
                'Jumlah peserta yang seharusnya hadir', '2 orang',
                'Jumlah peserta yang tidak hadir', '1 orang',
                'Jumlah peserta hadir', '1 orang',
            ]);

        $lembar = $this->lembar($balasan);
        $this->assertSame([2, 1, 1], [$lembar[0]['jumlah'], $lembar[0]['hadir'], $lembar[0]['tidakHadir']]);
    }

    public function test_nama_pengawas_tercetak(): void
    {
        $this->actingAs($this->operator)->get($this->alamat())->assertSee('('.$this->guru->nama.')');
    }

    public function test_guru_yang_bukan_pengawas_ruang_itu_ditolak(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->get($this->alamat())->assertForbidden();
    }

    public function test_pengawas_lewat_link_di_luar_jam_tugas_ditolak(): void
    {
        $pengawas = $this->pengawasDariLink();

        $this->actingAs($pengawas)->get($this->alamat())->assertOk();

        // Pengawasnya memegang ruang sampai ruangnya tertutup sendiri.
        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(TutupSesi::JEDA_MENIT + 1));

        $this->actingAs($pengawas)->get($this->alamat())->assertForbidden();
    }

    // Daftar hadir sekolah biasanya per mapel yang diujikan, keputusan pemilik
    // produk 18 November 2026. Ruang gabungan dua mapel jadi dua lembar, tiap
    // lembar dengan nomor, jumlah, dan tanda tangan pengawasnya sendiri.
    public function test_ruang_dua_mapel_jadi_dua_lembar(): void
    {
        $bahasa = $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']);
        $this->tempatkan('Andi Saputra', $bahasa);
        $this->tempatkan('Budi Santoso', $bahasa);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();

        $lembar = $this->lembar($balasan);
        $this->assertSame(
            [['Bahasa Indonesia', 2], ['Matematika', 1]],
            $lembar->map(fn ($satu) => [$satu['mapel'], $satu['jumlah']])->all(),
        );
        $balasan->assertSeeTextInOrder([
            'Bahasa Indonesia', 'Andi Saputra', 'Budi Santoso', 'Pengawas',
            'Matematika', 'Siti Rahma', 'Pengawas',
        ]);
        $this->assertSame(2, substr_count($balasan->getContent(), 'class="lembar"'));
    }

    // Dua kelas satu mapel tetap selembar, kolom Kelas yang membedakannya.
    public function test_dua_kelas_satu_mapel_tetap_selembar(): void
    {
        $kelasLain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DKV 2',
            'tingkat' => 12,
        ]);
        $andi = $this->tempatkan('Andi Saputra');
        $this->kelas->siswa()->detach($andi->siswa_id);
        $kelasLain->siswa()->attach($andi->siswa_id, ['nomor_absen' => 1]);

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Siti Rahma', 'XII DKV 1', 'Andi Saputra', 'XII DKV 2']);

        $this->assertCount(1, $this->lembar($balasan));

        // Kelas yang duduk di ruang itu ditulis di atas tabel, permintaan
        // pemilik produk 28 November 2026, karena nama ruang bisa Lab 1 atau
        // ruang campur jenjang.
        $this->assertSame('XII DKV 1, XII DKV 2', $this->lembar($balasan)->first()['kelas']);
        $balasan->assertSeeInOrder(['Ruang', 'Kelas', '<strong>XII DKV 1, XII DKV 2</strong>', 'Nomor'], false);
    }

    // Nomor di papan pantau dihitung lewat localeCompare yang tidak membedakan
    // huruf besar. Lembar cetak dan urutan papan dulu memakai pembanding bawaan
    // PHP, jadi ANDI SAPUTRA mendahului Ahmad Fauzi dan nomornya tertukar.
    // Database tes berurutan C, jadi tes ini juga menjaga nomor absen tidak
    // dihitung database, yang menaruh huruf besar lebih dulu.
    public function test_urutan_nama_tidak_membedakan_huruf_besar(): void
    {
        $this->tempatkan('ANDI SAPUTRA');
        $this->tempatkan('Ahmad Fauzi');
        $this->kosongkanNomorAbsen();

        $balasan = $this->actingAs($this->operator)->get($this->alamat())
            ->assertOk()
            ->assertSeeInOrder(['Ahmad Fauzi', 'ANDI SAPUTRA', 'Siti Rahma']);

        $this->assertSame([1, 2, 3], $this->lembar($balasan)->first()['peserta']->pluck('absen')->all());

        $papan = $this->actingAs($this->operator)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau');

        $this->assertSame(['Ahmad Fauzi', 'ANDI SAPUTRA', 'Siti Rahma'], array_column($papan->json('peserta'), 'nama'));
        $this->assertSame([1, 2, 3], array_column($papan->json('peserta'), 'absen'));
    }

    // Nomor daftar hadir ikut baris buku absen seisi kelas, keputusan pemilik
    // produk 30 November 2026. Dulu lembar tiap mapel bernomor ulang dari 1,
    // jadi kelas yang dibagi di absen 15 tertulis sampai 14 kalau satu siswa
    // di baris itu ujian mapel lain, misalnya agama.
    public function test_nomor_ikut_baris_buku_absen_walaupun_mapelnya_lain(): void
    {
        $andi = $this->tempatkan('Andi Saputra');
        $budi = $this->tempatkan('Budi Santoso', $this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id, 'status' => 'terkunci']));
        $citra = $this->tempatkan('Citra Lestari');
        $this->kosongkanNomorAbsen();

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();

        $this->assertSame(
            [['Bahasa Indonesia', [2]], ['Matematika', [1, 3, 4]]],
            $this->lembar($balasan)->map(fn ($satu) => [$satu['mapel'], $satu['peserta']->pluck('absen')->all()])->all(),
        );
        $balasan->assertSeeInOrder(['<td class="no">2</td>', 'Budi Santoso', '<td class="no">1</td>', 'Andi Saputra', '<td class="no">3</td>', 'Citra Lestari'], false);

        $papan = collect($this->actingAs($this->operator)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->json('peserta'))
            ->pluck('absen', 'id');

        $this->assertSame([1, 2, 3, 4], [$papan[$andi->id], $papan[$budi->id], $papan[$citra->id], $papan[$this->peserta->id]]);
    }

    // Ruang kedua kelas yang dibagi melanjutkan nomor ruang pertama.
    public function test_ruang_kedua_melanjutkan_nomor_absen(): void
    {
        $kedua = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ruang 4',
            'ruangan' => 'Ruang 4',
            'jadwal_mulai' => $this->sesi->jadwal_mulai,
            'jadwal_selesai' => $this->sesi->jadwal_selesai,
        ]);
        $this->tempatkan('Andi Saputra', sesi: $kedua);
        $this->tempatkan('Budi Santoso', sesi: $kedua);
        $this->tempatkan('Citra Lestari');
        $this->kosongkanNomorAbsen();

        $balasan = $this->actingAs($this->operator)->get($this->alamat())->assertOk();

        $this->assertSame([3, 4], $this->lembar($balasan)->first()['peserta']->pluck('absen')->all());
        $balasan->assertSeeInOrder(['<td class="no">3</td>', 'Citra Lestari', '<td class="no">4</td>', 'Siti Rahma'], false);
    }

    // Siswa hasil impor tidak punya nomor absen, jadi barisnya urut nama.
    private function kosongkanNomorAbsen(): void
    {
        DB::table('anggota_kelas')->where('kelas_id', $this->kelas->id)->update(['nomor_absen' => null]);
    }

    // Operator mencetak semua ruang satu hari sebelum ujian, supaya kertasnya
    // sudah beredar selagi pengawas mencentang. Keputusan pemilik produk 22
    // November 2026. Urut jam lalu ruang, tanpa ruang ulangan harian, ruang
    // kosong, hari lain, dan sekolah lain.
    public function test_operator_mencetak_semua_ruang_satu_hari(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();

        $sebelah = $this->ruangLain('Ruang 2', $pagi->copy());
        $siang = $this->ruangLain('Ruang 1', today()->setTime(10, 0));
        $this->ruangLain('Ruang 6', today()->addDay()->setTime(7, 30));
        $this->ruangLain('Ruang 7', $pagi->copy(), $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']));
        SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ruang 8 · 07:30',
            'ruangan' => 'Ruang 8',
            'jadwal_mulai' => $pagi,
            'jadwal_selesai' => $pagi->copy()->addMinutes(90),
        ]);
        $this->ruangSekolahLain($pagi->copy());

        $balasan = $this->actingAs($this->operator)->get('/pengawas/daftar-hadir/'.today()->toDateString())
            ->assertOk()
            ->assertViewHas('judul', 'Daftar hadir '.today()->translatedFormat('l, j F Y'))
            ->assertSee('3 peserta, 3 lembar');

        $this->assertSame(
            [$sebelah->id, $this->sesi->id, $siang->id],
            $balasan->viewData('ruang')->map(fn ($satu) => $satu['sesi']->id)->all(),
        );
        $this->assertSame(3, substr_count($balasan->getContent(), 'class="lembar"'));
    }

    // Ruang di jam yang sama urut jenjang dulu, lalu ruang tanpa jenjang,
    // keputusan pemilik produk 30 November 2026. Database laptop mengurutkan
    // huruf mentah, jadi tanpa urut jenjang 10 A tercetak sebelum 9 A.
    public function test_cetak_sehari_ruang_di_jam_yang_sama_urut_jenjang(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();

        $sepuluh = $this->ruangLain('10 A', $pagi->copy());
        $sembilan = $this->ruangLain('9 A', $pagi->copy());

        $balasan = $this->actingAs($this->operator)->get('/pengawas/daftar-hadir/'.today()->toDateString())->assertOk();

        $this->assertSame(
            [$sembilan->id, $sepuluh->id, $this->sesi->id],
            $balasan->viewData('ruang')->map(fn ($satu) => $satu['sesi']->id)->all(),
        );
    }

    // Tab jenjang di halaman cetak, keputusan pemilik produk 1 Desember 2026,
    // supaya operator mencetak Kelas X dulu lalu XI. Berupa alamat, jadi yang
    // tercetak memang hanya ruang yang dipilih.
    public function test_cetak_sehari_bisa_dipilih_per_jenjang(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();
        $sepuluh = $this->ruangLain('Ruang 1', $pagi->copy(), null, $this->kelasSepuluh());
        $siang = $this->ruangLain('Ruang 2', today()->setTime(10, 0));
        $alamat = '/pengawas/daftar-hadir/'.today()->toDateString();

        $semua = $this->actingAs($this->operator)->get($alamat)->assertOk();
        $this->assertSame([$sepuluh->id, $this->sesi->id, $siang->id], $this->idRuang($semua));
        $this->assertSame(['Jenjang' => ['Semua', 'Kelas X', 'Kelas XII']], $this->labelTab($semua));
        $this->assertSame([3, 1, 2], array_column($semua->viewData('tab')[0]['pilihan'], 'lembar'));

        $x = $this->get($alamat.'?jenjang=10')->assertOk()
            ->assertViewHas('judul', 'Daftar hadir '.today()->translatedFormat('l, j F Y').' Kelas X');
        $this->assertSame([$sepuluh->id], $this->idRuang($x));
        $pilihan = $x->viewData('tab')[0]['pilihan'];
        $this->assertSame([false, true, false], array_column($pilihan, 'aktif'));
        $this->assertStringNotContainsString('jenjang=', $pilihan[0]['alamat']);
        $this->assertStringContainsString('jenjang=12', $pilihan[2]['alamat']);

        // Pilihan yang tidak ada dianggap Semua.
        $this->assertSame($this->idRuang($semua), $this->idRuang($this->get($alamat.'?jenjang=9')));
        $this->assertSame($this->idRuang($semua), $this->idRuang($this->get($alamat.'?jenjang[]=10')));
    }

    // Tab Hari pindah ke hari ujian lain dengan jenjang yang sama, pilihan
    // pemilik produk 1 Desember 2026. Tiap hari tetap dicetak sendiri. Hari
    // yang sudah lewat hanya ikut kalau sedang dibuka.
    public function test_tab_hari_pindah_ke_hari_ujian_lain(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();
        $this->ruangLain('Ruang 3', $pagi->copy()->addDay());
        $this->ruangLain('Ruang 3', $pagi->copy()->subDay());
        $this->ruangLain('Ruang 7', $pagi->copy()->addDays(2), $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']));
        $this->ruangSekolahLain($pagi->copy()->addDays(3));
        $label = fn (Carbon $hari) => $hari->translatedFormat('l, j M');
        $besok = today()->addDay()->toDateString();

        $hariIni = $this->actingAs($this->operator)->get('/pengawas/daftar-hadir/'.today()->toDateString().'?jenjang=12')->assertOk();
        $this->assertSame(['Hari' => [$label(today()), $label(today()->addDay())]], $this->labelTab($hariIni));
        $pilihan = $hariIni->viewData('tab')[0]['pilihan'];
        $this->assertSame([true, false], array_column($pilihan, 'aktif'));
        $this->assertStringEndsWith('/pengawas/daftar-hadir/'.$besok.'?jenjang=12', $pilihan[1]['alamat']);

        $kemarin = $this->get('/pengawas/daftar-hadir/'.today()->subDay()->toDateString())->assertOk();
        $this->assertSame([$label(today()->subDay()), $label(today()), $label(today()->addDay())], $this->labelTab($kemarin)['Hari']);
        $this->assertStringEndsWith('/pengawas/daftar-hadir/'.$besok, $kemarin->viewData('tab')[0]['pilihan'][2]['alamat']);
    }

    // Lembar berisi dua jenjang di mapel yang sama masuk tab jenjang
    // terkecilnya saja, supaya mencetak X, XI, XII berurutan tidak
    // menggandakan kertas.
    public function test_lembar_campur_jenjang_masuk_tab_jenjang_terkecil(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();
        $this->tempatkan('Andi Saputra', null, null, $this->kelasSepuluh());
        $sebelah = $this->ruangLain('Ruang 2', $pagi->copy());
        $alamat = '/pengawas/daftar-hadir/'.today()->toDateString();

        $this->actingAs($this->operator);

        $this->assertSame([$this->sesi->id], $this->idRuang($this->get($alamat.'?jenjang=10')));
        $this->assertSame([$sebelah->id], $this->idRuang($this->get($alamat.'?jenjang=12')));
    }

    // Cetak satu ruang untuk semua hari tidak mendapat tab Hari, karena
    // halamannya memang berisi semua hari ruang itu.
    public function test_cetak_satu_ruang_semua_hari_tanpa_tab_hari(): void
    {
        $pagi = today()->setTime(7, 30);
        $this->sesi->forceFill(['jadwal_mulai' => $pagi, 'jadwal_selesai' => $pagi->copy()->addMinutes(90)])->save();
        $this->ruangLain('Ruang 3', today()->setTime(10, 0));
        $this->ruangLain('Ruang 3', $pagi->copy()->addDay());

        $this->actingAs($this->operator)->get('/pengawas/sesi/'.$this->sesi->id.'/daftar-hadir/semua-hari')
            ->assertOk()
            ->assertViewHas('tab', []);
    }

    // Satu ruang untuk setiap hari ujiannya, mulai tanggal jadwal yang dibuka,
    // supaya lembar UTS bulan lalu di ruang yang sama tidak ikut tercetak.
    public function test_operator_mencetak_satu_ruang_untuk_semua_hari(): void
    {
        $besok = $this->ruangLain('Ruang 3', $this->sesi->jadwal_mulai->copy()->addDay());
        $lusa = $this->ruangLain('Ruang 3', $this->sesi->jadwal_mulai->copy()->addDays(2));
        $this->ruangLain('Ruang 3', $this->sesi->jadwal_mulai->copy()->subDays(30));
        $this->ruangLain('Ruang 4', $this->sesi->jadwal_mulai->copy()->addDay());

        $ruangDari = fn (SesiUjian $sesi) => $this->actingAs($this->operator)
            ->get('/pengawas/sesi/'.$sesi->id.'/daftar-hadir/semua-hari')
            ->assertOk()
            ->assertViewHas('judul', 'Daftar hadir Ruang 3')
            ->viewData('ruang')
            ->map(fn ($satu) => $satu['sesi']->id)
            ->all();

        $this->assertSame([$this->sesi->id, $besok->id, $lusa->id], $ruangDari($this->sesi));
        $this->assertSame([$besok->id, $lusa->id], $ruangDari($besok));
    }

    // Pengawas cukup mencetak ruangnya sendiri.
    public function test_cetak_sekaligus_hanya_untuk_operator(): void
    {
        $semuaHari = '/pengawas/sesi/'.$this->sesi->id.'/daftar-hadir/semua-hari';
        $sehari = '/pengawas/daftar-hadir/'.today()->toDateString();

        foreach ([$this->guru, $this->pengawasDariLink()] as $orang) {
            $this->actingAs($orang)->get($sehari)->assertForbidden();
            $this->actingAs($orang)->get($semuaHari)->assertForbidden();
        }
    }

    public function test_tanggal_yang_tidak_ada_ditolak(): void
    {
        $this->actingAs($this->operator)->get('/pengawas/daftar-hadir/2026-02-31')->assertNotFound();
    }

    public function test_hari_tanpa_siswa_menulis_belum_ada(): void
    {
        $this->actingAs($this->operator)->get('/pengawas/daftar-hadir/'.today()->addDays(5)->toDateString())
            ->assertOk()
            ->assertSee('Belum ada siswa di jadwal ini.')
            ->assertDontSee('class="lembar"', false);
    }

    /** Lembar per mapel di ruang pertama yang tercetak. */
    private function lembar(TestResponse $balasan): Collection
    {
        return $balasan->viewData('ruang')[0]['lembar'];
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

    private function kelasSepuluh(): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'X TKJ 1',
            'tingkat' => 10,
        ]);
    }

    /** @return array<int, int> */
    private function idRuang(TestResponse $balasan): array
    {
        return $balasan->viewData('ruang')->map(fn ($satu) => $satu['sesi']->id)->all();
    }

    /** @return array<string, array<int, string>> */
    private function labelTab(TestResponse $balasan): array
    {
        return collect($balasan->viewData('tab'))
            ->mapWithKeys(fn ($baris) => [$baris['label'] => array_column($baris['pilihan'], 'label')])
            ->all();
    }

    private function ruangSekolahLain(Carbon $mulai): void
    {
        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahun = TahunAjaran::create(['sekolah_id' => $tetangga->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'Ruang Tetangga',
            'ruangan' => 'Ruang Tetangga',
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ]);

        $sesi->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);
    }

    private function pengawasDariLink(): Pengguna
    {
        $pengawas = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Pengawas,
            'nama' => 'Pak Andi',
            'identitas' => 'pengawas-uji',
            'kata_sandi' => 'acak-sekali',
        ]);
        $this->sesi->forceFill(['pengawas_id' => $pengawas->id])->save();

        return $pengawas;
    }

    private function tempatkan(string $nama, ?PaketUjian $paket = null, ?SesiUjian $sesi = null, ?Kelas $kelas = null): PesertaUjian
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => '00599'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);

        ($kelas ?? $this->kelas)->siswa()->attach($siswa->id, ['nomor_absen' => 2]);

        return ($sesi ?? $this->sesi)->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => ($paket ?? $this->paket)->id,
            'status' => 'belum_masuk',
        ]);
    }
}
