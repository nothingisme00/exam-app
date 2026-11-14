<?php

namespace App\Support;

use App\Models\Jawaban;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;

// Halaman utama guru menjawab satu pertanyaan saja, yaitu sekarang harus apa.
// Bukan kartu statistik, karena guru memakai aplikasi ini beberapa kali
// setahun dan pasti lupa caranya setiap kali.
class PekerjaanGuru
{
    public static function untuk(Pengguna $guru): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return [];
        }

        return [
            ...self::paketDikembalikan($guru, $tahun),
            ...self::esaiMenunggu($guru, $tahun),
            ...self::setoranSoal($guru, $tahun),
            ...self::buatPaket($guru, $tahun),
        ];
    }

    // Paling atas karena guru tidak bisa melanjutkan apapun sebelum ini
    // diperbaiki.
    private static function paketDikembalikan(Pengguna $guru, TahunAjaran $tahun): array
    {
        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->where('status', 'draf')
            ->whereNotNull('catatan_panitia')
            ->get()
            ->map(fn (PaketUjian $paket) => [
                'jenis' => 'dikembalikan',
                'judul' => 'Paket '.$paket->nama.' dikembalikan operator',
                'catatan' => $paket->catatan_panitia,
                'alamat' => '/guru/paket/'.$paket->id,
                'tombol' => 'Perbaiki paket',
            ])
            ->all();
    }

    private static function esaiMenunggu(Pengguna $guru, TahunAjaran $tahun): array
    {
        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->get()
            ->map(function (PaketUjian $paket) {
                $jumlah = Jawaban::whereIn('soal_id', $paket->soal()->where('jenis', 'esai')->select('soal.id'))
                    ->whereIn('peserta_id', $paket->peserta()->where('status', 'dikumpulkan')->select('id'))
                    ->whereNull('skor')
                    ->count();

                // Esai baru dinilai sesudah ujiannya selesai, jadi beranda tidak
                // menyuruh mulai mengoreksi ke layar yang masih menolak.
                return $jumlah === 0 || KoreksiEsai::alasanBelumBisa($paket) !== null ? null : [
                    'jenis' => 'koreksi',
                    'judul' => $jumlah.' jawaban esai menunggu koreksi',
                    'paket' => $paket->nama,
                    'jumlah' => $jumlah,
                    'alamat' => '/guru/hasil/'.$paket->id.'/koreksi',
                    'tombol' => 'Mulai koreksi',
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    // Satu tagihan per paket draf yang soalnya belum mencapai target dari
    // operator. Tenggatnya dari periode setoran jenis ujian paket itu, kalau
    // sudah ditetapkan. Dulu baris pertama saja, jadi paket UAS bisa
    // bertenggat UTS.
    private static function setoranSoal(Pengguna $guru, TahunAjaran $tahun): array
    {
        $periode = PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->get()->keyBy('jenis_ujian');

        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('status', 'draf')
            ->whereNotNull('jumlah_soal_ditulis')
            ->where('dibuat_oleh', $guru->id)
            ->with('mapel:id,nama')
            ->withCount('soal')
            ->get()
            ->filter(fn (PaketUjian $paket) => $paket->soal_count < $paket->jumlah_soal_ditulis)
            ->map(function (PaketUjian $paket) use ($periode) {
                $tenggat = $periode->get($paket->jenis_ujian)?->tenggat;

                return [
                    'jenis' => 'setoran',
                    'judul' => 'Soal '.$paket->nama.' belum lengkap',
                    'mapel' => $paket->mapel->nama,
                    'terkumpul' => $paket->soal_count,
                    'diminta' => $paket->jumlah_soal_ditulis,
                    'sisa_hari' => $tenggat ? (int) now()->startOfDay()->diffInDays($tenggat, false) : null,
                    'tenggat' => $tenggat?->translatedFormat('j F Y'),
                    'alamat' => '/guru/paket/'.$paket->id,
                    'tombol' => 'Tulis soal',
                ];
            })
            ->values()
            ->all();
    }

    // Guru yang belum punya paket untuk jenis ujian yang ketentuannya sudah
    // ditetapkan operator. Tanpa ini guru yang baru pertama kali masuk melihat
    // "Tidak ada yang perlu dikerjakan" padahal setorannya sudah dibuka,
    // permintaan pemilik produk 14 November 2026. Syaratnya target soal yang
    // terisi, sama dengan syarat membuat paket sejak 10 Oktober 2026.
    //
    // Begitu guru punya satu paket jenis itu tagihan ini hilang, walaupun ia
    // mengajar dua mapel, karena siapa mengajar apa tidak lagi disimpan sejak
    // 3 Oktober 2026. Sesudah itu tagihan setoran yang mengambil alih.
    private static function buatPaket(Pengguna $guru, TahunAjaran $tahun): array
    {
        $sudah = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->distinct()
            ->pluck('jenis_ujian')
            ->all();
        $sebutan = TampilanSekolah::sebutan($guru->sekolah);

        return PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->whereIn('jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->whereNotNull('jumlah_soal_ditulis')
            ->whereNotIn('jenis_ujian', $sudah)
            ->orderBy('tenggat')
            ->get()
            ->map(fn (PeriodeSetoran $periode) => [
                'jenis' => 'buat_paket',
                'judul' => 'Paket soal '.($sebutan[$periode->jenis_ujian] ?? $periode->jenis_ujian).' belum dibuat',
                'diminta' => $periode->jumlah_soal_ditulis,
                'sisa_hari' => $periode->tenggat ? (int) now()->startOfDay()->diffInDays($periode->tenggat, false) : null,
                'tenggat' => $periode->tenggat?->translatedFormat('j F Y'),
                'alamat' => '/guru/paket/baru',
                'tombol' => 'Buat paket',
            ])
            ->values()
            ->all();
    }
}
