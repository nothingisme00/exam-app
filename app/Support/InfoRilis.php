<?php

namespace App\Support;

use App\Models\PaketUjian;
use Illuminate\Support\Facades\DB;

// Isi kartu "Rilis nilai ke siswa?", mengikuti gambar contoh pemilik produk 8
// Desember 2026. Dipakai daftar Hasil, Rekap nilai, layar selesai Koreksi esai,
// dan beranda guru, supaya keempatnya menyebut angka yang sama. Pemanggil yang
// memeriksa dulu bahwa nilainya memang siap dirilis (ujian selesai, esai beres).
class InfoRilis
{
    public static function isi(PaketUjian $paket, ?array $butir = null): ?array
    {
        $belum = $paket->peserta()->where('status', 'dikumpulkan')->where('dirilis', false);
        $siswa = (clone $belum)->count();

        if ($siswa === 0) {
            return null;
        }

        // Sesudah jawaban mentah dibuang, analisis butir menganggap semua soal
        // tidak pernah dijawab benar, jadi tidak dibaca.
        $butir = $paket->jawaban_dibuang_pada === null ? $butir ?? AnalisisButir::hitung($paket) : [];

        $rata = $paket->peserta()->where('status', 'dikumpulkan')->avg('nilai');

        return [
            'siswa' => $siswa,
            // Kelas siswa yang menerima nilai, di tahun ajaran paketnya.
            'kelas' => DB::table('anggota_kelas')
                ->join('kelas', 'kelas.id', '=', 'anggota_kelas.kelas_id')
                ->where('kelas.tahun_ajaran_id', $paket->tahun_ajaran_id)
                ->whereIn('anggota_kelas.siswa_id', (clone $belum)->select('siswa_id'))
                ->distinct()
                ->count('kelas.id'),
            'rata_rata' => $rata === null ? null : round((float) $rata, 2),
            // Supaya kartu tidak menjanjikan siswa melihat nilainya kalau
            // operator tidak mengizinkan.
            'tampilkan_nilai' => (bool) $paket->tampilkan_nilai,
            // Esai tidak punya kunci, jadi tidak ikut.
            'perlu_diperiksa' => collect($butir)
                ->where('perlu_diperiksa', true)
                ->where('jenis', '!=', 'esai')
                ->count(),
        ];
    }
}
