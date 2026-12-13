<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Sekolah;
use Dompdf\Dompdf;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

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
            'kolomJenis' => AnalisisButir::kolomJenis($paket),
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

    // PDF satu paket untuk zip per mapel di Hasil ujian operator, keputusan
    // pemilik produk 9 Desember 2026. Dibuat dompdf dari halaman yang sama
    // dengan cetak browser, jadi lembarnya sama. Logo dikirim sebagai data URI
    // PNG persegi, karena dompdf di sini dilarang memuat berkas atau alamat
    // apa pun dan tidak mengenal object-fit.
    public static function pdf(Sekolah $sekolah, array $isi): string
    {
        $kop = TampilanSekolah::logoKop($sekolah);
        $isi['logo'] = self::logoPdf($kop['jalurLogo']);
        $isi['logoKedua'] = self::logoPdf($kop['jalurLogoKedua']);

        File::ensureDirectoryExists(storage_path('app/dompdf'));

        $pdf = new Dompdf([
            'defaultFont' => 'helvetica',
            'defaultMediaType' => 'print',
            'isRemoteEnabled' => false,
            'allowedProtocols' => ['data://'],
            'fontCache' => storage_path('app/dompdf'),
        ]);
        $pdf->setPaper('A4', 'portrait');
        $pdf->loadHtml(view('laporan-nilai', self::halaman([$isi]))->render());
        $pdf->render();

        return $pdf->output();
    }

    private static function logoPdf(?string $jalur): ?string
    {
        $sumber = $jalur ? rescue(fn () => imagecreatefromstring(Storage::disk('public')->get($jalur)), false, false) : false;

        if ($sumber === false) {
            return null;
        }

        $sisi = max(imagesx($sumber), imagesy($sumber));
        $kanvas = imagecreatetruecolor($sisi, $sisi);
        imagealphablending($kanvas, false);
        imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));
        imagesavealpha($kanvas, true);
        imagealphablending($kanvas, true);
        imagecopy($kanvas, $sumber, intdiv($sisi - imagesx($sumber), 2), intdiv($sisi - imagesy($sumber), 2), 0, 0, imagesx($sumber), imagesy($sumber));

        ob_start();
        imagepng($kanvas);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }
}
