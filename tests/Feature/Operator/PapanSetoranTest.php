<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Papan pantau ini yang menggantikan tagihan lewat WhatsApp. Sejak 27
// September 2026 targetnya ditulis per paket, yaitu jumlah soal yang harus
// ditulis guru. Sejak 5 Oktober 2026 angkanya boleh ditetapkan sekali per
// jenis ujian di halaman ini, bersama tenggatnya, lalu diwarisi paket baru.
class PapanSetoranTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->panitia = $this->buatAkun(Peran::Operator, 'panitia');
    }

    public function test_operator_menetapkan_satu_tenggat_untuk_seluruh_guru(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
        ])->assertSessionHas('berhasil');

        $periode = PeriodeSetoran::firstOrFail();

        $this->assertSame('UAS', $periode->jenis_ujian);
        $this->assertSame('2026-12-01', $periode->tenggat->format('Y-m-d'));
        $this->assertSame($this->tahun->id, $periode->tahun_ajaran_id);
    }

    public function test_jenis_ujian_hanya_uts_dan_uas(): void
    {
        $this->actingAs($this->panitia)
            ->post('/operator/setoran', ['jenis_ujian' => 'TKA', 'tenggat' => '2026-12-01'])
            ->assertSessionHasErrors('jenis_ujian');

        $this->assertSame(0, PeriodeSetoran::count());
    }

    public function test_tenggat_jenis_ujian_yang_sama_diperbarui_bukan_digandakan(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01']);
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-05']);

        $this->assertSame(1, PeriodeSetoran::count());
        $this->assertSame('2026-12-05', PeriodeSetoran::first()->tenggat->format('Y-m-d'));
    }

    public function test_operator_menetapkan_ketentuan_lengkap_satu_jenis_ujian(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => 40,
            'jumlah_soal_dikerjakan' => 35,
            'durasi_menit' => 90,
        ])->assertSessionHas('berhasil');

        $periode = PeriodeSetoran::firstOrFail();

        $this->assertSame(40, $periode->jumlah_soal_ditulis);
        $this->assertSame(35, $periode->jumlah_soal_dikerjakan);
        $this->assertSame(90, $periode->durasi_menit);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('periode.0.jumlah_soal_ditulis', 40)
                ->where('periode.0.jumlah_soal_dikerjakan', 35)
                ->where('periode.0.durasi_menit', 90)
        );
    }

    // Aturan yang sama dengan layar periksa paket, karena kedua layar menulis
    // kolom yang sama dan tidak boleh berbeda pendapat.
    public function test_soal_dikerjakan_lebih_banyak_dari_target_ditolak(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => 20,
            'jumlah_soal_dikerjakan' => 25,
        ])->assertSessionHasErrors('jumlah_soal_dikerjakan');

        $this->assertSame(0, PeriodeSetoran::count());
    }

    // Sekolah yang sudah jalan sebelum ketentuan ini ada cuma mengisi tenggat,
    // dan itu tetap tersimpan tanpa memaksa mengisi angkanya.
    public function test_tenggat_tanpa_ketentuan_angka_tetap_tersimpan(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
        ])->assertSessionHas('berhasil');

        $this->assertNull(PeriodeSetoran::firstOrFail()->jumlah_soal_ditulis);
    }

    public function test_mengosongkan_isian_mencabut_ketentuannya(): void
    {
        $lengkap = [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => 40,
            'jumlah_soal_dikerjakan' => 35,
            'durasi_menit' => 90,
        ];

        $this->actingAs($this->panitia)->post('/operator/setoran', $lengkap);
        $this->actingAs($this->panitia)->post('/operator/setoran', [
            ...$lengkap,
            'jumlah_soal_ditulis' => '',
            'jumlah_soal_dikerjakan' => '',
            'durasi_menit' => '',
        ])->assertSessionHas('berhasil');

        $periode = PeriodeSetoran::firstOrFail();

        $this->assertNull($periode->jumlah_soal_ditulis);
        $this->assertNull($periode->jumlah_soal_dikerjakan);
        $this->assertNull($periode->durasi_menit);
        $this->assertSame('2026-12-01', $periode->tenggat->format('Y-m-d'));
    }

    public function test_operator_menghapus_ketentuan_satu_jenis_ujian(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UTS', 'tenggat' => '2026-10-01']);
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01']);

        $this->actingAs($this->panitia)->delete('/operator/setoran/UAS')->assertSessionHas('berhasil');

        $this->assertSame(['UTS'], PeriodeSetoran::pluck('jenis_ujian')->all());
    }

    // Ketentuan hanya nilai bawaan saat paket lahir. Menghapusnya tidak
    // mencabut angka yang sudah diwarisi paket.
    public function test_menghapus_ketentuan_tidak_mengubah_paket_yang_sudah_ada(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => 40,
        ]);
        $paket = $this->paketDenganTarget('UAS Matematika', 40);

        $this->actingAs($this->panitia)->delete('/operator/setoran/UAS');

        $this->assertSame(40, $paket->fresh()->jumlah_soal_ditulis);
    }

    public function test_menghapus_tidak_menyentuh_ketentuan_sekolah_lain(): void
    {
        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunTetangga = TahunAjaran::create([
            'sekolah_id' => $tetangga->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);
        PeriodeSetoran::create(['tahun_ajaran_id' => $tahunTetangga->id, 'jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01']);
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01']);

        $this->actingAs($this->panitia)->delete('/operator/setoran/UAS');

        $this->assertSame([$tahunTetangga->id], PeriodeSetoran::pluck('tahun_ajaran_id')->all());
    }

    public function test_menghapus_jenis_ujian_yang_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->panitia)->delete('/operator/setoran/TKA')->assertNotFound();
    }

    public function test_guru_tidak_bisa_menghapus_ketentuan(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01']);

        $this->actingAs($this->guru)->delete('/operator/setoran/UAS');

        $this->assertSame(1, PeriodeSetoran::count());
    }

    public function test_satu_baris_per_paket_yang_punya_target(): void
    {
        $this->paketDenganTarget('UTS Matematika', 5);
        $this->paketDenganTarget('UAS Matematika', 5);
        $this->buatPaketDraf(['nama' => 'Paket lama tanpa target']);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PapanSetoran')
                ->has('tagihan', 2)
        );
    }

    public function test_status_setoran_mengikuti_jumlah_soal_di_paket(): void
    {
        $paket = $this->paketDenganTarget('UTS Matematika', 5);
        $this->isiPaket($paket, 2);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tagihan.0.jumlah_soal', 2)
                ->where('tagihan.0.minimal', 5)
                ->where('tagihan.0.status', 'sebagian')
        );

        $this->isiPaket($paket, 3);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tagihan.0.jumlah_soal', 5)
                ->where('tagihan.0.status', 'sudah')
        );
    }

    public function test_yang_belum_setor_berada_di_atas(): void
    {
        $this->isiPaket($this->paketDenganTarget('UTS Matematika', 5), 5);
        $this->paketDenganTarget('UAS Matematika', 5);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tagihan.0.status', 'belum')
                ->where('tagihan.1.status', 'sudah')
        );
    }

    // Dengan dua baris urutannya kebetulan benar. Pembanding yang hanya
    // membaca satu baris baru ketahuan mengacak urutan di daftar yang lebih
    // panjang, dan papan sungguhan berisi puluhan paket.
    public function test_urutan_status_tetap_benar_di_daftar_panjang(): void
    {
        foreach ([2, 0, 1, 2, 0, 1] as $nomor => $jumlah) {
            $this->isiPaket($this->paketDenganTarget('Paket '.$nomor, 2), $jumlah);
        }

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where(
                'tagihan',
                fn ($tagihan) => collect($tagihan)->pluck('status')->all()
                    === ['belum', 'belum', 'sebagian', 'sebagian', 'sudah', 'sudah'],
            )
        );
    }

    public function test_tanpa_tenggat_papan_tetap_terbuka_dengan_ajakan_menetapkan(): void
    {
        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PapanSetoran')
                ->has('periode', 0)
        );
    }

    // Tenggatnya satu baris per jenis ujian. Dulu layar hanya menerima yang
    // pertama, jadi sekolah yang mengisi UTS dan UAS kehilangan salah satunya.
    public function test_dua_tenggat_berbeda_jenis_ujian_keduanya_sampai_ke_layar(): void
    {
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UTS', 'tenggat' => '2026-10-01']);
        $this->actingAs($this->panitia)->post('/operator/setoran', ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01']);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('periode', 2)
                ->where('periode.0.jenis_ujian', 'UAS')
                ->where('periode.1.jenis_ujian', 'UTS')
                ->where('periode.1.tenggat', '2026-10-01')
        );
    }

    private function paketDenganTarget(string $nama, int $target): PaketUjian
    {
        return $this->buatPaketDraf(['nama' => $nama, 'jumlah_soal_ditulis' => $target]);
    }

    private function isiPaket(PaketUjian $paket, int $jumlah): void
    {
        $sudah = $paket->soal()->count();

        foreach ($this->isiBankSoal($jumlah, 'Bab '.$sudah) as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $sudah + $nomor + 1, 'bobot' => 1]);
        }
    }
}
