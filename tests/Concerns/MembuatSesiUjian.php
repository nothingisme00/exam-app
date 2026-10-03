<?php

namespace Tests\Concerns;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Models\Soal;
use Illuminate\Testing\TestResponse;

// Satu ruang yang sudah dibuka pengawas, berisi satu siswa dengan paket
// terkunci. Bentuk terkecil untuk menguji mesin ujian.
trait MembuatSesiUjian
{
    use MembuatBankSoal;

    protected Pengguna $siswa;

    protected SesiUjian $sesi;

    protected PaketUjian $paket;

    protected PesertaUjian $peserta;

    /** @var array<int, Soal> */
    protected array $soalPaket;

    protected function siapkanSesi(int $jumlahSoal = 3): void
    {
        $this->siapkanGuru();

        $this->siswa = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Siti Rahma',
            'identitas' => '0051234567',
            'kata_sandi' => 'rahasia123',
        ]);

        $this->kelas->siswa()->attach($this->siswa->id, ['nomor_absen' => 1]);

        $this->paket = $this->buatPaketDraf([
            'nama' => 'UAS Ganjil Matematika',
            'status' => 'terkunci',
            'dikunci_pada' => now(),
            'durasi_menit' => 90,
        ]);

        $this->soalPaket = $this->isiBankSoal($jumlahSoal, 'Aljabar');

        foreach ($this->soalPaket as $nomor => $soal) {
            $this->paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        $this->sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'pengawas_id' => $this->guru->id,
            'jadwal_mulai' => now()->subMinutes(10),
            'jadwal_selesai' => now()->addHours(2),
            'status' => 'berjalan',
            'token' => '482913',
            'token_dibuka_pada' => now()->subMinutes(5),
        ]);

        // Sesinya sudah dibuka, jadi daftar hadirnya sudah diisi pengawas.
        $this->peserta = $this->sesi->peserta()->create([
            'siswa_id' => $this->siswa->id,
            'paket_id' => $this->paket->id,
            'status' => 'belum_masuk',
            'hadir' => true,
        ]);
    }

    protected function mulaiUjian(string $token = '482913'): array
    {
        $balasan = $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => $token]);

        $balasan->assertOk();

        return $balasan->json();
    }

    // Pengawas menekan tombol izinkan masuk ulang. Tanpa ini siswa tidak bisa
    // masuk lagi dari perangkat lain, sesuai PRD bagian 9.5.
    protected function izinkanMasukUlang(): void
    {
        $this->peserta->forceFill(['token_sesi' => null])->save();
    }

    protected function kirimSinkron(string $tokenSesi, array $perubahan, string $alamat = 'sinkron'): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson(
            '/api/ujian/'.$alamat,
            ['perubahan' => $perubahan],
            ['X-Token-Sesi' => $tokenSesi],
        );
    }

    // Nomor pilihan yang benar untuk satu soal. Dipakai menguji penilaian,
    // bukan dikirim ke perangkat siswa.
    protected function pilihanBenar(Soal $soal): int
    {
        return $soal->pilihan()->where('benar', true)->value('id');
    }

    protected function pilihanSalah(Soal $soal): int
    {
        return $soal->pilihan()->where('benar', false)->value('id');
    }
}
