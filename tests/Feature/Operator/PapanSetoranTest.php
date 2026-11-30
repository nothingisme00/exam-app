<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\Sekolah;
use App\Models\SesiUjian;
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

    // Untuk perkiraan kertas yang dihemat di bawah batang kemajuan.
    public function test_tagihan_membawa_jumlah_siswa_kelas_tujuan(): void
    {
        $paket = $this->paketDenganTarget('UTS Matematika', 5);
        $paket->kelas()->attach($this->kelas->id);
        $this->kelas->siswa()->attach($this->buatAkun(Peran::Siswa, 'siti1')->id);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tagihan.0.siswa', 1)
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

    // Paket terbaru dibuat paling atas, permintaan pemilik produk 21 November
    // 2026. Menambah soal tidak menaikkan paketnya. Dulu belum setor di atas.
    public function test_paket_terbaru_dibuat_paling_atas_apapun_statusnya(): void
    {
        $dibuat = [];

        foreach ([2, 0, 1, 2, 0, 1] as $nomor => $jumlah) {
            $paket = $this->paketDenganTarget('Paket '.$nomor, 2);
            $this->isiPaket($paket, $jumlah);
            $dibuat[] = $paket->id;
        }

        // Soal baru di paket yang paling lama tidak membuatnya naik.
        $this->isiPaket(PaketUjian::find($dibuat[1]), 1);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where(
                'tagihan',
                fn ($tagihan) => collect($tagihan)->pluck('id')->all() === array_reverse($dibuat),
            )
        );
    }

    public function test_paket_yang_disetujui_operator_ditandai(): void
    {
        $diajukan = $this->paketDenganTarget('Diajukan', 2);
        $diajukan->update(['status' => 'diajukan']);
        $terkunci = $this->paketDenganTarget('Terkunci', 2);
        $terkunci->update(['status' => 'terkunci']);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where(
                'tagihan',
                fn ($tagihan) => collect($tagihan)->pluck('disetujui', 'id')->all() === [$terkunci->id => true, $diajukan->id => false],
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

    // Keputusan pemilik produk 17 November 2026: ketentuan boleh diterapkan ke
    // paket yang sudah ada, kalau operator memilihnya saat menyimpan.
    public function test_tanpa_terapkan_paket_lama_tidak_berubah(): void
    {
        $paket = $this->buatPaketDraf(['jumlah_soal_ditulis' => 30, 'jumlah_soal_dikerjakan' => 25]);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 40])->assertSessionHas('berhasil');

        $this->assertSame(30, $paket->fresh()->jumlah_soal_ditulis);
    }

    public function test_terapkan_mengubah_paket_draf_dan_diajukan_jenis_itu_saja(): void
    {
        $draf = $this->buatPaketDraf(['jumlah_soal_ditulis' => 30, 'jumlah_soal_dikerjakan' => 25]);
        $diajukan = $this->buatPaketDraf(['status' => 'diajukan', 'jumlah_soal_ditulis' => 2]);
        $this->isiPaket($diajukan, 3);
        $uts = $this->buatPaketDraf(['jenis_ujian' => 'UTS', 'jumlah_soal_ditulis' => 30]);
        $tahunLain = TahunAjaran::create(['sekolah_id' => $this->guru->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        $lama = $this->buatPaketDraf(['tahun_ajaran_id' => $tahunLain->id, 'jumlah_soal_ditulis' => 30]);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 3, 'jumlah_soal_dikerjakan' => 2, 'durasi_menit' => 60, 'terapkan' => true])
            ->assertSessionHas('berhasil', 'Ketentuan tersimpan. 2 paket ikut berubah.');

        foreach ([$draf, $diajukan] as $paket) {
            $paket->refresh();
            $this->assertSame([3, 2, 60], [$paket->jumlah_soal_ditulis, $paket->jumlah_soal_dikerjakan, $paket->durasi_menit]);
        }

        $this->assertSame('diajukan', $diajukan->status);
        $this->assertSame(30, $uts->fresh()->jumlah_soal_ditulis);
        $this->assertSame(30, $lama->fresh()->jumlah_soal_ditulis);
    }

    public function test_terkunci_yang_soalnya_cukup_tetap_terkunci_dan_bobotnya_dihitung_ulang(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'jumlah_soal_ditulis' => 4]);
        $this->isiPaket($paket, 4);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 4, 'jumlah_soal_dikerjakan' => 2, 'terapkan' => true]);

        $paket->refresh();
        $this->assertSame('terkunci', $paket->status);
        $this->assertSame(2, $paket->jumlah_soal_dikerjakan);
        $this->assertEquals([50, 50, 50, 50], $paket->soal()->pluck('paket_soal.bobot')->map(fn ($bobot) => (float) $bobot)->all());
    }

    public function test_paket_yang_soalnya_jadi_kurang_dikembalikan_ke_guru(): void
    {
        $terkunci = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'disetujui_oleh' => $this->panitia->id]);
        $this->isiPaket($terkunci, 3);
        $diajukan = $this->buatPaketDraf(['status' => 'diajukan']);
        $this->isiPaket($diajukan, 3);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 5, 'terapkan' => true])
            ->assertSessionHas('pesan', 'Ketentuan tersimpan. 2 paket ikut berubah. 2 paket dikembalikan ke guru karena soalnya belum cukup.');

        foreach ([$terkunci, $diajukan] as $paket) {
            $paket->refresh();
            $this->assertSame('draf', $paket->status);
            $this->assertNull($paket->dikunci_pada);
            $this->assertNull($paket->disetujui_oleh);
            $this->assertSame('Ketentuan UAS berubah. Tulis 5 soal dulu, baru 3.', $paket->catatan_panitia);
            $this->assertTrue($paket->dikembalikan(), 'Guru mendapat pop up dikembalikan.');
        }
    }

    public function test_paket_yang_ruangnya_sudah_dibuka_tidak_disentuh(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'jumlah_soal_ditulis' => 3]);
        $this->isiPaket($paket, 3);
        $sesi = $this->jadwalkan($paket, 'Ruang 3', now()->addDay(), 120);
        $sesi->update(['status' => 'berjalan', 'token' => '123456', 'token_dibuka_pada' => now()]);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paketLama.UAS', ['ikut' => 0, 'dilewati' => 1, 'beda' => 0])
        );

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 10, 'terapkan' => true])
            ->assertSessionHas('berhasil', 'Ketentuan tersimpan. 0 paket ikut berubah.');

        $paket->refresh();
        $this->assertSame('terkunci', $paket->status);
        $this->assertSame(3, $paket->jumlah_soal_ditulis);
    }

    // Keputusan pemilik produk 30 November 2026: paket yang sudah dijadwalkan
    // tetapi ruangnya belum dibuka ikut berubah, dan jam selesai ruangnya ikut.
    public function test_paket_terjadwal_yang_belum_dibuka_ikut_berubah_beserta_jam_selesai_ruang(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'tingkat' => 12, 'durasi_menit' => 30, 'jumlah_soal_ditulis' => 3]);
        $this->isiPaket($paket, 3);
        $mulai = now()->addDay()->setTime(12, 30);
        $sesi = $this->jadwalkan($paket, 'XII TLM', $mulai, 30);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paketLama.UAS', ['ikut' => 1, 'dilewati' => 0, 'beda' => 0])
        );

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 3, 'durasi_per_tingkat' => ['12' => 90], 'terapkan' => true])
            ->assertSessionHas('berhasil', 'Ketentuan tersimpan. 1 paket ikut berubah.');

        $this->assertSame(90, $paket->fresh()->durasi_menit);
        $this->assertSame('terkunci', $paket->fresh()->status);
        $this->assertSame('14:00', $sesi->fresh()->jadwal_selesai->format('H:i'));
    }

    // Kartu Terapkan juga muncul kalau ketentuannya sudah benar tetapi masih
    // ada paket yang angkanya berbeda, jadi operator tidak perlu mengganti
    // angka lalu mengembalikannya.
    public function test_paket_yang_angkanya_sudah_sama_tidak_dihitung_beda(): void
    {
        PeriodeSetoran::create(['tahun_ajaran_id' => $this->tahun->id, 'jenis_ujian' => 'UAS', 'tenggat' => '2026-12-01', 'jumlah_soal_ditulis' => 3, 'durasi_menit' => 60, 'durasi_per_tingkat' => ['12' => 90]]);
        $this->buatPaketDraf(['tingkat' => 12, 'durasi_menit' => 90, 'jumlah_soal_ditulis' => 3]);
        $this->buatPaketDraf(['tingkat' => 10, 'durasi_menit' => 30, 'jumlah_soal_ditulis' => 3]);

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paketLama.UAS', ['ikut' => 2, 'dilewati' => 0, 'beda' => 1])
        );
    }

    public function test_ruang_berisi_ujian_lain_selesai_ikut_ujian_paling_lama(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'tingkat' => 12, 'durasi_menit' => 90, 'jumlah_soal_ditulis' => 3]);
        $this->isiPaket($paket, 3);
        $lain = $this->buatPaketDraf(['jenis_ujian' => 'UTS', 'status' => 'terkunci', 'dikunci_pada' => now(), 'durasi_menit' => 60]);
        $sesi = $this->jadwalkan($paket, 'Ruang 3', now()->addDay()->setTime(7, 30), 90);
        $sesi->peserta()->create(['siswa_id' => $this->buatAkun(Peran::Siswa, 'siswa9')->id, 'paket_id' => $lain->id]);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 3, 'durasi_per_tingkat' => ['12' => 30], 'terapkan' => true]);

        $this->assertSame(30, $paket->fresh()->durasi_menit);
        $this->assertSame('08:30', $sesi->fresh()->jadwal_selesai->format('H:i'));
    }

    public function test_paket_terjadwal_yang_bentrok_atau_soalnya_kurang_tidak_ikut(): void
    {
        $bentrok = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'tingkat' => 12, 'durasi_menit' => 30, 'jumlah_soal_ditulis' => 3]);
        $this->isiPaket($bentrok, 3);
        $mulai = now()->addDay()->setTime(12, 30);
        $sesi = $this->jadwalkan($bentrok, 'XII TLM', $mulai, 30);
        $susulan = SesiUjian::create(['tahun_ajaran_id' => $this->tahun->id, 'nama' => 'Susulan', 'ruangan' => 'XII TLM', 'jadwal_mulai' => $mulai->copy()->addHour(), 'jadwal_selesai' => $mulai->copy()->addHours(2)]);

        $kurang = $this->buatPaketDraf(['status' => 'terkunci', 'dikunci_pada' => now(), 'tingkat' => 11, 'durasi_menit' => 30, 'jumlah_soal_ditulis' => 2]);
        $this->isiPaket($kurang, 2);
        $this->jadwalkan($kurang, 'XI TLM', $mulai, 30);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 3, 'durasi_menit' => 30, 'durasi_per_tingkat' => ['12' => 90], 'terapkan' => true])
            ->assertSessionHas('pesan', fn (string $pesan) => str_starts_with($pesan, 'Ketentuan tersimpan. 0 paket ikut berubah. 2 paket yang sudah dijadwalkan tidak ikut.')
                && str_contains($pesan, 'XII TLM sudah dipakai jam 13:30'));

        $this->assertSame(30, $bentrok->fresh()->durasi_menit);
        $this->assertSame('13:00', $sesi->fresh()->jadwal_selesai->format('H:i'));
        $this->assertSame('terkunci', $kurang->fresh()->status);
        $this->assertSame(2, $kurang->fresh()->jumlah_soal_ditulis);
        $this->assertNotNull($susulan->fresh());
    }

    public function test_durasi_kosong_tidak_menghapus_durasi_paket(): void
    {
        $paket = $this->buatPaketDraf(['durasi_menit' => 90]);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 20, 'terapkan' => true]);

        $this->assertSame(90, $paket->fresh()->durasi_menit);
        $this->assertSame(20, $paket->fresh()->jumlah_soal_ditulis);
    }

    // Keputusan pemilik produk 17 November 2026: durasi boleh berbeda per
    // jenjang. Jenjang yang tidak diisi ikut durasi umum.
    public function test_durasi_per_jenjang_tersimpan_dan_isian_kosong_dibuang(): void
    {
        $this->simpanKetentuan([
            'jumlah_soal_ditulis' => 20,
            'durasi_menit' => 45,
            'durasi_per_tingkat' => ['10' => '', '11' => 30],
        ])->assertSessionHas('berhasil');

        $periode = PeriodeSetoran::firstOrFail();

        $this->assertSame(['11' => 30], $periode->durasi_per_tingkat);
        $this->assertSame(45, $periode->durasiUntuk(10));
        $this->assertSame(30, $periode->durasiUntuk(11));
        $this->assertSame(45, $periode->durasiUntuk(null));

        $this->actingAs($this->panitia)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('periode.0.durasi_per_tingkat', ['11' => 30])
                ->where('jenjang', [['tingkat' => 12, 'nama' => 'Kelas XII']])
        );
    }

    public function test_durasi_per_jenjang_yang_semua_kosong_disimpan_kosong(): void
    {
        $this->simpanKetentuan(['durasi_menit' => 45, 'durasi_per_tingkat' => ['11' => '']]);

        $this->assertNull(PeriodeSetoran::firstOrFail()->durasi_per_tingkat);
    }

    public function test_jenjang_dan_durasi_di_luar_batas_ditolak(): void
    {
        $this->simpanKetentuan(['durasi_per_tingkat' => ['6' => 30]])->assertSessionHasErrors('durasi_per_tingkat');
        $this->simpanKetentuan(['durasi_per_tingkat' => ['11' => 2]])->assertSessionHasErrors('durasi_per_tingkat.11');

        $this->assertSame(0, PeriodeSetoran::count());
    }

    public function test_terapkan_memberi_durasi_sesuai_jenjang_paket(): void
    {
        $sepuluh = $this->buatPaketDraf(['tingkat' => 10]);
        $sebelas = $this->buatPaketDraf(['tingkat' => 11]);
        $tanpaJenjang = $this->buatPaketDraf(['tingkat' => null]);

        $this->simpanKetentuan([
            'jumlah_soal_ditulis' => 20,
            'durasi_menit' => 45,
            'durasi_per_tingkat' => ['11' => 30],
            'terapkan' => true,
        ])->assertSessionHas('berhasil', 'Ketentuan tersimpan. 3 paket ikut berubah.');

        $this->assertSame(45, $sepuluh->fresh()->durasi_menit);
        $this->assertSame(30, $sebelas->fresh()->durasi_menit);
        $this->assertSame(45, $tanpaJenjang->fresh()->durasi_menit);
    }

    public function test_durasi_umum_kosong_tetap_mengisi_jenjang_yang_ditulis(): void
    {
        $sepuluh = $this->buatPaketDraf(['tingkat' => 10, 'durasi_menit' => 90]);
        $sebelas = $this->buatPaketDraf(['tingkat' => 11, 'durasi_menit' => 90]);

        $this->simpanKetentuan(['jumlah_soal_ditulis' => 20, 'durasi_per_tingkat' => ['11' => 30], 'terapkan' => true]);

        $this->assertSame(90, $sepuluh->fresh()->durasi_menit);
        $this->assertSame(30, $sebelas->fresh()->durasi_menit);
    }

    private function simpanKetentuan(array $isian)
    {
        return $this->actingAs($this->panitia)->post('/operator/setoran', [
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
            ...$isian,
        ]);
    }

    private function jadwalkan(PaketUjian $paket, string $ruangan, $mulai, int $menit): SesiUjian
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS '.$ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $mulai->copy()->addMinutes($menit),
        ]);
        $sesi->peserta()->create(['siswa_id' => $this->buatAkun(Peran::Siswa, 'siswa'.$paket->id)->id, 'paket_id' => $paket->id]);

        return $sesi;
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
