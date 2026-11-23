<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;

// Tagihan setoran soal, satu baris per paket. Targetnya ditulis operator saat
// membuat paket, yaitu jumlah soal yang harus ditulis guru. Keputusan pemilik
// produk 27 September 2026, menggantikan satu angka minimal untuk semua guru.
//
// Ditaruh di sini, bukan di controller, karena papan pantau dan tahapan di
// beranda operator harus memakai aturan yang sama persis. Dua tempat yang
// menghitung sendiri sendiri pasti berbeda suatu hari.
class SetoranSoal
{
    public static function tagihan(TahunAjaran $tahun): array
    {
        $semua = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('jumlah_soal_ditulis')
            ->with(['pembuat:id,nama', 'mapel:id,nama,jurusan,agama', 'kelas:kelas.id'])
            ->withCount(['soal', 'soal as esai_count' => fn ($soal) => $soal->where('jenis', 'esai')])
            // Paket terbaru dibuat paling atas, permintaan pemilik produk 21
            // November 2026. Menambah soal tidak menaikkan paketnya.
            ->orderByDesc('id')
            ->get();
        $siswa = SasaranMapel::jumlahSiswaPaket($semua);
        $tenggat = self::tenggat($tahun->id);

        return $semua
            ->map(fn (PaketUjian $paket) => [
                'id' => $paket->id,
                'guru_id' => $paket->dibuat_oleh,
                'guru' => $paket->pembuat?->nama ?? 'Guru sudah dihapus',
                'mapel' => $paket->mapel->nama,
                'paket' => $paket->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'tingkat' => PaketUjian::namaTingkat($paket->tingkat),
                // Kolom Jenjang diurutkan lewat angkanya, karena tulisan romawi
                // menaruh Kelas IX sebelum Kelas VII.
                'tingkat_angka' => $paket->tingkat,
                'jumlah_soal' => $paket->soal_count,
                'minimal' => $paket->jumlah_soal_ditulis,
                'kurang' => max(0, $paket->jumlah_soal_ditulis - $paket->soal_count),
                'status' => self::status($paket->soal_count, $paket->jumlah_soal_ditulis),
                // Untuk perkiraan kertas yang dihemat, lihat hitungKertas di setoran.js.
                'siswa' => $siswa[$paket->id],
                'dikerjakan' => $paket->jumlah_soal_dikerjakan,
                'esai' => $paket->esai_count,
                'terlambat' => self::terlambat($paket, $tenggat),
                // Lencana Disetujui sejak 23 November 2026. Ulangan harian
                // tidak lewat operator, jadi tidak pernah disetujui.
                'disetujui' => in_array($paket->status, ['terkunci', 'selesai'], true)
                    && $paket->jenis_ujian !== PaketUjian::ULANGAN,
            ])
            ->all();
    }

    // Tenggat tiap jenis ujian di satu tahun ajaran, untuk terlambat.
    public static function tenggat(int $tahunAjaranId): array
    {
        return PeriodeSetoran::where('tahun_ajaran_id', $tahunAjaranId)
            ->get(['jenis_ujian', 'tenggat'])
            ->mapWithKeys(fn (PeriodeSetoran $satu) => [$satu->jenis_ujian => $satu->tenggat])
            ->all();
    }

    // Guru tetap boleh mengirim sesudah tenggat, keputusan pemilik produk 20
    // November 2026, hanya ditandai. Yang dibandingkan hari kiriman pertama,
    // jadi hari tenggat sendiri masih tepat waktu. Ulangan harian tidak punya
    // tenggat, jadi tidak pernah terlambat.
    public static function terlambat(PaketUjian $paket, array $tenggat): bool
    {
        $batas = $tenggat[$paket->jenis_ujian] ?? null;

        return $paket->diajukan_pada !== null && $batas !== null
            && $paket->diajukan_pada->toDateString() > $batas->toDateString();
    }

    public static function status(int $jumlah, int $minimal): string
    {
        if ($jumlah === 0) {
            return 'belum';
        }

        return $jumlah >= $minimal ? 'sudah' : 'sebagian';
    }
}
