<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class SiswaKartuTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_siswa_baru_mendapat_kata_sandi_acak_yang_bisa_dicetak(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma',
            'nomor_induk' => '0051234567',
            'kelas_id' => $kelas->id,
            'nomor_absen' => 1,
        ])->assertSessionHas('berhasil');

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();

        $this->assertSame(Peran::Siswa, $siswa->peran);
        $this->assertNotNull($siswa->kata_sandi_kartu);
        $this->assertTrue(Hash::check($siswa->kata_sandi_kartu, $siswa->kata_sandi));
        $this->assertDatabaseHas('anggota_kelas', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'nomor_absen' => 1,
        ]);
    }

    public function test_nisn_yang_sudah_terpakai_ditolak(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $isian = ['nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id];

        $this->actingAs($admin)->post('/operator/siswa', $isian);

        $this->actingAs($admin)
            ->post('/operator/siswa', [...$isian, 'nama' => 'Siti Rahmah'])
            ->assertSessionHasErrors('nomor_induk');

        $this->assertSame(1, Pengguna::where('peran', Peran::Siswa)->count());
    }

    public function test_daftar_siswa_urut_menurut_nomor_absen(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Yusuf Maulana', 'nomor_induk' => '0052', 'kelas_id' => $kelas->id, 'nomor_absen' => 2,
        ]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Ahmad Fauzi', 'nomor_induk' => '0051', 'kelas_id' => $kelas->id, 'nomor_absen' => 1,
        ]);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Siswa')
                ->has('siswa', 2)
                ->where('siswa.0.nama', 'Ahmad Fauzi')
                ->where('siswa.1.nama', 'Yusuf Maulana')
        );
    }

    // Tanpa nomor absen barisnya urut nama tanpa membedakan huruf besar, sama
    // dengan absen di Bagi kelas dan nomor daftar hadir. Database tes berurutan
    // C, yang menaruh ANDI sebelum Ahmad.
    public function test_daftar_siswa_tanpa_nomor_absen_urut_nama_tanpa_huruf_besar(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        foreach (['ANDI SAPUTRA' => '0052', 'Ahmad Fauzi' => '0051'] as $nama => $nisn) {
            $this->actingAs($admin)->post('/operator/siswa', ['nama' => $nama, 'nomor_induk' => $nisn, 'kelas_id' => $kelas->id]);
        }

        DB::table('anggota_kelas')->where('kelas_id', $kelas->id)->update(['nomor_absen' => null]);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('siswa', 2)
                ->where('siswa.0.nama', 'Ahmad Fauzi')
                ->where('siswa.1.nama', 'ANDI SAPUTRA')
        );
    }

    // Dulu Ubah siswa memakai sync, yang membuang kelas siswa itu di semester
    // lalu juga, jadi daftar hadir dan ekspor ujian lama kehilangan kelasnya.
    // Yang diganti hanya kelas di tahun ajaran yang sama. Audit 12 Oktober 2026.
    public function test_ubah_siswa_tidak_membuang_kelas_semester_lalu(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $lalu = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false,
        ]);
        $kelasLalu = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $lalu->id, 'nama' => 'XI DKV 1', 'tingkat' => 11,
        ]);
        $kelasLain = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => 'XII DKV 2', 'tingkat' => 12,
        ]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();
        $siswa->kelas()->attach($kelasLalu->id);

        $this->actingAs($admin)->put("/operator/siswa/{$siswa->id}", [
            'nama' => 'Siti Rahmah', 'nomor_induk' => '0051234567', 'kelas_id' => $kelasLain->id, 'nomor_absen' => 3,
        ])->assertSessionHas('berhasil');

        $this->assertEqualsCanonicalizing(
            [$kelasLalu->id, $kelasLain->id],
            $siswa->kelas()->pluck('kelas.id')->all(),
            'Kelas semester lalu tetap, kelas tahun ini berganti.',
        );
    }

    public function test_kata_sandi_baru_mengganti_isi_kartu(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();
        $lama = $siswa->kata_sandi_kartu;

        $this->actingAs($admin)->put("/operator/siswa/{$siswa->id}/kata-sandi");

        $baru = $siswa->fresh();

        $this->assertNotSame($lama, $baru->kata_sandi_kartu);
        $this->assertTrue(Hash::check($baru->kata_sandi_kartu, $baru->kata_sandi));
    }

    public function test_kartu_ujian_memuat_username_nisn_dan_kata_sandi_tanpa_token(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'nomor_absen' => 1,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertSee('0051234567')
            ->assertSee($siswa->identitas)
            ->assertSee($siswa->kata_sandi_kartu)
            ->assertDontSee('Token ruangan:');
    }

    // Pesan sekolah dibuang dari kartu 21 November 2026, supaya QR mendapat
    // tempatnya. Pesan yang terlanjur tersimpan tidak ikut tercetak.
    public function test_kartu_ujian_tanpa_pesan_sekolah(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => ['catatan_kartu' => 'Pesan lama dari sekolah.']]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertDontSee('Pesan lama dari sekolah.')
            ->assertDontSee('Bawa kartu ini setiap hari ujian.');
    }

    // Kartu berkop sejak 13 Oktober 2026. Alamat masuk tidak ditulis sebagai
    // teks, tetapi sejak 20 November 2026 ikut sebagai QR yang sama untuk
    // semua kartu, tanpa username dan kata sandi.
    public function test_kartu_ujian_membawa_qr_alamat_masuk(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['kode' => 'uji']);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('Kartu peserta')
            ->assertSee('Tahun Pelajaran 2026/2027')
            ->assertDontSee('Masuk lewat')
            ->assertSee('data-alamat-masuk="'.url('uji').'"', false)
            ->assertSee('class="qr"', false);
    }

    // Kartu yang dicetak dari laptop lewat localhost berisi QR yang tidak
    // bisa dibuka HP siswa, jadi operator diingatkan di bilah atas.
    public function test_kartu_dari_localhost_memperingatkan_operator(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('Alamat ini hanya terbuka di komputer ini.');
    }

    // Bingkai ganda dengan tanda tangan kepala sekolah sejak 18 November
    // 2026. Ruang dan sesi tidak dicetak, karena berbeda tiap mapel.
    public function test_kartu_ujian_bertanda_tangan_kepala_sekolah_dan_logo_kedua(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => [
            'logo_kedua' => 'logo/tutwuri.webp',
            'kepala_sekolah' => 'Drs. Ahmad Yani, M.Pd.',
            'nip_kepala_sekolah' => '196501011990031001',
            'kota' => 'Binjai',
        ]]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('/storage/logo/tutwuri.webp')
            ->assertSee('Drs. Ahmad Yani, M.Pd.')
            ->assertSee('NIP 196501011990031001')
            ->assertSee('Binjai, '.now()->translatedFormat('j F Y'))
            ->assertSee('Kepala Sekolah,')
            ->assertDontSee('Ruang')
            ->assertDontSee('Sesi');
    }

    // Judul kartu menyebut ujiannya sejak 18 November 2026. Pilihan awalnya
    // jenis ujian paket terbaru untuk kelas itu, dan operator bisa
    // menggantinya di halaman cetak.
    private function paketUntuk(Kelas $kelas, Pengguna $admin, string $jenis): void
    {
        $guru = Pengguna::where('peran', Peran::Guru)->first()
            ?? $this->buatAkun(Peran::Guru, 'budi');
        $mapel = Mapel::firstOrCreate(['sekolah_id' => $admin->sekolah_id, 'kode' => 'MTK'], ['nama' => 'Matematika']);

        PaketUjian::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'mapel_id' => $mapel->id,
            'nama' => "$jenis Matematika",
            'jenis_ujian' => $jenis,
            'status' => 'draf',
            'dibuat_oleh' => $guru->id,
        ])->kelas()->attach($kelas->id);
    }

    public function test_judul_kartu_mengikuti_paket_terbaru_kelas(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $this->actingAs($admin)->post('/operator/siswa', ['nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id]);
        $this->paketUntuk($kelas, $admin, 'UTS');
        $this->paketUntuk($kelas, $admin, 'UAS');
        $this->paketUntuk($kelas, $admin, PaketUjian::ULANGAN);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('Ujian Akhir Semester')
            ->assertDontSee('Ujian Tengah Semester');
    }

    public function test_pilihan_ujian_di_halaman_cetak_menimpa_tebakan(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $this->actingAs($admin)->post('/operator/siswa', ['nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id]);
        $this->paketUntuk($kelas, $admin, 'UAS');

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}?ujian=UTS")
            ->assertSee('Ujian Tengah Semester')
            ->assertSee("/operator/kartu/{$kelas->id}?ujian=UAS", false)
            ->assertDontSee('Ujian Akhir Semester');

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}?ujian=UH")
            ->assertSee('Ujian Akhir Semester');
    }

    public function test_kelas_tanpa_paket_memakai_nama_lengkap_sekolah(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $this->actingAs($admin)->post('/operator/siswa', ['nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id]);
        $admin->sekolah->update(['tampilan' => ['nama_lengkap_uts' => 'Penilaian Tengah Semester']]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertSee('Penilaian Tengah Semester');
    }

    public function test_kartu_memuat_tanda_tangan_kepala_sekolah_kalau_ada(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $this->actingAs($admin)->post('/operator/siswa', ['nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")->assertDontSee('/tanda-tangan-kepala');

        $admin->sekolah->update(['tampilan' => ['ttd_kepala' => 'ttd/01JBQF8X2N4VQ7K3RMWZH5PTCD.png']]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertSee('/tanda-tangan-kepala?v=01JBQF8X2N4VQ7K3RMWZH5PTCD');
    }

    public function test_sebutan_nomor_kepala_sekolah_bisa_selain_nip(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => ['nip_kepala_sekolah' => '123', 'sebutan_nomor_kepala' => 'NIY']]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertSee('NIY 123')
            ->assertDontSee('NIP 123');
    }

    public function test_kartu_ujian_membawa_logo_sekolah(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $admin->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp']]);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}")
            ->assertOk()
            ->assertSee('/storage/logo/lambang.webp');
    }

    public function test_kata_sandi_kartu_tersimpan_terkunci_di_database(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id,
        ]);

        $siswa = Pengguna::where('nomor_induk', '0051234567')->first();
        $mentah = \DB::table('pengguna')->where('id', $siswa->id)->value('kata_sandi_kartu');

        $this->assertNotSame($siswa->kata_sandi_kartu, $mentah);
    }

    // Kelas diurus dari layar ini sejak 4 Oktober 2026, jadi formulir Ubah
    // kelas butuh tingkat dan jurusannya ikut terkirim bersama daftar kelas.
    public function test_daftar_kelas_membawa_tingkat_dan_jurusan(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $kelas->update(['jurusan' => 'Desain Komunikasi Visual']);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('kelas.0.nama', 'XII DKV 1')
                ->where('kelas.0.tingkat', 12)
                ->where('kelas.0.jurusan', 'Desain Komunikasi Visual')
        );
    }

    // Keputusan pemilik produk 13 November 2026: jurusan dan agama diisi per
    // siswa. Jurusan yang dikosongkan mengikuti jurusan kelasnya.
    public function test_jurusan_dan_agama_siswa_lewat_formulir(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $kelas->update(['jurusan' => 'DKV']);

        $this->actingAs($admin)->post('/operator/siswa', [
            'nama' => 'Siti', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'jurusan' => '', 'agama' => 'Kristen',
        ])->assertSessionHas('berhasil');

        $siti = Pengguna::where('nomor_induk', '0051234567')->sole();
        $this->assertSame(['DKV', 'Kristen'], [$siti->jurusan, $siti->agama]);

        $this->actingAs($admin)->put('/operator/siswa/'.$siti->id, [
            'nama' => 'Siti', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'jurusan' => 'TLM', 'agama' => 'Lain',
        ])->assertSessionHasErrors('agama');

        $this->actingAs($admin)->put('/operator/siswa/'.$siti->id, [
            'nama' => 'Siti', 'nomor_induk' => '0051234567', 'kelas_id' => $kelas->id, 'jurusan' => 'TLM', 'agama' => null,
        ])->assertSessionHas('berhasil');

        $siti->refresh();
        $this->assertSame(['TLM', null], [$siti->jurusan, $siti->agama]);

        $this->actingAs($admin)->get('/operator/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('siswa.0.jurusan', 'TLM')
                ->where('siswa.0.agama', null)
                ->where('kelas.0.jurusan_siswa', ['TLM'])
                ->where('pilihanJurusan', ['DKV', 'TLM'])
                ->has('pilihanAgama', 6)
        );
    }

    // Cetak semua kartu sekaligus, keputusan pemilik produk 22 November 2026.
    // Satu lembar per kelas, hanya kelas tahun ajaran aktif sekolah sendiri.
    public function test_cetak_semua_kartu_berisi_semua_kelas_aktif_sekolah_sendiri(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $kedua = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => 'XII DKV 2', 'tingkat' => 12,
        ]);
        Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => 'XII Kosong', 'tingkat' => 12,
        ]);
        $tahunLalu = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false,
        ]);
        $lalu = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $tahunLalu->id, 'nama' => 'XI DKV 1', 'tingkat' => 11,
        ]);

        foreach ([[$kelas, 'Siti Rahma', '0051234567'], [$kedua, 'Dewi Lestari', '0051234568'], [$lalu, 'Lulus Lama', '0051234569']] as [$tujuan, $nama, $nisn]) {
            $this->actingAs($admin)->post('/operator/siswa', ['nama' => $nama, 'nomor_induk' => $nisn, 'kelas_id' => $kelas->id]);
            $siswa = Pengguna::where('nomor_induk', $nisn)->sole();
            $siswa->kelas()->sync([$tujuan->id]);
        }

        $lain = Pengguna::create([
            'sekolah_id' => Sekolah::create(['nama' => 'SMK Lain', 'aktif' => true])->id,
            'peran' => Peran::Operator,
            'nama' => 'Operator Lain',
            'identitas' => 'adminlain',
            'kata_sandi' => 'rahasia123',
        ]);

        $halaman = $this->actingAs($admin)->get('/operator/kartu/semua')->assertOk()
            ->assertSee('Siti Rahma')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Lulus Lama')
            ->assertSee('2 kelas, 2 kartu');

        $this->assertSame(2, substr_count($halaman->getContent(), 'class="lembar"'));

        // Operator sekolah lain yang belum punya siswa tidak melihat apa pun.
        $this->actingAs($lain)->get('/operator/kartu/semua')->assertNotFound();
    }

    // Kelas urut jenjang dulu, keputusan pemilik produk 30 November 2026.
    // Database laptop mengurutkan huruf mentah, jadi tanpa urut jenjang 10 A
    // tercetak sebelum 9 A. Di server yang salah justru X, XI, dan XII.
    public function test_cetak_semua_kartu_urut_jenjang_dulu(): void
    {
        [$admin, $kelas] = $this->dataAwal();

        foreach ([['10 A', 10, 'Siswa Sepuluh'], ['9 A', 9, 'Siswa Sembilan'], ['XII DKV 1', null, 'Siti Rahma']] as $urut => [$nama, $tingkat, $siswa]) {
            $tujuan = $tingkat ? Kelas::create([
                'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => $nama, 'tingkat' => $tingkat,
            ]) : $kelas;

            $tujuan->siswa()->attach(Pengguna::create([
                'sekolah_id' => $admin->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $siswa,
                'identitas' => 'urut'.$urut,
                'kata_sandi' => 'rahasia123',
            ])->id);
        }

        $this->actingAs($admin)->get('/operator/kartu/semua')->assertOk()
            ->assertSeeInOrder(['Siswa Sembilan', 'Siswa Sepuluh', 'Siti Rahma']);
    }

    // Tab jenjang di Cetak semua kartu, keputusan pemilik produk 1 Desember
    // 2026. Pilihan judul ujian tetap terbawa saat berganti jenjang.
    public function test_cetak_semua_kartu_bisa_per_jenjang(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $sepuluh = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => 'X TKJ 1', 'tingkat' => 10,
        ]);

        foreach ([[$kelas, 'Siti Rahma'], [$sepuluh, 'Andi Saputra']] as $urut => [$tujuan, $nama]) {
            $tujuan->siswa()->attach(Pengguna::create([
                'sekolah_id' => $admin->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $nama,
                'identitas' => 'jenjang'.$urut,
                'kata_sandi' => 'rahasia123',
            ])->id);
        }

        $semua = $this->actingAs($admin)->get('/operator/kartu/semua?ujian=UAS')->assertOk()
            ->assertSee('Siti Rahma')
            ->assertSee('Andi Saputra');
        $this->assertSame(['Semua', 'Kelas X', 'Kelas XII'], array_column($semua->viewData('tabJenjang'), 'label'));
        $this->assertSame([2, 1, 1], array_column($semua->viewData('tabJenjang'), 'kartu'));
        $this->assertStringContainsString('ujian=UAS', $semua->viewData('tabJenjang')[1]['alamat']);

        $this->get('/operator/kartu/semua?ujian=UAS&jenjang=10')->assertOk()
            ->assertViewHas('judulHalaman', 'X TKJ 1')
            ->assertSee('Andi Saputra')
            ->assertDontSee('Siti Rahma');

        // Jenjang yang tidak ada dianggap Semua.
        $this->get('/operator/kartu/semua?jenjang=9')->assertOk()->assertSee('Siti Rahma')->assertSee('Andi Saputra');
        $this->get('/operator/kartu/semua?jenjang[]=10')->assertOk()->assertSee('Siti Rahma');

        // Satu kelas tidak punya tab.
        $this->get('/operator/kartu/'.$kelas->id)->assertOk()->assertViewHas('tabJenjang', []);
    }

    // Kartu siswa yang dicentang di menu Siswa, keputusan pemilik produk 1
    // Desember 2026. Per kelas, jadi nomor siswa kelas lain tidak tercetak.
    public function test_kartu_hanya_untuk_siswa_yang_dicentang(): void
    {
        [$admin, $kelas] = $this->dataAwal();
        $lain = Kelas::create([
            'sekolah_id' => $admin->sekolah_id, 'tahun_ajaran_id' => $kelas->tahun_ajaran_id, 'nama' => 'X TKJ 1', 'tingkat' => 10,
        ]);
        [$siti, , $andi] = collect([[$kelas, 'Siti Rahma'], [$kelas, 'Budi Santoso'], [$lain, 'Andi Saputra']])
            ->map(function (array $isi, int $urut) use ($admin) {
                $siswa = Pengguna::create([
                    'sekolah_id' => $admin->sekolah_id,
                    'peran' => Peran::Siswa,
                    'nama' => $isi[1],
                    'identitas' => 'pilih'.$urut,
                    'kata_sandi' => 'rahasia123',
                ]);
                $isi[0]->siswa()->attach($siswa->id);

                return $siswa;
            });

        $this->actingAs($admin)->get("/operator/kartu/{$kelas->id}?siswa={$siti->id}")
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertDontSee('Budi Santoso')
            ->assertSee('1 kartu.')
            ->assertSee("siswa={$siti->id}", false);

        $this->get("/operator/kartu/{$kelas->id}?siswa={$siti->id},{$andi->id}")
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertDontSee('Andi Saputra');

        $this->get("/operator/kartu/{$kelas->id}?siswa={$andi->id}")->assertNotFound();
        $this->get("/operator/kartu/{$kelas->id}?siswa=abc")->assertNotFound();
        $this->get("/operator/kartu/{$kelas->id}?siswa[]={$siti->id}")->assertOk()->assertSee('Budi Santoso');
        $this->get("/operator/kartu/{$kelas->id}")->assertOk()->assertSee('Siti Rahma')->assertSee('Budi Santoso');
    }

    private function dataAwal(): array
    {
        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $tahun = TahunAjaran::create([
            'sekolah_id' => $admin->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);

        $kelas = Kelas::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
        ]);

        return [$admin, $kelas];
    }
}
