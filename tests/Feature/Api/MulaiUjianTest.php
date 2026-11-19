<?php

namespace Tests\Feature\Api;

use App\Models\LogAudit;
use App\Models\PesertaUjian;
use App\Models\Soal;
use App\Support\PenulisSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Pintu masuk mesin ujian. Yang paling penting diuji di sini bukan jalur
// normalnya, melainkan bahwa kunci jawaban tidak pernah ikut terkirim.
class MulaiUjianTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_mulai_menerbitkan_token_sesi_dan_mengirim_paket(): void
    {
        $paket = $this->mulaiUjian();

        $this->assertSame($this->peserta->id, $paket['peserta_id']);
        $this->assertCount(3, $paket['soal']);
        $this->assertNotEmpty($paket['token_sesi']);
        $this->assertNotEmpty($paket['waktu_server']);
        $this->assertNotEmpty($paket['waktu_selesai']);

        $this->peserta->refresh();

        $this->assertSame('mengerjakan', $this->peserta->status);
        $this->assertNotNull($this->peserta->waktu_selesai);
        $this->assertNotNull($this->peserta->seed_acak);
    }

    // Dua permintaan mulai yang bertabrakan dulu sama sama lolos pemeriksaan,
    // lalu token dan undian soal tersimpan dari permintaan yang berbeda. HP
    // menampilkan soal yang tidak dinilai. Kuncinya baru terasa di server
    // dengan dua proses, jadi di sini yang diuji adalah bahwa baris peserta
    // dibaca terkunci dan mulai ditulis di dalam kunci yang sama.
    public function test_mulai_membaca_peserta_terkunci_dan_menulis_di_dalam_kunci(): void
    {
        $terkunci = false;
        $lapisanSaatMenulis = [];

        DB::listen(function ($query) use (&$terkunci) {
            if (str_contains($query->sql, 'from "peserta_ujian"') && str_contains($query->sql, 'for update')) {
                $terkunci = true;
            }
        });
        PesertaUjian::updated(function () use (&$lapisanSaatMenulis) {
            $lapisanSaatMenulis[] = DB::transactionLevel();
        });
        $lapisanTes = DB::transactionLevel();

        $this->mulaiUjian();

        $this->assertTrue($terkunci, 'Baris peserta wajib dibaca dengan FOR UPDATE.');
        $this->assertNotEmpty($lapisanSaatMenulis);
        foreach ($lapisanSaatMenulis as $lapisan) {
            $this->assertGreaterThan($lapisanTes, $lapisan, 'Token dan undian soal wajib ditulis di dalam transaksi yang memegang kunci.');
        }
    }

    // Perangkat menyimpan pemilik paketnya, supaya siswa sesudahnya di PC lab
    // yang sama tidak bisa membuka soal dan jawabannya. Audit 9 Oktober 2026.
    public function test_paket_membawa_nomor_siswa_pemiliknya(): void
    {
        $this->assertSame($this->siswa->id, $this->mulaiUjian()['siswa_id']);
    }

    // Token ruang hanya enam angka. Tanpa pembatas, siswa di rumah yang ikut
    // tercentang hadir bisa menebaknya. Pembatasnya per akun, bukan per IP,
    // karena satu sekolah keluar lewat satu IP.
    public function test_menebak_token_berulang_kali_ditahan(): void
    {
        for ($coba = 1; $coba <= 10; $coba++) {
            $this->actingAs($this->siswa)
                ->postJson('/api/ujian/mulai', ['token' => '000000'])
                ->assertJson(['kode' => 'token_salah']);
        }

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(429);
    }

    // PRD 10.5 dan 12 memberi pintu token dan kiriman jawaban batasnya
    // masing masing. Dulu keduanya berbagi satu hitungan per akun, jadi siswa
    // yang salah ketik token beberapa kali lalu berhasil masuk langsung
    // ditolak saat mengirim jawaban pertamanya.
    public function test_salah_ketik_token_tidak_memakan_jatah_kiriman_jawaban(): void
    {
        for ($coba = 1; $coba <= 9; $coba++) {
            $this->actingAs($this->siswa)
                ->postJson('/api/ujian/mulai', ['token' => '000000'])
                ->assertJson(['kode' => 'token_salah']);
        }

        $tokenSesi = $this->mulaiUjian()['token_sesi'];

        $this->kirimSinkron($tokenSesi, [])->assertOk();
        $this->kirimSinkron($tokenSesi, [])->assertOk();
    }

    public function test_paket_tidak_pernah_memuat_penanda_jawaban_benar(): void
    {
        $paket = $this->mulaiUjian();
        $mentah = json_encode($paket);

        $this->assertStringNotContainsString('benar', $mentah);
        $this->assertStringNotContainsString('kunci', $mentah);

        foreach ($paket['soal'] as $soal) {
            // stimulus hanya berisi bacaan soal cerita, tanpa apapun soal kunci.
            $this->assertSame(['id', 'jenis', 'teks', 'gambar', 'bobot', 'stimulus', 'pilihan'], array_keys($soal));

            foreach ($soal['pilihan'] as $pilihan) {
                $this->assertSame(['id', 'teks', 'gambar'], array_keys($pilihan));
            }
        }
    }

    public function test_waktu_selesai_dihitung_dari_durasi_paket(): void
    {
        $paket = $this->mulaiUjian();

        $selisih = strtotime($paket['waktu_selesai']) - strtotime($paket['waktu_server']);

        $this->assertEqualsWithDelta($this->paket->durasi_menit * 60, $selisih, 5);
    }

    public function test_token_ruangan_yang_salah_ditolak(): void
    {
        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '000000'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'token_salah']);

        $this->assertSame('belum_masuk', $this->peserta->fresh()->status);
    }

    public function test_sesi_yang_belum_dibuka_pengawas_ditolak(): void
    {
        $this->sesi->update(['status' => 'terjadwal', 'token' => null]);

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'token_salah']);
    }

    public function test_di_luar_jadwal_ditolak(): void
    {
        $this->sesi->update([
            'jadwal_mulai' => now()->addDay(),
            'jadwal_selesai' => now()->addDay()->addHours(2),
        ]);

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'di_luar_jadwal']);
    }

    public function test_masuk_ulang_yang_diizinkan_pengawas_tidak_menghitung_ulang_waktu_selesai(): void
    {
        $pertama = $this->mulaiUjian();
        $waktuSelesai = $this->peserta->fresh()->waktu_selesai;

        $this->travel(10)->minutes();
        $this->izinkanMasukUlang();

        $kedua = $this->mulaiUjian();

        $this->assertSame(
            $waktuSelesai->toIso8601String(),
            $this->peserta->fresh()->waktu_selesai->toIso8601String(),
            'Waktu selesai milik server dan tidak boleh mundur karena masuk ulang.',
        );
        $this->assertNotSame($pertama['token_sesi'], $kedua['token_sesi']);
    }

    // PRD bagian 9.5: siswa tidak boleh masuk sendiri dari perangkat lain.
    // Percobaannya ditolak dan langsung muncul di layar pengawas.
    public function test_masuk_dari_perangkat_kedua_ditolak_dan_tercatat(): void
    {
        $lama = $this->mulaiUjian();

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'sesi_pindah']);

        $this->kirimSinkron($lama['token_sesi'], [])
            ->assertOk();

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'perangkat_baru',
            'obyek_tipe' => 'peserta_ujian',
            'obyek_id' => $this->peserta->id,
        ]);
        $this->assertSame(1, LogAudit::count(), 'Masuk pertama kali bukan perangkat baru.');
    }

    public function test_setelah_pengawas_mengizinkan_perangkat_baru_boleh_masuk(): void
    {
        $lama = $this->mulaiUjian();
        $this->izinkanMasukUlang();

        $baru = $this->mulaiUjian();

        $this->assertNotSame($lama['token_sesi'], $baru['token_sesi']);

        $this->kirimSinkron($lama['token_sesi'], [])
            ->assertStatus(422)
            ->assertJson(['kode' => 'sesi_pindah']);

        $this->kirimSinkron($baru['token_sesi'], [])->assertOk();
    }

    public function test_yang_bukan_peserta_sesi_itu_ditolak(): void
    {
        $this->peserta->delete();

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'bukan_peserta']);
    }

    public function test_yang_sudah_mengumpulkan_tidak_bisa_mulai_lagi(): void
    {
        $this->mulaiUjian();
        $this->peserta->update([
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now(),
            'token_sesi' => null,
        ]);

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertStatus(422)
            ->assertJson(['kode' => 'sudah_dikumpulkan']);
    }

    public function test_urutan_soal_sama_setiap_kali_siswa_yang_sama_masuk(): void
    {
        $pertama = array_column($this->mulaiUjian()['soal'], 'id');
        $this->izinkanMasukUlang();
        $kedua = array_column($this->mulaiUjian()['soal'], 'id');

        $this->assertSame($pertama, $kedua);
    }

    // Pilihan PG kategori ditahan, jadi Benar selalu di atas. Sepuluh soal,
    // karena tanpa penahan peluang semuanya kebetulan tetap urut 1 per 1024.
    public function test_pg_kategori_selalu_tampil_benar_lalu_salah(): void
    {
        foreach (range(1, 10) as $nomor) {
            $soal = PenulisSoal::tulis(new Soal(['sekolah_id' => $this->guru->sekolah_id]), [
                'mapel_id' => $this->mapel->id,
                'jenis' => 'kategori',
                'teks' => 'Pernyataan '.$nomor,
                'kunci' => $nomor % 2,
                'bobot' => 1,
            ]);

            $this->paket->soal()->attach($soal->id, ['urutan' => 10 + $nomor, 'bobot' => 1]);
        }

        $kategori = collect($this->mulaiUjian()['soal'])->where('jenis', 'kategori');

        $this->assertCount(10, $kategori);

        foreach ($kategori as $soal) {
            $this->assertSame(['Benar', 'Salah'], array_column($soal['pilihan'], 'teks'));
        }
    }
}
