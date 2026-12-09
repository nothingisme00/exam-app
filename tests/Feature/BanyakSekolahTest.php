<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Aplikasi ini sekarang dipakai lebih dari satu sekolah dalam satu pemasangan.
// Berkas ini menjaga dua hal yang paling mudah rusak, yaitu orang masih bisa
// masuk ke sekolahnya sendiri, dan data satu sekolah tidak pernah terlihat
// oleh sekolah lain.
class BanyakSekolahTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private function sekolah(string $nama): Sekolah
    {
        return Sekolah::create(['nama' => $nama, 'aktif' => true]);
    }

    private function akun(?Sekolah $sekolah, Peran $peran, string $identitas): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $sekolah?->id,
            'peran' => $peran,
            'nama' => 'Pengguna Uji',
            'identitas' => $identitas,
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_lebih_dari_satu_sekolah_memunculkan_pilihan_sekolah(): void
    {
        $this->sekolah('SMK Bina Karya');
        $this->sekolah('SMK Galang Insan Mandiri');

        $this->get('/masuk')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Masuk')
                ->has('sekolah', 2)
                ->where('sekolah.0.nama', 'SMK Bina Karya')
        );
    }

    public function test_superadmin_tanpa_sekolah_tetap_bisa_masuk(): void
    {
        $this->sekolah('SMK Aaa');
        $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->post('/masuk', [
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect('/superadmin');

        $this->assertAuthenticated();
    }

    public function test_operator_sekolah_lain_tidak_bisa_membuka_akun_guru_sekolah_kita(): void
    {
        $pertama = $this->sekolah('SMK Aaa');
        $kedua = $this->sekolah('SMK Zzz');

        $operator = $this->akun($pertama, Peran::Operator, 'operator');
        $guruLain = $this->akun($kedua, Peran::Guru, 'budi');

        $this->actingAs($operator)
            ->get('/operator/staf/'.$guruLain->id)
            ->assertNotFound();
    }

    public function test_superadmin_menambah_sekolah_beserta_akun_operatornya(): void
    {
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->post('/superadmin/sekolah', [
            'nama' => 'SMK Bina Karya',
            'npsn' => '10200300',
            'kode' => 'SMKBK',
            'berlangganan_sampai' => now()->addYear()->toDateString(),
            'operator_nama' => 'Ibu Sari',
            'operator_identitas' => 'sari',
            'operator_kata_sandi' => 'rahasia123',
        ])->assertRedirect();

        $sekolah = Sekolah::where('nama', 'SMK Bina Karya')->firstOrFail();

        $this->assertSame('smkbk', $sekolah->kode);
        $this->assertTrue($sekolah->langgananBerlaku());
        // Tanggalnya tercatat di riwayat sebagai masa awal, supaya pembatalan
        // periode nanti tidak membuat sekolah ini tanpa batas.
        $this->assertDatabaseHas('langganan', [
            'sekolah_id' => $sekolah->id,
            'nama_paket' => 'Masa awal',
            'harga' => 0,
            'sampai' => now()->addYear()->toDateString(),
        ]);
        $this->assertDatabaseHas('pengguna', [
            'sekolah_id' => $sekolah->id,
            'identitas' => 'sari',
            'peran' => Peran::Operator->value,
        ]);
    }

    // Langganan habis tidak boleh mengunci sekolah di tengah ujian. Yang
    // dimatikan hanya perubahan data, sedangkan membaca tetap boleh.
    public function test_langganan_habis_membuat_layar_operator_hanya_bisa_dibaca(): void
    {
        $sekolah = $this->sekolah('SMK Aaa');
        $sekolah->update(['berlangganan_sampai' => now()->subDay()]);
        $operator = $this->akun($sekolah, Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator/mapel')->assertOk();

        $this->actingAs($operator)
            ->from('/operator/mapel')
            ->post('/operator/mapel', ['nama' => 'Matematika', 'kode' => 'MTK'])
            ->assertRedirect('/operator/mapel');

        $this->assertDatabaseMissing('mapel', ['kode' => 'MTK']);
    }

    // Aturan paling keras di seluruh perubahan ini. Tanggal langganan boleh
    // terlewat kapan saja, termasuk di tengah pekan ujian, dan siswa yang
    // sedang mengerjakan tidak boleh terkena akibatnya sedikitpun.
    public function test_langganan_habis_tidak_menghentikan_ujian_siswa(): void
    {
        $this->siapkanSesi();

        $this->guru->sekolah->update(['berlangganan_sampai' => now()->subMonth()]);

        $mulai = $this->mulaiUjian();
        $this->assertArrayHasKey('soal', $mulai);

        $this->kirimSinkron($mulai['token_sesi'], [])->assertOk();

        $this->kirimSinkron($mulai['token_sesi'], [], 'kumpulkan')
            ->assertOk()
            ->assertJsonPath('status', 'dikumpulkan');
    }

    // Beranda superadmin menaikkan sekolah yang perlu ditindaki, bukan
    // mengurutkan menurut abjad. Yang paling sering dilupakan adalah
    // perpanjangan yang sudah lewat.
    public function test_beranda_superadmin_menaikkan_sekolah_yang_perlu_ditindaki(): void
    {
        $this->sekolah('SMK Aman')->update(['berlangganan_sampai' => now()->addYear()]);
        $this->sekolah('SMK Hampir')->update(['berlangganan_sampai' => now()->addDays(10)]);
        $this->sekolah('SMK Zzz Habis')->update(['berlangganan_sampai' => now()->subDays(3)]);

        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Superadmin/Beranda')
                ->has('sekolah', 3)
                ->where('sekolah.0.nama', 'SMK Zzz Habis')
                ->where('sekolah.0.keadaan', 'habis')
                ->where('sekolah.1.nama', 'SMK Hampir')
                ->where('sekolah.1.keadaan', 'hampir')
                ->where('sekolah.2.keadaan', 'berlaku')
        );
    }

    // Pemilahan dikerjakan server, bukan layar. Yang menentukan sebuah sekolah
    // perlu ditindaki adalah aturan langganan, dan aturan itu tidak boleh
    // tersebar ke dua tempat.
    public function test_beranda_superadmin_memisahkan_yang_perlu_ditindaki(): void
    {
        $this->sekolah('SMK Aman')->update(['berlangganan_sampai' => now()->addYear()]);
        $this->sekolah('SMK Habis')->update(['berlangganan_sampai' => now()->subDay()]);

        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('perlu', 1)
                ->where('perlu.0.nama', 'SMK Habis')
                ->has('tenang', 1)
                ->where('tenang.0.nama', 'SMK Aman')
        );
    }

    // Kalender superadmin menandai hari langganan tiap sekolah berakhir.
    // Sekolah yang sudah diarsipkan tidak ditagih lagi, jadi tidak ikut.
    public function test_kalender_superadmin_menandai_akhir_langganan(): void
    {
        $this->sekolah('SMK Aman')->update(['berlangganan_sampai' => '2026-11-20']);
        $this->sekolah('SMK Lama')->update(['berlangganan_sampai' => '2026-10-05', 'diarsipkan_pada' => now()]);
        $this->sekolah('SMK Tanpa Batas');
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('tanggal', 1)
                ->where('tanggal.0.tanggal', '2026-11-20')
                ->where('tanggal.0.teks', 'Langganan SMK Aman berakhir')
        );
    }

    public function test_beranda_superadmin_membawa_ringkasan_seluruh_pelanggan(): void
    {
        $sekolah = $this->sekolah('SMK Aaa');
        $sekolah->update(['berlangganan_sampai' => now()->addYear()]);
        $this->akun($sekolah, Peran::Siswa, '0051234567');

        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ringkasan.sekolah_aktif', 1)
                ->where('ringkasan.siswa', 1)
                ->has('ringkasan.pemasukan_bulan_ini')
        );
    }

    // Ambang peringatan diatur di layar pengaturan, bukan dipatok di kode.
    public function test_ambang_peringatan_jatuh_tempo_mengikuti_pengaturan(): void
    {
        $this->sekolah('SMK Aaa')->update(['berlangganan_sampai' => now()->addDays(40)]);
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sekolah.0.keadaan', 'berlaku')
        );

        Pengaturan::simpan(['ambang_peringatan_hari' => '60']);

        $this->actingAs($pemilik)->get('/superadmin')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sekolah.0.keadaan', 'hampir')
        );
    }

    public function test_sekolah_baru_wajib_diberi_tanggal_berakhir(): void
    {
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->post('/superadmin/sekolah', [
            'nama' => 'SMK Bina Karya',
            'operator_nama' => 'Ibu Sari',
            'operator_identitas' => 'sari',
            'operator_kata_sandi' => 'rahasia123',
        ])->assertSessionHasErrors('berlangganan_sampai');

        $this->actingAs($pemilik)->post('/superadmin/sekolah', [
            'nama' => 'SMK Bina Karya',
            'berlangganan_sampai' => now()->subDay()->toDateString(),
            'operator_nama' => 'Ibu Sari',
            'operator_identitas' => 'sari',
            'operator_kata_sandi' => 'rahasia123',
        ])->assertSessionHasErrors(['berlangganan_sampai' => 'Berlaku sampai tidak boleh sebelum hari ini.']);

        $this->assertFalse(Sekolah::where('nama', 'SMK Bina Karya')->exists());
    }

    // Sekolah A dulu dibuat tanpa alamat sendiri, karena formulir ini tidak
    // menanyakannya, lalu siswanya jatuh ke /masuk yang berisi pilihan semua
    // sekolah. Keputusan pemilik produk 9 Desember 2026.
    public function test_sekolah_baru_wajib_diberi_alamat_masuk_sendiri(): void
    {
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');
        Sekolah::create(['nama' => 'SMK Galang', 'aktif' => true, 'kode' => 'gim']);

        $isian = [
            'nama' => 'SMK Bina Karya',
            'berlangganan_sampai' => now()->addYear()->toDateString(),
            'operator_nama' => 'Ibu Sari',
            'operator_identitas' => 'sari',
            'operator_kata_sandi' => 'rahasia123',
        ];

        $this->actingAs($pemilik)->post('/superadmin/sekolah', $isian)
            ->assertSessionHasErrors(['kode' => 'Alamat masuk wajib diisi.']);

        $this->actingAs($pemilik)->post('/superadmin/sekolah', [...$isian, 'kode' => 'GIM'])
            ->assertSessionHasErrors(['kode' => 'Kode ini sudah dipakai sekolah lain. Pilih kode lain.']);

        $this->assertFalse(Sekolah::where('nama', 'SMK Bina Karya')->exists());

        $this->actingAs($pemilik)->post('/superadmin/sekolah', [...$isian, 'kode' => 'bina'])->assertRedirect();

        auth()->logout();
        $this->get('/BINA')->assertOk();
    }

    // Formulir Keterangan bisa terbuka lama. Dulu menyimpannya mengirim tanggal
    // lama dan menimpa perpanjangan Tripay yang masuk sesudah halaman dibuka.
    public function test_simpan_keterangan_tidak_mengubah_tanggal_berlaku(): void
    {
        $sekolah = $this->sekolah('SMK Aaa');
        $sekolah->update(['berlangganan_sampai' => '2027-06-30']);
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        $this->actingAs($pemilik)->put('/superadmin/sekolah/'.$sekolah->id, [
            'nama' => $sekolah->nama,
            'aktif' => true,
            'berlangganan_sampai' => '2026-12-31',
            'catatan_langganan' => 'Dibayar tunai 20 September 2026.',
        ])->assertRedirect();

        $this->assertSame('2027-06-30', $sekolah->fresh()->berlangganan_sampai->toDateString());
        $this->assertSame('Dibayar tunai 20 September 2026.', $sekolah->fresh()->catatan_langganan);
    }

    // Alamat yang sama diisi operator di Pengaturan, jadi batasnya wajib sama.
    // Dulu superadmin tanpa batas dan operator 100 huruf, dan alamat panjang
    // dari sini membuat operator tidak bisa menyimpan tampilan sekolahnya.
    // Audit 29 November 2026.
    public function test_alamat_sekolah_dibatasi_sama_dengan_operator(): void
    {
        $sekolah = $this->sekolah('SMK Aaa');
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');
        $kirim = fn (string $alamat) => $this->actingAs($pemilik)->put('/superadmin/sekolah/'.$sekolah->id, [
            'nama' => $sekolah->nama,
            'aktif' => true,
            'alamat' => $alamat,
        ]);

        $kirim(str_repeat('a', 255))->assertSessionHasNoErrors();
        $kirim(str_repeat('a', 256))->assertSessionHasErrors('alamat');
    }

    // Operator yang lupa kata sandinya tidak punya siapapun di sekolahnya yang
    // bisa menolong, jadi hanya lewat superadmin jalannya.
    public function test_superadmin_mengganti_kata_sandi_operator(): void
    {
        $sekolah = $this->sekolah('SMK Aaa');
        $operator = $this->akun($sekolah, Peran::Operator, 'sari');
        $pemilik = $this->akun(null, Peran::Superadmin, 'pemilik');

        // Dibuat sistem dan tampil sekali di kartu pesan.
        $this->actingAs($pemilik)
            ->put('/superadmin/sekolah/'.$sekolah->id.'/operator/'.$operator->id.'/kata-sandi')
            ->assertRedirect();
        $kataSandi = str(session('pesan'))->afterLast(': ')->value();

        $this->assertDatabaseHas('jejak_superadmin', ['aksi' => 'sandi_operator_diganti']);
        $this->post('/keluar');

        $this->post('/masuk', [
            'identitas' => 'sari',
            'kata_sandi' => $kataSandi,
            'sekolah_id' => $sekolah->id,
        ])->assertRedirect('/operator');
    }
}
