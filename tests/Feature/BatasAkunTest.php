<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\BatasAkun;
use App\Support\KataSandiKartu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Username 4 sampai 12 huruf dan kata sandi 8 sampai 20 huruf, satu aturan
// untuk semua akun dan semua layar, keputusan pemilik produk 12 Oktober 2026.
// Tiap pintu yang menerima username atau kata sandi ketikan diuji di sini.
class BatasAkunTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private const USERNAME_PENDEK = 'abc';

    private const USERNAME_PANJANG = 'abcdefghijklm';

    private const SANDI_PENDEK = 'rahasia';

    private const SANDI_PANJANG = 'rahasia-yang-panjang1';

    // Kartu ujian siswa dan tabel akun guru wajib selalu bisa dipakai masuk.
    public function test_username_dan_kata_sandi_buatan_sistem_masuk_batas(): void
    {
        $username = strlen(KataSandiKartu::username());
        $sandi = strlen(KataSandiKartu::buat());

        $this->assertTrue($username >= BatasAkun::USERNAME_MIN && $username <= BatasAkun::USERNAME_MAX);
        $this->assertTrue($sandi >= BatasAkun::KATA_SANDI_MIN && $sandi <= BatasAkun::KATA_SANDI_MAX);

        // Kata sandi guru dirangkai dari daftar kata, jadi diulang supaya
        // kata terpendek dan terpanjang ikut terambil.
        for ($i = 0; $i < 500; $i++) {
            $guru = KataSandiKartu::guru();

            $this->assertMatchesRegularExpression('/^[a-z]+[2-9]{2}$/', $guru);
            $this->assertTrue(strlen($guru) >= BatasAkun::KATA_SANDI_MIN && strlen($guru) <= BatasAkun::KATA_SANDI_MAX);
        }
    }

    public function test_masuk_menolak_isian_di_luar_batas(): void
    {
        $this->buatAkun(Peran::Operator, 'operator');

        foreach ([
            ['identitas' => self::USERNAME_PENDEK, 'kata_sandi' => 'rahasia123'],
            ['identitas' => self::USERNAME_PANJANG, 'kata_sandi' => 'rahasia123'],
        ] as $isian) {
            $this->from('/masuk')->post('/masuk', $isian)
                ->assertSessionHasErrors(['identitas' => BatasAkun::PESAN_USERNAME]);
        }

        foreach ([self::SANDI_PENDEK, self::SANDI_PANJANG] as $sandi) {
            $this->from('/masuk')->post('/masuk', ['identitas' => 'operator', 'kata_sandi' => $sandi])
                ->assertSessionHasErrors(['kata_sandi' => BatasAkun::PESAN_KATA_SANDI]);
        }

        $this->assertGuest();

        $this->post('/masuk', ['identitas' => 'operator', 'kata_sandi' => 'rahasia123'])
            ->assertRedirect('/operator');
    }

    public function test_guru_tidak_bisa_memakai_kata_sandi_di_luar_batas(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'hkrt48217');

        foreach ([self::SANDI_PENDEK, self::SANDI_PANJANG] as $sandi) {
            $this->actingAs($guru)->put('/guru/akun/kata-sandi', [
                'kata_sandi_lama' => 'rahasia123',
                'kata_sandi' => $sandi,
            ])->assertSessionHasErrors(['kata_sandi' => BatasAkun::PESAN_KATA_SANDI]);
        }

        $this->assertTrue(Hash::check('rahasia123', $guru->fresh()->kata_sandi));
    }

    public function test_operator_tidak_bisa_membuat_akun_di_luar_batas(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $akun = fn (array $isi) => [
            'nama' => 'Operator Dua', 'peran' => 'operator', 'identitas' => 'operator2', 'kata_sandi' => 'rahasia123', ...$isi,
        ];

        foreach ([self::USERNAME_PENDEK, self::USERNAME_PANJANG] as $username) {
            $this->actingAs($operator)->post('/operator/staf', $akun(['identitas' => $username]))
                ->assertSessionHasErrors(['identitas' => BatasAkun::PESAN_USERNAME]);
        }

        foreach ([self::SANDI_PENDEK, self::SANDI_PANJANG] as $sandi) {
            $this->actingAs($operator)->post('/operator/staf', $akun(['kata_sandi' => $sandi]))
                ->assertSessionHasErrors(['kata_sandi' => BatasAkun::PESAN_KATA_SANDI]);
        }

        $this->assertSame(1, Pengguna::count());

        $this->actingAs($operator)->put('/operator/staf/'.$operator->id, [
            'nama' => 'Pengguna Uji', 'identitas' => self::USERNAME_PANJANG, 'aktif' => true,
        ])->assertSessionHasErrors(['identitas' => BatasAkun::PESAN_USERNAME]);

        $this->actingAs($operator)->put('/operator/staf/'.$operator->id.'/kata-sandi', ['kata_sandi' => self::SANDI_PANJANG])
            ->assertSessionHasErrors(['kata_sandi' => BatasAkun::PESAN_KATA_SANDI]);
    }

    public function test_superadmin_tidak_bisa_membuat_akun_operator_di_luar_batas(): void
    {
        $pemilik = Pengguna::create([
            'sekolah_id' => null, 'peran' => Peran::Superadmin, 'nama' => 'Pemilik', 'identitas' => 'pemilik', 'kata_sandi' => 'rahasia123',
        ]);
        $sekolah = Sekolah::create(['nama' => 'SMK Aaa', 'aktif' => true]);
        $operator = $this->buatAkun(Peran::Operator, 'sari');
        $operator->update(['sekolah_id' => $sekolah->id]);

        $this->actingAs($pemilik)->post('/superadmin/sekolah', [
            'nama' => 'SMK Bina Karya',
            'operator_nama' => 'Ibu Sari',
            'operator_identitas' => self::USERNAME_PANJANG,
            'operator_kata_sandi' => self::SANDI_PANJANG,
        ])->assertSessionHasErrors([
            'operator_identitas' => BatasAkun::PESAN_USERNAME,
            'operator_kata_sandi' => BatasAkun::PESAN_KATA_SANDI,
        ]);

        $this->actingAs($pemilik)->post('/superadmin/sekolah/'.$sekolah->id.'/operator', [
            'nama' => 'Pak Budi', 'identitas' => self::USERNAME_PENDEK, 'kata_sandi' => self::SANDI_PENDEK,
        ])->assertSessionHasErrors([
            'identitas' => BatasAkun::PESAN_USERNAME,
            'kata_sandi' => BatasAkun::PESAN_KATA_SANDI,
        ]);

        // Kata sandi operator dari superadmin dibuat sistem sejak 13 Oktober
        // 2026, jadi hasilnya yang dijaga masuk batas. Username operator
        // diketik manusia, jadi kata sandinya harus kuat sendiri, bukan pola
        // dua kata milik guru. Audit November 2026.
        $this->actingAs($pemilik)
            ->put('/superadmin/sekolah/'.$sekolah->id.'/operator/'.$operator->id.'/kata-sandi');
        $kataSandi = str(session('pesan'))->afterLast(': ')->value();
        $this->assertMatchesRegularExpression('/^[abcdefghjkmnpqrstuvwxyz23456789]{16}$/', $kataSandi);
        $this->assertTrue(strlen($kataSandi) >= 8 && strlen($kataSandi) <= 20);

        $this->assertFalse(Sekolah::where('nama', 'SMK Bina Karya')->exists());
        $this->assertSame(2, Pengguna::count());
    }

    public function test_perintah_buat_superadmin_menolak_isian_di_luar_batas(): void
    {
        $this->artisan('ujian:buat-superadmin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Sistem')
            ->expectsQuestion('Username untuk masuk, 4 sampai 12 huruf', self::USERNAME_PANJANG)
            ->expectsQuestion('Kata sandi, 8 sampai 20 huruf', 'rahasia123')
            ->expectsOutput(BatasAkun::PESAN_USERNAME)
            ->assertFailed();

        $this->artisan('ujian:buat-superadmin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Sistem')
            ->expectsQuestion('Username untuk masuk, 4 sampai 12 huruf', 'pemilik')
            ->expectsQuestion('Kata sandi, 8 sampai 20 huruf', self::SANDI_PANJANG)
            ->expectsOutput(BatasAkun::PESAN_KATA_SANDI)
            ->assertFailed();

        $this->assertSame(0, Pengguna::count());
    }
}
