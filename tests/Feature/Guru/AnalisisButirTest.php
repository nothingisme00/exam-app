<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Support\PenilaiOtomatis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Angka mentah saja tidak berguna karena guru bukan ahli statistik. Setiap
// ukuran harus datang bersama label dan saran tindakannya, dan yang paling
// bermasalah naik ke atas.
class AnalisisButirTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->peserta->delete();
    }

    public function test_tingkat_kesukaran_dihitung_dari_jumlah_benar(): void
    {
        $this->isiPeserta(10, fn (int $nomor) => [0 => $nomor < 8]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) {
                $butir = collect($halaman->toArray()['props']['butir']);
                $satu = $butir->firstWhere('soal_id', $this->soalPaket[0]->id);

                $this->assertEquals(0.8, $satu['kesukaran']);
                $this->assertSame('Mudah', $satu['label_kesukaran']);
            }
        );
    }

    public function test_daya_beda_disembunyikan_kalau_peserta_kurang_dari_tiga_puluh(): void
    {
        $this->isiPeserta(10, fn (int $nomor) => [0 => $nomor < 5]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('pesertaCukup', false)
                ->where('butir.0.daya_beda', null)
        );
    }

    public function test_daya_beda_negatif_ditandai_sebagai_lampu_merah(): void
    {
        $this->isiPeserta(40, fn (int $nomor) => [
            0 => $nomor >= 30,
            1 => $nomor < 30,
            2 => $nomor < 30,
        ]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) {
                $isi = $halaman->toArray()['props'];

                $this->assertTrue($isi['pesertaCukup']);
                $this->assertSame($this->soalPaket[0]->id, $isi['butir'][0]['soal_id']);
                $this->assertLessThan(0, $isi['butir'][0]['daya_beda']);
                $this->assertTrue($isi['butir'][0]['perlu_diperiksa']);
                $this->assertSame(1, $isi['jumlahPerluDiperiksa']);
            }
        );
    }

    public function test_sebaran_pilihan_menandai_pengecoh_yang_tidak_berfungsi(): void
    {
        $this->isiPeserta(10, fn (int $nomor) => [0 => true]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) {
                $butir = collect($halaman->toArray()['props']['butir'])
                    ->firstWhere('soal_id', $this->soalPaket[0]->id);

                $kunci = collect($butir['sebaran'])->firstWhere('benar', true);
                $pengecoh = collect($butir['sebaran'])->firstWhere('benar', false);

                $this->assertEquals(100, $kunci['persen']);
                $this->assertEquals(0, $pengecoh['persen']);
                $this->assertTrue($pengecoh['tidak_berfungsi']);
            }
        );
    }

    public function test_rekap_nilai_memuat_nama_dan_penanda_buka_kembali(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => true, 1 => true, 2 => true]);

        $ditandai = $this->paket->peserta()->first();
        $ditandai->forceFill(['jumlah_buka_kembali' => 1])->save();

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) use ($ditandai) {
                $isi = $halaman->toArray()['props'];
                $baris = collect($isi['rekap'])->firstWhere('id', $ditandai->id);

                $this->assertCount(2, $isi['rekap']);
                $this->assertEquals(100, $baris['nilai']);
                $this->assertSame(3, $baris['jumlah_benar']);
                $this->assertTrue($baris['pernah_dibuka_kembali']);
                $this->assertEquals(100, $isi['ringkasan']['rata_rata']);
            }
        );
    }

    // Siswa susulan punya dua kepesertaan di paket yang sama: tidak datang di
    // ruang pertama, lalu mengerjakan di ruang susulan. Namanya cukup sekali,
    // laporan pemilik produk 8 Desember 2026.
    public function test_siswa_susulan_ditulis_sekali_dengan_nilai_susulannya(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => true, 1 => true, 2 => true]);

        $susulan = $this->paket->peserta()->first();
        $ruangPertama = $this->sesi->replicate()->fill(['ruangan' => 'Ruang Lama', 'status' => 'ditutup']);
        $ruangPertama->save();
        $ruangPertama->peserta()->create([
            'siswa_id' => $susulan->siswa_id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) use ($susulan) {
                $rekap = collect($halaman->toArray()['props']['rekap']);

                $this->assertCount(2, $rekap);
                $this->assertSame($susulan->id, $rekap->firstWhere('nama', $susulan->siswa->nama)['id']);
                $this->assertEquals(100, $rekap->firstWhere('id', $susulan->id)['nilai']);
            }
        );

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.jumlah_peserta', 2)
        );
    }

    // Rekap per kelas, keputusan pemilik produk 4 Desember 2026. Absen dari
    // buku absen kelas, bukan urutan nama.
    public function test_rekap_membawa_kelas_jenjang_dan_absen(): void
    {
        $this->isiPeserta(3, fn (int $nomor) => [0 => true]);

        $siswa = $this->paket->peserta()->with('siswa')->get()->pluck('siswa')->sortBy('nama')->values();
        $this->kelas->siswa()->attach($siswa[0]->id, ['nomor_absen' => 3]);
        $this->kelas->siswa()->attach($siswa[1]->id, ['nomor_absen' => 2]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) use ($siswa) {
                $rekap = collect($halaman->toArray()['props']['rekap'])->keyBy('nama');
                $pertama = $rekap[$siswa[0]->nama];

                $this->assertSame($this->kelas->id, $pertama['kelas_id']);
                $this->assertSame($this->kelas->tingkat, $pertama['tingkat']);
                $this->assertSame(PaketUjian::namaTingkat($this->kelas->tingkat), $pertama['jenjang']);
                $this->assertSame(3, $pertama['absen']);
                $this->assertSame(2, $rekap[$siswa[1]->nama]['absen']);

                $tanpaKelas = $rekap[$siswa[2]->nama];
                $this->assertNull($tanpaKelas['kelas_id']);
                $this->assertNull($tanpaKelas['tingkat']);
                $this->assertNull($tanpaKelas['jenjang']);
                $this->assertNull($tanpaKelas['absen']);
            }
        );
    }

    // Keputusan pemilik produk 11 Oktober 2026: guru tidak perlu melihat rekap
    // per bab.
    // Rekap nilai yang lebih modern, permintaan pemilik produk 4 Desember
    // 2026: judul pendek dari nama usulan, label jenis ujian di atasnya, dan
    // jumlah soal untuk kolom Salah yang sama dengan cetak daftar nilai.
    public function test_rekap_membawa_label_judul_dan_jumlah_soal(): void
    {
        $this->paket->forceFill(['nama' => 'UAS - Matematika - Kelas XII', 'jumlah_soal_dikerjakan' => 2])->save();
        $this->isiPeserta(1, fn () => [0 => true]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.label', 'Ujian Akhir Semester · Kelas XII')
                ->where('paket.judul', 'Matematika')
                ->where('paket.jumlah_soal', 2)
        );
    }

    // Kolom Benar dan Salah per tipe soal, permintaan pemilik produk 13
    // Desember 2026. Esai dicatat jumlah skornya.
    public function test_rekap_memilah_benar_per_tipe_soal(): void
    {
        $this->soalPaket[1]->forceFill(['jenis' => 'kategori'])->save();
        $this->soalPaket[2]->forceFill(['jenis' => 'esai'])->save();
        $this->paket->soal()->updateExistingPivot($this->soalPaket[2]->id, ['bobot' => 10]);
        $this->isiPeserta(1, fn () => [0 => true, 1 => false]);

        $peserta = $this->paket->peserta()->first();
        Jawaban::where('peserta_id', $peserta->id)->where('soal_id', $this->soalPaket[2]->id)->update(['skor' => 7]);
        PenilaiOtomatis::hitung($peserta->fresh());

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) {
                $isi = $halaman->toArray()['props'];

                $this->assertEquals([
                    ['jenis' => 'pg', 'nama' => 'PG', 'soal' => 1, 'sebagian' => false],
                    ['jenis' => 'kategori', 'nama' => 'PG kategori', 'soal' => 1, 'sebagian' => false],
                    ['jenis' => 'esai', 'nama' => 'Esai', 'maks' => 10],
                ], $isi['kolomJenis']);
                $this->assertEquals(['pg' => 1, 'kategori' => 0, 'esai' => 7], $isi['rekap'][0]['per_jenis']);
                $this->assertSame(1, $isi['rekap'][0]['jumlah_benar']);
            }
        );
    }

    // PG kompleks yang bernilai sebagian tidak terbaca salah, permintaan
    // pemilik produk 13 Desember 2026.
    public function test_pg_kompleks_sebagian_dihitung_terpisah(): void
    {
        $this->soalPaket[1]->forceFill(['jenis' => 'pgk'])->save();
        $this->isiPeserta(1, fn () => [0 => true, 1 => false]);

        $peserta = $this->paket->peserta()->first();
        Jawaban::where('peserta_id', $peserta->id)->where('soal_id', $this->soalPaket[1]->id)->update(['skor' => 0.5]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) {
                $isi = $halaman->toArray()['props'];
                $butir = collect($isi['butir'])->firstWhere('soal_id', $this->soalPaket[1]->id);

                $this->assertTrue(collect($isi['kolomJenis'])->firstWhere('jenis', 'pgk')['sebagian']);
                $this->assertSame(1, $isi['rekap'][0]['sebagian']);
                $this->assertSame(0, $isi['rekap'][0]['per_jenis']['pgk']);
                $this->assertSame(1, $butir['jumlah_sebagian']);
                $this->assertSame(0, $butir['jumlah_benar']);
            }
        );
    }

    public function test_paket_satu_tipe_tanpa_kolom_per_tipe(): void
    {
        $this->isiPeserta(1, fn () => [0 => true]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('kolomJenis', [])
        );
    }

    public function test_rekap_per_bab_tidak_dikirim_lagi(): void
    {
        $this->isiPeserta(4, fn (int $nomor) => [0 => true]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Guru/RekapNilai')->missing('perBab')
        );
    }

    // Butir diurutkan dari yang paling bermasalah, jadi urutan di layar bukan
    // nomor soal. Tiap butir membawa nomor soalnya sendiri, sama dengan nomor
    // di lembar jawaban siswa.
    public function test_tiap_butir_membawa_nomor_soalnya(): void
    {
        $this->isiPeserta(10, fn (int $nomor) => [0 => true, 1 => true, 2 => false]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            function (AssertableInertia $halaman) {
                $butir = collect($halaman->toArray()['props']['butir']);

                $this->assertSame($this->soalPaket[2]->id, $butir[0]['soal_id'], 'Yang paling bermasalah tetap di atas.');

                foreach ($this->soalPaket as $urut => $soal) {
                    $this->assertSame($urut + 1, $butir->firstWhere('soal_id', $soal->id)['nomor']);
                }
            }
        );
    }

    public function test_memperbaiki_kunci_menghitung_ulang_nilai_semua_siswa(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => false, 1 => true, 2 => true]);

        $soal = $this->soalPaket[0];
        $pilihanBaru = $soal->pilihan()->where('benar', false)->value('id');

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$pilihanBaru],
        ])->assertSessionHas('berhasil');

        $this->assertTrue($soal->pilihan()->whereKey($pilihanBaru)->value('benar'));
        $this->assertSame('100.00', $this->paket->peserta()->first()->fresh()->nilai);

        $this->assertDatabaseHas('log_audit', ['aksi' => 'ubah_nilai', 'obyek_tipe' => 'paket_ujian']);
    }

    // Sesudah jawaban dibuang, menghitung ulang membaca jawaban kosong dan
    // menghapus nilai semua siswa. Audit 12 Oktober 2026.
    public function test_perbaiki_kunci_ditolak_sesudah_jawaban_dibuang(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => true, 1 => true, 2 => true]);
        $this->paket->forceFill(['jawaban_dibuang_pada' => now()])->save();
        Jawaban::whereIn('peserta_id', $this->paket->peserta()->select('id'))->delete();

        $soal = $this->soalPaket[0];

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$this->pilihanSalah($soal)],
        ])->assertSessionHas('pesan');

        $this->assertSame('100.00', $this->paket->peserta()->first()->fresh()->nilai);
        $this->assertSame($this->pilihanBenar($soal), $soal->pilihan()->where('benar', true)->value('id'));
    }

    // Paket diajukan sedang diperiksa operator, termasuk kuncinya. Mengubah
    // kunci di sana membuat operator mengunci kunci yang tidak pernah dia
    // lihat. Audit November 2026.
    public function test_perbaiki_kunci_ditolak_untuk_paket_diajukan(): void
    {
        $this->paket->forceFill(['status' => 'diajukan'])->save();
        $soal = $this->soalPaket[0];

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$this->pilihanSalah($soal)],
        ])->assertSessionHas('pesan');

        $this->assertSame($this->pilihanBenar($soal), $soal->pilihan()->where('benar', true)->value('id'));
    }

    // Keputusan pemilik produk 12 Oktober 2026: pilihan ganda biasa tetap satu
    // kunci, sama dengan saat menulis soal.
    public function test_perbaiki_kunci_pilihan_ganda_biasa_hanya_satu(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => true, 1 => true, 2 => true]);
        $soal = $this->soalPaket[0];
        $kunciLama = $this->pilihanBenar($soal);

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$kunciLama, $this->pilihanSalah($soal)],
        ])->assertSessionHas('pesan');

        $this->assertSame([$kunciLama], $soal->pilihan()->where('benar', true)->pluck('id')->all());
    }

    public function test_perbaiki_kunci_pg_kategori_hanya_benar_atau_salah(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => true, 1 => true, 2 => true]);
        $soal = $this->soalPaket[0];
        $soal->update(['jenis' => 'kategori']);
        $kunciLama = $this->pilihanBenar($soal);

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$kunciLama, $this->pilihanSalah($soal)],
        ])->assertSessionHas('pesan', 'Pilih Benar atau Salah saja.');

        $this->assertSame([$kunciLama], $soal->pilihan()->where('benar', true)->pluck('id')->all());
    }

    // Pilihan dari soal lain dulu membuat semua pilihan soal ini salah, jadi
    // seluruh siswa mendapat nol di soal itu.
    public function test_perbaiki_kunci_ditolak_kalau_pilihannya_bukan_milik_soal_itu(): void
    {
        $this->isiPeserta(2, fn (int $nomor) => [0 => true, 1 => true, 2 => true]);
        $soal = $this->soalPaket[0];

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', [
            'soal_id' => $soal->id,
            'pilihan_id' => [$this->pilihanSalah($this->soalPaket[1])],
        ])->assertSessionHas('pesan');

        $this->assertSame($this->pilihanBenar($soal), $soal->pilihan()->where('benar', true)->value('id'));
        $this->assertSame('100.00', $this->paket->peserta()->first()->fresh()->nilai);
    }

    private function isiPeserta(int $jumlah, callable $benarUntuk): void
    {
        for ($nomor = 0; $nomor < $jumlah; $nomor++) {
            $siswa = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => 'Siswa '.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT),
                'identitas' => '007'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT),
                'kata_sandi' => 'rahasia123',
            ]);

            $peserta = $this->sesi->peserta()->create([
                'siswa_id' => $siswa->id,
                'paket_id' => $this->paket->id,
                'status' => 'dikumpulkan',
                'dikumpulkan_pada' => now(),
                'mulai_pada' => now()->subMinutes(45),
            ]);

            $pola = $benarUntuk($nomor);

            foreach ($this->soalPaket as $urut => $soal) {
                $benar = $pola[$urut] ?? false;

                Jawaban::create([
                    'peserta_id' => $peserta->id,
                    'soal_id' => $soal->id,
                    'pilihan_ids' => [$benar ? $this->pilihanBenar($soal) : $this->pilihanSalah($soal)],
                    'versi_lokal' => 1,
                ]);
            }

            PenilaiOtomatis::hitung($peserta);
        }
    }
}
