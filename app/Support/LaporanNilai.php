<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Sekolah;
use Illuminate\Support\Arr;

// Isi daftar nilai kertas satu paket, laporan-nilai.blade.php. Dipakai cetak
// guru dan tombol Cetak di tiap baris mapel Hasil ujian operator, supaya
// lembarnya sama persis, keputusan pemilik produk 7 Desember 2026.
class LaporanNilai
{
    // Urut kelas lalu nama, karena urutan nilai terbaca seperti peringkat.
    public static function data(Sekolah $sekolah, PaketUjian $paket): array
    {
        $rekap = collect(AnalisisButir::rekap($paket))
            ->sortBy([['kelas', 'asc'], ['nama', 'asc']]);

        $tahun = $paket->tahunAjaran;

        return [
            'sekolah' => $sekolah->nama,
            'simulasi' => $sekolah->adalahLatihan(),
            ...Arr::only(TampilanSekolah::logoKop($sekolah), ['logo', 'logoKedua']),
            'paket' => $paket,
            'jenis' => TampilanSekolah::sebutan($sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian,
            'tahunAjaran' => 'Semester '.($tahun->semester === 1 ? 'Ganjil' : 'Genap').' · Tahun Pelajaran '.$tahun->nama,
            // Guru hanya bisa mencetak paket buatannya sendiri, jadi ini juga
            // nama guru yang mencetak.
            'guru' => $paket->pembuat?->nama ?? '-',
            'jumlahSoal' => $paket->jumlah_soal_dikerjakan ?? $paket->soal()->count(),
            // Jumlah benar dihitung dari jawaban mentah, jadi kolomnya hilang
            // sesudah dibuang. Nilainya tetap ada di peserta_ujian.
            'adaBenar' => $paket->jawaban_dibuang_pada === null,
            'kelas' => $rekap->groupBy('kelas'),
            'jumlah' => $rekap->count(),
            'catatan' => null,
        ];
    }

    // Isi laporan-nilai.blade.php untuk satu paket atau lebih, misalnya Cetak
    // semua mapel satu jenjang di Hasil ujian operator. Tiap paket lembarnya
    // sama persis dengan cetak per mapel.
    public static function halaman(array $laporan, ?string $judul = null): array
    {
        $pertama = $laporan[0];
        $lembar = collect($laporan)->sum(fn (array $isi) => $isi['kelas']->count());

        return [
            'judul' => $judul ?? 'Daftar nilai '.($pertama['simulasi'] ? 'simulasi ' : '').$pertama['paket']->nama,
            'ringkas' => count($laporan) > 1
                ? count($laporan).' mapel, '.$lembar.' lembar. Tiap kelas tiap mapel dicetak di lembar sendiri.'
                : $lembar.' kelas, '.$pertama['jumlah'].' siswa. Tiap kelas dicetak di lembar sendiri.',
            'laporan' => $laporan,
        ];
    }
}
