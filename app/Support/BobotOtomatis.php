<?php

namespace App\Support;

use App\Models\PaketUjian;
use Illuminate\Support\Collection;

// Bobot soal dihitung sendiri, keputusan pemilik produk 27 September 2026.
//
// Tiap esai bernilai 10 sejak 12 Oktober 2026, karena guru tidak lagi menulis
// skor tertinggi saat membuat soal dan memberi skor 0 sampai 10 sesudah ujian.
// Esai di paket lama boleh bernilai lain, jadi angkanya tetap dibaca dari
// paket_soal.
//
// Sisa dari 100 dibagi ke soal pilihan yang dikerjakan satu siswa menurut
// tipenya sejak 23 November 2026, keputusan pemilik produk: PG kategori yang
// mudah ditebak paling kecil, PG kompleks paling besar. Contoh 9 PG, 8 PG
// kompleks, 8 PG kategori tanpa esai: 9x2 + 8x3 + 8x1 = 50 bagian, satu
// bagian 2 poin, jadi PG 4, PG kompleks 6, PG kategori 2.
//
// Campuran tipe tiap siswa sama berkat PengundiSoal::komposisi, jadi total
// poin tiap siswa tepat 100 sebelum dibulatkan. Pembulatan dua angka tidak
// merusak nilai, karena PenilaiOtomatis membagi dengan total poin siswa itu.
//
// Dipanggil saat paket dikunci dan saat ketentuan diterapkan ke paket lama.
// Angka operator boleh berubah kemudian hari, dan poin selalu ikut.
class BobotOtomatis
{
    // Perbandingan poin per tipe. Satu satunya tempat angka ini ditulis.
    public const BANDING = ['pg' => 2, 'pgk' => 3, 'kategori' => 1];

    // Kalimat yang menjelaskan kenapa paket belum bisa dikunci, atau null.
    public static function periksa(PaketUjian $paket): ?string
    {
        [$esai, $lain, $skorEsai, $selaluIkut] = self::hitungIsi($paket);
        $dikerjakan = self::dikerjakan($paket, $esai, $lain);

        if ($esai + $lain < $dikerjakan) {
            return 'Soalnya baru '.($esai + $lain).', siswa diatur mengerjakan '.$dikerjakan.'.';
        }

        // Esai, soal cerita, dan soal yang ditahan selalu ikut semua. Kalau
        // jumlahnya sudah melebihi yang dikerjakan, tiap siswa terpaksa
        // mendapat lebih banyak.
        if ($selaluIkut > $dikerjakan) {
            return 'Esai, soal cerita, dan soal yang tidak diacak sudah '.$selaluIkut.' soal, siswa diatur mengerjakan '.$dikerjakan.'.';
        }

        if ($dikerjakan - $esai > 0 && $skorEsai >= 100) {
            return 'Esai terlalu banyak, tidak tersisa nilai untuk soal lain.';
        }

        return null;
    }

    public static function terapkan(PaketUjian $paket): void
    {
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);

        // Esai tidak ditulis ulang, karena esai paket lama boleh bernilai lain.
        foreach (array_intersect_key(self::poin($paket, $soal), self::BANDING) as $jenis => $poin) {
            $id = $soal->where('jenis', $jenis)->pluck('id');

            $paket->soal()->newPivotStatement()
                ->where('paket_id', $paket->id)
                ->whereIn('soal_id', $id)
                ->update(['bobot' => $poin]);
        }
    }

    // Rincian penilaian untuk layar guru dan operator, keputusan pemilik
    // produk 23 November 2026 supaya sama sama terbuka. Hanya angka, tanpa
    // isi soal. Paket yang belum dikunci memakai hitungan saat ini dan
    // berubah sendiri begitu soal atau angka operator berubah. Paket yang
    // sudah dikunci membaca poin yang tersimpan, karena itulah yang dipakai
    // menilai, termasuk paket lama yang poinnya masih sama rata. Null selama
    // paket belum bisa dikunci, misalnya soalnya belum cukup.
    public static function rincian(PaketUjian $paket): ?array
    {
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);

        if ($soal->isEmpty()) {
            return null;
        }

        $perkiraan = in_array($paket->status, ['draf', 'diajukan'], true);

        if ($perkiraan && self::periksa($paket) !== null) {
            return null;
        }

        $poin = $perkiraan ? self::poin($paket, $soal) : [];
        $komposisi = PengundiSoal::komposisi($soal, $paket->jumlah_soal_dikerjakan);
        $tipe = [];

        foreach ($komposisi as $jenis => $isi) {
            $tipe[] = [
                'jenis' => $jenis,
                'ditulis' => $isi['ditulis'],
                'dikerjakan' => $isi['dikerjakan'],
                'poin' => (float) ($poin[$jenis] ?? $soal->firstWhere('jenis', $jenis)->pivot->bobot),
            ];
        }

        return ['perkiraan' => $perkiraan, 'tipe' => $tipe];
    }

    // Poin satu soal untuk tiap jenis. Esai tetap membaca paket_soal.
    private static function poin(PaketUjian $paket, Collection $soal): array
    {
        $komposisi = PengundiSoal::komposisi($soal, $paket->jumlah_soal_dikerjakan);
        $esai = $soal->where('jenis', 'esai');
        $skorEsai = (float) $esai->sum(fn ($satu) => $satu->pivot->bobot);

        $bagian = 0;

        foreach (self::BANDING as $jenis => $banding) {
            $bagian += ($komposisi[$jenis]['dikerjakan'] ?? 0) * $banding;
        }

        $hasil = [];

        if ($esai->isNotEmpty()) {
            $hasil['esai'] = (float) $esai->first()->pivot->bobot;
        }

        if ($bagian === 0) {
            return $hasil;
        }

        foreach (self::BANDING as $jenis => $banding) {
            if (isset($komposisi[$jenis])) {
                $hasil[$jenis] = round((100 - $skorEsai) * $banding / $bagian, 2);
            }
        }

        return $hasil;
    }

    // Kosong berarti semua soal dikerjakan, tanpa pengacak.
    private static function dikerjakan(PaketUjian $paket, int $esai, int $lain): int
    {
        return $paket->jumlah_soal_dikerjakan ?? $esai + $lain;
    }

    private static function hitungIsi(PaketUjian $paket): array
    {
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);
        $esai = $soal->where('jenis', 'esai');

        return [
            $esai->count(),
            $soal->count() - $esai->count(),
            (float) $esai->sum(fn ($satu) => $satu->pivot->bobot),
            $soal->filter(PengundiSoal::selaluIkut(...))->count(),
        ];
    }
}
