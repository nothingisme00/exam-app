<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;

// Tanggal bertanda di kalender kolom kanan beranda guru dan superadmin,
// keputusan pemilik produk 3 Oktober 2026 menggantikan kartu pintasan.
// Dikirim sekaligus untuk setahun, jadi ganti bulan di layar tidak perlu
// bertanya ke server lagi.
class TanggalPenting
{
    // Batas pengumpulan soal dan jadwal ujian paket buatan guru itu. Ujian
    // paket guru lain tidak ikut walaupun mapelnya sama, karena hak guru
    // hanya atas paket buatannya sendiri.
    public static function guru(Pengguna $guru): array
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

        // Satu baris per pasangan sesi dan paket, karena satu ruang bisa
        // berisi beberapa paket.
        $ujian = PesertaUjian::whereIn('paket_id', PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->select('id'))
            ->select('sesi_id', 'paket_id')
            ->distinct()
            ->with(['sesi:id,ruangan,jadwal_mulai', 'paket:id,nama'])
            ->get()
            ->map(fn (PesertaUjian $baris) => [
                'tanggal' => $baris->sesi->jadwal_mulai->toDateString(),
                'teks' => $baris->paket->nama.' · '.$baris->sesi->ruangan.' · '.$baris->sesi->jadwal_mulai->format('H.i'),
            ]);

        return $tenggat->concat($ujian)->sortBy([['tanggal', 'asc'], ['teks', 'asc']])->values()->all();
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
