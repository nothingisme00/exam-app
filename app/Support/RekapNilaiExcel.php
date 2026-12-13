<?php

namespace App\Support;

use App\Models\PaketUjian;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Rekap nilai dalam bentuk Excel. Kolomnya mengikuti daftar nilai cetak
// (laporan-nilai.blade.php) ditambah kelas, nomor absen, status, keterangan,
// dan ringkasan per kelas, keputusan pemilik produk 9 Desember 2026.
//
// CATATAN PENTING: ini BUKAN berkas impor e-Rapor. PRD bagian 7.8 meminta
// bentuknya persis mengikuti format impor e-Rapor Kemendikdasmen yang dipakai
// sekolah, dan berkas templatenya belum tersedia. Sampai template itu diminta
// ke sekolah, yang bisa diunduh baru rekap biasa seperti ini.
class RekapNilaiExcel
{
    private const BARIS_KEPALA = 10;

    private const STATUS = [
        'dikumpulkan' => 'Selesai',
        'mengerjakan' => 'Sedang mengerjakan',
        'belum_masuk' => 'Tidak ikut ujian',
    ];

    public static function buat(PaketUjian $paket, array $rekap): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $lembar->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle('Daftar Nilai');

        // Sama dengan LaporanNilai::data, supaya kertas dan Excel tidak
        // berbeda pendapat.
        $jumlahSoal = $paket->jumlah_soal_dikerjakan ?? $paket->soal()->count();
        $adaBenar = $paket->jawaban_dibuang_pada === null;
        $siswa = collect($rekap)
            ->map(fn (array $satu) => [
                ...$satu,
                'kelas' => ($satu['kelas'] ?? '') ?: 'Tanpa kelas',
                'status' => $satu['status'] ?? 'dikumpulkan',
            ])
            ->sortBy([['kelas', 'asc'], ['nama', 'asc']])
            ->values();

        $kolom = self::kolom($adaBenar, $jumlahSoal, $adaBenar ? AnalisisButir::kolomJenis($paket) : []);
        foreach ($kolom as $nomor => [$judul, $lebar]) {
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($lebar);
        }
        $ujung = count($kolom);

