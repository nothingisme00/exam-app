<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\LogAudit;
use App\Models\Pengguna;
use App\Models\PilihanSoal;
use App\Models\Soal;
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

    // Tautan dari situs lain tetap membawa kuki Lax, jadi seseorang bisa
    // membuat catatan percobaan atas nama guru. Asal permintaan ikut dicatat
    // supaya kunjungan dari dalam aplikasi bisa dibedakan. Audit November 2026.
    public function test_catatan_percobaan_menyimpan_asal_permintaan(): void
    {
        $this->actingAs($this->guru)
            ->withHeader('Sec-Fetch-Site', 'cross-site')
            ->get('/guru/paket/'.$this->paket->id);

        $this->assertSame('cross-site', LogAudit::where('aksi', 'lihat_paket_terkunci')->value('rincian')['asal'] ?? null);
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

    // Jadwal bertanggal lampau dulu membuka segel walaupun ruangnya tidak
    // pernah dibuka. Operator bisa membaca soal tanpa tercatat lalu menghapus
    // jadwalnya supaya tersegel lagi. Audit November 2026.
    public function test_jadwal_lampau_yang_tidak_pernah_dibuka_tidak_membuka_segel(): void
    {
        $bayangan = $this->sesi->replicate()->fill([
            'ruangan' => 'Ruang Bayangan',
            'jadwal_mulai' => now()->subDay(),
            'jadwal_selesai' => now()->subDay()->addHour(),
        ]);
        $bayangan->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null])->save();
        $bayangan->peserta()->create([
            'siswa_id' => $this->buatAkun(Peran::Siswa, 'siswalain1')->id,
            'paket_id' => $this->paket->id,
        ]);

        $this->actingAs($this->panitia)->get('/operator/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', true)->has('soal', 0)
        );
    }

    public function test_paket_terkunci_tanpa_jadwal_tetap_tersegel(): void
    {
        $this->peserta->delete();

        $this->actingAs($this->guru)->get('/guru/paket/'.$this->paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('isiTersegel', true)
        );
    }

    // Segel pernah tembus lewat layar Hasil, audit 9 Oktober 2026. Analisis
    // butir di rekap menampilkan semua soal beserta kuncinya, jadi guru
    // pembuat bisa membacanya sebelum ujian tanpa tercatat.
    public function test_rekap_paket_tersegel_tidak_membuka_isinya(): void
    {
        $this->actingAs($this->guru)
            ->get('/guru/hasil/'.$this->paket->id.'/rekap')
            ->assertRedirect('/guru/hasil')
            ->assertSessionHas('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');

        $this->assertSame(1, LogAudit::where('aksi', 'lihat_paket_terkunci')->count());
    }

    public function test_koreksi_dan_unduh_paket_tersegel_ditolak(): void
    {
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

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi')->assertRedirect('/guru/hasil');
        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/koreksi/'.$esai->id)->assertRedirect('/guru/hasil');
        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/peserta/'.$this->peserta->id)->assertRedirect('/guru/hasil');
        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/unduh')->assertRedirect('/guru/hasil');
        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/cetak')->assertRedirect('/guru/hasil');
    }

    // Kunci yang sudah diperiksa operator saat mengunci tidak boleh berubah
    // diam diam sebelum ujian.
    public function test_kunci_paket_tersegel_tidak_bisa_diubah_dari_hasil(): void
    {
        $soal = $this->soalPaket[0];
        $salah = $this->pilihanSalah($soal);

        $this->actingAs($this->guru)
            ->post('/guru/hasil/'.$this->paket->id.'/perbaiki-kunci', ['soal_id' => $soal->id, 'pilihan_id' => [$salah]])
            ->assertRedirect('/guru/hasil');

        $this->assertFalse(PilihanSoal::find($salah)->benar);
    }

    public function test_daftar_hasil_menandai_paket_tersegel(): void
    {
        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.tersegel', true)
        );
    }

    public function test_rekap_terbuka_begitu_ujiannya_mulai(): void
    {
        $this->sesi->forceFill(['jadwal_mulai' => now()->subMinutes(5)])->save();

        $this->actingAs($this->guru)->get('/guru/hasil/'.$this->paket->id.'/rekap')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component('Guru/RekapNilai')->has('butir', 3)
        );

        $this->actingAs($this->guru)->get('/guru/hasil')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.tersegel', false)
        );
    }
}
