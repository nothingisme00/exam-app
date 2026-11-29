<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Sesi yang lupa ditutup pengawas ditutup sendiri, keputusan pemilik produk 5
// Oktober 2026. Tanpa ini siswa yang HP-nya mati saat waktunya habis tertahan
// berstatus mengerjakan tanpa nilai selamanya, karena hanya Tutup sesi yang
// mengumpulkannya. Ini pernah terjadi di database dev: sesinya berakhir 4
// Oktober tengah malam dan dua hari kemudian siswanya masih tertahan.
class TutupSesiLewatTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
    }

    public function test_sesi_yang_akhir_tugasnya_lewat_lebih_dari_sejam_ditutup_dan_siswanya_dikumpulkan(): void
    {
        $this->sesiBerakhir(now()->subHours(2));
        $this->peserta->update([
            'status' => 'mengerjakan',
            'mulai_pada' => now()->subHours(3),
            'waktu_selesai' => now()->subHours(2)->subMinutes(5),
        ]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $sesi = $this->sesi->fresh();
        $this->assertSame('ditutup', $sesi->status);
        $this->assertNull($sesi->token);

        $peserta = $this->peserta->fresh();
        $this->assertSame('dikumpulkan', $peserta->status);
        $this->assertNotNull($peserta->skor, 'Yang dikumpulkan wajib ikut dinilai.');
        $this->assertNull($peserta->dikumpulkan_oleh_id, 'Waktu habis sama dengan yang dilakukan perangkat sendiri.');
    }

    // Jeda sejam supaya pengawas masih sempat menekan Buka kembali. Sesudah
    // sesi ditutup, wewenang itu tinggal milik operator.
    public function test_sesi_yang_baru_lewat_kurang_dari_sejam_dibiarkan(): void
    {
        $this->sesiBerakhir(now()->subMinutes(30));
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->subMinutes(35)]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    // Akhir tugas dibaca dari WewenangPengawas::akhirTugas, yang mundur sampai
    // siswa terakhir selesai kalau ada yang waktunya melewati jam sesi,
    // misalnya karena dibuka kembali.
    public function test_siswa_yang_waktunya_melewati_jam_sesi_menahan_penutupan(): void
    {
        $this->sesiBerakhir(now()->subHours(3));
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->subMinutes(20)]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
    }

    // Sesi yang tidak pernah dibuka berarti ujiannya tidak pernah terjadi di
    // ruang itu, misalnya batal atau dipindah. Itu urusan operator.
    public function test_sesi_yang_belum_pernah_dibuka_tidak_disentuh(): void
    {
        $this->sesi->update([
            'status' => 'terjadwal',
            'token' => null,
            'jadwal_mulai' => now()->subDays(2),
            'jadwal_selesai' => now()->subDays(2)->addHours(2),
        ]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $this->assertSame('terjadwal', $this->sesi->fresh()->status);
    }

    // Siswa lain di ruang yang sama yang sudah mengumpulkan sendiri tidak
    // berubah apa pun.
    public function test_siswa_yang_sudah_mengumpulkan_tidak_berubah(): void
    {
        $this->sesiBerakhir(now()->subHours(2));

        $lain = $this->sesi->peserta()->create([
            'siswa_id' => Pengguna::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => 'Bagus Pratama',
                'identitas' => 'bgsp23456',
                'kata_sandi' => 'rahasia123',
            ])->id,
            'paket_id' => $this->paket->id,
            'status' => 'dikumpulkan',
            'dikumpulkan_pada' => now()->subHours(3),
            'dikumpulkan_oleh_id' => $this->guru->id,
        ]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $lain = PesertaUjian::find($lain->id);
        $this->assertSame($this->guru->id, $lain->dikumpulkan_oleh_id);
        $this->assertSame(now()->subHours(3)->format('Y-m-d H'), $lain->dikumpulkan_pada->format('Y-m-d H'));
    }

    // Operator membuka lagi ruang yang jam sesinya sudah lewat jauh, supaya
    // siswa yang HP-nya mati bisa dibuka kembali. Penutup tiap jam tidak boleh
    // langsung menutupnya lagi sebelum siswanya sempat masuk.
    public function test_sesi_yang_baru_dibuka_lagi_operator_dibiarkan(): void
    {
        $this->sesiBerakhir(now()->subHours(3));
        $this->sesi->update(['token_dibuka_pada' => now()->subMinutes(5)]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $this->assertSame('berjalan', $this->sesi->fresh()->status);
    }

    // Siswa yang masih punya sisa waktu saat ruangnya ditutup dibiarkan lanjut,
    // lalu tidak pernah kembali, misalnya HP-nya mati. Tanpa jaring ini ia
    // tertahan tanpa nilai selamanya, karena penutup tiap jam hanya melihat
    // ruang yang berjalan. Audit 9 Oktober 2026.
    public function test_siswa_tertahan_di_ruang_ditutup_dikumpulkan_dan_dinilai(): void
    {
        $this->sesi->update(['status' => 'ditutup', 'token' => null]);
        $this->peserta->update([
            'status' => 'mengerjakan',
            'mulai_pada' => now()->subHours(2),
            'waktu_selesai' => now()->subMinutes(5),
        ]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $peserta = $this->peserta->fresh();
        $this->assertSame('dikumpulkan', $peserta->status);
        $this->assertNotNull($peserta->skor, 'Yang dikumpulkan wajib ikut dinilai.');
    }

    public function test_siswa_di_ruang_ditutup_yang_masih_punya_waktu_dibiarkan(): void
    {
        $this->sesi->update(['status' => 'ditutup', 'token' => null]);
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->addMinutes(20)]);

        $this->artisan('ujian:tutup-sesi-lewat')->assertSuccessful();

        $this->assertSame('mengerjakan', $this->peserta->fresh()->status);
    }

    // Tiap menit sejak 13 November 2026. Dulu tiap jam tepat, dan di beta
    // ruang yang selesai 15.15 masih berjalan pukul 22.12 karena laptopnya
    // sempat mati dan penutup berikutnya baru pukul 23.00.
    public function test_perintahnya_terjadwal_tiap_menit(): void
    {
        $tugas = collect(app(Schedule::class)->events())
            ->first(fn ($satu) => str_contains($satu->command, 'ujian:tutup-sesi-lewat'));

        $this->assertNotNull($tugas, 'Tanpa jadwal, sesi yang lupa ditutup tetap tertahan selamanya.');
        $this->assertSame('* * * * *', $tugas->expression);
        $this->assertTrue($tugas->withoutOverlapping);
        // Bawaan Laravel 24 jam. Proses yang mati paksa di tengah jalan dulu
        // menahan penutup ruang sehari penuh. Audit 29 November 2026.
        $this->assertSame(10, $tugas->expiresAt);
    }

    // Selama jeda sejam sebelum ditutup sendiri, daftar menulis Waktu habis,
    // bukan Sedang berjalan.
    public function test_daftar_menyebut_waktu_habis_sesudah_jam_selesai(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator/sesi')
            ->assertInertia(fn ($halaman) => $halaman->where('daftar.0.waktu_habis', false));

        $this->sesiBerakhir(now()->subMinutes(10));

        $this->actingAs($operator)->get('/operator/sesi')
            ->assertInertia(fn ($halaman) => $halaman->where('daftar.0.waktu_habis', true));

        $this->actingAs($this->guru)->get('/pengawas')
            ->assertInertia(fn ($halaman) => $halaman->where('sesi.0.waktu_habis', true));
    }

    // Ruang yang dibuka lagi operator sesudah jamnya, atau siswa yang dibuka
    // kembali melewati jam sesi, masih sungguh berjalan.
    public function test_ruang_yang_dibuka_lagi_tidak_ditulis_waktu_habis(): void
    {
        $this->sesiBerakhir(now()->subMinutes(30));
        $this->sesi->update(['token_dibuka_pada' => now()->subMinutes(5)]);

        $this->actingAs($this->guru)->get('/pengawas')
            ->assertInertia(fn ($halaman) => $halaman->where('sesi.0.waktu_habis', false));

        $this->sesi->update(['token_dibuka_pada' => now()->subHours(3)]);
        $this->peserta->update(['status' => 'mengerjakan', 'waktu_selesai' => now()->addMinutes(10)]);

        $this->actingAs($this->guru)->get('/pengawas')
            ->assertInertia(fn ($halaman) => $halaman->where('sesi.0.waktu_habis', false));
    }

    // Ruangnya dibuka di jam mulai, seperti sungguhan.
    private function sesiBerakhir($selesai): void
    {
        $this->sesi->update([
            'jadwal_mulai' => $selesai->copy()->subHours(2),
            'jadwal_selesai' => $selesai,
            'token_dibuka_pada' => $selesai->copy()->subHours(2),
        ]);
    }
}
