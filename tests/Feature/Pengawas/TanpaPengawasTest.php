<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\LanggananNotifikasi;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Operator bisa mematikan mode pengawas untuk seluruh sekolah, keputusan
// pemilik produk 27 November 2026. Ruang UTS dan UAS terbuka sendiri 10 menit
// sebelum mulai tanpa daftar hadir, siswa tetap mengetik token, link pengawas
// tidak berlaku, dan siswa yang keluar halaman tetap terkunci lalu dibuka
// operator. Ulangan harian tetap dijaga gurunya.
class TanpaPengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        // Ruang di tes ini mulai beberapa menit sampai beberapa jam lagi. Jam
        // tetap supaya tidak jatuh ke hari berikutnya kalau dijalankan malam.
        $this->travelTo(today()->setTime(9, 0));

        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_operator_mematikan_dan_menyalakan_mode_pengawas(): void
    {
        $this->assertTrue($this->sekolah()->pakai_pengawas);

        $this->actingAs($this->operator)
            ->put('/pengawas/mode', ['pakai_pengawas' => false])
            ->assertSessionHas('berhasil');

        $this->assertFalse($this->sekolah()->pakai_pengawas);

        $this->actingAs($this->operator)
            ->put('/pengawas/mode', ['pakai_pengawas' => true])
            ->assertSessionHas('berhasil');

        $this->assertTrue($this->sekolah()->pakai_pengawas);
    }

    public function test_hanya_operator_yang_bisa_mengubah_mode(): void
    {
        $pengawas = $this->buatAkun(Peran::Pengawas, 'pengawas-lain');

        foreach ([$this->guru, $this->siswa, $pengawas] as $orang) {
            $this->actingAs($orang)->put('/pengawas/mode', ['pakai_pengawas' => false])->assertForbidden();
        }

        $this->assertTrue($this->sekolah()->pakai_pengawas);
    }

    public function test_sekolah_lain_tidak_ikut_berubah_dan_isiannya_wajib(): void
    {
        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);

        $this->actingAs($this->operator)
            ->put('/pengawas/mode', ['pakai_pengawas' => 'mungkin'])
            ->assertSessionHasErrors('pakai_pengawas');

        $this->actingAs($this->operator)->put('/pengawas/mode', ['pakai_pengawas' => false]);

        $this->assertTrue($tetangga->fresh()->pakai_pengawas);
    }

    // Model yang baru dibuat tidak membaca bawaan database. Tanpa nilai bawaan
    // di model, sekolah baru terbaca tanpa pengawas.
    public function test_sekolah_baru_memakai_pengawas(): void
    {
        $this->assertTrue((new Sekolah)->pakaiPengawas());
        $this->assertTrue(Sekolah::create(['nama' => 'SMK Baru', 'aktif' => true])->pakaiPengawas());
    }

    public function test_ruang_terbuka_sendiri_sepuluh_menit_sebelum_mulai(): void
    {
        $mulai = now()->addMinutes(30)->startOfMinute();
        $this->ruangTerjadwal($mulai);
        $this->matikan();

        $this->travelTo($mulai->copy()->subMinutes(11));
        $this->artisan('ujian:buka-ruang-sendiri')->assertSuccessful();
        $this->assertSame('terjadwal', $this->sesi->fresh()->status);

        $this->travelTo($mulai->copy()->subMinutes(10));
        $this->artisan('ujian:buka-ruang-sendiri')->assertSuccessful();

        $sesi = $this->sesi->fresh();
        $this->assertSame('berjalan', $sesi->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $sesi->token);
        $this->assertTrue($this->peserta->fresh()->hadir, 'Tanpa daftar hadir semua siswa dianggap hadir.');

        $this->artisan('ujian:buka-ruang-sendiri');

        $this->assertSame($sesi->token, $this->sesi->fresh()->token, 'Token yang sudah dibagikan tidak boleh berubah.');
    }

    public function test_penjadwal_membuka_ruang_tiap_menit(): void
    {
        $tugas = collect(app(Schedule::class)->events())
            ->first(fn ($satu) => str_contains($satu->command, 'ujian:buka-ruang-sendiri'));

        $this->assertNotNull($tugas, 'Tanpa jadwal, ruang tanpa pengawas tidak pernah terbuka kalau operator tidak membuka layar Pengawasan.');
        $this->assertSame('* * * * *', $tugas->expression);
        $this->assertTrue($tugas->withoutOverlapping);
        // Kunci yang tertinggal dari proses yang mati paksa lepas sendiri
        // sesudah 10 menit, bukan 24 jam bawaan Laravel.
        $this->assertSame(10, $tugas->expiresAt);
    }

    public function test_sekolah_yang_memakai_pengawas_tidak_terbuka_sendiri(): void
    {
        $this->ruangTerjadwal(now()->addMinutes(5));

        $this->artisan('ujian:buka-ruang-sendiri');

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
    }

    // Ulangan harian dijaga gurunya. Ruang tanpa siswa tidak perlu token.
    // Siswa yang belum mulai sudah tidak bisa mulai sesudah jam selesai ruang.
    public function test_ulangan_ruang_kosong_dan_ruang_yang_lewat_tidak_dibuka(): void
    {
        $this->matikan();
        $this->ruangTerjadwal(now()->addMinutes(5));

        $ulangan = $this->ruang('Ruang Ulangan', now()->addMinutes(5), $this->paketUlangan());
        $kosong = $this->ruang('Ruang Kosong', now()->addMinutes(5), isi: false);
        $lewat = $this->ruang('Ruang Lewat', now()->subHours(3));

        $this->artisan('ujian:buka-ruang-sendiri');

        $this->assertSame('berjalan', $this->sesi->fresh()->status);

        foreach ([$ulangan, $kosong, $lewat] as $sesi) {
            $this->assertSame('terjadwal', $sesi->fresh()->status, $sesi->ruangan.' tidak boleh dibuka.');
        }
    }

    public function test_sekolah_yang_diarsipkan_tidak_dibuka(): void
    {
        $this->ruangTerjadwal(now()->addMinutes(5));
        $this->sekolah()->forceFill(['pakai_pengawas' => false, 'aktif' => false])->save();

        $this->artisan('ujian:buka-ruang-sendiri');

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
    }

    // Jaring kalau penjadwal mati. Token sudah ada di balasan yang sama, dan
    // ruang sekolah lain tidak ikut tersentuh.
    public function test_beranda_pengawasan_operator_membuka_ruang_yang_waktunya_tiba(): void
    {
        $this->ruangTerjadwal(now()->addMinutes(5));
        $nanti = $this->ruang('Ruang Siang', now()->addHours(3));
        $tetangga = $this->ruangSekolahLain(now()->addMinutes(5));
        $this->matikan();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Beranda')
                ->where('pakaiPengawas', false)
                ->where('sesi.0.ruangan', 'Ruang 3')
                ->where('sesi.0.status', 'berjalan')
                ->where('sesi.0.token', fn ($token) => preg_match('/^\d{6}$/', (string) $token) === 1)
                ->where('sesi.0.terbuka_sendiri', false)
                ->where('sesi.1.ruangan', 'Ruang Siang')
                ->where('sesi.1.terbuka_sendiri', true)
                ->where('sesi.1.bisa_dibuka_pada', $nanti->jadwal_mulai->copy()->subMinutes(10)->format('H:i'))
        );

        $this->assertSame('terjadwal', $nanti->fresh()->status);
        $this->assertSame('terjadwal', $tetangga->fresh()->status);
    }

    public function test_papan_pantau_dan_tanya_ringkas_operator_membuka_ruangnya(): void
    {
        $this->ruangTerjadwal(now()->addMinutes(5));
        $this->matikan();

        $this->actingAs($this->operator)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/PapanPantau')
                ->where('pakaiPengawas', false)
                ->where('sesi.status', 'berjalan')
        );

        $this->ruangTerjadwal(now()->addMinutes(5));

        $this->actingAs($this->operator)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau?ringkas=1')
            ->assertOk();

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
    }

    public function test_akun_pengawas_ditolak_di_semua_pintu_saat_mode_mati(): void
    {
        $pengawas = $this->buatAkun(Peran::Pengawas, 'pengawas-ruang-3');
        $this->sesi->forceFill(['pengawas_id' => $pengawas->id])->save();

        $this->actingAs($pengawas)->get('/pengawas/sesi/'.$this->sesi->id)->assertOk();

        $this->matikan();
        $pengawas->unsetRelation('sekolah');

        $this->actingAs($pengawas)->get('/pengawas/sesi/'.$this->sesi->id)->assertForbidden();
        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertForbidden();
        $this->actingAs($pengawas)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertForbidden();
        $this->actingAs($pengawas)->post('/pengawas/sesi/'.$this->sesi->id.'/tutup')->assertForbidden();

        $this->actingAs($pengawas)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 0)->where('pakaiPengawas', false)
        );

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
    }

    public function test_link_ruang_dan_link_bersama_menulis_tanpa_pengawas(): void
    {
        $this->sesi->forceFill(['kunci_pengawas' => 'k7m2pq', 'pengawas_id' => null])->save();
        $this->sekolah()->forceFill(['kunci_pengawas' => 'h4tw8r', 'pakai_pengawas' => false])->save();

        $this->get('/p/k7m2pq')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Pengawas/Masuk')->where('keadaan', 'tanpa_pengawas')
        );
        $this->post('/p/k7m2pq', ['nama' => 'Pak Andi'])->assertRedirect('/p/k7m2pq');

        $this->get('/j/h4tw8r')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Pengawas/Jaga')->where('keadaan', 'tanpa_pengawas')
        );
        $this->post('/j/h4tw8r', ['nama' => 'Bu Rina', 'sesi_id' => $this->sesi->id])->assertRedirect('/j/h4tw8r');

        $this->assertSame(0, Pengguna::where('peran', Peran::Pengawas)->count());
        $this->assertNull($this->sesi->fresh()->pengawas_id);
        $this->assertGuest();
    }

    public function test_link_tidak_dibuatkan_saat_mode_mati(): void
    {
        $this->matikan();

        $this->actingAs($this->operator)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/link')
            ->assertSessionHas('pesan');
        $this->actingAs($this->operator)->post('/pengawas/link-bersama')->assertSessionHas('pesan');

        $this->assertNull($this->sesi->fresh()->kunci_pengawas);
        $this->assertNull($this->sekolah()->kunci_pengawas);
    }

    public function test_guru_tetap_memegang_ruang_ulangan_harian(): void
    {
        $ulangan = $this->ruang('XII DKV 1', now()->subMinutes(5), $this->paketUlangan());
        $ulangan->forceFill(['pengawas_id' => $this->guru->id, 'status' => 'berjalan', 'token' => '135790', 'token_dibuka_pada' => now()])->save();
        $this->matikan();

        // Ruang UAS milik fixture dipegang guru yang sama, dan itu yang ditolak.
        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$this->sesi->id)->assertForbidden();

        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$ulangan->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pakaiPengawas', true)
        );

        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 1)->where('sesi.0.id', $ulangan->id)
        );
    }

    public function test_butir_pengawasan_guru_hilang_kalau_hanya_ruang_ujian(): void
    {
        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tautan.0.butir.4.nama', 'Pengawasan')
        );

        $this->matikan();

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('tautan.0.butir', 4)
        );
    }

    public function test_siswa_masuk_dengan_token_dan_yang_terkunci_dibuka_operator(): void
    {
        $mulai = now()->addMinutes(5)->startOfMinute();
        $this->ruangTerjadwal($mulai);
        $this->matikan();
        $this->artisan('ujian:buka-ruang-sendiri');
        $this->travelTo($mulai);

        $tokenSesi = $this->mulaiUjian($this->sesi->fresh()->token)['token_sesi'];

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/sinkron', ['perubahan' => [], 'keluar' => 1], ['X-Token-Sesi' => $tokenSesi])
            ->assertOk()
            ->assertJsonPath('terkunci', true);

        $this->actingAs($this->guru)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertForbidden();
        $this->assertTrue($this->peserta->fresh()->terkunci);

        $this->actingAs($this->operator)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertOk();
        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    public function test_notifikasi_tidak_dikirim_ke_pengawas_saat_mode_mati(): void
    {
        $this->withoutDefer();
        config([
            'services.notifikasi.publik' => 'BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8',
            'services.notifikasi.rahasia' => 'yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw',
            'services.notifikasi.subjek' => 'https://ujian.contoh.sch.id',
        ]);
        Http::fake(['fcm.googleapis.com/*' => Http::response('', 201)]);

        LanggananNotifikasi::create([
            'pengguna_id' => $this->guru->id,
            'sesi_id' => $this->sesi->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/hp-pengawas',
            'kunci_p256dh' => 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4',
            'kunci_auth' => 'BTBZMqHH6r4Tts7J_aSIgg',
        ]);
        $this->matikan();

        $tokenSesi = $this->mulaiUjian()['token_sesi'];

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/sinkron', ['perubahan' => [], 'keluar' => 1], ['X-Token-Sesi' => $tokenSesi])
            ->assertOk();

        Http::assertNothingSent();
    }

    // Tidak ada yang melihat siapa yang datang, jadi kertasnya tidak boleh
    // menulis semua siswa hadir.
    public function test_daftar_hadir_kertas_tidak_menulis_kehadiran(): void
    {
        $andi = $this->siswaBaru('Andi Saputra');
        $this->sesi->peserta()->create(['siswa_id' => $andi->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);
        $this->matikan();

        $balasan = $this->actingAs($this->operator)
            ->get('/pengawas/sesi/'.$this->sesi->id.'/daftar-hadir')
            ->assertOk()
            ->assertDontSee('Tidak hadir</td>', false);

        $lembar = $balasan->viewData('ruang')[0]['lembar'][0];
        $this->assertNull($lembar['hadir']);
        $this->assertNull($lembar['tidakHadir']);

        $hari = $this->actingAs($this->operator)->get('/pengawas/daftar-hadir/'.today()->toDateString())->assertOk();
        $this->assertNull($hari->viewData('ruang')[0]['lembar'][0]['hadir']);
    }

    public function test_layar_operator_dan_siswa_membawa_mode_pengawas(): void
    {
        $nanti = $this->ruang('Ruang Siang', now()->addHours(3));
        $this->matikan();

        $this->actingAs($this->operator)->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pakaiPengawas', false)
        );
        $this->actingAs($this->operator)->get('/operator/sesi')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pakaiPengawas', false)
        );
        $this->actingAs($this->operator)->get('/operator/sesi/'.$nanti->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('pakaiPengawas', false)
                ->where('terbukaSendiriPada', $nanti->jadwal_mulai->copy()->subMinutes(10)->format('H:i'))
        );
        $this->actingAs($this->operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('alur.4.kalimat', 'Bagikan token dan pantau siswa.')
        );

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('pakaiPengawas', false)
                ->where('ujian.0.pakai_pengawas', false)
                ->where('ujian.0.buka_pada', $this->sesi->jadwal_mulai->copy()->subMinutes(10)->format('H:i'))
        );

        $this->mulaiUjian();

        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pakaiPengawas', false)
        );
    }

    // Ulangan harian dijaga gurunya, jadi layar siswanya tetap menyebut
    // pengawas walaupun sekolahnya tanpa pengawas.
    public function test_layar_siswa_ulangan_harian_tetap_menyebut_pengawas(): void
    {
        $this->sesi->peserta()->delete();
        $ulangan = $this->ruang('XII DKV 1', now()->subMinutes(5), isi: false);
        $ulangan->forceFill(['status' => 'berjalan', 'token' => '135790', 'token_dibuka_pada' => now()])->save();
        $ulangan->peserta()->create([
            'siswa_id' => $this->siswa->id,
            'paket_id' => $this->paketUlangan(soal: true)->id,
            'status' => 'belum_masuk',
            'hadir' => true,
        ]);
        $this->matikan();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('ujian.0.pakai_pengawas', true)
        );

        $this->mulaiUjian('135790');

        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pakaiPengawas', true)
        );
    }

    private function sekolah(): Sekolah
    {
        return Sekolah::findOrFail($this->guru->sekolah_id);
    }

    // Akun di tes dipakai ulang antarpermintaan bersama relasi yang sudah
    // termuat, jadi sekolahnya dibaca ulang supaya modenya ikut.
    private function matikan(): void
    {
        $this->sekolah()->forceFill(['pakai_pengawas' => false])->save();

        foreach ([$this->guru, $this->operator, $this->siswa] as $orang) {
            $orang->unsetRelation('sekolah');
        }
    }

    // Ruang milik fixture, dijadikan belum dibuka dan belum dicentang.
    private function ruangTerjadwal(Carbon $mulai): void
    {
        $this->sesi->forceFill([
            'status' => 'terjadwal',
            'token' => null,
            'token_dibuka_pada' => null,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
        ])->save();

        $this->peserta->forceFill(['hadir' => false])->save();
    }

    private function ruang(string $ruangan, Carbon $mulai, ?PaketUjian $paket = null, bool $isi = true): SesiUjian
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan.' · '.$mulai->format('H:i'),
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
            'status' => 'terjadwal',
        ]);

        if ($isi) {
            $sesi->peserta()->create([
                'siswa_id' => $this->siswaBaru('Siswa '.$ruangan)->id,
                'paket_id' => ($paket ?? $this->paket)->id,
                'status' => 'belum_masuk',
            ]);
        }

        return $sesi;
    }

    private function siswaBaru(string $nama): Pengguna
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'siswa'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);

        $this->kelas->siswa()->attach($siswa->id, ['nomor_absen' => 2]);

        return $siswa;
    }

    // Satu paket ulangan harian per tes. Soalnya dipasang terpisah untuk tes
    // yang memulai ulangannya, karena mulai menyusun paket soal.
    private function paketUlangan(bool $soal = false): PaketUjian
    {
        $paket = PaketUjian::where('jenis_ujian', PaketUjian::ULANGAN)->first()
            ?? $this->buatPaketDraf([
                'nama' => 'UH Matematika',
                'jenis_ujian' => PaketUjian::ULANGAN,
                'status' => 'terkunci',
                'dikunci_pada' => now(),
                'durasi_menit' => 30,
            ]);

        if ($soal && $paket->soal()->doesntExist()) {
            foreach ($this->soalPaket as $nomor => $satu) {
                $paket->soal()->attach($satu->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
            }
        }

        return $paket;
    }

    private function ruangSekolahLain(Carbon $mulai): SesiUjian
    {
        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tetangga->forceFill(['pakai_pengawas' => false])->save();
        $tahun = TahunAjaran::create(['sekolah_id' => $tetangga->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'Ruang Tetangga',
            'ruangan' => 'Ruang Tetangga',
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
            'status' => 'terjadwal',
        ]);

        $siswa = Pengguna::create([
            'sekolah_id' => $tetangga->id,
            'peran' => Peran::Siswa,
            'nama' => 'Siswa Tetangga',
            'identitas' => 'tetangga1',
            'kata_sandi' => 'rahasia123',
        ]);

        $sesi->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);

        return $sesi;
    }
}
