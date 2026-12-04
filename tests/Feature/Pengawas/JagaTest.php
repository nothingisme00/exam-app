<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Link pengawas bersama, keputusan pemilik produk 17 November 2026. Satu link
// untuk semua pengawas sekolah itu, seperti lembar jaga di meja piket: tiap
// pengawas menulis nama lalu memilih ruangnya sendiri.
class JagaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    private string $kunci;

    protected function setUp(): void
    {
        parent::setUp();

        // Lembar jaga hanya untuk ruang hari ini, dan dua tes membuat ruang
        // siang tiga jam lagi. Tanpa jam tetap keduanya gagal kalau dijalankan
        // sesudah pukul 21.00, karena ruangnya jatuh ke hari berikutnya.
        // Ketahuan saat audit 25 November 2026.
        $this->travelTo(today()->setTime(9, 0));

        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');

        // Bantuan tes memasang guru sebagai pengawas. Ruang ujian sekolah
        // sungguhan lahir tanpa pengawas.
        $this->sesi->forceFill(['pengawas_id' => null])->save();

        $this->kunci = str_repeat('b', 32);
        $this->guru->sekolah->forceFill(['kunci_pengawas' => $this->kunci])->save();
    }

    public function test_operator_membuat_link_bersama_dan_guru_tidak_bisa(): void
    {
        $this->guru->sekolah->forceFill(['kunci_pengawas' => null])->save();

        $this->actingAs($this->guru)->post('/pengawas/link-bersama')->assertForbidden();

        $this->actingAs($this->operator)->post('/pengawas/link-bersama')->assertSessionHas('berhasil');

        $kunci = $this->guru->sekolah->fresh()->kunci_pengawas;
        $this->assertMatchesRegularExpression('/^[a-z2-9]{6}$/', $kunci);

        $this->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('linkBersama', url('/j/'.$kunci))
        );
    }

    public function test_langganan_habis_tidak_menghalangi_membuat_link_bersama(): void
    {
        $this->guru->sekolah->update(['berlangganan_sampai' => now()->subMonth()]);

        $this->actingAs($this->operator)->post('/pengawas/link-bersama');

        $this->assertNotSame($this->kunci, $this->guru->sekolah->fresh()->kunci_pengawas);
    }

    public function test_halaman_jaga_hanya_berisi_ruang_ujian_sekolah_itu_hari_ini(): void
    {
        $this->ruang('Ruang 4');
        $this->ruang('Ruang 5', ['status' => 'ditutup']);
        $this->ruang('Ruang 6', ['jadwal_mulai' => now()->subDay(), 'jadwal_selesai' => now()->subDay()->addHour()]);
        $this->ruang('Ruang 7', ['jadwal_mulai' => now()->subHours(3), 'jadwal_selesai' => now()->subHours(2)]);

        $ulangan = $this->ruang('XII DKV 1');
        $paketUlangan = $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']);
        $ulangan->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $paketUlangan->id, 'status' => 'belum_masuk']);

        $this->ruangSekolahLain();

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Jaga')
                ->where('keadaan', 'pilih')
                ->where('nama', null)
                ->has('ruang', 2)
                ->where('ruang.0.ruangan', 'Ruang 3')
                ->where('ruang.0.keadaan', 'kosong')
                ->where('ruang.1.ruangan', 'Ruang 4')
                ->where('milik', [])
        );
    }

    // Satu ruang muncul sekali, lalu jamnya dipilih sendiri karena pengawas
    // berganti tiap jam. Keputusan pemilik produk 2 Desember 2026.
    public function test_satu_ruang_tampil_sekali_dan_jamnya_dipilih_sendiri(): void
    {
        $siang = $this->ruang('Ruang 3', ['jadwal_mulai' => now()->addHours(3), 'jadwal_selesai' => now()->addHours(5)]);

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ruang', 1)
                ->where('ruang.0.ruangan', 'Ruang 3')
                ->has('ruang.0.jam', 2)
                ->where('ruang.0.jam.0.id', $this->sesi->id)
                ->where('ruang.0.jam.0.mulai', '08:50')
                ->where('ruang.0.jam.1.id', $siang->id)
                ->where('ruang.0.jam.1.keadaan', 'kosong')
        );

        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));

        $this->assertSame(Auth::id(), $this->sesi->fresh()->pengawas_id);
        $this->assertNull($siang->fresh()->pengawas_id);

        Auth::logout();

        $this->withCookie('perangkat_pengawas', $perangkat)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('milik', 1)
                ->where('milik.0.id', $this->sesi->id)
                ->has('ruang', 1)
                ->has('ruang.0.jam', 1)
                ->where('ruang.0.jam.0.id', $siang->id)
        );
    }

    public function test_jam_yang_diawasi_orang_lain_tampil_terisi_dan_ditolak(): void
    {
        $siang = $this->ruang('Ruang 3', ['jadwal_mulai' => now()->addHours(3), 'jadwal_selesai' => now()->addHours(5)]);
        $joko = $this->buatAkun(Peran::Pengawas, 'pengawas-joko');
        $siang->forceFill(['pengawas_id' => $joko->id])->save();

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruang.0.keadaan', 'kosong')
                ->where('ruang.0.jam.1.keadaan', 'terisi')
                ->where('ruang.0.jam.1.pengawas', 'Pengguna Uji')
        );

        $this->pilih($siang, 'Bu Rina')->assertSessionHasErrors('sesi_id');

        $this->assertSame($joko->id, $siang->fresh()->pengawas_id);
    }

    public function test_jam_yang_bentrok_menyebut_ruang_dan_jamnya(): void
    {
        $lab = $this->ruang('Lab 1', ['jadwal_mulai' => now()->addMinutes(30), 'jadwal_selesai' => now()->addHours(1)]);
        $perangkat = $this->perangkat($this->pilih($lab, 'Bu Rina'));

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->post($this->alamat(), ['sesi_id' => $this->sesi->id])
            ->assertSessionHasErrors(['sesi_id' => 'Anda sudah memegang Lab 1 pukul 09:30.']);

        $this->assertNull($this->sesi->fresh()->pengawas_id);
    }

    // Ruang di jam yang sama urut jenjang dulu, lalu ruang tanpa jenjang,
    // keputusan pemilik produk 30 November 2026.
    public function test_ruang_di_jam_yang_sama_urut_jenjang_dulu(): void
    {
        $this->ruang('10 A');
        $this->ruang('9 A');

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruang.0.ruangan', '9 A')
                ->where('ruang.1.ruangan', '10 A')
                ->where('ruang.2.ruangan', 'Ruang 3')
        );
    }

    // Pengawas memilih jenjang dulu, keputusan pemilik produk 26 November 2026.
    // Jenjangnya dari kelas siswa di tahun ajaran ruang itu, jadi kelas XI
    // tahun lalu tidak ikut terhitung.
    public function test_tiap_ruang_menyebut_jenjang_siswanya(): void
    {
        $lalu = TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => '2025/2026',
            'semester' => 2,
            'aktif' => false,
        ]);
        Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $lalu->id,
            'nama' => 'XI DKV 1',
            'tingkat' => 11,
        ])->siswa()->attach($this->siswa->id);

        $this->ruang('Ruang 4');

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruang.0.ruangan', 'Ruang 3')
                ->where('ruang.0.tingkat', [12])
                ->where('ruang.1.tingkat', [])
                ->where('jenjang', [['tingkat' => 12, 'nama' => 'Kelas XII']])
        );
    }

    // X LAYKES A dibagi dua ruang, bagian kedua duduk di ruang bernama
    // X LAYKES B bersama kelasnya sendiri. Dulu pilihan ruang hanya menulis
    // nama ruang, dan pengawas bagian kedua tidak tahu harus memilih yang
    // mana, laporan pemilik produk 4 Desember 2026.
    public function test_pilihan_ruang_menyebut_kelas_dan_bagiannya(): void
    {
        $laykesA = $this->kelasSepuluh('X LAYKES A');
        $laykesB = $this->kelasSepuluh('X LAYKES B');
        $ruangA = $this->ruang('X LAYKES A');
        $ruangB = $this->ruang('X LAYKES B');

        $this->duduk($ruangA, $laykesA, 'Ani', 1);
        $this->duduk($ruangA, $laykesA, 'Budi', 2);
        $this->duduk($ruangB, $laykesA, 'Citra', 3);
        $this->duduk($ruangB, $laykesA, 'Dodi', 4);
        $this->duduk($ruangB, $laykesB, 'Eka', 1);

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruang.0.ruangan', 'X LAYKES A')
                ->where('ruang.0.kelas', [['nama' => 'X LAYKES A', 'bagian' => 1]])
                ->where('ruang.1.ruangan', 'X LAYKES B')
                ->where('ruang.1.kelas', [
                    ['nama' => 'X LAYKES A', 'bagian' => 2],
                    ['nama' => 'X LAYKES B', 'bagian' => null],
                ])
                ->where('ruang.1.jam.0.kelas', [
                    ['nama' => 'X LAYKES A', 'bagian' => 2, 'tingkat' => 10, 'siswa' => 2, 'dari' => 3, 'sampai' => 4],
                    ['nama' => 'X LAYKES B', 'bagian' => null, 'tingkat' => 10, 'siswa' => 1, 'dari' => 1, 'sampai' => 1],
                ])
                ->where('ruang.2.kelas', [['nama' => 'XII DKV 1', 'bagian' => null]])
        );
    }

    public function test_link_yang_tidak_dikenal_mati(): void
    {
        $this->get('/pengawas/jaga/'.str_repeat('x', 32))->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'mati')->where('ruang', [])->where('jenjang', [])
        );
    }

    public function test_nama_dan_ruang_membuat_pengawas_lalu_masuk_ke_papan_pantau(): void
    {
        $this->pilih($this->sesi, 'Bu Rina')->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        $pengawas = Pengguna::where('peran', Peran::Pengawas)->firstOrFail();

        $this->assertSame('Bu Rina', $pengawas->nama);
        $this->assertSame($this->guru->sekolah_id, $pengawas->sekolah_id);
        $this->assertAuthenticatedAs($pengawas);
        $this->assertSame($pengawas->id, $this->sesi->fresh()->pengawas_id);

        $this->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')->assertOk();
    }

    public function test_nama_wajib_untuk_hp_yang_belum_dikenal(): void
    {
        $this->pilih($this->sesi, '')->assertSessionHasErrors('nama');

        $this->assertNull($this->sesi->fresh()->pengawas_id);
    }

    // Saat briefing pagi pengawas membuka link bersama bersamaan di wifi
    // sekolah, jadi kirimannya keluar dari satu IP. Dulu kirim nama dan pilih
    // ruang dibatasi 10 semenit per IP untuk seluruh sekolah, dan pengawas ke
    // 11 mendapat halaman Terlalu sering. Audit 27 November 2026.
    public function test_tiga_puluh_pengawas_dari_satu_wifi_tidak_tertahan(): void
    {
        for ($pengawas = 1; $pengawas <= 30; $pengawas++) {
            $this->pilih($this->sesi, '')->assertSessionHasErrors('nama');
        }
    }

    public function test_ruang_yang_sudah_diambil_tampil_terisi_dan_ditolak_untuk_hp_lain(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');
        Auth::logout();

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruang.0.keadaan', 'terisi')
                ->where('ruang.0.pengawas', 'Bu Rina')
        );

        $this->pilih($this->sesi, 'Pak Budi')->assertSessionHasErrors('sesi_id');

        $this->assertGuest();
        $this->assertSame(1, Pengguna::where('peran', Peran::Pengawas)->count());
    }

    public function test_ruang_sekolah_lain_ditolak(): void
    {
        $lain = $this->ruangSekolahLain();

        $this->pilih($lain, 'Bu Rina')->assertSessionHasErrors('sesi_id');

        $this->assertNull($lain->fresh()->pengawas_id);
        $this->assertGuest();
    }

    public function test_ruang_ulangan_harian_ditolak(): void
    {
        $paketUlangan = $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci']);
        $this->peserta->forceFill(['paket_id' => $paketUlangan->id])->save();

        $this->pilih($this->sesi, 'Bu Rina')->assertSessionHasErrors('sesi_id');
    }

    public function test_hp_yang_sama_memegang_sesi_berikutnya_dengan_akun_yang_sama(): void
    {
        $siang = $this->ruang('Ruang 8', ['jadwal_mulai' => now()->addHours(3), 'jadwal_selesai' => now()->addHours(5)]);
        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));
        $pengawas = Auth::user();
        Auth::logout();

        $this->withCookie('perangkat_pengawas', $perangkat)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('nama', 'Bu Rina')
                ->where('milik.0.ruangan', 'Ruang 3')
                ->where('milik.0.bisa_dibuka', true)
        );

        // Belum jam tugasnya, jadi kembali ke lembar jaga, bukan papan pantau.
        $this->withCookie('perangkat_pengawas', $perangkat)
            ->post($this->alamat(), ['sesi_id' => $siang->id])
            ->assertRedirect($this->alamat())
            ->assertSessionHas('berhasil');

        $this->assertSame($pengawas->id, $siang->fresh()->pengawas_id);
        $this->assertSame(1, Pengguna::where('peran', Peran::Pengawas)->count());
        $this->assertAuthenticatedAs($pengawas);
    }

    // Ruang siang yang dipilih sejak pagi dibuka sesudah sesi masuknya habis.
    // Dulu HP-nya dikenali tetapi tidak dimasukkan, jadi Buka ruang ini
    // berujung layar masuk, padahal akun pengawas tidak punya kata sandi.
    public function test_hp_yang_dikenali_masuk_lagi_lewat_lembar_jaga(): void
    {
        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));
        $pengawas = Auth::user();
        Auth::logout();

        $this->withCookie('perangkat_pengawas', $perangkat)->get($this->alamat())->assertOk();

        $this->assertAuthenticatedAs($pengawas);
        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertOk();
    }

    // HP bekas simulasi lama yang akunnya ikut terhapus, lihat tes yang sama di
    // LinkPengawasTest. Laporan pemilik produk 22 November 2026.
    public function test_sisa_akun_terhapus_di_hp_tidak_mengeluarkan_pengawas_baru(): void
    {
        $this->withSession([Auth::guard()->getName() => 999999, 'password_hash_web' => Hash::make('sandilama12')]);

        $this->pilih($this->sesi, 'Bu Rina')->assertRedirect('/pengawas/sesi/'.$this->sesi->id);

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertOk();
        $this->assertAuthenticatedAs(Pengguna::where('peran', Peran::Pengawas)->firstOrFail());
    }

    // Papan pantau yang menolak pengawasnya, misalnya jam tugasnya habis,
    // mengantarnya ke lembar jaga. Ruang ini tidak punya link sendiri.
    public function test_papan_pantau_menyebut_lembar_jaga_sebagai_alamat_link(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('alamatLink', $this->alamat())
        );
    }

    public function test_dua_ruang_di_jam_yang_sama_ditolak(): void
    {
        $sebelah = $this->ruang('Ruang 4');
        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->post($this->alamat(), ['sesi_id' => $sebelah->id])
            ->assertSessionHasErrors('sesi_id');

        $this->assertNull($sebelah->fresh()->pengawas_id);
    }

    public function test_pengawas_melepas_ruang_yang_belum_dibuka(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null])->save();
        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->post($this->alamat().'/lepas', ['sesi_id' => $this->sesi->id])
            ->assertRedirect($this->alamat());

        $this->sesi->refresh();
        $this->assertNull($this->sesi->pengawas_id);
        $this->assertNull($this->sesi->perangkat_pengawas);
    }

    public function test_ruang_yang_sudah_dibuka_tidak_bisa_dilepas_sendiri(): void
    {
        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));

        $this->withCookie('perangkat_pengawas', $perangkat)
            ->post($this->alamat().'/lepas', ['sesi_id' => $this->sesi->id])
            ->assertSessionHas('pesan');

        $this->assertNotNull($this->sesi->fresh()->pengawas_id);
    }

    public function test_hp_lain_tidak_bisa_melepas_ruang_orang(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null])->save();
        $this->pilih($this->sesi, 'Bu Rina');
        Auth::logout();

        $this->post($this->alamat().'/lepas', ['sesi_id' => $this->sesi->id]);

        $this->assertNotNull($this->sesi->fresh()->pengawas_id);
    }

    public function test_operator_yang_membuka_link_bersama_tidak_mengklaim(): void
    {
        $this->actingAs($this->operator)->get($this->alamat())->assertRedirect('/pengawas');

        $this->actingAs($this->operator)
            ->post($this->alamat(), ['nama' => 'Operator', 'sesi_id' => $this->sesi->id])
            ->assertRedirect('/pengawas');

        $this->assertNull($this->sesi->fresh()->pengawas_id);
        $this->assertAuthenticatedAs($this->operator);
    }

    public function test_mengganti_link_bersama_mematikan_link_lama_tanpa_mencopot_pengawas(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');
        $pengawas = Auth::user();

        $this->actingAs($this->operator)->post('/pengawas/link-bersama');

        $this->assertSame($pengawas->id, $this->sesi->fresh()->pengawas_id);

        Auth::logout();

        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('keadaan', 'mati')
        );
    }

    // Tutup sesi baru bisa ditekan sesudah jam selesai, keputusan pemilik
    // produk 1 Desember 2026, jadi Ruang Anda tetap tampil sampai ruangnya
    // tertutup sendiri. Ruang lain yang jamnya lewat tetap hilang.
    public function test_ruang_anda_tetap_tampil_sesudah_jam_selesai(): void
    {
        $this->ruang('Ruang 4');
        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));

        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinutes(30));
        Auth::logout();

        $this->withCookie('perangkat_pengawas', $perangkat)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ruang', 0)
                ->has('milik', 1)
                ->where('milik.0.id', $this->sesi->id)
                ->where('milik.0.bisa_dibuka', true)
        );

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertOk();
    }

    public function test_pengawas_yang_menutup_ruangnya_diantar_ke_lembar_jaga(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');
        $papan = '/pengawas/sesi/'.$this->sesi->id;
        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinute());

        $this->from($papan)->post($papan.'/tutup')->assertRedirect($this->alamat().'?selesai='.$this->sesi->id);

        $this->get($this->alamat().'?selesai='.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ruang', 0)
                ->has('milik', 0)
                ->where('sesudah.ruangan', 'Ruang 3')
                ->where('sesudah.berikutnya', null)
        );
    }

    // Kotak ketiga menulis mapel, bukan jam, karena pengawas mengingat
    // mapelnya. Keputusan pemilik produk 2 Desember 2026.
    public function test_pilihan_jam_membawa_mapel_dan_kartu_milik_ikut(): void
    {
        $this->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ruang.0.jam.0.mapel', ['Matematika'])
                ->where('jenjang', [['tingkat' => 12, 'nama' => 'Kelas XII']])
        );

        $perangkat = $this->perangkat($this->pilih($this->sesi, 'Bu Rina'));
        Auth::logout();

        $this->withCookie('perangkat_pengawas', $perangkat)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('milik.0.mapel', ['Matematika'])
        );
    }

    public function test_jam_yang_bentrok_menyebut_mapelnya(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');
        $lain = $this->ruang('Ruang 4');

        $this->post($this->alamat(), ['sesi_id' => $lain->id])
            ->assertSessionHasErrors(['sesi_id' => 'Anda sudah memegang Ruang 3 pukul 08:50, Matematika.']);
    }

    // Pengawas di sekolah pemilik produk berpindah ruang tiap jam. Sesudah
    // Tutup sesi, lembar jaga langsung menawarkan ruang di jam mulai
    // berikutnya. Keputusan 2 Desember 2026.
    public function test_sesudah_tutup_sesi_tampil_ruang_jam_berikutnya(): void
    {
        $siang = now()->addHours(3);
        $lab = $this->ruang('Lab 1', ['jadwal_mulai' => $siang, 'jadwal_selesai' => $siang->copy()->addHour()]);
        $lab->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);
        $diambil = $this->ruang('Ruang 9', ['jadwal_mulai' => $siang, 'jadwal_selesai' => $siang->copy()->addHour()]);
        $this->ruang('Aula', ['jadwal_mulai' => $siang->copy()->addHours(2), 'jadwal_selesai' => $siang->copy()->addHours(3)]);

        $this->pilih($diambil, 'Pak Joko');
        Auth::logout();

        $this->pilih($this->sesi, 'Bu Rina');
        $papan = '/pengawas/sesi/'.$this->sesi->id;
        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinute());
        $this->from($papan)->post($papan.'/tutup');

        $this->get($this->alamat().'?selesai='.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sesudah.ruangan', 'Ruang 3')
                ->where('sesudah.berikutnya.mulai', $siang->format('H:i'))
                ->where('sesudah.berikutnya.milik', null)
                ->has('sesudah.berikutnya.ruang', 2)
                ->where('sesudah.berikutnya.ruang.0.ruangan', 'Lab 1')
                ->where('sesudah.berikutnya.ruang.0.keadaan', 'kosong')
                ->where('sesudah.berikutnya.ruang.0.kelas.0.nama', 'XII DKV 1')
                ->where('sesudah.berikutnya.ruang.0.kelas.0.bagian', null)
                ->where('sesudah.berikutnya.ruang.0.mapel', ['Matematika'])
                ->where('sesudah.berikutnya.ruang.1.ruangan', 'Ruang 9')
                ->where('sesudah.berikutnya.ruang.1.keadaan', 'terisi')
                ->where('sesudah.berikutnya.ruang.1.pengawas', 'Pak Joko')
        );

        // Ruang yang sudah dipegang langsung ditawarkan untuk dibuka.
        $this->post($this->alamat(), ['sesi_id' => $lab->id]);

        $this->get($this->alamat().'?selesai='.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesudah.berikutnya.milik.id', $lab->id)
        );

    }

    public function test_selesai_milik_orang_lain_atau_belum_ditutup_diabaikan(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');

        $this->get($this->alamat().'?selesai='.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesudah', null)
        );

        $this->sesi->forceFill(['status' => 'ditutup'])->save();
        Auth::logout();

        $this->get($this->alamat().'?selesai='.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesudah', null)
        );
    }

    // Ruang siang yang dipilih sejak pagi belum bisa dibuka, jadi beranda
    // pengawas menulis jamnya, bukan tombol yang berujung tidak diizinkan.
    public function test_beranda_pengawas_menyebut_jam_ruang_yang_belum_bisa_dibuka(): void
    {
        $siang = $this->ruang('Ruang 8', ['jadwal_mulai' => now()->addHours(3), 'jadwal_selesai' => now()->addHours(5)]);
        $this->pilih($siang, 'Bu Rina');

        $this->get('/pengawas/sesi/'.$siang->id)->assertForbidden();
        $this->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('sesi', 1)
                ->where('sesi.0.bisa_dibuka_mulai', $siang->jadwal_mulai->copy()->subMinutes(30)->format('H:i'))
                ->where('sesi.0.bisa_dibuka_pada', $siang->jadwal_mulai->copy()->subMinutes(10)->format('H:i'))
        );
    }

    // Daftar hadir dan token punya jam sendiri, 30 dan 10 menit sebelum mulai.
    // Dulu kartu hanya menulis jam pertama, dan pengawas yang datang di jam itu
    // bingung kenapa Buka sesi masih mati. 1 Desember 2026.
    public function test_ruang_anda_menyebut_jam_daftar_hadir_dan_token(): void
    {
        $siang = $this->ruang('Ruang 8', ['jadwal_mulai' => now()->addHours(3), 'jadwal_selesai' => now()->addHours(5)]);
        $perangkat = $this->perangkat($this->pilih($siang, 'Bu Rina'));

        $this->withCookie('perangkat_pengawas', $perangkat)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('milik', 1)
                ->where('milik.0.id', $siang->id)
                ->where('milik.0.bisa_dibuka', false)
                ->where('milik.0.bisa_dibuka_mulai', $siang->jadwal_mulai->copy()->subMinutes(30)->format('H:i'))
                ->where('milik.0.token_mulai', $siang->jadwal_mulai->copy()->subMinutes(10)->format('H:i'))
        );
    }

    public function test_beranda_operator_menyebut_pengawas_tiap_ruang(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesi.0.pengawas', 'Bu Rina')
        );
    }

    // Beranda Pengawasan operator berupa tabel kelas kali jam per jenjang,
    // keputusan pemilik produk 2 Desember 2026. Barisnya sama dengan daftar
    // Jadwal ujian ditambah token dan angka keadaan.
    public function test_beranda_operator_membawa_baris_tabel_pantau(): void
    {
        $this->pilih($this->sesi, 'Bu Rina');
        $this->peserta->forceFill(['terkunci' => true, 'status' => 'mengerjakan', 'terakhir_sinkron' => now(), 'mulai_pada' => now(), 'waktu_selesai' => now()->addHour()])->save();
        Auth::logout();

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('jadwal', 1)
                ->where('jadwal.0.id', $this->sesi->id)
                ->where('jadwal.0.ruangan', 'Ruang 3')
                ->where('jadwal.0.kelas', [['nama' => 'XII DKV 1', 'siswa' => 1]])
                ->where('jadwal.0.mapel', ['Matematika'])
                ->where('jadwal.0.isi.0.tingkat', 12)
                ->where('jadwal.0.pengawas', 'Bu Rina')
                ->where('jadwal.0.token', '482913')
                ->where('jadwal.0.ringkasan.mengerjakan', 1)
                ->where('jadwal.0.terkunci', 1)
        );

        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('jadwal', [])
        );
    }

    private function alamat(): string
    {
        return '/j/'.$this->kunci;
    }

    private function pilih(SesiUjian $sesi, string $nama): TestResponse
    {
        return $this->post($this->alamat(), ['nama' => $nama, 'sesi_id' => $sesi->id]);
    }

    private function perangkat(TestResponse $balasan): string
    {
        return $balasan->getCookie('perangkat_pengawas', decrypt: true)->getValue();
    }

    private function ruang(string $ruangan, array $isi = []): SesiUjian
    {
        return SesiUjian::create($isi + [
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS · '.$ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'terjadwal',
        ]);
    }

    private function kelasSepuluh(string $nama): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'tingkat' => 10,
        ]);
    }

    private function duduk(SesiUjian $ruang, Kelas $kelas, string $nama, int $absen): void
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'siswa'.strtolower($nama),
            'kata_sandi' => 'rahasia123',
        ]);
        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => $absen]);
        $ruang->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk']);
    }

    private function ruangSekolahLain(): SesiUjian
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Lain']);
        $tahun = TahunAjaran::create([
            'sekolah_id' => $sekolah->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);

        return SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'UAS · Ruang 9',
            'ruangan' => 'Ruang 9',
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'terjadwal',
        ]);
    }
}
