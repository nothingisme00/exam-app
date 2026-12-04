<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use MembuatAkun;
    use MembuatSesiUjian;
    use RefreshDatabase;

    public function test_beranda_membawa_nama_dan_peran_yang_sedang_masuk(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->actingAs($guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Guru/Beranda')
                ->where('pengguna.nama', 'Pengguna Uji')
                ->where('pengguna.peran', 'guru')
        );
    }

    // Kalender di kolom kanan menandai batas pengumpulan soal dan jadwal
    // ujian paket guru itu sendiri. Ujian paket guru lain tidak ikut, karena
    // hak guru hanya atas paket buatannya.
    public function test_kalender_guru_menandai_tenggat_dan_ujian_paketnya_sendiri(): void
    {
        $this->siapkanSesi();

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UTS',
            'tenggat' => '2026-10-14',
        ]);

        $guruLain = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Guru,
            'nama' => 'Guru Lain',
            'identitas' => 'gurulain',
            'kata_sandi' => 'rahasia123',
        ]);
        $paketLain = $this->buatPaketDraf(['nama' => 'UAS Fisika', 'dibuat_oleh' => $guruLain->id]);
        $this->sesi->peserta()->create([
            'siswa_id' => $this->buatAkun(Peran::Siswa, '0059999999')->id,
            'paket_id' => $paketLain->id,
        ]);

        $tanggalSesi = $this->sesi->jadwal_mulai->toDateString();

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('tanggal', 2)
                ->where('tanggal.0.tanggal', min('2026-10-14', $tanggalSesi))
                ->where('tanggal', fn ($daftar) => collect($daftar)->contains('teks', 'Batas pengumpulan soal UTS')
                    && collect($daftar)->contains(fn ($satu) => $satu['teks'] === 'UAS Ganjil Matematika' && str_starts_with($satu['keterangan'], '1 kelas · '))
                    && ! collect($daftar)->contains(fn ($satu) => str_contains($satu['teks'], 'Fisika')))
        );
    }

    // Bilah samping bisa dipersempit jadi ikon saja, jadi tiap butir menu
    // wajib punya nama ikonnya. Disusun server bersama menunya, supaya tidak
    // ada dua tempat yang harus dijaga cocok.
    public function test_tiap_butir_menu_punya_nama_ikon(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tautan.0.butir.0.ikon', 'beranda')
                ->where('tautan.2.butir.0.ikon', 'pantau')
        );
    }

    // Menu operator disusun menurut urutan kerja sejak 3 Desember 2026, dan
    // kelompok berjudul bisa dilipat di layar. Pengaturan tetap paling bawah
    // karena paling jarang dibuka.
    public function test_menu_operator_urut_kerja_dengan_kelompok_lipat(): void
    {
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        $this->actingAs($operator)->get('/operator/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tautan.0.judul', '')
                ->where('tautan.1.judul', 'Persiapan ujian')
                ->where('tautan.1.butir', fn ($butir) => collect($butir)->pluck('nama')->all() === ['Setoran soal', 'Paket ujian', 'Jadwal ujian'])
                ->where('tautan.1.butir.1.sedang', true)
                ->where('tautan.2.judul', '')
                ->where('tautan.2.butir', fn ($butir) => collect($butir)->pluck('nama')->all() === ['Hari ujian', 'Hasil ujian', 'Rapor'])
                ->where('tautan.2.butir.0.alamat', '/pengawas')
                ->where('tautan.3.judul', 'Data induk')
                ->where('tautan.3.butir', fn ($butir) => collect($butir)->pluck('nama')->all() === ['Mata pelajaran', 'Guru', 'Siswa'])
                ->where('tautan.4.judul', 'Lainnya')
                ->where('tautan.4.butir.1.nama', 'Pengaturan')
                ->where('tautan.4.butir.1.alamat', '/operator/pengaturan')
                ->where('tautan.4.butir.1.ikon', 'pengaturan')
        );
    }

    // PRD bagian 3: pengawas bukan jenis akun melainkan penugasan. Guru yang
    // ditugaskan mengawas hanya punya tombol pengawas selama sesinya berjalan,
    // jadi butirnya muncul dan hilang sendiri.
    public function test_menu_guru_memunculkan_papan_pantau_hanya_saat_ditugaskan(): void
    {
        $this->siapkanSesi();

        // Empat pintu tetap sejak Nilai ditambah 28 Oktober 2026.
        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->where('tautan.0.butir.3.nama', 'Nilai')
                ->where('tautan.0.butir.4.nama', 'Pengawasan')
        );

        $this->sesi->update(['pengawas_id' => null]);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('tautan.0.butir', 4)
        );
    }

    public function test_tiap_peran_punya_halaman_berandanya_sendiri(): void
    {
        $halaman = [
            'admin' => ['/operator', 'Operator/Beranda', Peran::Operator],
            'panitia' => ['/operator', 'Operator/Beranda', Peran::Operator],
            'siswa' => ['/siswa', 'Siswa/Beranda', Peran::Siswa],
        ];

        foreach ($halaman as $identitas => [$alamat, $komponen, $peran]) {
            $this->actingAs($this->buatAkun($peran, $identitas))
                ->get($alamat)
                ->assertInertia(fn (AssertableInertia $p) => $p->component($komponen));
        }
    }
}
