<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\LanggananNotifikasi;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesanPengawas;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\KeadaanPeserta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Operator mengirim pesan ke pengawas satu ruang atau semua ruang yang sedang
// dijaga, dan pengawas menekan Mengerti. Keputusan pemilik produk 3 Desember
// 2026: satu arah dengan tanda dibaca, kartu wajib dan bunyi di papan pantau.
class PesanPengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(today()->setTime(9, 0));
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_operator_mengirim_pesan_ke_satu_ruang(): void
    {
        $this->kirimKeRuang($this->sesi, '  Budi pindah ke Lab 1.  ')->assertSessionHas('berhasil');

        $this->assertSame('Budi pindah ke Lab 1.', PesanPengawas::sole()->isi);

        $this->actingAs($this->guru)->getJson($this->alamatPantau(ringkas: true))
            ->assertJsonPath('pesan.0.isi', 'Budi pindah ke Lab 1.')
            ->assertJsonPath('pesan.0.jam', '09:00');
        $this->getJson($this->alamatPantau())->assertJsonPath('pesan.0.isi', 'Budi pindah ke Lab 1.');
    }

    // Operator yang membuka papan pantau dari kantor bukan penerima.
    public function test_operator_tidak_menerima_pesan_di_papan_pantau(): void
    {
        $this->kirimKeRuang($this->sesi, 'Mohon segera buka sesi.');

        $this->actingAs($this->operator)->getJson($this->alamatPantau(ringkas: true))->assertJsonPath('pesan', []);
        $this->getJson($this->alamatPantau())->assertJsonPath('pesan', []);
    }

    // Semua berarti ruang yang sedang dijaga sekarang: berjalan, atau belum
    // dibuka tetapi mulai dalam 30 menit. Ruang siang, ruang yang ditutup,
    // ruang ulangan harian, ruang besok, dan sekolah lain tidak.
    public function test_kirim_ke_semua_hanya_ruang_yang_sedang_dijaga(): void
    {
        $segera = $this->ruang('Ruang Segera', today()->setTime(9, 20), 'terjadwal');
        $this->ruang('Ruang Siang', today()->setTime(10, 0), 'terjadwal');
        $this->ruang('Ruang Pagi', today()->setTime(7, 0), 'ditutup');
        $this->ruang('Ruang Besok', today()->addDay()->setTime(8, 0), 'terjadwal');
        $this->ruang('Ruang Ulangan', today()->setTime(8, 30), 'berjalan', $this->buatPaketDraf([
            'jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci',
        ]));
        $this->ruangSekolahLain();

        $this->actingAs($this->operator)->post('/pengawas/pesan', ['isi' => 'Jam ujian diundur 15 menit.'])
            ->assertSessionHas('berhasil', 'Pesan terkirim ke 2 ruang.');

        $this->assertEqualsCanonicalizing(
            [$this->sesi->id, $segera->id],
            PesanPengawas::pluck('sesi_id')->all(),
        );
        $this->assertSame(1, PesanPengawas::distinct()->count('kelompok'));
    }

    public function test_kirim_ke_semua_tanpa_ruang_yang_dijaga_ditolak(): void
    {
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        $this->actingAs($this->operator)->post('/pengawas/pesan', ['isi' => 'Halo.'])
            ->assertSessionHas('pesan');

        $this->assertSame(0, PesanPengawas::count());
    }

    public function test_hanya_operator_yang_bisa_mengirim(): void
    {
        $pengawas = $this->buatAkun(Peran::Pengawas, 'pengawas-ruang');
        $this->sesi->forceFill(['pengawas_id' => $pengawas->id])->save();

        foreach ([$this->guru, $pengawas] as $orang) {
            $this->actingAs($orang)->post('/pengawas/pesan', ['isi' => 'Halo.'])->assertForbidden();
            $this->actingAs($orang)->post('/pengawas/sesi/'.$this->sesi->id.'/pesan', ['isi' => 'Halo.'])->assertForbidden();
        }

        $this->assertSame(0, PesanPengawas::count());
    }

    public function test_sekolah_tanpa_pengawas_dan_ruang_ditutup_ditolak(): void
    {
        $this->sekolah()->forceFill(['pakai_pengawas' => false])->save();
        $this->operator->unsetRelation('sekolah');

        $this->kirimKeRuang($this->sesi, 'Halo.')->assertSessionHas('pesan');
        $this->actingAs($this->operator)->post('/pengawas/pesan', ['isi' => 'Halo.'])->assertSessionHas('pesan');

        $this->sekolah()->forceFill(['pakai_pengawas' => true])->save();
        $this->operator->unsetRelation('sekolah');
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        $this->kirimKeRuang($this->sesi, 'Halo.')->assertSessionHas('pesan');

        $this->assertSame(0, PesanPengawas::count());
    }

    public function test_isi_wajib_dan_paling_banyak_200_huruf(): void
    {
        $this->kirimKeRuang($this->sesi, '   ')->assertSessionHasErrors('isi');
        $this->kirimKeRuang($this->sesi, str_repeat('a', 201))->assertSessionHasErrors('isi');
        $this->kirimKeRuang($this->sesi, str_repeat('a', 200))->assertSessionHasNoErrors();

        $this->assertSame(1, PesanPengawas::count());
    }

    // Pesan yang tiba selagi kartu terbuka tidak ikut tertandai, karena
    // pengawas belum melihatnya.
    public function test_mengerti_menandai_pesan_sampai_yang_tampil(): void
    {
        $lain = $this->ruang('Ruang Segera', today()->setTime(9, 20), 'terjadwal');

        $this->kirimKeRuang($this->sesi, 'Pesan pertama.');
        $this->kirimKeRuang($lain, 'Pesan ruang lain.');
        $this->kirimKeRuang($this->sesi, 'Pesan kedua.');

        $pertama = PesanPengawas::where('isi', 'Pesan pertama.')->sole();

        $this->actingAs($this->guru)->postJson($this->alamatBaca(), ['sampai' => $pertama->id])->assertNoContent();

        $this->assertNotNull($pertama->fresh()->dibaca_pada);
        $this->assertSame($this->guru->id, $pertama->fresh()->dibaca_oleh_id);
        $this->assertNull(PesanPengawas::where('isi', 'Pesan kedua.')->sole()->dibaca_pada);
        $this->assertNull(PesanPengawas::where('isi', 'Pesan ruang lain.')->sole()->dibaca_pada);

        $this->getJson($this->alamatPantau(ringkas: true))
            ->assertJsonCount(1, 'pesan')
            ->assertJsonPath('pesan.0.isi', 'Pesan kedua.');
    }

    public function test_operator_tidak_menandai_dibaca(): void
    {
        $this->kirimKeRuang($this->sesi, 'Halo.');

        $this->actingAs($this->operator)->postJson($this->alamatBaca(), ['sampai' => PesanPengawas::sole()->id])
            ->assertForbidden();

        $this->assertNull(PesanPengawas::sole()->dibaca_pada);
    }

    public function test_beranda_operator_menulis_ruang_yang_sudah_membaca(): void
    {
        $this->ruang('Ruang Segera', today()->setTime(9, 20), 'terjadwal');
        $this->actingAs($this->operator)->post('/pengawas/pesan', ['isi' => 'Jam ujian diundur 15 menit.']);

        $sebelum = KeadaanPeserta::penandaHariIni($this->operator->sekolah_id, denganJawaban: false);

        $this->actingAs($this->guru)->postJson($this->alamatBaca(), ['sampai' => PesanPengawas::max('id')]);

        $this->assertNotSame($sebelum, KeadaanPeserta::penandaHariIni($this->operator->sekolah_id, denganJawaban: false));

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(fn ($halaman) => $halaman
            ->where('ruangDijaga', 2)
            ->has('pesanPengawas', 1)
            ->where('pesanPengawas.0.isi', 'Jam ujian diundur 15 menit.')
            ->where('pesanPengawas.0.jam', '09:00')
            ->where('pesanPengawas.0.jumlah', 2)
            ->where('pesanPengawas.0.dibaca', 1)
            ->where('pesanPengawas.0.belum', ['Ruang Segera']));
    }

    public function test_pesan_satu_ruang_menyebut_pembacanya(): void
    {
        $this->kirimKeRuang($this->sesi, 'Halo.');
        $this->travel(5)->minutes();
        $this->actingAs($this->guru)->postJson($this->alamatBaca(), ['sampai' => PesanPengawas::sole()->id]);

        $this->actingAs($this->operator)->get('/pengawas')->assertInertia(fn ($halaman) => $halaman
            ->where('pesanPengawas.0.tujuan', 'Ruang 3')
            ->where('pesanPengawas.0.dibaca_oleh', 'Pengguna Uji')
            ->where('pesanPengawas.0.dibaca_jam', '09:05'));
    }

    // HP pengawas dikabari lewat notifikasi walaupun sedang membuka aplikasi
    // lain. Operator yang pernah membuka papan pantau tidak.
    public function test_notifikasi_hanya_ke_hp_pengawas(): void
    {
        $this->withoutDefer();

        config([
            'services.notifikasi.publik' => 'BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8',
            'services.notifikasi.rahasia' => 'yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw',
            'services.notifikasi.subjek' => 'https://ujian.contoh.sch.id',
        ]);

        Http::fake(['fcm.googleapis.com/*' => Http::response('', 201)]);

        foreach (['hp-pengawas' => $this->guru, 'laptop-operator' => $this->operator] as $alamat => $orang) {
            LanggananNotifikasi::create([
                'pengguna_id' => $orang->id,
                'sesi_id' => $this->sesi->id,
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$alamat,
                'kunci_p256dh' => 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4',
                'kunci_auth' => 'BTBZMqHH6r4Tts7J_aSIgg',
            ]);
        }

        $this->kirimKeRuang($this->sesi, 'Mohon segera buka sesi.');

        Http::assertSentCount(1);
        Http::assertSent(fn ($kiriman) => $kiriman->url() === 'https://fcm.googleapis.com/fcm/send/hp-pengawas');
    }

    private function kirimKeRuang(SesiUjian $sesi, string $isi): TestResponse
    {
        return $this->actingAs($this->operator)->post('/pengawas/sesi/'.$sesi->id.'/pesan', ['isi' => $isi]);
    }

    private function alamatPantau(bool $ringkas = false): string
    {
        return '/api/pengawas/sesi/'.$this->sesi->id.'/pantau'.($ringkas ? '?ringkas=1' : '');
    }

    private function alamatBaca(): string
    {
        return '/pengawas/sesi/'.$this->sesi->id.'/pesan/baca';
    }

    private function sekolah(): Sekolah
    {
        return Sekolah::findOrFail($this->guru->sekolah_id);
    }

    private function ruang(string $nama, Carbon $mulai, string $status, ?PaketUjian $paket = null): SesiUjian
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'ruangan' => $nama,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes(90),
            'status' => $status,
            'token' => $status === 'terjadwal' ? null : '135792',
        ]);

        if ($paket !== null) {
            $sesi->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
        }

        return $sesi;
    }

    private function ruangSekolahLain(): void
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahun = TahunAjaran::create(['sekolah_id' => $sekolah->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);

        SesiUjian::create([
            'tahun_ajaran_id' => $tahun->id,
            'nama' => 'Ruang Tetangga',
            'ruangan' => 'Ruang Tetangga',
            'jadwal_mulai' => today()->setTime(8, 30),
            'jadwal_selesai' => today()->setTime(10, 0),
            'status' => 'berjalan',
            'token' => '246810',
        ]);
    }
}
