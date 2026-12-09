<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\DaftarSekolah;
use App\Support\EksporSoal;
use App\Support\HapusSekolah;
use App\Support\RekapNilaiExcel;
use App\Support\SimulasiSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Gladi bersih guru, pengawas, dan siswa di sekolah latihan tersendiri,
// dibuat operator dari menu Simulasi. Keputusan pemilik produk 18 November
// 2026. Sejak 22 November 2026 siswanya disalin dari kelas asli yang dipilih,
// dengan akun khusus latihan.
class SimulasiTest extends TestCase
{
    use RefreshDatabase;

    private Sekolah $sekolah;

    private Pengguna $operator;

    private TahunAjaran $tahun;

    private Kelas $kelasSatu;

    private Kelas $kelasDua;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulasi dibuat sejam lagi, dan beranda Pengawasan hanya berisi
        // ruang hari ini. Tanpa jam tetap, dijalankan menjelang tengah malam
        // ruangnya jatuh ke hari berikutnya. Ketahuan saat audit 25 November
        // 2026, sama dengan JagaTest.
        $this->travelTo(today()->setTime(9, 0));

        $this->sekolah = Sekolah::create(['nama' => 'SMK Uji', 'aktif' => true]);
        $this->operator = $this->operatorDi($this->sekolah, 'operator');
        $this->tahun = $this->sekolah->tahunAjaran()->create(['nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);

        $this->kelasSatu = $this->kelasAsli('XII DKV 1', ['Ahmad Fauzi', 'Siti Rahma', 'Budi Santoso']);
        $this->kelasDua = $this->kelasAsli('XII DKV 2', ['Dewi Lestari', 'Eko Prasetyo']);
    }

    private function operatorDi(Sekolah $sekolah, string $username): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Operator,
            'nama' => 'Operator',
            'identitas' => $username,
            'kata_sandi' => 'rahasia123',
        ]);
    }

    private function kelasAsli(string $nama, array $siswa): Kelas
    {
        $kelas = $this->sekolah->kelas()->create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'tingkat' => 12,
            'jurusan' => 'DKV',
        ]);

        foreach ($siswa as $urut => $namaSiswa) {
            $akun = Pengguna::create([
                'sekolah_id' => $this->sekolah->id,
                'peran' => Peran::Siswa,
                'nama' => $namaSiswa,
                'identitas' => strtolower(str_replace(' ', '', $namaSiswa)),
                'nomor_induk' => sprintf('00%08d', $kelas->id * 100 + $urut),
                'kata_sandi' => 'sandiasli1',
                'kata_sandi_kartu' => 'sandiasli1',
                'agama' => 'Islam',
            ]);
            $kelas->siswa()->attach($akun->id, ['nomor_absen' => $urut + 1]);
        }

        return $kelas;
    }

    private function guruAsli(string $nama, ?Kelas $wali = null, bool $aktif = true): Pengguna
    {
        $guru = Pengguna::create([
            'sekolah_id' => $this->sekolah->id,
            'peran' => Peran::Guru,
            'nama' => $nama,
            'identitas' => strtolower(str_replace(' ', '', $nama)).'g',
            'kata_sandi' => 'sandiguru1',
            'kata_sandi_kartu' => 'sandiguru1',
            'aktif' => $aktif,
        ]);

        $wali?->update(['wali_kelas_id' => $guru->id]);

        return $guru;
    }

    private function ulangi(int $durasi = 15, ?string $jamSelesai = null): void
    {
        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => $durasi,
            'jadwal_mulai' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'jam_selesai' => $jamSelesai,
        ])->assertSessionHas('berhasil');
    }

    private function buat(?array $kelas = null, int $durasi = 15, ?string $jamSelesai = null): Sekolah
    {
        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'kelas_ids' => $kelas ?? [$this->kelasSatu->id],
            'durasi_menit' => $durasi,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
            'jam_selesai' => $jamSelesai,
        ])->assertSessionHas('berhasil');

        return $this->sekolah->fresh()->latihan;
    }

    private function sesi(Sekolah $latihan)
    {
        return SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)
            ->orderBy('jadwal_mulai')->orderBy('ruangan')->get();
    }

    private function operatorLatihan(Sekolah $latihan): Pengguna
    {
        return $latihan->pengguna()->where('peran', Peran::Operator)->sole();
    }

    // Gladi bersih mengikuti mode pengawas sekolah asli saat dibuat dan saat
    // diulang, supaya sama dengan hari ujian sungguhan. 27 November 2026.
    public function test_simulasi_mengikuti_mode_pengawas_sekolah_asli(): void
    {
        $this->sekolah->forceFill(['pakai_pengawas' => false])->save();

        $latihan = $this->buat();

        $this->assertFalse($latihan->pakai_pengawas);
        $this->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('latihan.pakai_pengawas', false)
        );

        $this->sekolah->forceFill(['pakai_pengawas' => true])->save();

        $this->post('/operator/simulasi/ulangi', ['durasi_menit' => 15, 'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i')])
            ->assertSessionHas('berhasil');

        $this->assertTrue($latihan->fresh()->pakai_pengawas);
    }

    // Satu jam per kelas sejak 30 November 2026, supaya pengawas tidak bingung
    // link mana yang dipakai. Dulu dua jam.
    public function test_simulasi_satu_kelas_berisi_guru_operator_siswa_dan_satu_jam(): void
    {
        $latihan = $this->buat();

        $this->assertSame('latihan-'.$this->sekolah->id, $latihan->kode);
        $this->assertNotNull($latihan->kunci_pengawas);
        $this->assertSame(1, $latihan->pengguna()->where('peran', Peran::Guru)->count());
        $this->assertNotNull($this->operatorLatihan($latihan)->kata_sandi_kartu);
        $this->assertSame(3, $latihan->pengguna()->where('peran', Peran::Siswa)->count());
        $this->assertSame(['Pengetahuan Umum'], $latihan->mapel()->pluck('nama')->all());

        $terkunci = PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->orderBy('id')->get();
        $this->assertCount(1, $terkunci);
        $this->assertSame([11], $terkunci->map(fn ($paket) => $paket->soal()->count())->all());
        $this->assertSame([9], $terkunci->pluck('jumlah_soal_dikerjakan')->all());
        $this->assertSame([15], $terkunci->pluck('durasi_menit')->all());
        $this->assertSame([12], $terkunci->pluck('tingkat')->all());
        $this->assertSame(['UTS - Pengetahuan Umum - XII DKV 1'], $terkunci->pluck('nama')->all());

        // Bentuk layar yang ada sejak simulasi pertama dibuat, 28 November
        // 2026: cerita bergambar, pilihan bergambar, pecahan, pangkat, dan
        // soal pengacak.
        foreach ($terkunci as $paket) {
            $soal = $paket->soal()->with('pilihan')->get();
            $cerita = $paket->stimulus()->sole();

            $this->assertNotNull($cerita->gambar);
            $this->assertSame(2, $soal->where('stimulus_id', $cerita->id)->count());
            $this->assertTrue($soal->contains(fn ($satu) => $satu->pilihan->isNotEmpty()
                && $satu->pilihan->every(fn ($pilihan) => $pilihan->gambar !== null && $pilihan->teks === '')));
            $this->assertTrue($soal->contains(fn ($satu) => $satu->pilihan->contains('teks', '[[3/4]]')));
            $this->assertTrue($soal->contains(fn ($satu) => str_contains($satu->teks, '^(')));
            $this->assertSame(
                ['esai' => 1, 'kategori' => 2, 'pg' => 7, 'pgk' => 1],
                $soal->countBy('jenis')->sortKeys()->all(),
            );
        }
        $this->assertSame(1, PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'draf')->count());

        $sesi = $this->sesi($latihan);
        $this->assertSame(['XII DKV 1'], $sesi->pluck('ruangan')->all());
        $this->assertSame(['terjadwal'], $sesi->pluck('status')->all());
        $this->assertSame(3, $sesi[0]->peserta()->where('paket_id', $terkunci[0]->id)->count());

        // Menu sendiri sejak 22 November 2026, bukan bagian Pengaturan lagi.
        $this->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->missing('latihan')->where('adalahLatihan', false)
        );

        $this->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Simulasi')
                ->where('paling', SimulasiSekolah::SISWA_PALING_BANYAK)
                ->where('latihan.jumlah_siswa', 3)
                ->where('latihan.jumlah_guru', 1)
                ->where('latihan.sesi.0.ruang.0.siswa', 3)
                ->where('latihan.sesi.0.ruang.0.angka', null)
                // Laporan baru dibaca saat tabnya dibuka.
                ->missing('laporan')
                ->where('latihan.durasi', 15)
                ->has('latihan.sesi', 1)
                ->where('latihan.sesi.0.nomor', 1)
                ->where('latihan.sesi.0.ruang.0.keadaan', 'Belum dibuka')
                ->has('latihan.guru.kata_sandi')
                ->has('latihan.operator.kata_sandi')
                ->has('latihan.link_bersama')
        );
    }

    public function test_siswa_disalin_dari_kelas_asli_dengan_akun_khusus_latihan(): void
    {
        $asli = $this->kelasSatu->siswa()->get()->keyBy('nomor_induk');
        $sandiAsli = $asli->map(fn (Pengguna $siswa) => $siswa->kata_sandi);

        $latihan = $this->buat([$this->kelasSatu->id, $this->kelasDua->id], durasi: 20);
        $mulai = now()->addHour()->startOfMinute();

        $kelas = $latihan->kelas()->orderBy('nama')->withCount('siswa')->get();
        $this->assertSame(['XII DKV 1', 'XII DKV 2'], $kelas->pluck('nama')->all());
        $this->assertSame([3, 2], $kelas->pluck('siswa_count')->all());
        $this->assertSame([12, 12], $kelas->pluck('tingkat')->all());
        $this->assertSame(['DKV', 'DKV'], $kelas->pluck('jurusan')->all());

        $salinan = $kelas[0]->siswa()->orderBy('anggota_kelas.nomor_absen')->get();
        $this->assertSame(['Ahmad Fauzi', 'Siti Rahma', 'Budi Santoso'], $salinan->pluck('nama')->all());

        foreach ($salinan as $siswa) {
            $milikAsli = $asli[$siswa->nomor_induk];
            $this->assertNotSame($milikAsli->identitas, $siswa->identitas);
            $this->assertNotSame('sandiasli1', $siswa->kata_sandi_kartu);
            $this->assertSame('Islam', $siswa->agama);
        }

        // Akun asli tidak disentuh, dan sekolah asli tidak bertambah siswa.
        foreach ($asli as $nisn => $siswa) {
            $this->assertSame($sandiAsli[$nisn], $siswa->fresh()->kata_sandi);
            $this->assertTrue(Hash::check('sandiasli1', $siswa->fresh()->kata_sandi));
        }
        $this->assertSame(5, $this->sekolah->pengguna()->where('peran', Peran::Siswa)->count());

        $sesi = $this->sesi($latihan);
        // Satu ruang per kelas di jam yang sama, jam ruang sama dengan durasi.
        $this->assertSame(['XII DKV 1', 'XII DKV 2'], $sesi->pluck('ruangan')->all());
        foreach ($sesi as $ruang) {
            $this->assertTrue($ruang->jadwal_mulai->eq($mulai));
            $this->assertTrue($ruang->jadwal_selesai->eq($mulai->copy()->addMinutes(20)));
        }
        $this->assertCount(2, $sesi->pluck('kunci_pengawas')->filter()->unique());

        $siswa = $kelas[1]->siswa()->firstOrFail();
        $miliknya = PesertaUjian::where('siswa_id', $siswa->id)->with('sesi')->get();
        $this->assertSame(['XII DKV 2'], $miliknya->pluck('sesi.ruangan')->all());
    }

    // Jam selesai simulasi dipilih operator, keputusan pemilik produk 30
    // November 2026: simulasi sejam dengan durasi 30 menit. Siswa yang mulai
    // terlambat tetap mendapat durasi penuh, jadi paketnya tetap 30 menit.
    public function test_jam_selesai_simulasi_bisa_lebih_lama_dari_durasi(): void
    {
        $mulai = now()->addHour()->startOfMinute();
        $latihan = $this->buat(durasi: 30, jamSelesai: $mulai->copy()->addHour()->format('H:i'));

        $ruang = $this->sesi($latihan)->sole();
        $this->assertTrue($ruang->jadwal_mulai->eq($mulai));
        $this->assertTrue($ruang->jadwal_selesai->eq($mulai->copy()->addHour()));
        $this->assertSame([30], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('durasi_menit')->all());

        $this->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('latihan.durasi', 30)->where('latihan.lama', 60)
        );

        $mulaiLagi = now()->addHours(2)->startOfMinute();
        $this->ulangi(20, $mulaiLagi->copy()->addMinutes(45)->format('H:i'));

        $ruang = $this->sesi($latihan)->sole();
        $this->assertTrue($ruang->jadwal_selesai->eq($mulaiLagi->copy()->addMinutes(45)));
        $this->assertSame([20], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('durasi_menit')->all());
    }

    public function test_jam_selesai_sebelum_durasi_habis_ditolak(): void
    {
        $mulai = now()->addHour()->startOfMinute();
        $kiriman = ['kelas_ids' => [$this->kelasSatu->id], 'durasi_menit' => 30, 'jadwal_mulai' => $mulai->format('Y-m-d\TH:i')];

        $this->actingAs($this->operator)
            ->post('/operator/simulasi', [...$kiriman, 'jam_selesai' => $mulai->copy()->addMinutes(20)->format('H:i')])
            ->assertSessionHasErrors(['jam_selesai' => 'Jam selesai paling cepat '.$mulai->copy()->addMinutes(30)->format('H:i').'.']);
        $this->post('/operator/simulasi', [...$kiriman, 'jam_selesai' => 'jam 8'])
            ->assertSessionHasErrors('jam_selesai');

        $this->assertNull($this->sekolah->fresh()->latihan);

        $this->buat();

        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => 30,
            'jadwal_mulai' => $mulai->format('Y-m-d\TH:i'),
            'jam_selesai' => $mulai->copy()->addMinutes(10)->format('H:i'),
        ])->assertSessionHasErrors('jam_selesai');
    }

    // Ruang dan kelas simulasi urut jenjang dulu, keputusan pemilik produk 30
    // November 2026. Database laptop mengurutkan huruf mentah, jadi tanpa urut
    // jenjang 10 A sebelum 9 A. Di server yang salah justru XI sesudah XII.
    public function test_ruang_dan_kelas_simulasi_urut_jenjang_dulu(): void
    {
        $sepuluh = $this->kelasAsli('10 A', ['Andi Sepuluh']);
        $sepuluh->update(['tingkat' => 10]);
        $sembilan = $this->kelasAsli('9 A', ['Budi Sembilan']);
        $sembilan->update(['tingkat' => 9]);

        $this->buat([$sepuluh->id, $this->kelasSatu->id, $sembilan->id]);

        $urut = ['9 A', '10 A', 'XII DKV 1'];
        $this->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('latihan.sesi.0.ruang', fn ($ruang) => $ruang->pluck('nama')->all() === $urut)
                ->where('latihan.sesi.0.ruang.0.tingkat', 9)
                ->where('latihan.kelas', fn ($kelas) => $kelas->pluck('nama')->all() === $urut)
        );
        $this->get('/operator/simulasi/kartu')->assertSee('Budi Sembilan')->assertDontSee('Andi Sepuluh');
    }

    // Tiap guru dapat akun latihan sendiri, dan lembar jawaban tiap kelas
    // dipegang wali kelasnya, keputusan pemilik produk 28 November 2026.
    // Koreksi esai dan rilis nilai hanya milik guru pembuat paket.
    public function test_paket_tiap_kelas_dipegang_salinan_wali_kelasnya(): void
    {
        $this->guruAsli('Bu Rina', $this->kelasSatu);
        $this->guruAsli('Pak Andi');
        $this->guruAsli('Pak Lama', aktif: false);

        $latihan = $this->buat([$this->kelasSatu->id, $this->kelasDua->id]);

        $guru = $latihan->pengguna()->where('peran', Peran::Guru)->orderBy('id')->get()->keyBy('nama');
        $this->assertSame(['Guru Latihan', 'Bu Rina', 'Pak Andi'], $guru->keys()->all());
        $this->assertNotSame('burinag', $guru['Bu Rina']->identitas);
        $this->assertNotSame('sandiguru1', $guru['Bu Rina']->kata_sandi_kartu);

        $kelas = $latihan->kelas()->orderBy('nama')->get();
        $this->assertSame([$guru['Bu Rina']->id, $guru['Guru Latihan']->id], $kelas->pluck('wali_kelas_id')->all());

        $paket = PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->with('kelas:kelas.id')->get();
        $this->assertCount(2, $paket);
        foreach ($paket as $satu) {
            $this->assertCount(1, $satu->kelas);
            $milik = $satu->kelas->first()->id === $kelas[0]->id ? 'Bu Rina' : 'Guru Latihan';
            $this->assertSame($guru[$milik]->id, $satu->dibuat_oleh);
        }

        // Siswa di ruang XII DKV 1 mengerjakan paket milik Bu Rina.
        $ruang = $this->sesi($latihan)->firstWhere('ruangan', 'XII DKV 1');
        $this->assertSame([$guru['Bu Rina']->id], $ruang->peserta()->with('paket')->get()->pluck('paket.dibuat_oleh')->unique()->values()->all());

        $punyaGuruLatihan = $paket->firstWhere('dibuat_oleh', $guru['Guru Latihan']->id);
        $this->actingAs($guru['Bu Rina'])->get('/guru/hasil/'.$punyaGuruLatihan->id.'/rekap')->assertNotFound();
        $this->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('paket', 1)->where('paket.0.nama', 'UTS - Pengetahuan Umum - XII DKV 1')
        );
    }

    // Simulasi yang sudah ada di server naik lewat Ulangi, tanpa mencetak
    // ulang kartu siswa. Wali yang diganti operator latihan tidak ditimpa.
    public function test_ulangi_melengkapi_guru_dan_wali_tanpa_mengganti_akun_siswa(): void
    {
        $latihan = $this->buat();
        $siswa = $latihan->pengguna()->where('peran', Peran::Siswa)->orderBy('id')->pluck('identitas')->all();

        $this->guruAsli('Bu Rina', $this->kelasSatu);
        $this->guruAsli('Pak Andi');
        $this->ulangi();

        $guru = $latihan->pengguna()->where('peran', Peran::Guru)->get()->keyBy('nama');
        $this->assertSame(['Bu Rina', 'Guru Latihan', 'Pak Andi'], $guru->keys()->sort()->values()->all());
        $kelas = $latihan->kelas()->sole();
        $this->assertSame($guru['Bu Rina']->id, $kelas->wali_kelas_id);
        $this->assertSame([$guru['Bu Rina']->id], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('dibuat_oleh')->unique()->values()->all());
        $this->assertSame($siswa, $latihan->pengguna()->where('peran', Peran::Siswa)->orderBy('id')->pluck('identitas')->all());

        $kelas->update(['wali_kelas_id' => $guru['Pak Andi']->id]);
        $this->ulangi();

        $this->assertSame($guru['Pak Andi']->id, $kelas->fresh()->wali_kelas_id);
        $this->assertSame(3, $latihan->pengguna()->where('peran', Peran::Guru)->count());
        $this->assertSame([$guru['Pak Andi']->id], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('dibuat_oleh')->unique()->values()->all());
    }

    // Tab Gladi menghitung keadaan tiap ruang yang sudah dibuka lewat pintu
    // yang sama dengan papan pantau, supaya terputus di sini berarti
    // terputus di sana.
    public function test_ringkasan_menghitung_keadaan_tiap_ruang(): void
    {
        $latihan = $this->buat([$this->kelasSatu->id, $this->kelasDua->id]);
        $sesi = $this->sesi($latihan)->firstWhere('ruangan', 'XII DKV 1');
        $sesi->update(['status' => 'berjalan', 'token' => '123456', 'token_dibuka_pada' => now()]);

        [$satu, $dua, $tiga] = $sesi->peserta()->orderBy('id')->get();
        $selesai = now()->addMinutes(10);
        $satu->update(['status' => 'mengerjakan', 'mulai_pada' => now(), 'waktu_selesai' => $selesai, 'terakhir_sinkron' => now()]);
        $dua->update(['status' => 'mengerjakan', 'mulai_pada' => now()->subMinutes(10), 'waktu_selesai' => $selesai, 'terakhir_sinkron' => now()->subMinutes(5), 'terkunci' => true]);
        $tiga->update(['status' => 'dikumpulkan', 'mulai_pada' => now()->subMinutes(10), 'waktu_selesai' => $selesai, 'dikumpulkan_pada' => now()]);

        [$ruang, $belumDibuka] = SimulasiSekolah::ringkasan($latihan)['sesi'][0]['ruang'];

        $this->assertSame('XII DKV 1', $ruang['nama']);
        $this->assertSame('Sedang berjalan', $ruang['keadaan']);
        $this->assertSame(['belum_masuk' => 0, 'mengerjakan' => 1, 'terputus' => 1, 'terkunci' => 1, 'selesai' => 1], $ruang['angka']);
        $this->assertNull($ruang['pengawas']);
        $this->assertSame('XII DKV 2', $belumDibuka['nama']);
        $this->assertNull($belumDibuka['angka']);
    }

    public function test_laporan_gladi_menyebut_siswa_yang_perlu_diperhatikan(): void
    {
        $latihan = $this->buat();
        $sesi = $this->sesi($latihan)->first();
        $sesi->update(['status' => 'ditutup', 'token' => '123456', 'token_dibuka_pada' => $sesi->jadwal_mulai]);
        $mulai = $sesi->jadwal_mulai;

        [$tepat, $absen, $telat] = $sesi->peserta()->with('siswa')->orderBy('id')->get();
        $paket = $tepat->paket;
        $soal = $paket->soal()->pluck('soal.id')->all();

        $tepat->update([
            'status' => 'dikumpulkan', 'hadir' => true, 'mulai_pada' => $mulai->copy()->addMinute(),
            'waktu_selesai' => $mulai->copy()->addMinutes(16), 'dikumpulkan_pada' => $mulai->copy()->addMinutes(10),
            'soal_terpilih' => array_slice($soal, 0, 9), 'jumlah_terputus' => 2, 'jumlah_keluar' => 1, 'nilai' => 80,
        ]);
        foreach (array_slice($soal, 0, 9) as $id) {
            $tepat->jawaban()->create(['soal_id' => $id, 'teks' => 'a', 'versi_lokal' => 1]);
        }

        $telat->update([
            'status' => 'dikumpulkan', 'hadir' => true, 'mulai_pada' => $mulai->copy()->addMinutes(10),
            'waktu_selesai' => $mulai->copy()->addMinutes(25), 'dikumpulkan_pada' => $mulai->copy()->addMinutes(27),
            'soal_terpilih' => array_slice($soal, 0, 9), 'jumlah_buka_kembali' => 1,
        ]);
        $telat->jawaban()->create(['soal_id' => $soal[0], 'teks' => 'a', 'versi_lokal' => 1]);
        LogAudit::create(['sekolah_id' => $latihan->id, 'aksi' => 'perangkat_baru', 'obyek_tipe' => 'peserta_ujian', 'obyek_id' => $telat->id, 'rincian' => []]);

        $laporan = SimulasiSekolah::laporan($latihan);

        // Siswa berbeda di ruang yang sudah terjadi.
        $this->assertSame(['siswa' => 3, 'tidak_masuk' => 1, 'terputus' => 1, 'keluar' => 1, 'pindah_hp' => 1], $laporan['jumlah']);
        $this->assertCount(1, $laporan['sesi']);
        // Perhatian ketiga siswa, untuk kotak Urutkan.
        $this->assertSame(
            ['ruang' => 'XII DKV 1', 'tingkat' => 12, 'keadaan' => 'Sudah ditutup', 'perhatian' => 3, 'siswa' => 3, 'masuk' => 2, 'tidak_masuk' => 1, 'selesai' => 2, 'rata_rata' => null, 'menunggu_koreksi' => true],
            Arr::except($laporan['sesi'][0]['ruang'][0], 'id'),
        );

        $catatan = collect($laporan['perhatian'])->keyBy('nama')->map(fn ($baris) => $baris['catatan']);
        $this->assertSame(['Terputus 2 kali', 'Keluar halaman 1 kali'], $catatan[$tepat->siswa->nama]);
        $this->assertSame(['Tidak masuk'], $catatan[$absen->siswa->nama]);
        $this->assertSame(
            ['Masuk terlambat 10 menit', 'Pindah HP 1 kali', 'Dibuka kembali 1 kali', 'Dikumpulkan otomatis', '8 soal tidak dijawab'],
            $catatan[$telat->siswa->nama],
        );

        $this->operator->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp']]);
        $this->actingAs($this->operator)->get('/operator/simulasi/laporan')->assertOk()
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', 'LAPORAN GLADI BERSIH', 'SMK Uji', '/storage/logo/lambang.webp'], false)
            ->assertSee('SMK Uji')
            ->assertSee('Dikumpulkan otomatis');

        $this->actingAs($this->operatorLatihan($latihan))->get('/operator/simulasi/laporan')->assertNotFound();
    }

    public function test_cetak_akun_guru_simulasi_berkop_sekolah_asli_dengan_kelas_pegangan(): void
    {
        $this->guruAsli('Bu Rina', $this->kelasSatu);
        $latihan = $this->buat([$this->kelasSatu->id, $this->kelasDua->id]);
        $rina = $latihan->pengguna()->where('nama', 'Bu Rina')->sole();

        $this->get('/operator/simulasi/akun-guru')->assertOk()
            ->assertSee('DAFTAR AKUN GURU SIMULASI')
            ->assertSee('SMK Uji')
            ->assertSee($rina->identitas)
            ->assertSee($rina->kata_sandi_kartu)
            ->assertSeeInOrder(['Bu Rina', 'XII DKV 1', 'Guru Latihan', 'XII DKV 2'])
            ->assertDontSee('burinag');

        // Tabel akun guru sekolah asli tanpa kolom kelas dan tanpa sebutan simulasi.
        $this->get('/operator/staf/akun-guru')->assertOk()->assertSee('burinag')->assertDontSee('SIMULASI');

        $this->actingAs($this->operatorLatihan($latihan))->get('/operator/simulasi/akun-guru')->assertNotFound();
    }

    public function test_halaman_simulasi_kosong_menawarkan_kelas_asli_dan_ada_di_menu_lainnya(): void
    {
        $this->actingAs($this->operator)->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Simulasi')
                ->where('latihan', null)
                ->where('pilihanKelas.0.nama', 'XII DKV 1')
                ->where('pilihanKelas.0.jumlah_siswa', 3)
                ->where('pilihanKelas.1.jumlah_siswa', 2)
                ->where('tautan.5.judul', 'Pengaturan')
                ->where('tautan.5.butir.1.nama', 'Simulasi')
                ->where('tautan.5.butir.1.sedang', true)
        );
    }

    // Dikelompokkan per jenjang di layar sejak 28 November 2026, jadi server
    // mengirim jenjang lebih dulu, baru abjad nama.
    public function test_pilihan_kelas_urut_jenjang_dan_membawa_jenjangnya(): void
    {
        $this->kelasAsli('X TLM', ['Rina Wati'])->update(['tingkat' => 10]);

        $this->actingAs($this->operator)->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('pilihanKelas.0.nama', 'X TLM')
                ->where('pilihanKelas.0.tingkat', 10)
                ->where('pilihanKelas.0.jenjang', 'Kelas X')
                ->where('pilihanKelas.1.nama', 'XII DKV 1')
                ->where('pilihanKelas.1.jenjang', 'Kelas XII')
        );
    }

    public function test_kelas_sekolah_lain_tahun_lalu_dan_durasi_ditolak(): void
    {
        $lain = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $tahunLain = $lain->tahunAjaran()->create(['nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelasLain = $lain->kelas()->create(['tahun_ajaran_id' => $tahunLain->id, 'nama' => 'X A', 'tingkat' => 10]);

        $tahunLalu = $this->sekolah->tahunAjaran()->create(['nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        $kelasLalu = $this->sekolah->kelas()->create(['tahun_ajaran_id' => $tahunLalu->id, 'nama' => 'XI DKV 1', 'tingkat' => 11]);

        $jam = now()->addHour()->format('Y-m-d\TH:i');

        $this->actingAs($this->operator)
            ->post('/operator/simulasi', ['kelas_ids' => [$kelasLain->id], 'durasi_menit' => 15, 'jadwal_mulai' => $jam])
            ->assertSessionHasErrors('kelas_ids.0');
        $this->post('/operator/simulasi', ['kelas_ids' => [$kelasLalu->id], 'durasi_menit' => 15, 'jadwal_mulai' => $jam])
            ->assertSessionHasErrors('kelas_ids.0');
        $this->post('/operator/simulasi', ['kelas_ids' => [], 'durasi_menit' => 15, 'jadwal_mulai' => $jam])
            ->assertSessionHasErrors('kelas_ids');
        $this->post('/operator/simulasi', ['kelas_ids' => [$this->kelasSatu->id], 'durasi_menit' => 4, 'jadwal_mulai' => $jam])
            ->assertSessionHasErrors('durasi_menit');
        $this->post('/operator/simulasi', ['kelas_ids' => [$this->kelasSatu->id], 'durasi_menit' => 121, 'jadwal_mulai' => $jam])
            ->assertSessionHasErrors('durasi_menit');

        $this->assertNull($this->sekolah->fresh()->latihan);

        $this->buat();

        $this->post('/operator/simulasi/ulangi', ['durasi_menit' => 121, 'jadwal_mulai' => $jam])
            ->assertSessionHasErrors('durasi_menit');
    }

    public function test_jumlah_siswa_dibatasi(): void
    {
        $besar = $this->sekolah->kelas()->create(['tahun_ajaran_id' => $this->tahun->id, 'nama' => 'X Besar', 'tingkat' => 10]);
        $hash = Hash::make('sandiasli1');

        foreach (range(1, SimulasiSekolah::SISWA_PALING_BANYAK) as $nomor) {
            $id = DB::table('pengguna')->insertGetId([
                'sekolah_id' => $this->sekolah->id,
                'peran' => 'siswa',
                'nama' => 'Siswa '.$nomor,
                'identitas' => 'besar'.$nomor,
                'kata_sandi' => $hash,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('anggota_kelas')->insert(['kelas_id' => $besar->id, 'siswa_id' => $id]);
        }

        $this->actingAs($this->operator)->post('/operator/simulasi', [
            'kelas_ids' => [$besar->id, $this->kelasSatu->id],
            'durasi_menit' => 15,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('kelas_ids');

        $this->assertNull($this->sekolah->fresh()->latihan);
    }

    public function test_operator_latihan_memantau_ruang_latihan_saja(): void
    {
        $latihan = $this->buat();
        $operator = $this->operatorLatihan($latihan);
        auth()->logout();

        $this->post('/masuk', [
            'identitas' => $operator->identitas,
            'kata_sandi' => $operator->kata_sandi_kartu,
            'sekolah_id' => $latihan->id,
        ])->assertRedirect(route('operator.beranda'));

        $this->actingAs($operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->count('sesi', 1)
                ->where('sesi.0.ruangan', 'XII DKV 1')
                ->where('sesi.0.nomor_sesi', 1)
        );

        // Alamatnya 404 untuk operator latihan, jadi butirnya tidak ada, dan
        // Pengaturan sekolah yang tinggal sendiri tidak dijadikan induk.
        $this->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('adalahLatihan', true)
                ->where('tautan.5.judul', '')
                ->where('tautan.5.ikon', null)
                ->where('tautan.5.butir', fn ($butir) => collect($butir)->pluck('nama')->all() === ['Pengaturan sekolah'])
        );

        $this->get('/operator/simulasi')->assertNotFound();
    }

    // Tanpa penjaga ini Operator Latihan membuat latihan di dalam latihan,
    // atau membuat tagihan Tripay untuk sekolah tiruan.
    public function test_operator_latihan_tidak_bisa_membuat_simulasi_atau_membayar(): void
    {
        $latihan = $this->buat();
        $operator = $this->operatorLatihan($latihan);
        $kelasLatihan = $latihan->kelas()->firstOrFail();
        $jam = now()->addHour()->format('Y-m-d\TH:i');

        $this->actingAs($operator)
            ->post('/operator/simulasi', ['kelas_ids' => [$kelasLatihan->id], 'durasi_menit' => 15, 'jadwal_mulai' => $jam])
            ->assertNotFound();
        $this->post('/operator/simulasi/ulangi', ['durasi_menit' => 15, 'jadwal_mulai' => $jam])->assertNotFound();
        $this->delete('/operator/simulasi')->assertNotFound();
        $this->get('/operator/simulasi/kartu')->assertNotFound();
        $this->post('/operator/langganan/bayar', ['metode' => 'QRIS', 'surel' => 'a@b.id'])->assertNotFound();

        $this->assertSame(1, Sekolah::whereNotNull('latihan_untuk_id')->count());
    }

    public function test_kata_sandi_operator_latihan_yang_diganti_tidak_tampil_lagi(): void
    {
        $latihan = $this->buat();
        $operator = $this->operatorLatihan($latihan);

        $this->actingAs($operator)->put('/operator/akun/kata-sandi', [
            'kata_sandi_lama' => $operator->kata_sandi_kartu,
            'kata_sandi' => 'sandibaru123',
        ])->assertSessionHas('berhasil');

        $this->assertNull(SimulasiSekolah::ringkasan($latihan->fresh())['operator']['kata_sandi']);
    }

    // Simulasi dari sebelum 22 November 2026 tanpa operator latihan dan tanpa
    // link pengawas bersama.
    public function test_ulangi_simulasi_lama_menambah_operator_dan_mengganti_durasi(): void
    {
        $latihan = $this->buat();
        $this->operatorLatihan($latihan)->delete();
        $latihan->forceFill(['kunci_pengawas' => null])->save();

        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => 45,
            'jadwal_mulai' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        $this->assertNotNull($this->operatorLatihan($latihan));
        $this->assertNotNull($latihan->fresh()->kunci_pengawas);
        $this->assertSame([45], PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->pluck('durasi_menit')->all());
    }

    // Hapus logo di sekolah latihan akan menghapus berkas milik sekolah asli.
    public function test_kedua_logo_tidak_disalin_ke_sekolah_latihan(): void
    {
        $this->sekolah->update(['tampilan' => ['warna' => 'ungu', 'logo' => 'logo/a.webp', 'logo_kedua' => 'logo/b.webp', 'ttd_kepala' => 'ttd/c.png']]);

        $this->assertSame(['warna' => 'ungu'], $this->buat()->tampilan);
    }

    public function test_simulasi_kedua_ditolak(): void
    {
        $this->buat();

        $this->post('/operator/simulasi', [
            'kelas_ids' => [$this->kelasSatu->id],
            'durasi_menit' => 15,
            'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('pesan');

        $this->assertSame(1, Sekolah::whereNotNull('latihan_untuk_id')->count());
    }

    // Menambah satu langkah di layar masuk siswa pada pagi hari ujian jauh
    // lebih mahal daripada kelihatannya, aturan 20 September 2026.
    public function test_layar_masuk_sekolah_tunggal_tidak_berubah(): void
    {
        $latihan = $this->buat();
        auth()->logout();

        $this->get('/masuk')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sekolah', [])
                ->where('merek.nama', 'SMK Uji')
        );

        $this->post('/masuk', ['identitas' => 'operator', 'kata_sandi' => 'rahasia123'])
            ->assertRedirect(route('operator.beranda'));
        auth()->logout();

        $guru = $latihan->pengguna()->where('peran', Peran::Guru)->firstOrFail();

        $this->get('/'.$latihan->kode)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sekolahId', $latihan->id)
        );

        $this->post('/masuk', [
            'identitas' => $guru->identitas,
            'kata_sandi' => $guru->kata_sandi_kartu,
            'sekolah_id' => $latihan->id,
        ])->assertRedirect(route('guru.beranda'));
    }

    public function test_superadmin_tidak_menghitung_dan_tidak_bisa_membuka_sekolah_latihan(): void
    {
        $latihan = $this->buat();

        // Lima siswa asli saja, salinannya di sekolah latihan tidak dihitung.
        $this->assertSame([$this->sekolah->id], array_column(DaftarSekolah::ringkas(), 'id'));
        $this->assertSame(5, DaftarSekolah::ringkasan()['siswa']);

        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->get('/superadmin/sekolah/'.$latihan->id)->assertNotFound();
        $this->get('/superadmin/sekolah/'.$this->sekolah->id)->assertOk();
    }

    public function test_ulangi_membuang_ujian_yang_sudah_dikerjakan_tetapi_akun_tetap(): void
    {
        $latihan = $this->buat();
        $sesiLama = $this->sesi($latihan)->first();
        $peserta = $sesiLama->peserta()->firstOrFail();
        $soal = $peserta->paket->soal()->firstOrFail();

        $peserta->update(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()]);
        $peserta->jawaban()->create(['soal_id' => $soal->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        $akun = $latihan->pengguna()->orderBy('id')->pluck('id')->all();

        $this->post('/operator/simulasi/ulangi', [
            'durasi_menit' => 15,
            'jadwal_mulai' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('berhasil');

        $this->assertNull(SesiUjian::find($sesiLama->id));
        $this->assertNull(PesertaUjian::find($peserta->id));
        $this->assertSame($akun, $latihan->pengguna()->orderBy('id')->pluck('id')->all());
        $this->assertSame('belum_masuk', $this->sesi($latihan)->first()->peserta()->firstOrFail()->status);
    }

    public function test_hapus_simulasi_dan_hapus_sekolah_asli_bersih_walaupun_sudah_diujikan(): void
    {
        $latihan = $this->buat();
        $peserta = $this->sesi($latihan)->first()->peserta()->firstOrFail();
        $peserta->jawaban()->create(['soal_id' => $peserta->paket->soal()->firstOrFail()->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        $this->delete('/operator/simulasi')->assertSessionHas('berhasil');
        $this->assertNull(Sekolah::find($latihan->id));
        $this->assertSame(0, Pengguna::where('sekolah_id', $latihan->id)->count());
        $this->assertSame(5, $this->sekolah->pengguna()->where('peran', Peran::Siswa)->count());

        $latihan = $this->buat();
        $peserta = $this->sesi($latihan)->first()->peserta()->firstOrFail();
        $peserta->jawaban()->create(['soal_id' => $peserta->paket->soal()->firstOrFail()->id, 'teks' => 'coba', 'versi_lokal' => 1]);

        HapusSekolah::hapus($this->sekolah->fresh());

        $this->assertSame(0, Sekolah::count());
    }

    public function test_operator_lain_tidak_menyentuh_simulasi_sekolah_ini(): void
    {
        $latihan = $this->buat();
        $lain = $this->operatorDi(Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]), 'operatorlain');

        $this->actingAs($lain)->delete('/operator/simulasi')->assertNotFound();
        $this->post('/operator/simulasi/ulangi', ['durasi_menit' => 15, 'jadwal_mulai' => now()->addHour()->format('Y-m-d\TH:i')])->assertNotFound();
        $this->get('/operator/simulasi/kartu')->assertNotFound();

        $this->assertNotNull(Sekolah::find($latihan->id));
    }

    public function test_kartu_simulasi_per_kelas_berjudul_simulasi_dan_bertanda_air(): void
    {
        $latihan = $this->buat([$this->kelasSatu->id, $this->kelasDua->id]);
        $kedua = $latihan->kelas()->where('nama', 'XII DKV 2')->sole();

        // QR kartu latihan membuka alamat masuk sekolah latihan, bukan sekolah asli.
        $this->get('/operator/simulasi/kartu')->assertOk()
            ->assertSee('Siti Rahma')
            ->assertDontSee('Dewi Lestari')
            ->assertSee('Kartu peserta simulasi')
            ->assertSee('class="tanda-air"', false)
            ->assertSee('data-alamat-masuk="'.url($latihan->kode).'"', false);
        $this->get('/operator/simulasi/kartu?kelas='.$kedua->id)->assertOk()->assertSee('Dewi Lestari');

        // Cetak semua kartu, tiap kelas satu lembar.
        $semua = $this->get('/operator/simulasi/kartu?kelas=semua')->assertOk()
            ->assertSee('Siti Rahma')
            ->assertSee('Dewi Lestari')
            ->assertSee('class="tanda-air"', false);
        $this->assertSame(2, substr_count($semua->getContent(), 'class="lembar"'));

        // Kartu sekolah asli tanpa keduanya.
        $this->get('/operator/kartu/'.$this->kelasSatu->id)->assertOk()
            ->assertDontSee('Kartu peserta simulasi')
            ->assertDontSee('class="tanda-air"', false);

        $lain = Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true]);
        $tahun = $lain->tahunAjaran()->create(['nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelasLain = $lain->kelas()->create(['tahun_ajaran_id' => $tahun->id, 'nama' => 'X A', 'tingkat' => 10]);

        $this->get('/operator/simulasi/kartu?kelas='.$kelasLain->id)->assertNotFound();
    }

    // Tab jenjang di Cetak semua kartu simulasi tetap membawa ?kelas=semua.
    public function test_kartu_simulasi_semua_kelas_bisa_per_jenjang(): void
    {
        $sepuluh = $this->kelasAsli('X DKV 1', ['Andi Saputra']);
        $sepuluh->update(['tingkat' => 10]);
        $this->buat([$this->kelasSatu->id, $sepuluh->id]);

        $semua = $this->get('/operator/simulasi/kartu?kelas=semua')->assertOk();
        $this->assertSame(['Semua', 'Kelas X', 'Kelas XII'], array_column($semua->viewData('tabJenjang'), 'label'));
        $this->assertStringContainsString('kelas=semua', $semua->viewData('tabJenjang')[1]['alamat']);

        $this->get('/operator/simulasi/kartu?kelas=semua&jenjang=10')->assertOk()
            ->assertSee('Andi Saputra')
            ->assertDontSee('Siti Rahma');
    }

    // Nama berkas yang diunduh dari simulasi menyebut simulasi, supaya tidak
    // tertukar dengan berkas sungguhan. Keputusan pemilik produk 29 November
    // 2026. PDF dinamai browser dari <title>.
    public function test_nama_berkas_unduhan_simulasi_menyebut_simulasi(): void
    {
        $this->guruAsli('Bu Rina', $this->kelasSatu);
        $latihan = $this->buat();

        $this->get('/operator/simulasi/kartu')->assertSee('<title>Kartu simulasi UTS XII DKV 1</title>', false);
        $this->get('/operator/kartu/'.$this->kelasSatu->id)->assertSee('<title>Kartu UTS XII DKV 1</title>', false);
        $this->get('/operator/simulasi/akun-guru')->assertSee('<title>Akun guru simulasi SMK Uji</title>', false);
        $this->get('/operator/staf/akun-guru')->assertSee('<title>Akun guru SMK Uji</title>', false);
        $this->get('/operator/simulasi/laporan')->assertSee('<title>Laporan simulasi SMK Uji</title>', false);

        $sesi = $this->sesi($latihan)->first();
        $this->actingAs($this->operatorLatihan($latihan))
            ->get('/pengawas/sesi/'.$sesi->id.'/daftar-hadir')
            ->assertSee('<title>Daftar hadir simulasi '.$sesi->ruangan.'</title>', false);
        $this->get('/operator/unduh-data')->assertDownload('Data simulasi SMK Uji.xlsx');

        $paket = PaketUjian::where('sekolah_id', $latihan->id)->where('status', 'terkunci')->orderBy('id')->first();
        $this->assertStringStartsWith('Rekap_Nilai_Simulasi_', RekapNilaiExcel::namaBerkas($paket));
        $this->assertStringContainsString('Soal_Pilihan_Ganda_Simulasi_', EksporSoal::unduh($paket, 'pg')->headers->get('content-disposition'));
    }

    public function test_mengarsipkan_sekolah_asli_mematikan_sekolah_latihannya(): void
    {
        $latihan = $this->buat();

        $pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($pemilik)->put('/superadmin/sekolah/'.$this->sekolah->id.'/arsip')->assertSessionHas('berhasil');

        $this->assertFalse($latihan->fresh()->aktif);
    }

    // Pulihkan ruang juga di tab Gladi, keputusan pemilik produk 30 November
    // 2026. Ruang latihan bukan milik sekolah operator asli, jadi lewat alamat
    // simulasi sendiri.
    public function test_operator_asli_memulihkan_ruang_latihan_yang_ditutup_lebih_awal(): void
    {
        $latihan = $this->buat();
        $ruang = $this->sesi($latihan)->first();
        $pengawas = Pengguna::create([
            'sekolah_id' => $latihan->id,
            'peran' => Peran::Pengawas,
            'nama' => 'Bu Rina',
            'identitas' => 'pengawas-salahruang1',
            'kata_sandi' => 'rahasia12345',
        ]);
        $ruang->forceFill(['status' => 'ditutup', 'token' => null, 'token_dibuka_pada' => now(), 'pengawas_id' => $pengawas->id])->save();

        $this->get('/operator/simulasi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('latihan.sesi.0.ruang.0.ditutup_awal', true)
                ->where('latihan.sesi.0.ruang.0.sudah_mulai', 0)
                ->where('latihan.sesi.0.ruang.0.pulihkan', 'ulang')
        );

        $this->post('/operator/simulasi/ruang/'.$ruang->id.'/pulihkan')->assertSessionHas('berhasil');

        $this->assertSame('terjadwal', $ruang->fresh()->status);
        $this->assertNull($ruang->fresh()->pengawas_id);
    }

    public function test_alamat_pulihkan_simulasi_hanya_untuk_ruang_latihan(): void
    {
        $latihan = $this->buat();
        $ruang = $this->sesi($latihan)->first();
        $ruang->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $ruangAsli = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS · XII DKV 1',
            'ruangan' => 'XII DKV 1',
            'jadwal_mulai' => now(),
            'jadwal_selesai' => now()->addHour(),
            'status' => 'ditutup',
        ]);

        $this->post('/operator/simulasi/ruang/'.$ruangAsli->id.'/pulihkan')->assertNotFound();
        $this->assertSame('ditutup', $ruangAsli->fresh()->status);

        $this->actingAs($this->operatorLatihan($latihan))
            ->post('/operator/simulasi/ruang/'.$ruang->id.'/pulihkan')
            ->assertNotFound();
        $this->assertSame('ditutup', $ruang->fresh()->status);
    }
}
