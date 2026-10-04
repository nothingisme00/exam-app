<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\Soal;
use App\Support\PemakaianSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

class PemakaianTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    public function test_sekolah_yang_melewati_batas_paketnya_ditandai(): void
    {
        $paket = PaketLangganan::create([
            'nama' => 'Kecil',
            'harga' => 1000000,
            'lama_bulan' => 12,
            'batas_siswa' => 2,
        ]);

        $sekolah = Sekolah::create(['nama' => 'SMK Uji', 'aktif' => true, 'paket_id' => $paket->id]);

        foreach (['0051234567', '0051234568', '0051234569'] as $nisn) {
            Pengguna::create([
                'sekolah_id' => $sekolah->id,
                'peran' => Peran::Siswa,
                'nama' => 'Siswa '.$nisn,
                'identitas' => $nisn,
                'kata_sandi' => 'rahasia123',
            ]);
        }

        $pakai = PemakaianSekolah::untuk($sekolah->fresh());

        $this->assertSame(3, $pakai['siswa']);
        $this->assertSame(2, $pakai['batas_siswa']);
        $this->assertTrue($pakai['lewat_batas']);
    }

    // Angka ini yang dipantau superadmin untuk tahu kapan servernya perlu
    // ditambah, jadi kalau salah hitung keputusannya ikut salah. Dua
    // kesalahannya: berkas yang dipakai bersama dihitung berulang, dan gambar
    // cerita tidak ikut sama sekali.
    public function test_berkas_yang_dipakai_bersama_hanya_dihitung_sekali(): void
    {
        Storage::fake('public');
        $this->siapkanGuru();

        $berkas = 'soal/'.str_repeat('a', 64).'.webp';
        Storage::disk('public')->put($berkas, str_repeat('x', 1048576));

        $paket = $this->buatPaketDraf();

        foreach (['Soal pertama', 'Soal kedua'] as $teks) {
            $soal = Soal::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'mapel_id' => $this->mapel->id,
                'jenis' => 'pg',
                'teks' => $teks,
                'gambar' => $berkas,
                'bobot' => 1,
                'status' => 'aktif',
                'pembuat_id' => $this->guru->id,
            ]);

            $paket->soal()->attach($soal->id, ['urutan' => $soal->id, 'bobot' => 1]);
        }

        $pakai = PemakaianSekolah::untuk($this->guru->sekolah);

        $this->assertSame(1.0, $pakai['gambar_mb'], 'Satu berkas satu megabita, walaupun dirujuk dua soal.');
    }

    public function test_gambar_cerita_ikut_dihitung(): void
    {
        Storage::fake('public');
        $this->siapkanGuru();

        $berkas = 'soal/'.str_repeat('b', 64).'.webp';
        Storage::disk('public')->put($berkas, str_repeat('x', 1048576));

        $this->buatPaketDraf()->stimulus()->create(['teks' => 'Bacalah teks berikut.', 'gambar' => $berkas]);

        $pakai = PemakaianSekolah::untuk($this->guru->sekolah);

        $this->assertSame(1.0, $pakai['gambar_mb'], 'Gambar cerita juga memakan cakram.');
    }
}
