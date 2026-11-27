<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Template Excel untuk guru yang menyusun soal di rumah tanpa internet.
//
// Bentuknya menurun seperti menulis soal di Word sejak sore 12 Oktober 2026,
// atas permintaan pemilik produk: satu soal satu blok baris, nomor dan nama
// bagiannya sudah tertulis, dan guru hanya mengetik di kolom ISI yang lebar.
// Kolom NO dan BAGIAN dikunci supaya tidak terhapus atau tergeser tanpa
// sengaja. Akibatnya guru tidak bisa menambah baris, jadi lebih dari
// JUMLAH_BLOK soal memakai berkas kedua untuk paket yang sama.
//
// Satu lembar per berkas, bukan tiga lembar dalam satu berkas. Tab di bawah
// layar Excel adalah hal yang paling sering tidak disadari guru.
//
// Nama lembar ikut dibaca BacaTemplateSoal untuk membedakan PG dari PG
// kompleks dan PG kategori. Jangan diganti tanpa mengubah itu.
class TemplateSoal
{
    public const BARIS_JUDUL = 7;

    public const BARIS_CONTOH = 8;

    public const JUMLAH_BLOK = 100;

    public const HURUF = ['A', 'B', 'C', 'D', 'E'];

    // Urutan seperti soal di Word: cerita, pertanyaan, gambar, pilihan, kunci.
    public const BAGIAN = [
        'pg' => ['CERITA', 'SOAL', 'GAMBAR', 'A', 'B', 'C', 'D', 'E', 'KUNCI'],
        'pgk' => ['CERITA', 'SOAL', 'GAMBAR', 'A', 'B', 'C', 'D', 'E', 'KUNCI'],
        // Satu pernyataan, kuncinya Benar atau Salah. Pilihannya ditulis
        // PenulisSoal sendiri, jadi tidak ada baris A sampai E.
        'kategori' => ['CERITA', 'SOAL', 'GAMBAR', 'KUNCI'],
        // Tanpa SKOR MAKSIMAL sejak 12 Oktober 2026. Skor esai diberi guru
        // sesudah ujian dan tiap esai bernilai 10. Berkas lama yang masih
        // memuatnya tetap terbaca, angkanya diabaikan.
        'esai' => ['CERITA', 'SOAL', 'GAMBAR'],
    ];

    // Diberi latar biru muda supaya guru tahu tanpa membaca petunjuk.
    private const BOLEH_KOSONG = ['CERITA', 'GAMBAR', 'C', 'D', 'E'];

    // Dibaca juga BacaTemplateSoal, yang melewati soal yang SOAL-nya sama
    // dengan contoh. Teks SOAL-nya jangan diubah, nanti contoh di berkas lama
    // ikut terbaca sebagai soal.
    public const CONTOH = [
        'pgk' => [
            'SOAL' => 'Manakah yang termasuk pulau besar di Indonesia?',
            'A' => 'Sumatera', 'B' => 'Bali', 'C' => 'Kalimantan', 'D' => 'Madura', 'KUNCI' => 'A,C',
        ],
        'pg' => [
            'SOAL' => 'Ibu kota Provinsi Sumatera Utara adalah',
            'A' => 'Medan', 'B' => 'Binjai', 'C' => 'Pematang Siantar', 'D' => 'Tebing Tinggi', 'KUNCI' => 'A',
        ],
        'esai' => [
            'SOAL' => 'Jelaskan tiga dampak letak geografis Indonesia terhadap iklimnya.',
        ],
        'kategori' => [
            'SOAL' => 'Danau Toba terletak di Provinsi Sumatera Utara.',
            'KUNCI' => 'Benar',
        ],
    ];

    public static function namaBerkas(string $jenis): string
    {
        return match ($jenis) {
            'esai' => 'Template_Soal_Esai.xlsx',
            'pgk' => 'Template_Soal_Pilihan_Ganda_Kompleks.xlsx',
            'kategori' => 'Template_Soal_PG_Kategori.xlsx',
            default => 'Template_Soal_Pilihan_Ganda.xlsx',
        };
    }

    // Baris pertama blok ke sekian. Blok 0 adalah contoh.
    public static function barisBlok(string $jenis, int $nomor): int
    {
        return self::BARIS_CONTOH + $nomor * count(self::BAGIAN[$jenis]);
    }

    // Diisi soal sejak 17 November 2026, untuk unduh soal paket lewat
    // EksporSoal. Tiap butir berkunci nama bagian (CERITA, SOAL, A, KUNCI),
    // ditambah gambar, gambar_cerita, dan gambar_pilihan berupa nama berkas
    // GambarSoal. Tanpa
    // soal hasilnya template kosong yang sama persis dengan dulu.
    public static function buat(string $jenis, array $soal = []): Spreadsheet
    {
        $jumlah = max(self::JUMLAH_BLOK, count($soal));
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet();
        $kertas->setTitle(match ($jenis) {
            'esai' => 'Soal Esai',
            'pgk' => 'Soal Pilihan Ganda Kompleks',
            'kategori' => 'Soal PG Kategori',
            default => 'Soal Pilihan Ganda',
        });

        self::tulisPetunjuk($kertas, $jenis);
        self::tulisJudul($kertas);
        self::siapkanIsi($kertas, $jenis, $jumlah);

        for ($nomor = 0; $nomor <= $jumlah; $nomor++) {
            self::tulisBlok($kertas, $jenis, $nomor, $soal[$nomor - 1] ?? []);
        }

        self::kunci($kertas);

        // Kursor menunggu di SOAL nomor 1, karena kebanyakan soal tanpa cerita.
        $kertas->setSelectedCell('C'.(self::barisBlok($jenis, 1) + 1));

        return $lembar;
    }

