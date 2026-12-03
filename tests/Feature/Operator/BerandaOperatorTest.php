<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Support\BerandaOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Beranda operator berupa papan paket yang hanya berisi urusan soal,
// keputusan pemilik produk 27 September 2026.
class BerandaOperatorTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        $siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => '0051234567',
            'kata_sandi' => 'rahasia123',
        ]);
        $this->kelas->siswa()->attach($siswa->id, ['nomor_absen' => 1]);
    }

    private function beranda(): array
    {
        return BerandaOperator::untuk($this->guru->sekolah_id);
    }

    public function test_pita_data_induk_hanya_muncul_kalau_ada_yang_kurang(): void
    {
        $this->assertNull($this->beranda()['kurangDataInduk']);

        $this->guru->update(['aktif' => false]);

        $this->assertSame('Belum ada akun guru.', $this->beranda()['kurangDataInduk']);
        $this->assertSame('/operator/staf', $this->beranda()['alamatDataInduk']);
    }

    // Tombol Atur data induk dulu selalu menuju Pengaturan, padahal mapel,
    // guru, dan siswa diisi di halamannya masing masing.
    public function test_tombol_data_induk_menuju_kekurangan_pertama(): void
    {
        $this->mapel->delete();
        $this->kelas->siswa()->detach();

        $beranda = $this->beranda();

        $this->assertSame('Belum ada mata pelajaran dan data siswa.', $beranda['kurangDataInduk']);
        $this->assertSame('/operator/mapel', $beranda['alamatDataInduk']);

        // Sekolah tanpa tahun ajaran mulai dari Pengaturan, karena kelas butuh
        // tahun ajaran aktif.
        $this->assertSame('/operator/pengaturan', BerandaOperator::untuk($this->guru->sekolah_id + 999)['alamatDataInduk']);
    }

    // Alur kerja di paling atas beranda, permintaan pemilik produk 12 November
    // 2026. Tiap langkah membawa status yang dibaca dari data.
    private function langkah(int $nomor): array
    {
        return $this->beranda()['alur'][$nomor - 1];
    }

    public function test_alur_kerja_tanpa_paket(): void
    {
        $this->assertCount(6, $this->beranda()['alur']);

        $this->assertTrue($this->langkah(1)['selesai']);
        $this->assertSame('/operator/mapel', $this->langkah(1)['alamat']);
        $this->assertFalse($this->langkah(2)['selesai']);
        $this->assertSame('Belum diatur', $this->langkah(2)['keterangan']);
        $this->assertFalse($this->langkah(3)['selesai']);
        $this->assertSame('Belum ada paket', $this->langkah(3)['keterangan']);
        $this->assertNull($this->langkah(6)['selesai']);
    }

    public function test_alur_kerja_data_induk_menyebut_yang_kurang(): void
    {
        $this->guru->update(['aktif' => false]);

        $this->assertFalse($this->langkah(1)['selesai']);
        $this->assertSame('Belum ada akun guru.', $this->langkah(1)['keterangan']);
        $this->assertSame('/operator/staf', $this->langkah(1)['alamat']);
    }

    // Siswa yang agamanya kosong diam diam tidak ikut ujian agama manapun,
    // permintaan pemilik produk 28 November 2026. Disebut hanya kalau sekolah
    // punya mapel agama, karena tanpa itu agama siswa tidak dipakai.
    public function test_agama_siswa_kosong_disebut_kalau_ada_mapel_agama(): void
    {
        // Siswa tanpa kelas tahun ini tidak dihitung.
        Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Lulusan Lama',
            'identitas' => '0059999999',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->assertNull($this->beranda()['kurangDataInduk']);

        Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam', 'agama' => 'Islam']);

        $this->assertFalse($this->langkah(1)['selesai']);
        $this->assertSame('1 siswa belum diisi agamanya.', $this->langkah(1)['keterangan']);
        $this->assertSame('/operator/siswa/impor', $this->langkah(1)['alamat']);

        // Kekurangan lain disebut lebih dulu dan tombolnya ke sana.
        $this->guru->update(['aktif' => false]);
        $this->assertSame('Belum ada akun guru. 1 siswa belum diisi agamanya.', $this->beranda()['kurangDataInduk']);
        $this->assertSame('/operator/staf', $this->beranda()['alamatDataInduk']);

        $this->guru->update(['aktif' => true]);
        Pengguna::where('nama', 'Siti Rahma')->update(['agama' => 'Islam']);

        $this->assertNull($this->beranda()['kurangDataInduk']);
        $this->assertTrue($this->langkah(1)['selesai']);
    }

    public function test_alur_kerja_mengikuti_paket_dan_ketentuan(): void
    {
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->addDays(3)->toDateString(),
            'jumlah_soal_ditulis' => 40,
        ]);
        $paket = $this->paket('UAS Matematika', ['status' => 'diajukan', 'jumlah_soal_ditulis' => 2], 2);

        $this->assertTrue($this->langkah(2)['selesai']);
        $this->assertFalse($this->langkah(3)['selesai']);
        $this->assertSame('1 menunggu diperiksa', $this->langkah(3)['keterangan']);

        $paket->update(['status' => 'terkunci']);

        $this->assertTrue($this->langkah(3)['selesai']);
        $this->assertFalse($this->langkah(4)['selesai']);
        $this->assertSame('1 paket belum dijadwalkan', $this->langkah(4)['keterangan']);
        $this->assertFalse($this->langkah(5)['selesai']);
    }

    // Tombol Buka langsung ke tindakannya, keputusan pemilik produk 3 Desember
    // 2026, bukan ke daftarnya.
    public function test_tombol_alur_langsung_ke_tindakannya(): void
    {
        $this->assertSame('/operator/setoran?atur=UTS', $this->langkah(2)['alamat']);
        $this->assertSame('/operator/paket', $this->langkah(3)['alamat']);
        $this->assertSame('/operator/sesi', $this->langkah(4)['alamat']);

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => now()->addDays(3)->toDateString(),
            'jumlah_soal_ditulis' => 2,
        ]);
        $lama = $this->paket('UAS Matematika', ['status' => 'diajukan', 'jumlah_soal_ditulis' => 2], 2);
        $baru = $this->paket('UAS Bahasa', ['status' => 'diajukan', 'jumlah_soal_ditulis' => 2], 2);

        $this->assertSame('/operator/setoran?atur=UAS', $this->langkah(2)['alamat']);
        // Urutan sama dengan daftar Paket ujian, terbaru dibuat paling atas.
        $this->assertSame('/operator/paket/'.$baru->id, $this->langkah(3)['alamat']);

        $lama->update(['status' => 'terkunci']);

        $this->assertSame('/operator/sesi/jadwalkan?paket='.$lama->id, $this->langkah(4)['alamat']);

        $tindakan = collect($this->beranda()['perluTindakan'])->keyBy('id');

        $this->assertSame('Disetujui, belum dijadwalkan', $tindakan[$lama->id]['alasan']);
        $this->assertSame('Jadwalkan', $tindakan[$lama->id]['tombol']);
        $this->assertSame('/operator/sesi/jadwalkan?paket='.$lama->id, $tindakan[$lama->id]['alamat']);
        $this->assertSame('/operator/paket/'.$baru->id, $tindakan[$baru->id]['alamat']);
    }

    public function test_paket_diajukan_dan_paket_tanpa_target_perlu_tindakan(): void
    {
        $diajukan = $this->paket('UTS Matematika', ['status' => 'diajukan', 'jumlah_soal_ditulis' => 2], 2);
        $tanpaTarget = $this->paket('Paket lama', [], 1);

        $tindakan = collect($this->beranda()['perluTindakan'])->keyBy('id');

        $this->assertSame('Menunggu diperiksa', $tindakan[$diajukan->id]['alasan']);
        $this->assertSame('Periksa', $tindakan[$diajukan->id]['tombol']);
        $this->assertSame('Belum ada target soal', $tindakan[$tanpaTarget->id]['alasan']);
    }

    // Paket yang kurang soal baru dianggap genting sesudah tenggat lewat.
    // Sebelum itu guru memang masih menulis.
    public function test_paket_kurang_soal_perlu_tindakan_hanya_sesudah_tenggat_lewat(): void
    {
        $kurang = $this->paket('UAS Matematika', ['jumlah_soal_ditulis' => 5], 2);

        $periode = PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->addDays(3)->toDateString(),
        ]);

        $this->assertSame([], $this->beranda()['perluTindakan']);

        $periode->update(['tenggat' => now()->subDays(2)->toDateString()]);

        $tindakan = $this->beranda()['perluTindakan'];

        $this->assertSame($kurang->id, $tindakan[0]['id']);
        $this->assertSame('2/5 soal · lewat tenggat 2 hari', $tindakan[0]['alasan']);
    }

    // Tenggat satu baris per jenis ujian. Dulu yang dibaca baris pertama saja,
    // jadi tenggat UTS yang lewat ikut menandai paket UAS.
    public function test_tenggat_lewat_dibaca_per_jenis_ujian(): void
    {
        $uts = $this->paket('UTS Matematika', ['jenis_ujian' => 'UTS', 'jumlah_soal_ditulis' => 5], 2);
        $this->paket('UAS Matematika', ['jumlah_soal_ditulis' => 5], 2);

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => now()->subDays(2)->toDateString(),
        ]);
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->addDays(10)->toDateString(),
        ]);

        $beranda = $this->beranda();

        $this->assertSame([$uts->id], array_column($beranda['perluTindakan'], 'id'));

        // Pil di judul menyebut tenggat terdekat yang belum lewat.
        $this->assertSame('UAS', $beranda['periode']['jenis_ujian']);
        $this->assertSame(10, $beranda['periode']['sisa_hari']);
    }

    // Soal yang melebihi target tidak ikut menaikkan kemajuan, kalau tidak
    // satu paket yang kelebihan menutupi paket lain yang masih kosong.
    public function test_ringkasan_menjumlahkan_soal_terhadap_target(): void
    {
        $this->paket('UTS Matematika', ['jumlah_soal_ditulis' => 2], 3);
        $this->paket('UAS Matematika', ['jumlah_soal_ditulis' => 4], 1);
        $this->paket('Paket lama', [], 5);

        $ringkasan = $this->beranda()['ringkasan'];

        $this->assertSame(3, $ringkasan['terkumpul']);
        $this->assertSame(6, $ringkasan['target']);
        $this->assertSame(3, $ringkasan['jumlah_paket']);
    }

    public function test_beranda_operator_membawa_papan_paket(): void
    {
        $this->paket('UTS Matematika', ['jumlah_soal_ditulis' => 2], 1)->kelas()->attach($this->kelas->id);
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/Beranda')
                ->has('paket', 1)
                ->where('paket.0.jumlah_soal', 1)
                ->where('paket.0.target', 2)
                ->where('paket.0.jumlah_peserta', 0)
                // Untuk grafik ringkasan dan kertas yang dihemat.
                ->where('paket.0.jenjang', PaketUjian::namaTingkat($this->kelas->tingkat))
                ->where('paket.0.siswa', 1)
                ->where('kurangDataInduk', null)
        );
    }

    // Perkiraan kertas lebih akurat sejak 21 November 2026: soal dikerjakan,
    // jumlah esai, siswa yang sudah mengumpulkan, dan siswa berbeda.
    public function test_beranda_membawa_dasar_perkiraan_kertas(): void
    {
        $paket = $this->paket('UTS Matematika', ['jumlah_soal_ditulis' => 3, 'jumlah_soal_dikerjakan' => 2], 2);
        $paket->kelas()->attach($this->kelas->id);
        $paket->soal()->first()->update(['jenis' => 'esai']);
        $this->paket('UAS Matematika', ['jumlah_soal_ditulis' => 3], 0)->kelas()->attach($this->kelas->id);

        $beranda = $this->beranda();
        $uts = collect($beranda['paket'])->firstWhere('id', $paket->id);

        $this->assertSame(2, $uts['dikerjakan']);
        $this->assertSame(1, $uts['esai']);
        $this->assertSame(0, $uts['selesai']);
        $this->assertSame(1, $beranda['ringkasan']['siswa'], 'Satu siswa di dua paket dihitung sekali.');
    }

    // Paket terbaru dibuat paling atas, permintaan pemilik produk 21 November
    // 2026. Paket kurang soal yang lewat tenggat tetap tertangkap di Perlu
    // tindakan, jadi di tabel ini ia tidak perlu naik.
    public function test_semua_paket_terbaru_dibuat_paling_atas(): void
    {
        $lama = $this->paket('UAS Matematika', ['jumlah_soal_ditulis' => 5], 2);
        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => now()->subDays(2)->toDateString(),
        ]);
        $tengah = $this->paket('Bahasa', ['status' => 'terkunci'], 1);
        $baru = $this->paket('Agama', ['status' => 'diajukan'], 1);

        $this->assertSame([$baru->id, $tengah->id, $lama->id], array_column($this->beranda()['paket'], 'id'));
    }

    private function paket(string $nama, array $ganti, int $jumlahSoal): PaketUjian
    {
        $paket = $this->buatPaketDraf(['nama' => $nama, ...$ganti]);

        foreach ($this->isiBankSoal($jumlahSoal, $nama) as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        return $paket;
    }
}
