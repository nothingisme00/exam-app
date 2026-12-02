<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Koreksi per soal, bukan per siswa, dan nama siswa disembunyikan. Guru
// membuka satu soal lalu melihat semua jawabannya berturut turut, supaya
// standar penilaiannya tidak bergeser di tengah jalan.
class KoreksiEsaiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Soal $esai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        $this->esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 5,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $this->paket->soal()->attach($this->esai->id, ['urutan' => 9, 'bobot' => 5]);

        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        // Esai baru dinilai sesudah semua ruang ujiannya ditutup.
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $this->esai->id,
            'teks' => 'Setengah dikali alas dikali tinggi.',
            'versi_lokal' => 1,
        ]);
    }

    // Keputusan pemilik produk 11 Oktober 2026: esai dinilai sesudah ujian
    // selesai, yaitu semua ruang paket itu ditutup. Selama ujian berjalan
    // siswa masih bisa mengubah jawabannya, dan skor yang sudah diberi tetap
    // menempel di teks yang sudah berubah.
    public function test_esai_tidak_bisa_dinilai_selama_ruang_masih_berjalan(): void
    {
        $this->sesi->forceFill(['status' => 'berjalan'])->save();
        $jawaban = Jawaban::where('soal_id', $this->esai->id)->firstOrFail();
        $dasar = '/guru/hasil/'.$this->paket->id.'/koreksi';
        $menyebutRuang = fn (string $pesan) => str_contains($pesan, 'Ruang 3');

        $this->actingAs($this->guru)->get($dasar)
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan', $menyebutRuang);

        $this->actingAs($this->guru)->get($dasar.'/'.$this->esai->id)
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan', $menyebutRuang);

        $this->actingAs($this->guru)
            ->post($dasar.'/'.$this->esai->id, ['jawaban_id' => $jawaban->id, 'skor' => 4])
            ->assertSessionHas('pesan', $menyebutRuang);

        $this->assertNull($jawaban->fresh()->skor);

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.belum_selesai', $menyebutRuang)
        );
    }

    // Susulan paket yang sama ikut ditunggu. Ruang yang jamnya sudah lewat
    // tanpa pernah dibuka tidak ditunggu, karena siswanya sudah tidak bisa
    // masuk, dan tanpa itu satu ruang yang lupa dihapus mengunci penilaian.
    public function test_ruang_susulan_yang_belum_lewat_ikut_ditunggu(): void
    {
        $susulan = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Susulan UAS Matematika',
            'ruangan' => 'Ruang 5',
            'jadwal_mulai' => now()->addDays(3),
            'jadwal_selesai' => now()->addDays(3)->addHours(2),
            'status' => 'terjadwal',
        ]);

        $teman = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Budi Susulan',
            'identitas' => 'susulan1',
            'kata_sandi' => 'rahasia123',
        ]);

        $susulan->peserta()->create([
            'siswa_id' => $teman->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);

        $alamat = '/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id;

        $this->actingAs($this->guru)->get($alamat)
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan', fn (string $pesan) => str_contains($pesan, 'Ruang 5'));

        $susulan->forceFill([
            'jadwal_mulai' => now()->subDays(2),
            'jadwal_selesai' => now()->subDays(2)->addHours(2),
        ])->save();

        $this->actingAs($this->guru)->get($alamat)->assertOk();
    }

    // Siswa yang dibuka kembali boleh lanjut walaupun ruangnya sudah ditutup.
    public function test_siswa_yang_masih_mengerjakan_ikut_ditunggu(): void
    {
        $this->peserta->forceFill(['status' => 'mengerjakan', 'dikumpulkan_pada' => null])->save();

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id)
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan', 'Esai bisa dinilai sesudah semua siswa selesai mengerjakan.');
    }

    public function test_daftar_hasil_hanya_paket_mapel_yang_diampu(): void
    {
        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/Hasil')
                ->has('paket', 1)
                ->where('paket.0.nama', 'UAS Ganjil Matematika')
                ->where('paket.0.esai_belum_dikoreksi', 1)
                ->where('paket.0.jumlah_esai', 1)
                ->where('paket.0.jawaban_dibuang', false)
                ->where('paket.0.belum_selesai', null)
        );
    }

    // Pintu dari tombol Mulai koreksi di beranda dan Koreksi esai di daftar
    // Hasil. Sebelum 11 Oktober 2026 layar koreksi tidak punya pintu sama
    // sekali dan hanya bisa dibuka dengan mengetik alamatnya.
    public function test_pintu_koreksi_membuka_esai_yang_masih_menunggu(): void
    {
        $sudah = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Sebutkan rumus keliling persegi.',
            'bobot' => 5,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $this->paket->soal()->attach($sudah->id, ['urutan' => 8, 'bobot' => 5]);

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $sudah->id,
            'teks' => 'Empat kali sisi.',
            'skor' => 5,
            'versi_lokal' => 1,
        ]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi')
            ->assertRedirect('/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id);

        // Sesudah semuanya dinilai, pintunya membuka esai pertama supaya guru
        // tetap bisa melihat lagi dan mengganti skornya.
        Jawaban::where('soal_id', $this->esai->id)->update(['skor' => 4]);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi')
            ->assertRedirect('/guru/hasil/'.$this->paket->id.'/koreksi/'.$sudah->id);
    }

    public function test_pintu_koreksi_paket_tanpa_esai_kembali_ke_hasil(): void
    {
        $this->paket->soal()->detach($this->esai->id);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi')
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan');
    }

    public function test_pintu_koreksi_ditolak_kalau_jawaban_sudah_dibuang(): void
    {
        $this->paket->forceFill(['jawaban_dibuang_pada' => now()])->save();

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi')
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan');
    }

    // Peserta yang tidak menulis apapun tetap mendapat baris esai untuk diberi
    // nol secara sadar. Dulu baris itu dibuat satu query per peserta per soal
    // esai setiap kali daftar Hasil dibuka, jadi satu angkatan 500 siswa
    // dengan 5 esai berarti 2.500 query per paket.
    public function test_baris_esai_kosong_dibuat_tanpa_query_per_peserta(): void
    {
        $query = 0;
        DB::listen(function () use (&$query) {
            $query++;
        });

        $buka = function () use (&$query): int {
            $query = 0;
            $this->actingAs($this->guru)->get('/guru/hasil')->assertOk();

            return $query;
        };

        $sendiri = $buka();

        foreach (range(1, 5) as $nomor) {
            $siswa = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => 'Peserta Kosong '.$nomor,
                'identitas' => 'kosong'.$nomor,
                'kata_sandi' => 'rahasia123',
            ]);

            $this->sesi->peserta()->create([
                'siswa_id' => $siswa->id,
                'paket_id' => $this->paket->id,
                'status' => 'dikumpulkan',
                'hadir' => true,
            ]);
        }

        $berenam = $buka();

        $this->assertLessThanOrEqual($sendiri, $berenam);
        $this->assertSame(6, Jawaban::where('soal_id', $this->esai->id)->count());

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.esai_belum_dikoreksi', 6)
        );
    }

    public function test_layar_koreksi_menyembunyikan_nama_siswa(): void
    {
        $this->actingAs($this->guru)
            ->get('/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/KoreksiEsai')
                ->has('jawaban', 1)
                ->where('jawaban.0.teks', 'Setengah dikali alas dikali tinggi.')
                ->where('jawaban.0.sebutan', 'Peserta 1')
                ->where('soal.bobot', 5)
            )
            ->assertDontSee('Siti Rahma');
    }

    public function test_guru_memberi_skor_lalu_nilai_akhir_keluar(): void
    {
        foreach ($this->soalPaket as $soal) {
            Jawaban::create([
                'peserta_id' => $this->peserta->id,
                'soal_id' => $soal->id,
                'pilihan_ids' => [$this->pilihanBenar($soal)],
                'versi_lokal' => 1,
            ]);
        }

        $jawaban = Jawaban::where('soal_id', $this->esai->id)->firstOrFail();

        $this->actingAs($this->guru)->post(
            '/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id,
            ['jawaban_id' => $jawaban->id, 'skor' => 4],
        )->assertSessionHas('berhasil');

        $this->assertSame('4.00', $jawaban->fresh()->skor);

        $this->peserta->refresh();

        $this->assertSame('7.00', $this->peserta->skor);
        $this->assertSame('87.50', $this->peserta->nilai);
    }

    public function test_skor_tidak_boleh_melebihi_bobot_soal(): void
    {
        $jawaban = Jawaban::where('soal_id', $this->esai->id)->firstOrFail();

        $this->actingAs($this->guru)->post(
            '/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id,
            ['jawaban_id' => $jawaban->id, 'skor' => 9],
        )->assertSessionHasErrors('skor');

        $this->assertNull($jawaban->fresh()->skor);
    }

    public function test_guru_mapel_lain_tidak_bisa_mengoreksi(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)
            ->get('/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id)
            ->assertNotFound();
    }

    // Siswa baru melihat nilainya kalau operator menyalakan Siswa boleh melihat
    // nilai di aturan paket, sesuai PRD 7.3.
    public function test_nilai_dirilis_lalu_siswa_bisa_melihatnya(): void
    {
        $this->paket->update(['tampilkan_nilai' => true]);
        Jawaban::where('soal_id', $this->esai->id)->update(['skor' => 5]);
        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis');

        $this->assertTrue($this->peserta->fresh()->dirilis);

        $this->actingAs($this->siswa)->get('/siswa')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('ujian.0.nilai_terlihat', true)
        );
    }

    // Konfirmasi Rilis dulu selalu menulis siswa langsung bisa melihat nilainya,
    // padahal itu hanya benar kalau operator mengizinkan.
    public function test_daftar_hasil_menyebut_apakah_siswa_boleh_melihat_nilai(): void
    {
        $this->paket->update(['tampilkan_nilai' => false]);
        Jawaban::where('soal_id', $this->esai->id)->update(['skor' => 5]);

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.rilis.tampilkan_nilai', false)
        );
    }

    public function test_nilai_tidak_bisa_dirilis_kalau_masih_ada_esai_belum_dikoreksi(): void
    {
        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('pesan');

        $this->assertFalse($this->peserta->fresh()->dirilis);
    }

    public function test_mengubah_skor_yang_sudah_dirilis_tercatat_di_jejak_audit(): void
    {
        Jawaban::where('soal_id', $this->esai->id)->update(['skor' => 5]);
        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis');

        $jawaban = Jawaban::where('soal_id', $this->esai->id)->firstOrFail();

        $this->actingAs($this->guru)->post(
            '/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id,
            ['jawaban_id' => $jawaban->id, 'skor' => 2],
        );

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'ubah_nilai',
            'obyek_tipe' => 'peserta_ujian',
            'obyek_id' => $this->peserta->id,
        ]);
    }
}
