<?php

namespace App\Support;

use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Nilai satu jenis ujian seluruh sekolah dalam satu berkas Excel, keputusan
// pemilik produk 3 Desember 2026: lembar Daftar isi, lalu satu lembar per
// paket. Bukan berkas impor e-Rapor, sama dengan RekapNilaiExcel.
class HasilUjianExcel
{
    private const JUDUL_DAFTAR = ['NO', 'MAPEL', 'JENJANG', 'NAMA PAKET', 'GURU', 'SISWA', 'MENGUMPULKAN', 'KEADAAN', 'LEMBAR'];

    private const JUDUL_PAKET = ['NO', 'KELAS', 'NISN', 'NAMA', 'NILAI', 'BENAR', 'KETERANGAN'];

    public static function buat(Sekolah $sekolah, TahunAjaran $tahun, string $sebutan, ?string $jenjang, Collection $paket): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $daftar = $lembar->getActiveSheet();
        $daftar->setTitle('Daftar isi');

        $daftar->setCellValue('A1', self::judul($tahun, $sebutan, $jenjang));
        $daftar->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $daftar->setCellValueExplicit('A2', $sekolah->nama, DataType::TYPE_STRING);
        // Berkasnya boleh diunduh sebelum semua nilai lengkap, jadi jamnya
        // ditulis supaya tidak tertukar dengan unduhan yang lebih baru.
        $daftar->setCellValue('A3', 'Diunduh '.now()->translatedFormat('j F Y').' pukul '.now()->format('H.i'));

        self::kepala($daftar, self::JUDUL_DAFTAR, 5, [6, 30, 12, 40, 26, 10, 16, 24, 26]);

        foreach ($paket->values() as $urut => $satu) {
            $nama = self::namaLembar($urut + 1, $satu['mapel'], $satu['jenjang']);
            $baris = $urut + 6;

            $daftar->setCellValue([1, $baris], $urut + 1);
            $daftar->setCellValueExplicit([2, $baris], $satu['mapel'], DataType::TYPE_STRING);
            $daftar->setCellValue([3, $baris], $satu['jenjang'] ?? '');
            $daftar->setCellValueExplicit([4, $baris], $satu['nama'], DataType::TYPE_STRING);
            $daftar->setCellValueExplicit([5, $baris], $satu['guru'] ?? '', DataType::TYPE_STRING);
            $daftar->setCellValue([6, $baris], $satu['siswa']);
            $daftar->setCellValue([7, $baris], $satu['dikumpulkan']);
            $daftar->setCellValue([8, $baris], $satu['keadaan_teks']);
            $daftar->setCellValue([9, $baris], $nama);
            $daftar->getCell([9, $baris])->getHyperlink()->setUrl("sheet://'".$nama."'!A1");
            $daftar->getStyle([9, $baris])->getFont()->setUnderline(true)->getColor()->setRGB('1D4ED8');

            self::lembarPaket($lembar, $nama, $sebutan, $satu);
        }

        $daftar->freezePane('A6');
        $lembar->setActiveSheetIndex(0);

