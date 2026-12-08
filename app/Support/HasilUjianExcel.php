<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Nilai satu jenis ujian seluruh sekolah dalam satu berkas Excel, keputusan
// pemilik produk 3 Desember 2026: lembar Ringkasan, lalu satu lembar leger
// per jenjang berisi satu tabel per kelas. Bukan berkas impor e-Rapor, sama
// dengan RekapNilaiExcel.
class HasilUjianExcel
{
    private const BIRU_TUA = '1E3A8A';

    private const BIRU_MUDA = 'DBEAFE';

    private const GARIS = 'CBD5E1';

    private const ABU = 'F1F5F9';

    private const ABU_TULISAN = '475569';

    // Tulisan di sel leger: latar dan warna tulisannya. Dipakai juga
    // keterangan di lembar Ringkasan, supaya arti tiap tulisan satu sumber.
    public const SEL = [
        'Menunggu' => ['FEF3C7', '92400E', 'Nilai ditahan karena esai belum dikoreksi guru'],
        'Mengerjakan' => ['FEF3C7', '92400E', 'Siswa masih mengerjakan'],
        'Tidak ikut' => [self::ABU, self::ABU_TULISAN, 'Siswa tidak ikut ujian'],
        'Belum ujian' => [self::ABU, self::ABU_TULISAN, 'Jadwal ujiannya belum selesai'],
        'Belum jadwal' => [self::ABU, self::ABU_TULISAN, 'Siswa belum dijadwalkan ujian ini'],
        '—' => [null, '94A3B8', 'Bukan mata pelajaran siswa itu'],
    ];

    private const KEADAAN = [
        'lengkap' => ['D1FAE5', '065F46'],
        'esai' => ['FEF3C7', '92400E'],
        'belum_semua' => ['FEF3C7', '92400E'],
        'berjalan' => [self::ABU, self::ABU_TULISAN],
        'belum_ujian' => [self::ABU, self::ABU_TULISAN],
    ];

    public static function buat(Sekolah $sekolah, TahunAjaran $tahun, string $sebutan, array $hasil): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $lembar->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $lembar->getProperties()->setCreator($sekolah->nama)->setTitle('Hasil ujian '.$sebutan);

        $ringkasan = $lembar->getActiveSheet()->setTitle('Ringkasan');
        $ringkasan->getTabColor()->setRGB(self::BIRU_TUA);

        // Lembar leger dibuat lebih dulu, supaya Ringkasan hanya menautkan
        // lembar yang memang ada. Kelas tanpa jenjang ke Lainnya, paling akhir.
        $legerAda = [];

        $perJenjang = collect($hasil['kelas'])->groupBy(fn (array $blok) => (int) $blok['tingkat']);

        foreach ($perJenjang->keys()->sortBy(fn (int $tingkat) => $tingkat ?: 99) as $tingkat) {
            $nama = PaketUjian::namaTingkat($tingkat ?: null) ?? 'Lainnya';
            $legerAda[$nama] = true;
            self::lembarLeger($lembar, $nama, $sekolah, $tahun, $sebutan, $perJenjang[$tingkat]);
        }

        self::lembarRingkasan($ringkasan, $sekolah, $tahun, $sebutan, $hasil, $legerAda);
        $lembar->setActiveSheetIndex(0);

