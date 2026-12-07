<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Satu sesi berarti satu ruang pada satu waktu, bukan satu kelas. Ruang di
// sekolah ini diisi campuran beberapa kelas seperti pola UNBK.
class SesiUjianTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $panitia;

    protected function setUp(): void
    {
        parent::setUp();

        // Tanggal jadwal di berkas ini ditulis tetap, Desember 2026. Tanpa jam
        // yang ditambatkan, tesnya mulai gagal begitu tanggal itu lewat,
        // karena jadwal yang jamnya sudah lewat tidak dihitung lagi. Ketahuan
        // 1 Desember 2026 pukul 11.
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(9, 0));

        $this->siapkanGuru();
        $this->panitia = $this->buatAkun(Peran::Operator, 'panitia');
    }

    public function test_panitia_membuat_sesi_untuk_satu_ruang(): void
    {
        $this->actingAs($this->panitia)->post('/operator/sesi', [
            'ruangan' => 'Ruang 3',
            'pengawas_id' => $this->guru->id,
            'jadwal_mulai' => '2026-12-01 07:30',
            'jadwal_selesai' => '2026-12-01 09:00',
        ])->assertRedirect();

        $sesi = SesiUjian::firstOrFail();

        $this->assertSame('terjadwal', $sesi->status);
        $this->assertSame($this->tahun->id, $sesi->tahun_ajaran_id);
        $this->assertNull($sesi->token, 'Token baru terbit saat pengawas membuka sesi.');
        // Nama tidak ditanyakan sejak 13 Oktober 2026. Jadwal susulan belum
        // punya paket, jadi belum ada jenis ujiannya.
        $this->assertSame('Ruang 3 · 07:30', $sesi->nama);
    }

    public function test_nama_jadwal_mendapat_jenis_ujian_begitu_diisi_siswa(): void
    {
        $sesi = $this->buatSesi();
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $this->paketTerkunci('Paket DKV')->id,
            'siswa_id' => [$siswa[0]->id],
        ]);

        $this->assertSame('UAS · Ruang 3 · '.$sesi->jadwal_mulai->format('H:i'), $sesi->fresh()->nama);
    }

    public function test_nama_jadwal_ikut_berganti_saat_ruang_dan_jam_diubah(): void
    {
        $sesi = $this->buatSesi();
        $this->pesertaDi($sesi, 'belum_masuk');

        $this->actingAs($this->panitia)
            ->put('/operator/sesi/'.$sesi->id, [...$this->isianJadwal($sesi), 'ruangan' => 'Lab 2'])
            ->assertSessionHasNoErrors();

        $this->assertSame('UAS · Lab 2 · 07:30', $sesi->fresh()->nama);
    }

    // Daftar Jadwal ujian dikelompokkan per hari di layar, dan tiap baris
    // menyebut mapel dari paket siswanya.
    public function test_daftar_jadwal_menyebut_hari_jam_dan_mapel(): void
    {
        $sesi = $this->buatSesi();
        $sesi->forceFill(['jadwal_mulai' => '2026-12-01 07:30', 'jadwal_selesai' => '2026-12-01 09:00'])->save();
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma', 'Budi Pratama']);

        $mtk = $this->paketTerkunci('Paket MTK');
        $bin = $this->paketTerkunci('Paket BIN');
        $bin->forceFill(['mapel_id' => $this->mapelLain()->id])->save();

        $pak = $this->paketTerkunci('Paket PAK');
        $pak->forceFill(['mapel_id' => Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAK', 'nama' => 'Pendidikan Agama Kristen', 'agama' => 'Kristen',
        ])->id])->save();

        $tkj = $this->buatKelas('X TKJ 1');
        $tkj->update(['tingkat' => 10]);
        $tamu = $this->isiKelas($tkj, ['Rina Wati', 'Yohanes Putra']);

        // Siswa yang belum punya kelas tahun ini tetap terhitung.
        $lepas = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id, 'peran' => Peran::Siswa, 'nama' => 'Dodi Saputra', 'identitas' => 'dodi12345', 'kata_sandi' => 'rahasia123',
        ]);

        foreach ([[$siswa[0], $mtk], [$siswa[1], $mtk], [$siswa[2], $bin], [$tamu[0], $mtk], [$tamu[1], $pak], [$lepas, $mtk]] as [$orang, $paket]) {
            $sesi->peserta()->create(['siswa_id' => $orang->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
        }

        $this->actingAs($this->panitia)->get('/operator/sesi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/SesiUjian')
                ->where('daftar.0.hari', 'Selasa, 1 Desember 2026')
                ->where('daftar.0.jam', '07:30 - 09:00')
                ->where('daftar.0.mapel', ['Bahasa Indonesia', 'Matematika', 'Pendidikan Agama Kristen'])
                ->where('daftar.0.jumlah_peserta', 6)
                // Isi ruang satu butir per mapel per jenjang kelas siswa sejak
                // 29 November 2026, untuk tabel per jenjang di kartu hari. Mapel
                // agama ditulis nama agamanya, kelasnya hanya siswa isi itu, dan
                // siswa tanpa kelas berjenjang kosong.
                ->where('daftar.0.isi', [
                    ['mapel' => 'Bahasa Indonesia', 'label' => 'Bahasa Indonesia', 'tingkat' => 12, 'siswa' => 1, 'siswa_id' => [$siswa[2]->id], 'kelas' => [['nama' => 'XII DKV 1', 'siswa' => 1]]],
                    ['mapel' => 'Matematika', 'label' => 'Matematika', 'tingkat' => 10, 'siswa' => 1, 'siswa_id' => [$tamu[0]->id], 'kelas' => [['nama' => 'X TKJ 1', 'siswa' => 1]]],
                    ['mapel' => 'Matematika', 'label' => 'Matematika', 'tingkat' => 12, 'siswa' => 2, 'siswa_id' => [$siswa[0]->id, $siswa[1]->id], 'kelas' => [['nama' => 'XII DKV 1', 'siswa' => 2]]],
                    ['mapel' => 'Matematika', 'label' => 'Matematika', 'tingkat' => null, 'siswa' => 1, 'siswa_id' => [$lepas->id], 'kelas' => []],
                    ['mapel' => 'Pendidikan Agama Kristen', 'label' => 'Kristen', 'tingkat' => 10, 'siswa' => 1, 'siswa_id' => [$tamu[1]->id], 'kelas' => [['nama' => 'X TKJ 1', 'siswa' => 1]]],
                ])
                // Untuk Batalkan per jenjang.
                ->where('daftar.0.paket.0.tingkat', 12)
                // Kelas yang duduk di ruang itu, kolom pertama daftar sejak
                // 28 November 2026. Urutannya diatur layar.
                ->where('daftar.0.kelas', fn ($kelas) => collect($kelas)->sortBy('nama')->values()->all()
                    === [['nama' => 'X TKJ 1', 'siswa' => 2], ['nama' => 'XII DKV 1', 'siswa' => 3]])
                // Hari yang sudah lewat terlipat, dihitung dengan jam server.
                ->where('hariIni', today()->toDateString())
        );
    }

    // Link pengawas bersama tampil di Jadwal ujian kapan saja, keputusan
    // pemilik produk 27 November 2026. Dulu hanya di Papan pantau ruang pada
    // hari yang ada ujiannya.
    public function test_daftar_jadwal_membawa_link_pengawas_bersama(): void
    {
        $this->actingAs($this->panitia)->get('/operator/sesi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('linkBersama', null)
        );

        $this->panitia->sekolah->forceFill(['kunci_pengawas' => 'h4tw8r'])->save();

        $this->actingAs($this->panitia)->get('/operator/sesi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('linkBersama', url('/j/h4tw8r'))
        );
    }

    // Pengawas dipasang lewat link. Menyimpan jadwal tidak boleh mengosongkan
    // atau mengganti pengawas yang sudah membuka link itu.
    public function test_menyimpan_jadwal_tidak_mengubah_pengawas(): void
    {
        $sesi = $this->buatSesi();
        $sesi->forceFill(['pengawas_id' => $this->guru->id])->save();

        $this->actingAs($this->panitia)->put('/operator/sesi/'.$sesi->id, [
            'ruangan' => $sesi->ruangan,
            'pengawas_id' => null,
            'jadwal_mulai' => $sesi->jadwal_mulai->format('Y-m-d H:i'),
            'jadwal_selesai' => $sesi->jadwal_selesai->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->guru->id, $sesi->fresh()->pengawas_id);
    }

    public function test_jadwal_selesai_harus_sesudah_jadwal_mulai(): void
    {
        $this->actingAs($this->panitia)->post('/operator/sesi', [
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => '2026-12-01 09:00',
            'jadwal_selesai' => '2026-12-01 07:30',
        ])->assertSessionHasErrors('jadwal_selesai');

        $this->assertSame(0, SesiUjian::count());
    }

    public function test_satu_ruang_tidak_boleh_dipakai_dua_sesi_pada_jam_yang_sama(): void
    {
        $isian = [
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => '2026-12-01 07:30',
            'jadwal_selesai' => '2026-12-01 09:00',
        ];

        $this->actingAs($this->panitia)->post('/operator/sesi', $isian);

        $this->actingAs($this->panitia)
            ->post('/operator/sesi', $isian)
            ->assertSessionHasErrors('ruangan');

        $this->assertSame(1, SesiUjian::count());
    }

    public function test_satu_ruang_diisi_dua_kelas_dengan_paket_berbeda(): void
    {
        $sesi = $this->buatSesi();
        $paketSatu = $this->paketTerkunci('Paket DKV');
        $paketDua = $this->paketTerkunci('Paket TKJ');

        $dkv = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);
        $tkj = $this->isiKelas($this->buatKelas('XII TKJ 1'), ['Budi Pratama']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paketSatu->id,
            'siswa_id' => collect($dkv)->pluck('id')->all(),
        ])->assertSessionHas('berhasil');

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paketDua->id,
            'siswa_id' => collect($tkj)->pluck('id')->all(),
        ])->assertSessionHas('berhasil');

        $this->assertSame(3, $sesi->peserta()->count());
        $this->assertSame(2, $sesi->peserta()->where('paket_id', $paketSatu->id)->count());
        $this->assertSame(1, $sesi->peserta()->where('paket_id', $paketDua->id)->count());
    }

    public function test_hanya_paket_terkunci_yang_bisa_dipakai(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => [$siswa[0]->id],
        ])->assertSessionHasErrors('paket_id');

        $this->assertSame(0, $sesi->peserta()->count());
    }

    public function test_siswa_yang_sama_tidak_ditempatkan_dua_kali(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->paketTerkunci('Paket DKV');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        $kirim = ['paket_id' => $paket->id, 'siswa_id' => [$siswa[0]->id]];

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', $kirim);
        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', $kirim)
            ->assertSessionHas('pesan');

        $this->assertSame(1, $sesi->peserta()->count());
    }

    public function test_layar_sesi_mengelompokkan_peserta_menurut_paket(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->paketTerkunci('Paket DKV');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => collect($siswa)->pluck('id')->all(),
        ]);

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/SesiRinci')
                ->has('kelompok', 1)
                ->where('kelompok.0.paket', 'Paket DKV')
                ->has('kelompok.0.peserta', 2)
        );
    }

    // Layar memperingatkan paket yang diberikan ke kelas yang bukan tujuannya.
    // Dasarnya kelas tujuan yang dipilih guru saat membuat paket.
    public function test_tiap_paket_membawa_kelas_tujuannya(): void
    {
        $sesi = $this->buatSesi();
        $this->paketTerkunci('Paket DKV')->kelas()->attach($this->kelas->id);
        $this->buatKelas('XII TKJ 1');

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.kelas_ids', [$this->kelas->id])
        );
    }

    public function test_peserta_bisa_dikeluarkan_selama_belum_mengerjakan(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->paketTerkunci('Paket DKV');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => [$siswa[0]->id],
        ]);

        $peserta = $sesi->peserta()->firstOrFail();

        $this->actingAs($this->panitia)
            ->delete('/operator/sesi/'.$sesi->id.'/peserta/'.$peserta->id)
            ->assertSessionHas('berhasil');

        $this->assertSame(0, $sesi->peserta()->count());
    }

    // Jalur pendek sejak 4 Oktober 2026. Sekolah berpikir per ujian, bukan per
    // sesi, jadi satu kiriman membuat sesinya sekaligus pesertanya.
    public function test_jadwalkan_ujian_membuat_sesi_beserta_pesertanya(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Ruang 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => collect($siswa)->pluck('id')->all()]],
        ])->assertSessionHas('berhasil', '2 siswa sudah dijadwalkan di Ruang 1.');

        $sesi = SesiUjian::firstOrFail();

        $this->assertSame('Ruang 1', $sesi->ruangan);
        $this->assertSame(2, $sesi->peserta()->count());
        // Jam selesai dari durasi paket, 90 menit, bukan diisi operator.
        $this->assertSame('2026-12-01 09:00', $sesi->jadwal_selesai->format('Y-m-d H:i'));
        $this->assertSame('UAS · Ruang 1 · 07:30', $sesi->nama);
    }

    // Keputusan pemilik produk 16 November 2026: beberapa mapel dalam sehari
    // tanpa formulir baru. Sesudah Jadwalkan, formulir terbuka lagi dengan jam
    // sesudah mapel tadi selesai ditambah jeda 30 menit. Ruangnya diingat
    // layar sejak 21 November 2026, bukan lewat alamat.
    public function test_sesudah_jadwalkan_formulir_terisi_untuk_mapel_berikutnya(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        // Jam tadi ikut, untuk tombol Jam yang sama: jenjang lain di jam yang
        // sama, keputusan pemilik produk 28 November 2026.
        $lanjut = '/operator/sesi/jadwalkan?'.http_build_query(['mulai' => '2026-12-01T09:30', 'sebelumnya' => '2026-12-01T07:30']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Ruang 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$siswa[0]->id]]],
        ])->assertRedirect($lanjut);

        $this->actingAs($this->panitia)->get($lanjut)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('isianAwal', ['mulai' => '2026-12-01T09:30', 'sebelumnya' => '2026-12-01T07:30'])
        );
    }

    public function test_isian_awal_yang_bukan_tanggal_diabaikan(): void
    {
        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan?mulai=besok&sebelumnya=kemarin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('isianAwal.mulai', '')
                ->where('isianAwal.sebelumnya', '')
        );
    }

    // Satu ruang berisi dua jenjang yang duduk berselang, keputusan pemilik
    // produk 28 November 2026. Ujian kedua menumpang jadwal yang ada lewat
    // nama ruang dan jam mulai yang sama, dan jam selesainya ikut ujian yang
    // paling lama apapun urutan menjadwalkannya.
    public function test_ruang_campur_jenjang_satu_jadwal_dan_selesai_ikut_ujian_terlama(): void
    {
        [$kelasX, $kelasXi, $matematikaX, $bahasaXi] = $this->duaJenjang();

        foreach ([[$matematikaX, $kelasX, ['Ahmad Fauzi']], [$bahasaXi, $kelasXi, ['Siti Rahma']]] as [$paket, $kelas, $nama]) {
            $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
                'paket_id' => $paket->id,
                'sesi' => [['ruangan' => 'X DKV', 'jadwal_mulai' => '2026-12-07 07:30', 'siswa_id' => collect($this->isiKelas($kelas, $nama))->pluck('id')->all()]],
            ])->assertSessionHasNoErrors();
        }

        $sesi = SesiUjian::sole();

        $this->assertSame('2026-12-07 09:00', $sesi->jadwal_selesai->format('Y-m-d H:i'));
        $this->assertEqualsCanonicalizing([$matematikaX->id, $bahasaXi->id], $sesi->peserta()->pluck('paket_id')->all());
    }

    public function test_ujian_lebih_pendek_yang_menumpang_tidak_memajukan_jam_selesai(): void
    {
        [$kelasX, $kelasXi, $matematikaX, $bahasaXi] = $this->duaJenjang();

        foreach ([[$bahasaXi, $kelasXi, ['Siti Rahma']], [$matematikaX, $kelasX, ['Ahmad Fauzi']]] as [$paket, $kelas, $nama]) {
            $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
                'paket_id' => $paket->id,
                'sesi' => [['ruangan' => 'X DKV', 'jadwal_mulai' => '2026-12-07 07:30', 'siswa_id' => collect($this->isiKelas($kelas, $nama))->pluck('id')->all()]],
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame('2026-12-07 09:00', SesiUjian::sole()->jadwal_selesai->format('Y-m-d H:i'));
    }

    // Jam selesai yang dimundurkan tidak boleh menabrak jadwal berikutnya di
    // ruang yang sama.
    public function test_menumpang_yang_menabrak_jadwal_berikutnya_ditolak(): void
    {
        [$kelasX, $kelasXi, $matematikaX, $bahasaXi] = $this->duaJenjang();

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $matematikaX->id,
            'sesi' => [['ruangan' => 'X DKV', 'jadwal_mulai' => '2026-12-07 07:30', 'siswa_id' => collect($this->isiKelas($kelasX, ['Ahmad Fauzi']))->pluck('id')->all()]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->panitia)->post('/operator/sesi', [
            'ruangan' => 'X DKV', 'jadwal_mulai' => '2026-12-07 08:45', 'jadwal_selesai' => '2026-12-07 09:30',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $bahasaXi->id,
            'sesi' => [['ruangan' => 'X DKV', 'jadwal_mulai' => '2026-12-07 07:30', 'siswa_id' => collect($this->isiKelas($kelasXi, ['Siti Rahma']))->pluck('id')->all()]],
        ])->assertSessionHasErrors(['sesi' => 'X DKV sudah dipakai jam 08:45 - 09:30. Pilih ruang atau jam lain.']);

        $pagi = SesiUjian::where('jadwal_mulai', '2026-12-07 07:30')->sole();

        $this->assertSame('08:30', $pagi->jadwal_selesai->format('H:i'));
        $this->assertSame(0, $pagi->peserta()->where('paket_id', $bahasaXi->id)->count());
    }

    // Pilihan ruang jenjang lain di layar: jadwal yang bisa ditumpangi dan
    // semua kelas tahun ajaran aktif. Tiap jadwal membawa kelas yang duduk di
    // sana beserta rentang absennya, supaya siswa ujian lain di jam itu bisa
    // ikut ruang kelasnya (1 Desember 2026). Ahmad absen 1 tidak dijadwalkan,
    // jadi rentangnya 2 sampai 3.
    public function test_jadwalkan_menawarkan_jadwal_yang_bisa_ditumpangi_dan_kelas_lain(): void
    {
        [$kelasX, $kelasXi, $matematikaX] = $this->duaJenjang();
        $besok = now()->addDay()->setTime(7, 30);
        $siswaX = collect($this->isiKelas($kelasX, ['Ahmad Fauzi', 'Siti Rahma', 'Zaki']))->pluck('id');

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $matematikaX->id,
            'sesi' => [['ruangan' => 'X DKV', 'jadwal_mulai' => $besok->format('Y-m-d H:i'), 'siswa_id' => $siswaX->slice(1)->values()->all()]],
        ])->assertSessionHasNoErrors();

        // Yang sudah lewat dan yang sudah dibuka tidak bisa ditumpangi.
        foreach ([['Ruang Lalu', now()->subDay(), 'terjadwal'], ['Ruang Buka', $besok, 'berjalan']] as [$ruangan, $mulai, $status]) {
            SesiUjian::forceCreate([
                'tahun_ajaran_id' => $this->tahun->id, 'nama' => $ruangan, 'ruangan' => $ruangan, 'status' => $status,
                'jadwal_mulai' => $mulai, 'jadwal_selesai' => $mulai->copy()->addHour(),
            ]);
        }

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('jadwalAda', [[
                    'ruangan' => 'X DKV',
                    'mulai' => $besok->format('Y-m-d\TH:i'),
                    'siswa' => 2,
                    'mapel' => ['Matematika'],
                    'kelas' => [['id' => $kelasX->id, 'siswa' => 2, 'dari' => 2, 'sampai' => 3]],
                ]])
                ->where('kelasLain', [
                    ['id' => $kelasX->id, 'nama' => 'X DKV', 'tingkat' => 10],
                    ['id' => $kelasXi->id, 'nama' => 'XI DKV', 'tingkat' => 11],
                    ['id' => $this->kelas->id, 'nama' => 'XII DKV 1', 'tingkat' => 12],
                ])
        );
    }

    // Kelas X dan XI dengan paket yang lamanya berbeda, 60 dan 90 menit.
    private function duaJenjang(): array
    {
        $kelas = [];

        foreach (['X DKV' => 10, 'XI DKV' => 11] as $nama => $tingkat) {
            $kelas[] = Kelas::create([
                'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => $tingkat,
            ]);
        }

        $matematika = $this->paketTerkunci('UAS - Matematika - Kelas X', ['tingkat' => 10, 'durasi_menit' => 60]);
        $bahasa = $this->paketTerkunci('UAS - Bahasa Indonesia - Kelas XI', ['tingkat' => 11, 'durasi_menit' => 90, 'mapel_id' => $this->mapelLain()->id]);
        $matematika->kelas()->attach($kelas[0]->id);
        $bahasa->kelas()->attach($kelas[1]->id);

        return [$kelas[0], $kelas[1], $matematika, $bahasa];
    }

    // Ruang per kelas, keputusan pemilik produk 21 November 2026: siswa
    // kebanyakan ujian di kelasnya sendiri, jadi satu kiriman membuat satu
    // jadwal untuk tiap ruang pada jam yang sama.
    public function test_jadwalkan_tiap_kelas_di_ruangnya_sendiri(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $kelasLain = $this->buatKelas('XII TKJ 1');
        $paket->kelas()->attach([$this->kelas->id, $kelasLain->id]);
        $dkv = collect($this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']))->pluck('id')->all();
        $tkj = collect($this->isiKelas($kelasLain, ['Budi Pratama']))->pluck('id')->all();

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'XII DKV 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => $dkv],
                ['ruangan' => 'XII TKJ 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => $tkj],
            ],
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '3 siswa sudah dijadwalkan di 2 ruang.');

        $sesi = SesiUjian::orderBy('ruangan')->get();

        $this->assertSame(['XII DKV 1', 'XII TKJ 1'], $sesi->pluck('ruangan')->all());
        $this->assertSame(['2026-12-01 07:30', '2026-12-01 07:30'], $sesi->map->jadwal_mulai->map->format('Y-m-d H:i')->all());
        $this->assertEqualsCanonicalizing($dkv, $sesi[0]->peserta()->pluck('siswa_id')->all());
        $this->assertSame($tkj, $sesi[1]->peserta()->pluck('siswa_id')->all());
    }

    // Satu kelas boleh dibagi ke dua ruang menurut absen, keputusan pemilik
    // produk 27 November 2026. Layarnya yang membagi, server cukup menerima
    // siswa satu kelas di dua ruang pada jam yang sama, masing masing jadi
    // jadwal dengan token dan pengawasnya sendiri.
    public function test_satu_kelas_dibagi_dua_ruang_jadi_dua_jadwal(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        $siswa = collect($this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Budi Pratama', 'Citra Lestari', 'Dewi Sartika']))->pluck('id');
        $pertama = $siswa->take(2)->all();
        $kedua = $siswa->skip(2)->values()->all();

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'X Lay. Kes A', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => $pertama],
                ['ruangan' => 'X Lay. Kes B', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => $kedua],
            ],
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '4 siswa sudah dijadwalkan di 2 ruang.');

        $sesi = SesiUjian::orderBy('ruangan')->get();

        $this->assertSame(['X Lay. Kes A', 'X Lay. Kes B'], $sesi->pluck('ruangan')->all());
        $this->assertEqualsCanonicalizing($pertama, $sesi[0]->peserta()->pluck('siswa_id')->all());
        $this->assertEqualsCanonicalizing($kedua, $sesi[1]->peserta()->pluck('siswa_id')->all());
    }

    // Ruang terakhir tiap siswa di UTS atau UAS dikirim ke layar, supaya ruang
    // kelas yang sudah diatur tidak diatur lagi untuk mapel berikutnya,
    // keputusan pemilik produk 28 November 2026. Ulangan harian tidak ikut.
    public function test_layar_jadwalkan_membawa_ruang_terakhir_tiap_siswa(): void
    {
        [$siti, $budi] = $this->isiKelas($this->kelas, ['Siti Rahma', 'Budi Pratama']);
        $uts = $this->paketTerkunci('UTS Matematika', ['jenis_ujian' => 'UTS']);
        $uas = $this->paketTerkunci('UAS Bahasa', ['mapel_id' => $this->mapelLain()->id]);
        $ulangan = $this->paketTerkunci('UH Matematika', ['jenis_ujian' => PaketUjian::ULANGAN]);

        $isi = function (SesiUjian $sesi, Pengguna $siswa, PaketUjian $paket) {
            $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
        };

        $isi($this->sesiPada('Ruang Lama', '2026-12-01 07:30', '2026-12-01 09:00'), $siti, $uts);
        $isi($this->sesiPada('Lab 1', '2026-12-02 07:30', '2026-12-02 09:00'), $siti, $uas);
        $isi($this->sesiPada('XII DKV 1', '2026-12-01 07:30', '2026-12-01 09:00'), $budi, $uts);
        $isi($this->sesiPada('Kelas UH', '2026-12-03 07:30', '2026-12-03 09:00'), $budi, $ulangan);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruangTerakhir.'.$siti->id, 'Lab 1')
                ->where('ruangTerakhir.'.$budi->id, 'XII DKV 1')
        );
    }

    // Jadwal susulan dan ruang ujian agama bukan susunan ruang kelasnya, audit
    // 29 November 2026. Dulu siswa susulan membuat kelasnya terbaca dibagi dua
    // ruang, dan layar menaruh siswa absen terakhir di Ruang Susulan untuk
    // mapel berikutnya.
    public function test_ruang_terakhir_tidak_terbaca_dari_jadwal_susulan_dan_ujian_agama(): void
    {
        $siswa = $this->isiKelas($this->kelas, ['Andi Saputra', 'Budi Pratama', 'Citra Lestari', 'Dewi Anggraini', 'Eka Putri']);
        $uts = $this->paketTerkunci('UTS Matematika', ['jenis_ujian' => 'UTS']);
        $susulan = $this->paketTerkunci('UTS Bahasa', ['jenis_ujian' => 'UTS', 'mapel_id' => $this->mapelLain()->id]);
        $agama = $this->paketTerkunci('UTS Agama Kristen', ['jenis_ujian' => 'UTS', 'mapel_id' => Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kode' => 'PAK',
            'nama' => 'Pendidikan Agama Kristen',
            'agama' => 'Kristen',
        ])->id]);

        $isi = function (SesiUjian $sesi, array $daftar, PaketUjian $paket) {
            foreach ($daftar as $satu) {
                $sesi->peserta()->create(['siswa_id' => $satu->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
            }
        };

        $isi($this->sesiPada('XII DKV 1', '2026-12-01 07:30', '2026-12-01 09:00'), $siswa, $uts);
        // Dua siswa Kristen di ruang sendiri, sesudah ujian kelasnya.
        $isi($this->sesiPada('Lab Agama', '2026-12-03 07:30', '2026-12-03 09:00'), [$siswa[2], $siswa[4]], $agama);
        // Satu dari lima siswa, kurang dari seperempat kelas.
        $isi($this->sesiPada('Ruang Susulan', '2026-12-05 07:30', '2026-12-05 09:00'), [$siswa[1]], $susulan);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(function (AssertableInertia $halaman) use ($siswa) {
            foreach ($siswa as $satu) {
                $halaman->where('ruangTerakhir.'.$satu->id, 'XII DKV 1');
            }
        });
    }

    // Absen untuk membagi kelas ke dua ruang dihitung dari seisi kelas sebelum
    // disaring sasaran mapel, supaya siswa paket agama duduk di ruang yang sama
    // dengan teman sekelasnya. Nomor absen dulu, lalu abjad nama untuk siswa
    // hasil impor yang nomor absennya kosong, sama dengan menu Siswa.
    public function test_layar_jadwalkan_membawa_absen_seisi_kelas(): void
    {
        $this->mapel->update(['agama' => 'Kristen']);
        $paket = $this->paketTerkunci('UAS Agama Kristen');
        $paket->kelas()->attach($this->kelas->id);
        [$citra, $andi, $budi] = $this->isiKelas($this->kelas, ['Citra Lestari', 'Andi Saputra', 'Budi Pratama']);
        $citra->update(['agama' => 'Kristen']);
        $andi->update(['agama' => 'Islam']);
        $budi->update(['agama' => 'Islam']);
        DB::table('anggota_kelas')->where('kelas_id', $this->kelas->id)->update(['nomor_absen' => null]);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                // Untuk tombol Umum, Jurusan, Agama di langkah Ujian.
                ->where('paket.0.agama', 'Kristen')
                ->where('paket.0.jurusan', null)
                ->where('paket.0.kelas.0.jumlah', 3)
                ->has('paket.0.kelas.0.siswa', 1)
                ->where('paket.0.kelas.0.siswa.0.id', $citra->id)
                ->where('paket.0.kelas.0.siswa.0.urut', 3)
        );

        DB::table('anggota_kelas')->where('siswa_id', $citra->id)->update(['nomor_absen' => 1]);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.kelas.0.siswa.0.urut', 1)
        );
    }

    // Absen dihitung satu pembanding dengan daftar hadir, bukan oleh database.
    // Database tes berurutan C dan menaruh ANDI sebelum Ahmad, jadi absen yang
    // diketik di Bagi kelas dulu bisa berbeda dari nomor di kertas.
    public function test_absen_jadwalkan_tidak_membedakan_huruf_besar(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        [$andi, $ahmad] = $this->isiKelas($this->kelas, ['ANDI SAPUTRA', 'Ahmad Fauzi']);
        DB::table('anggota_kelas')->where('kelas_id', $this->kelas->id)->update(['nomor_absen' => null]);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.kelas.0.siswa.0.id', $ahmad->id)
                ->where('paket.0.kelas.0.siswa.0.urut', 1)
                ->where('paket.0.kelas.0.siswa.1.id', $andi->id)
                ->where('paket.0.kelas.0.siswa.1.urut', 2)
        );
    }

    // Dua kelas kecil yang digabung satu ruang berarti satu jadwal dengan satu
    // token, walaupun layar mengirimnya sebagai dua butir.
    public function test_dua_kelas_di_ruang_yang_sama_jadi_satu_jadwal(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'Ruang Gabung', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id]],
                ['ruangan' => 'Ruang Gabung', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$siti->id]],
            ],
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '2 siswa sudah dijadwalkan di Ruang Gabung.');

        $this->assertSame(1, SesiUjian::count());
        $this->assertSame(2, SesiUjian::firstOrFail()->peserta()->count());
    }

    // Satu ruang hanya punya satu token, jadi paket kedua di ruang dan jam yang
    // sama menumpang sesi yang sudah ada.
    public function test_jadwalkan_di_ruang_dan_jam_yang_sama_menumpang_sesi_yang_ada(): void
    {
        $dkv = $this->paketTerkunci('Paket DKV');
        $tkj = $this->paketTerkunci('Paket TKJ');

        $kelasTkj = $this->buatKelas('XII TKJ 1');
        $dkv->kelas()->attach($this->kelas->id);
        $tkj->kelas()->attach($kelasTkj->id);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $dkv->id,
            'sesi' => [[
                'ruangan' => 'Ruang 1',
                'jadwal_mulai' => '2026-12-01 07:30',
                'siswa_id' => collect($this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']))->pluck('id')->all(),
            ]],
        ]);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $tkj->id,
            'sesi' => [[
                'ruangan' => 'Ruang 1',
                'jadwal_mulai' => '2026-12-01 07:30',
                'siswa_id' => collect($this->isiKelas($kelasTkj, ['Budi Pratama']))->pluck('id')->all(),
            ]],
        ])->assertSessionHas('berhasil');

        $this->assertSame(1, SesiUjian::count());

        $sesi = SesiUjian::firstOrFail();

        $this->assertSame(3, $sesi->peserta()->count());
        $this->assertSame(2, $sesi->peserta()->where('paket_id', $dkv->id)->count());
    }

    // Keputusan pemilik produk 16 November 2026: siswa satu paket boleh dibagi
    // ke beberapa sesi di ruang yang sama, misalnya karena perangkatnya tidak
    // cukup. Tiap sesi jadi jadwal sendiri dengan token sendiri.
    public function test_jadwalkan_membagi_siswa_ke_beberapa_sesi_di_ruang_yang_sama(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $kelasLain = $this->buatKelas('XII TKJ 1');
        $paket->kelas()->attach([$this->kelas->id, $kelasLain->id]);
        $pagi = collect($this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']))->pluck('id')->all();
        $siang = collect($this->isiKelas($kelasLain, ['Budi Pratama']))->pluck('id')->all();

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => $pagi],
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 09:30', 'siswa_id' => $siang],
            ],
        ])->assertRedirect('/operator/sesi/jadwalkan?'.http_build_query(['mulai' => '2026-12-01T11:30', 'sebelumnya' => '2026-12-01T07:30']))
            ->assertSessionHas('berhasil', '3 siswa sudah dijadwalkan di Lab 1 dalam 2 sesi.');

        $sesi = SesiUjian::orderBy('jadwal_mulai')->get();

        $this->assertCount(2, $sesi);
        $this->assertSame(['Lab 1', 'Lab 1'], $sesi->pluck('ruangan')->all());
        $this->assertSame('2026-12-01 11:00', $sesi[1]->jadwal_selesai->format('Y-m-d H:i'));
        $this->assertEqualsCanonicalizing($pagi, $sesi[0]->peserta()->pluck('siswa_id')->all());
        $this->assertSame($siang, $sesi[1]->peserta()->pluck('siswa_id')->all());
    }

    // Satu ruang tidak bisa dipakai dua sesi yang jamnya bertumpuk, karena
    // siswanya duduk di kursi yang sama. Ruang lain di jam yang sama boleh.
    public function test_sesi_yang_jamnya_bertumpuk_di_ruang_yang_sama_ditolak(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad, $siti, $budi] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma', 'Budi Pratama']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id]],
                ['ruangan' => 'Lab 2', 'jadwal_mulai' => '2026-12-01 08:00', 'siswa_id' => [$budi->id]],
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 08:30', 'siswa_id' => [$siti->id]],
            ],
        ])->assertSessionHasErrors(['sesi' => 'Di Lab 1, sesi jam 08:30 mulai sebelum sesi jam 07:30 selesai pukul 09:00.']);

        $this->assertSame(0, SesiUjian::count());
    }

    public function test_satu_siswa_tidak_boleh_di_dua_sesi(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad] = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id]],
                ['ruangan' => 'Lab 2', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id]],
            ],
        ])->assertSessionHasErrors('sesi');

        $this->assertSame(0, SesiUjian::count());
    }

    // Semua sesi tersimpan atau tidak satu pun, supaya operator yang
    // membetulkan sesi kedua tidak menggandakan sesi pertama.
    public function test_sesi_kedua_yang_ditolak_membatalkan_sesi_pertama(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $dibuka = $this->buatSesi();
        $dibuka->forceFill([
            'ruangan' => 'Lab 1',
            'jadwal_mulai' => '2026-12-01 09:30',
            'jadwal_selesai' => '2026-12-01 11:00',
            'status' => 'berjalan',
            'token' => '482913',
        ])->save();

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id]],
                ['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 09:30', 'siswa_id' => [$siti->id]],
            ],
        ])->assertSessionHasErrors(['sesi' => 'Sesi di Lab 1 jam 09:30 sudah dibuka, jadi pesertanya tidak bisa ditambah dari sini.']);

        $this->assertSame(1, SesiUjian::count());
    }

    // Audit 21 November 2026. Dulu Centang semua di Jadwalkan ujian ikut
    // mencentang siswa yang sudah dijadwalkan, dan server menerimanya, jadi
    // siswa yang sudah mengumpulkan bisa mengerjakan lagi dan nilai terakhirnya
    // menimpa nilai pertama di rapor.
    public function test_siswa_yang_sudah_mengumpulkan_paket_ini_dilewati(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);
        $this->sesiDitutup()->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $paket->id, 'status' => 'dikumpulkan']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id, $siti->id]]],
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '1 siswa sudah dijadwalkan di Lab 1.')
            ->assertSessionHas('pesan', '1 siswa dilewati karena sudah dijadwalkan untuk UAS Matematika.');

        $this->assertSame(1, PesertaUjian::where('siswa_id', $ahmad->id)->count());
        $this->assertSame(1, PesertaUjian::where('siswa_id', $siti->id)->count());
    }

    // Satu siswa satu nilai per mapel dan jenis ujian, dikerjakan 25 November
    // 2026. Dulu siswa yang sudah mengumpulkan paket A masih bisa dijadwalkan
    // paket B bermapel dan berjenis sama, dan nilai B menimpa A di rapor.
    public function test_siswa_yang_sudah_mengumpulkan_paket_lain_untuk_ujian_yang_sama_dilewati(): void
    {
        $paketA = $this->paketTerkunci('UAS Matematika A');
        $paketB = $this->paketTerkunci('UAS Matematika B');
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);
        $this->sesiDitutup()->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $paketA->id, 'status' => 'dikumpulkan']);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.1.nama', 'UAS Matematika B')
                ->where('paket.1.sudah_dijadwalkan', [$ahmad->id])
        );

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paketB->id,
            'sesi' => [['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id, $siti->id]]],
        ])->assertSessionHas('pesan', '1 siswa dilewati karena sudah dijadwalkan untuk UAS Matematika.');

        $this->assertSame(1, PesertaUjian::where('siswa_id', $ahmad->id)->count());

        // UTS mapel yang sama tetap ujian lain.
        $uts = $this->buatPaketDraf(['nama' => 'UTS Matematika', 'jenis_ujian' => 'UTS', 'status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $uts->id,
            'sesi' => [['ruangan' => 'Lab 2', 'jadwal_mulai' => '2026-12-02 07:30', 'siswa_id' => [$ahmad->id]]],
        ])->assertSessionHasNoErrors()
            ->assertSessionMissing('pesan');

        $this->assertSame(2, PesertaUjian::where('siswa_id', $ahmad->id)->count());
    }

    // Susulan tetap jalan: siswa yang tidak datang di ruang yang sudah ditutup
    // boleh dijadwalkan lagi untuk paket yang sama.
    public function test_siswa_yang_tidak_datang_di_ruang_tertutup_bisa_dijadwalkan_lagi(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad] = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        $this->sesiDitutup()->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Ruang Susulan', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id]]],
        ])->assertSessionHasNoErrors()
            ->assertSessionMissing('pesan');

        $this->assertSame(2, PesertaUjian::where('siswa_id', $ahmad->id)->count());
    }

    public function test_siswa_yang_sudah_dijadwalkan_semua_ditolak(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad] = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        $kirim = fn (string $ruangan, string $mulai) => $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => $ruangan, 'jadwal_mulai' => $mulai, 'siswa_id' => [$ahmad->id]]],
        ]);

        $kirim('Lab 1', '2026-12-01 07:30')->assertSessionHasNoErrors();
        $kirim('Lab 2', '2026-12-02 07:30')
            ->assertSessionHasErrors(['sesi' => 'Siswa yang dicentang sudah dijadwalkan semua untuk UAS Matematika.']);

        $this->assertSame(1, SesiUjian::count());
    }

    public function test_tambah_peserta_melewati_siswa_yang_sudah_mengerjakan_paket_itu(): void
    {
        $sesi = $this->sesiPada('Ruang Susulan', '2026-12-01 07:30', '2026-12-01 09:00');
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);
        $this->sesiDitutup()->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $paket->id, 'status' => 'dikumpulkan']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => [$ahmad->id, $siti->id],
        ])->assertSessionHas('berhasil', '1 peserta sudah ditempatkan.')
            ->assertSessionHas('pesan', '1 siswa sudah dijadwalkan, jadi tidak ditambahkan lagi.');

        $this->assertSame([$siti->id], $sesi->peserta()->pluck('siswa_id')->all());
    }

    // Dulu hanya jam mulai yang persis sama yang ditolak, jadi satu ruang bisa
    // punya dua jadwal bertumpuk dengan dua token.
    public function test_ruang_yang_jamnya_bertumpuk_dengan_jadwal_tersimpan_ditolak(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        [$ahmad] = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        $this->sesiPada('Lab 1', '2026-12-01 07:30', '2026-12-01 09:00');
        $pesan = 'Lab 1 sudah dipakai jam 07:30 - 09:00. Pilih ruang atau jam lain.';

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Lab 1', 'jadwal_mulai' => '2026-12-01 08:00', 'siswa_id' => [$ahmad->id]]],
        ])->assertSessionHasErrors(['sesi' => $pesan]);

        $this->actingAs($this->panitia)->post('/operator/sesi', [
            'ruangan' => 'Lab 1',
            'jadwal_mulai' => '2026-12-01 08:30',
            'jadwal_selesai' => '2026-12-01 10:00',
        ])->assertSessionHasErrors(['ruangan' => $pesan]);

        $this->assertSame(1, SesiUjian::count());
    }

    // Dulu mapel kedua untuk kelas yang sama di ruang dan jam yang sama
    // menumpang jadwal pertama, lalu siswanya dilewati diam diam dan layar
    // menulis 0 siswa sudah dijadwalkan.
    public function test_siswa_yang_jamnya_bertumpuk_dengan_ujian_lain_ditolak(): void
    {
        $matematika = $this->paketTerkunci('UAS Matematika');
        $bahasa = $this->paketTerkunci('UAS Bahasa', ['mapel_id' => $this->mapelLain()->id]);
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $matematika->id,
            'sesi' => [['ruangan' => 'XII DKV 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$ahmad->id, $siti->id]]],
        ])->assertSessionHasNoErrors();

        foreach ([['XII DKV 1', '2026-12-01 07:30'], ['Lab 2', '2026-12-01 08:00']] as [$ruangan, $mulai]) {
            $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
                'paket_id' => $bahasa->id,
                'sesi' => [['ruangan' => $ruangan, 'jadwal_mulai' => $mulai, 'siswa_id' => [$siti->id, $ahmad->id]]],
            ])->assertSessionHasErrors(['sesi' => 'Ahmad Fauzi dan 1 siswa lain sudah ada ujian lain di jam itu.']);
        }

        $this->assertSame(0, PesertaUjian::where('paket_id', $bahasa->id)->count());
    }

    public function test_tambah_peserta_dan_ubah_jadwal_menolak_siswa_yang_jamnya_bertumpuk(): void
    {
        $matematika = $this->paketTerkunci('UAS Matematika');
        [$ahmad] = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        $this->sesiPada('Lab 1', '2026-12-01 07:30', '2026-12-01 09:00')
            ->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $matematika->id, 'status' => 'belum_masuk']);

        $bertumpuk = $this->sesiPada('Lab 2', '2026-12-01 08:00', '2026-12-01 09:30');

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$bertumpuk->id.'/peserta', [
            'paket_id' => $this->paketTerkunci('UAS Bahasa', ['mapel_id' => $this->mapelLain()->id])->id,
            'siswa_id' => [$ahmad->id],
        ])->assertSessionHas('pesan', 'Ahmad Fauzi sudah ada ujian lain di jam itu.');

        $this->assertSame(0, $bertumpuk->peserta()->count());

        $siang = $this->sesiPada('Lab 2', '2026-12-01 10:00', '2026-12-01 11:30');
        $siang->peserta()->create(['siswa_id' => $ahmad->id, 'paket_id' => $this->paketTerkunci('UAS Fisika')->id, 'status' => 'belum_masuk']);

        $this->actingAs($this->panitia)->put('/operator/sesi/'.$siang->id, [
            'ruangan' => 'Lab 3',
            'jadwal_mulai' => '2026-12-01 08:30',
            'jadwal_selesai' => '2026-12-01 10:00',
        ])->assertSessionHasErrors(['jadwal_mulai' => 'Ahmad Fauzi sudah ada ujian lain di jam itu.']);

        $this->assertSame('10:00', $siang->fresh()->jadwal_mulai->format('H:i'));
    }

    // Mapel agama di kelas campuran, keputusan pemilik produk 13 November 2026:
    // semua tetap di ruang dan jam yang sama, tetapi paket Agama Kristen hanya
    // menawarkan siswa Kristen. Rinci jadwal membawa sasaran paket dan agama
    // tiap siswa supaya layar tidak mencentang yang tidak cocok.
    public function test_paket_agama_hanya_menawarkan_siswa_agamanya(): void
    {
        $this->mapel->update(['agama' => 'Kristen']);
        $paket = $this->paketTerkunci('UAS Agama Kristen');
        $paket->kelas()->attach($this->kelas->id);
        [$ahmad, $siti] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);
        $ahmad->update(['agama' => 'Islam']);
        $siti->update(['agama' => 'Kristen']);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('paket.0.kelas.0.siswa', 1)
                ->where('paket.0.kelas.0.siswa.0.id', $siti->id)
        );

        $sesi = $this->buatSesi();

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.agama', 'Kristen')
                ->where('kelas.0.siswa.0.agama', 'Islam')
        );
    }

    public function test_paket_yang_belum_terkunci_tidak_bisa_dijadwalkan(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Masih draf']);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Ruang 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$siswa[0]->id]]],
        ])->assertSessionHasErrors('paket_id');

        $this->assertSame(0, SesiUjian::count());
    }

    // Kelas yang dibagi dua ruang tidak boleh tergandakan, jadi layarnya tahu
    // siapa yang sudah dijadwalkan untuk paket itu.
    public function test_layar_jadwalkan_membawa_kelas_tujuan_dan_siswa_yang_sudah_dijadwalkan(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'sesi' => [['ruangan' => 'Ruang 1', 'jadwal_mulai' => '2026-12-01 07:30', 'siswa_id' => [$siswa[0]->id]]],
        ]);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/JadwalkanUjian')
                ->where('paket.0.durasi_menit', 90)
                ->has('paket.0.kelas.0.siswa', 2)
                ->has('paket.0.sudah_dijadwalkan', 1)
                ->where('paket.0.sudah_dijadwalkan.0', $siswa[0]->id)
                ->where('ruangan.0', 'Ruang 1')
        );
    }

    // Paket yang dihapus meninggalkan jadwalnya, dan jadwal itu biasanya sudah
    // ditutup. Keputusan pemilik produk 5 Oktober 2026: jadwal itu tetap ada
    // dan bisa dipakai lagi, tanpa tombol hapus.
    public function test_jadwal_yang_ditutup_tanpa_siswa_bisa_diubah_dan_kembali_terjadwal(): void
    {
        $sesi = $this->sesiDitutup();

        $this->actingAs($this->panitia)
            ->put('/operator/sesi/'.$sesi->id, $this->isianJadwal($sesi))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil');

        $sesi->refresh();
        $this->assertSame('terjadwal', $sesi->status, 'Pengawas membukanya lagi seperti jadwal baru.');
        $this->assertNull($sesi->token);
        $this->assertNull($sesi->token_dibuka_pada);
        $this->assertSame('2026-12-10 07:30', $sesi->jadwal_mulai->format('Y-m-d H:i'));
    }

    // Nilai siswa tercatat di jadwal itu, jadi tanggal dan ruangnya tidak
    // boleh berubah. Dulu penjaganya hanya di layar.
    public function test_jadwal_yang_sudah_dikerjakan_siswa_tidak_bisa_diubah(): void
    {
        $sesi = $this->sesiDitutup();
        $this->pesertaDi($sesi, 'dikumpulkan');

        $this->actingAs($this->panitia)
            ->put('/operator/sesi/'.$sesi->id, $this->isianJadwal($sesi))
            ->assertSessionHas('pesan', 'Jadwal ini sudah dikerjakan siswa, jadi tidak bisa diubah.');

        $sesi->refresh();
        $this->assertSame('ditutup', $sesi->status);
        $this->assertNotSame('2026-12-10 07:30', $sesi->jadwal_mulai->format('Y-m-d H:i'));
    }

    // Tokennya sudah ditulis di papan tulis.
    public function test_jadwal_yang_sedang_berjalan_tidak_bisa_diubah(): void
    {
        $sesi = $this->buatSesi();
        $sesi->forceFill(['status' => 'berjalan', 'token' => '482913', 'token_dibuka_pada' => now()])->save();

        $this->actingAs($this->panitia)
            ->put('/operator/sesi/'.$sesi->id, $this->isianJadwal($sesi))
            ->assertSessionHas('pesan', 'Jadwal ini sedang berjalan. Ubah sesudah sesinya ditutup.');

        $this->assertSame('482913', $sesi->fresh()->token);
    }

    // Tanpa ini siswa yang dulu ditandai terlambat dipotong waktunya ke jam
    // sesi yang baru saat dia mulai. Izin dari rumah juga tidak boleh terbawa
    // ke tanggal baru tanpa ada yang memutuskan lagi.
    public function test_tanda_terlambat_dan_izin_dari_rumah_dari_jadwal_lama_tidak_terbawa(): void
    {
        $sesi = $this->sesiDitutup();
        $peserta = $this->pesertaDi($sesi, 'belum_masuk');
        $peserta->forceFill(['sampai_jam_sesi' => true, 'dari_rumah' => true])->save();

        $this->actingAs($this->panitia)
            ->put('/operator/sesi/'.$sesi->id, $this->isianJadwal($sesi))
            ->assertSessionHasNoErrors();

        $this->assertFalse($peserta->fresh()->sampai_jam_sesi);
        $this->assertFalse($peserta->fresh()->dari_rumah);
    }

    // Formulir jadwal dan bagian Peserta memakai dua tanda berbeda. Siswa baru
    // bisa ditambah sesudah jadwalnya disimpan dan kembali terjadwal.
    public function test_layar_rinci_menyebut_jadwal_bisa_diubah(): void
    {
        $sesi = $this->sesiDitutup();

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('jadwalBisaDiubah', true)
                ->where('bisaDiubah', false)
        );

        $this->pesertaDi($sesi, 'dikumpulkan');

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('jadwalBisaDiubah', false)
        );
    }

    // Pemilik produk 5 Oktober 2026, beberapa jam sesudah memilih jadwal hanya
    // bisa diubah: jadwal juga boleh dihapus operator. Dulu rutenya sudah ada
    // tetapi tidak punya tombol dan tidak punya tes.
    public function test_jadwal_kosong_yang_sudah_ditutup_bisa_dihapus(): void
    {
        $sesi = $this->sesiDitutup();

        $this->actingAs($this->panitia)->delete('/operator/sesi/'.$sesi->id)
            ->assertRedirect('/operator/sesi')
            ->assertSessionHas('berhasil', 'Jadwal sudah dihapus.');

        $this->assertNull(SesiUjian::find($sesi->id));
    }

    public function test_menghapus_jadwal_mengeluarkan_siswa_yang_belum_masuk_tanpa_menghapus_akunnya(): void
    {
        $sesi = $this->buatSesi();
        $peserta = $this->pesertaDi($sesi, 'belum_masuk');

        $this->actingAs($this->panitia)->delete('/operator/sesi/'.$sesi->id)
            ->assertRedirect('/operator/sesi');

        $this->assertNull(PesertaUjian::find($peserta->id));
        $this->assertNotNull(Pengguna::find($peserta->siswa_id));
    }

    // Nilai siswa ikut hilang kalau jadwalnya dihapus. Yang ingin membuangnya
    // menghapus paketnya dulu, lalu jadwal yang jadi kosong itu bisa dihapus.
    public function test_jadwal_yang_sudah_dikerjakan_siswa_tidak_bisa_dihapus(): void
    {
        $sesi = $this->sesiDitutup();
        $peserta = $this->pesertaDi($sesi, 'dikumpulkan');

        $this->actingAs($this->panitia)->delete('/operator/sesi/'.$sesi->id)
            ->assertSessionHas('pesan', 'Jadwal ini sudah dikerjakan siswa, jadi tidak bisa dihapus.');

        $this->assertNotNull(SesiUjian::find($sesi->id));
        $this->assertNotNull(PesertaUjian::find($peserta->id));
    }

    // Tokennya sudah ditulis di papan tulis, walaupun belum ada yang mulai.
    // Dulu penjaganya hanya sudah dikerjakan, jadi jadwal ini lolos.
    public function test_jadwal_yang_sedang_berjalan_tidak_bisa_dihapus(): void
    {
        $sesi = $this->buatSesi();
        $sesi->forceFill(['status' => 'berjalan', 'token' => '482913', 'token_dibuka_pada' => now()])->save();
        $this->pesertaDi($sesi, 'belum_masuk');

        $this->actingAs($this->panitia)->delete('/operator/sesi/'.$sesi->id)
            ->assertSessionHas('pesan', 'Jadwal ini sedang berjalan. Hapus sesudah sesinya ditutup.');

        $this->assertNotNull(SesiUjian::find($sesi->id));
    }

    // Pemilik produk 27 November 2026: ujian yang terlanjur dijadwalkan
    // dibatalkan sekaligus di semua ruangnya, bukan per ruang. Ruang yang juga
    // berisi mapel lain tetap ada beserta siswa mapel itu.
    public function test_batalkan_ujian_mengeluarkan_siswa_paket_itu_dari_semua_ruangnya(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        $agama = $this->paketTerkunci('UAS Agama Kristen');
        $ruang1 = $this->sesiPada('Ruang 1', '2026-12-10 07:30', '2026-12-10 09:00');
        $ruang2 = $this->sesiPada('Ruang 2', '2026-12-10 07:30', '2026-12-10 09:00');
        $siang = $this->sesiPada('Ruang 1', '2026-12-10 10:00', '2026-12-10 11:30');

        $this->tempatkan($ruang1, $mtk, 'aaaa11111');
        $this->tempatkan($ruang2, $mtk, 'aaaa22222');
        $kristen = $this->tempatkan($ruang2, $agama, 'aaaa33333');
        $mtkSiang = $this->tempatkan($siang, $mtk, 'aaaa44444');

        $this->actingAs($this->panitia)->post('/operator/sesi/batalkan', [
            'paket_id' => $mtk->id,
            'jadwal_mulai' => '2026-12-10 07:30',
        ])->assertSessionHas('berhasil', 'UAS Matematika jam 07:30 dibatalkan. 2 siswa keluar dari 2 ruang.');

        $this->assertNull(SesiUjian::find($ruang1->id), 'Ruang yang jadi kosong ikut dihapus.');
        $this->assertSame([$kristen->id], $ruang2->peserta()->pluck('id')->all());
        $this->assertNotNull(PesertaUjian::find($mtkSiang->id), 'Jam lain tidak ikut dibatalkan.');
    }

    public function test_batalkan_ujian_ditolak_semua_kalau_satu_ruang_sudah_dikerjakan(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        $ruang1 = $this->sesiPada('Ruang 1', '2026-12-10 07:30', '2026-12-10 09:00');
        $ruang2 = $this->sesiPada('Ruang 2', '2026-12-10 07:30', '2026-12-10 09:00');
        $belum = $this->tempatkan($ruang1, $mtk, 'aaaa11111');
        $this->tempatkan($ruang2, $mtk, 'aaaa22222', 'dikumpulkan');

        $this->actingAs($this->panitia)->post('/operator/sesi/batalkan', [
            'paket_id' => $mtk->id,
            'jadwal_mulai' => '2026-12-10 07:30',
        ])->assertSessionHas('pesan', 'Ujian ini sudah dikerjakan siswa di Ruang 2, jadi tidak bisa dibatalkan.');

        $this->assertNotNull(PesertaUjian::find($belum->id));
    }

    public function test_batalkan_ujian_ditolak_kalau_ruangnya_sedang_berjalan(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        $ruang = $this->sesiPada('Ruang 1', '2026-12-10 07:30', '2026-12-10 09:00');
        $ruang->forceFill(['status' => 'berjalan', 'token' => '482913', 'token_dibuka_pada' => now()])->save();
        $peserta = $this->tempatkan($ruang, $mtk, 'aaaa11111');

        $this->actingAs($this->panitia)->post('/operator/sesi/batalkan', [
            'paket_id' => $mtk->id,
            'jadwal_mulai' => '2026-12-10 07:30',
        ])->assertSessionHas('pesan', 'Ruang 1 sedang berjalan. Batalkan sesudah sesinya ditutup.');

        $this->assertNotNull(PesertaUjian::find($peserta->id));
    }

    public function test_daftar_jadwal_menyebut_paket_tiap_ruang_untuk_tombol_batalkan(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        $ruang = $this->sesiPada('Ruang 1', '2026-12-10 07:30', '2026-12-10 09:00');
        $this->tempatkan($ruang, $mtk, 'aaaa11111');
        $this->tempatkan($ruang, $mtk, 'aaaa22222');

        $this->actingAs($this->panitia)->get('/operator/sesi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('daftar.0.mulai', '2026-12-10 07:30')
                ->where('daftar.0.paket', [['id' => $mtk->id, 'nama' => 'UAS Matematika', 'siswa' => 2, 'tingkat' => 12]])
        );
    }

    // Tombolnya tidak disembunyikan. Tombol yang hilang tanpa kalimat pernah
    // membuat operator mengira ada aturan tersembunyi.
    public function test_layar_rinci_menyebut_alasan_jadwal_tidak_bisa_dihapus(): void
    {
        $sesi = $this->sesiDitutup();

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('belumBisaHapus', null)
        );

        $this->pesertaDi($sesi, 'dikumpulkan');

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('belumBisaHapus', 'Jadwal ini sudah dikerjakan siswa, jadi tidak bisa dihapus.')
        );
    }

    // Kartu Link pengawas memakai jam yang sama dengan pintu link itu sendiri,
    // yaitu WewenangPengawas::dalamJamTugas dan akhirTugas. Dulu kartunya
    // selalu menulis "bisa dibuka mulai" walaupun jam itu sudah lewat, dan
    // tulisan "Belum dibuka" dikira linknya belum aktif.
    public function test_kartu_link_pengawas_belum_bisa_dibuka_sebelum_jamnya(): void
    {
        $sesi = $this->buatSesi();

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('linkPengawas.sudah_bisa_dibuka', false)
                ->where('linkPengawas.lewat', false)
        );
    }

    public function test_kartu_link_pengawas_sudah_bisa_dibuka_tiga_puluh_menit_sebelum_mulai(): void
    {
        $sesi = $this->buatSesi();
        $sesi->update(['jadwal_mulai' => now()->addMinutes(10), 'jadwal_selesai' => now()->addHours(2)]);

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('linkPengawas.sudah_bisa_dibuka', true)
                ->where('linkPengawas.lewat', false)
                ->where('linkPengawas.berlaku_sampai', $sesi->fresh()->jadwal_selesai->translatedFormat('j F Y, H:i'))
        );
    }

    public function test_kartu_link_pengawas_menyebut_jam_tugasnya_sudah_lewat(): void
    {
        $sesi = $this->buatSesi();
        $sesi->update(['jadwal_mulai' => now()->subHours(3), 'jadwal_selesai' => now()->subHour()]);

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('linkPengawas.sudah_bisa_dibuka', false)
                ->where('linkPengawas.lewat', true)
        );
    }

    // Tombol Jadwalkan di Periksa paket dan beranda langsung memilih paketnya,
    // 3 Desember 2026. Paket yang bukan pilihan formulir diabaikan.
    public function test_jadwalkan_memilih_paket_dari_alamat(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $draf = $this->buatPaketDraf(['nama' => 'Masih draf']);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan?paket='.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paketAwal', $paket->id)
        );

        $this->get('/operator/sesi/jadwalkan?paket='.$draf->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paketAwal', null)
        );
    }

    // Satu formulir susulan, keputusan pemilik produk 3 Desember 2026. Siswa
    // yang tidak datang di ruang yang sudah ditutup tercentang, yang belum
    // pernah dijadwalkan ditawarkan tanpa tercentang, dan yang sudah
    // mengerjakan tidak ditawarkan.
    public function test_halaman_susulan_menawarkan_siswa_yang_belum_ikut(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        [$hadir, $absen, $baru] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Budi Pratama', 'Citra Lestari']);

        $sesi = $this->sesiDitutup();
        $sesi->peserta()->create(['siswa_id' => $hadir->id, 'paket_id' => $paket->id, 'status' => 'dikumpulkan']);
        $sesi->peserta()->create(['siswa_id' => $absen->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);

        // Paket yang semua siswanya sudah ikut tidak ditawarkan.
        $lain = $this->paketTerkunci('UAS Bahasa');
        $lain->forceFill(['mapel_id' => $this->mapelLain()->id])->save();

        $this->actingAs($this->panitia)->get('/operator/sesi/susulan?paket='.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/JadwalSusulan')
                ->has('paket', 1)
                ->where('paketAwal', $paket->id)
                ->where('paket.0.tidak_datang', 1)
                ->where('paket.0.siswa', fn ($siswa) => collect($siswa)->map(fn ($satu) => [$satu['id'], $satu['tidak_datang']])->all()
                    === [[$absen->id, true], [$baru->id, false]])
        );
    }

    public function test_susulan_disimpan_lalu_kembali_ke_halaman_susulan(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        [$absen] = $this->isiKelas($this->kelas, ['Budi Pratama']);
        $this->sesiDitutup()->peserta()->create(['siswa_id' => $absen->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 12:00',
            'ujian' => [['paket_id' => $paket->id, 'siswa_id' => [$absen->id]]],
        ]))->assertRedirect('/operator/sesi/susulan')->assertSessionHas('berhasil', '1 siswa sudah dijadwalkan di Ruang Susulan.');

        $sesi = SesiUjian::where('ruangan', 'Ruang Susulan')->firstOrFail();

        // Jam selesai dari operator, bukan dari durasi paket.
        $this->assertSame('12:00', $sesi->jadwal_selesai->format('H:i'));
        $this->assertSame(1, $sesi->peserta()->count());

        // Siswanya sudah terjadwal lagi, jadi tidak ditawarkan lagi.
        $this->get('/operator/sesi/susulan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('paket', 0)
        );
    }

    // Satu ruang susulan berisi beberapa ujian lintas jenjang dan mapel,
    // keputusan pemilik produk 6 Desember 2026. Satu jadwal, satu token.
    public function test_susulan_beberapa_ujian_lintas_jenjang_di_satu_ruang(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika', ['durasi_menit' => 60]);
        $mtk->kelas()->attach($this->kelas->id);
        [$budi] = $this->isiKelas($this->kelas, ['Budi Pratama']);

        $tkj = $this->buatKelas('X TKJ 1');
        $tkj->update(['tingkat' => 10]);
        $bin = $this->paketTerkunci('UAS Bahasa', ['durasi_menit' => 90, 'tingkat' => 10, 'mapel_id' => $this->mapelLain()->id]);
        $bin->kelas()->attach($tkj->id);
        [$rina] = $this->isiKelas($tkj, ['Rina Wati']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 09:00',
            'ujian' => [
                ['paket_id' => $mtk->id, 'siswa_id' => [$budi->id]],
                ['paket_id' => $bin->id, 'siswa_id' => [$rina->id]],
            ],
        ]))->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '2 siswa dari 2 ujian sudah dijadwalkan di Ruang Susulan.');

        $this->assertEquals(
            [$budi->id => $mtk->id, $rina->id => $bin->id],
            SesiUjian::where('ruangan', 'Ruang Susulan')->sole()->peserta()->pluck('paket_id', 'siswa_id')->all(),
        );
    }

    // Siswa yang bolong beberapa ujian mengerjakannya satu per satu di jadwal
    // yang sama, keputusan pemilik produk 7 Desember 2026. Urutannya urutan
    // id, jadi baris dibuat menurut urutan ujian di kiriman.
    public function test_siswa_dengan_beberapa_ujian_masuk_satu_jadwal_berurutan(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika', ['durasi_menit' => 90]);
        $bin = $this->paketTerkunci('UAS Bahasa', ['durasi_menit' => 60, 'mapel_id' => $this->mapelLain()->id]);
        [$budi, $siti] = $this->isiKelas($this->kelas, ['Budi Pratama', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 11:00',
            'ujian' => [
                ['paket_id' => $bin->id, 'siswa_id' => [$siti->id, $budi->id]],
                ['paket_id' => $mtk->id, 'siswa_id' => [$siti->id]],
            ],
        ]))->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '2 siswa dari 2 ujian sudah dijadwalkan di Ruang Susulan.');

        $sesi = SesiUjian::where('ruangan', 'Ruang Susulan')->sole();

        $this->assertSame([$bin->id, $mtk->id], $sesi->peserta()->where('siswa_id', $siti->id)->orderBy('id')->pluck('paket_id')->all());
        $this->assertSame(3, $sesi->peserta()->count());
    }

    public function test_susulan_menolak_jam_selesai_sebelum_ujian_terakhir_bisa_dimulai(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika', ['durasi_menit' => 90]);
        $bin = $this->paketTerkunci('UAS Bahasa', ['durasi_menit' => 60, 'mapel_id' => $this->mapelLain()->id]);
        [$siti] = $this->isiKelas($this->kelas, ['Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 08:45',
            'ujian' => [
                ['paket_id' => $mtk->id, 'siswa_id' => [$siti->id]],
                ['paket_id' => $bin->id, 'siswa_id' => [$siti->id]],
            ],
        ]))->assertSessionHasErrors(['ujian' => 'Siti Rahma baru bisa mulai ujian terakhirnya pukul 09:00, sesudah jam selesai.']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 07:00',
            'ujian' => [['paket_id' => $mtk->id, 'siswa_id' => [$siti->id]]],
        ]))->assertSessionHasErrors(['jadwal_selesai' => 'Jam selesai harus sesudah jam mulai.']);

        $this->assertSame(0, SesiUjian::count());
    }

    public function test_susulan_melewati_siswa_yang_sudah_ikut(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        [$hadir, $absen] = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Budi Pratama']);
        $this->sesiDitutup()->peserta()->create(['siswa_id' => $hadir->id, 'paket_id' => $mtk->id, 'status' => 'dikumpulkan']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 12:00',
            'ujian' => [['paket_id' => $mtk->id, 'siswa_id' => [$hadir->id, $absen->id]]],
        ]))->assertSessionHas('pesan', '1 siswa dilewati karena sudah ikut ujiannya.');

        $this->assertSame([$absen->id], SesiUjian::where('ruangan', 'Ruang Susulan')->sole()->peserta()->pluck('siswa_id')->all());
    }

    public function test_susulan_menolak_ruang_yang_sudah_dibuka(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        [$budi] = $this->isiKelas($this->kelas, ['Budi Pratama']);
        $ada = $this->sesiPada('Ruang Susulan', '2026-12-10 07:30', '2026-12-10 09:00');
        $ada->forceFill(['status' => 'berjalan', 'token' => '123456'])->save();

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 12:00',
            'ujian' => [['paket_id' => $mtk->id, 'siswa_id' => [$budi->id]]],
        ]))->assertSessionHasErrors(['ujian' => 'Sesi di Ruang Susulan jam 07:30 sudah dibuka, jadi pesertanya tidak bisa ditambah dari sini.']);

        $this->assertSame(0, $ada->peserta()->count());
    }

    public function test_susulan_menolak_paket_sekolah_lain(): void
    {
        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->forceFill(['sekolah_id' => $lain->id])->save();
        [$budi] = $this->isiKelas($this->kelas, ['Budi Pratama']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', $this->satuRuang([
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 12:00',
            'ujian' => [['paket_id' => $paket->id, 'siswa_id' => [$budi->id]]],
        ]))->assertSessionHasErrors('ruang.0.ujian.0.paket_id');

        $this->assertSame(0, SesiUjian::count());
    }

    // Siswa dari beberapa jenjang boleh dipecah satu ruang per jenjang, dengan
    // token dan pengawas sendiri, keputusan pemilik produk 7 Desember 2026.
    public function test_susulan_satu_ruang_per_jenjang(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika', ['durasi_menit' => 60]);
        [$budi] = $this->isiKelas($this->kelas, ['Budi Pratama']);

        $tkj = $this->buatKelas('X TKJ 1');
        $tkj->update(['tingkat' => 10]);
        $bin = $this->paketTerkunci('UAS Bahasa', ['durasi_menit' => 90, 'tingkat' => 10, 'mapel_id' => $this->mapelLain()->id]);
        [$rina] = $this->isiKelas($tkj, ['Rina Wati']);

        $this->actingAs($this->panitia)->post('/operator/sesi/susulan', [
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 10:00',
            'ruang' => [
                ['ruangan' => 'Ruang Susulan XII', 'ujian' => [['paket_id' => $mtk->id, 'siswa_id' => [$budi->id]]]],
                ['ruangan' => 'Ruang Susulan X', 'ujian' => [['paket_id' => $bin->id, 'siswa_id' => [$rina->id]]]],
            ],
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', '2 siswa dari 2 ujian sudah dijadwalkan di Ruang Susulan XII dan Ruang Susulan X.');

        $this->assertSame([$budi->id], SesiUjian::where('ruangan', 'Ruang Susulan XII')->sole()->peserta()->pluck('siswa_id')->all());
        $this->assertSame([$rina->id], SesiUjian::where('ruangan', 'Ruang Susulan X')->sole()->peserta()->pluck('siswa_id')->all());
    }

    public function test_susulan_menolak_nama_ruang_kembar_dan_siswa_di_dua_ruang(): void
    {
        $mtk = $this->paketTerkunci('UAS Matematika');
        $bin = $this->paketTerkunci('UAS Bahasa', ['mapel_id' => $this->mapelLain()->id]);
        [$budi, $siti] = $this->isiKelas($this->kelas, ['Budi Pratama', 'Siti Rahma']);

        $kirim = fn (string $kedua, int $siswaKedua) => $this->actingAs($this->panitia)->post('/operator/sesi/susulan', [
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 12:00',
            'ruang' => [
                ['ruangan' => 'Ruang Susulan', 'ujian' => [['paket_id' => $mtk->id, 'siswa_id' => [$budi->id]]]],
                ['ruangan' => $kedua, 'ujian' => [['paket_id' => $bin->id, 'siswa_id' => [$siswaKedua]]]],
            ],
        ]);

        $kirim('ruang susulan', $siti->id)->assertSessionHasErrors(['ujian' => 'Nama ruang ruang susulan dipakai dua kali. Beri nama yang berbeda.']);
        $kirim('Lab 1', $budi->id)->assertSessionHasErrors(['ujian' => 'Budi Pratama dicentang di dua ruang.']);

        $this->assertSame(0, SesiUjian::count());
    }

    public function test_halaman_susulan_membawa_mapel_untuk_judul(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        $this->isiKelas($this->kelas, ['Budi Pratama']);

        $this->actingAs($this->panitia)->get('/operator/sesi/susulan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.mapel', $this->mapel->nama)
                ->where('paket.0.jurusan', null)
                ->where('paket.0.agama', null)
                ->where('paket.0.jenis_ujian', 'UAS')
        );
    }

    // Kiriman Jadwal susulan dengan satu ruang, bentuk yang paling sering.
    private function satuRuang(array $isian): array
    {
        return [
            'jadwal_mulai' => $isian['jadwal_mulai'],
            'jadwal_selesai' => $isian['jadwal_selesai'],
            'ruang' => [['ruangan' => $isian['ruangan'], 'ujian' => $isian['ujian']]],
        ];
    }

    private function buatSesi(): SesiUjian
    {
        return SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => now()->addDay(),
            'jadwal_selesai' => now()->addDay()->addHours(2),
        ]);
    }

    private function sesiPada(string $ruangan, string $mulai, string $selesai): SesiUjian
    {
        return SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $selesai,
        ]);
    }

    private function paketTerkunci(string $nama, array $ganti = []): PaketUjian
    {
        $paket = $this->buatPaketDraf([
            'nama' => $nama,
            'status' => 'terkunci',
            'dikunci_pada' => now(),
            ...$ganti,
        ]);

        [$soal] = $this->isiBankSoal(1, 'Aljabar');
        $paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        return $paket;
    }

    private function sesiDitutup(): SesiUjian
    {
        $sesi = $this->buatSesi();
        $sesi->forceFill([
            'status' => 'ditutup',
            'token' => null,
            'token_dibuka_pada' => now()->subDays(2),
            'jadwal_mulai' => now()->subDays(2),
            'jadwal_selesai' => now()->subDays(2)->addHours(2),
        ])->save();

        return $sesi;
    }

    private function pesertaDi(SesiUjian $sesi, string $status): PesertaUjian
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => 'njxq82742',
            'kata_sandi' => 'rahasia123',
        ]);

        return $sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paketTerkunci('UAS Matematika')->id,
            'status' => $status,
        ]);
    }

    private function tempatkan(SesiUjian $sesi, PaketUjian $paket, string $identitas, string $status = 'belum_masuk'): PesertaUjian
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siswa '.$identitas,
            'identitas' => $identitas,
            'kata_sandi' => 'rahasia123',
        ]);

        return $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $paket->id, 'status' => $status]);
    }

    private function isianJadwal(SesiUjian $sesi): array
    {
        return [
            'ruangan' => $sesi->ruangan,
            'jadwal_mulai' => '2026-12-10 07:30',
            'jadwal_selesai' => '2026-12-10 09:00',
        ];
    }

    private function buatKelas(string $nama): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'tingkat' => 12,
        ]);
    }

    private function isiKelas(Kelas $kelas, array $nama): array
    {
        $siswa = [];

        foreach ($nama as $nomor => $satu) {
            $akun = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $satu,
                'identitas' => '005'.$kelas->id.$nomor,
                'kata_sandi' => 'rahasia123',
            ]);

            $kelas->siswa()->attach($akun->id, ['nomor_absen' => $nomor + 1]);
            $siswa[] = $akun;
        }

        return $siswa;
    }
}
