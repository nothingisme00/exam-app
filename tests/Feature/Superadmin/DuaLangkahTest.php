<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\KodeDuaLangkah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class DuaLangkahTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private const RAHASIA = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected Pengguna $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.superadmin_dua_langkah' => true]);

        $this->pemilik = Pengguna::create([
            'sekolah_id' => null,
            'peran' => Peran::Superadmin,
            'nama' => 'Pemilik Sistem',
            'identitas' => 'pemilik',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    private function kodeSekarang(string $rahasia = self::RAHASIA): string
    {
        return KodeDuaLangkah::kode($rahasia, intdiv(now()->getTimestamp(), KodeDuaLangkah::LANGKAH_DETIK));
    }

    private function nyalakan(): void
    {
        $this->pemilik->forceFill(['dua_langkah_rahasia' => self::RAHASIA])->save();
    }

    // Menyalakan kode lewat layar supaya kode cadangannya terbaca dari
    // halaman yang tampil sekali itu.
    private function nyalakanDenganCadangan(): array
    {
        $this->actingAs($this->pemilik)->get('/superadmin/dua-langkah');
        $kode = [];

        $this->actingAs($this->pemilik)
            ->followingRedirects()
            ->post('/superadmin/dua-langkah', ['kode' => $this->kodeSekarang(session('calon_dua_langkah'))])
            ->assertInertia(function ($halaman) use (&$kode) {
                $halaman->component('Superadmin/KodeCadangan')->has('kode', 8);
                $kode = $halaman->toArray()['props']['kode'];
            });

        $this->post('/keluar');

        return $kode;
    }

    private function masukSandi()
    {
        return $this->post('/masuk', ['identitas' => 'pemilik', 'kata_sandi' => 'rahasia123']);
    }

    public function test_superadmin_tanpa_kode_wajib_menyalakannya_dulu(): void
    {
        $this->actingAs($this->pemilik)->get('/superadmin')->assertRedirect('/superadmin/dua-langkah');
        $this->actingAs($this->pemilik)->get('/superadmin/langganan')->assertRedirect('/superadmin/dua-langkah');

        $this->actingAs($this->pemilik)->get('/superadmin/dua-langkah')->assertOk();
        $rahasia = session('calon_dua_langkah');

        $this->actingAs($this->pemilik)->post('/superadmin/dua-langkah', ['kode' => '000000'])
            ->assertSessionHasErrors('kode');
        $this->assertNull($this->pemilik->fresh()->dua_langkah_rahasia);

        $this->actingAs($this->pemilik)->post('/superadmin/dua-langkah', ['kode' => $this->kodeSekarang($rahasia)])
            ->assertRedirect('/superadmin/dua-langkah/cadangan');

        $this->assertSame($rahasia, $this->pemilik->fresh()->dua_langkah_rahasia);
        $this->assertCount(8, $this->pemilik->fresh()->dua_langkah_cadangan);
        $this->assertDatabaseHas('jejak_superadmin', ['aksi' => 'dua_langkah_dinyalakan']);
        $this->actingAs($this->pemilik->fresh())->get('/superadmin')->assertOk();
    }

    public function test_rahasia_tersimpan_terkunci_di_database(): void
    {
        $this->nyalakan();

        $mentah = Pengguna::query()->toBase()->where('id', $this->pemilik->id)->value('dua_langkah_rahasia');
        $this->assertNotSame(self::RAHASIA, $mentah);
    }

    public function test_masuk_berhenti_di_kode_sampai_kodenya_benar(): void
    {
        $this->nyalakan();

        $this->masukSandi()->assertRedirect('/masuk/kode');
        $this->assertGuest();

        $this->get('/superadmin')->assertRedirect('/masuk');
        $this->get('/masuk/kode')->assertOk();

        $this->post('/masuk/kode', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->assertGuest();

        $this->post('/masuk/kode', ['kode' => $this->kodeSekarang()])->assertRedirect('/superadmin');
        $this->assertAuthenticatedAs($this->pemilik);
    }

    public function test_kode_yang_sama_tidak_bisa_dipakai_dua_kali(): void
    {
        $this->nyalakan();
        $kode = $this->kodeSekarang();

        $this->masukSandi();
        $this->post('/masuk/kode', ['kode' => $kode])->assertRedirect('/superadmin');
        $this->post('/keluar');

        $this->masukSandi();
        $this->post('/masuk/kode', ['kode' => $kode])->assertSessionHasErrors('kode');
        $this->assertGuest();
    }

    public function test_menunggu_kode_habis_dalam_lima_menit(): void
    {
        $this->nyalakan();
        $this->masukSandi();

        $this->travel(6)->minutes();

        $this->post('/masuk/kode', ['kode' => $this->kodeSekarang()])
            ->assertRedirect('/masuk')
            ->assertSessionHas('pesan');
        $this->assertGuest();
        $this->get('/masuk/kode')->assertRedirect('/masuk');
    }

    public function test_tebakan_kode_dibatasi(): void
    {
        $this->nyalakan();
        $this->masukSandi();

        foreach (range(1, 5) as $kali) {
            $this->post('/masuk/kode', ['kode' => '000000']);
        }

        $this->post('/masuk/kode', ['kode' => $this->kodeSekarang()])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_operator_tidak_terpengaruh(): void
    {
        $this->buatAkun(Peran::Operator, 'operator');

        $this->post('/masuk', ['identitas' => 'operator', 'kata_sandi' => 'rahasia123'])
            ->assertRedirect('/operator');
        $this->assertAuthenticated();
    }

    public function test_perintah_mematikan_kode_kalau_hp_hilang(): void
    {
        $this->nyalakan();

        $this->artisan('ujian:matikan-dua-langkah', ['username' => 'pemilik'])->assertSuccessful();

        $this->assertNull($this->pemilik->fresh()->dua_langkah_rahasia);
        $this->masukSandi()->assertRedirect('/superadmin');
    }

    public function test_kode_cadangan_hanya_tampil_sekali_dan_tersimpan_sebagai_sidik(): void
    {
        $kode = $this->nyalakanDenganCadangan();

        $this->actingAs($this->pemilik->fresh())->get('/superadmin/dua-langkah/cadangan')
            ->assertRedirect('/superadmin/pengaturan');

        $mentah = Pengguna::query()->toBase()->where('id', $this->pemilik->id)->value('dua_langkah_cadangan');
        foreach ($kode as $satu) {
            $this->assertStringNotContainsString(str_replace('-', '', $satu), $mentah);
            $this->assertStringNotContainsString($satu, $mentah);
        }
    }

    public function test_masuk_dengan_kode_cadangan_sekali_pakai(): void
    {
        $kode = $this->nyalakanDenganCadangan();

        $this->masukSandi()->assertRedirect('/masuk/kode');
        $this->post('/masuk/kode', ['kode' => strtoupper($kode[0])])
            ->assertRedirect('/superadmin')
            ->assertSessionHas('pesan', 'Kode cadangan terpakai. Sisa 7.');
        $this->assertAuthenticatedAs($this->pemilik);
        $this->assertDatabaseHas('jejak_superadmin', ['aksi' => 'kode_cadangan_dipakai']);
        $this->post('/keluar');

        $this->masukSandi();
        $this->post('/masuk/kode', ['kode' => $kode[0]])->assertSessionHasErrors('kode');
        $this->assertGuest();

        $this->post('/masuk/kode', ['kode' => str_replace('-', ' ', $kode[1])])->assertRedirect('/superadmin');
        $this->assertAuthenticatedAs($this->pemilik);
        $this->assertCount(6, $this->pemilik->fresh()->dua_langkah_cadangan);
    }

    public function test_kode_cadangan_salah_ditolak(): void
    {
        $this->nyalakanDenganCadangan();

        $this->masukSandi();
        $this->post('/masuk/kode', ['kode' => 'aaaaa-aaaaa'])->assertSessionHasErrors('kode');
        $this->assertGuest();
        $this->assertCount(8, $this->pemilik->fresh()->dua_langkah_cadangan);
    }

    public function test_tanpa_kode_cadangan_tidak_bisa_masuk_tanpa_hp(): void
    {
        $this->nyalakan();

        $this->masukSandi();
        $this->post('/masuk/kode', ['kode' => 'aaaaa-aaaaa'])->assertSessionHasErrors('kode');
        $this->assertGuest();
    }

    public function test_membuat_ulang_membatalkan_kode_lama(): void
    {
        $lama = $this->nyalakanDenganCadangan();
        $pemilik = $this->pemilik->fresh();
        $baru = [];

        $this->actingAs($pemilik)->get('/superadmin/pengaturan')
            ->assertInertia(fn ($halaman) => $halaman->where('sisaCadangan', 8)->missing('dua_langkah_cadangan'));

        $this->actingAs($pemilik)->followingRedirects()->post('/superadmin/dua-langkah/cadangan')
            ->assertInertia(function ($halaman) use (&$baru) {
                $baru = $halaman->toArray()['props']['kode'];
            });
        $this->assertDatabaseHas('jejak_superadmin', ['aksi' => 'kode_cadangan_dibuat']);
        $this->post('/keluar');

        $this->masukSandi();
        $this->post('/masuk/kode', ['kode' => $lama[0]])->assertSessionHasErrors('kode');
        $this->post('/masuk/kode', ['kode' => $baru[0]])->assertRedirect('/superadmin');
    }

    public function test_perintah_server_ikut_membuang_kode_cadangan(): void
    {
        $this->nyalakanDenganCadangan();

        $this->artisan('ujian:matikan-dua-langkah', ['username' => 'pemilik'])->assertSuccessful();

        $this->assertNull($this->pemilik->fresh()->dua_langkah_cadangan);
    }
}
