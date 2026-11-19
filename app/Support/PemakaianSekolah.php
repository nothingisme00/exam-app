<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PilihanSoal;
use App\Models\Sekolah;
use App\Models\Soal;
use App\Models\Stimulus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
    //
    // Dihitung sekali per berkas, bukan sekali per baris soal. Satu berkas
    // bisa dirujuk banyak soal, karena bank soal menyalin soalnya tetapi
    // memakai gambar yang sama, dan sejak 4 Oktober 2026 nama berkas diambil
    // dari sidik isinya sehingga gambar kembar memang jadi satu berkas.
    //
    // Gambar cerita ikut, karena kolomnya di tabel stimulus tetapi berkasnya
    // di folder yang sama dan memakan cakram yang sama.
    private static function besarGambar(Sekolah $sekolah): float
    {
        $cakram = Storage::disk('public');

        $jumlah = Soal::where('sekolah_id', $sekolah->id)
            ->whereNotNull('gambar')
            ->pluck('gambar')
            ->merge(
                Stimulus::whereNotNull('gambar')
                    ->whereHas('paket', fn ($paket) => $paket->where('sekolah_id', $sekolah->id))
                    ->pluck('gambar')
            )
            ->merge(
                PilihanSoal::whereNotNull('gambar')
                    ->whereHas('soal', fn ($soal) => $soal->where('sekolah_id', $sekolah->id))
                    ->pluck('gambar')
            )
            ->unique()
            ->filter(fn (string $satu) => $cakram->exists($satu))
            ->sum(fn (string $satu) => $cakram->size($satu));

        return round($jumlah / 1048576, 2);
    }
}
