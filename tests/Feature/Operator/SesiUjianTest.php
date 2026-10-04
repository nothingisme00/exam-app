<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Satu sesi berarti satu ruang pada satu waktu, bukan satu kelas. Ruang di
// sekolah ini diisi campuran beberapa kelas seperti pola UNBK.
class SesiUjianTest extends TestCase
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

    public function test_panitia_membuat_sesi_untuk_satu_ruang(): void
    {
        $this->actingAs($this->panitia)->post('/operator/sesi', [
            'nama' => 'UAS Ganjil Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'pengawas_id' => $this->guru->id,
            'jadwal_mulai' => '2026-12-01 07:30',
            'jadwal_selesai' => '2026-12-01 09:00',
        ])->assertRedirect();

        $sesi = SesiUjian::firstOrFail();

        $this->assertSame('terjadwal', $sesi->status);
        $this->assertSame($this->tahun->id, $sesi->tahun_ajaran_id);
        $this->assertNull($sesi->token, 'Token baru terbit saat pengawas membuka sesi.');
    }

    // Pengawas dipasang lewat link. Menyimpan jadwal tidak boleh mengosongkan
    // atau mengganti pengawas yang sudah membuka link itu.
    public function test_menyimpan_jadwal_tidak_mengubah_pengawas(): void
    {
        $sesi = $this->buatSesi();
        $sesi->forceFill(['pengawas_id' => $this->guru->id])->save();

        $this->actingAs($this->panitia)->put('/operator/sesi/'.$sesi->id, [
            'nama' => 'Nama baru',
            'ruangan' => $sesi->ruangan,
            'pengawas_id' => null,
            'jadwal_mulai' => $sesi->jadwal_mulai->format('Y-m-d H:i'),
            'jadwal_selesai' => $sesi->jadwal_selesai->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama baru', $sesi->fresh()->nama);
        $this->assertSame($this->guru->id, $sesi->fresh()->pengawas_id);
    }

    public function test_jadwal_selesai_harus_sesudah_jadwal_mulai(): void
    {
        $this->actingAs($this->panitia)->post('/operator/sesi', [
            'nama' => 'Sesi terbalik',
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => '2026-12-01 09:00',
            'jadwal_selesai' => '2026-12-01 07:30',
        ])->assertSessionHasErrors('jadwal_selesai');

        $this->assertSame(0, SesiUjian::count());
    }

    public function test_satu_ruang_tidak_boleh_dipakai_dua_sesi_pada_jam_yang_sama(): void
    {
        $isian = [
            'nama' => 'UAS Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => '2026-12-01 07:30',
            'jadwal_selesai' => '2026-12-01 09:00',
        ];

        $this->actingAs($this->panitia)->post('/operator/sesi', $isian);

        $this->actingAs($this->panitia)
            ->post('/operator/sesi', [...$isian, 'nama' => 'Sesi kembar'])
            ->assertSessionHasErrors('ruangan');

        $this->assertSame(1, SesiUjian::count());
    }

    public function test_satu_ruang_diisi_dua_kelas_dengan_paket_berbeda(): void
    {
        $sesi = $this->buatSesi();
        $paketSatu = $this->paketTerkunci('Paket DKV');
        $paketDua = $this->paketTerkunci('Paket TKJ');

        $dkv = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);
        $tkj = $this->isiKelas($this->buatKelas('XII TKJ 1'), ['Budi Pratama']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paketSatu->id,
            'siswa_id' => collect($dkv)->pluck('id')->all(),
        ])->assertSessionHas('berhasil');

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paketDua->id,
            'siswa_id' => collect($tkj)->pluck('id')->all(),
        ])->assertSessionHas('berhasil');

        $this->assertSame(3, $sesi->peserta()->count());
        $this->assertSame(2, $sesi->peserta()->where('paket_id', $paketSatu->id)->count());
        $this->assertSame(1, $sesi->peserta()->where('paket_id', $paketDua->id)->count());
    }

    public function test_hanya_paket_terkunci_yang_bisa_dipakai(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => [$siswa[0]->id],
        ])->assertSessionHasErrors('paket_id');

        $this->assertSame(0, $sesi->peserta()->count());
    }

    public function test_siswa_yang_sama_tidak_ditempatkan_dua_kali(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->paketTerkunci('Paket DKV');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);
        $kirim = ['paket_id' => $paket->id, 'siswa_id' => [$siswa[0]->id]];

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', $kirim);
        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', $kirim)
            ->assertSessionHas('pesan');

        $this->assertSame(1, $sesi->peserta()->count());
    }

    public function test_layar_sesi_mengelompokkan_peserta_menurut_paket(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->paketTerkunci('Paket DKV');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => collect($siswa)->pluck('id')->all(),
        ]);

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/SesiRinci')
                ->has('kelompok', 1)
                ->where('kelompok.0.paket', 'Paket DKV')
                ->has('kelompok.0.peserta', 2)
        );
    }

    // Layar memperingatkan paket yang diberikan ke kelas yang bukan tujuannya.
    // Dasarnya kelas tujuan yang dipilih guru saat membuat paket.
    public function test_tiap_paket_membawa_kelas_tujuannya(): void
    {
        $sesi = $this->buatSesi();
        $this->paketTerkunci('Paket DKV')->kelas()->attach($this->kelas->id);
        $this->buatKelas('XII TKJ 1');

        $this->actingAs($this->panitia)->get('/operator/sesi/'.$sesi->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('paket.0.kelas_ids', [$this->kelas->id])
        );
    }

    public function test_peserta_bisa_dikeluarkan_selama_belum_mengerjakan(): void
    {
        $sesi = $this->buatSesi();
        $paket = $this->paketTerkunci('Paket DKV');
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/'.$sesi->id.'/peserta', [
            'paket_id' => $paket->id,
            'siswa_id' => [$siswa[0]->id],
        ]);

        $peserta = $sesi->peserta()->firstOrFail();

        $this->actingAs($this->panitia)
            ->delete('/operator/sesi/'.$sesi->id.'/peserta/'.$peserta->id)
            ->assertSessionHas('berhasil');

        $this->assertSame(0, $sesi->peserta()->count());
    }

    // Jalur pendek sejak 4 Oktober 2026. Sekolah berpikir per ujian, bukan per
    // sesi, jadi satu kiriman membuat sesinya sekaligus pesertanya.
    public function test_jadwalkan_ujian_membuat_sesi_beserta_pesertanya(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'ruangan' => 'Ruang 1',
            'jadwal_mulai' => '2026-12-01 07:30',
            'siswa_id' => collect($siswa)->pluck('id')->all(),
        ])->assertSessionHas('berhasil');

        $sesi = SesiUjian::firstOrFail();

        $this->assertSame('Ruang 1', $sesi->ruangan);
        $this->assertSame(2, $sesi->peserta()->count());
        // Jam selesai dari durasi paket, 90 menit, bukan diisi operator.
        $this->assertSame('2026-12-01 09:00', $sesi->jadwal_selesai->format('Y-m-d H:i'));
    }

    // Satu ruang hanya punya satu token, jadi paket kedua di ruang dan jam yang
    // sama menumpang sesi yang sudah ada.
    public function test_jadwalkan_di_ruang_dan_jam_yang_sama_menumpang_sesi_yang_ada(): void
    {
        $dkv = $this->paketTerkunci('Paket DKV');
        $tkj = $this->paketTerkunci('Paket TKJ');

        $kelasTkj = $this->buatKelas('XII TKJ 1');
        $dkv->kelas()->attach($this->kelas->id);
        $tkj->kelas()->attach($kelasTkj->id);

        $isian = ['ruangan' => 'Ruang 1', 'jadwal_mulai' => '2026-12-01 07:30'];

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            ...$isian,
            'paket_id' => $dkv->id,
            'siswa_id' => collect($this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']))->pluck('id')->all(),
        ]);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            ...$isian,
            'paket_id' => $tkj->id,
            'siswa_id' => collect($this->isiKelas($kelasTkj, ['Budi Pratama']))->pluck('id')->all(),
        ])->assertSessionHas('berhasil');

        $this->assertSame(1, SesiUjian::count());

        $sesi = SesiUjian::firstOrFail();

        $this->assertSame(3, $sesi->peserta()->count());
        $this->assertSame(2, $sesi->peserta()->where('paket_id', $dkv->id)->count());
    }

    public function test_paket_yang_belum_terkunci_tidak_bisa_dijadwalkan(): void
    {
        $paket = $this->buatPaketDraf(['nama' => 'Masih draf']);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'ruangan' => 'Ruang 1',
            'jadwal_mulai' => '2026-12-01 07:30',
            'siswa_id' => [$siswa[0]->id],
        ])->assertSessionHasErrors('paket_id');

        $this->assertSame(0, SesiUjian::count());
    }

    // Kelas yang dibagi dua ruang tidak boleh tergandakan, jadi layarnya tahu
    // siapa yang sudah dijadwalkan untuk paket itu.
    public function test_layar_jadwalkan_membawa_kelas_tujuan_dan_siswa_yang_sudah_dijadwalkan(): void
    {
        $paket = $this->paketTerkunci('UAS Matematika');
        $paket->kelas()->attach($this->kelas->id);
        $siswa = $this->isiKelas($this->kelas, ['Ahmad Fauzi', 'Siti Rahma']);

        $this->actingAs($this->panitia)->post('/operator/sesi/jadwalkan', [
            'paket_id' => $paket->id,
            'ruangan' => 'Ruang 1',
            'jadwal_mulai' => '2026-12-01 07:30',
            'siswa_id' => [$siswa[0]->id],
        ]);

        $this->actingAs($this->panitia)->get('/operator/sesi/jadwalkan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/JadwalkanUjian')
                ->where('paket.0.durasi_menit', 90)
                ->has('paket.0.kelas.0.siswa', 2)
                ->has('paket.0.sudah_dijadwalkan', 1)
                ->where('paket.0.sudah_dijadwalkan.0', $siswa[0]->id)
                ->where('ruangan.0', 'Ruang 1')
        );
    }

    private function buatSesi(): SesiUjian
    {
        return SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'jadwal_mulai' => now()->addDay(),
            'jadwal_selesai' => now()->addDay()->addHours(2),
        ]);
    }

    private function paketTerkunci(string $nama): PaketUjian
    {
        $paket = $this->buatPaketDraf([
            'nama' => $nama,
            'status' => 'terkunci',
            'dikunci_pada' => now(),
        ]);

        [$soal] = $this->isiBankSoal(1, 'Aljabar');
        $paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);

        return $paket;
    }

    private function buatKelas(string $nama): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'tingkat' => 12,
        ]);
    }

    private function isiKelas(Kelas $kelas, array $nama): array
    {
        $siswa = [];

        foreach ($nama as $nomor => $satu) {
            $akun = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $satu,
                'identitas' => '005'.$kelas->id.$nomor,
                'kata_sandi' => 'rahasia123',
            ]);

            $kelas->siswa()->attach($akun->id, ['nomor_absen' => $nomor + 1]);
            $siswa[] = $akun;
        }

        return $siswa;
    }
}