    private static function tulisPetunjuk(Worksheet $kertas, string $jenis): void
    {
        $petunjuk = [
            match ($jenis) {
                'esai' => 'TEMPLATE SOAL ESAI',
                'pgk' => 'TEMPLATE SOAL PILIHAN GANDA KOMPLEKS',
                'kategori' => 'TEMPLATE SOAL PG KATEGORI',
                default => 'TEMPLATE SOAL PILIHAN GANDA',
            },
            'Ketik soal di kolom ISI, satu blok satu soal. Nomor dan nama bagiannya sudah tertulis.',
            match ($jenis) {
                'esai' => 'Wajib diisi: SOAL. Skornya diberi guru sesudah ujian. Baris biru boleh kosong.',
                'pgk' => 'Wajib diisi: SOAL, A, B, dan KUNCI. Jawaban benar boleh lebih dari satu, contohnya A,C. Baris biru boleh kosong.',
                'kategori' => 'Wajib diisi: SOAL berupa satu pernyataan, dan KUNCI berupa Benar atau Salah. Baris biru boleh kosong.',
                default => 'Wajib diisi: SOAL, A, B, dan KUNCI berupa satu huruf A sampai E. Baris biru boleh kosong.',
            },
            in_array($jenis, ['pg', 'pgk'], true)
                ? 'GAMBAR: tempel gambarnya (Ctrl+V) di baris GAMBAR, atau di baris A sampai E untuk gambar pilihan. Boleh dikecilkan, asal pojok kiri atasnya tetap di baris itu.'
                : 'GAMBAR: tempel gambarnya (Ctrl+V) di baris GAMBAR. Boleh dikecilkan, asal pojok kiri atasnya tetap di baris itu.',
            'CERITA: tulis lengkap di soal pertamanya, soal berikutnya cukup diisi SAMA. Gambar di baris CERITA ikut tampil di semua soalnya.',
            'Menempel teks dari Word: klik dua kali selnya dulu, baru tempel, supaya tidak terpecah ke baris bawah.',
        ];

        foreach ($petunjuk as $nomor => $baris) {
            $kertas->setCellValue([1, $nomor + 1], $baris);
        }

        $kertas->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $kertas->getStyle('A2:A6')->getFont()->getColor()->setRGB('475569');
    }

    private static function tulisJudul(Worksheet $kertas): void
    {
        $kertas->fromArray(['NO', 'BAGIAN', 'ISI'], null, 'A'.self::BARIS_JUDUL);
        $kertas->getColumnDimension('A')->setWidth(8);
        $kertas->getColumnDimension('B')->setWidth(16);
        $kertas->getColumnDimension('C')->setWidth(100);

        $judul = $kertas->getStyle('A'.self::BARIS_JUDUL.':C'.self::BARIS_JUDUL);
        $judul->getFont()->setBold(true);
        $judul->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
    }

    // Kolom ISI berformat teks supaya Excel tidak mengubah isian guru. Tanpa
    // ini 1/2 jadi tanggal, 50% jadi 0,5, dan angka berawalan nol kehilangan
    // nolnya. Hanya kolom ini yang bisa diketik. Blok contoh tetap terkunci.
    private static function siapkanIsi(Worksheet $kertas, string $jenis, int $jumlah): void
    {
        $semua = $kertas->getStyle('A'.self::BARIS_CONTOH.':C'.(self::barisBlok($jenis, $jumlah + 1) - 1));
        $semua->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $isi = $kertas->getStyle('C'.self::barisBlok($jenis, 1).':C'.(self::barisBlok($jenis, $jumlah + 1) - 1));
        $isi->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $isi->getAlignment()->setWrapText(true);
        $isi->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
    }

    private static function tulisBlok(Worksheet $kertas, string $jenis, int $nomor, array $soal): void
    {
        $awal = self::barisBlok($jenis, $nomor);
        $bagian = self::BAGIAN[$jenis];
        $akhir = $awal + count($bagian) - 1;

        $kertas->setCellValue([1, $awal], $nomor === 0 ? 'Contoh' : $nomor);
        $kertas->getStyle('A'.$awal)->getFont()->setBold(true);
        $kertas->getStyle('A'.$awal.':C'.$awal)->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);

