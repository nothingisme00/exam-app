<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Http\Controllers\LoginController;
use App\Http\Requests\MasukRequest;
use Fiber;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class MasukTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_halaman_masuk_bisa_dibuka(): void
    {
        $this->get('/masuk')->assertOk();
    }

    public function test_halaman_masuk_memakai_komponen_masuk(): void
    {
        $this->get('/masuk')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Masuk')
        );
    }

    public function test_admin_sampai_ke_beranda_admin(): void
    {
        $this->buatAkun(Peran::Operator, 'admin');

        $this->post('/masuk', [
            'identitas' => 'admin',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/operator');

        $this->assertAuthenticated();
    }

    public function test_panitia_sampai_ke_beranda_panitia(): void
    {
        $this->buatAkun(Peran::Operator, 'panitia');

        $this->post('/masuk', [
            'identitas' => 'panitia',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/operator');
    }

    public function test_guru_sampai_ke_beranda_guru(): void
    {
        $this->buatAkun(Peran::Guru, 'budi');

        $this->post('/masuk', [
            'identitas' => 'budi',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/guru');
    }

    public function test_siswa_sampai_ke_beranda_siswa(): void
    {
        $this->buatAkun(Peran::Siswa, 'kmnt23456');

        $this->post('/masuk', [
            'identitas' => 'kmnt23456',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/siswa');
    }

    // HP bekas akun yang sudah dihapus, misalnya siswa latihan sesudah Hapus
    // simulasi lalu Buat lagi. Sesinya masih menyimpan sidik kata sandi akun
    // lama, dan dulu akun berikutnya berhasil masuk lalu langsung dikeluarkan
    // ke layar masuk. Laporan pemilik produk 22 November 2026.
    public function test_sisa_akun_terhapus_di_hp_tidak_mengeluarkan_akun_berikutnya(): void
    {
        $this->buatAkun(Peran::Siswa, 'kmnt23456');

        $this->withSession([Auth::guard()->getName() => 999999, 'password_hash_web' => Hash::make('sandilama12')])
            ->post('/masuk', ['identitas' => 'kmnt23456', 'kata_sandi' => 'rahasia123'])
            ->assertRedirect('/siswa');

        $this->get('/siswa')->assertOk();
    }

    // BCRYPT_ROUNDS diturunkan dari 12 ke 10 pada 4 Oktober 2026, jadi tiap
    // akun di-hash ulang saat pertama kali masuk sesudahnya. Jalur itu
    // menulis ke kolom kata_sandi lewat cast hashed, dan belum pernah
    // berjalan sebelumnya karena semua hash sama dengan setelan.
    public function test_hash_berbiaya_lama_diganti_ke_biaya_setelan_saat_masuk(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, 'kmnt23456');
        $lebihMahal = (int) config('hashing.bcrypt.rounds') + 2;

        DB::table('pengguna')->where('id', $siswa->id)->update([
            'kata_sandi' => password_hash('rahasia123', PASSWORD_BCRYPT, ['cost' => $lebihMahal]),
        ]);

        $this->post('/masuk', [
            'identitas' => 'kmnt23456',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/siswa');

        $hash = DB::table('pengguna')->where('id', $siswa->id)->value('kata_sandi');

        $this->assertSame((int) config('hashing.bcrypt.rounds'), password_get_info($hash)['options']['cost']);
        $this->assertTrue(password_verify('rahasia123', $hash));
    }

    public function test_mengetik_nisn_diberi_petunjuk_memakai_username(): void
    {
        $this->buatAkun(Peran::Siswa, 'kmnt23456')->update(['nomor_induk' => '0051234567']);

        $this->from('/masuk')
            ->post('/masuk', ['identitas' => '0051234567', 'kata_sandi' => 'rahasia123'])
            ->assertSessionHasErrors(['identitas' => 'Masuk memakai username, misalnya hkrt48217. NISN dan NIP tidak dipakai untuk masuk.']);

        $this->assertGuest();
    }

    public function test_kata_sandi_salah_tidak_bisa_masuk(): void
    {
        $this->buatAkun(Peran::Guru, 'budi');

        $this->from('/masuk')
            ->post('/masuk', [
                'identitas' => 'budi',
                'kata_sandi' => 'bukan kata sandinya',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('identitas');

        $this->assertGuest();
    }

    public function test_isian_kosong_ditolak_sebelum_menyentuh_database(): void
    {
        $this->from('/masuk')
            ->post('/masuk', ['identitas' => '', 'kata_sandi' => ''])
            ->assertSessionHasErrors(['identitas', 'kata_sandi']);
    }

    public function test_gagal_berulang_membuat_percobaan_berikutnya_harus_menunggu(): void
    {
        $this->buatAkun(Peran::Guru, 'budi');

        for ($i = 0; $i < 3; $i++) {
            $this->from('/masuk')->post('/masuk', [
                'identitas' => 'budi',
                'kata_sandi' => 'bukan kata sandinya',
            ]);
        }

        // Kata sandinya benar, tetapi jedanya belum lewat. Akun tidak dibekukan,
        // hanya diminta menunggu.
        $this->from('/masuk')
            ->post('/masuk', [
                'identitas' => 'budi',
                'kata_sandi' => 'rahasia123',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('identitas');

        $this->assertGuest();
    }

    // Jeda dulu diperiksa lalu dicatat sesudah kata sandinya dicocokkan,
    // tanpa memesan apapun di antaranya. Permintaan yang tiba bersamaan sama
    // sama lolos, jadi satu IP bisa mencoba sekitar 30 kata sandi per menit.
    // Fiber menahan permintaan pertama tepat sebelum kata sandinya dicocokkan,
    // seperti proses PHP lain yang masih berjalan. Audit November 2026.
    public function test_permintaan_serentak_hanya_satu_yang_mencocokkan_kata_sandi(): void
    {
        $this->buatAkun(Peran::Guru, 'hkrt48297');
        $dicocokkan = 0;

        Event::listen(Attempting::class, function (Attempting $percobaan) use (&$dicocokkan) {
            if ($percobaan->credentials['sekolah_id'] !== null) {
                $dicocokkan++;
            }

            if (Fiber::getCurrent() !== null && $dicocokkan === 1 && $percobaan->credentials['sekolah_id'] !== null) {
                Fiber::suspend();
            }
        });

        $kirim = function (): string {
            try {
                // Dirakit seperti yang dilakukan Laravel sebelum memanggil
                // controller, karena store menerima MasukRequest.
                $permintaan = MasukRequest::createFrom(Request::create('/masuk', 'POST', [
                    'identitas' => 'hkrt48297',
                    'kata_sandi' => 'salahsekali1',
                ], server: ['REMOTE_ADDR' => '203.0.113.7']));
                $permintaan->setContainer(app())->setRedirector(app('redirect'))->validateResolved();

                app(LoginController::class)->store($permintaan);

                return 'masuk';
            } catch (ValidationException $salah) {
                return $salah->errors()['identitas'][0];
            }
        };

        $pertama = new Fiber($kirim);
        $pertama->start();
        $lainnya = array_map(fn () => $kirim(), range(1, 9));
        $pertama->resume();

        $this->assertSame(1, $dicocokkan, 'Hanya satu permintaan yang boleh mencocokkan kata sandi.');
        foreach ($lainnya as $pesan) {
            $this->assertStringStartsWith('Tunggu', $pesan);
        }
    }

    public function test_waktu_masuk_terakhir_dicatat(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->assertNull($guru->terakhir_masuk_pada);

        $this->post('/masuk', [
            'identitas' => 'budi',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->assertNotNull($guru->fresh()->terakhir_masuk_pada);
    }

    public function test_akun_yang_dinonaktifkan_tidak_bisa_masuk(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $guru->update(['aktif' => false]);

        $this->from('/masuk')
            ->post('/masuk', [
                'identitas' => 'budi',
                'kata_sandi' => 'rahasia123',
            ])
            ->assertSessionHasErrors('identitas');

        $this->assertGuest();
    }

    // Mematikan akun harus berlaku seketika, bukan menunggu sesinya habis.
    public function test_akun_yang_dimatikan_sesudah_masuk_langsung_dikeluarkan(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');
        $this->actingAs($siswa)->get('/siswa')->assertOk();

        $siswa->update(['aktif' => false]);

        $this->get('/siswa')->assertRedirect();
        $this->assertGuest();
    }

    public function test_yang_sudah_masuk_tidak_melihat_halaman_masuk_lagi(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        // Halaman depan yang mengantar ke beranda peran masing masing.
        $this->actingAs($guru)->get('/masuk')->assertRedirect('/');
    }

    public function test_keluar_mengakhiri_sesi_dan_kembali_ke_halaman_masuk(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->actingAs($guru)->post('/keluar')->assertRedirect('/masuk');

        $this->assertGuest();
    }

    // PC lab dipakai bergantian. Tanpa ini tombol Kembali sesudah keluar
    // menampilkan halaman orang sebelumnya dari riwayat browser, termasuk
    // nilai dan kata sandi baru yang sempat tampil.
    public function test_keluar_menghapus_riwayat_halaman_di_browser(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->actingAs($guru)->post('/keluar');

        $this->assertTrue($this->get('/masuk')->viewData('page')['clearHistory'] ?? false);
    }

    // Enkripsi riwayat butuh HTTPS. Di HTTP biasa browser tidak punya alat
    // enkripsinya, dan Inertia berhenti pindah halaman.
    public function test_riwayat_halaman_dienkripsi_hanya_lewat_https(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->assertTrue($this->actingAs($guru)->get('https://localhost/guru/akun')->viewData('page')['encryptHistory'] ?? false);
        $this->assertArrayNotHasKey('encryptHistory', $this->actingAs($guru)->get('http://localhost/guru/akun')->viewData('page'));
    }
}
