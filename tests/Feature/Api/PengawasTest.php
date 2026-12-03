<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\BukaKembali;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Models\TahunAjaran;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Tombol buka kembali wajib ada, karena tanpanya satu perangkat rusak berarti
// satu siswa kehilangan ujiannya. Sekaligus fitur yang paling mungkin
// disalahgunakan, jadi wewenangnya dipisah dan setiap penekanan dicatat.
class PengawasTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->panitia = $this->buatAkun(Peran::Operator, 'panitia');
    }

    public function test_papan_pantau_menampilkan_status_tiap_peserta(): void
    {
        $this->mulaiUjian();

        $balasan = $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau');

        $balasan->assertOk()
            ->assertJsonPath('peserta.0.nama', 'Siti Rahma')
            ->assertJsonPath('peserta.0.keadaan', 'mengerjakan')
            ->assertJsonPath('ringkasan.mengerjakan', 1);

        $this->assertNotEmpty($balasan->json('waktu_server'));
    }

    // Daftar hadir di HP dikelompokkan per mapel, dan tiap kartu menyebut
    // kelasnya. Kelas dibaca di tahun ajaran sesi, bukan kelas siswa tahun lalu.
    public function test_papan_pantau_membawa_mapel_dan_kelas(): void
    {
        $lama = TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => '2020/2021',
            'semester' => 1,
            'aktif' => false,
        ]);
        $kelasLama = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $lama->id,
            'nama' => 'X DKV 1',
            'tingkat' => 10,
        ]);
        $kelasLama->siswa()->attach($this->siswa->id, ['nomor_absen' => 1]);

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertOk()
            ->assertJsonPath('peserta.0.mapel', 'Matematika')
            ->assertJsonPath('peserta.0.kelas', 'XII DKV 1');
    }

    // Papan pantau bertanya tiap 5 detik. Pertanyaan ringkas hanya membawa
    // penanda tanpa daftar siswa, dan penanda berubah begitu ada siswa yang
    // keluar halaman, supaya papan langsung mengambil daftar lengkapnya.
    // Pesan operator yang belum dibaca ikut sejak 3 Desember 2026.
    public function test_pertanyaan_ringkas_hanya_membawa_penanda(): void
    {
        $tokenSesi = $this->mulaiUjian()['token_sesi'];
        $alamat = '/api/pengawas/sesi/'.$this->sesi->id.'/pantau';

        $lengkap = $this->actingAs($this->guru)->getJson($alamat)->assertOk();
        $ringkas = $this->actingAs($this->guru)->getJson($alamat.'?ringkas=1')->assertOk();

        $this->assertSame(['penanda', 'pesan'], array_keys($ringkas->json()));
        $this->assertSame($lengkap->json('penanda'), $ringkas->json('penanda'));

        $this->actingAs($this->siswa)->postJson('/api/ujian/sinkron', ['perubahan' => [], 'keluar' => 1], ['X-Token-Sesi' => $tokenSesi]);

        $this->assertNotSame(
            $ringkas->json('penanda'),
            $this->actingAs($this->guru)->getJson($alamat.'?ringkas=1')->json('penanda'),
        );
    }

    // Jawaban baru juga mengubah penanda, supaya hitungan terjawab di papan
    // ikut berubah dalam beberapa detik, bukan menunggu penyegaran penuh tiap
    // 30 detik. Permintaan pemilik produk 18 November 2026.
    public function test_jawaban_baru_mengubah_penanda(): void
    {
        $tokenSesi = $this->mulaiUjian()['token_sesi'];
        $alamat = '/api/pengawas/sesi/'.$this->sesi->id.'/pantau?ringkas=1';
        $sebelum = $this->actingAs($this->guru)->getJson($alamat)->json('penanda');

        $soal = $this->soalPaket[0];
        $this->kirimSinkron($tokenSesi, [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'versi_lokal' => 1,
        ]])->assertOk();

        $this->assertNotSame($sebelum, $this->actingAs($this->guru)->getJson($alamat)->json('penanda'));
    }

    public function test_pertanyaan_ringkas_tetap_menolak_yang_bukan_pengawas(): void
    {
        $this->actingAs($this->buatAkun(Peran::Guru, 'guru-lain'))
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau?ringkas=1')
            ->assertForbidden();
    }

    // Balasannya JSON, jadi menu dan pengumuman milik halaman tidak perlu
    // dihitung. Dulu tiap pertanyaan guru pengawas, tiap 5 detik, ikut mencari
    // tugas mengawasnya hari ini dan membaca pengaturan aplikasi. Audit 27
    // November 2026.
    public function test_pertanyaan_ringkas_tidak_menghitung_menu_halaman(): void
    {
        Pengaturan::lupakan();

        $sql = [];
        DB::listen(function ($query) use (&$sql) {
            $sql[] = $query->sql;
        });

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau?ringkas=1')
            ->assertOk();

        $this->assertEmpty(array_filter($sql, fn (string $satu) => str_contains($satu, '"pengaturan"')));
        $this->assertEmpty(array_filter($sql, fn (string $satu) => str_contains($satu, '"pengawas_id" = ?')));
    }

    // Siswa yang datang terlambat ditandai hadir lewat dua tombol menit,
    // misalnya 30 menit sampai jam sesi atau 90 menit penuh. Dua tombol itu
    // hanya muncul kalau waktu penuhnya memang melewati jam sesi.
    public function test_siswa_terlambat_mendapat_dua_pilihan_menit(): void
    {
        $this->peserta->forceFill(['hadir' => false])->save();
        $this->sesi->forceFill(['jadwal_selesai' => now()->addMinutes(30)->addSeconds(30)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.waktu_bisa_dipotong', true)
            ->assertJsonPath('peserta.0.menit_sampai_jam_sesi', 30)
            ->assertJsonPath('peserta.0.durasi_menit', 90)
            ->assertJsonPath('peserta.0.jam_selesai_sesi', $this->sesi->jadwal_selesai->format('H:i'));

        $this->sesi->forceFill(['jadwal_selesai' => now()->addHours(2)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.waktu_bisa_dipotong', false);
    }

    public function test_perangkat_yang_lebih_dua_menit_diam_ditandai_terputus(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinutes(3)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.keadaan', 'terputus')
            ->assertJsonPath('peserta.0.diam_menit', 3)
            ->assertJsonPath('ringkasan.terputus', 1);
    }

    public function test_menit_diam_hanya_untuk_yang_terputus(): void
    {
        $this->mulaiUjian();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.keadaan', 'mengerjakan')
            ->assertJsonPath('peserta.0.diam_menit', null);
    }

    // Layar tidak menggambar tombol Buka kembali yang pasti ditolak untuk
    // pengawas. Tandanya dihitung dari aturan yang sama dengan wewenangnya.
    public function test_tanda_buka_kembali_pengawas_mengikuti_wewenangnya(): void
    {
        $tanda = fn () => $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta.0.pengawas_boleh_buka_kembali');

        $this->mulaiUjian();
        $this->assertTrue($tanda());

        $this->peserta->forceFill(['jumlah_buka_kembali' => 2])->save();
        $this->assertFalse($tanda());

        $this->peserta->forceFill(['jumlah_buka_kembali' => 0, 'status' => 'dikumpulkan'])->save();
        $this->assertFalse($tanda());
    }

    public function test_yang_bermasalah_naik_ke_atas_lalu_urut_nama(): void
    {
        foreach ([['Andi', 0], ['Zaki', 3], ['Bayu', 3], ['Yuni', 0]] as [$nama, $diamMenit]) {
            $siswa = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $nama,
                'identitas' => 'nisn-'.strtolower($nama),
                'kata_sandi' => 'rahasia123',
            ]);

            $this->sesi->peserta()->create([
                'siswa_id' => $siswa->id,
                'paket_id' => $this->paket->id,
                'status' => 'mengerjakan',
                'mulai_pada' => now()->subHour(),
                'terakhir_sinkron' => now()->subMinutes($diamMenit),
            ]);
        }

        $urutan = $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta.*.nama');

        $this->assertSame(['Bayu', 'Zaki', 'Siti Rahma', 'Andi', 'Yuni'], $urutan);
    }

    public function test_yang_terkunci_keluar_halaman_paling_atas(): void
    {
        foreach ([['Andi', 0, false], ['Bayu', 3, false], ['Zaki', 0, true]] as [$nama, $diamMenit, $terkunci]) {
            $siswa = Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $nama,
                'identitas' => 'nisn-'.strtolower($nama),
                'kata_sandi' => 'rahasia123',
            ]);

            $this->sesi->peserta()->create([
                'siswa_id' => $siswa->id,
                'paket_id' => $this->paket->id,
                'status' => 'mengerjakan',
                'mulai_pada' => now()->subHour(),
                'terakhir_sinkron' => now()->subMinutes($diamMenit),
            ])->forceFill(['terkunci' => $terkunci])->save();
        }

        $urutan = $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta.*.nama');

        $this->assertSame(['Zaki', 'Bayu', 'Siti Rahma', 'Andi'], $urutan);
    }

    public function test_yang_bukan_pengawas_sesi_itu_ditolak(): void
    {
        $orangLain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->actingAs($orangLain)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertForbidden();
    }

    // NISN hanya dipakai pencarian Semua siswa hari ini milik operator. Papan
    // pantau tidak lagi mengirimnya ke HP pengawas, yang bisa orang luar
    // sekolah. Audit 9 Oktober 2026.
    public function test_papan_pantau_tidak_mengirim_nisn(): void
    {
        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertOk()
            ->assertJsonPath('peserta.0.nama', 'Siti Rahma')
            ->assertJsonMissingPath('peserta.0.nomor_induk');
    }

    public function test_izinkan_masuk_ulang_mengosongkan_token_sesi(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];

        $this->actingAs($this->guru)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang')
            ->assertOk();

        $this->assertNull($this->peserta->fresh()->token_sesi);

        $this->kirimSinkron($token, [])->assertStatus(422)->assertJson(['kode' => 'token_salah']);
    }

    private function bukaKembali(Pengguna $oleh, array $isian = ['alasan' => 'perangkat_rusak']): TestResponse
    {
        return $this->actingAs($oleh)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali', $isian);
    }

    // HP siswa berhenti mengirim sekian menit sebelum waktunya habis.
    private function hpBerhenti(int $menitSebelumHabis): void
    {
        $this->peserta->refresh();
        $this->peserta->forceFill([
            'terakhir_sinkron' => $this->peserta->waktu_selesai->copy()->subMinutes($menitSebelumHabis),
        ])->save();
    }

    // Keputusan pemilik produk 9 Oktober 2026: yang diberikan lagi adalah sisa
    // waktu saat HP terakhir mengirim, dihitung dari jam tombol ditekan. Dulu
    // menitnya ditambahkan ke jam habis lama, jadi siswa yang dibuka lima
    // menit sesudah waktunya habis kehilangan lima menit.
    public function test_pengawas_membuka_kembali_ujian_yang_belum_dikumpulkan(): void
    {
        $this->freezeTime();
        $this->mulaiUjian();
        $this->hpBerhenti(10);
        $this->travelTo($this->peserta->waktu_selesai->copy()->addMinutes(5));

        $this->bukaKembali($this->guru)->assertOk();

        $this->peserta->refresh();

        $this->assertSame('mengerjakan', $this->peserta->status);
        $this->assertSame(1, $this->peserta->jumlah_buka_kembali);
        $this->assertNull($this->peserta->token_sesi, 'Token baru wajib supaya perangkat lama mati.');
        $this->assertEqualsWithDelta(10 * 60, now()->diffInSeconds($this->peserta->waktu_selesai), 1);

        $catatan = BukaKembali::firstOrFail();

        $this->assertSame('perangkat_rusak', $catatan->alasan);
        $this->assertSame(10, $catatan->tambahan_menit);
        $this->assertSame($this->guru->id, $catatan->oleh_id);
        $this->assertIsArray($catatan->jawaban_beku);

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'buka_kembali',
            'obyek_id' => $this->peserta->id,
        ]);
    }

    public function test_salah_tekan_kumpulkan_mendapat_lagi_sisa_waktunya(): void
    {
        $this->freezeTime();
        $this->mulaiUjian();
        $this->hpBerhenti(20);
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();
        $this->travel(5)->minutes();

        $this->bukaKembali($this->panitia, ['alasan' => 'salah_tekan_kumpulkan'])->assertOk();

        $this->assertEqualsWithDelta(20 * 60, now()->diffInSeconds($this->peserta->fresh()->waktu_selesai), 1);
    }

    // Sisa waktunya bisa sepanjang durasi ujian, bukan lagi paling banyak 30
    // menit pilihan pengawas.
    public function test_sisa_waktu_ujian_panjang_tersimpan_utuh(): void
    {
        $this->freezeTime();
        $this->mulaiUjian();
        $this->peserta->forceFill([
            'waktu_selesai' => now()->addMinutes(150),
            'terakhir_sinkron' => now(),
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
        ])->save();

        $this->bukaKembali($this->panitia, ['alasan' => 'salah_tekan_kumpulkan'])->assertOk();

        $this->assertSame(150, BukaKembali::firstOrFail()->tambahan_menit);
    }

    // Membuka dua kali sebelum siswanya sempat masuk lagi tidak boleh
    // menghitung ulang dari jam HP-nya mati, kalau tidak menitnya bertambah
    // setiap tombol ditekan.
    public function test_dibuka_dua_kali_sebelum_masuk_tidak_menambah_menit(): void
    {
        $this->freezeTime();
        $this->mulaiUjian();
        $this->hpBerhenti(10);
        $this->travelTo($this->peserta->waktu_selesai->copy()->addMinutes(5));

        $this->bukaKembali($this->guru)->assertOk();
        $this->travel(15)->minutes();
        $this->bukaKembali($this->guru)->assertOk();

        $this->assertEqualsWithDelta(10 * 60, now()->diffInSeconds($this->peserta->fresh()->waktu_selesai), 1);
    }

    // Siswa yang HP-nya masih mengirim cukup memakai Izinkan masuk ulang. Dulu
    // tombol ini memutus HP-nya diam diam dan jamnya tidak ikut bertambah.
    public function test_siswa_yang_masih_mengirim_tidak_bisa_dibuka_kembali(): void
    {
        $this->mulaiUjian();

        $this->bukaKembali($this->panitia)->assertStatus(422);

        $this->assertSame(0, BukaKembali::count());
        $this->assertNotNull($this->peserta->fresh()->token_sesi);
    }

    public function test_siswa_yang_belum_masuk_tidak_bisa_dibuka_kembali(): void
    {
        $this->bukaKembali($this->panitia)->assertStatus(422);

        $this->assertSame('belum_masuk', $this->peserta->fresh()->status);
    }

    public function test_menit_buka_kembali_tampil_di_papan_pantau(): void
    {
        $this->freezeTime();
        $this->mulaiUjian();

        $menit = fn () => $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->json('peserta.0.menit_buka_kembali');

        $this->assertNull($menit());

        $this->hpBerhenti(30);
        $this->travelTo($this->peserta->waktu_selesai->copy()->subMinutes(25));

        $this->assertSame(30, $menit());
    }

    public function test_pengawas_tidak_boleh_membuka_ujian_yang_sudah_dikumpulkan(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->bukaKembali($this->guru, ['alasan' => 'salah_tekan_kumpulkan'])->assertForbidden();

        $this->assertSame('dikumpulkan', $this->peserta->fresh()->status);
    }

    public function test_panitia_boleh_membuka_ujian_yang_sudah_dikumpulkan(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->bukaKembali($this->panitia, ['alasan' => 'salah_tekan_kumpulkan'])->assertOk();

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    // Jawaban esai bisa berubah sesudah dibuka kembali, jadi skor dari guru
    // dikosongkan dan dinilai ulang sesudah ruangnya ditutup lagi. Skor
    // lamanya tetap tercatat di salinan beku untuk sengketa.
    public function test_buka_kembali_mengosongkan_skor_esai_yang_sudah_dinilai(): void
    {
        $this->mulaiUjian();

        $esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => 5,
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);
        $this->paket->soal()->attach($esai->id, ['urutan' => 9, 'bobot' => 5]);
        $pg = $this->soalPaket[0];

        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $esai->id,
            'teks' => 'Setengah alas kali tinggi.',
            'skor' => 4,
            'versi_lokal' => 1,
        ]);
        Jawaban::create([
            'peserta_id' => $this->peserta->id,
            'soal_id' => $pg->id,
            'pilihan_ids' => [$this->pilihanBenar($pg)],
            'skor' => 1,
            'versi_lokal' => 1,
        ]);
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->bukaKembali($this->panitia, ['alasan' => 'salah_tekan_kumpulkan'])->assertOk();

        $this->assertNull(Jawaban::where('soal_id', $esai->id)->value('skor'));
        $this->assertEquals(1, Jawaban::where('soal_id', $pg->id)->value('skor'));

        $beku = collect(BukaKembali::firstOrFail()->jawaban_beku)->firstWhere('soal_id', $esai->id);

        $this->assertEquals(4, $beku['skor']);
    }

    // Keputusan pemilik produk 9 Oktober 2026: Buka kembali di ruang yang sudah
    // ditutup ikut membuka lagi ruangnya. Dulu siswanya tidak bisa masuk karena
    // ruangnya tertutup, dan tertahan tanpa nilai kalau operator lupa menekan
    // Buka lagi di papan pantau.
    public function test_buka_kembali_di_ruang_ditutup_ikut_membuka_ruangnya(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $token = $this->bukaKembali($this->panitia)->assertOk()->json('token');

        $this->sesi->refresh();
        $this->assertSame('berjalan', $this->sesi->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $token);
        $this->assertSame($this->sesi->token, $token);

        // Siswanya masuk lagi lewat token baru itu dan melanjutkan.
        $this->mulaiUjian($token);
    }

    // Operator boleh membuang jawaban lebih awal. Kalau sesudahnya siswa
    // dibuka kembali, ia mengulang tanpa jawaban di server dan nilainya
    // dihitung ulang dari kosong. Audit 12 Oktober 2026.
    public function test_buka_kembali_ditolak_sesudah_jawaban_dibuang(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now(), 'nilai' => 80])->save();
        $this->paket->forceFill(['jawaban_dibuang_pada' => now()])->save();

        $this->bukaKembali($this->panitia)->assertStatus(422);

        $this->peserta->refresh();
        $this->assertSame('dikumpulkan', $this->peserta->status);
        $this->assertSame('80.00', $this->peserta->nilai);
        $this->assertSame(0, BukaKembali::count());
    }

    public function test_buka_kembali_di_ruang_berjalan_tidak_menyentuh_token(): void
    {
        $this->mulaiUjian();
        $this->peserta->forceFill(['status' => 'dikumpulkan', 'dikumpulkan_pada' => now()])->save();

        $this->bukaKembali($this->panitia, ['alasan' => 'salah_tekan_kumpulkan'])
            ->assertOk()
            ->assertJson(['token' => null]);

        $this->assertSame('482913', $this->sesi->fresh()->token);
    }

    public function test_alasan_lainnya_wajib_disertai_catatan(): void
    {
        $this->mulaiUjian();
        $this->hpBerhenti(10);
        $this->travelTo($this->peserta->waktu_selesai);

        $this->bukaKembali($this->guru, ['alasan' => 'lainnya'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('catatan');

        $this->assertSame(0, BukaKembali::count());
    }

    public function test_lebih_dari_dua_kali_ditolak_dan_meminta_admin(): void
    {
        $this->freezeTime();
        $this->mulaiUjian();
        $this->hpBerhenti(10);
        $this->travelTo($this->peserta->waktu_selesai->copy()->addMinutes(5));
        $isian = ['alasan' => 'jaringan_bermasalah'];

        $this->bukaKembali($this->guru, $isian)->assertOk();
        $this->travel(3)->minutes();
        $this->bukaKembali($this->guru, $isian)->assertOk();
        $this->travel(3)->minutes();
        $this->bukaKembali($this->guru, $isian)->assertForbidden();

        $this->assertSame(2, BukaKembali::count());

        $admin = $this->buatAkun(Peran::Operator, 'admin');

        $this->bukaKembali($admin, $isian)->assertOk();
        $this->assertSame(3, $this->peserta->fresh()->jumlah_buka_kembali);
    }

    public function test_salinan_beku_menyimpan_jawaban_pada_detik_sebelum_dibuka(): void
    {
        $token = $this->mulaiUjian()['token_sesi'];
        $soal = $this->soalPaket[0];

        $this->kirimSinkron($token, [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 1,
        ]]);

        $this->travel(3)->minutes();

        $this->bukaKembali($this->guru)->assertOk();

        $beku = BukaKembali::firstOrFail()->jawaban_beku;

        $this->assertCount(1, $beku);
        $this->assertSame($soal->id, $beku[0]['soal_id']);
    }
}
