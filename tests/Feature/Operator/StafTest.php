<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Akun guru dibuat dengan username dan kata sandi dari sistem, lalu terbaca
// di tabel akun guru. Akun operator diurus superadmin, bukan di sini.
class StafTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_guru_baru_mendapat_username_dan_kata_sandi_dari_sistem(): void
    {
        $balasan = $this->actingAs($this->operator)->post('/operator/staf', [
            'nama' => 'Budi Santoso',
            'peran' => 'guru',
        ])->assertRedirect('/operator/staf');

        $guru = Pengguna::where('peran', Peran::Guru)->sole();

        // Muncul di kartu popup, karena operator mengetik nama saja dan
        // username yang dibuat sistem gampang tertukar dengan nama itu.
        $balasan->assertSessionHas('pesan', "Akun Budi Santoso sudah dibuat. Username {$guru->identitas}, kata sandi {$guru->kata_sandi_kartu}.");
        $this->assertMatchesRegularExpression('/^[a-z]{4}[2-9]{5}$/', $guru->identitas);
        $this->assertMatchesRegularExpression('/^[a-z]+[2-9]{2}$/', $guru->kata_sandi_kartu);
        $this->assertTrue(Hash::check($guru->kata_sandi_kartu, $guru->kata_sandi));
    }

    // PRD bagian 3: operator hanya mengurus akun guru, akun operator milik
    // superadmin. Kiriman lama yang masih membawa peran operator tetap jadi guru.
    public function test_tambah_akun_selalu_membuat_guru(): void
    {
        $this->actingAs($this->operator)->post('/operator/staf', [
            'nama' => 'Operator Dua',
            'peran' => 'operator',
            'identitas' => 'operator2',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/operator/staf');

        $baru = Pengguna::where('nama', 'Operator Dua')->sole();

        $this->assertSame(Peran::Guru, $baru->peran);
        $this->assertNotSame('operator2', $baru->identitas);
    }

    // Urutan kolomnya Nomor, Nama, Username, Kata sandi. Tidak ada kolom NIP
    // sejak 3 Oktober 2026.
    public function test_tabel_akun_guru_memuat_kata_sandi_kecuali_yang_tidak_tersimpan(): void
    {
        $this->guru('Budi Santoso', 'hkrt48217', 'sandibudi');
        $this->guru('Sari Honorer', 'pqmn23456', null);
        $this->guru('Guru Pindah', 'wxyz34567', 'sandilama')->update(['aktif' => false]);
        $this->operator->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp', 'logo_kedua' => 'logo/tutwuri.webp']]);

        $this->actingAs($this->operator)->get('/operator/staf/akun-guru')
            ->assertOk()
            ->assertSeeInOrder(['/storage/logo/tutwuri.webp', 'DAFTAR AKUN GURU', '/storage/logo/lambang.webp'], false)
            // Berkop resmi seperti daftar nilai, permintaan pemilik produk
            // 12 November 2026, tanpa tanda tangan.
            ->assertSeeInOrder(['DAFTAR AKUN GURU', 'Alamat masuk', 'Jumlah guru', 'Tanggal cetak'])
            ->assertSeeInOrder(['Nomor', 'Nama', 'Username', 'Kata sandi'])
            ->assertSeeInOrder(['Budi Santoso', 'hkrt48217', 'sandibudi', 'Sari Honorer', 'pqmn23456', 'Tidak tersimpan'])
            ->assertDontSee('NIP')
            ->assertDontSee('Guru Pindah');
    }

    public function test_tabel_akun_guru_hanya_untuk_operator(): void
    {
        $guru = $this->guru('Budi Santoso', 'hkrt48217', 'sandibudi');

        $this->actingAs($guru)->get('/operator/staf/akun-guru')
            ->assertRedirect('/guru')
            ->assertDontSee('sandibudi');
    }

    public function test_kata_sandi_baru_guru_dibuat_sistem_dan_masuk_tabel(): void
    {
        $guru = $this->guru('Budi Santoso', 'hkrt48217', 'sandibudi');

        $balasan = $this->actingAs($this->operator)->put("/operator/staf/{$guru->id}/kata-sandi");

        $baru = $guru->fresh();

        // Muncul di kartu popup supaya operator langsung bisa memberi tahu Budi.
        $balasan->assertSessionHas('pesan', "Kata sandi baru Budi Santoso: {$baru->kata_sandi_kartu}");
        $this->assertNotSame('sandibudi', $baru->kata_sandi_kartu);
        $this->assertMatchesRegularExpression('/^[a-z]+[2-9]{2}$/', $baru->kata_sandi_kartu);
        $this->assertTrue(Hash::check($baru->kata_sandi_kartu, $baru->kata_sandi));
    }

    public function test_username_guru_tidak_bisa_diganti_operator(): void
    {
        $guru = $this->guru('Budi Santoso', 'hkrt48217', 'sandibudi');

        $this->actingAs($this->operator)->put("/operator/staf/{$guru->id}", [
            'nama' => 'Budi Santoso',
            'identitas' => '198701012010011001',
            'aktif' => true,
        ])->assertSessionHas('berhasil');

        $this->assertSame('hkrt48217', $guru->fresh()->identitas);
    }

    // Dulu operator bisa mematikan dan mereset kata sandi operator lain dari
    // halaman ini. Akun operator sekarang hanya lewat superadmin, termasuk
    // akunnya sendiri. Kata sandinya sendiri diganti di Pengaturan.
    public function test_akun_operator_tidak_terbuka_di_halaman_guru(): void
    {
        $lain = $this->buatAkun(Peran::Operator, 'oplain');
        $this->guru('Budi Santoso', 'hkrt48217', 'sandibudi');

        $this->actingAs($this->operator)->get('/operator/staf')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('daftar', 1)
                ->where('daftar.0.nama', 'Budi Santoso')
        );

        foreach ([$lain, $this->operator] as $akun) {
            $this->actingAs($this->operator)->get("/operator/staf/{$akun->id}")->assertNotFound();
            $this->actingAs($this->operator)->put("/operator/staf/{$akun->id}", ['nama' => 'Ganti', 'aktif' => false])
                ->assertNotFound();
            $this->actingAs($this->operator)->put("/operator/staf/{$akun->id}/kata-sandi", ['kata_sandi' => 'sandibaru123'])
                ->assertNotFound();
        }

        $this->assertSame('Pengguna Uji', $lain->fresh()->nama);
        $this->assertTrue(Hash::check('rahasia123', $lain->fresh()->kata_sandi));
    }

    public function test_daftar_akun_menghitung_paket_buatan_guru(): void
    {
        $this->guru('Budi Santoso', 'hkrt48217', 'sandibudi');

        $this->actingAs($this->operator)->get('/operator/staf')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Staf')
                ->where('daftar.0.nama', 'Budi Santoso')
                ->where('daftar.0.jumlah_paket', 0)
        );
    }

    public function test_siswa_bukan_staf_jadi_halaman_rincinya_tidak_ada(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');

        $this->actingAs($this->operator)->get("/operator/staf/{$siswa->id}")->assertNotFound();
    }

    private function guru(string $nama, string $username, ?string $kataSandi): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $this->operator->sekolah_id,
            'peran' => Peran::Guru,
            'nama' => $nama,
            'identitas' => $username,
            'kata_sandi' => $kataSandi ?? 'sandisendiri',
            'kata_sandi_kartu' => $kataSandi,
        ]);
    }
}
