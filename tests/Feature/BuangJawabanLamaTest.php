<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\BukaKembali;
use App\Models\Jawaban;
use App\Support\BuangJawabanLama;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Jawaban mentah dibuang sebulan sesudah ujian terakhir paket itu selesai,
// keputusan pemilik produk 4 Oktober 2026. Ia tabel terberat yang tumbuh tiap
// ujian, dan sesudah tahun ajaran berjalan tidak ada lagi yang membacanya.
//
// Yang tidak boleh ikut terbuang: nilai, skor, penanda dirilis, dan
// soal_terpilih. Tiga yang pertama adalah catatan resmi sekolah, yang terakhir
// membuat ujian yang dibuka kembali mengundi soal yang sama.
class BuangJawabanLamaTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi(3);
    }

    public function test_jawaban_dibuang_sebulan_sesudah_ujian_terakhir_selesai(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $this->assertTrue(BuangJawabanLama::bolehDibuang($this->paket));
        $this->assertSame(3, BuangJawabanLama::buang($this->paket));
        $this->assertSame(0, Jawaban::count());
        $this->assertNotNull($this->paket->fresh()->jawaban_dibuang_pada);
    }

    public function test_ujian_yang_belum_sebulan_tidak_dibuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 0);

        $this->assertFalse(BuangJawabanLama::bolehDibuang($this->paket));
        $this->assertSame(3, Jawaban::count());
    }

    // Penjaga yang diminta pemilik produk. Guru yang lambat mengoreksi tidak
    // boleh kehilangan jawaban siswanya, karena itu tidak bisa dibatalkan.
    public function test_paket_yang_esainya_belum_dikoreksi_tidak_dibuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        Jawaban::where('soal_id', $esai->id)->update(['skor' => null]);

        $this->assertFalse(BuangJawabanLama::bolehDibuang($this->paket));
    }

    public function test_paket_yang_esainya_sudah_dikoreksi_boleh_dibuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        Jawaban::where('soal_id', $esai->id)->update(['skor' => 8]);

        $this->assertTrue(BuangJawabanLama::bolehDibuang($this->paket));
    }

    public function test_paket_yang_masih_ada_siswa_mengerjakan_tidak_dibuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        $this->peserta->forceFill(['status' => 'mengerjakan'])->save();

        $this->assertFalse(BuangJawabanLama::bolehDibuang($this->paket));
    }

    public function test_nilai_skor_dirilis_dan_soal_terpilih_tidak_ikut_terbuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $terpilih = array_map(fn ($soal) => $soal->id, $this->soalPaket);

        $this->peserta->forceFill([
            'skor' => 85.5,
            'nilai' => 85.5,
            'dirilis' => true,
            'soal_terpilih' => $terpilih,
        ])->save();

        BuangJawabanLama::buang($this->paket);

        $peserta = $this->peserta->fresh();

        $this->assertSame('85.50', $peserta->skor);
        $this->assertSame('85.50', $peserta->nilai);
        $this->assertTrue($peserta->dirilis);
        $this->assertSame($terpilih, $peserta->soal_terpilih, 'Tanpa ini ujian yang dibuka kembali mengundi soal berbeda.');
    }

    // Isinya salinan jawaban yang sama, jadi tidak ada gunanya menyimpannya
    // sesudah aslinya terbuang. Kolomnya NOT NULL, jadi dikosongkan jadi larik
    // kosong, bukan NULL.
    public function test_salinan_beku_buka_kembali_ikut_dikosongkan(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        BukaKembali::create([
            'peserta_id' => $this->peserta->id,
            'oleh_id' => $this->guru->id,
            'alasan' => 'listrik_mati',
            'tambahan_menit' => 15,
            'jawaban_beku' => [['soal_id' => $this->soalPaket[0]->id, 'teks' => 'Jawaban lama siswa']],
        ]);

        BuangJawabanLama::buang($this->paket);

        $this->assertSame([], BukaKembali::firstOrFail()->jawaban_beku);
    }

    public function test_paket_yang_sudah_dibuang_tidak_dibuang_dua_kali(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        BuangJawabanLama::buang($this->paket);

        $this->assertFalse(BuangJawabanLama::bolehDibuang($this->paket->fresh()));
    }

    // Ujian susulan membuat sesi kedua yang jam selesainya lebih baru. Dibaca
    // dengan max, bukan baris pertama, kalau tidak jawaban siswa susulan
    // terbuang sebelum sebulan.
    public function test_sesi_susulan_yang_lebih_baru_ikut_dihitung(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $susulan = $this->sesi->replicate();
        $susulan->forceFill([
            'nama' => 'UAS Ganjil Susulan',
            'token' => '999111',
            'jadwal_mulai' => now()->subDays(3),
            'jadwal_selesai' => now()->subDays(3)->addHours(2),
            'status' => 'ditutup',
        ])->save();

        $susulan->peserta()->create([
            'siswa_id' => $this->guru->id,
            'paket_id' => $this->paket->id,
            'status' => 'dikumpulkan',
            'hadir' => true,
        ]);

        $this->assertFalse(BuangJawabanLama::bolehDibuang($this->paket->fresh()));
    }

    // Satu jawaban per soal untuk peserta itu, lalu sesi dan pesertanya
    // dimundurkan supaya ujiannya terhitung sudah lama selesai.
    private function ujianSudahSelesai(int $bulanLalu): void
    {
        $selesai = now()->subMonths($bulanLalu)->subDay();

        foreach ($this->soalPaket as $soal) {
            $this->peserta->jawaban()->create([
                'soal_id' => $soal->id,
                'pilihan_ids' => [$soal->pilihan()->firstOrFail()->id],
                'skor' => 1,
                'versi_lokal' => 1,
            ]);
        }

        $this->sesi->forceFill([
            'jadwal_mulai' => $selesai->copy()->subHours(2),
            'jadwal_selesai' => $selesai,
            'status' => 'ditutup',
        ])->save();

        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => $selesai])->save();
        $this->paket->forceFill(['status' => 'selesai'])->save();
    }

    public function test_perintah_membuang_paket_yang_sudah_lewat_tenggang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $this->artisan('ujian:buang-jawaban-lama')
            ->expectsOutputToContain('1 paket')
            ->assertSuccessful();

        $this->assertSame(0, Jawaban::count());
        $this->assertNotNull($this->paket->fresh()->jawaban_dibuang_pada);
    }

    public function test_perintah_melewati_paket_yang_belum_lewat_tenggang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 0);

        $this->artisan('ujian:buang-jawaban-lama')->assertSuccessful();

        $this->assertSame(3, Jawaban::count());
        $this->assertNull($this->paket->fresh()->jawaban_dibuang_pada);
    }

    public function test_mode_lihat_saja_tidak_membuang_apapun(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $this->artisan('ujian:buang-jawaban-lama --lihat-saja')->assertSuccessful();

        $this->assertSame(3, Jawaban::count());
        $this->assertNull($this->paket->fresh()->jawaban_dibuang_pada);
    }

    public function test_perintah_berjalan_sendiri_terjadwal(): void
    {
        $terjadwal = collect(app(Schedule::class)->events())
            ->contains(fn ($tugas) => str_contains($tugas->command, 'ujian:buang-jawaban-lama'));

        $this->assertTrue($terjadwal);
    }

    // Operator boleh menekan lebih awal dari tenggang, keputusan pemilik
    // produk. Datanya milik sekolah, jadi yang memutuskan sekolahnya.
    public function test_operator_bisa_membuang_lebih_awal_dari_tenggang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 0);
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->assertFalse(BuangJawabanLama::bolehDibuang($this->paket), 'Belum lewat tenggang.');

        $this->actingAs($operator)
            ->post('/operator/paket/'.$this->paket->id.'/buang-jawaban')
            ->assertSessionHas('berhasil');

        $this->assertSame(0, Jawaban::count());
        $this->assertNotNull($this->paket->fresh()->jawaban_dibuang_pada);
    }

    public function test_operator_ditolak_kalau_esai_belum_dikoreksi(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        Jawaban::where('soal_id', $esai->id)->update(['skor' => null]);

        $this->actingAs($operator)
            ->post('/operator/paket/'.$this->paket->id.'/buang-jawaban')
            ->assertSessionHas('pesan');

        $this->assertSame(3, Jawaban::count());
    }

    // Siswa yang mengosongkan esai belum punya baris jawaban sampai guru
    // membuka layar Hasil. Dulu yang dicari hanya baris berskor kosong, jadi
    // jawabannya bisa dibuang dan nilai siswa itu kosong selamanya. Audit 12
    // Oktober 2026.
    public function test_operator_ditolak_kalau_esai_kosong_belum_pernah_dinilai(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        Jawaban::where('soal_id', $esai->id)->delete();

        $this->actingAs($operator)
            ->post('/operator/paket/'.$this->paket->id.'/buang-jawaban')
            ->assertSessionHas('pesan');

        $this->assertSame(2, Jawaban::count());
    }

    public function test_guru_tidak_bisa_membuang_jawaban(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        // Yang salah peran dikembalikan ke berandanya sendiri, bukan dibiarkan
        // berhenti di layar galat. Lihat EnsureRole.
        $this->actingAs($this->guru)
            ->post('/operator/paket/'.$this->paket->id.'/buang-jawaban')
            ->assertRedirect('/guru')
            ->assertSessionHas('pesan');

        $this->assertSame(3, Jawaban::count());
    }

    // Alasan tampil di layar supaya operator tahu kenapa tombolnya mati,
    // pola yang sama dengan belumBisaDikunci.
    public function test_layar_periksa_paket_membawa_alasan_belum_bisa_dibuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        Jawaban::where('soal_id', $esai->id)->update(['skor' => null]);

        $this->actingAs($operator)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PeriksaPaket')
                ->where('belumBisaBuangJawaban', 'Masih ada jawaban esai yang belum dikoreksi guru.')
        );
    }

    public function test_layar_periksa_paket_tidak_menolak_kalau_sudah_boleh(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('belumBisaBuangJawaban', null)
        );
    }

    // HasilController membuat baris esai kosong tiap daftar Hasil dibuka,
    // supaya peserta yang mengumpulkan tanpa menulis tetap diberi nol sadar
    // oleh guru. Sesudah jawabannya dibuang, baris itu tidak boleh tumbuh
    // kembali, kalau tidak pembuangannya tidak ada gunanya.
    public function test_membuka_daftar_hasil_tidak_menumbuhkan_ulang_baris_esai(): void
    {
        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);

        $this->ujianSudahSelesai(bulanLalu: 2);
        BuangJawabanLama::buang($this->paket);

        $this->assertSame(0, Jawaban::count());

        $this->actingAs($this->guru)->get('/guru/hasil')->assertOk();

        $this->assertSame(0, Jawaban::count(), 'Baris esai kosong tidak boleh dibuat ulang.');
    }

    public function test_rekap_nilai_mengatakan_jawabannya_sudah_dibuang(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);
        $this->peserta->forceFill(['skor' => 90, 'nilai' => 90])->save();

        BuangJawabanLama::buang($this->paket);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/RekapNilai')
                ->where('jawabanDibuang', true)
                ->where('rekap.0.nilai', 90)
                ->where('rekap.0.skor', 90)
        );
    }

    public function test_rekap_nilai_paket_biasa_tidak_menyebut_pembuangan(): void
    {
        $this->ujianSudahSelesai(bulanLalu: 2);

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('jawabanDibuang', false)
        );
    }

    public function test_koreksi_esai_ditolak_untuk_paket_yang_jawabannya_dibuang(): void
    {
        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);

        $this->ujianSudahSelesai(bulanLalu: 2);
        BuangJawabanLama::buang($this->paket);

        $this->actingAs($this->guru)
            ->get('/guru/hasil/'.$this->paket->id.'/koreksi/'.$esai->id)
            ->assertRedirect()
            ->assertSessionHas('pesan');
    }
}
