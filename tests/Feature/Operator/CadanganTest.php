<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\Soal;
use App\Support\CadanganSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;
use ZipArchive;

class CadanganTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private const SANDI = 'rahasia-cadangan';

    private const LOGO = 'logo/01ARZ3NDEKTSV4RRFFQ69G5FAV.webp';

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operasi');

        $this->siswa->update(['kata_sandi_kartu' => 'k7m2pq9x']);
        $gambar = 'soal/'.hash('sha256', 'isi gambar').'.webp';
        Storage::disk('public')->put($gambar, 'isi gambar');
        Storage::disk('public')->put(self::LOGO, 'logo');
        $this->soalPaket[0]->update(['gambar' => $gambar]);
        $this->guru->sekolah->update(['tampilan' => ['logo' => self::LOGO, 'warna' => 'hijau']]);

        $pilihan = $this->pilihanBenar($this->soalPaket[0]);
        $this->peserta->update([
            'status' => 'dikumpulkan',
            'nilai' => 80,
            'soal_terpilih' => collect($this->soalPaket)->pluck('id')->all(),
        ]);
        DB::table('jawaban')->insert([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $this->soalPaket[0]->id,
            'pilihan_ids' => '{'.$pilihan.'}',
        ]);
        $this->peserta->bukaKembali()->create([
            'alasan' => 'hp_mati',
            'tambahan_menit' => 5,
            'jawaban_beku' => [['soal_id' => $this->soalPaket[0]->id, 'pilihan_ids' => [$pilihan]]],
        ]);
        DB::table('log_audit')->insert([
            'sekolah_id' => $this->guru->sekolah_id,
            'aktor_id' => $this->guru->id,
            'aksi' => 'buka_kembali',
            'obyek_tipe' => 'peserta_ujian',
            'obyek_id' => $this->peserta->id,
        ]);
    }

    private function unduh(Pengguna $operator): string
    {
        $balasan = $this->actingAs($operator)->post('/operator/cadangan/unduh', [
            'kata_sandi' => self::SANDI,
            'kata_sandi_confirmation' => self::SANDI,
        ]);

        $balasan->assertOk();

        // Disalin, karena berkas aslinya dihapus sesudah terkirim.
        $salinan = tempnam(sys_get_temp_dir(), 'uji');
        copy($balasan->baseResponse->getFile()->getPathname(), $salinan);

        return $salinan;
    }

    private function periksa(Pengguna $operator, string $berkas, string $sandi = self::SANDI)
    {
        return $this->actingAs($operator)->post('/operator/cadangan/periksa', [
            'berkas' => new UploadedFile($berkas, 'cadangan.zip', 'application/zip', null, true),
            'kata_sandi' => $sandi,
        ]);
    }

    private function sekolahBaru(): Pengguna
    {
        $sekolah = Sekolah::create(['nama' => 'SMK Baru', 'aktif' => true]);

        return Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Operator,
            'nama' => 'Operator Baru',
            'identitas' => 'opbaru',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    public function test_cadangan_dipulihkan_utuh_ke_sekolah_kosong(): void
    {
        $berkas = $this->unduh($this->operator);
        $asal = $this->guru->sekolah_id;
        $jumlahAsal = Soal::where('sekolah_id', $asal)->count();
        $gambar = $this->soalPaket[0]->gambar;
        Storage::disk('public')->delete([$gambar, self::LOGO]);

        $baru = $this->sekolahBaru();
        $this->periksa($baru, $berkas)->assertSessionHasNoErrors();
        $this->assertFalse(CadanganSekolah::hasilPeriksa($baru->sekolah)['sah']);

        $this->actingAs($baru)->post('/operator/cadangan/pulihkan')->assertSessionHas('berhasil');

        $tujuan = $baru->sekolah_id;
        $siswa = Pengguna::where('sekolah_id', $tujuan)->where('peran', 'siswa')->sole();
        $this->assertSame('Siti Rahma', $siswa->nama);
        $this->assertSame('k7m2pq9x', $siswa->kata_sandi_kartu);
        $this->assertSame($jumlahAsal, Soal::where('sekolah_id', $tujuan)->count());

        $peserta = PesertaUjian::where('siswa_id', $siswa->id)->sole();
        $soalBaru = Soal::where('sekolah_id', $tujuan)->pluck('id')->sort()->values()->all();
        $this->assertEquals(80, $peserta->nilai);
        $this->assertSame($soalBaru, collect($peserta->soal_terpilih)->sort()->values()->all());

        // Jawaban menunjuk pilihan soal sekolah baru, bukan sekolah asal.
        $jawaban = DB::table('jawaban')->where('peserta_id', $peserta->id)->sole();
        $pilihan = (int) trim($jawaban->pilihan_ids, '{}');
        $this->assertSame($jawaban->soal_id, DB::table('pilihan_soal')->where('id', $pilihan)->value('soal_id'));
        $this->assertTrue((bool) DB::table('pilihan_soal')->where('id', $pilihan)->value('benar'));
        $this->assertContains($jawaban->soal_id, $soalBaru);

        $beku = $peserta->bukaKembali()->sole()->jawaban_beku;
        $this->assertSame($jawaban->soal_id, $beku[0]['soal_id']);
        $this->assertSame([$pilihan], $beku[0]['pilihan_ids']);
        $this->assertSame($peserta->id, DB::table('log_audit')->where('sekolah_id', $tujuan)->value('obyek_id'));

        // Operator yang memulihkan tetap dirinya, dan gambar tersalin lagi.
        $this->assertSame(self::LOGO, $baru->sekolah->fresh()->tampilan['logo']);
        Storage::disk('public')->assertExists([$gambar, self::LOGO]);
        $this->assertSame($jumlahAsal, Soal::where('sekolah_id', $asal)->count());
        $this->assertNull(CadanganSekolah::hasilPeriksa($baru->sekolah));
    }

    public function test_menimpa_sekolah_sendiri_kembali_ke_keadaan_lama(): void
    {
        $berkas = $this->unduh($this->operator);
        $this->peserta->update(['nilai' => 10]);
        Mapel::create(['sekolah_id' => $this->guru->sekolah_id, 'kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);
        $audit = DB::table('log_audit')->count();

        $this->periksa($this->operator, $berkas)->assertSessionHasNoErrors();
        $this->assertTrue(CadanganSekolah::hasilPeriksa($this->operator->sekolah)['sah']);

        // Ruang yang masih berjalan menahan pemulihan.
        $this->actingAs($this->operator)->post('/operator/cadangan/pulihkan')
            ->assertSessionHas('pesan', 'Masih ada ruang ujian yang berjalan. Tutup dulu ruangnya, baru pulihkan.');

        $this->sesi->update(['status' => 'ditutup']);
        $this->actingAs($this->operator)->post('/operator/cadangan/pulihkan')->assertSessionHas('berhasil');

        $sekolah = $this->guru->sekolah_id;
        $this->assertEquals(80, PesertaUjian::whereRelation('siswa', 'sekolah_id', $sekolah)->sole()->nilai);
        $this->assertFalse(Mapel::where('sekolah_id', $sekolah)->where('kode', 'BIN')->exists());
        $this->assertNotNull($this->operator->fresh());
        $this->assertSame($audit, DB::table('log_audit')->count());
        $this->assertFileExists(CadanganSekolah::jalurSebelumPulih($this->operator->sekolah));
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $berkas = $this->unduh($this->operator);

        $this->periksa($this->sekolahBaru(), $berkas, 'bukan-sandinya')
            ->assertSessionHasErrors(['berkas' => 'Kata sandi salah, atau berkas ini bukan cadangan data sekolah.']);
    }

    public function test_berkas_sekolah_lain_tidak_boleh_menimpa_sekolah_berisi(): void
    {
        $baru = $this->sekolahBaru();
        $this->periksa($baru, $this->unduh($this->operator))->assertSessionHasNoErrors();
        $this->actingAs($baru)->post('/operator/cadangan/pulihkan');

        // Sekolah baru sekarang berisi. Berkas sekolah asal tetap ditolak.
        $this->periksa($baru, $this->unduh($this->operator))->assertSessionHasNoErrors();
        $this->actingAs($baru)->post('/operator/cadangan/pulihkan')
            ->assertSessionHas('pesan', 'Berkas ini dari sekolah atau server lain, jadi hanya bisa dipulihkan ke sekolah yang masih kosong.');

        $this->assertSame(1, Pengguna::where('sekolah_id', $baru->sekolah_id)->where('peran', 'siswa')->count());
    }

    public function test_berkas_server_lain_hanya_ke_sekolah_kosong(): void
    {
        $berkas = $this->unduh($this->operator);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->periksa($this->operator, $berkas)->assertSessionHasNoErrors();
        $this->assertFalse(CadanganSekolah::hasilPeriksa($this->operator->sekolah)['sah']);
    }

    public function test_isi_berkas_yang_diedit_tidak_menembus_penjaga(): void
    {
        $berkas = $this->unduh($this->operator);

        // Orang yang tahu kata sandinya menambah superadmin, jalur berkas yang
        // keluar folder, dan tanda tangan yang menunjuk berkas lain.
        $zip = new ZipArchive;
        $zip->open($berkas);
        $zip->setPassword(self::SANDI);
        $pengguna = $zip->getFromName('data/pengguna.ndjson');
        $manifest = json_decode($zip->getFromName('manifest.json'), true);

        $pengguna .= json_encode([
            'id' => 999999, 'sekolah_id' => 1, 'peran' => 'superadmin', 'nama' => 'Penyusup',
            'identitas' => 'penyusup', 'kata_sandi' => 'x', 'aktif' => true,
        ])."\n";
        $manifest['sidik']['pengguna'] = hash('sha256', $pengguna);
        $manifest['sekolah']['tampilan']['ttd_kepala'] = '../../.env';

        foreach (['data/pengguna.ndjson' => $pengguna, 'manifest.json' => json_encode($manifest), 'berkas/public/../jahat.webp' => 'x'] as $nama => $isi) {
            $zip->addFromString($nama, $isi);
            $zip->setEncryptionName($nama, ZipArchive::EM_AES_256, self::SANDI);
        }

        $zip->close();

        $baru = $this->sekolahBaru();
        $this->periksa($baru, $berkas)->assertSessionHasNoErrors();
        $this->actingAs($baru)->post('/operator/cadangan/pulihkan')->assertSessionHas('berhasil');

        $this->assertFalse(Pengguna::where('identitas', 'penyusup')->exists());
        $this->assertArrayNotHasKey('ttd_kepala', $baru->sekolah->fresh()->tampilan);
        $this->assertFalse(File::exists(dirname(Storage::disk('public')->path('soal')).'/../jahat.webp'));
    }

    public function test_operator_latihan_tidak_punya_cadangan(): void
    {
        $latihan = Sekolah::create(['nama' => 'Latihan', 'aktif' => true, 'latihan_untuk_id' => $this->guru->sekolah_id]);
        $operator = Pengguna::create([
            'sekolah_id' => $latihan->id, 'peran' => Peran::Operator, 'nama' => 'Operator Latihan',
            'identitas' => 'oplatihan', 'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($operator)->get('/operator/cadangan')->assertNotFound();
        $this->actingAs($operator)->post('/operator/cadangan/unduh', [
            'kata_sandi' => self::SANDI, 'kata_sandi_confirmation' => self::SANDI,
        ])->assertNotFound();
    }

    public function test_unduh_tetap_bisa_saat_langganan_habis(): void
    {
        $this->operator->sekolah->update(['berlangganan_sampai' => now()->subDay()]);

        $this->unduh($this->operator);
    }

    public function test_kata_sandi_wajib_diketik_dua_kali_sama(): void
    {
        $this->actingAs($this->operator)->post('/operator/cadangan/unduh', [
            'kata_sandi' => self::SANDI,
            'kata_sandi_confirmation' => 'lain-sekali',
        ])->assertSessionHasErrors('kata_sandi');
    }
}
