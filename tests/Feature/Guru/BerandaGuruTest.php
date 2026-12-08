<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Beranda guru mengikuti gambar contoh pemilik produk 4 Desember 2026: satu
// kartu paket berisi lima langkah dan tiga angka, Langkah berikutnya, empat
// angka, dan kalender yang menulis satu baris per ujian, bukan per ruang.
class BerandaGuruTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Jam tetap, supaya jadwal tidak jatuh ke hari yang salah.
        $this->travelTo('2026-11-25 09:00:00');
        $this->siapkanSesi();
        $this->paket->forceFill(['nama' => 'UAS - Matematika - Kelas XII', 'jumlah_soal_ditulis' => 3])->save();
    }

    private function props(): array
    {
        $hasil = null;

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) use (&$hasil) {
                $hasil = $halaman->toArray()['props'];
            }
        );

        return $hasil;
    }

    private function kartu(int $id): array
    {
        return collect($this->props()['paket']['daftar'])->firstWhere('id', $id);
    }

    private function keadaan(array $kartu): array
    {
        return array_column($kartu['langkah'], 'keadaan');
    }

    // Satu siswa baru di kelas baru, ditempatkan di ruang baru pada jam yang
    // sama dengan ruang dari siapkanSesi.
    private function ruangLain(string $namaKelas, ?PaketUjian $paket = null): SesiUjian
    {
        $kelas = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $namaKelas,
            'tingkat' => 12,
        ]);
        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siswa '.$namaKelas,
            'identitas' => '00599'.random_int(10000, 99999),
            'kata_sandi' => 'rahasia123',
        ]);
        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => 1]);

        $ruang = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'Ruang '.$namaKelas,
            'ruangan' => $namaKelas,
            'jadwal_mulai' => $this->sesi->jadwal_mulai,
            'jadwal_selesai' => $this->sesi->jadwal_selesai,
            'status' => 'terjadwal',
        ]);
        $ruang->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => ($paket ?? $this->paket)->id]);

        return $ruang;
    }

    public function test_kalender_satu_baris_per_ujian_dengan_jam_dan_nama_singkat(): void
    {
        $this->ruangLain('XII DKV 2');
        $this->ruangLain('XII TKJ 1');

        $ujian = collect($this->props()['tanggal'])->where('teks', 'UAS MTK Kelas XII')->values();

        $this->assertCount(1, $ujian);
        $this->assertSame('08:50', $ujian[0]['jam']);
        $this->assertSame('3 kelas', $ujian[0]['keterangan']);
    }

    public function test_kartu_paket_menulis_judul_singkat_dan_jadwal(): void
    {
        $kartu = $this->kartu($this->paket->id);

        $this->assertSame('Ujian Akhir Semester · Kelas XII', $kartu['label']);
        $this->assertSame('Matematika', $kartu['judul']);
        $this->assertSame('UAS MTK Kelas XII', $kartu['singkat']);
        $this->assertSame('25 Nov, 08:50 · 1 kelas · 3 soal', $kartu['meta']);
    }

    public function test_nama_yang_diketik_sendiri_dipakai_utuh(): void
    {
        $this->paket->forceFill(['nama' => 'Ujian Matematika Akhir'])->save();
        $kartu = $this->kartu($this->paket->id);

        $this->assertSame('Ujian Matematika Akhir', $kartu['judul']);
        $this->assertSame('Ujian Matematika Akhir', $kartu['singkat']);
    }

    public function test_langkah_paket_draf_berhenti_di_draf(): void
    {
        $draf = $this->buatPaketDraf(['nama' => 'UTS - Matematika - Kelas XII', 'jenis_ujian' => 'UTS', 'jumlah_soal_ditulis' => 10]);
        $kartu = $this->kartu($draf->id);

        $this->assertSame(['sekarang', 'belum', 'belum', 'belum', 'belum', 'belum'], $this->keadaan($kartu));
        $this->assertSame('0/10 soal', $kartu['langkah'][0]['keterangan']);
        $this->assertSame('Belum dikirim', $kartu['langkah'][1]['keterangan']);
    }

    public function test_langkah_selama_ujian_berlangsung(): void
    {
        $kartu = $this->kartu($this->paket->id);

        $this->assertSame(['selesai', 'selesai', 'sekarang', 'belum', 'belum', 'belum'], $this->keadaan($kartu));
        $this->assertSame('25 Nov, 08:50', $kartu['langkah'][2]['keterangan']);
        $this->assertNull($kartu['angka']['rata_rata']);
    }

    public function test_langkah_menunggu_rilis_dan_angkanya(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 68.8125])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        $kartu = $this->kartu($this->paket->id);

        $this->assertSame(['selesai', 'selesai', 'selesai', 'selesai', 'sekarang', 'belum'], $this->keadaan($kartu));
        $this->assertSame('Tanpa esai', $kartu['langkah'][3]['keterangan']);
        $this->assertSame('Menunggu Anda', $kartu['langkah'][4]['keterangan']);
        $this->assertEquals(68.81, $kartu['angka']['rata_rata']);
        $this->assertSame(1, $kartu['angka']['dikumpulkan']);
        $this->assertSame(1, $kartu['angka']['peserta']);
        $this->assertSame(0, $kartu['angka']['esai_belum']);
        $this->assertSame('/guru/hasil/'.$this->paket->id.'/rekap', $kartu['alamat']);

        $this->peserta->forceFill(['dirilis' => true])->save();

        $this->assertSame(['selesai', 'selesai'], array_slice($this->keadaan($this->kartu($this->paket->id)), 4));
    }

    public function test_esai_yang_belum_dikoreksi_menahan_langkah_esai(): void
    {
        $esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 10,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);
        $this->paket->soal()->attach($esai->id, ['urutan' => 9, 'bobot' => 10]);
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();

        $kartu = $this->kartu($this->paket->id);

        $this->assertSame('sekarang', $this->keadaan($kartu)[3]);
        $this->assertSame('1 menunggu', $kartu['langkah'][3]['keterangan']);
        $this->assertSame(1, $kartu['angka']['esai_belum']);

        Jawaban::create(['peserta_id' => $this->peserta->id, 'soal_id' => $esai->id, 'skor' => 7, 'versi_lokal' => 1]);

        $this->assertSame('selesai', $this->keadaan($this->kartu($this->paket->id))[3]);
    }

    // Paket yang tampil pertama adalah paket milik Langkah berikutnya.
    public function test_paket_pertama_milik_pekerjaan_pertama(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 80])->save();
        $this->sesi->forceFill(['status' => 'ditutup'])->save();
        $this->buatPaketDraf(['nama' => 'UTS - Matematika - Kelas XII', 'jenis_ujian' => 'UTS']);

        $props = $this->props();

        $this->assertSame('rilis', $props['pekerjaan'][0]['jenis']);
        $this->assertSame($this->paket->id, $props['paket']['daftar'][0]['id']);
    }

    public function test_angka_hanya_milik_guru_beserta_kode_mapel(): void
    {
        $lain = $this->buatPaketDraf(['nama' => 'UTS Fisika', 'status' => 'terkunci']);
        $ruang = $this->ruangLain('XII DKV 2', $lain);
        $ruang->peserta()->create(['siswa_id' => $this->siswa->id, 'paket_id' => $lain->id]);
        $this->buatPaketDraf(['nama' => 'Milik guru lain', 'dibuat_oleh' => $this->buatAkun(Peran::Guru, 'rina')->id]);

        // Siti ikut dua paket, jadi siswanya dua: Siti dan siswa XII DKV 2.
        $this->assertSame(['paket' => 2, 'soal' => 3, 'siswa' => 2, 'mapel' => ['MTK']], $this->props()['angka']);
    }

    public function test_hari_ini_ditulis_server(): void
    {
        $this->assertSame('Rabu, 25 November 2026', $this->props()['hariIni']);
    }