        return $lembar;
    }

    public static function namaBerkas(Sekolah $sekolah, TahunAjaran $tahun, string $sebutan, ?string $jenjang): string
    {
        return 'Nilai '.($sekolah->adalahLatihan() ? 'simulasi ' : '').$sebutan.($jenjang ? ' '.$jenjang : '')
            .' Semester '.self::semester($tahun).' '.str_replace('/', '-', $tahun->nama).'.xlsx';
    }

    private static function lembarRingkasan(Worksheet $kertas, Sekolah $sekolah, TahunAjaran $tahun, string $sebutan, array $hasil, array $legerAda): void
    {
        foreach ([6, 30, 40, 26, 17, 24] as $nomor => $lebar) {
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($lebar);
        }

        self::kop($kertas, 'HASIL UJIAN '.mb_strtoupper($sebutan), $sekolah, $tahun);
        // Berkasnya boleh diunduh sebelum semua nilai lengkap, jadi jamnya
        // ditulis supaya tidak tertukar dengan unduhan yang lebih baru.
        $kertas->setCellValue('A3', 'Diunduh '.now()->translatedFormat('j F Y').' pukul '.now()->format('H.i'));
        $kertas->getStyle('A3')->getFont()->getColor()->setRGB(self::ABU_TULISAN);

        $baris = 5;

        foreach ($hasil['jenjang'] as $jenjang) {
            $paket = collect($hasil['paket'])
                ->where('tingkat', $jenjang['tingkat'])
                // Yang belum lengkap di atas, supaya yang perlu ditagih terbaca
                // lebih dulu.
                ->sortBy(fn (array $satu) => $satu['keadaan'] === 'lengkap' ? 1 : 0)
                ->values();
            $lengkap = $paket->where('keadaan', 'lengkap')->count();

            $kertas->mergeCells([1, $baris, 5, $baris]);
            $kertas->setCellValue([1, $baris], implode('  ·  ', array_filter([
                mb_strtoupper($jenjang['nama']),
                $jenjang['kelas'] ? $jenjang['kelas'].' kelas' : null,
                $jenjang['siswa'] ? $jenjang['siswa'].' siswa' : null,
                $lengkap.' dari '.$paket->count().' mapel lengkap',
            ])));
            self::pita($kertas, [1, $baris, 6, $baris]);

            if (isset($legerAda[$jenjang['nama']])) {
                $kertas->setCellValue([6, $baris], 'Buka hasil ujian '.$jenjang['nama']);
                $kertas->getCell([6, $baris])->getHyperlink()->setUrl("sheet://'".$jenjang['nama']."'!A1");
                $kertas->getStyle([6, $baris])->getFont()->setUnderline(true)->setBold(true)->getColor()->setRGB('1D4ED8');
                $kertas->getStyle([6, $baris])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            $baris++;
            self::kepalaTabel($kertas, $baris, ['NO', 'MATA PELAJARAN', 'NAMA PAKET', 'GURU', 'MENGUMPULKAN', 'KEADAAN']);
            $baris++;
            $awal = $baris;

            foreach ($paket as $urut => $satu) {
                $kertas->setCellValue([1, $baris], $urut + 1);
                $kertas->setCellValueExplicit([2, $baris], $satu['mapel'], DataType::TYPE_STRING);
                $kertas->setCellValueExplicit([3, $baris], $satu['nama'], DataType::TYPE_STRING);
                $kertas->setCellValueExplicit([4, $baris], $satu['guru'] ?? '-', DataType::TYPE_STRING);
                $kertas->setCellValue([5, $baris], $satu['dikumpulkan'].' dari '.$satu['siswa']);
                $kertas->setCellValue([6, $baris], $satu['keadaan_teks']);

                [$latar, $tulisan] = self::KEADAAN[$satu['keadaan']];
                $kertas->getStyle([6, $baris])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($latar);
                $kertas->getStyle([6, $baris])->getFont()->setBold(true)->getColor()->setRGB($tulisan);

                $baris++;
            }

            self::badanTabel($kertas, [1, $awal, 6, $baris - 1]);
            $kertas->getStyle([1, $awal, 1, $baris - 1])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $kertas->getStyle([5, $awal, 6, $baris - 1])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $kertas->getStyle([2, $awal, 4, $baris - 1])->getAlignment()->setWrapText(true);

            $baris += 2;
        }

        // Arti tiap tulisan di lembar leger, dengan contoh selnya.
        $kertas->setCellValue([1, $baris], 'Arti tulisan di lembar kelas');
        $kertas->getStyle([1, $baris])->getFont()->setBold(true)->getColor()->setRGB(self::BIRU_TUA);
        $baris++;

        foreach (self::SEL as $teks => [$latar, $tulisan, $arti]) {
            $kertas->mergeCells([1, $baris, 2, $baris]);
            $kertas->setCellValue([1, $baris], $teks);
            $kertas->mergeCells([3, $baris, 6, $baris]);
            $kertas->setCellValue([3, $baris], $arti);
            self::warnaSel($kertas, [1, $baris, 2, $baris], $latar, $tulisan);
            $kertas->getStyle([1, $baris, 2, $baris])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        self::badanTabel($kertas, [1, $baris - count(self::SEL), 6, $baris - 1]);
        self::siapCetak($kertas, PageSetup::ORIENTATION_PORTRAIT, 'Hasil ujian '.$sebutan);
    }

    private static function lembarLeger(Spreadsheet $lembar, string $nama, Sekolah $sekolah, TahunAjaran $tahun, string $sebutan, Collection $blok): void
    {
        $kertas = new Worksheet($lembar, $nama);
        $lembar->addSheet($kertas);

        // Kolom catatan selalu yang paling kanan. Kelas yang mapelnya lebih
        // sedikit melebarkan catatannya ke kolom mapel yang tidak terpakai,
        // jadi tidak ada kolom kosong di tengah tabelnya.
        $palingBanyak = $blok->max(fn (array $satu) => count($satu['kolom']));
        $ujung = 4 + $palingBanyak;

        foreach ([5, 13, 30] as $nomor => $lebar) {
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($lebar);
        }

        for ($kolom = 4; $kolom < $ujung; $kolom++) {
            $kertas->getColumnDimensionByColumn($kolom)->setWidth(11);
        }

        $kertas->getColumnDimensionByColumn($ujung)->setWidth(34);

        self::kop($kertas, 'HASIL UJIAN '.mb_strtoupper($sebutan).' · '.mb_strtoupper($nama), $sekolah, $tahun);
        $kertas->setCellValue('A3', 'Menunggu: esai belum dikoreksi  ·  Tidak ikut: tidak ikut ujian  ·  Belum jadwal: belum dijadwalkan  ·  —: bukan mapelnya');
        $kertas->getStyle('A3')->getFont()->setSize(9)->getColor()->setRGB(self::ABU_TULISAN);

        $baris = 5;

        foreach ($blok->values() as $urut => $satu) {
            // Satu kelas satu halaman saat dicetak.
            if ($urut > 0) {
                $kertas->setBreak([1, $baris - 1], Worksheet::BREAK_ROW);
            }

            $baris = self::tabelKelas($kertas, $satu, $baris, $ujung) + 2;
        }

        $kertas->freezePane('D1');
        self::siapCetak($kertas, PageSetup::ORIENTATION_LANDSCAPE, 'Hasil ujian '.$sebutan.' '.$nama);
    }

    // Satu kelas: pita judul, kepala kolom, baris siswa, lalu rata rata
    // kelas. Mengembalikan baris terakhirnya.
    private static function tabelKelas(Worksheet $kertas, array $kelas, int $baris, int $ujung): int
    {
        $jumlahKolom = count($kelas['kolom']);
        $catatan = 4 + $jumlahKolom;

        $judul = new RichText;
        $judul->createTextRun($kelas['nama'])->getFont()->setBold(true)->setSize(11)->setColor(new Color(self::BIRU_TUA));
        $sisa = array_filter([
            $kelas['wali'] ? 'Wali kelas '.$kelas['wali'] : null,
            count($kelas['siswa']).' siswa',
        ]);
        $judul->createTextRun('   ·   '.implode('   ·   ', $sisa))->getFont()->setColor(new Color(self::ABU_TULISAN));

        $kertas->mergeCells([1, $baris, $ujung, $baris]);
        $kertas->setCellValue([1, $baris], $judul);
        self::pita($kertas, [1, $baris, $ujung, $baris]);
        $baris++;

        $kepala = ['NO', 'NISN', 'NAMA SISWA', ...array_column($kelas['kolom'], 'judul'), 'CATATAN'];
        self::kepalaTabel($kertas, $baris, $kepala, $catatan, $ujung);
        // Nama mapel terlipat di kolom selebar 11, sekitar 10 huruf sebaris
        // karena terpotong per kata.
        $terpanjang = max(array_map(fn (string $teks) => (int) ceil(mb_strlen($teks) / 10), $kepala));
        $kertas->getRowDimension($baris)->setRowHeight(max(30, $terpanjang * 12 + 8));
        // Lebar catatan dalam huruf, dipakai menaksir tinggi baris di bawah.
        $hurufCatatan = 34 + ($ujung - $catatan) * 11;
        $baris++;
        $awal = $baris;

        foreach ($kelas['siswa'] as $urut => $siswa) {
            $kertas->setCellValue([1, $baris], $siswa['absen'] ?? $urut + 1);
            $kertas->setCellValueExplicit([2, $baris], $siswa['nisn'] ?? '', DataType::TYPE_STRING);
            // NISN berawalan nol sengaja teks, jadi segitiga hijau Excel disembunyikan.
            $kertas->getCell([2, $baris])->getIgnoredErrors()->setNumberStoredAsText(true);
            // Nama diketik orang, dan yang diawali tanda sama dengan akan
            // dijalankan Excel sebagai rumus begitu berkasnya dibuka.
            $kertas->setCellValueExplicit([3, $baris], $siswa['nama'], DataType::TYPE_STRING);

            foreach ($kelas['kolom'] as $nomor => $kolom) {
                $sel = $siswa['sel'][$kolom['kunci']];

                if ($sel['teks'] === null) {
                    $kertas->setCellValue([4 + $nomor, $baris], $sel['nilai']);

                    continue;
                }

                $kertas->setCellValue([4 + $nomor, $baris], $sel['teks']);
                self::warnaSel($kertas, [4 + $nomor, $baris], self::SEL[$sel['teks']][0], self::SEL[$sel['teks']][1]);
            }

            self::gabung($kertas, $catatan, $ujung, $baris);
            $kertas->setCellValue([$catatan, $baris], $siswa['catatan']);

            // Excel tidak menyesuaikan tinggi baris sel gabungan, jadi catatan
            // yang panjang dibuat terlipat lewat tinggi barisnya sendiri.
            $lipatan = (int) ceil(mb_strlen($siswa['catatan']) / $hurufCatatan);

            if ($lipatan > 1) {
                $kertas->getRowDimension($baris)->setRowHeight($lipatan * 13 + 2);
            }

            $baris++;
        }

        // Rumus, bukan angka jadi, supaya ikut berubah kalau nilainya
        // diganti di Excel. AVERAGE melewati sel bertulisan.
        $kertas->mergeCells([1, $baris, 3, $baris]);
        $kertas->setCellValue([1, $baris], 'Rata-rata kelas');

        foreach (array_keys($kelas['kolom']) as $nomor) {
            $huruf = Coordinate::stringFromColumnIndex(4 + $nomor);
            $kertas->setCellValue([4 + $nomor, $baris], '=IFERROR(AVERAGE('.$huruf.$awal.':'.$huruf.($baris - 1).'),"")');
        }

        self::gabung($kertas, $catatan, $ujung, $baris);

        $rata = $kertas->getStyle([1, $baris, $ujung, $baris]);
        $rata->getFont()->setBold(true);
        $rata->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ABU);
        // Nilai dan rata ratanya selalu dua angka di belakang koma, supaya 92
        // dan 86,67 tidak terlihat berbeda bentuk.
        $kertas->getStyle([4, $awal, $catatan - 1, $baris])->getNumberFormat()->setFormatCode('0.00');

        self::badanTabel($kertas, [1, $awal, $ujung, $baris]);
        $kertas->getStyle([1, $baris, $ujung, $baris])->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::BIRU_TUA);
        $kertas->getStyle([1, $awal, 2, $baris - 1])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $kertas->getStyle([4, $awal, $catatan - 1, $baris])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $kertas->getStyle([$catatan, $awal, $ujung, $baris])->getAlignment()->setWrapText(true);

        return $baris;
    }

    private static function kop(Worksheet $kertas, string $judul, Sekolah $sekolah, TahunAjaran $tahun): void
    {
        $kertas->setCellValue('A1', $judul);
        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB(self::BIRU_TUA);
        $kertas->getRowDimension(1)->setRowHeight(24);

        // Sekolah latihan bernama "Latihan · ...", jadi yang ditulis nama aslinya.
        $nama = $sekolah->adalahLatihan()
            ? 'Simulasi '.Sekolah::findOrFail($sekolah->latihan_untuk_id)->nama
            : $sekolah->nama;
        $kertas->setCellValueExplicit('A2', $nama.'  ·  Semester '.self::semester($tahun).'  ·  Tahun Pelajaran '.$tahun->nama, DataType::TYPE_STRING);
        $kertas->getStyle('A2')->getFont()->setBold(true)->getColor()->setRGB(self::ABU_TULISAN);
    }

    // Kolom catatan melebar sampai kolom paling kanan. Kelas dengan mapel
    // terbanyak tidak perlu digabung, dan menggabung satu sel ditolak.
    private static function gabung(Worksheet $kertas, int $dari, int $sampai, int $baris): void
    {
        if ($dari < $sampai) {
            $kertas->mergeCells([$dari, $baris, $sampai, $baris]);
        }
    }

    private static function pita(Worksheet $kertas, array $rentang): void
    {
        $gaya = $kertas->getStyle($rentang);
        $gaya->getFont()->setBold(true)->getColor()->setRGB(self::BIRU_TUA);
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BIRU_MUDA);
        $gaya->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
        $kertas->getRowDimension($rentang[1])->setRowHeight(24);
    }

    private static function kepalaTabel(Worksheet $kertas, int $baris, array $judul, ?int $catatan = null, ?int $ujung = null): void
    {
        foreach ($judul as $nomor => $teks) {
            $kertas->setCellValue([$nomor + 1, $baris], $teks);
        }

        $akhir = $ujung ?? count($judul);

        if ($catatan !== null) {
            self::gabung($kertas, $catatan, $ujung, $baris);
        }

        $gaya = $kertas->getStyle([1, $baris, $akhir, $baris]);
        $gaya->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('FFFFFF');
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BIRU_TUA);
        $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $gaya->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::BIRU_TUA);
        $kertas->getRowDimension($baris)->setRowHeight(22);
    }

    private static function badanTabel(Worksheet $kertas, array $rentang): void
    {
        $gaya = $kertas->getStyle($rentang);
        $gaya->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::GARIS);
        $gaya->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    private static function warnaSel(Worksheet $kertas, array $rentang, ?string $latar, string $tulisan): void
    {
        $gaya = $kertas->getStyle($rentang);
        $gaya->getFont()->setSize(9)->getColor()->setRGB($tulisan);

        if ($latar !== null) {
            $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($latar);
        }
    }

    // A4, muat selebar kertas, kaki halaman bernomor.
    private static function siapCetak(Worksheet $kertas, string $arah, string $judul): void
    {
        $kertas->getPageSetup()
            ->setOrientation($arah)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true);
        $kertas->getPageMargins()->setTop(0.5)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        $kertas->getHeaderFooter()->setOddFooter('&L&8'.$judul.'&R&8Halaman &P dari &N');
        $kertas->setShowGridlines(false);
    }

    private static function semester(TahunAjaran $tahun): string
    {
        return $tahun->semester === 1 ? 'Ganjil' : 'Genap';
    }
}
