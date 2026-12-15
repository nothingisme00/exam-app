<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\NilaiRapor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Buku nilai guru, PRD bagian 7.11. Satu buku untuk satu mapel di satu
// kelas, diambil sendiri oleh guru dan hanya dipegang satu guru.
class BukuNilaiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        // Paket bawaan siapkanSesi adalah UAS. Siti sudah mengumpulkan.
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()->subHour(), 'nilai' => 90])->save();
    }

    private function guruLain(): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Guru,
            'nama' => 'Andi Wijaya',
            'identitas' => 'andi',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    private function ambil(?Pengguna $guru = null): BukuNilai
    {
        $this->actingAs($guru ?? $this->guru)->post('/guru/nilai', [
            'mapel_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
        ]);

        return BukuNilai::where('kelas_id', $this->kelas->id)->where('mapel_id', $this->mapel->id)->firstOrFail();
    }

    private function aturKalimat(BukuNilai $buku): void
    {
        $buku->update(['kalimat_atas' => 'Sangat baik.', 'kalimat_tengah' => 'Baik.', 'kalimat_bawah' => 'Perlu bimbingan.']);
    }

    private function ikutUjian(string $jenis, float $nilai, $kapan): void
    {
        $paket = $this->buatPaketDraf(['jenis_ujian' => $jenis, 'status' => 'terkunci', 'dikunci_pada' => now()]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $jenis.' Ruang 4',
            'ruangan' => 'Ruang 4 '.$kapan->timestamp,
            'jadwal_mulai' => $kapan->copy()->subHour(),
            'jadwal_selesai' => $kapan,
            'status' => 'ditutup',
        ]);

        $sesi->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk', 'hadir' => true])
            ->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => $kapan, 'nilai' => $nilai])->save();
    }

    private function ikutUlangan(?float $nilai, Carbon $kapan, ?Pengguna $pembuat = null): PaketUjian
    {
        $paket = $this->buatPaketDraf([
            'nama' => 'UH Aljabar',
            'jenis_ujian' => 'UH',
            'status' => 'terkunci',
            'dikunci_pada' => now(),
            'dibuat_oleh' => ($pembuat ?? $this->guru)->id,
        ]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ulangan harian · XII DKV 1',
            'ruangan' => 'XII DKV 1',
            'pengawas_id' => $this->guru->id,
            'jadwal_mulai' => $kapan,
            'jadwal_selesai' => $kapan->copy()->addHour(),
            'status' => 'ditutup',
        ]);

        $sesi->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk', 'hadir' => true])
            ->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => $kapan->copy()->addHour(), 'nilai' => $nilai])->save();

        return $paket;
    }

    private function kolomUlangan(BukuNilai $buku): int
    {
        return $buku->kolom()->whereNotNull('paket_id')->value('id');
    }

    // Keputusan pemilik produk 30 Oktober 2026: nilai ulangan harian masuk
    // buku nilai sendiri sebagai kolom harian, dinamai dari tanggalnya.
    public function test_ulangan_harian_jadi_kolom_harian_sendiri(): void
    {
        $this->ikutUlangan(60, Carbon::create(2026, 10, 14, 7, 30));
        $buku = $this->ambil();

        foreach ([1, 2] as $kunjungan) {
            $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id)
                ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                    ->has('kolom', 2)
                    ->where('kolom.0.ulangan', false)
                    ->where('kolom.1.nama', 'UH 14 Okt')
                    ->where('kolom.1.ulangan', true)
                    ->where('baris.0.ulangan.'.$this->kolomUlangan($buku).'.aplikasi', 60));
        }

        $this->assertSame(2, $buku->kolom()->count());
    }

    // Angka pengganti untuk remedial menang, angka ulangan tetap tercatat, dan
    // ulangan yang dikumpulkan sesudah UTS tidak menimpa nilai UTS.
    public function test_angka_pengganti_ulangan_menang_dan_uts_tidak_tertimpa(): void
    {
        $this->ikutUjian('UTS', 80, now()->subDays(3));
        $this->ikutUlangan(40, now()->subDay()->setTime(7, 30));
        $buku = $this->ambil();
        $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id);
        $kolom = $this->kolomUlangan($buku);

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $this->siswa->id, 'kolom' => (string) $kolom, 'nilai' => 90],
        ]])->assertSessionMissing('pesan');

        $siti = NilaiRapor::baris($buku->fresh())->first();

        $this->assertSame(90, $siti['harian'][$kolom]);
        $this->assertEquals(40, $siti['ulangan'][$kolom]['aplikasi']);
        $this->assertEquals(80, $siti['uts']['aplikasi']);
    }

    public function test_kolom_ulangan_tidak_bisa_dihapus(): void
    {
        $this->ikutUlangan(60, now()->subDay()->setTime(7, 30));
        $buku = $this->ambil();
        $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('kolom.1.bisa_dihapus', false));
        $kolom = $this->kolomUlangan($buku);

        $this->actingAs($this->guru)->delete('/guru/nilai/'.$buku->id.'/kolom/'.$kolom)->assertSessionHas('pesan');

        $this->assertDatabaseHas('kolom_nilai', ['id' => $kolom]);
    }

    // Hanya ulangan buatan pemegang buku yang masuk, keputusan pemilik produk
    // yang dikerjakan 25 November 2026. Dulu esai ulangan guru lain yang belum
    // dikoreksi menahan Kirim, padahal pemegang buku tidak bisa mengoreksinya.
    public function test_ulangan_guru_lain_tidak_masuk_dan_tidak_menahan_kirim(): void
    {
        $this->ikutUlangan(null, Carbon::create(2026, 10, 14, 7, 30), $this->guruLain());
        $buku = $this->ambil();
        $this->aturKalimat($buku);

        $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('kolom', 1));

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/kirim', ['jenis' => 'tengah'])
            ->assertSessionMissing('pesan');

        $this->assertNotNull($buku->fresh()->dikirim_tengah_pada);
    }

    // Kolom ulangan guru lain yang terlanjur masuk sebelum perbaikan tidak
    // dibuat lagi, jadi pemegang buku boleh menghapusnya, dan kalimat Kirim
    // menyebut jalan itu.
    public function test_kolom_ulangan_guru_lain_yang_terlanjur_ada_bisa_dihapus(): void
    {
        $paket = $this->ikutUlangan(null, Carbon::create(2026, 10, 14, 7, 30), $this->guruLain());
        $buku = $this->ambil();
        $this->aturKalimat($buku);
        $kolom = DB::table('kolom_nilai')->insertGetId(['buku_nilai_id' => $buku->id, 'paket_id' => $paket->id, 'nama' => 'UH 14 Okt', 'urutan' => 2]);

        $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('kolom.1.bisa_dihapus', true)
                ->where('belumBisaKirim.tengah', 'Esai UH 14 Okt milik guru lain belum dikoreksi. Hapus kolomnya lewat tombol Ubah nama.'));

        $this->actingAs($this->guru)->delete('/guru/nilai/'.$buku->id.'/kolom/'.$kolom)->assertSessionHas('berhasil');

        $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->has('kolom', 1)
                ->where('belumBisaKirim.tengah', null));
    }

    // Berbeda dengan UTS, ulangan yang masih menunggu koreksi esai akan
    // terhitung nol, jadi Kirim ditahan.
    public function test_esai_ulangan_yang_belum_dikoreksi_menahan_kirim(): void
    {
        $this->ikutUlangan(null, Carbon::create(2026, 10, 14, 7, 30));
        $buku = $this->ambil();
        $this->aturKalimat($buku);

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/kirim', ['jenis' => 'tengah'])
            ->assertSessionHas('pesan', 'Koreksi esai UH 14 Okt dulu.');

        $this->assertNull($buku->fresh()->dikirim_tengah_pada);
    }

    public function test_buku_yang_terkunci_tidak_bertambah_kolom(): void
    {
        $buku = $this->ambil();
        $buku->update(['dikirim_akhir_pada' => now()]);
        $this->ikutUlangan(70, now()->subDay()->setTime(7, 30));

        $this->actingAs($this->guru)->get('/guru/nilai/'.$buku->id)->assertOk();

        $this->assertSame(1, $buku->kolom()->count());
    }

    public function test_guru_mengambil_buku_dan_kolom_pertama_dibuat(): void
    {
        $this->actingAs($this->guru)
            ->post('/guru/nilai', ['mapel_id' => $this->mapel->id, 'kelas_id' => $this->kelas->id])
            ->assertRedirect('/guru/nilai/'.BukuNilai::first()->id);

        $buku = BukuNilai::first();

        $this->assertSame($this->guru->id, $buku->guru_id);
        $this->assertSame(['Harian 1'], $buku->kolom->pluck('nama')->all());
    }

    public function test_buku_yang_sudah_dipegang_guru_lain_ditolak(): void
    {
        $buku = $this->ambil();

        $this->actingAs($this->guruLain())
            ->post('/guru/nilai', ['mapel_id' => $this->mapel->id, 'kelas_id' => $this->kelas->id])
            ->assertSessionHas('pesan', 'Buku nilai Matematika XII DKV 1 sudah dipegang Pengguna Uji.');

        $this->assertSame($this->guru->id, $buku->fresh()->guru_id);
        $this->assertSame(1, BukuNilai::count());
    }

    // Buku yang dilepas operator bisa diambil guru yang benar, nilainya tetap.
    public function test_buku_yang_dilepas_bisa_diambil_lagi(): void
    {
        $buku = $this->ambil();
        $buku->update(['guru_id' => null]);
        $andi = $this->guruLain();

        $this->ambil($andi);

        $this->assertSame($andi->id, $buku->fresh()->guru_id);
        $this->assertSame(1, $buku->kolom()->count());
    }

    // Sejak 13 November 2026 jurusan dibaca dari siswa, karena satu kelas
    // boleh berisi beberapa jurusan.
    public function test_mapel_jurusan_hanya_untuk_kelas_yang_punya_siswa_jurusannya(): void
    {
        $dkv = Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'DG', 'nama' => 'Desain Grafis', 'jurusan' => 'DKV']);
        $this->siswa->update(['jurusan' => 'TLM']);

        $this->actingAs($this->guru)
            ->post('/guru/nilai', ['mapel_id' => $dkv->id, 'kelas_id' => $this->kelas->id])
            ->assertSessionHasErrors(['kelas_id' => 'XII DKV 1 tidak punya siswa DKV.']);

        $this->assertSame(0, BukuNilai::count());

        $this->siswa->update(['jurusan' => 'DKV']);
        $this->actingAs($this->guru)
            ->post('/guru/nilai', ['mapel_id' => $dkv->id, 'kelas_id' => $this->kelas->id])
            ->assertSessionHasNoErrors();
    }

    public function test_buku_hanya_untuk_jenjang_mapelnya(): void
    {
        $this->mapel->update(['tingkat' => [10]]);

        $this->actingAs($this->guru)
            ->post('/guru/nilai', ['mapel_id' => $this->mapel->id, 'kelas_id' => $this->kelas->id])
            ->assertSessionHasErrors(['kelas_id' => 'Matematika hanya untuk Kelas X.']);

        $this->assertSame(0, BukuNilai::count());

        $this->actingAs($this->guru)->get('/guru/nilai')->assertInertia(
            fn ($halaman) => $halaman->where('mapel.0.tingkat', [10])->where('kelas.0.tingkat', 12)
        );
    }

    // Buku Agama Kristen di kelas campuran hanya berisi siswa Kristen, dan
    // nilai siswa lain ditolak diam diam seperti siswa kelas lain.
    public function test_buku_mapel_agama_hanya_berisi_siswa_agamanya(): void
    {
        $this->siswa->update(['agama' => 'Kristen']);
        $ahmad = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id, 'peran' => Peran::Siswa, 'nama' => 'Ahmad Fauzi',
            'identitas' => 'ahmd23456', 'kata_sandi' => 'rahasia123', 'agama' => 'Islam',
        ]);
        $this->kelas->siswa()->attach($ahmad->id);
        $this->mapel->update(['agama' => 'Kristen']);

        $buku = $this->ambil();

        $this->assertSame([$this->siswa->id], NilaiRapor::baris($buku)->pluck('siswa_id')->all());

        $kolom = (string) $buku->kolom->first()->id;
        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $ahmad->id, 'kolom' => $kolom, 'nilai' => 80],
            ['siswa_id' => $this->siswa->id, 'kolom' => $kolom, 'nilai' => 70],
        ]])->assertRedirect();

        $this->assertSame([$this->siswa->id], DB::table('nilai_harian')->pluck('siswa_id')->all());
    }

    // Nilai dari aplikasi ujian, siapapun pembuat paketnya. Siswa yang ikut
    // susulan memakai pengumpulan terakhirnya.
    public function test_uts_dan_uas_terisi_dari_ujian(): void
    {
        $this->ikutUjian('UTS', 60, now()->subDays(3));
        $this->ikutUjian('UTS', 85, now()->subDays(2));

        $siti = NilaiRapor::baris($this->ambil())->first();

        $this->assertEquals(85, $siti['uts']['aplikasi']);
        $this->assertEquals(90, $siti['uas']['aplikasi']);
        $this->assertFalse($siti['uas']['menunggu']);
    }

    public function test_nilai_yang_masih_menunggu_koreksi_esai_kosong(): void
    {
        $this->peserta->forceFill(['nilai' => null])->save();

        $siti = NilaiRapor::baris($this->ambil())->first();

        $this->assertNull($siti['uas']['aplikasi']);
        $this->assertTrue($siti['uas']['menunggu']);
    }

    public function test_isi_nilai_harian_dan_angka_pengganti(): void
    {
        $buku = $this->ambil();
        $kolom = (string) $buku->kolom->first()->id;

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $this->siswa->id, 'kolom' => $kolom, 'nilai' => 80],
            ['siswa_id' => $this->siswa->id, 'kolom' => 'uts', 'nilai' => 75],
        ]])->assertRedirect();

        $this->assertDatabaseHas('nilai_harian', ['kolom_id' => $kolom, 'siswa_id' => $this->siswa->id, 'nilai' => 80]);
        $this->assertDatabaseHas('nilai_buku', ['buku_nilai_id' => $buku->id, 'siswa_id' => $this->siswa->id, 'uts_ganti' => 75]);

        // Mengosongkan isian menghapusnya. Angka pengganti tidak ikut hilang.
        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $this->siswa->id, 'kolom' => $kolom, 'nilai' => null],
        ]]);

        $this->assertDatabaseMissing('nilai_harian', ['kolom_id' => $kolom]);
        $this->assertDatabaseHas('nilai_buku', ['buku_nilai_id' => $buku->id, 'uts_ganti' => 75]);
    }

    // Dilewati, bukan ditolak, karena antrean di HP bisa basi dan kiriman yang
    // ditolak dikirim ulang selamanya. Yang dijaga: tidak ada yang tertulis.
    public function test_siswa_kelas_lain_dan_kolom_terhapus_dilewati(): void
    {
        $buku = $this->ambil();
        $lain = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => 'XII TKJ 1', 'tingkat' => 12,
        ]);
        $budi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id, 'peran' => Peran::Siswa, 'nama' => 'Budi', 'identitas' => 'budisiswa', 'kata_sandi' => 'rahasia123',
        ]);
        $lain->siswa()->attach($budi->id);

        // Kolom milik buku lain, sama akibatnya dengan kolom yang sudah dihapus.
        $kolomLain = BukuNilai::create([
            'sekolah_id' => $this->guru->sekolah_id, 'kelas_id' => $lain->id, 'mapel_id' => $this->mapel->id, 'guru_id' => $this->guru->id,
        ])->kolom()->create(['nama' => 'Harian 1', 'urutan' => 1]);

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $budi->id, 'kolom' => 'uts', 'nilai' => 75],
            ['siswa_id' => $this->siswa->id, 'kolom' => (string) $kolomLain->id, 'nilai' => 90],
            ['siswa_id' => $this->siswa->id, 'kolom' => 'uas', 'nilai' => 88],
        ]])->assertRedirect()->assertSessionMissing('pesan');

        $this->assertSame(0, DB::table('nilai_harian')->count());
        $this->assertSame(1, DB::table('nilai_buku')->count());
        $this->assertDatabaseHas('nilai_buku', ['siswa_id' => $this->siswa->id, 'uas_ganti' => 88]);
    }

    public function test_kolom_baru_ditambah_di_ujung(): void
    {
        $buku = $this->ambil();

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/kolom', ['nama' => 'Tugas 1'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(['Harian 1', 'Tugas 1'], $buku->kolom()->pluck('nama')->all());
        $this->assertSame(2, $buku->kolom()->where('nama', 'Tugas 1')->value('urutan'));
    }

    public function test_bobot_harus_berjumlah_seratus(): void
    {
        $buku = $this->ambil();

        $this->actingAs($this->guru)->put('/guru/nilai/'.$buku->id.'/aturan', [
            'bobot_harian' => 50, 'bobot_uts' => 30, 'bobot_uas' => 30, 'batas_atas' => 85, 'batas_bawah' => 70,
        ])->assertSessionHasErrors('bobot_harian');

        $this->assertSame(40, $buku->fresh()->bobot_harian);
    }

    public function test_kirim_ditolak_sebelum_kalimat_capaian_ditulis(): void
    {
        $buku = $this->ambil();

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/kirim', ['jenis' => 'akhir'])
            ->assertSessionHas('pesan', 'Tulis ketiga kalimat capaian dulu.');

        $this->assertNull($buku->fresh()->dikirim_akhir_pada);
    }

    // Kirim tengah semester membekukan salinan, dan buku tetap bisa diisi
    // karena nilai harian berjalan terus. Kirim akhir semester mengunci.
    public function test_kirim_membekukan_lalu_kirim_akhir_mengunci(): void
    {
        $buku = $this->ambil();
        $this->aturKalimat($buku);
        $this->ikutUjian('UTS', 80, now()->subDay());
        $kolom = (string) $buku->kolom->first()->id;

        $isi = fn (int $nilai) => $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $this->siswa->id, 'kolom' => $kolom, 'nilai' => $nilai],
        ]]);

        $isi(70);
        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/kirim', ['jenis' => 'tengah'])->assertSessionHas('berhasil');

        // Harian 70 dan UTS 80 dengan bobot 40 dan 30: 74.
        $this->assertDatabaseHas('nilai_rapor', ['buku_nilai_id' => $buku->id, 'jenis' => 'tengah', 'nilai' => 74, 'deskripsi' => 'Baik.']);

        $isi(100)->assertSessionMissing('pesan');
        $this->assertDatabaseHas('nilai_rapor', ['jenis' => 'tengah', 'nilai' => 74]);

        $this->actingAs($this->guru)->post('/guru/nilai/'.$buku->id.'/kirim', ['jenis' => 'akhir'])->assertSessionHas('berhasil');

        // Harian 100, UTS 80, UAS 90: 91.
        $this->assertDatabaseHas('nilai_rapor', ['jenis' => 'akhir', 'nilai' => 91, 'deskripsi' => 'Sangat baik.']);
        $this->assertTrue($buku->fresh()->terkunci());

        $isi(10)->assertSessionHas('pesan');
        $this->assertDatabaseHas('nilai_harian', ['kolom_id' => $kolom, 'nilai' => 100]);
    }

    public function test_guru_lain_tidak_bisa_membuka_dan_wali_kelas_hanya_membaca(): void
    {
        $buku = $this->ambil();
        $andi = $this->guruLain();

        $this->actingAs($andi)->get('/guru/nilai/'.$buku->id)->assertNotFound();
        $this->actingAs($andi)->post('/guru/nilai/'.$buku->id.'/isi', ['perubahan' => [
            ['siswa_id' => $this->siswa->id, 'kolom' => 'uts', 'nilai' => 75],
        ]])->assertNotFound();

        $this->kelas->update(['wali_kelas_id' => $andi->id]);

        $this->actingAs($andi)->get('/guru/nilai/'.$buku->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/BukuNilai')
                ->where('pemegang', false)
                ->where('bolehUbah', false));
    }

    public function test_menu_nilai_menampilkan_rapor_untuk_wali_kelas(): void
    {
        $this->ambil();
        $this->kelas->update(['wali_kelas_id' => $this->guru->id]);

        $this->actingAs($this->guru)->get('/guru/nilai')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/Nilai')
                ->has('buku', 1)
                ->where('wali.0.nama', 'XII DKV 1')
                ->where('wali.0.jumlah', 1)
                ->where('wali.0.terkirim', 0));
    }
}
