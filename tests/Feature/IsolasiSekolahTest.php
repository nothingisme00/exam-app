<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\KolomNilai;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\Stimulus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Jaring untuk pemisahan data antar sekolah. Pemeriksaannya ditulis tangan di
// tiap controller, jadi satu controller baru yang lupa memeriksa langsung jadi
// pintu ke data sekolah lain. Setiap alamat berparameter model ditembak dengan
// data sekolah tetangga, dan semuanya harus ditolak tanpa mengubah apapun.
//
// Menambah alamat baru berparameter model berarti menambah satu baris di
// larik alamat di bawah.
class IsolasiSekolahTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private const TABEL = [
        'pengguna', 'tahun_ajaran', 'mapel', 'kelas', 'anggota_kelas', 'paket_kelas',
        'paket_ujian', 'paket_soal', 'soal', 'pilihan_soal', 'stimulus',
        'sesi_ujian', 'peserta_ujian', 'jawaban', 'buka_kembali', 'log_audit',
        'buku_nilai', 'kolom_nilai', 'nilai_harian', 'nilai_buku', 'nilai_rapor', 'rapor_siswa', 'ekskul_siswa',
        'pesan_pengawas',
    ];

    private PaketUjian $draf;

    private BukuNilai $buku;

    private KolomNilai $kolom;

    private Stimulus $cerita;

    private Pengguna $operatorTetangga;

    private Pengguna $guruTetangga;

    protected function setUp(): void
    {
        parent::setUp();

        // Sekolah korban lengkap dengan paket terkunci, sesi, dan peserta.
        $this->siapkanSesi();
        $this->draf = $this->buatPaketDraf(['nama' => 'Paket draf']);
        $this->draf->soal()->attach($this->soalPaket[0]->id, ['urutan' => 1, 'bobot' => 1]);
        $this->cerita = $this->draf->stimulus()->create(['teks' => 'Bacaan pendek.']);

        // Buku nilai yang sudah dikirim, di kelas yang wali kelasnya guru itu.
        $this->kelas->update(['wali_kelas_id' => $this->guru->id]);
        $this->buku = BukuNilai::create([
            'sekolah_id' => $this->guru->sekolah_id, 'kelas_id' => $this->kelas->id,
            'mapel_id' => $this->mapel->id, 'guru_id' => $this->guru->id,
            'dikirim_tengah_pada' => now(),
        ]);
        $this->kolom = $this->buku->kolom()->create(['nama' => 'Harian 1', 'urutan' => 1]);

        $tetangga = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);

        $this->operatorTetangga = $this->akunTetangga($tetangga, Peran::Operator, 'operator-tetangga');
        $this->guruTetangga = $this->akunTetangga($tetangga, Peran::Guru, 'guru-tetangga');
    }

    public function test_operator_sekolah_lain_ditolak_di_semua_alamat_operator(): void
    {
        $sesi = $this->sesi->id;

        $this->tembak($this->operatorTetangga, [
            ['get', "/operator/kartu/{$this->kelas->id}"],
            ['put', "/operator/kelas/{$this->kelas->id}"],
            ['delete', "/operator/kelas/{$this->kelas->id}"],
            ['put', "/operator/mapel/{$this->mapel->id}"],
            ['put', "/operator/mapel/{$this->mapel->id}/jenjang"],
            ['delete', "/operator/mapel/{$this->mapel->id}"],
            ['get', "/operator/paket/{$this->draf->id}"],
            ['put', "/operator/paket/{$this->draf->id}"],
            ['delete', "/operator/paket/{$this->draf->id}"],
            ['post', "/operator/paket/{$this->draf->id}/kunci"],
            ['post', "/operator/paket/{$this->draf->id}/kembalikan"],
            ['post', "/operator/paket/{$this->draf->id}/buang-jawaban"],
            ['get', "/operator/paket/{$this->draf->id}/unduh/pg"],
            ['get', "/operator/hasil/{$this->paket->id}/cetak"],
            ['get', "/operator/hasil/{$this->paket->id}/unduh"],
            ['get', "/operator/sesi/{$sesi}"],
            ['put', "/operator/sesi/{$sesi}"],
            ['delete', "/operator/sesi/{$sesi}"],
            ['post', "/operator/sesi/{$sesi}/peserta"],
            ['delete', "/operator/sesi/{$sesi}/peserta/{$this->peserta->id}"],
            ['post', "/operator/sesi/{$sesi}/bagi"],
            ['put', "/operator/siswa/{$this->siswa->id}"],
            ['delete', "/operator/siswa/{$this->siswa->id}"],
            ['put', "/operator/siswa/{$this->siswa->id}/kata-sandi"],
            ['get', "/operator/staf/{$this->guru->id}"],
            ['put', "/operator/staf/{$this->guru->id}"],
            ['put', "/operator/staf/{$this->guru->id}/kata-sandi"],
            ['put', "/operator/tahun-ajaran/{$this->tahun->id}"],
            ['delete', "/operator/tahun-ajaran/{$this->tahun->id}"],
            ['post', "/operator/tahun-ajaran/{$this->tahun->id}/aktifkan"],
            ['post', "/operator/rapor/lepaskan/{$this->buku->id}"],
        ]);
    }

    public function test_guru_sekolah_lain_ditolak_di_semua_alamat_guru(): void
    {
        $draf = $this->draf->id;
        $terkunci = $this->paket->id;
        $soal = $this->soalPaket[0]->id;
        $ulangan = $this->buatPaketDraf(['nama' => 'UH Aljabar', 'jenis_ujian' => 'UH'])->id;

        $this->tembak($this->guruTetangga, [
            ['get', "/guru/paket/{$ulangan}/jadwal"],
            ['post', "/guru/paket/{$ulangan}/jadwal"],
            ['delete', "/guru/paket/{$ulangan}/jadwal/{$this->sesi->id}"],
            ['put', "/guru/paket/{$ulangan}/tampilkan-nilai"],
            ['get', "/guru/paket/{$draf}"],
            ['put', "/guru/paket/{$draf}"],
            ['put', "/guru/paket/{$draf}/kkm"],
            ['post', "/guru/paket/{$draf}/salin"],
            ['delete', "/guru/paket/{$draf}"],
            ['post', "/guru/paket/{$draf}/ajukan"],
            ['get', "/guru/paket/{$draf}/bank"],
            ['post', "/guru/paket/{$draf}/bank"],
            ['post', "/guru/paket/{$draf}/cerita"],
            ['post', "/guru/paket/{$draf}/cerita/{$this->cerita->id}"],
            ['delete', "/guru/paket/{$draf}/cerita/{$this->cerita->id}"],
            ['post', "/guru/paket/{$draf}/impor"],
            ['post', "/guru/paket/{$draf}/soal"],
            ['post', "/guru/paket/{$draf}/soal/{$soal}"],
            ['delete', "/guru/paket/{$draf}/soal/{$soal}"],
            ['post', "/guru/paket/{$draf}/soal/{$soal}/salin"],
            ['post', "/guru/paket/{$draf}/kembalikan-soal"],
            ['put', "/guru/paket/{$draf}/susun"],
            ['get', "/guru/paket/{$draf}/unggah"],
            ['post', "/guru/paket/{$draf}/unggah"],
            ['get', "/guru/paket/{$draf}/unduh/pg"],
            ['get', "/guru/hasil/{$terkunci}/rekap"],
            ['get', "/guru/hasil/{$terkunci}/unduh"],
            ['get', "/guru/hasil/{$terkunci}/cetak"],
            ['post', "/guru/hasil/{$terkunci}/rilis"],
            ['post', "/guru/hasil/{$terkunci}/perbaiki-kunci"],
            ['get', "/guru/hasil/{$terkunci}/koreksi"],
            ['get', "/guru/hasil/{$terkunci}/koreksi/{$soal}"],
            ['post', "/guru/hasil/{$terkunci}/koreksi/{$soal}"],
            ['get', "/guru/hasil/{$terkunci}/peserta/{$this->peserta->id}"],
            ['get', "/guru/nilai/{$this->buku->id}"],
            ['put', "/guru/nilai/{$this->buku->id}/aturan"],
            ['post', "/guru/nilai/{$this->buku->id}/kolom"],
            ['put', "/guru/nilai/{$this->buku->id}/kolom/{$this->kolom->id}"],
            ['delete', "/guru/nilai/{$this->buku->id}/kolom/{$this->kolom->id}"],
            ['post', "/guru/nilai/{$this->buku->id}/isi"],
            ['post', "/guru/nilai/{$this->buku->id}/capaian"],
            ['post', "/guru/nilai/{$this->buku->id}/kirim"],
            ['get', "/guru/rapor/{$this->kelas->id}"],
            ['get', "/guru/rapor/{$this->kelas->id}/cetak"],
            ['post', "/guru/rapor/{$this->kelas->id}/kembalikan/{$this->buku->id}"],
            ['put', "/guru/rapor/{$this->kelas->id}/siswa/{$this->siswa->id}"],
        ]);
    }

    // Operator dipakai di sini karena wewenang pengawasnya paling luas, yaitu
    // semua ruang di sekolahnya sendiri.
    public function test_operator_sekolah_lain_ditolak_di_semua_alamat_pengawas(): void
    {
        $sesi = $this->sesi->id;
        $peserta = $this->peserta->id;

        $this->tembak($this->operatorTetangga, [
            ['get', "/pengawas/sesi/{$sesi}"],
            ['post', "/pengawas/sesi/{$sesi}/buka"],
            ['post', "/pengawas/sesi/{$sesi}/tutup"],
            ['post', "/pengawas/sesi/{$sesi}/pulihkan"],
            ['post', "/operator/simulasi/ruang/{$sesi}/pulihkan"],
            ['post', "/pengawas/sesi/{$sesi}/link"],
            ['get', "/pengawas/sesi/{$sesi}/daftar-hadir"],
            ['get', "/pengawas/sesi/{$sesi}/daftar-hadir/semua-hari"],
            ['postJson', "/pengawas/sesi/{$sesi}/notifikasi"],
            ['post', "/pengawas/sesi/{$sesi}/pesan"],
            ['postJson', "/pengawas/sesi/{$sesi}/pesan/baca"],
            ['getJson', "/api/pengawas/sesi/{$sesi}/pantau"],
            ['postJson', "/api/pengawas/peserta/{$peserta}/izinkan-masuk-ulang"],
            ['postJson', "/api/pengawas/peserta/{$peserta}/buka-kembali"],
            ['postJson', "/api/pengawas/peserta/{$peserta}/kumpulkan"],
            ['getJson', "/pengawas/peserta/{$peserta}/pindah"],
            ['postJson', "/pengawas/peserta/{$peserta}/pindah"],
        ]);
    }

    private function akunTetangga(Sekolah $sekolah, Peran $peran, string $identitas): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => $peran,
            'nama' => 'Orang Tetangga',
            'identitas' => $identitas,
            'kata_sandi' => 'rahasia123',
        ]);
    }

    // Ditolak berarti 403 atau 404, dan isi database sekolah korban tidak boleh
    // berubah. Dulu pengalihan dengan kesalahan isian ikut dianggap ditolak,
    // jadi controller baru yang memeriksa isian sebelum memeriksa sekolah
    // lolos dari jaring ini. Audit 9 Oktober 2026.
    private function tembak(Pengguna $penyerang, array $alamat): void
    {
        $sebelum = $this->potret();

        foreach ($alamat as [$cara, $tujuan]) {
            $balasan = $this->actingAs($penyerang)->{$cara}($tujuan);

            $this->assertContains(
                $balasan->status(),
                [403, 404],
                strtoupper($cara).' '.$tujuan.' tidak ditolak, balasannya '.$balasan->status().'.',
            );
        }

        $this->assertSame($sebelum, $this->potret(), 'Ada data sekolah lain yang berubah.');
    }

    private function potret(): array
    {
        return collect(self::TABEL)
            ->mapWithKeys(fn (string $tabel) => [$tabel => DB::table($tabel)->orderBy(DB::raw('1'))->get()->toJson()])
            ->all();
    }
}
