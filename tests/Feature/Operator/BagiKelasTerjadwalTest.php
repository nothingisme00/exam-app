<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Kelas yang sudah terlanjur dijadwalkan di satu ruang dibagi ke ruang lain
// untuk semua jadwal yang belum dimulai sekaligus, keputusan pemilik produk 1
// Desember 2026. Perumpamaannya lembar daftar nama di pintu ruang: nama absen
// 16 ke atas dipindah ke pintu Lab 1 pada jam yang sama.
class BagiKelasTerjadwalTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    private Kelas $farmasi;

    private array $siswa;

    private PaketUjian $mtk;

    private PaketUjian $bin;

    private SesiUjian $senin;

    private SesiUjian $selasa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(9, 0));

        $this->siapkanGuru();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->farmasi = $this->buatKelas('X FARMASI A');
        $this->siswa = $this->isiKelas($this->farmasi, ['Ani', 'Budi', 'Citra', 'Dodi']);

        $this->mtk = $this->paketTerkunci('UAS Matematika');
        $this->bin = $this->paketTerkunci('UAS Bahasa Indonesia', ['mapel_id' => $this->mapelLain()->id]);

        $this->senin = $this->ruang('X FARMASI A', '2026-11-30 07:30', '2026-11-30 09:00', $this->mtk, $this->siswa);
        $this->selasa = $this->ruang('X FARMASI A', '2026-12-01 07:30', '2026-12-01 09:00', $this->bin, $this->siswa);
    }

    public function test_absen_sesudah_batas_pindah_di_semua_jadwal_yang_belum_dimulai(): void
    {
        $this->bagi($this->senin, 2, 'Lab 1')
            ->assertRedirect()
            ->assertSessionHas('berhasil', '2 siswa X FARMASI A pindah ke Lab 1 di 2 jadwal.');

        $this->assertSame(['Ani', 'Budi'], $this->isi($this->senin));
        $this->assertSame(['Ani', 'Budi'], $this->isi($this->selasa));

        $labSenin = $this->ruangDi('Lab 1', '2026-11-30 07:30');
        $labSelasa = $this->ruangDi('Lab 1', '2026-12-01 07:30');

        $this->assertSame(['Citra', 'Dodi'], $this->isi($labSenin));
        $this->assertSame(['Citra', 'Dodi'], $this->isi($labSelasa));

        // Jam salinan ruang asal, paketnya tetap, dan namanya ditulis server.
        $this->assertSame('2026-11-30 09:00', $labSenin->jadwal_selesai->format('Y-m-d H:i'));
        $this->assertSame('terjadwal', $labSenin->status);
        $this->assertSame('UAS · Lab 1 · 07:30', $labSenin->nama);
        $this->assertSame([$this->bin->id], $labSelasa->peserta()->pluck('paket_id')->unique()->values()->all());
    }

    public function test_jadwal_yang_sudah_dibuka_atau_lewat_tidak_disentuh(): void
    {
        $this->selasa->forceFill(['status' => 'berjalan', 'token' => '123456', 'token_dibuka_pada' => now()])->save();
        $kemarin = $this->ruang('X FARMASI A', '2026-11-24 07:30', '2026-11-24 09:00', $this->paketTerkunci('UTS Matematika', ['jenis_ujian' => 'UTS']), $this->siswa);

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHas('berhasil', '2 siswa X FARMASI A pindah ke Lab 1 di 1 jadwal.');

        $this->assertCount(4, $this->isi($this->selasa));
        $this->assertCount(4, $this->isi($kemarin));
        $this->assertSame(1, SesiUjian::where('ruangan', 'Lab 1')->count());
    }

    public function test_kelas_lain_di_ruang_ini_dan_ruang_lain_tidak_ikut(): void
    {
        $b = $this->buatKelas('X FARMASI B');
        $tamu = $this->isiKelas($b, ['Eka', 'Fajar', 'Gita']);
        foreach ($tamu as $orang) {
            $this->senin->peserta()->create(['siswa_id' => $orang->id, 'paket_id' => $this->mtk->id, 'status' => 'belum_masuk']);
        }

        $rabu = $this->ruang('Lab 2', '2026-12-02 07:30', '2026-12-02 09:00', $this->paketTerkunci('UAS IPA'), $this->siswa);

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHasNoErrors();

        $this->assertSame(['Ani', 'Budi', 'Eka', 'Fajar', 'Gita'], $this->isi($this->senin));
        $this->assertCount(4, $this->isi($rabu));
    }

    public function test_lab_yang_sudah_terjadwal_di_jam_itu_ditumpangi(): void
    {
        $lain = $this->buatKelas('XI DKV 1');
        $lab = $this->ruang('Lab 1', '2026-11-30 07:30', '2026-11-30 08:30', $this->paketTerkunci('UAS DKV'), $this->isiKelas($lain, ['Hana']));

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHasNoErrors();

        $this->assertSame(1, SesiUjian::where('ruangan', 'Lab 1')->where('jadwal_mulai', '2026-11-30 07:30')->count());
        $this->assertSame(['Citra', 'Dodi', 'Hana'], $this->isi($lab));
        $this->assertSame('09:00', $lab->fresh()->jadwal_selesai->format('H:i'));
    }

    public function test_ruang_tujuan_yang_dibuka_atau_bertumpuk_menolak_semuanya(): void
    {
        $lab = $this->ruang('Lab 1', '2026-12-01 07:30', '2026-12-01 09:00', $this->paketTerkunci('UAS DKV'), $this->isiKelas($this->buatKelas('XI DKV 1'), ['Hana']));
        $lab->forceFill(['status' => 'berjalan', 'token' => '123456', 'token_dibuka_pada' => now()])->save();

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHas('pesan');
        $this->assertCount(4, $this->isi($this->senin));

        $lab->forceFill(['jadwal_mulai' => '2026-12-01 08:00', 'jadwal_selesai' => '2026-12-01 09:30', 'status' => 'terjadwal', 'token' => null])->save();

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHas('pesan');
        $this->assertCount(4, $this->isi($this->senin));
        $this->assertSame(1, SesiUjian::where('ruangan', 'Lab 1')->count());
    }

    public function test_ruang_tujuan_ulangan_harian_ditolak(): void
    {
        $uh = $this->buatPaketDraf(['nama' => 'UH Matematika', 'jenis_ujian' => PaketUjian::ULANGAN, 'status' => 'terkunci', 'dikunci_pada' => now()]);
        $this->ruang('Lab 1', '2026-11-30 07:30', '2026-11-30 09:00', $uh, $this->isiKelas($this->buatKelas('XI DKV 1'), ['Hana']));

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHas('pesan');
        $this->assertCount(4, $this->isi($this->senin));
    }

    // Absen adalah baris buku absen seisi kelas, sama dengan Bagi kelas di
    // Jadwalkan ujian: nomor absen dulu, nomor kosong di akhir urut nama, dan
    // siswa yang tidak ada di ruang ini tetap terhitung.
    public function test_absen_dari_buku_absen_seisi_kelas(): void
    {
        $kelas = $this->buatKelas('X FARMASI C');
        [$satu, $dua, $tiga] = $this->isiKelas($kelas, ['Satu', 'Dua', 'Tiga']);
        $tanpa = $this->isiKelas($kelas, ['Zaki', 'Andi']);
        $kelas->siswa()->updateExistingPivot($tanpa[0]->id, ['nomor_absen' => null]);
        $kelas->siswa()->updateExistingPivot($tanpa[1]->id, ['nomor_absen' => null]);

        // Tiga tidak ada di ruang ini, tetapi tetap baris ketiga.
        $ruang = $this->ruang('X FARMASI C', '2026-11-30 10:00', '2026-11-30 11:30', $this->mtk, [$satu, $dua, ...$tanpa]);

        $this->bagi($ruang, 3, 'Lab 3', $kelas)->assertSessionHasNoErrors();

        $this->assertSame(['Dua', 'Satu'], $this->isi($ruang));
        $this->assertSame(['Andi', 'Zaki'], $this->isi($this->ruangDi('Lab 3', '2026-11-30 10:00')));
    }

    public function test_ruang_asal_yang_jadi_kosong_dihapus(): void
    {
        // Ujian agama: di ruang ini hanya Citra dan Dodi.
        $agama = $this->ruang('X FARMASI A', '2026-12-02 07:30', '2026-12-02 09:00', $this->paketTerkunci('UAS Agama'), [$this->siswa[2], $this->siswa[3]]);

        $this->bagi($agama, 2, 'Lab 1')->assertRedirect('/operator/sesi');

        $this->assertNull($agama->fresh());
        $this->assertSame(['Citra', 'Dodi'], $this->isi($this->ruangDi('Lab 1', '2026-12-02 07:30')));
        $this->assertSame(['Ani', 'Budi'], $this->isi($this->senin));
    }

    public function test_tujuan_sama_dan_batas_tanpa_siswa_sesudahnya_ditolak(): void
    {
        $this->bagi($this->senin, 2, ' x farmasi a ')->assertSessionHasErrors('tujuan');
        $this->bagi($this->senin, 4, 'Lab 1')->assertSessionHasErrors('batas');

        $this->assertCount(4, $this->isi($this->senin));
        $this->assertSame(0, SesiUjian::where('ruangan', 'Lab 1')->count());
    }

    public function test_jadwal_yang_sudah_dibuka_tidak_bisa_dipakai_membagi(): void
    {
        $this->senin->forceFill(['status' => 'berjalan', 'token' => '123456', 'token_dibuka_pada' => now()])->save();

        $this->bagi($this->senin, 2, 'Lab 1')->assertSessionHas('pesan');

        $this->assertCount(4, $this->isi($this->selasa));
    }

    public function test_rinci_jadwal_memuat_pratinjau_bagi_saat_diminta(): void
    {
        $alamat = '/operator/sesi/'.$this->senin->id;
        $versi = $this->actingAs($this->operator)->get($alamat)->viewData('page')['version'];

        $props = $this->actingAs($this->operator)->get($alamat, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $versi,
            'X-Inertia-Partial-Component' => 'Operator/SesiRinci',
            'X-Inertia-Partial-Data' => 'bagi',
        ])->assertOk()->json('props');

        $this->assertArrayHasKey('bagi', $props);
        $this->assertSame([['id' => $this->farmasi->id, 'nama' => 'X FARMASI A', 'jumlah' => 4]], $props['bagi']['kelas']);
        $this->assertSame([$this->senin->id, $this->selasa->id], array_column($props['bagi']['jadwal'], 'id'));
        $this->assertSame('Senin, 30 November', $props['bagi']['jadwal'][0]['hari']);
        $this->assertSame(
            ['kelas_id' => $this->farmasi->id, 'absen' => 4, 'mapel' => 'Bahasa Indonesia'],
            collect($props['bagi']['jadwal'][1]['siswa'])->sortBy('absen')->last(),
        );
    }

    private function bagi(SesiUjian $sesi, int $batas, string $tujuan, ?Kelas $kelas = null)
    {
        return $this->actingAs($this->operator)
            ->from('/operator/sesi/'.$sesi->id)
            ->post('/operator/sesi/'.$sesi->id.'/bagi', [
                'kelas_id' => ($kelas ?? $this->farmasi)->id,
                'batas' => $batas,
                'tujuan' => $tujuan,
            ]);
    }

    private function ruang(string $ruangan, string $mulai, string $selesai, PaketUjian $paket, array $siswa): SesiUjian
    {
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $ruangan,
            'ruangan' => $ruangan,
            'jadwal_mulai' => $mulai,
            'jadwal_selesai' => $selesai,
        ]);

        foreach ($siswa as $orang) {
            $sesi->peserta()->create(['siswa_id' => $orang->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
        }

        return $sesi;
    }

    private function ruangDi(string $ruangan, string $mulai): SesiUjian
    {
        return SesiUjian::where('ruangan', $ruangan)->where('jadwal_mulai', $mulai)->firstOrFail();
    }

    private function isi(SesiUjian $sesi): array
    {
        return $sesi->peserta()->join('pengguna', 'pengguna.id', '=', 'peserta_ujian.siswa_id')
            ->orderBy('pengguna.nama')->pluck('pengguna.nama')->all();
    }

    private function paketTerkunci(string $nama, array $ganti = []): PaketUjian
    {
        $paket = $this->buatPaketDraf(['nama' => $nama, 'status' => 'terkunci', 'dikunci_pada' => now(), ...$ganti]);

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
            'tingkat' => 10,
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
                'identitas' => 'b'.$kelas->id.'x'.$nomor.substr(md5($satu), 0, 4),
                'kata_sandi' => 'rahasia123',
            ]);

            $kelas->siswa()->attach($akun->id, ['nomor_absen' => $nomor + 1]);
            $siswa[] = $akun;
        }

        return $siswa;
    }
}
