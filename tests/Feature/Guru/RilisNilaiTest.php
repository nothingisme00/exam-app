<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Rilis nilai menunggu ujiannya selesai, termasuk ruang susulan, sama dengan
// cetak daftar nilai. Dikerjakan 25 November 2026. Dulu paket tanpa esai bisa
// dirilis selagi ruang susulan belum mulai.
class RilisNilaiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        // Siti sudah mengumpulkan dan ruangnya sudah ditutup.
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 80])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();
    }

    private function susulan(string $ruang, string $status): PesertaUjian
    {
        $budi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Budi Santoso',
            'identitas' => 'budi1',
            'kata_sandi' => 'rahasia123',
        ]);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS · Ruang Susulan',
            'ruangan' => 'Ruang Susulan',
            'jadwal_mulai' => now()->subHour(),
            'jadwal_selesai' => now()->addHour(),
            'status' => $ruang,
        ]);

        $peserta = $sesi->peserta()->create(['siswa_id' => $budi->id, 'paket_id' => $this->paket->id, 'status' => 'belum_masuk', 'hadir' => true]);
        $peserta->forceFill(['status' => $status, 'dikumpulkan_pada' => $status === 'dikumpulkan' ? now() : null, 'nilai' => $status === 'dikumpulkan' ? 70 : null])->save();

        return $peserta;
    }

    public function test_nilai_tidak_bisa_dirilis_selama_ruang_susulan_belum_selesai(): void
    {
        $this->susulan('berjalan', 'belum_masuk');

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('pesan', 'Nilai bisa dirilis sesudah ujiannya selesai, termasuk ruang susulan.');

        $this->assertFalse($this->peserta->fresh()->dirilis);
    }

    // Dulu daftar Hasil menganggap paket sudah dirilis begitu ada satu siswa
    // yang dirilis, jadi tombol Rilis hilang dan siswa susulan yang
    // mengumpulkan sesudahnya tidak pernah bisa dirilis.
    public function test_siswa_susulan_dirilis_lewat_tombol_yang_sama(): void
    {
        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('berhasil', 'Nilai 1 siswa sudah dirilis.');

        $budi = $this->susulan('ditutup', 'dikumpulkan');

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.dirilis', false)
        );

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis')
            ->assertSessionHas('berhasil', 'Nilai 1 siswa sudah dirilis.');

        $this->assertTrue($budi->fresh()->dirilis);

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.dirilis', true)
        );
    }

    // Dulu tanda berlangsung hanya dihitung untuk paket berisi esai, jadi paket
    // pilihan ganda saja memamerkan tombol Rilis yang pasti ditolak.
    public function test_paket_tanpa_esai_selama_ujian_berjalan_tidak_bisa_dirilis_di_daftar(): void
    {
        $this->sesi->forceFill(['status' => 'berjalan'])->save();

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->whereNot('paket.0.belum_selesai', null)
                ->where('paket.0.rilis', null)
        );
    }

    private function jawabBenar(int $urut): void
    {
        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $this->soalPaket[$urut]->id,
            'pilihan_ids' => [$this->pilihanBenar($this->soalPaket[$urut])],
            'skor' => 1,
            'versi_lokal' => 1,
        ]);
    }

    // Peringatan kunci salah dulu hanya ada di tab Analisis soal, sedangkan
    // tombol Rilis tidak menyebutnya sama sekali.
    public function test_paket_siap_membawa_jumlah_soal_yang_mungkin_salah_kunci(): void
    {
        // Soal ketiga tidak dijawab benar siapa pun, jadi tingkat kesukarannya
        // di bawah batas dan ditandai.
        $this->jawabBenar(0);
        $this->jawabBenar(1);

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.belum_selesai', null)
                ->where('paket.0.rilis.siswa', 1)
                ->where('paket.0.rilis.perlu_diperiksa', 1)
        );

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('rilis.siswa', 1)
                ->where('rilis.perlu_diperiksa', 1)
        );

        $this->actingAs($this->guru)->post('/guru/hasil/'.$this->paket->id.'/rilis');

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('rilis', null)
        );
    }

    // Esai tidak ikut dihitung, karena kuncinya memang tidak ada.
    public function test_layar_koreksi_menawarkan_rilis_sesudah_esai_terakhir_dinilai(): void
    {
        $esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 10,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);
        $this->paket->soal()->attach($esai->id, ['urutan' => 9, 'bobot' => 10]);
        $jawaban = Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $esai->id,
            'teks' => 'Setengah alas kali tinggi.',
            'versi_lokal' => 1,
        ]);

        foreach ([0, 1, 2] as $urut) {
            $this->jawabBenar($urut);
        }

        $alamat = '/guru/hasil/'.$this->paket->id.'/koreksi/'.$esai->id;

        $this->actingAs($this->guru)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('rilis', null)
        );

        $this->actingAs($this->guru)->post($alamat, ['jawaban_id' => $jawaban->id, 'skor' => 8]);

        $this->actingAs($this->guru)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('rilis.siswa', 1)
                ->where('rilis.perlu_diperiksa', 0)
        );
    }
}
