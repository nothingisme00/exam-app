<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Pengguna;
use App\Support\BobotOtomatis;
use App\Support\PengundiSoal;
use App\Support\PenilaiOtomatis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Poin tiap soal menurut tipenya dan undian per tipe, keputusan pemilik produk
// 23 November 2026. Paket contohnya sama dengan yang dilihat pemilik produk:
// 10 PG, 10 PG kompleks, 10 PG kategori, siswa mengerjakan 25.
class PoinPerTipeTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanSesi(30);

        foreach ($this->soalPaket as $nomor => $soal) {
            $soal->update(['jenis' => ['pg', 'pgk', 'kategori'][intdiv($nomor, 10)]]);
        }

        $this->paket->update(['jumlah_soal_ditulis' => 30, 'jumlah_soal_dikerjakan' => 25]);
    }

    private function poin(): array
    {
        return $this->paket->soal()->get()
            ->groupBy('jenis')
            ->map(fn ($soal) => $soal->pluck('pivot.bobot')->unique()->values()->all())
            ->all();
    }

    private function jadikanEsai(int $jumlah): void
    {
        foreach (array_slice($this->soalPaket, 0, $jumlah) as $soal) {
            $soal->update(['jenis' => 'esai']);
            $this->paket->soal()->updateExistingPivot($soal->id, ['bobot' => 10]);
        }
    }

    public function test_poin_mengikuti_tipe_soal(): void
    {
        BobotOtomatis::terapkan($this->paket);

        $this->assertSame(['4.00'], $this->poin()['pg']);
        $this->assertSame(['6.00'], $this->poin()['pgk']);
        $this->assertSame(['2.00'], $this->poin()['kategori']);
    }

    public function test_tiap_siswa_mendapat_campuran_tipe_yang_sama(): void
    {
        foreach ([7, 1234, 98765, 2000000000] as $seed) {
            $this->peserta->forceFill(['seed_acak' => $seed, 'soal_terpilih' => null])->save();
            PengundiSoal::tetapkan($this->peserta);

            $jenis = $this->paket->soal()->whereIn('soal.id', $this->peserta->soal_terpilih)
                ->pluck('jenis')->countBy()->all();

            // assertEquals, bukan assertSame. Barisnya tanpa urutan, jadi
            // urutan kunci countBy berganti antarjalan walau angkanya sama.
            $this->assertEquals(['pg' => 9, 'pgk' => 8, 'kategori' => 8], $jenis + ['pg' => 0, 'pgk' => 0, 'kategori' => 0]);
        }
    }

    public function test_semua_benar_tetap_seratus(): void
    {
        BobotOtomatis::terapkan($this->paket);
        $this->mulaiUjian();

        foreach ($this->peserta->fresh()->soal_terpilih as $id) {
            Jawaban::create([
                'peserta_id' => $this->peserta->id,
                'soal_id' => $id,
                'pilihan_ids' => [$this->pilihanBenar(collect($this->soalPaket)->firstWhere('id', $id))],
                'versi_lokal' => 1,
            ]);
        }

        PenilaiOtomatis::hitung($this->peserta->fresh());

        $this->assertSame('100.00', $this->peserta->fresh()->nilai);
    }

    // Dua esai mengambil 20 poin dan selalu ikut. Sisa 80 dibagi ke 25 soal
    // pilihan: 7 PG, 9 PG kompleks, 9 PG kategori dari 8, 10, 10 soal lepas.
    public function test_esai_tetap_sepuluh_dan_selalu_ikut(): void
    {
        $this->jadikanEsai(2);
        $this->paket->update(['jumlah_soal_dikerjakan' => 27]);

        $komposisi = PengundiSoal::komposisi($this->paket->soal()->get(), 27);

        $this->assertSame(2, $komposisi['esai']['dikerjakan']);
        $this->assertSame([7, 9, 9], [$komposisi['pg']['dikerjakan'], $komposisi['pgk']['dikerjakan'], $komposisi['kategori']['dikerjakan']]);

        BobotOtomatis::terapkan($this->paket);

        $this->assertSame(['10.00'], $this->poin()['esai']);

        $total = collect(['pg', 'pgk', 'kategori'])
            ->sum(fn ($jenis) => $komposisi[$jenis]['dikerjakan'] * (float) $this->poin()[$jenis][0]);

        $this->assertEqualsWithDelta(80, $total, 0.1);
    }

    // Operator boleh mengubah jumlah dikerjakan kapan saja sebelum ada siswa
    // yang mulai, dan poinnya ikut.
    public function test_poin_ikut_berubah_saat_jumlah_dikerjakan_diubah(): void
    {
        BobotOtomatis::terapkan($this->paket);
        $this->paket->update(['jumlah_soal_dikerjakan' => 30]);
        BobotOtomatis::terapkan($this->paket);

        $this->assertSame(['3.33'], $this->poin()['pg']);
        $this->assertSame(['5.00'], $this->poin()['pgk']);
        $this->assertSame(['1.67'], $this->poin()['kategori']);
    }

    public function test_paket_satu_tipe_tetap_sama_rata(): void
    {
        foreach ($this->soalPaket as $soal) {
            $soal->update(['jenis' => 'pg']);
        }

        BobotOtomatis::terapkan($this->paket);

        $this->assertSame(['pg' => ['4.00']], $this->poin());
    }

    public function test_rincian_untuk_layar(): void
    {
        $this->paket->update(['status' => 'diajukan']);

        $rincian = BobotOtomatis::rincian($this->paket);

        $this->assertTrue($rincian['perkiraan']);
        $this->assertSame([
            ['jenis' => 'pg', 'ditulis' => 10, 'dikerjakan' => 9, 'poin' => 4.0],
            ['jenis' => 'pgk', 'ditulis' => 10, 'dikerjakan' => 8, 'poin' => 6.0],
            ['jenis' => 'kategori', 'ditulis' => 10, 'dikerjakan' => 8, 'poin' => 2.0],
        ], $rincian['tipe']);
    }

    public function test_rincian_kosong_selama_soal_belum_cukup(): void
    {
        $this->paket->update(['status' => 'draf', 'jumlah_soal_dikerjakan' => 40]);

        $this->assertNull(BobotOtomatis::rincian($this->paket));
    }

    // Paket terkunci membaca poin yang tersimpan, bukan rumus terbaru, supaya
    // paket lama yang dinilai sama rata tetap tertulis apa adanya.
    public function test_rincian_paket_terkunci_membaca_poin_tersimpan(): void
    {
        $rincian = BobotOtomatis::rincian($this->paket);

        $this->assertFalse($rincian['perkiraan']);
        $this->assertSame([1.0, 1.0, 1.0], array_column($rincian['tipe'], 'poin'));
    }

    public function test_halaman_paket_guru_menerima_rincian_poin(): void
    {
        BobotOtomatis::terapkan($this->paket);

        $this->actingAs($this->guru)
            ->get('/guru/paket/'.$this->paket->id)
            ->assertInertia(fn ($halaman) => $halaman
                ->where('penilaian.perkiraan', false)
                ->where('penilaian.tipe.1.jenis', 'pgk')
                ->where('penilaian.tipe.1.poin', 6));
    }

    public function test_migrasi_hanya_menghitung_ulang_paket_yang_belum_dikerjakan(): void
    {
        $dikerjakan = $this->buatPaketDraf(['status' => 'terkunci', 'jumlah_soal_dikerjakan' => 25]);
        foreach ($this->soalPaket as $nomor => $soal) {
            $dikerjakan->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }
        $budi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Budi Santoso',
            'identitas' => 'budi12345',
            'kata_sandi' => 'rahasia123',
        ]);
        $this->sesi->peserta()->create([
            'siswa_id' => $budi->id,
            'paket_id' => $dikerjakan->id,
            'status' => 'dikumpulkan',
        ]);

        (require database_path('migrations/2026_11_23_000100_poin_per_tipe_soal.php'))->up();

        $this->assertSame(['4.00'], $this->poin()['pg']);
        $this->assertSame(['1.00'], $dikerjakan->soal()->get()->pluck('pivot.bobot')->unique()->values()->all());
    }
}
