<?php

namespace Tests\Concerns;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Models\TahunAjaran;

// Satu guru, satu mapel, dan satu kelas. Hak guru datang dari paket yang dia
// buat sendiri lewat buatPaketDraf, bukan dari tabel pengampu yang sudah
// dihapus.
trait MembuatBankSoal
{
    use MembuatAkun;

    protected Pengguna $guru;

    protected Mapel $mapel;

    protected Kelas $kelas;

    protected TahunAjaran $tahun;

    protected function siapkanGuru(): void
    {
        $this->guru = $this->buatAkun(Peran::Guru, 'budi');

        $this->tahun = TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);

        $this->mapel = Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kode' => 'MTK',
            'nama' => 'Matematika',
        ]);

        $this->kelas = Kelas::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
        ]);
    }

    protected function mapelLain(): Mapel
    {
        return Mapel::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kode' => 'BIN',
            'nama' => 'Bahasa Indonesia',
        ]);
    }

    protected function isianPilihanGanda(array $ganti = []): array
    {
        return [
            'mapel_id' => $this->mapel->id,
            'jenis' => 'pg',
            'teks' => 'Berapakah hasil dari 7 dikali 8?',
            'bab' => 'Perkalian',
            'level' => 'pengetahuan',
            'tingkat' => 12,
            'bobot' => 1,
            'pilihan' => ['54', '56', '63', '48', ''],
            'kunci' => 1,
            ...$ganti,
        ];
    }

    protected function isianPgk(array $ganti = []): array
    {
        return [
            'mapel_id' => $this->mapel->id,
            'jenis' => 'pgk',
            'teks' => 'Manakah yang termasuk bilangan prima?',
            'bab' => 'Bilangan',
            'level' => 'aplikasi',
            'tingkat' => 12,
            'bobot' => 2,
            'pilihan' => ['2', '4', '5', '9', ''],
            'kunci' => [0, 2],
            ...$ganti,
        ];
    }

    protected function isianEsai(array $ganti = []): array
    {
        return [
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga beserta contohnya.',
            'bab' => 'Bangun Datar',
            'level' => 'penalaran',
            'tingkat' => 12,
            'bobot' => 10,
            ...$ganti,
        ];
    }

    // Sejumlah soal pilihan ganda langsung di database, untuk menguji perakitan
    // paket tanpa harus melewati formulir satu per satu.
    protected function isiBankSoal(int $jumlah, string $bab, string $level = 'pengetahuan'): array
    {
        $dibuat = [];

        for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
            $soal = Soal::create([
                'sekolah_id' => $this->guru->sekolah_id,
                'mapel_id' => $this->mapel->id,
                'jenis' => 'pg',
                'teks' => $bab.' nomor '.$nomor,
                'bab' => $bab,
                'level' => $level,
                'bobot' => 1,
                'status' => 'aktif',
                'pembuat_id' => $this->guru->id,
            ]);

            $soal->pilihan()->create(['urutan' => 0, 'teks' => 'Jawaban tepat', 'benar' => true]);
            $soal->pilihan()->create(['urutan' => 1, 'teks' => 'Jawaban keliru', 'benar' => false]);

            $dibuat[] = $soal;
        }

        return $dibuat;
    }

    protected function buatPaketDraf(array $ganti = []): PaketUjian
    {
        return PaketUjian::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'mapel_id' => $this->mapel->id,
            'nama' => 'UAS Ganjil Matematika',
            'jenis_ujian' => 'UAS',
            'tingkat' => $this->kelas->tingkat,
            'durasi_menit' => 90,
            'status' => 'draf',
            'dibuat_oleh' => $this->guru->id,
            ...$ganti,
        ]);
    }

    // Menaruh satu soal ke dalam paket yang sudah dikunci. Sesudah ini soal
    // dianggap pernah diujikan dan tidak boleh ditimpa.
    protected function kunciKeDalamPaket(Soal $soal): PaketUjian
    {
        $paket = PaketUjian::create([
            'sekolah_id' => $soal->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'mapel_id' => $soal->mapel_id,
            'nama' => 'UAS Ganjil Matematika',
            'jenis_ujian' => 'UAS',
            'durasi_menit' => 90,
            'status' => 'terkunci',
            'dikunci_pada' => now(),
        ]);

        $paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => $soal->bobot]);

        return $paket;
    }
}
