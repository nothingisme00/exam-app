<?php

namespace Tests\Feature;

use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Seluruh perhitungan waktu ujian bertumpu pada satu hal: titik waktu yang
// ditulis aplikasi harus sama persis dengan yang dibaca kembali. Kalau
// sambungan database memakai zona waktu berbeda dari aplikasi, setiap
// waktu_selesai bergeser berjam jam tanpa ada yang menyadarinya.
class WaktuServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_aplikasi_memakai_jam_dinding_sekolah(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    // Yang berbahaya bukan pilihan zonanya, melainkan kalau sambungan
    // database memakai zona yang berbeda dari aplikasi diam diam.
    public function test_sambungan_database_memakai_zona_yang_sama(): void
    {
        $this->assertSame(config('app.timezone'), DB::selectOne('show timezone')->TimeZone);
    }

    public function test_titik_waktu_yang_ditulis_terbaca_kembali_apa_adanya(): void
    {
        $sekarang = now();

        $sekolah = Sekolah::create(['nama' => 'SMK Uji Waktu', 'aktif' => true]);

        $this->assertLessThan(
            5,
            abs($sekolah->fresh()->created_at->diffInSeconds($sekarang)),
            'Waktu tersimpan bergeser. Periksa timezone sambungan pgsql di config/database.php.',
        );
    }
}