        return $lembar;
    }

    public static function namaBerkas(Sekolah $sekolah, TahunAjaran $tahun, string $sebutan, ?string $jenjang): string
    {
        return 'Nilai '.($sekolah->adalahLatihan() ? 'simulasi ' : '').$sebutan.($jenjang ? ' '.$jenjang : '')
            .' Semester '.self::semester($tahun).' '.str_replace('/', '-', $tahun->nama).'.xlsx';
    }

    // Nomor di depan membuat namanya selalu unik walaupun dua paket bermapel
    // sama, dan mapel yang dipotong, bukan jenjangnya, karena Excel membatasi
    // nama lembar 31 huruf. Tanda yang ditolak Excel dibuang, begitu juga
    // petik yang merusak tautan dari Daftar isi.
    public static function namaLembar(int $nomor, string $mapel, ?string $jenjang): string
    {
        $awal = $nomor.' ';
        $akhir = $jenjang ? ' '.str_replace('Kelas ', '', $jenjang) : '';
        $mapel = trim(preg_replace('/[\\\\\/?*\[\]:\']+/', ' ', $mapel));

        return $awal.rtrim(mb_substr($mapel, 0, 31 - mb_strlen($awal) - mb_strlen($akhir))).$akhir;
    }

    private static function lembarPaket(Spreadsheet $lembar, string $nama, string $sebutan, array $paket): void
    {
        $kertas = new Worksheet($lembar, $nama);
        $lembar->addSheet($kertas);

        $kertas->setCellValueExplicit('A1', $paket['nama'], DataType::TYPE_STRING);
        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $kertas->setCellValueExplicit(
            'A2',
            implode(' · ', array_filter([$paket['mapel'], $sebutan, $paket['jenjang'], $paket['guru'] ? 'Guru '.$paket['guru'] : null])),
            DataType::TYPE_STRING,
        );
        $kertas->setCellValue('A3', self::keterangan($paket));

        self::kepala($kertas, self::JUDUL_PAKET, 5, [6, 16, 16, 34, 12, 10, 40]);

        foreach ($paket['baris'] as $urut => $satu) {
            $baris = $urut + 6;

            $kertas->setCellValue([1, $baris], $urut + 1);
            $kertas->setCellValueExplicit([2, $baris], $satu['kelas'], DataType::TYPE_STRING);
            $kertas->setCellValueExplicit([3, $baris], $satu['nisn'] ?? '', DataType::TYPE_STRING);
            // Nama diketik orang, dan yang diawali tanda sama dengan akan
            // dijalankan Excel sebagai rumus begitu berkasnya dibuka.
            $kertas->setCellValueExplicit([4, $baris], $satu['nama'], DataType::TYPE_STRING);
            $kertas->setCellValue([5, $baris], $satu['menunggu'] ? 'Menunggu' : $satu['nilai']);
            $kertas->setCellValue([6, $baris], $satu['benar']);
            $kertas->setCellValue([7, $baris], $satu['keterangan']);
        }

        $kertas->freezePane('A6');
        $kertas->setAutoFilter([1, 5, count(self::JUDUL_PAKET), max(5, count($paket['baris']) + 5)]);
    }

    private static function keterangan(array $paket): string
    {
        $kalimat = match ($paket['keadaan']) {
            'belum_ujian' => 'Belum ujian.',
            'berjalan' => 'Ujian belum selesai. Nilai di lembar ini belum final.',
            'esai' => $paket['esai_belum'].' jawaban esai belum dikoreksi. Nilai bertulisan Menunggu belum final.',
            'lengkap' => 'Lengkap. '.($paket['dirilis'] ? 'Sudah dirilis ke siswa.' : 'Belum dirilis ke siswa.'),
        };

        return $paket['jawaban_dibuang'] ? $kalimat.' Jumlah benar tidak tersedia karena jawabannya sudah dibuang.' : $kalimat;
    }

    private static function kepala(Worksheet $kertas, array $judul, int $baris, array $lebar): void
    {
        foreach ($judul as $nomor => $teks) {
            $kertas->setCellValue([$nomor + 1, $baris], $teks);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($lebar[$nomor]);
        }

        $gaya = $kertas->getStyle([1, $baris, count($judul), $baris]);
        $gaya->getFont()->setBold(true);
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
    }

    private static function judul(TahunAjaran $tahun, string $sebutan, ?string $jenjang): string
    {
        return implode(' · ', array_filter([
            'Nilai '.$sebutan,
            $jenjang,
            'Semester '.self::semester($tahun),
            'Tahun Pelajaran '.$tahun->nama,
        ]));
    }

    private static function semester(TahunAjaran $tahun): string
    {
        return $tahun->semester === 1 ? 'Ganjil' : 'Genap';
    }
}
