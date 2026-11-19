<?php

namespace Tests\Feature\Siswa;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class BerandaSiswaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_siswa_melihat_ujiannya_hari_ini(): void
    {
        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Siswa/Beranda')
                ->has('ujian', 1)
                ->where('ujian.0.ruangan', 'Ruang 3')
                ->where('ujian.0.mapel', 'Matematika')
                ->where('ujian.0.bisa_mulai', true)
        );
    }

    // Pita sapaan dan kartu tiket, 10 Oktober 2026. Tanggal dan jam ditulis
    // server, karena data bahasa Indonesia di Chrome lama belum tentu ada.
    public function test_beranda_membawa_sapaan_dan_isi_kartu_tiket(): void
    {
        $mulai = $this->sesi->jadwal_mulai;

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('kelas', 'XII DKV 1')
                ->where('hariIni', now()->translatedFormat('l, j F Y'))
                ->where('ujian.0.jam', $mulai->format('H:i'))
                ->where('ujian.0.tanggal', $mulai->translatedFormat('j M'))
                ->where('ujian.0.jenis_ujian', 'UAS')
        );
    }

    // Siswa di perangkat baru harus tahu bahwa ruangannya sudah dibuka dan
    // yang dia perlukan adalah pengawas, bukan menunggu.
    public function test_ujian_yang_terbuka_di_perangkat_lain_meminta_pengawas(): void
    {
        $this->mulaiUjian();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.bisa_mulai', false)
                ->where('ujian.0.perlu_izin', true)
        );

        $this->izinkanMasukUlang();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.bisa_mulai', true)
                ->where('ujian.0.perlu_izin', false)
        );
    }

    // Ujian yang tidak sempat dimulai tidak bisa dikerjakan lagi, jadi tidak
    // ditampilkan, keputusan pemilik produk 19 November 2026. Dulu ujian
    // kemarin jadi kartu besar menunggu pengawas dan mendorong ujian hari ini
    // ke bawah, dan siswa yang datang sesudah jam selesai ditawari Mulai lalu
    // dibalas belum waktunya.
    public function test_ujian_di_ruang_yang_sudah_ditutup_tidak_ditampilkan(): void
    {
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('ujian', 0)
        );
    }

    public function test_ujian_yang_jamnya_lewat_sebelum_dimulai_tidak_ditampilkan(): void
    {
        $this->travelTo($this->sesi->jadwal_selesai->copy()->addMinute());

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('ujian', 0)
        );
    }

    // Siswa yang masih punya sisa waktu boleh melanjutkan walaupun ruangnya
    // ditutup, jadi ujiannya tetap tampil.
    public function test_yang_sedang_mengerjakan_di_ruang_tertutup_tetap_tampil(): void
    {
        $this->mulaiUjian();
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ujian', 1)
                ->where('ujian.0.status', 'mengerjakan')
        );
    }

    public function test_sesi_yang_belum_dibuka_belum_bisa_dimulai(): void
    {
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null])->save();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('ujian.0.bisa_mulai', false)
        );
    }

    public function test_yang_sudah_dikumpulkan_ditandai_selesai(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.status', 'dikumpulkan')
                ->where('ujian.0.bisa_mulai', false)
        );
    }

    public function test_siswa_lain_tidak_melihat_ujian_itu(): void
    {
        $lain = $this->buatAkun(Peran::Siswa, '0059999999');

        $this->actingAs($lain)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('ujian', 0)
        );
    }

    public function test_layar_pengerjaan_terbuka_tanpa_data_dari_server(): void
    {
        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Siswa/Ujian')
        );
    }

    // PC lab dipakai bergantian. Kedua halaman memeriksa data ujian di
    // perangkat milik siapa sebelum menampilkannya, audit 9 Oktober 2026.
    public function test_beranda_dan_layar_pengerjaan_tahu_siapa_yang_masuk(): void
    {
        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('siswaId', $this->siswa->id)
        );

        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('siswaId', $this->siswa->id)
        );
    }

    // Tanda air di layar pengerjaan, supaya foto soal yang tersebar menunjuk
    // pemotretnya. Siswa yang naik kelas punya kelas di beberapa tahun ajaran,
    // dan yang tertulis harus kelas tahun ajaran aktif.
    public function test_layar_pengerjaan_membawa_nama_dan_kelas_tahun_ini(): void
    {
        $tahunLalu = TahunAjaran::create([
            'sekolah_id' => $this->siswa->sekolah_id,
            'nama' => '2025/2026',
            'semester' => 2,
            'aktif' => false,
        ]);

        $kelasLalu = Kelas::create([
            'sekolah_id' => $this->siswa->sekolah_id,
            'tahun_ajaran_id' => $tahunLalu->id,
            'nama' => 'XI DKV 1',
            'tingkat' => 11,
        ]);

        // Kelas lama dimasukkan lebih dulu, supaya tanpa penyaring tahun
        // ajaran dialah yang terbaca.
        $this->siswa->kelas()->detach();
        $this->siswa->kelas()->attach([$kelasLalu->id, $this->kelas->id]);

        $this->actingAs($this->siswa)->get('/siswa/ujian')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('nama', 'Siti Rahma')
                ->where('kelas', 'XII DKV 1')
        );
    }

    // PRD 7.3: operator yang menentukan apakah siswa boleh melihat nilai
    // sesudah dirilis. Dulu sakelarnya tidak dibaca di mana pun, jadi nilai
    // selalu tampil begitu dirilis. Angkanya tidak dikirim sama sekali, bukan
    // sekadar disembunyikan layar.
    public function test_nilai_tidak_terkirim_kalau_operator_tidak_mengizinkan(): void
    {
        $this->paket->update(['tampilkan_nilai' => false]);
        $this->nilaiDirilis(85);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.nilai_terlihat', false)
                ->where('ujian.0.nilai', null)
                ->where('ujian.0.jumlah_benar', null)
                ->where('ujian.0.nilai_menyusul', false)
        );
    }

    public function test_nilai_terlihat_kalau_dirilis_dan_diizinkan(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        $this->nilaiDirilis(85);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ujian.0.nilai_terlihat', true)
                ->where('ujian.0.nilai', 85)
        );
    }

    // Beranda hanya berisi ujian mulai kemarin, jadi nilai yang dirilis
    // beberapa hari sesudah ujian dulu tidak pernah terlihat siswa.
    public function test_nilai_ujian_lama_muncul_di_daftar_sebelumnya(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        $this->nilaiDirilis(85);
        $this->ujianBerlaluHariLalu(5);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('ujian', 0)
                ->has('nilaiLalu', 1)
                ->where('nilaiLalu.0.mapel', 'Matematika')
                ->where('nilaiLalu.0.nilai', 85)
        );
    }

    public function test_nilai_lama_yang_belum_dirilis_atau_tidak_diizinkan_tidak_muncul(): void
    {
        $this->ujianBerlaluHariLalu(5);
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'nilai' => 85, 'dirilis' => false])->save();
        $this->paket->update(['tampilkan_nilai' => true]);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('nilaiLalu', 0)
        );

        $this->peserta->forceFill(['dirilis' => true])->save();
        $this->paket->update(['tampilkan_nilai' => false]);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('nilaiLalu', 0)
        );
    }

    // Dibatasi tahun ajaran aktif, supaya daftarnya tidak tumbuh selamanya.
    public function test_nilai_dari_tahun_ajaran_lain_tidak_muncul(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        $this->nilaiDirilis(85);
        $this->ujianBerlaluHariLalu(200);

        $lalu = TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => '2025/2026',
            'semester' => 2,
            'aktif' => false,
        ]);
        $this->sesi->update(['tahun_ajaran_id' => $lalu->id]);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('nilaiLalu', 0)
        );
    }

    private function nilaiDirilis(float $nilai): void
    {
        $this->peserta->forceFill([
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'nilai' => $nilai,
            'dirilis' => true,
        ])->save();
    }

    private function ujianBerlaluHariLalu(int $hari): void
    {
        $this->sesi->update([
            'status' => 'ditutup',
            'token' => null,
            'jadwal_mulai' => now()->subDays($hari),
            'jadwal_selesai' => now()->subDays($hari)->addHours(2),
        ]);
    }
}
