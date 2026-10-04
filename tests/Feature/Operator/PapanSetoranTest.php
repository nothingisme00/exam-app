<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Papan pantau ini yang menggantikan tagihan lewat WhatsApp. Sejak 27
// September 2026 targetnya ditulis operator per paket, yaitu jumlah soal
// yang harus ditulis guru. Tenggatnya tetap satu per jenis ujian.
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

    // Angka di atas tabel dihitung per orang, bukan per paket, karena yang
    // ditagih operator adalah gurunya.
    public function test_angka_ringkasan_menghitung_guru_sekali_walaupun_paketnya_dua(): void
    {
        $this->isiPaket($this->paketDenganTarget('UTS Matematika', 5), 5);
        $this->paketDenganTarget('UAS Matematika', 5);
        $this->paketDenganTarget('UAS Matematika Susulan', 10);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('ringkasan.guru_belum', 1)
                ->where('ringkasan.sudah', 1)
                ->where('ringkasan.semua', 3)
                ->where('ringkasan.soal_terkumpul', 5)
                ->where('ringkasan.soal_target', 20)
                ->has('ringkasan.per_jenis', 1)
                ->where('ringkasan.per_jenis.0.jenis_ujian', 'UAS')
                ->where('ringkasan.per_jenis.0.sudah', 1)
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
