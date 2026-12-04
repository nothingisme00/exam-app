<?php

namespace App\Support;

use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;

// Tanggal bertanda di kalender kolom kanan beranda guru dan superadmin,
// keputusan pemilik produk 3 Oktober 2026 menggantikan kartu pintasan.
// Dikirim sekaligus untuk setahun, jadi ganti bulan di layar tidak perlu
// bertanya ke server lagi.
class TanggalPenting
{
    // Batas pengumpulan soal dan jadwal ujian paket buatan guru itu, yang
    // jadwalnya dari JadwalGuru::untuk. Ujian paket guru lain tidak ikut
    // walaupun mapelnya sama, karena hak guru hanya atas paket buatannya.
    public static function guru(Pengguna $guru, Collection $jadwal): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return [];
        }

        $sebutan = TampilanSekolah::sebutan($guru->sekolah);

        $tenggat = PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->get()
            ->map(fn (PeriodeSetoran $periode) => [
                'tanggal' => $periode->tenggat->toDateString(),
                'teks' => 'Batas pengumpulan soal '.($sebutan[$periode->jenis_ujian] ?? $periode->jenis_ujian),
            ]);

        // Satu baris per ujian, bukan per ruang, sejak 4 Desember 2026, dengan
        // nama singkat seperti "UAS MTK Kelas X".
        $ujian = $jadwal->map(fn (array $satu) => [
            'tanggal' => $satu['mulai']->toDateString(),
            'jam' => $satu['mulai']->format('H:i'),
            'teks' => $satu['singkat'],
            'keterangan' => JadwalGuru::isi($satu),
        ]);

        return $tenggat->concat($ujian)->sortBy([['tanggal', 'asc'], ['jam', 'asc'], ['teks', 'asc']])->values()->all();
    }

    // Hari langganan tiap sekolah berakhir, dari larik DaftarSekolah::ringkas
    // yang sudah dihitung controller. Sekolah yang diarsipkan tidak ditagih.
    public static function superadmin(array $sekolah): array
    {
        return collect($sekolah)
            ->filter(fn (array $satu) => $satu['berlangganan_sampai'] !== null && ! $satu['diarsipkan'])
            ->map(fn (array $satu) => [
                'tanggal' => $satu['berlangganan_sampai'],
                'teks' => 'Langganan '.$satu['nama'].' berakhir',
            ])
            ->sortBy([['tanggal', 'asc'], ['teks', 'asc']])
            ->values()
            ->all();
    }
}
