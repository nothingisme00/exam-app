<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Support\PaketSoalUntukPerangkat;
use App\Support\PenilaiOtomatis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Lembar jawaban satu siswa, untuk sengketa nilai. Keputusan pemilik produk
// 11 Oktober 2026: Budi protes nilainya, guru membuka lembarnya dari rekap,
// melihat pilihan Budi di tiap soal, dan bisa mengganti skor esainya.
class LembarJawabanTest extends TestCase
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
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        [$benar, $salah] = $this->soalPaket;

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $benar->id,
            'pilihan_ids' => [$this->pilihanBenar($benar)],
            'versi_lokal' => 1,
        ]);

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $salah->id,
            'pilihan_ids' => [$this->pilihanSalah($salah)],
            'versi_lokal' => 1,
        ]);

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $this->esai->id,
            'teks' => 'Setengah dikali alas dikali tinggi.',
            'versi_lokal' => 1,
        ]);

        PenilaiOtomatis::hitung($this->peserta);
    }

    private function alamat(): string
    {
        return '/guru/hasil/'.$this->paket->id.'/peserta/'.$this->peserta->id;
    }

    public function test_guru_melihat_pilihan_siswa_beserta_kuncinya(): void
    {
        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/LembarJawaban')
                ->where('peserta.nama', 'Siti Rahma')
                ->has('soal', 4)
                ->where('soal.0.skor', 1)
                ->where('soal.0.pilihan.0.benar', true)
                ->where('soal.0.pilihan.0.dipilih', true)
                ->where('soal.1.skor', 0)
                ->where('soal.1.pilihan.0.dipilih', false)
                ->where('soal.1.pilihan.1.dipilih', true)
                ->where('soal.2.pilihan.0.dipilih', false)
                ->where('soal.2.pilihan.1.dipilih', false)
                ->where('soal.3.jenis', 'esai')
                ->where('soal.3.teks_jawaban', 'Setengah dikali alas dikali tinggi.')
                ->where('soal.3.skor', null)
                ->where('soal.3.bobot', 5)
                ->where('belumBisaDinilai', null)
        );
    }

    // Dikumpulkan oleh dibuang dari tabel rekap 4 Desember 2026, jadi tetap
    // terbaca di lembar siswa itu.
    public function test_lembar_menyebut_siapa_yang_mengumpulkan(): void
    {
        $this->peserta->forceFill(['dikumpulkan_oleh_id' => $this->guru->id])->save();

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('peserta.dikumpulkan_oleh', $this->guru->nama)
        );
    }

    // Siti protes "saya pilih C", padahal pilihannya diacak. Lembar guru
    // menyebut huruf yang tampil di HP Siti, disusun ulang dari seed miliknya
    // lewat pintu yang sama dengan perangkat.
    public function test_lembar_menyebut_huruf_pilihan_di_layar_siswa(): void
    {
        $this->peserta->forceFill(['seed_acak' => 424242])->save();
        $harapan = [];

        foreach (PaketSoalUntukPerangkat::susun($this->peserta->fresh()) as $satu) {
            foreach ($satu['pilihan'] as $urut => $pilih) {
                $harapan[$satu['id']][$pilih['id']] = ['A', 'B', 'C', 'D', 'E'][$urut];
            }
        }

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('soal', function ($soal) use ($harapan) {
                $diperiksa = 0;

                foreach ($soal as $satu) {
                    if ($satu['jenis'] === 'esai') {
                        continue;
                    }

                    $urutGuru = Soal::find($satu['id'])->pilihan()->orderBy('urutan')->pluck('id');

                    foreach ($satu['pilihan'] as $urut => $pilih) {
                        $this->assertSame($harapan[$satu['id']][$urutGuru[$urut]], $pilih['huruf_siswa']);
                        $diperiksa++;
                    }
                }

                return $diperiksa > 0;
            })
        );
    }

    public function test_peserta_tanpa_seed_tidak_punya_huruf_siswa(): void
    {
        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('soal.0.pilihan.0.huruf_siswa', null)
        );
    }

    // Lembarnya tetap bisa dibaca selama ujian berjalan, tapi esainya baru
    // dinilai sesudah semua ruang ditutup.
    public function test_esai_di_lembar_belum_bisa_dinilai_selama_ruang_berjalan(): void
    {
        $this->sesi->forceFill(['status' => 'berjalan'])->save();

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/LembarJawaban')
                ->where('belumBisaDinilai', fn (string $alasan) => str_contains($alasan, 'Ruang 3'))
        );
    }

    // Lewat soalDikerjakan, bukan semua soal paket. Soal pengacak yang tidak
    // pernah diterima siswa ini tidak boleh tampil sebagai soal yang dia
    // kosongkan.
    public function test_soal_pengacak_yang_tidak_diterima_siswa_tidak_ikut(): void
    {
        $tidakDiterima = $this->soalPaket[2]->id;

        $this->peserta->forceFill([
            'soal_terpilih' => [$this->soalPaket[0]->id, $this->soalPaket[1]->id, $this->esai->id],
        ])->save();

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('soal', 3)
                ->where('soal', fn ($soal) => collect($soal)->pluck('id')->doesntContain($tidakDiterima))
        );
    }

    public function test_skor_esai_bisa_diganti_dari_lembar(): void
    {
        $jawabanId = null;

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            function (AssertableInertia $halaman) use (&$jawabanId) {
                $jawabanId = $halaman->toArray()['props']['soal'][3]['jawaban_id'];
            }
        );

        $this->actingAs($this->guru)->post(
            '/guru/hasil/'.$this->paket->id.'/koreksi/'.$this->esai->id,
            ['jawaban_id' => $jawabanId, 'skor' => 3],
        )->assertSessionHas('berhasil');

        $this->assertSame('50.00', $this->peserta->fresh()->nilai);
    }

    // Siswa yang tidak menulis apa apa tetap bisa diberi nol dari lembarnya.
    public function test_esai_tanpa_jawaban_tetap_punya_baris_untuk_diberi_skor(): void
    {
        Jawaban::where('soal_id', $this->esai->id)->delete();

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('soal.3.teks_jawaban', null)
                ->whereNot('soal.3.jawaban_id', null)
        );
    }

    public function test_peserta_paket_lain_tidak_bisa_dibuka_lewat_paket_ini(): void
    {
        $lain = $this->buatPaketDraf(['nama' => 'Paket lain', 'status' => 'terkunci']);

        $this->actingAs($this->guru)
            ->get('/guru/hasil/'.$lain->id.'/peserta/'.$this->peserta->id)
            ->assertNotFound();
    }

    public function test_guru_lain_tidak_bisa_membuka_lembar(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->get($this->alamat())->assertNotFound();
    }

    public function test_lembar_ujian_yang_jawabannya_sudah_dibuang_dialihkan(): void
    {
        $this->paket->forceFill(['jawaban_dibuang_pada' => now()])->save();

        $this->actingAs($this->guru)->get($this->alamat())
            ->assertRedirect('/guru/hasil/'.$this->paket->id.'/rekap')
            ->assertSessionHas('pesan');
    }

    // Guru pindah ke siswa sebelum dan sesudahnya tanpa kembali ke rekap,
    // 19 November 2026. Urutannya sama dengan rekap: urut nama tanpa peduli
    // huruf besar, dan siswa yang belum masuk tidak punya lembar.
    public function test_lembar_menyebut_siswa_sebelum_dan_sesudahnya(): void
    {
        $andi = $this->pesertaLain('andi Saputra', 'dikumpulkan');
        $zaki = $this->pesertaLain('Zaki Ramadhan', 'mengerjakan');
        $this->pesertaLain('Budi Santoso', 'belum_masuk');

        $this->actingAs($this->guru)->get($this->alamat())->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('urutan.ke', 2)
                ->where('urutan.jumlah', 3)
                ->where('urutan.sebelum', $andi)
                ->where('urutan.sesudah', $zaki)
        );

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/peserta/'.$zaki)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('urutan.ke', 3)
                ->where('urutan.sesudah', null)
        );
    }

    private function pesertaLain(string $nama, string $status): int
    {
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => $nama,
            'identitas' => 'siswa'.random_int(1000, 9999),
            'kata_sandi' => 'rahasia123',
        ]);

        return $this->sesi->peserta()->create([
            'siswa_id' => $siswa->id,
            'paket_id' => $this->paket->id,
            'status' => $status,
            'hadir' => true,
        ])->id;
    }
}
