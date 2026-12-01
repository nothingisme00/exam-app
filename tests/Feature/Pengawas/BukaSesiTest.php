<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\SesiUjian;
use App\Support\BukaRuang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class BukaSesiTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null])->save();
    }

    public function test_pengawas_melihat_sesi_yang_ditugaskan_kepadanya(): void
    {
        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Pengawas/Beranda')
                ->has('sesi', 1)
                ->where('sesi.0.ruangan', 'Ruang 3')
        );
    }

    public function test_guru_lain_tidak_melihat_sesi_itu(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('sesi', 0)
        );
    }

    public function test_membuka_sesi_menerbitkan_token_enam_angka(): void
    {
        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka')
            ->assertSessionHas('berhasil');

        $this->sesi->refresh();

        $this->assertSame('berjalan', $this->sesi->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->sesi->token);
        $this->assertNotNull($this->sesi->token_dibuka_pada);
    }

    // Buka sesi paling cepat 10 menit sebelum jam mulai, keputusan pemilik
    // produk 21 November 2026, untuk pengawas maupun operator. Dulu token bisa
    // terbit setengah jam lebih awal, atau kapan saja oleh operator.
    public function test_sesi_belum_bisa_dibuka_lebih_dari_sepuluh_menit_sebelum_mulai(): void
    {
        $mulai = now()->addMinutes(30)->startOfMinute();
        $this->sesi->forceFill(['jadwal_mulai' => $mulai, 'jadwal_selesai' => $mulai->copy()->addHours(2)])->save();
        $pesan = 'Sesi baru bisa dibuka mulai pukul '.$mulai->copy()->subMinutes(10)->format('H:i').'.';

        foreach ([$this->guru, $this->buatAkun(Peran::Operator, 'operator')] as $orang) {
            $this->actingAs($orang)->post('/pengawas/sesi/'.$this->sesi->id.'/buka')->assertSessionHas('pesan', $pesan);
        }

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
        $this->assertNull($this->sesi->fresh()->token);

        $this->travelTo($mulai->copy()->subMinutes(9));

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka')->assertSessionHas('berhasil');
        $this->assertSame('berjalan', $this->sesi->fresh()->status);
    }

    public function test_papan_pantau_dan_beranda_menyebut_jam_buka_sesi(): void
    {
        $mulai = now()->addMinutes(30)->startOfMinute();
        $this->sesi->forceFill(['jadwal_mulai' => $mulai, 'jadwal_selesai' => $mulai->copy()->addHours(2)])->save();
        $jam = $mulai->copy()->subMinutes(10)->format('H:i');

        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('bukaMulai.jam', $jam)
        );

        $this->actingAs($this->guru)->get('/pengawas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('sesi.0.belum_bisa_dibuka', true)
                ->where('sesi.0.bisa_dibuka_pada', $jam)
        );
    }

    public function test_membuka_sesi_dua_kali_tidak_mengganti_token(): void
    {
        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');
        $token = $this->sesi->fresh()->token;

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');

        $this->assertSame($token, $this->sesi->fresh()->token, 'Token yang sudah ditulis di papan tulis tidak boleh berubah.');
    }

    public function test_yang_bukan_pengawas_tidak_bisa_membuka_sesi(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($lain)->post('/pengawas/sesi/'.$this->sesi->id.'/buka')->assertForbidden();

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
    }

    public function test_papan_pantau_hanya_terbuka_untuk_pengawasnya(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Pengawas/PapanPantau')
                ->where('sesi.ruangan', 'Ruang 3')
                ->where('sesi.ujian', 'Ujian Akhir Semester')
        );

        $this->actingAs($lain)->get('/pengawas/sesi/'.$this->sesi->id)->assertForbidden();
    }

    public function test_menutup_sesi_menghapus_tokennya(): void
    {
        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');
        $this->travelTo($this->sesi->fresh()->jadwal_selesai->copy()->addMinute());

        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/tutup')
            ->assertSessionHas('berhasil');

        $this->sesi->refresh();

        $this->assertSame('ditutup', $this->sesi->status);
        $this->assertNull($this->sesi->token);
    }

    // Tutup sesi milik pengawas dan guru baru bisa ditekan sesudah siswa
    // terakhir selesai, keputusan pemilik produk 1 Desember 2026. Dulu bisa
    // kapan saja, dan ruang yang tertutup di tengah ujian membuat siswanya
    // tidak bisa masuk lagi.
    public function test_guru_belum_bisa_menutup_sebelum_jam_selesai(): void
    {
        $alamat = '/pengawas/sesi/'.$this->sesi->id;
        $this->actingAs($this->guru)->post($alamat.'/buka');
        $selesai = $this->sesi->fresh()->jadwal_selesai;

        $this->actingAs($this->guru)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesi.tutup_mulai.jam', $selesai->format('H:i'))
        );

        $this->actingAs($this->guru)->post($alamat.'/tutup')
            ->assertSessionHas('pesan', 'Sesi baru bisa ditutup mulai pukul '.$selesai->format('H:i').'.');

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
        $this->assertNotNull($this->sesi->fresh()->token);
    }

    // Siti terlambat dan diberi waktu penuh sampai 20 menit sesudah jam ruang.
    // Papan sudah menulis jam itu sebelum jam ruang lewat, dan tombolnya baru
    // hidup sesudah Siti selesai.
    public function test_siswa_terlambat_memundurkan_jam_tutup(): void
    {
        $alamat = '/pengawas/sesi/'.$this->sesi->id;
        $this->actingAs($this->guru)->post($alamat.'/buka');
        $selesai = $this->sesi->fresh()->jadwal_selesai;
        $siti = $selesai->copy()->addMinutes(20);

        $this->peserta->forceFill(['status' => 'mengerjakan', 'mulai_pada' => now(), 'waktu_selesai' => $siti])->save();

        $this->actingAs($this->guru)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesi.tutup_mulai.jam', $siti->format('H:i'))
        );
        $this->actingAs($this->guru)->getJson('/api'.$alamat.'/pantau')
            ->assertJsonPath('sesi.tutup_mulai.jam', $siti->format('H:i'));

        $this->travelTo($selesai->copy()->addMinutes(5));

        $this->actingAs($this->guru)->post($alamat.'/tutup')
            ->assertSessionHas('pesan', 'Sesi baru bisa ditutup mulai pukul '.$siti->format('H:i').'.');

        $this->travelTo($siti->copy()->addMinute());

        $this->actingAs($this->guru)->post($alamat.'/tutup')->assertSessionHas('berhasil');
        $this->assertSame('ditutup', $this->sesi->fresh()->status);
    }

    public function test_operator_menutup_kapan_saja(): void
    {
        $alamat = '/pengawas/sesi/'.$this->sesi->id;
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->actingAs($operator)->post($alamat.'/buka');

        $this->actingAs($operator)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('sesi.tutup_mulai', null)
        );
        $this->actingAs($operator)->getJson('/api'.$alamat.'/pantau')->assertJsonPath('sesi.tutup_mulai', null);

        $this->actingAs($operator)->post($alamat.'/tutup')->assertSessionHas('berhasil');
        $this->assertSame('ditutup', $this->sesi->fresh()->status);
    }

    // Hak operator 9 Oktober 2026: HP Budi mati, dia baru datang sesudah
    // ruangnya ditutup, dan tanpa ruang yang berjalan dia tidak bisa masuk
    // walaupun sudah dibuka kembali.
    public function test_operator_membuka_lagi_sesi_yang_ditutup_dengan_daftar_hadir_lama(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['tidak_hadir' => [$this->peserta->id]]);
        $this->actingAs($operator)->post('/pengawas/sesi/'.$this->sesi->id.'/tutup');

        $this->actingAs($operator)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka')
            ->assertSessionHas('berhasil', 'Sesi dibuka lagi. Tulis token barunya di papan tulis.');

        $this->sesi->refresh();

        $this->assertSame('berjalan', $this->sesi->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->sesi->token);
        $this->assertFalse($this->peserta->fresh()->hadir, 'Siswa yang tidak datang tetap tidak bisa masuk lewat token baru.');
    }

    public function test_pengawas_tidak_bisa_membuka_lagi_sesi_yang_ditutup(): void
    {
        $this->sesi->forceFill(['status' => 'ditutup', 'token_dibuka_pada' => now()->subHour()])->save();

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka')->assertForbidden();

        $this->assertSame('ditutup', $this->sesi->fresh()->status);
        $this->assertNull($this->sesi->fresh()->token);
    }

    // Tombol Buka sesi di beranda operator, misalnya pengawasnya belum datang.
    public function test_operator_membuka_tanpa_daftar_hadir_semua_siswa_dianggap_hadir(): void
    {
        $this->peserta->update(['hadir' => false]);

        $this->actingAs($this->buatAkun(Peran::Operator, 'operator'))
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka')
            ->assertSessionHas('berhasil');

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
        $this->assertTrue($this->peserta->fresh()->hadir);
    }

    // Papan pantau mengirim yang dicentang. Siswa yang ditambah operator sesudah
    // daftar di HP pengawas terakhir disegarkan belum pernah dilihat pengawas,
    // jadi tidak hadir. Dulu yang dikirim daftar tidak hadir, dan siswa itu
    // tercatat hadir tanpa pernah dicentang.
    public function test_yang_tidak_ada_di_daftar_centang_tidak_hadir(): void
    {
        $belumTerlihat = $this->sesi->peserta()->create([
            'siswa_id' => $this->buatAkun(Peran::Siswa, 'andi')->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
        ]);

        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['hadir' => [$this->peserta->id]])
            ->assertSessionHas('berhasil');

        $this->assertTrue($this->peserta->fresh()->hadir);
        $this->assertFalse($belumTerlihat->fresh()->hadir);
    }

    // Pengawas yang sedang mencentang tidak tahu operator sudah membuka dari
    // kantor, jadi dia wajib diberi tahu centangnya tidak dipakai.
    public function test_membuka_sesi_yang_sudah_dibuka_memberi_tahu_daftar_hadir_tidak_dipakai(): void
    {
        $this->actingAs($this->buatAkun(Peran::Operator, 'operator'))->post('/pengawas/sesi/'.$this->sesi->id.'/buka');
        $token = $this->sesi->fresh()->token;

        $this->actingAs($this->guru)
            ->post('/pengawas/sesi/'.$this->sesi->id.'/buka', ['tidak_hadir' => [$this->peserta->id]])
            ->assertSessionHas('pesan');

        $this->assertTrue($this->peserta->fresh()->hadir);
        $this->assertSame($token, $this->sesi->fresh()->token);
    }

    // Operator dari kantor dan pengawas di ruang menekan Buka sesi hampir
    // bersamaan. Yang kedua membaca sesi sebelum yang pertama selesai, dan dulu
    // tetap menerbitkan token kedua sehingga token di papan tulis tidak berlaku.
    public function test_membuka_dari_data_basi_tidak_menerbitkan_token_kedua(): void
    {
        $basi = SesiUjian::find($this->sesi->id);

        $this->actingAs($this->guru)->post('/pengawas/sesi/'.$this->sesi->id.'/buka');
        $token = $this->sesi->fresh()->token;

        $this->assertFalse(BukaRuang::buka($basi));
        $this->assertSame($token, $this->sesi->fresh()->token);
    }

    // Tombolnya hanya ada untuk ruang berjalan, tapi kiriman langsung dulu
    // diterima. Ruangnya tertutup tanpa daftar hadir, dan Buka lagi sesudahnya
    // membuat semua siswanya tidak hadir.
    public function test_ruang_yang_belum_dibuka_tidak_bisa_ditutup(): void
    {
        $this->actingAs($this->buatAkun(Peran::Operator, 'operator'))
            ->post('/pengawas/sesi/'.$this->sesi->id.'/tutup')
            ->assertSessionHas('pesan', 'Ruang ini belum dibuka.');

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
    }

    // Tidak membaca status, karena papan pantau menyegarkan statusnya sendiri
    // dan ruangnya bisa ditutup orang lain selagi halaman operator terbuka.
    public function test_tombol_buka_lagi_hanya_untuk_operator(): void
    {
        $alamat = '/pengawas/sesi/'.$this->sesi->id;

        $this->actingAs($this->buatAkun(Peran::Operator, 'operator'))->get($alamat)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('bisaBukaLagi', true));

        $this->actingAs($this->guru)->get($alamat)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('bisaBukaLagi', false));
    }
}