        $tahun = $paket->tahunAjaran;
        // Jenis ujian memakai sebutan sekolah, misalnya PAS, sama seperti di layar.
        $jenis = TampilanSekolah::sebutan($paket->sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian;
        KopExcel::pasang($kertas, $paket->sekolah, $ujung, [
            'DAFTAR NILAI PESERTA UJIAN',
            KopExcel::namaSekolah($paket->sekolah),
            $jenis.' · Semester '.($tahun?->semester === 2 ? 'Genap' : 'Ganjil').' · Tahun Pelajaran '.$tahun?->nama,
        ]);

        $keterangan = [
            'Mata pelajaran' => $paket->mapel->nama,
            'Kelas' => $siswa->pluck('kelas')->unique()->implode(', '),
            'Guru' => $paket->pembuat?->nama ?? '-',
            'Jumlah soal' => (string) $jumlahSoal,
        ];
        $baris = 5;
        foreach ($keterangan as $label => $isi) {
            // Kolom NO terlalu sempit untuk label, jadi label menempati NO dan
            // NISN, isinya mulai kolom NAMA.
            $kertas->mergeCells([1, $baris, 2, $baris]);
            $kertas->setCellValue([1, $baris], $label);
            $kertas->mergeCells([3, $baris, 6, $baris]);
            $kertas->setCellValueExplicit([3, $baris], ': '.$isi, DataType::TYPE_STRING);
            $baris++;
        }

        $kepala = self::BARIS_KEPALA;
        foreach ($kolom as $nomor => [$judul]) {
            $kertas->setCellValue([$nomor + 1, $kepala], $judul);
        }
        $gaya = $kertas->getStyle([1, $kepala, $ujung, $kepala]);
        $gaya->getFont()->setBold(true);
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $kertas->getRowDimension($kepala)->setRowHeight(28);

        $baris = $kepala + 1;
        foreach ($siswa->groupBy('kelas') as $anggota) {
            foreach ($anggota->values() as $urut => $satu) {
                foreach ($kolom as $nomor => [, , $isi]) {
                    $nilai = $isi($satu, $urut + 1);

                    // Teks selalu teks, supaya nama berawalan tanda sama
                    // dengan tidak dijalankan Excel sebagai rumus dan NISN
                    // tidak kehilangan nol di depan.
                    is_string($nilai)
                        ? $kertas->setCellValueExplicit([$nomor + 1, $baris], $nilai, DataType::TYPE_STRING)
                        : $kertas->setCellValue([$nomor + 1, $baris], $nilai);
                }
                $baris++;
            }
        }
        $akhir = max($kepala + 1, $baris - 1);

        $tabel = $kertas->getStyle([1, $kepala, $ujung, $akhir]);
        $tabel->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('94A3B8');
        $tabel->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $kertas->getStyle([2, $kepala + 1, 2, $akhir])->getNumberFormat()->setFormatCode('@');
        $nilaiKolom = Coordinate::stringFromColumnIndex(self::nomorKolom($kolom, 'NILAI'));
        $kertas->getStyle($nilaiKolom.($kepala + 1).':'.$nilaiKolom.$akhir)->getNumberFormat()->setFormatCode('0.00');
        foreach ($kolom as $nomor => [$judul]) {
            if (! in_array($judul, ['NISN', 'NAMA', 'KELAS', 'STATUS', 'KETERANGAN'], true)) {
                $kertas->getStyle([$nomor + 1, $kepala + 1, $nomor + 1, $akhir])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            if (str_starts_with($judul, 'SEMUA SOAL')) {
                $kertas->getStyle([$nomor + 1, $kepala + 1, $nomor + 1, $akhir])->getFont()->setBold(true);
            }
        }

        $kertas->setAutoFilter([1, $kepala, $ujung, $akhir]);
        $kertas->freezePane('A'.($kepala + 1));

        self::ringkasan($kertas, $siswa, $kolom, $kepala + 1, $akhir, $akhir + 3);

        // Muat selebar kertas mendatar, kepala tabel berulang tiap halaman.
        $kertas->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($kepala, $kepala);

        return $lembar;
    }

    // Judul, lebar, dan isi tiap kolom. Benar dan Salah dihitung dari jawaban
    // mentah, jadi ikut hilang sesudah dibuang, sama dengan cetak.
    private static function kolom(bool $adaBenar, int $jumlahSoal, array $kolomJenis): array
    {
        $bernilai = fn (array $satu) => ($satu['nilai'] ?? null) !== null;

        // Benar dan Salah per tipe, esai berupa jumlah skornya, sama dengan
        // cetak. Kosong kalau paket hanya satu tipe.
        // PG kompleks bisa bernilai sebagian, jadi ia dan Semua soal mendapat
        // kolom SEBAGIAN.
        $perTipe = [];
        $adaSebagian = false;
        foreach ($kolomJenis as $tipe) {
            $angka = fn (array $satu) => $satu['per_jenis'][$tipe['jenis']] ?? 0;
            $sebagian = fn (array $satu) => ! empty($tipe['sebagian']) ? ($satu['sebagian'] ?? 0) : 0;
            $judul = mb_strtoupper($tipe['nama']);

            if (isset($tipe['maks'])) {
                $perTipe[] = [$judul.' (SKOR DARI '.$tipe['maks'].')', 14, fn (array $satu) => $bernilai($satu) ? $angka($satu) : null];

                continue;
            }

            $perTipe[] = [$judul.' BENAR', 10, fn (array $satu) => $bernilai($satu) ? $angka($satu) : null];
            if (! empty($tipe['sebagian'])) {
                $adaSebagian = true;
                $perTipe[] = [$judul.' SEBAGIAN', 11, fn (array $satu) => $bernilai($satu) ? $sebagian($satu) : null];
            }
            $perTipe[] = [$judul.' SALAH', 10, fn (array $satu) => $bernilai($satu) ? max(0, $tipe['soal'] - $angka($satu) - $sebagian($satu)) : null];
        }
        $sebagianTotal = fn (array $satu) => $adaSebagian ? ($satu['sebagian'] ?? 0) : 0;

        return array_values(array_filter([
            ['NO', 6, fn (array $satu, int $no) => $no],
            ['NISN', 14, fn (array $satu) => (string) ($satu['nomor_induk'] ?? $satu['identitas'] ?? '')],
            ['NAMA', 32, fn (array $satu) => (string) $satu['nama']],
            ['KELAS', 16, fn (array $satu) => (string) $satu['kelas']],
            ['NO ABSEN', 9, fn (array $satu) => $satu['absen'] ?? null],
            ...$perTipe,
            // Semua soal sesudah kolom per tipe, sama dengan cetak. Soal yang
            // dikosongkan ikut terhitung salah.
            $adaBenar ? [$perTipe ? 'SEMUA SOAL BENAR' : 'BENAR', $perTipe ? 11 : 9, fn (array $satu) => $bernilai($satu) ? $satu['jumlah_benar'] : null] : null,
            $adaSebagian ? ['SEMUA SOAL SEBAGIAN', 11, fn (array $satu) => $bernilai($satu) ? $sebagianTotal($satu) : null] : null,
            $adaBenar ? [$perTipe ? 'SEMUA SOAL SALAH' : 'SALAH', $perTipe ? 11 : 9, fn (array $satu) => $bernilai($satu) ? max(0, $jumlahSoal - $satu['jumlah_benar'] - $sebagianTotal($satu)) : null] : null,
            ['NILAI', 10, fn (array $satu) => $bernilai($satu) ? (float) $satu['nilai'] : null],
            // Setengah dibulatkan ke atas, sama dengan cetak.
            ['NILAI BULAT', 10, fn (array $satu) => $bernilai($satu) ? (int) round((float) $satu['nilai']) : null],
            ['WAKTU (MENIT)', 11, fn (array $satu) => $satu['lama_menit'] ?? null],
            ['STATUS', 18, fn (array $satu) => self::STATUS[$satu['status']] ?? ''],
            ['KETERANGAN', 34, fn (array $satu) => implode(', ', array_filter([
                self::catatan($satu),
                ($satu['dikumpulkan_oleh'] ?? null) ? 'Dikumpulkan oleh '.$satu['dikumpulkan_oleh'] : null,
            ]))],
        ]));
    }

    private static function nomorKolom(array $kolom, string $judul): int
    {
        return array_search($judul, array_column($kolom, 0), true) + 1;
    }

    // Kotak keterangan cetak, tetapi per kelas. Rata-rata berupa rumus ke
    // kolom NILAI, jadi ikut berubah kalau nilainya diganti di Excel.
    private static function ringkasan(Worksheet $kertas, $siswa, array $kolom, int $awal, int $akhir, int $baris): void
    {
        $kelas = Coordinate::stringFromColumnIndex(self::nomorKolom($kolom, 'KELAS'));
        $nilai = Coordinate::stringFromColumnIndex(self::nomorKolom($kolom, 'NILAI'));
        $rentangKelas = "\${$kelas}\${$awal}:\${$kelas}\${$akhir}";
        $rentangNilai = "\${$nilai}\${$awal}:\${$nilai}\${$akhir}";

        $kertas->setCellValue([1, $baris - 1], 'Ringkasan per kelas');
        $kertas->getStyle([1, $baris - 1])->getFont()->setBold(true);

        // Nama kelas menempati kolom NO sampai NAMA yang lebar, angkanya di
        // empat kolom sesudahnya.
        $tulis = function (int $baris, array $isi) use ($kertas): void {
            $kertas->mergeCells([1, $baris, 3, $baris]);
            $kertas->setCellValueExplicit([1, $baris], (string) array_shift($isi), DataType::TYPE_STRING);
            foreach ($isi as $nomor => $nilai) {
                $kertas->setCellValue([$nomor + 4, $baris], $nilai);
            }
        };

        $tulis($baris, ['KELAS', 'JUMLAH SISWA', 'IKUT UJIAN', 'TIDAK IKUT', 'RATA-RATA']);
        $gaya = $kertas->getStyle([1, $baris, 7, $baris]);
        $gaya->getFont()->setBold(true);
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $kertas->getRowDimension($baris)->setRowHeight(28);
        $mulai = $baris;

        foreach ($siswa->groupBy('kelas') as $nama => $anggota) {
            $baris++;
            $ikut = $anggota->where('status', 'dikumpulkan')->count();
            $tulis($baris, [$nama, $anggota->count(), $ikut, $anggota->count() - $ikut,
                "=IFERROR(AVERAGEIF({$rentangKelas},A{$baris},{$rentangNilai}),\"\")"]);
        }

        $baris++;
        $ikut = $siswa->where('status', 'dikumpulkan')->count();
        $tulis($baris, ['Semua kelas', $siswa->count(), $ikut, $siswa->count() - $ikut, "=IFERROR(AVERAGE({$rentangNilai}),\"\")"]);
        $kertas->getStyle([1, $baris, 7, $baris])->getFont()->setBold(true);

        $tabel = $kertas->getStyle([1, $mulai, 7, $baris]);
        $tabel->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('94A3B8');
        $kertas->getStyle([4, $mulai + 1, 7, $baris])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $kertas->getStyle([7, $mulai + 1, 7, $baris])->getNumberFormat()->setFormatCode('0.00');
    }

    // Nilai siswa dari rumah dihitung sama, hanya diberi tanda, keputusan
    // pemilik produk 5 Oktober 2026. Dipakai juga lembar hasil ujian, supaya
    // kertas dan Excel tidak berbeda pendapat.
    public static function catatan(array $satu): string
    {
        return implode(', ', array_filter([
            ($satu['dari_rumah'] ?? false) ? 'Dari rumah' : null,
            ($satu['jumlah_keluar'] ?? 0) > 0 ? 'Keluar halaman '.$satu['jumlah_keluar'].' kali' : null,
            ($satu['pernah_dibuka_kembali'] ?? false) ? 'Pernah dibuka kembali' : null,
        ]));
    }

    public static function namaBerkas(PaketUjian $paket): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9]+/', '_', $paket->nama);

        return 'Rekap_Nilai_'.($paket->sekolah->adalahLatihan() ? 'Simulasi_' : '').trim($bersih, '_').'.xlsx';
    }
}
