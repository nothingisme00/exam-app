<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\Soal;
use Illuminate\Support\Facades\DB;

// Ringkasan pemakaian satu sekolah. Dipakai superadmin untuk menentukan
// harga dan untuk tahu kapan servernya perlu ditambah.
//
// Batas paket tidak pernah menghalangi sekolah menambah siswa. Ia hanya
// menandai, karena memblokir penambahan siswa di tengah tahun ajaran
// merugikan siswanya, bukan sekolahnya. Yang menagih tetap manusia.
class PemakaianSekolah
{
    public static function untuk(Sekolah $sekolah): array
    {
        $siswa = self::jumlahPeran($sekolah, Peran::Siswa);
        $guru = self::jumlahPeran($sekolah, Peran::Guru);
        $paket = $sekolah->paket;

        $batasSiswa = $paket?->batas_siswa;
        $batasGuru = $paket?->batas_guru;

        return [
            'siswa' => $siswa,
            'guru' => $guru,
            'operator' => self::jumlahPeran($sekolah, Peran::Operator),
            'soal' => Soal::where('sekolah_id', $sekolah->id)->count(),
            'paket_ujian' => PaketUjian::where('sekolah_id', $sekolah->id)->count(),
            'ujian_selesai' => self::ujianSelesai($sekolah),
            'gambar_mb' => self::besarGambar($sekolah),
            'nama_paket' => $paket?->nama,
            'batas_siswa' => $batasSiswa,
            'batas_guru' => $batasGuru,
            'lewat_batas' => ($batasSiswa !== null && $siswa > $batasSiswa)
                || ($batasGuru !== null && $guru > $batasGuru),
        ];
    }

    private static function jumlahPeran(Sekolah $sekolah, Peran $peran): int
    {
        return Pengguna::where('sekolah_id', $sekolah->id)->where('peran', $peran)->count();
    }

    private static function ujianSelesai(Sekolah $sekolah): int
    {
        return DB::table('peserta_ujian')
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->where('paket_ujian.sekolah_id', $sekolah->id)
            ->where('peserta_ujian.status', 'dikumpulkan')
            ->count();
    }

    // Dihitung dari berkas yang benar benar ada di cakram, bukan dari jumlah
    // baris, karena yang membebani server adalah berkasnya.
    private static function besarGambar(Sekolah $sekolah): float
    {
        $berkas = Soal::where('sekolah_id', $sekolah->id)
            ->whereNotNull('gambar')
            ->pluck('gambar');

        $jumlah = 0;

        foreach ($berkas as $satu) {
            $jalur = storage_path('app/public/'.$satu);

            if (is_file($jalur)) {
                $jumlah += filesize($jalur);
            }
        }

        return round($jumlah / 1048576, 2);
    }
}
