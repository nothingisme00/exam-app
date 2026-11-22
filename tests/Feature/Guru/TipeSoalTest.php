<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Tipe soal yang boleh ditulis guru, dicentang operator per jenis ujian,
// keputusan pemilik produk 22 November 2026. Tipe yang tidak dicentang tidak
// bisa masuk lewat jalan manapun, tiap tipe yang dicentang wajib ada satu
// soal, dan ketentuannya hanya berlaku untuk paket baru.
class TipeSoalTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    public function test_operator_menyimpan_tipe_dan_empat_tipe_berarti_semua(): void
    {
        $this->siapkanGuru();
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan(['jenis_soal_boleh' => ['esai', 'pg']]))
            ->assertSessionHasNoErrors();
        $this->assertSame(['pg', 'esai'], PeriodeSetoran::sole()->jenis_soal_boleh);

        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan(['jenis_soal_boleh' => ['pg', 'pgk', 'kategori', 'esai']]));
        $this->assertNull(PeriodeSetoran::sole()->jenis_soal_boleh);

        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan(['jenis_soal_boleh' => []]))
            ->assertSessionHasErrors('jenis_soal_boleh');

        // Tiap tipe wajib satu soal, jadi tidak boleh lebih dari target.
        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan(['jumlah_soal_ditulis' => 2, 'jenis_soal_boleh' => ['pg', 'pgk', 'esai']]))
            ->assertSessionHasErrors(['jenis_soal_boleh' => 'Tiap tipe yang dicentang wajib ada satu soal, jadi paling banyak 2 tipe.']);
    }

    // Halaman Setoran soal yang terbuka sebelum pemasangan tidak mengirim
    // tipe, dan tipe yang tersimpan tidak boleh hilang karenanya.
    public function test_kiriman_tanpa_tipe_tidak_menghapus_tipe(): void
    {
        $this->siapkanGuru();
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan(['jenis_soal_boleh' => ['pg']]));

        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan());

        $this->assertSame(['pg'], PeriodeSetoran::sole()->jenis_soal_boleh);
    }

    public function test_hanya_paket_baru_yang_mewarisi_tipe(): void
    {
        $this->siapkanGuru();
        $lama = $this->buatPaketDraf();
        $this->tetapkan(['pg', 'esai']);

        $this->actingAs($this->guru)->post('/guru/paket', [
            'nama' => 'UAS Matematika Kelas XII',
            'mapel_id' => $this->mapel->id,
            'jenis_ujian' => 'UAS',
            'kelas_ids' => [$this->kelas->id],
        ])->assertRedirect();

        $this->assertSame(['pg', 'esai'], PaketUjian::latest('id')->first()->jenis_soal_boleh);
        $this->assertNull($lama->fresh()->jenis_soal_boleh);

        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->actingAs($operator)->post('/operator/setoran', $this->ketentuan(['jenis_soal_boleh' => ['pg'], 'terapkan' => true]));

        $this->assertNull($lama->fresh()->jenis_soal_boleh, 'Terapkan ke paket lama tidak membawa tipe.');
    }

    public function test_tulis_dan_ubah_ke_tipe_terlarang_ditolak(): void
    {
        $this->siapkanGuru();
        $paket = $this->buatPaketDraf(['jenis_soal_boleh' => ['pg']]);

        $this->tulis($paket, ['jenis' => 'esai', 'teks' => 'Jelaskan.'])
            ->assertSessionHasErrors(['jenis' => 'Ketentuan UAS tanpa Esai.']);
        $this->tulis($paket)->assertSessionHasNoErrors();

        $soal = $paket->soal()->first();

        $this->actingAs($this->guru)->from('/guru/paket/'.$paket->id)
            ->post('/guru/paket/'.$paket->id.'/soal/'.$soal->id, ['jenis' => 'esai', 'teks' => 'Jelaskan.'])
            ->assertSessionHasErrors(['jenis' => 'Ketentuan UAS tanpa Esai.']);
        $this->assertSame('pg', $soal->fresh()->jenis);
    }

    public function test_paket_tanpa_ketentuan_tipe_boleh_semua(): void
    {
        $this->siapkanGuru();
        $paket = $this->buatPaketDraf(['jenis_ujian' => PaketUjian::ULANGAN]);

        $this->tulis($paket, ['jenis' => 'esai', 'teks' => 'Jelaskan.'])->assertSessionHasNoErrors();
    }

    public function test_bank_soal_tipe_terlarang_ditolak(): void
    {
        $this->siapkanGuru();
        $asal = $this->buatPaketDraf(['nama' => 'UTS Matematika Kelas XII', 'jenis_ujian' => 'UTS']);
        $esai = SoalDalamPaket::tulis($asal, $this->guru, $this->isianEsai());
        $paket = $this->buatPaketDraf(['jenis_soal_boleh' => ['pg']]);

        $this->actingAs($this->guru)->from('/guru/paket/'.$paket->id.'/bank')
            ->post('/guru/paket/'.$paket->id.'/bank', ['soal' => [$esai->id]])
            ->assertSessionHasErrors(['soal' => 'Ketentuan UAS tanpa Esai.']);

        $this->assertSame(0, $paket->soal()->count());
    }

    public function test_kirim_menunggu_tiap_tipe_terisi_dan_menolak_tipe_terlarang(): void
    {
        $this->siapkanGuru();
        $paket = $this->buatPaketDraf(['jenis_soal_boleh' => ['pg', 'esai'], 'jumlah_soal_ditulis' => 2]);
        SoalDalamPaket::tulis($paket, $this->guru, $this->isianPilihanGanda(['teks' => 'Satu']));
        SoalDalamPaket::tulis($paket, $this->guru, $this->isianPilihanGanda(['teks' => 'Dua']));

        $this->ajukan($paket)->assertSessionHas('pesan', 'Belum ada soal Esai.');
        $this->assertSame('draf', $paket->fresh()->status);

        // Soal tipe terlarang hanya bisa masuk lewat Salin ke jenjang lain.
        $paket->update(['jenis_soal_boleh' => ['esai']]);
        $this->ajukan($paket)->assertSessionHas('pesan', 'Ketentuan UAS tanpa Pilihan ganda.');

        $paket->update(['jenis_soal_boleh' => ['pg']]);
        $this->ajukan($paket)->assertSessionHas('berhasil', 'Paket diajukan.');
    }

    public function test_halaman_paket_membawa_tipe_yang_boleh(): void
    {
        $this->siapkanGuru();
        $paket = $this->buatPaketDraf(['jenis_soal_boleh' => ['pg', 'esai']]);

        $this->actingAs($this->guru)->get('/guru/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.jenis_soal_boleh', ['pg', 'esai'])
        );
    }

    private function tetapkan(?array $tipe): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
            'jumlah_soal_ditulis' => 30,
            'jenis_soal_boleh' => $tipe,
        ]);
    }

    private function ketentuan(array $ganti = []): array
    {
        return ['jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01', 'jumlah_soal_ditulis' => 30, ...$ganti];
    }

    private function tulis(PaketUjian $paket, array $ganti = []): TestResponse
    {
        return $this->actingAs($this->guru)
            ->from('/guru/paket/'.$paket->id)
            ->post('/guru/paket/'.$paket->id.'/soal', [
                'jenis' => 'pg',
                'teks' => 'Berapakah hasil dari 7 dikali 8?',
                'pilihan' => ['54', '56'],
                'kunci' => 1,
                ...$ganti,
            ]);
    }

    private function ajukan(PaketUjian $paket): TestResponse
    {
        return $this->actingAs($this->guru)->from('/guru/paket/'.$paket->id)->post('/guru/paket/'.$paket->id.'/ajukan');
    }
}
