<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\LogAudit;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Soal bocor sebelum ujian hampir selalu lewat orang dalam. Karena itu paket
// yang sudah dikunci tidak bisa dibaca siapapun termasuk pembuatnya sampai
// waktu mulai, dan setiap percobaan melihat tercatat permanen.
class PaketTerkunciTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->panitia = $this->buatAkun(Peran::Operator, 'panitia');
        $this->sesi->forceFill(['jadwal_mulai' => now()->addDay(), 'jadwal_selesai' => now()->addDay()->addHours(2)])->save();
    }

    public function test_guru_tidak_bisa_membaca_isi_paket_yang_sudah_dikunci(): void
    {
        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('isiTersegel', true)
                ->has('soal', 0)
                ->where('ringkasan.jumlah_soal', 3)
        );
    }

    public function test_percobaan_membaca_paket_terkunci_tercatat(): void
    {
        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id);

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'lihat_paket_terkunci',
            'obyek_tipe' => 'paket_ujian',
            'obyek_id' => $this->paket->id,
            'aktor_id' => $this->guru->id,
        ]);
    }

    public function test_panitia_pun_tidak_bisa_membacanya_setelah_dikunci(): void
    {
        $this->actingAs($this->panitia)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', true)->has('soal', 0)
        );

        $this->assertSame(1, LogAudit::where('aksi', 'lihat_paket_terkunci')->count());
    }

    public function test_panitia_tetap_bisa_memeriksa_paket_yang_baru_diajukan(): void
    {
        $this->paket->forceFill(['status' => 'diajukan', 'dikunci_pada' => null])->save();

        $this->actingAs($this->panitia)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', false)->has('soal', 3)
        );

        $this->assertSame(0, LogAudit::count(), 'Paket yang belum dikunci bukan rahasia.');
    }

    public function test_segel_terbuka_sendiri_begitu_ujiannya_mulai(): void
    {
        $this->sesi->forceFill([
            'jadwal_mulai' => now()->subMinutes(5),
            'jadwal_selesai' => now()->addHours(2),
        ])->save();

        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', false)->has('soal', 3)
        );

        $this->assertSame(0, LogAudit::count());
    }

    public function test_paket_terkunci_tanpa_jadwal_tetap_tersegel(): void
    {
        $this->peserta->delete();

        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', true)
        );
    }
}
