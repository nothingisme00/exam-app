<?php

namespace Tests\Feature;

use App\Enums\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class KataSandiKartuTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_kata_sandi_kartu_bisa_dibaca_lagi_dan_tersimpan_terkunci(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');
        $siswa->update(['kata_sandi_kartu' => 'k7m2xq']);

        // Admin harus bisa membacanya lagi untuk mencetak ulang kartu.
        $this->assertSame('k7m2xq', $siswa->fresh()->kata_sandi_kartu);

        // Yang ada di database bukan kata sandinya, melainkan bentuk terkuncinya.
        $mentah = DB::table('pengguna')->where('id', $siswa->id)->value('kata_sandi_kartu');
        $this->assertNotSame('k7m2xq', $mentah);
        $this->assertStringNotContainsString('k7m2xq', $mentah);
    }
}
