<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Support\Pengaturan;
use App\Support\RekapNilaiExcel;
use App\Support\TampilanSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Operator mengatur tampilan sekolahnya sendiri, keputusan pemilik produk
// 30 September 2026. Aplikasi dijual ke sekolah lain, dan tiap sekolah ingin
// melihat logo, warna, dan pesannya sendiri.
class TampilanTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    // Latar transparan dengan kotak merah di tengah, seperti logo sekolah
    // yang diekspor dari aplikasi desain.
    private function pngTransparan(int $lebar, int $tinggi): UploadedFile
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);
        imagefill($gambar, 0, 0, imagecolorallocatealpha($gambar, 0, 0, 0, 127));
        imagefilledrectangle($gambar, $lebar / 4, $tinggi / 4, $lebar * 3 / 4, $tinggi * 3 / 4, imagecolorallocate($gambar, 200, 30, 30));

        ob_start();
        imagepng($gambar);

        return UploadedFile::fake()->createWithContent('lambang.png', ob_get_clean());
    }

    public function test_warna_pilihan_sekolah_sampai_ke_layar_lewat_merek(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['warna' => 'ungu']]);

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('merek.warna', 'ungu')
        );
    }

    // Ditulis server di tag html, bukan dipasang Vue sesudah halaman tampil.
    // Halaman ujian yang disimpan service worker ikut membawanya, jadi
    // warnanya tetap benar saat dimuat ulang tanpa jaringan.
    public function test_warna_sekolah_tertulis_di_tag_html_sejak_awal(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['warna' => 'ungu']]);

        $this->actingAs($operator)->get('/operator')
            ->assertSee('<html lang="id" data-warna="ungu">', false);
    }

    public function test_logo_sekolah_sampai_ke_layar_sebagai_alamat_berkas(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['logo' => 'logo/lambang.webp']]);

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where(
                'merek.logo',
                fn (string $alamat) => str_ends_with($alamat, '/storage/logo/lambang.webp'),
            )
        );
    }

    public function test_nama_aplikasi_sekolah_dipakai_untuk_judul(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['nama_aplikasi' => 'CBT SMK Uji']]);

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('merek.aplikasi', 'CBT SMK Uji')
        );
    }

    public function test_judul_tab_browser_memakai_nama_aplikasi_sekolah(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['nama_aplikasi' => 'CBT SMK Uji']]);

        $this->actingAs($operator)->get('/operator')
            ->assertSee('<title inertia>CBT SMK Uji</title>', false);
    }

    // Aplikasinya dipakai banyak sekolah, jadi sebelum operator mengisi namanya
    // yang tampil nama aplikasi dari pengelola, keputusan pemilik produk 29
    // Oktober 2026. Nama sekolah tetap di kepala bilah samping.
    public function test_tanpa_nama_aplikasi_judulnya_nama_aplikasi_pengelola(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('merek.aplikasi', 'Ujian Sekolah')
                ->where('merek.nama', 'SMK Uji')
        );
    }

    public function test_nama_aplikasi_dari_superadmin_sampai_ke_sekolah_yang_belum_mengisi(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        Pengaturan::simpan(['nama_aplikasi' => 'Ruang Ujian']);

        $this->actingAs($operator)->get('/operator')
            ->assertSee('<title inertia>Ruang Ujian</title>', false);

        $operator->sekolah->update(['tampilan' => ['nama_aplikasi' => 'CBT SMK Uji']]);

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('merek.aplikasi', 'CBT SMK Uji')
        );
    }

    public function test_operator_membuka_tampilan_beserta_nilai_tersimpan(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['sebutan_uas' => 'PAS']]);

        $this->actingAs($operator)->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Pengaturan')
                ->where('nilai.sebutan_uas', 'PAS')
                ->where('nilai.warna', 'biru')
                ->where('pilihanWarna.ungu', 'Ungu')
        );
    }

    // Kalimat bawaan dipakai sebagai placeholder. Kalau dijadikan isi awal,
    // menyimpan halaman ini membekukan kalimat bawaan sebagai kalimat sekolah,
    // dan perbaikan kalimat bawaan kelak tidak pernah sampai ke sekolah itu.
    public function test_halaman_tampilan_membawa_kalimat_bawaan_untuk_placeholder(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('bawaan.pesan_masuk')
                ->has('bawaan.pesan_selesai')
                ->where('bawaan.sebutan_uts', 'UTS')
                ->where('bawaan.nama_aplikasi', 'Ujian Sekolah')
        );
    }

    // Kodenya ditetapkan superadmin. Operator hanya perlu tahu alamatnya untuk
    // dibagikan ke siswa.
    public function test_halaman_tampilan_menunjukkan_alamat_masuk_sekolah(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['kode' => 'uji']);

        $this->actingAs($operator)->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where(
                'alamatMasuk',
                fn (string $alamat) => str_ends_with($alamat, '/uji'),
            )
        );
    }

    public function test_operator_menyimpan_tampilan_sekolahnya(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->put('/operator/tampilan', [
            'warna' => 'nila',
            'nama_aplikasi' => 'CBT SMK Uji',
            'sebutan_uts' => 'PTS',
            'sebutan_uas' => 'PAS',
            'nama_lengkap_uas' => 'Penilaian Akhir Semester',
            'sebutan_nomor_kepala' => 'NIY',
            'tata_tertib' => 'HP dalam mode senyap.',
            'pesan_guru' => 'Soal PAS dikumpulkan paling lambat 5 Desember.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $isi = TampilanSekolah::isi($operator->sekolah->fresh());

        $this->assertSame('nila', $isi['warna']);
        $this->assertSame('CBT SMK Uji', $isi['nama_aplikasi']);
        $this->assertSame('PTS', $isi['sebutan_uts']);
        $this->assertSame('PAS', $isi['sebutan_uas']);
        $this->assertSame('Penilaian Akhir Semester', $isi['nama_lengkap_uas']);
        $this->assertSame('Ujian Tengah Semester', $isi['nama_lengkap_uts']);
        $this->assertSame('NIY', $isi['sebutan_nomor_kepala']);
        $this->assertSame('HP dalam mode senyap.', $isi['tata_tertib']);
        $this->assertSame('Soal PAS dikumpulkan paling lambat 5 Desember.', $isi['pesan_guru']);
    }

    // Alamat tercetak di kop daftar hadir, diisi operator sejak 28 November
    // 2026, di kolom sekolah.alamat yang juga diisi superadmin.
    public function test_operator_menyimpan_alamat_sekolah_ke_kolomnya(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'biru', 'alamat' => 'Jl. Galang No. 1'])
            ->assertSessionHasNoErrors();

        $sekolah = $operator->sekolah->fresh();
        $this->assertSame('Jl. Galang No. 1', $sekolah->alamat);
        $this->assertArrayNotHasKey('alamat', $sekolah->tampilan);

        $this->actingAs($operator)->get('/operator/pengaturan')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('alamatSekolah', 'Jl. Galang No. 1'));

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'biru', 'alamat' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($operator->sekolah->fresh()->alamat);
    }

    // Superadmin menulis alamat yang sama di kotak dua baris. Dulu operator
    // dibatasi 100 huruf, jadi alamat panjang dari superadmin membuat Simpan
    // tampilan ditolak walaupun yang diganti hanya warna. Audit 29 November
    // 2026.
    public function test_alamat_panjang_dua_baris_tetap_bisa_disimpan(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $alamat = "Jl. Raya Galang Insan Mandiri No. 123, RT 01/RW 02, Kelurahan Sukamaju,\n"
            .'Kecamatan Cibitung, Kabupaten Bekasi, Jawa Barat 17520';
        $operator->sekolah->update(['alamat' => $alamat]);

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'ungu', 'alamat' => $alamat])
            ->assertSessionHasNoErrors();

        $this->assertSame($alamat, $operator->sekolah->fresh()->alamat);

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'ungu', 'alamat' => str_repeat('a', 256)])
            ->assertSessionHasErrors('alamat');
    }

    public function test_isian_yang_dikosongkan_kembali_ke_bawaan(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['sebutan_uas' => 'PAS', 'tata_tertib' => 'Lama.']]);

        $this->actingAs($operator)->put('/operator/tampilan', [
            'warna' => 'biru',
            'sebutan_uas' => '',
            'tata_tertib' => '',
        ])->assertSessionHasNoErrors();

        $isi = TampilanSekolah::isi($operator->sekolah->fresh());

        $this->assertSame('UAS', $isi['sebutan_uas']);
        $this->assertSame('', $isi['tata_tertib']);
    }

    public function test_nama_lengkap_ujian_dan_sebutan_nomor_kepala_dibatasi(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->put('/operator/tampilan', [
            'warna' => 'biru',
            'nama_lengkap_uts' => str_repeat('a', 41),
            'sebutan_nomor_kepala' => 'KTP',
        ])->assertSessionHasErrors(['nama_lengkap_uts', 'sebutan_nomor_kepala']);
    }

    // Hijau di layar siswa berarti tersimpan, jadi tidak pernah ditawarkan.
    public function test_warna_di_luar_daftar_ditolak(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'hijau'])
            ->assertSessionHasErrors('warna');

        $this->assertSame('biru', TampilanSekolah::isi($operator->sekolah->fresh())['warna']);
    }

    // Aturan 6 CLAUDE.md. Satu siswa yang membaca kata gagal membuat satu
    // ruangan ikut panik, walaupun yang menulisnya operator sekolah sendiri.
    public function test_kata_gagal_dan_error_ditolak_di_pesan_siswa(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        foreach (['tata_tertib', 'pesan_selesai', 'pesan_masuk'] as $kunci) {
            $this->actingAs($operator)->put('/operator/tampilan', [
                'warna' => 'biru',
                $kunci => 'Kalau masuk Gagal atau muncul error, panggil pengawas.',
            ])->assertSessionHasErrors($kunci);
        }

        $this->assertSame([], $operator->sekolah->fresh()->tampilan);
    }

    // Logo ikut terunduh oleh ratusan siswa di pagi hari ujian, jadi
    // dikecilkan. Kebanyakan logo sekolah berlatar transparan dan harus tetap
    // begitu, kalau tidak muncul kotak hitam di bilah bertinta gelap.
    public function test_logo_png_transparan_disimpan_kecil_dan_tetap_transparan(): void
    {
        Storage::fake('public');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/logo', [
            'logo' => $this->pngTransparan(600, 300),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $logo = TampilanSekolah::isi($operator->sekolah->fresh())['logo'];
        Storage::disk('public')->assertExists($logo);

        $isi = Storage::disk('public')->get($logo);
        $ukuran = getimagesizefromstring($isi);

        $this->assertSame('image/webp', $ukuran['mime']);
        $this->assertSame([256, 128], [$ukuran[0], $ukuran[1]]);

        $gambar = imagecreatefromstring($isi);
        $this->assertSame(127, (imagecolorat($gambar, 0, 0) >> 24) & 0x7F, 'Sudut logo harus tetap transparan.');
    }

    public function test_logo_yang_sisinya_melewati_batas_ditolak(): void
    {
        Storage::fake('public');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/logo', [
            'logo' => UploadedFile::fake()->image('spanduk.png', 6000, 10),
        ])->assertSessionHasErrors('logo');
    }

    // Logo pipih yang dikecilkan ke 256 piksel bisa jatuh ke tinggi nol, dan
    // GD menolak membuat gambar setinggi nol.
    public function test_logo_yang_sangat_pipih_tetap_bisa_dipasang(): void
    {
        Storage::fake('public');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/logo', [
            'logo' => $this->pngTransparan(1200, 1),
        ])->assertRedirect()->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists(TampilanSekolah::isi($operator->sekolah->fresh())['logo']);
    }

    public function test_logo_lama_terhapus_saat_diganti(): void
    {
        Storage::fake('public');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/logo', ['logo' => $this->pngTransparan(100, 100)]);
        $lama = TampilanSekolah::isi($operator->sekolah->fresh())['logo'];

        $this->actingAs($operator)->post('/operator/tampilan/logo', ['logo' => $this->pngTransparan(100, 100)]);
        $baru = TampilanSekolah::isi($operator->sekolah->fresh())['logo'];

        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
    }

    public function test_operator_menghapus_logo(): void
    {
        Storage::fake('public');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/logo', ['logo' => $this->pngTransparan(100, 100)]);
        $logo = TampilanSekolah::isi($operator->sekolah->fresh())['logo'];

        $this->actingAs($operator)->delete('/operator/tampilan/logo')->assertRedirect();

        $this->assertNull(TampilanSekolah::isi($operator->sekolah->fresh())['logo']);
        Storage::disk('public')->assertMissing($logo);
    }

    // Logo kedua tercetak di kiri kartu ujian, misalnya Tut Wuri Handayani.
    public function test_logo_kedua_dipasang_dan_dihapus_tanpa_menyentuh_logo_sekolah(): void
    {
        Storage::fake('public');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/tampilan/logo', ['logo' => $this->pngTransparan(100, 100)]);
        $this->actingAs($operator)->post('/operator/tampilan/logo-kedua', [
            'logo' => $this->pngTransparan(600, 300),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $isi = TampilanSekolah::isi($operator->sekolah->fresh());
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('public')->get($isi['logo_kedua']))['mime']);

        $this->actingAs($operator)->delete('/operator/tampilan/logo-kedua')->assertRedirect();

        $sesudah = TampilanSekolah::isi($operator->sekolah->fresh());
        $this->assertNull($sesudah['logo_kedua']);
        $this->assertSame($isi['logo'], $sesudah['logo']);
        Storage::disk('public')->assertMissing($isi['logo_kedua']);
        Storage::disk('public')->assertExists($isi['logo']);
    }

    // Logo dikirim lewat alamatnya sendiri, jadi menyimpan isian lain wajib
    // membawanya apa adanya.
    public function test_simpan_tampilan_tidak_menghapus_logo_kedua(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['tampilan' => ['logo' => 'logo/a.webp', 'logo_kedua' => 'logo/b.webp']]);

        $this->actingAs($operator)->put('/operator/tampilan', ['warna' => 'ungu'])->assertSessionHasNoErrors();

        $isi = TampilanSekolah::isi($operator->sekolah->fresh());
        $this->assertSame(['logo/a.webp', 'logo/b.webp'], [$isi['logo'], $isi['logo_kedua']]);
    }

    public function test_pesan_operator_tampil_di_beranda_guru(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $guru->sekolah->update(['tampilan' => ['pesan_guru' => 'Rapat panitia Jumat pukul 13.00.']]);

        $this->actingAs($guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pesanOperator', 'Rapat panitia Jumat pukul 13.00.')
        );
    }

    public function test_tata_tertib_sampai_ke_beranda_siswa(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0012345678');
        $siswa->sekolah->update(['tampilan' => ['tata_tertib' => 'HP dalam mode senyap.']]);

        $this->actingAs($siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tataTertib', 'HP dalam mode senyap.')
        );
    }

    public function test_pesan_sesudah_mengumpulkan_memakai_pesan_sekolah(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0012345678');
        $siswa->sekolah->update(['tampilan' => ['pesan_selesai' => 'Serahkan kartu ujian ke pengawas.']]);

        $this->actingAs($siswa)->get('/siswa/selesai')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pesanSelesai', 'Serahkan kartu ujian ke pengawas.')
        );
    }

    public function test_judul_rekap_nilai_excel_memakai_sebutan_sekolah(): void
    {
        $this->siapkanGuru();
        $this->guru->sekolah->update(['tampilan' => ['sebutan_uas' => 'PAS']]);

        $lembar = RekapNilaiExcel::buat($this->buatPaketDraf(), []);

        $this->assertStringStartsWith('PAS · Semester', $lembar->getActiveSheet()->getCell('A3')->getValue());
    }

    // Yang tersimpan di database tetap UTS dan UAS. Sebutan hanya mengganti
    // tulisannya di layar.
    public function test_sebutan_jenis_ujian_sekolah_sampai_ke_layar_guru(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $guru->sekolah->update(['tampilan' => ['sebutan_uas' => 'PAS']]);

        $this->actingAs($guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sebutan.UAS', 'PAS')
                ->where('sebutan.UTS', 'UTS')
        );
    }
}
