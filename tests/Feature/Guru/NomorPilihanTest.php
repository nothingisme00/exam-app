<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\PilihanSoal;
use App\Models\Soal;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Nomor baris pilihan ikut terkirim ke HP siswa. Dulu berurutan sesuai urutan
// guru menulisnya, jadi siswa yang membuka alat pengembang bisa tahu mana
// pilihan A asli, dan kunci ketahuan kalau guru terbiasa menaruh jawaban benar
// di A. Audit 9 Oktober 2026.
//
// Pengacakannya sungguhan, jadi tesnya menghitung dua puluh soal. Peluang
// lebih dari lima soal kebetulan tetap berurutan jauh di bawah satu per
// sejuta.
class NomorPilihanTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private const HURUF = ['A', 'B', 'C', 'D', 'E'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_nomor_baris_pilihan_tidak_mengikuti_urutan_tulisan_guru(): void
    {
        $draf = $this->buatPaketDraf();

        $soal = collect(range(1, 20))->map(fn (int $nomor) => SoalDalamPaket::tulis($draf, $this->guru, [
            'jenis' => 'pg',
            'teks' => 'Soal nomor '.$nomor,
            'pilihan' => self::HURUF,
            'kunci' => 0,
        ]));

        $soal->each(fn (Soal $satu) => $this->assertHurufUtuh($satu));

        $this->assertLessThanOrEqual(5, $this->jumlahBerurutan($soal));
    }

    public function test_migrasi_mengacak_pilihan_soal_yang_belum_diunduh_siswa(): void
    {
        $draf = $this->buatPaketDraf();
        $soal = collect(range(1, 20))->map(fn (int $nomor) => $this->soalLama($draf, $nomor));

        $this->assertSame(20, $this->jumlahBerurutan($soal));

        $this->jalankanMigrasi();

        $soal->each(fn (Soal $satu) => $this->assertHurufUtuh($satu));
        $this->assertLessThanOrEqual(5, $this->jumlahBerurutan($soal));
    }

    // HP yang sudah memegang paket mengirim jawaban dengan nomor lama, dan
    // server membuang nomor yang tidak dikenal sebagai pilihan palsu.
    public function test_migrasi_tidak_menyentuh_soal_yang_sudah_diunduh_siswa(): void
    {
        $this->peserta->update(['status' => 'mengerjakan', 'mulai_pada' => now(), 'waktu_selesai' => now()->addHour()]);
        $idSoal = collect($this->soalPaket)->pluck('id');
        $sebelum = PilihanSoal::whereIn('soal_id', $idSoal)->orderBy('id')->get(['id', 'soal_id', 'urutan'])->toArray();

        $this->jalankanMigrasi();

        $this->assertSame($sebelum, PilihanSoal::whereIn('soal_id', $idSoal)->orderBy('id')->get(['id', 'soal_id', 'urutan'])->toArray());
    }

    // Pilihan yang tersimpan sebelum perbaikan ini, berurutan sesuai tulisan.
    private function soalLama(PaketUjian $paket, int $nomor): Soal
    {
        $soal = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'pg',
            'teks' => 'Soal lama nomor '.$nomor,
            'bobot' => 1,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $paket->soal()->attach($soal->id, ['urutan' => $nomor, 'bobot' => 1]);

        foreach (self::HURUF as $urutan => $teks) {
            PilihanSoal::create(['soal_id' => $soal->id, 'urutan' => $urutan, 'teks' => $teks, 'benar' => $urutan === 0]);
        }

        return $soal;
    }

    // Huruf A sampai E tetap dari kolom urutan, dan kuncinya tetap A.
    private function assertHurufUtuh(Soal $soal): void
    {
        $this->assertSame(self::HURUF, $soal->pilihan()->orderBy('urutan')->pluck('teks')->all());
        $this->assertSame('A', $soal->pilihan()->where('benar', true)->value('teks'));
    }

    private function jumlahBerurutan($soal): int
    {
        return $soal->filter(
            fn (Soal $satu) => $satu->pilihan()->orderBy('id')->pluck('urutan')->all() === [0, 1, 2, 3, 4]
        )->count();
    }

    private function jalankanMigrasi(): void
    {
        (require database_path('migrations/2026_10_09_000200_acak_nomor_pilihan_soal.php'))->up();
    }
}
