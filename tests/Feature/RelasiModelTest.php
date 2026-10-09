<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\BukaKembali;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\PesertaUjian;
use App\Models\PilihanSoal;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Menyusun satu rantai data dari sekolah sampai jawaban, lalu menelusurinya
// balik lewat relasi. Yang diuji bukan aturan bisnis melainkan kecocokan model
// dengan skema, yaitu nama tabel, kunci asing, dan cast kolom.
class RelasiModelTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_rantai_data_dari_sekolah_sampai_jawaban_bisa_ditelusuri(): void
    {
        $guru = $this->buatAkun(Peran::Guru, 'budi');
        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');
        $sekolah = Sekolah::firstOrFail();

        $tahunAjaran = TahunAjaran::create([
            'sekolah_id' => $sekolah->id,
            'nama' => '2026/2027',
            'semester' => 1,
            'aktif' => true,
        ]);

        $kelas = Kelas::create([
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama' => 'XII DKV 1',
            'tingkat' => 12,
            'wali_kelas_id' => $guru->id,
        ]);
        $kelas->siswa()->attach($siswa->id, ['nomor_absen' => 7]);

        $mapel = Mapel::create([
            'sekolah_id' => $sekolah->id,
            'kode' => 'DKV',
            'nama' => 'Desain Komunikasi Visual',
        ]);

        $soal = Soal::create([
            'sekolah_id' => $sekolah->id,
            'mapel_id' => $mapel->id,
            'jenis' => 'pg',
            'teks' => 'Jenis huruf yang memiliki kait di ujung batangnya disebut',
            'bab' => 'Tipografi',
            'level' => 'pengetahuan',
            'tingkat' => 12,
            'bobot' => 1,
            'pembuat_id' => $guru->id,
            'sidik_teks' => str_repeat('a', 64),
        ]);

        $benar = PilihanSoal::create(['soal_id' => $soal->id, 'urutan' => 0, 'teks' => 'Serif', 'benar' => true]);
        PilihanSoal::create(['soal_id' => $soal->id, 'urutan' => 1, 'teks' => 'Sans serif']);

        $paket = PaketUjian::create([
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mapel_id' => $mapel->id,
            'nama' => 'UAS Ganjil DKV XII',
            'jenis_ujian' => 'UAS',
            'durasi_menit' => 90,
            'dibuat_oleh' => $guru->id,
        ]);
        $paket->soal()->attach($soal->id, ['urutan' => 1, 'bobot' => 1]);
        $paket->kelas()->attach($kelas->id);

        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama' => 'UAS Ganjil Sesi 1 Ruang 3',
            'ruangan' => 'Ruang 3',
            'pengawas_id' => $guru->id,
            'jadwal_mulai' => now(),
            'jadwal_selesai' => now()->addHours(2),
        ]);

        $peserta = PesertaUjian::create([
            'sesi_id' => $sesi->id,
            'siswa_id' => $siswa->id,
            'paket_id' => $paket->id,
            'waktu_selesai' => now()->addMinutes(90),
        ]);

        $jawaban = Jawaban::create([
            'peserta_id' => $peserta->id,
            'soal_id' => $soal->id,
            'pilihan_ids' => [$benar->id],
        ]);

        BukaKembali::create([
            'peserta_id' => $peserta->id,
            'oleh_id' => $guru->id,
            'alasan' => 'perangkat_rusak',
            'tambahan_menit' => 15,
            'jawaban_beku' => [['soal_id' => $soal->id, 'pilihan_ids' => [$benar->id]]],
            'waktu_selesai_lama' => $peserta->waktu_selesai,
        ]);

        LogAudit::create([
            'sekolah_id' => $sekolah->id,
            'aktor_id' => $guru->id,
            'aksi' => 'buka_kembali',
            'obyek_tipe' => 'peserta_ujian',
            'obyek_id' => $peserta->id,
            'rincian' => ['tambahan_menit' => 15],
            'ip' => '192.168.1.10',
        ]);

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-11-24',
            'jumlah_soal_ditulis' => 40,
        ]);

        // Menurun dari sekolah.
        $this->assertSame('2026/2027', $sekolah->tahunAjaran->first()->nama);
        $this->assertSame('XII DKV 1', $tahunAjaran->kelas->first()->nama);
        $this->assertSame($siswa->id, $kelas->siswa->first()->id);
        $this->assertSame(7, $kelas->siswa->first()->pivot->nomor_absen);
        $this->assertCount(2, $soal->pilihan);
        $this->assertSame(1, $paket->soal->first()->pivot->urutan);
        $this->assertSame($peserta->id, $sesi->peserta->first()->id);
        $this->assertSame($jawaban->id, $peserta->jawaban->first()->id);
        $this->assertSame(15, $peserta->bukaKembali->first()->tambahan_menit);

        // Menaik dari jawaban.
        $this->assertSame($soal->id, $jawaban->soal->id);
        $this->assertSame($siswa->id, $jawaban->peserta->siswa->id);
        $this->assertSame($paket->id, $jawaban->peserta->paket->id);
        $this->assertSame($mapel->id, $jawaban->soal->mapel->id);
        $this->assertSame($guru->id, $jawaban->soal->pembuat->id);
        $this->assertSame($guru->id, $sesi->pengawas->id);
        $this->assertSame($guru->id, $kelas->waliKelas->id);
        $this->assertSame($paket->id, $guru->paketDibuat->first()->id);
        $this->assertSame($kelas->id, $paket->kelas->first()->id);

        // Kolom yang butuh cast khusus.
        $this->assertSame([$benar->id], $jawaban->fresh()->pilihan_ids);
        $this->assertSame(15, LogAudit::firstOrFail()->rincian['tambahan_menit']);
        $this->assertSame([$benar->id], BukaKembali::firstOrFail()->jawaban_beku[0]['pilihan_ids']);
        $this->assertSame('2026-11-24', PeriodeSetoran::firstOrFail()->tenggat->toDateString());
        $this->assertNotNull($jawaban->fresh()->diperbarui_pada);
    }
}