        foreach ($bagian as $urut => $nama) {
            $baris = $awal + $urut;
            $kertas->setCellValue([2, $baris], $nama);

            if (in_array($nama, self::BOLEH_KOSONG, true)) {
                $kertas->getStyle('B'.$baris)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
            }

            if ($nama === 'SOAL') {
                $kertas->getStyle('B'.$baris)->getFont()->setBold(true);
            }

            if ($nomor === 0) {
                $kertas->setCellValueExplicit([3, $baris], self::CONTOH[$jenis][$nama] ?? '', DataType::TYPE_STRING);

                continue;
            }

            // Selalu sebagai teks, supaya soal berawalan = tidak jadi rumus.
            if (($soal[$nama] ?? '') !== '') {
                $kertas->setCellValueExplicit([3, $baris], $soal[$nama], DataType::TYPE_STRING);
            }

            // Gambar pilihan di baris pilihannya sejak 19 November 2026.
            $gambar = match (true) {
                $nama === 'GAMBAR' => $soal['gambar'] ?? null,
                $nama === 'CERITA' => $soal['gambar_cerita'] ?? null,
                in_array($nama, self::HURUF, true) => $soal['gambar_pilihan'][array_search($nama, self::HURUF, true)] ?? null,
                default => null,
            };

            if ($gambar !== null) {
                self::tempelGambar($kertas, $baris, $gambar, $soal[$nama] ?? '');
            }

            if ($nama === 'KUNCI' && $jenis === 'pg') {
                $kertas->setDataValidation('C'.$baris, self::aturanKunci(self::HURUF, 'Pilih satu huruf A sampai E.'));
            }

            if ($nama === 'KUNCI' && $jenis === 'kategori') {
                $kertas->setDataValidation('C'.$baris, self::aturanKunci(PenulisSoal::PILIHAN_KATEGORI, 'Pilih Benar atau Salah.'));
            }
        }

        if ($nomor === 0) {
            $contoh = $kertas->getStyle('A'.$awal.':C'.$akhir);
            $contoh->getFont()->setItalic(true)->getColor()->setRGB('64748B');
            $kertas->getStyle('C'.$awal.':C'.$akhir)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        }
    }

    // Ditempel seperti guru menempelnya sendiri, karena BacaTemplateSoal
    // memasangkan gambar lewat sel pojok kiri atasnya. PNG, bukan WebP yang
    // disimpan GambarSoal, karena Excel 2016 belum mengenal WebP. Di baris
    // CERITA gambarnya turun di bawah tulisan, dan tinggi baris ikut naik
    // supaya gambar tidak menutupi baris berikutnya. Gambar yang berkasnya
    // hilang dilewati, soalnya tetap tertulis.
    private static function tempelGambar(Worksheet $kertas, int $baris, string $nama, string $teks): void
    {
        $sumber = rescue(fn () => imagecreatefromstring(Storage::disk('public')->get($nama)), false, false);

        if ($sumber === false) {
            return;
        }

        // Sekitar 90 huruf per baris di kolom ISI selebar 100, dan 20 piksel
        // per baris tulisan.
        $tulisan = $teks === '' ? 0 : 20 * array_sum(array_map(
            fn (string $satu) => max(1, (int) ceil(mb_strlen($satu) / 90)),
            preg_split('/\R/u', $teks),
        ));

        $gambar = new MemoryDrawing;
        $gambar->setImageResource($sumber);
        $gambar->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
        $gambar->setMimeType(MemoryDrawing::MIMETYPE_PNG);
        $gambar->setWidth(min(240, imagesx($sumber)));
        $gambar->setCoordinates('C'.$baris);
        $gambar->setOffsetX(4);
        $gambar->setOffsetY($tulisan + 4);
        $gambar->setWorksheet($kertas);

        // Tinggi baris dalam poin, tiga perempat piksel.
        $kertas->getRowDimension($baris)->setRowHeight(($tulisan + $gambar->getHeight() + 8) * 0.75);
    }

    // Tanpa kata sandi. Guru tetap boleh memformat sel untuk pangkat dan
    // indeks, mengubah tinggi baris dan lebar kolom, serta menempel dan
    // mengecilkan gambar soal.
    private static function kunci(Worksheet $kertas): void
    {
        $perlindungan = $kertas->getProtection();
        $perlindungan->setSheet(true);
        $perlindungan->setFormatCells(false);
        $perlindungan->setFormatColumns(false);
        $perlindungan->setFormatRows(false);
        $perlindungan->setObjects(false);
    }

    private static function aturanKunci(array $daftar, string $pesan): DataValidation
    {
        $aturan = self::aturan(DataValidation::TYPE_LIST, $pesan);
        $aturan->setShowDropDown(true);
        $aturan->setFormula1('"'.implode(',', $daftar).'"');

        return $aturan;
    }

    private static function aturan(string $jenis, string $pesan): DataValidation
    {
        $aturan = new DataValidation;
        $aturan->setType($jenis);
        $aturan->setErrorStyle(DataValidation::STYLE_STOP);
        $aturan->setAllowBlank(true);
        $aturan->setShowErrorMessage(true);
        $aturan->setErrorTitle('Isian belum sesuai');
        $aturan->setError($pesan);

        return $aturan;
    }
}
