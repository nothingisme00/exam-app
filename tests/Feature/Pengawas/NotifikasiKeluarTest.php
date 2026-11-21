<?php

namespace Tests\Feature\Pengawas;

use App\Enums\Peran;
use App\Models\LanggananNotifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as KirimanHttp;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// HP pengawas dikabari lewat notifikasi saat siswa di ruangnya keluar
// halaman, walaupun pengawas sedang membuka aplikasi lain. Keputusan pemilik
// produk 13 November 2026.
class NotifikasiKeluarTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    // Kunci dari contoh RFC 8291 lampiran A, sudah teruji di tes unit.
    private const UA_PUBLIK = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';

    private const AUTH = 'BTBZMqHH6r4Tts7J_aSIgg';

    private const ALAMAT = 'https://fcm.googleapis.com/fcm/send/hp-pengawas';

    private string $tokenSesi;

    private int $statusPush = 201;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();

        config([
            'services.notifikasi.publik' => 'BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8',
            'services.notifikasi.rahasia' => 'yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw',
            'services.notifikasi.subjek' => 'https://ujian.contoh.sch.id',
        ]);

        Http::fake(['fcm.googleapis.com/*' => fn () => Http::response('', $this->statusPush)]);

        $this->siapkanSesi();
        $this->tokenSesi = $this->mulaiUjian()['token_sesi'];
    }

    public function test_pengawas_menyimpan_langganan_sekali_per_hp(): void
    {
        $this->langganan()->assertNoContent();
        $this->langganan()->assertNoContent();

        $this->assertSame(1, LanggananNotifikasi::where('sesi_id', $this->sesi->id)->count());
    }

    // Server mengirim ke alamat yang diberikan HP, yang bisa milik orang luar
    // sekolah. Alamat di luar layanan push ditolak supaya server tidak bisa
    // disuruh mengirim ke jaringan dalam.
    public function test_alamat_di_luar_layanan_push_ditolak(): void
    {
        $this->langganan(['endpoint' => 'https://127.0.0.1/fcm/send/x'])->assertUnprocessable();
        $this->langganan(['endpoint' => 'http://fcm.googleapis.com/fcm/send/x'])->assertUnprocessable();

        $this->assertSame(0, LanggananNotifikasi::count());
    }

    public function test_kunci_hp_yang_rusak_ditolak(): void
    {
        $this->langganan(['keys' => ['p256dh' => 'pendek', 'auth' => self::AUTH]])->assertUnprocessable();
        $this->langganan(['keys' => ['p256dh' => self::UA_PUBLIK, 'auth' => 'pendek']])->assertUnprocessable();

        $this->assertSame(0, LanggananNotifikasi::count());
    }

    public function test_yang_bukan_pengawas_ruang_itu_ditolak(): void
    {
        $this->langganan([], $this->buatAkun(Peran::Guru, 'guru-lain'))->assertForbidden();
    }

    public function test_siswa_keluar_halaman_mengabari_hp_pengawas(): void
    {
        $this->langganan();
        $this->kirimKeluar(1);

        Http::assertSentCount(1);
        Http::assertSent(fn (KirimanHttp $kiriman) => $kiriman->url() === self::ALAMAT
            && str_starts_with($kiriman->header('Authorization')[0], 'vapid t=')
            && $kiriman->header('Content-Encoding')[0] === 'aes128gcm'
            && $kiriman->header('Urgency')[0] === 'high'
            && strlen($kiriman->body()) > 86);
    }

    // Keluar lagi selama terkunci tidak dihitung di HP siswa. Kalau
    // hitungannya tetap tiba, misalnya dari perangkat lama, pengawas tidak
    // dikabari dua kali untuk kejadian yang sama.
    public function test_selama_terkunci_tidak_dikabari_lagi(): void
    {
        $this->langganan();
        $this->kirimKeluar(1);
        $this->kirimKeluar(2);

        Http::assertSentCount(1);
    }

    public function test_pengawas_yang_sudah_diganti_tidak_dikabari(): void
    {
        $this->langganan();
        $this->sesi->forceFill(['pengawas_id' => $this->buatAkun(Peran::Guru, 'guru-baru')->id])->save();

        $this->kirimKeluar(1);

        Http::assertNothingSent();
    }

    public function test_hp_yang_mencabut_izin_dihapus_langganannya(): void
    {
        $this->statusPush = 410;

        $this->langganan();
        $this->kirimKeluar(1);

        $this->assertSame(0, LanggananNotifikasi::count());
    }

    public function test_tanpa_kunci_server_tidak_mengirim_apapun(): void
    {
        $this->langganan();
        config(['services.notifikasi.rahasia' => null]);

        $this->kirimKeluar(1)->assertOk();

        Http::assertNothingSent();
    }

    // Kotak Nyalakan alarm di papan pantau butuh kunci ini. Tanpa kunci di
    // server, kotaknya tidak muncul karena notifikasi tidak bisa jalan.
    public function test_papan_pantau_membawa_kunci_notifikasi(): void
    {
        $this->actingAs($this->guru)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn ($halaman) => $halaman->where('kunciNotifikasi', config('services.notifikasi.publik'))
        );

        config(['services.notifikasi.rahasia' => null]);

        $this->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn ($halaman) => $halaman->where('kunciNotifikasi', null)
        );
    }

    // Kotak alarm wajib hanya untuk pengawas ruang, keputusan pemilik produk 21
    // November 2026. Dulu laptop operator yang membuka papan pantau ikut
    // didaftarkan, lalu dikabari tiap siswa keluar halaman di semua ruang yang
    // pernah dibukanya. Langganan operator yang terlanjur tersimpan dilewati.
    public function test_operator_tidak_diminta_alarm_dan_tidak_dikabari(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/pengawas/sesi/'.$this->sesi->id)->assertInertia(
            fn ($halaman) => $halaman->where('kunciNotifikasi', null)
        );

        $this->langganan([], $operator);
        $this->kirimKeluar(1);

        Http::assertNothingSent();
    }

    private function langganan(array $ganti = [], $orang = null): TestResponse
    {
        return $this->actingAs($orang ?? $this->guru)->postJson('/pengawas/sesi/'.$this->sesi->id.'/notifikasi', [
            'endpoint' => self::ALAMAT,
            'keys' => ['p256dh' => self::UA_PUBLIK, 'auth' => self::AUTH],
            ...$ganti,
        ]);
    }

    private function kirimKeluar(int $keluar): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson(
            '/api/ujian/sinkron',
            ['perubahan' => [], 'keluar' => $keluar],
            ['X-Token-Sesi' => $this->tokenSesi],
        );
    }
}
