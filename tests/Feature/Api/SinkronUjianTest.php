<?php

namespace Tests\Feature\Api;

use App\Models\Jawaban;
use App\Support\PenerimaJawaban;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Sinkronisasi harus tahan dikirim dua kali, tahan urutan terbalik, dan tahan
// perangkat yang mencoba menyelundupkan soal yang bukan miliknya.
class SinkronUjianTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private string $tokenSesi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->tokenSesi = $this->mulaiUjian()['token_sesi'];
    }

    public function test_perubahan_tersimpan_dan_nomornya_dikembalikan(): void
    {
        $soal = $this->soalPaket[0];

        $balasan = $this->kirimSinkron($this->tokenSesi, [
            [
                'soal_id' => $soal->id,
                'pilihan_ids' => [$this->pilihanBenar($soal)],
                'ragu' => false,
                'versi_lokal' => 1,
            ],
        ]);

        $balasan->assertOk()
            ->assertJsonPath('diterima', [$soal->id])
            ->assertJsonPath('status', 'mengerjakan');

        $this->assertNotEmpty($balasan->json('waktu_server'));
        $this->assertNotEmpty($balasan->json('waktu_selesai'));

        $jawaban = Jawaban::where('soal_id', $soal->id)->firstOrFail();

        $this->assertSame([$this->pilihanBenar($soal)], $jawaban->pilihan_ids);
        $this->assertSame(1, $jawaban->versi_lokal);
        $this->assertNull($jawaban->skor, 'Penilaian hanya terjadi saat mengumpulkan.');
    }

    // Perangkat menyimpan jawaban per soal, jadi kiriman sah tidak pernah
    // memuat satu soal dua kali. Kiriman buatan yang mengulang satu soal
    // ratusan kali tidak boleh melipatgandakan kerja database.
    public function test_soal_yang_diulang_dalam_satu_kiriman_hanya_ditulis_sekali(): void
    {
        $soal = $this->soalPaket[0];
        $perubahan = array_map(fn (int $versi) => [
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'versi_lokal' => $versi,
        ], range(1, 100));

        $query = 0;
        DB::listen(function () use (&$query) {
            $query++;
        });

        $this->kirimSinkron($this->tokenSesi, $perubahan)->assertOk();

        $this->assertLessThan(40, $query);
        $this->assertSame(100, Jawaban::where('soal_id', $soal->id)->value('versi_lokal'));
    }

    // Ribuan perangkat mengirim tiap 20 detik, dan saat waktu habis satu
    // kiriman bisa membawa seluruh soal. Dulu tiap jawaban makan tiga query
    // sendiri, jadi Kumpulkan 40 soal menjalankan lebih dari 170 query.
    public function test_jumlah_query_tidak_ikut_naik_bersama_jumlah_jawaban(): void
    {
        $query = 0;
        DB::listen(function () use (&$query) {
            $query++;
        });

        $kirim = function (array $soal, int $versi) use (&$query): int {
            $perubahan = array_map(fn ($satu) => [
                'soal_id' => $satu->id,
                'pilihan_ids' => [$this->pilihanBenar($satu)],
                'versi_lokal' => $versi,
            ], $soal);

            $query = 0;
            $this->kirimSinkron($this->tokenSesi, $perubahan)->assertOk();

            return $query;
        };

        $satu = $kirim([$this->soalPaket[0]], 1);
        $tiga = $kirim($this->soalPaket, 2);

        // Boleh lebih sedikit, karena terakhir_sinkron yang masih di detik
        // yang sama tidak ditulis ulang.
        $this->assertLessThanOrEqual($satu, $tiga);
        $this->assertSame(3, Jawaban::where('versi_lokal', 2)->count());
    }

    // Alamat ini dipanggil tiap 5 sampai 10 detik oleh setiap HP. Sampai 27
    // November 2026 pembatas bawaan Laravel di cache database memakai enam
    // query tiap kiriman, sedangkan kerja kiriman itu sendiri tiga sampai
    // tujuh. Sekarang pembatasnya satu pernyataan, dan nomor soal milik siswa
    // dibaca dari undian yang tersimpan. Di server ditambah dua query tabel
    // sesi serta akun dan sekolahnya, yang tidak terlihat di sini karena tes
    // memakai sesi array dan actingAs.
    public function test_kiriman_dari_hp_memakai_sedikit_query(): void
    {
        $hitung = function (array $perubahan): array {
            $sql = [];
            DB::listen(function ($query) use (&$sql) {
                $sql[] = $query->sql;
            });

            $this->kirimSinkron($this->tokenSesi, $perubahan)->assertOk();

            return $sql;
        };

        // Kiriman pertama membuat hitungan pembatasnya.
        $hitung([]);
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinute()])->save();

        $diam = $hitung([]);
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinute()])->save();

        $jawaban = $hitung(array_map(fn ($soal) => [
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'versi_lokal' => 1,
        ], $this->soalPaket));

        $pembatas = fn (array $sql) => count(array_filter($sql, fn (string $satu) => preg_match('/\bcache\b/', $satu) === 1));

        // Pembatas, kunci peserta, sesinya, dan simpan peserta.
        $this->assertSame(1, $pembatas($diam));
        $this->assertLessThanOrEqual(4, count($diam));

        // Ditambah pemilik pilihan dan satu tulisan untuk semua jawaban.
        $this->assertSame(1, $pembatas($jawaban));
        $this->assertLessThanOrEqual(6, count($jawaban));
        $this->assertSame(3, Jawaban::count());
    }

    // Rem kalau denyut HP suatu hari berulang tanpa henti. HP yang terkunci
    // bertanya tiap 4 detik, jadi 15 semenit masih di bawah batasnya.
    public function test_kiriman_lebih_dari_dua_puluh_semenit_ditahan_lalu_lolos_lagi(): void
    {
        for ($kirim = 1; $kirim <= 20; $kirim++) {
            $this->kirimSinkron($this->tokenSesi, [])->assertOk();
        }

        $this->kirimSinkron($this->tokenSesi, [])->assertStatus(429);

        $this->travel(61)->seconds();

        $this->kirimSinkron($this->tokenSesi, [])->assertOk();
    }

    // HP yang diam mengabari server sekitar semenit sekali tanpa membawa
    // jawaban, supaya papan pantau tidak menyebutnya terputus. Kabar itu
    // cukup memperbarui terakhir_sinkron tanpa mencari soal milik siswa.
    public function test_kabar_tanpa_jawaban_memperbarui_terakhir_sinkron_tanpa_mencari_soal(): void
    {
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinutes(5)])->save();

        $sql = [];
        DB::listen(function ($query) use (&$sql) {
            $sql[] = $query->sql;
        });

        $this->kirimSinkron($this->tokenSesi, [])->assertOk()->assertJsonPath('diterima', []);

        $this->assertTrue($this->peserta->fresh()->terakhir_sinkron->gt(now()->subMinute()));
        $this->assertEmpty(array_filter($sql, fn (string $satu) => str_contains($satu, 'paket_soal')));
    }

    // HP yang diam lebih lama dari batas Terputus di papan pantau lalu berkabar
    // lagi dihitung sekali terputus, untuk Laporan gladi di Simulasi.
    // Keputusan pemilik produk 28 November 2026, berlaku semua ujian.
    public function test_hp_yang_berkabar_lagi_sesudah_lama_diam_dihitung_terputus(): void
    {
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subSeconds(90)])->save();
        $this->kirimSinkron($this->tokenSesi, [])->assertOk();
        $this->assertSame(0, $this->peserta->fresh()->jumlah_terputus);

        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinutes(3)])->save();
        $this->kirimSinkron($this->tokenSesi, [])->assertOk();
        $this->assertSame(1, $this->peserta->fresh()->jumlah_terputus);

        // Kumpulkan sesudah lama diam juga terhitung, tanpa query sendiri.
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinutes(5)])->save();
        $this->kirimSinkron($this->tokenSesi, [], 'kumpulkan')->assertOk();
        $this->assertSame(2, $this->peserta->fresh()->jumlah_terputus);
    }

    // Kiriman jawaban dan kumpulan dari HP memegang baris pesertanya sampai
    // selesai menulis. Tanpa itu kiriman yang sudah lolos pemeriksaan tetap
    // menulis sesudah pengawas atau penutup otomatis mengumpulkan dan
    // menilai, jadi jawabannya tersimpan tanpa pernah ikut nilai. PRD 9.4.
    public function test_kiriman_dari_hp_mengunci_baris_pesertanya(): void
    {
        foreach (['sinkron', 'kumpulkan'] as $alamat) {
            $sql = [];
            DB::listen(function ($query) use (&$sql) {
                $sql[] = strtolower($query->sql);
            });

            $this->kirimSinkron($this->tokenSesi, [], $alamat)->assertOk();

            $this->assertNotEmpty(
                array_filter($sql, fn (string $satu) => str_contains($satu, 'from "peserta_ujian"') && str_contains($satu, 'for update')),
                $alamat.' tidak mengunci baris peserta.',
            );
        }
    }

    // Dialihkan ke halaman masuk berarti fetch di HP menerima 200 berisi HTML,
    // dan mesin bisa mengira kirimannya diterima. Jadi alamat JSON dibalas 401
    // dan jawabannya tetap menunggu di perangkat.
    public function test_siswa_yang_dimatikan_di_tengah_ujian_dibalas_tanpa_dialihkan(): void
    {
        $this->siswa->update(['aktif' => false]);

        $this->kirimSinkron($this->tokenSesi, [])->assertStatus(401);
    }

    public function test_kiriman_yang_sama_dua_kali_menghasilkan_keadaan_yang_sama(): void
    {
        $soal = $this->soalPaket[0];
        $perubahan = [[
            'soal_id' => $soal->id,
            'pilihan_ids' => [$this->pilihanBenar($soal)],
            'ragu' => false,
            'versi_lokal' => 3,
        ]];

        $this->kirimSinkron($this->tokenSesi, $perubahan)->assertOk();
        $this->kirimSinkron($this->tokenSesi, $perubahan)->assertOk();

        $this->assertSame(1, Jawaban::count());
        $this->assertSame(3, Jawaban::first()->versi_lokal);
    }

    public function test_versi_lokal_yang_lebih_kecil_diabaikan(): void
    {
        $soal = $this->soalPaket[0];
        $benar = $this->pilihanBenar($soal);
        $salah = $this->pilihanSalah($soal);

        $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $soal->id, 'pilihan_ids' => [$benar], 'ragu' => false, 'versi_lokal' => 5],
        ]);

        $balasan = $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $soal->id, 'pilihan_ids' => [$salah], 'ragu' => true, 'versi_lokal' => 2],
        ]);

        $balasan->assertOk()->assertJsonPath('diterima', [$soal->id]);

        $jawaban = Jawaban::firstOrFail();

        $this->assertSame([$benar], $jawaban->pilihan_ids, 'Kiriman lama tidak boleh menimpa yang baru.');
        $this->assertSame(5, $jawaban->versi_lokal);
    }

    public function test_soal_di_luar_paket_siswa_ditolak(): void
    {
        [$asing] = $this->isiBankSoal(1, 'Bukan Paket Ini');

        $balasan = $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $asing->id, 'pilihan_ids' => [], 'ragu' => false, 'versi_lokal' => 1],
        ]);

        $balasan->assertOk()->assertJsonPath('diterima', []);

        $this->assertSame(0, Jawaban::count());
    }

    public function test_pilihan_yang_bukan_milik_soal_itu_dibuang(): void
    {
        $soal = $this->soalPaket[0];
        $asing = $this->pilihanBenar($this->soalPaket[1]);

        $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $soal->id, 'pilihan_ids' => [$asing], 'ragu' => false, 'versi_lokal' => 1],
        ])->assertOk();

        $this->assertSame([], Jawaban::firstOrFail()->pilihan_ids);
    }

    public function test_jawaban_esai_tersimpan_sebagai_teks(): void
    {
        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        $esai->pilihan()->delete();

        $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $esai->id, 'teks' => 'Karena sisi sisinya sama panjang.', 'ragu' => true, 'versi_lokal' => 1],
        ])->assertOk();

        $jawaban = Jawaban::firstOrFail();

        $this->assertSame('Karena sisi sisinya sama panjang.', $jawaban->teks);
        $this->assertTrue($jawaban->ragu);
    }

    public function test_sinkron_ditolak_setelah_waktu_habis(): void
    {
        $this->peserta->update(['waktu_selesai' => now()->subMinutes(5)]);

        $this->kirimSinkron($this->tokenSesi, [])
            ->assertStatus(422)
            ->assertJson(['kode' => 'waktu_habis']);
    }

    public function test_kelonggaran_satu_menit_diberikan_untuk_keterlambatan_jaringan(): void
    {
        $this->peserta->update(['waktu_selesai' => now()->subSeconds(30)]);

        $this->kirimSinkron($this->tokenSesi, [])->assertOk();
    }

    public function test_tanpa_token_sesi_ditolak(): void
    {
        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/sinkron', ['perubahan' => []])
            ->assertStatus(422)
            ->assertJson(['kode' => 'token_salah']);
    }

    // jawaban.teks tidak dibatasi apapun di database, jadi satu kiriman buatan
    // bisa menempel berpuluh megabita dan tidak ada yang menghalanginya.
    // Dipotong, bukan ditolak, karena perangkat yang ditolak akan mengulang
    // selamanya dan layar siswa dilarang menyebut kegagalan.
    public function test_jawaban_esai_yang_kepanjangan_dipotong_bukan_ditolak(): void
    {
        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        $esai->pilihan()->delete();

        $panjang = str_repeat('a', PenerimaJawaban::BATAS_TEKS + 5000);

        $balasan = $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $esai->id, 'teks' => $panjang, 'versi_lokal' => 1],
        ])->assertOk();

        $this->assertSame([$esai->id], $balasan->json('diterima'), 'Tetap disebut diterima supaya antrian perangkat kosong.');
        $this->assertSame(PenerimaJawaban::BATAS_TEKS, mb_strlen(Jawaban::firstOrFail()->teks));
    }

    public function test_jawaban_esai_sepanjang_batas_tidak_dipotong(): void
    {
        $esai = $this->soalPaket[0];
        $esai->update(['jenis' => 'esai']);
        $esai->pilihan()->delete();

        $pas = str_repeat('b', PenerimaJawaban::BATAS_TEKS);

        $this->kirimSinkron($this->tokenSesi, [
            ['soal_id' => $esai->id, 'teks' => $pas, 'versi_lokal' => 1],
        ])->assertOk();

        $this->assertSame($pas, Jawaban::firstOrFail()->teks);
    }
}
