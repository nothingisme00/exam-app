<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\TutupSesi;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Pengawas ruang cukup membuka link dari operator lalu mengetik namanya.
// Link itu berfungsi seperti kunci, karena pemegangnya bisa melihat token dan
// menandai hadir. Karena itu ia hanya berlaku di jam tugas, terkunci di HP
// pertama yang membukanya, dan bisa diganti operator kapan saja.
class LinkPengawasTest extends TestCase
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

    public function test_operator_membuat_link_dan_guru_tidak_bisa(): void
    {
        $this->actingAs($this->operator)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/link')
            ->assertSessionHas('berhasil');

        $this->assertMatchesRegularExpression('/^[a-z2-9]{6}$/', $this->sesi->fresh()->kunci_pengawas);

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/link')->assertForbidden();
    }

    public function test_membuka_link_meminta_nama(): void
    {
        $this->get($this->alamat($this->pasangLink()))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Masuk')
                ->where('keadaan', 'isi_nama')
                ->where('sesi.ruangan', 'Ruang 3')
        );
    }

    // Link panjang yang sudah terkirim lewat WA sebelum 18 November 2026.
    public function test_alamat_link_lama_tetap_jalan(): void
    {
        $kunci = $this->pasangLink();

        $this->get('/pengawas/masuk/'.$kunci)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Masuk')
                ->where('keadaan', 'isi_nama')
                ->where('alamat', '/p/'.$kunci)
        );
    }

    // Kuncinya cuma enam huruf, jadi tebakan dibatasi per IP. Batasnya 120
    // semenit sejak 27 November 2026, karena satu sekolah keluar lewat satu IP
    // dan tiap pengawas membuka linknya dua sampai tiga kali saat briefing.
    // Menebak 887 juta kunci dengan 120 semenit tetap mustahil.
    public function test_membuka_link_dibatasi_supaya_tidak_bisa_ditebak(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->get('/p/tebak'.$i)->assertOk();
        }

        $this->get('/p/tebakx')->assertTooManyRequests();
    }

    public function test_link_baru_dari_operator_terbuka_lewat_alamat_pendek(): void
    {
        $this->actingAs($this->operator)->post('/pengawas/sesi/'.$this->sesi->id.'/link');
        auth()->logout();

        $this->get('/p/'.$this->sesi->fresh()->kunci_pengawas)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'isi_nama')
        );
    }

    public function test_mengirim_nama_membuat_pengawas_lalu_masuk_ke_papan_pantau(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi')->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        $pengawas = Pengguna::where('peran', Peran::Pengawas)->firstOrFail();

        $this->assertSame('Pak Andi', $pengawas->nama);
        $this->assertSame($this->guru->sekolah_id, $pengawas->sekolah_id);
        $this->assertAuthenticatedAs($pengawas);

        $this->sesi->refresh();
        $this->assertSame($pengawas->id, $this->sesi->pengawas_id);
        $this->assertNotNull($this->sesi->perangkat_pengawas);

        $this->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertOk();
    }

    public function test_hp_lain_ditolak_sesudah_link_dibuka(): void
    {
        $kunci = $this->pasangLink();
        $this->klaim($kunci, 'Pak Andi');
        Auth::logout();

        $this->get($this->alamat($kunci))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'hp_lain')
        );

        $this->klaim($kunci, 'Orang lain');

        $this->assertGuest();
        $this->assertSame(1, Pengguna::where('peran', Peran::Pengawas)->count());
    }

    public function test_hp_yang_sama_bisa_masuk_lagi(): void
    {
        $kunci = $this->pasangLink();
        $perangkat = $this->klaim($kunci, 'Pak Andi')->getCookie('perangkat_pengawas', decrypt: true)->getValue();
        $pengawas = Auth::user();
        Auth::logout();

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->get($this->alamat($kunci))
            ->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        $this->assertAuthenticatedAs($pengawas);
    }

    // HP bekas simulasi lama. Akunnya ikut terhapus bersama simulasinya, tetapi
    // sesi di HP masih menyimpan nomor akun itu beserta sidik kata sandinya.
    // Dulu pengawas baru langsung dikeluarkan ke layar masuk sesudah menekan
    // Masuk sebagai pengawas. Laporan pemilik produk 22 November 2026.
    public function test_sisa_akun_terhapus_di_hp_tidak_mengeluarkan_pengawas_baru(): void
    {
        $kunci = $this->pasangLink();

        $this->withSession([Auth::guard()->getName() => 999999, 'password_hash_web' => Hash::make('sandilama12')])
            ->post($this->alamat($kunci), ['nama' => 'Pak Andi'])
            ->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertOk();
        $this->assertAuthenticatedAs(Pengguna::where('peran', Peran::Pengawas)->firstOrFail());
    }

    // Membuka linknya lagi selagi masih masuk tidak memasukkan ulang. Dulu
    // nomor sesinya selalu diganti, dan papan pantau di tab lain yang sedang
    // bertanya bisa ikut terputus.
    public function test_pengawas_yang_membuka_linknya_lagi_tidak_dimasukkan_ulang(): void
    {
        $kunci = $this->pasangLink();
        $perangkat = $this->klaim($kunci, 'Pak Andi')->getCookie('perangkat_pengawas', decrypt: true)->getValue();

        Event::fake([Login::class]);

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->get($this->alamat($kunci))
            ->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        Event::assertNotDispatched(Login::class);
    }

    public function test_mengganti_link_mematikan_link_lama_dan_mengeluarkan_pengawasnya(): void
    {
        $lama = $this->pasangLink();
        $this->klaim($lama, 'Pak Andi');
        $pengawas = Auth::user();

        $this->actingAs($this->operator)->post('/pengawas/sesi/'.$this->sesi->id.'/link');

        $this->sesi->refresh();
        $this->assertNotSame($lama, $this->sesi->kunci_pengawas);
        $this->assertNull($this->sesi->pengawas_id);
        $this->assertNull($this->sesi->perangkat_pengawas);

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertForbidden();

        Auth::logout();

        $this->get($this->alamat($lama))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'mati')->where('sesi', null)
        );
    }

    public function test_pengawas_lewat_link_menandai_hadir_dan_mengumpulkan_atas_namanya(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');
        $pengawas = Auth::user();
        $this->peserta->forceFill(['hadir' => false])->save();

        $this->actingAs($pengawas)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertOk();

        $this->mulaiUjian();

        $this->actingAs($pengawas)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/kumpulkan')
            ->assertOk();

        $this->actingAs($pengawas)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.dikumpulkan_oleh', 'Pak Andi');
    }

    public function test_pengawas_lewat_link_hanya_memegang_ruangnya_sendiri(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');
        $pengawas = Auth::user();

        $ruangLain = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 7',
            'ruangan' => 'Ruang 7',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
            'token' => '111111',
        ]);

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$ruangLain->id.'/pantau')->assertForbidden();
        $this->actingAs($pengawas)->get('/pengawas/peserta?cari=siti')->assertForbidden();
        $this->actingAs($pengawas)->get('/operator')->assertRedirect(route('pengawas.beranda'));
        $this->actingAs($pengawas)->get('/guru')->assertRedirect(route('pengawas.beranda'));
    }

    // Pengawasnya memegang ruang sampai ruang itu tertutup sendiri, sejam
    // sesudah jam selesai, lalu kehilangan akses.
    public function test_sesudah_jam_tugas_pengawas_kehilangan_akses(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');
        $pengawas = Auth::user();

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(TutupSesi::JEDA_MENIT - 1));

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertOk();

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(TutupSesi::JEDA_MENIT + 1));

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertForbidden();
    }

    // Sesudah siswa terakhir selesai, pengawas dari link tetap memegang papan
    // pantau supaya sempat menekan Tutup sesi, keputusan pemilik produk 1
    // Desember 2026. Dulu papannya hilang tepat di jam selesai, padahal Tutup
    // sesi baru bisa ditekan sesudah jam itu. HP lain tetap tidak bisa
    // mengambil link yang jamnya sudah lewat.
    public function test_pengawas_dari_link_menutup_ruangnya_sesudah_jam_selesai(): void
    {
        $kunci = $this->pasangLink();
        $perangkat = $this->klaim($kunci, 'Pak Andi')->getCookie('perangkat_pengawas', decrypt: true)->getValue();
        $pengawas = Auth::user();
        $papan = '/pengawas/sesi/'.$this->sesi->id;

        $this->from($papan)->post($papan.'/tutup')->assertSessionHas('pesan');
        $this->assertSame('berjalan', $this->sesi->fresh()->status);

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(30));
        Auth::logout();

        $this->get($this->alamat($kunci))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'selesai')
        );

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->get($this->alamat($kunci))
            ->assertRedirect($papan);
        $this->assertAuthenticatedAs($pengawas);

        $this->getJson('/api'.$papan.'/pantau')->assertOk();
        $this->from($papan)->post($papan.'/tutup')->assertRedirect($this->alamat($kunci));
        $this->assertSame('ditutup', $this->sesi->fresh()->status);
    }

    // Siswa yang terlambat dan diberi waktu penuh, atau yang dibuka kembali,
    // bisa masih mengerjakan sesudah jam sesi. Pengawasnya tetap memegang
    // ruang sampai sejam sesudah siswa terakhir selesai, lalu kehilangan akses.
    public function test_pengawas_tetap_memegang_ruang_sampai_siswa_terakhir_selesai(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');
        $pengawas = Auth::user();
        $siti = $this->sesi->jadwal_selesai->copy()->addMinutes(30);

        $this->peserta->forceFill([
            'status' => 'mengerjakan',
            'mulai_pada' => now(),
            'waktu_selesai' => $siti,
        ])->save();

        $this->travelTo($siti->copy()->addMinutes(TutupSesi::JEDA_MENIT - 1));

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertOk();

        $this->travelTo($siti->copy()->addMinutes(TutupSesi::JEDA_MENIT + 1));

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertForbidden();
    }

    // Operator membuka lagi ruang yang jamnya sudah lewat, lalu mengirim link
    // baru. Pengawasnya memegang ruang itu sejam sejak dibuka lagi, ditambah
    // sejam sebelum ruangnya tertutup sendiri. Dulu link itu langsung ditolak
    // sebagai sudah selesai.
    public function test_link_ruang_yang_dibuka_lagi_berlaku_sejam_sejak_dibuka(): void
    {
        $this->sesi->forceFill([
            'jadwal_mulai' => now()->subHours(8),
            'jadwal_selesai' => now()->subHours(7),
            'token_dibuka_pada' => now(),
        ])->save();
        $kunci = $this->pasangLink();

        $this->get($this->alamat($kunci))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'isi_nama')
        );

        $this->klaim($kunci, 'Pak Andi')->assertRedirect('/pengawas/sesi/'.$this->sesi->id);
        $pengawas = Auth::user();

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertOk();

        $this->travel(60 + TutupSesi::JEDA_MENIT - 1)->minutes();

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertOk();

        $this->travel(2)->minutes();

        $this->actingAs($pengawas)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertForbidden();
    }

    public function test_link_belum_bisa_dibuka_jauh_sebelum_jam_tugas(): void
    {
        $this->sesi->forceFill([
            'status' => 'terjadwal',
            'token' => null,
            'jadwal_mulai' => now()->addHours(2),
            'jadwal_selesai' => now()->addHours(4),
        ])->save();
        $kunci = $this->pasangLink();

        $this->get($this->alamat($kunci))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('keadaan', 'belum_jamnya')
                ->where('sesi.bisa_dibuka', $this->sesi->jadwal_mulai->copy()->subMinutes(30)->format('H:i'))
                ->where('sesi.token_mulai', $this->sesi->jadwal_mulai->copy()->subMinutes(10)->format('H:i'))
        );

        $this->klaim($kunci, 'Pak Andi');

        $this->assertGuest();
        $this->assertSame(0, Pengguna::where('peran', Peran::Pengawas)->count());
    }

    public function test_link_sesi_yang_sudah_ditutup_tidak_berlaku(): void
    {
        $kunci = $this->pasangLink();
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->get($this->alamat($kunci))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'selesai')
        );
    }

    // Papan pantau ruang yang ditutup sudah bukan jam tugasnya, jadi pengawas
    // yang menutup ruangnya sendiri dulu jatuh ke halaman tidak diizinkan.
    public function test_pengawas_yang_menutup_ruangnya_diantar_ke_halaman_selesai(): void
    {
        $kunci = $this->pasangLink();
        $this->klaim($kunci, 'Pak Andi');
        $papan = '/pengawas/sesi/'.$this->sesi->id;
        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinute());

        $this->from($papan)->post($papan.'/tutup')->assertRedirect($this->alamat($kunci));

        $this->get($papan)->assertForbidden();
        $this->get($this->alamat($kunci))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'selesai')
        );
    }

    // Operator yang mengecek linknya sendiri tidak boleh mengunci link itu ke
    // laptopnya, kalau tidak pengawas aslinya justru ditolak.
    public function test_operator_yang_membuka_link_tidak_mengklaimnya(): void
    {
        $kunci = $this->pasangLink();

        $this->actingAs($this->operator)
            ->get($this->alamat($kunci))
            ->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        $this->assertNull($this->sesi->fresh()->perangkat_pengawas);
        $this->assertAuthenticatedAs($this->operator);
    }

    public function test_langganan_habis_tidak_menghalangi_membuat_link(): void
    {
        $this->guru->sekolah->update(['berlangganan_sampai' => now()->subMonth()]);

        $this->actingAs($this->operator)->post('/pengawas/sesi/'.$this->sesi->id.'/link');

        $this->assertNotNull($this->sesi->fresh()->kunci_pengawas);
    }

    // Papan pantau ruang yang ditutup sudah tertutup untuk pengawas dari link,
    // jadi berandanya tidak menawarkan ruang itu. Dulu tombolnya berujung
    // halaman tidak diizinkan. Audit 9 Oktober 2026.
    public function test_beranda_pengawas_dari_link_tidak_menampilkan_ruang_yang_ditutup(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 0)
        );
    }

    // Sejak 1 Desember 2026 pengawas dari link masih memegang ruangnya sejam
    // sesudah jam selesai, supaya sempat menekan Tutup sesi. Sesudah itu
    // ruangnya hilang dari beranda. Dulu berandanya menulis bisa dibuka mulai
    // jam yang sudah lewat.
    public function test_beranda_pengawas_dari_link_tidak_menampilkan_ruang_yang_jam_tugasnya_lewat(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');
        $this->sesi->forceFill(['jadwal_selesai' => now()->subMinute()])->save();

        $this->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 1)
        );

        $this->sesi->forceFill([
            'jadwal_mulai' => now()->subHours(3),
            'jadwal_selesai' => now()->subMinutes(TutupSesi::JEDA_MENIT + 1),
            'token_dibuka_pada' => now()->subHours(3),
        ])->save();

        $this->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 0)
        );
    }

    // Papan pantau yang menolak pengawas dari link, misalnya jam tugasnya habis
    // atau linknya diganti, mengantarnya ke halaman linknya. Halaman itu yang
    // menulis sebabnya. Dulu papan menulis link tidak berlaku walaupun ujiannya
    // memang sudah selesai. Guru dan operator tidak punya link.
    public function test_papan_pantau_menyebut_alamat_link_pengawasnya(): void
    {
        $kunci = $this->pasangLink();
        $this->klaim($kunci, 'Pak Andi');

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('alamatLink', $this->alamat($kunci))
        );

        $this->actingAs($this->operator)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('alamatLink', null)
        );
    }

    public function test_beranda_pengawas_lewat_link_menuju_pengawasan(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');

        $this->get('/')->assertRedirect(route('pengawas.beranda'));
        $this->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 1)->where('bisaCari', false)
        );
    }

    // PRD bagian 11.4: pengawas lewat link sengaja tanpa menu dan satu halaman
    // saja, karena pekerjaannya hanya memantau ruangnya sendiri dan mencetak
    // daftar hadir. Menu kosong itulah yang membuat Utama.vue tidak menggambar
    // bilah samping sama sekali. Jangan memberinya menu tanpa bertanya.
    public function test_pengawas_lewat_link_tidak_mendapat_menu(): void
    {
        $this->klaim($this->pasangLink(), 'Pak Andi');

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/PapanPantau')
                ->has('tautan', 0)
        );
    }

    private function pasangLink(): string
    {
        $kunci = str_repeat('a', 16).bin2hex(random_bytes(8));
        $this->sesi->forceFill(['kunci_pengawas' => $kunci])->save();

        return $kunci;
    }

    private function alamat(string $kunci): string
    {
        return '/p/'.$kunci;
    }

    private function klaim(string $kunci, string $nama): TestResponse
    {
        return $this->post($this->alamat($kunci), ['nama' => $nama]);
    }
}