// Gambar contoh 8 Desember 2026: rekap per kelas urut rata-rata terendah,
    // dan Di bawah KKM hanya kalau paketnya ber-KKM.
    public function test_rekap_per_kelas_dan_di_bawah_kkm(): void
    {
        $this->paket->forceFill(['kkm' => 75])->save();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 60])->save();
        $ruang = $this->ruangLain('XII DKV 2');
        $ruang->peserta()->first()->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 90])->save();

        $kartu = $this->kartu($this->paket->id);

        $this->assertSame(75, $kartu['angka']['kkm']);
        $this->assertSame(1, $kartu['angka']['di_bawah_kkm']);
        $this->assertSame([$this->kelas->nama, 'XII DKV 2'], array_column($kartu['kelas'], 'nama'));
        $this->assertSame([1, 0], array_column($kartu['kelas'], 'di_bawah_kkm'));
        $this->assertEquals([60, 90], array_column($kartu['kelas'], 'rata_rata'));
        $this->assertSame('/guru/hasil/'.$this->paket->id.'/rekap', $kartu['rekap']);

        $this->paket->forceFill(['kkm' => null])->save();
        $kartu = $this->kartu($this->paket->id);

        $this->assertNull($kartu['angka']['di_bawah_kkm']);
        $this->assertNull($kartu['kelas'][0]['di_bawah_kkm']);
    }

    public function test_aktivitas_terbaru_disusun_dari_data_paket(): void
    {
        $this->paket->forceFill(['diajukan_pada' => '2026-11-19 10:00:00', 'dikunci_pada' => '2026-11-20 10:00:00'])->save();

        $aktivitas = $this->props()['aktivitas'];

        $this->assertSame(['Ujian dilaksanakan', 'Paket ujian disetujui', 'Paket dikirim ke operator'], array_column($aktivitas, 'judul'));
        $this->assertSame('UAS MTK Kelas XII · 1 kelas', $aktivitas[0]['isi']);
    }

    public function test_ujian_berikutnya_hanya_yang_belum_mulai(): void
    {
        $this->assertSame([], $this->props()['berikutnya']);

        $this->travelTo('2026-11-25 07:00:00');
        $berikutnya = $this->props()['berikutnya'];

        $this->assertSame('UAS MTK Kelas XII', $berikutnya[0]['judul']);
        $this->assertSame('1 kelas', $berikutnya[0]['isi']);
    }

    // KKM bisa diubah guru pembuatnya kapan saja, juga sesudah diujikan.
    public function test_kkm_diubah_guru_pembuatnya_saja(): void
    {
        $this->actingAs($this->guru)->put('/guru/paket/'.$this->paket->id.'/kkm', ['kkm' => 75])->assertSessionHasNoErrors();
        $this->assertSame(75, $this->paket->fresh()->kkm);

        $this->actingAs($this->guru)->put('/guru/paket/'.$this->paket->id.'/kkm', ['kkm' => 101])->assertSessionHasErrors('kkm');
        $this->actingAs($this->guru)->put('/guru/paket/'.$this->paket->id.'/kkm', ['kkm' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->paket->fresh()->kkm);

        $lain = $this->buatAkun(Peran::Guru, 'rina');
        $this->actingAs($lain)->put('/guru/paket/'.$this->paket->id.'/kkm', ['kkm' => 50])->assertNotFound();
    }
}
