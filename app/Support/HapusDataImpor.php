<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

// Hapus data yang terlanjur diimpor supaya berkasnya bisa diunggah ulang,
// keputusan pemilik produk 16 November 2026. Satu tombol di tiap halaman impor.
//
// Yang sudah dipakai selalu dilewati, karena banyak kunci asing ke siswa
// memakai CASCADE dan menghapusnya diam diam membuang nilai: siswa yang sudah
// ikut ujian atau punya nilai buku dan rapor, guru yang sudah membuat paket
// atau soal, memegang buku nilai, atau mengawas, dan mapel yang sudah dipakai.
// Subkueri NOT IN selalu menyaring NULL, kalau tidak hasilnya kosong semua.
class HapusDataImpor
{
    /** @return array{siswa: int, kelas: int, dilewati: int} */
    public static function siswa(int $sekolahId): array
    {
        $tahun = TahunAjaran::aktif($sekolahId);
        $kelasTahunIni = Kelas::where('tahun_ajaran_id', $tahun?->id)->select('id');

        // Siswa kelas tahun ajaran ini, ditambah siswa yang tidak punya kelas.
        $calon = Pengguna::where('sekolah_id', $sekolahId)
            ->where('peran', Peran::Siswa)
            ->where(fn ($isi) => $isi
                ->whereIn('id', DB::table('anggota_kelas')->whereIn('kelas_id', $kelasTahunIni)->select('siswa_id'))
                ->orWhereNotIn('id', DB::table('anggota_kelas')->select('siswa_id')));

        $boleh = (clone $calon)
            ->whereNotIn('id', DB::table('peserta_ujian')->select('siswa_id'))
            ->whereNotIn('id', self::kolom('nilai_buku', 'siswa_id'))
            ->whereNotIn('id', self::kolom('nilai_harian', 'siswa_id'))
            ->whereNotIn('id', self::kolom('nilai_rapor', 'siswa_id'))
            ->whereNotIn('id', self::kolom('rapor_siswa', 'siswa_id'));

        return DB::transaction(function () use ($calon, $boleh, $kelasTahunIni) {
            $semua = $calon->count();
            $siswa = $boleh->delete();

            // Kelas yang jadi kosong ikut dihapus, kecuali yang sudah dipakai
            // paket, buku nilai, atau rapor, karena CASCADE ikut membuangnya.
            $kelas = Kelas::whereIn('id', $kelasTahunIni)
                ->whereNotIn('id', DB::table('anggota_kelas')->select('kelas_id'))
                ->whereNotIn('id', DB::table('paket_kelas')->select('kelas_id'))
                ->whereNotIn('id', DB::table('buku_nilai')->select('kelas_id'))
                ->whereNotIn('id', DB::table('rapor_siswa')->select('kelas_id'))
                ->delete();

            return ['siswa' => $siswa, 'kelas' => $kelas, 'dilewati' => $semua - $siswa];
        });
    }

    /** @return array{guru: int, dilewati: int} */
    public static function guru(int $sekolahId): array
    {
        $calon = Pengguna::where('sekolah_id', $sekolahId)->where('peran', Peran::Guru);

        $boleh = (clone $calon)
            ->whereNotIn('id', self::kolom('paket_ujian', 'dibuat_oleh'))
            ->whereNotIn('id', self::kolom('soal', 'pembuat_id'))
            ->whereNotIn('id', self::kolom('buku_nilai', 'guru_id'))
            ->whereNotIn('id', self::kolom('sesi_ujian', 'pengawas_id'));

        return DB::transaction(function () use ($calon, $boleh) {
            $semua = $calon->count();
            $guru = $boleh->delete();

            return ['guru' => $guru, 'dilewati' => $semua - $guru];
        });
    }

    /** @return array{mapel: int, dilewati: int} */
    public static function mapel(int $sekolahId): array
    {
        $calon = Mapel::where('sekolah_id', $sekolahId);

        $boleh = (clone $calon)
            ->whereNotIn('id', self::kolom('paket_ujian', 'mapel_id'))
            ->whereNotIn('id', self::kolom('soal', 'mapel_id'))
            ->whereNotIn('id', self::kolom('buku_nilai', 'mapel_id'));

        return DB::transaction(function () use ($calon, $boleh) {
            $semua = $calon->count();
            $mapel = $boleh->delete();

            return ['mapel' => $mapel, 'dilewati' => $semua - $mapel];
        });
    }

    private static function kolom(string $tabel, string $kolom): Builder
    {
        return DB::table($tabel)->whereNotNull($kolom)->select($kolom);
    }
}
