<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Metafile;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

// Membaca template yang sudah diisi guru menjadi daftar soal siap tampil.
//
// Yang dibaca tidak pernah langsung disimpan. Hasilnya ditampilkan dulu di
// layar pratinjau supaya guru memeriksanya, karena kesalahan yang baru
// ketahuan saat siswa sudah mengerjakan tidak bisa diperbaiki lagi.
//
// Dua bentuk dibaca. Template menurun seperti Word sejak sore 12 Oktober
// 2026, satu soal satu blok baris. Bentuk mendatar satu baris satu soal tetap
// dibaca untuk berkas yang diunduh sebelum itu.
class BacaTemplateSoal
{
    // Jenis soal dibaca dari berkasnya, bukan dipilih guru. Dulu berkas PG
    // biasa yang dibaca sebagai PG kompleks tersimpan diam diam sebagai PG
    // kompleks. Jenisnya null kalau berkas itu bukan template soal, dan
    // metafile true kalau berkasnya berisi gambar WMF atau EMF.
    public static function jalankan(string $jalur): array
    {
        if (self::adaGambarMetafile($jalur)) {
            return ['jenis' => null, 'soal' => [], 'kesalahan' => [], 'metafile' => true];
        }

        // Bukan setReadDataOnly(true). Di mode itu PhpSpreadsheet membuang
        // format sel, jadi x² dan H₂O yang diformat guru di Excel terbaca x2
        // dan H2O. TeksRumus yang mengubahnya jadi huruf pangkat.
        // Dipatok Xlsx. Pembaca xls membuka gambar lewat GD sebelum sisinya
        // diperiksa, dan template yang diunduh guru selalu xlsx.
        $pembaca = IOFactory::createReader('Xlsx');
        $kertas = $pembaca->load($jalur)->getActiveSheet();

        $tidakDikenali = ['jenis' => null, 'soal' => [], 'kesalahan' => []];
        $judul = self::cariJudul($kertas);

        if ($judul === null) {
            return $tidakDikenali;
        }

        $bacaan = isset($judul['kolom']['BAGIAN'], $judul['kolom']['ISI'])
            ? self::bacaMenurun($kertas, $judul)
            : self::bacaMendatar($kertas, $judul);
        $jenis = self::jenis($kertas, $judul['baris'], $bacaan['nama']);

        if ($jenis === null) {
            return $tidakDikenali;
        }

        $contoh = array_column(TemplateSoal::CONTOH, 'SOAL');
        $tempelan = self::tempelan($kertas, $bacaan);
        $soal = [];
        $kesalahan = [];
        $ceritaSebelumnya = ['teks' => '', 'gambar' => null];

        foreach ($bacaan['isi'] as $baris => $isi) {
            // Contoh yang dibiarkan dilewati, yang ditimpa guru dengan soalnya
            // sendiri ikut terbaca. Dulu baris contoh tidak pernah dibaca dan
            // soal pertama guru hilang tanpa tanda.
            if ((self::kosongSemua($isi) && ! isset($tempelan[$baris])) || in_array($isi['teks'], $contoh, true)) {
                continue;
            }

            // Pesan yang hanya bisa dibetulkan di berkas Excel. Layar periksa
            // menghitung ulang kesalahan sendiri, jadi pesan ini dikirim
            // terpisah supaya tetap menahan Simpan.
            $pesanBerkas = [];
            $tempel = self::simpanTempelan($tempelan[$baris] ?? [], $pesanBerkas);

            // Soal berikutnya dari cerita yang sama cukup ditulis SAMA, karena
            // cerita panjang yang disalin ke tiap soal memakan banyak tempat.
            // Gambar ceritanya ikut.
            if (mb_strtoupper($isi['cerita']) === 'SAMA') {
                if ($ceritaSebelumnya['teks'] === '') {
                    $pesanBerkas[] = 'CERITA ditulis SAMA tetapi soal sebelumnya tidak punya cerita';
                }

                $isi['cerita'] = $ceritaSebelumnya['teks'];
                $tempel['cerita'] ??= $ceritaSebelumnya['gambar'];
            }

            // Cerita wajib bertulisan, sama dengan formulir tulis soal.
            if ($tempel['cerita'] !== null && $isi['cerita'] === '') {
                $pesanBerkas[] = 'gambar di CERITA butuh tulisan ceritanya, misalnya Perhatikan grafik berikut';
                $tempel['cerita'] = null;
            }

            $ceritaSebelumnya = ['teks' => $isi['cerita'], 'gambar' => $tempel['cerita']];

            // Cara lama menulis nama berkas gambar di GAMBAR lalu mengunggahnya
            // terpisah dihapus 12 Oktober 2026, karena dua cara memasukkan
            // gambar membingungkan guru. Berkas yang terlanjur diisi begitu
            // disuruh menempel gambarnya.
            if ($tempel['soal'] === null && $isi['gambar'] !== '') {
                $pesanBerkas[] = 'GAMBAR berisi nama '.$isi['gambar'].'. Tempel gambarnya langsung di Excel';
            }

            $adaGambarPilihan = array_filter($tempel['pilihan']) !== [];

            if ($adaGambarPilihan && ! in_array($jenis, ['pg', 'pgk'], true)) {
                $pesanBerkas[] = 'gambar di pilihan hanya untuk pilihan ganda, pindahkan ke GAMBAR';
                $tempel['pilihan'] = array_fill(0, count(TemplateSoal::HURUF), null);
            }

            $isi['gambar_pilihan'] = $tempel['pilihan'];

            $satu = match ($jenis) {
                'esai' => self::susunEsai($isi, $baris),
                'kategori' => self::susunKategori($isi, $baris),
                default => self::susunPilihanGanda($isi, $baris, $jenis),
            };

            $satu['gambar_pilihan'] = $tempel['pilihan'];
            $satu['gambar_pilihan_alamat'] = array_map(fn ($nama) => GambarSoal::alamat($nama), $tempel['pilihan']);
            $satu['gambar'] = $tempel['soal'];
            $satu['gambar_alamat'] = GambarSoal::alamat($tempel['soal']);
            $satu['gambar_cerita'] = $tempel['cerita'];
            $satu['gambar_cerita_alamat'] = GambarSoal::alamat($tempel['cerita']);
            $satu['pesan_berkas'] = $pesanBerkas;
            $satu['kesalahan'] = [...$satu['kesalahan'], ...$pesanBerkas];

            foreach ($satu['kesalahan'] as $pesan) {
                $kesalahan[] = ['baris' => $baris, 'pesan' => $pesan];
            }

            $soal[] = $satu;
        }

        return ['jenis' => $jenis, 'soal' => $soal, 'kesalahan' => $kesalahan];
    }

    // PhpSpreadsheet 5.12 menggambar setiap gambar WMF dan EMF lewat pustaka
    // phpoffice/wmf saat berkas dibuka (Drawing::setSizesAndType), sebelum
    // GambarSoal::simpanIsi sempat memeriksa sisinya, padahal gambar seperti
    // itu tidak pernah bisa disimpan. Jadi berkasnya ditolak sebelum dibuka,
    // alasan yang sama dengan pembaca xls yang tidak dipakai. Dikenali dari
    // isinya lewat pemeriksaan kepala milik pustaka itu sendiri, bukan dari
    // nama. Folder docProps dilewati karena gambar pratinjau Excel di sana
    // tidak pernah dibaca. Audit 27 November 2026.
    private static function adaGambarMetafile(string $jalur): bool
    {
        $zip = new ZipArchive;

        // Yang bukan zip tetap ditolak pembaca Xlsx seperti dulu.
        if ($zip->open($jalur) !== true) {
            return false;
        }

        try {
            for ($urut = 0; $urut < $zip->numFiles; $urut++) {
                if (str_starts_with((string) $zip->getNameIndex($urut), 'docProps/')) {
                    continue;
                }

                $kepala = $zip->getFromIndex($urut, 88);

                if (is_string($kepala) && Metafile::detect($kepala) !== null) {
                    return true;
                }
            }

            return false;
        } finally {
            $zip->close();
        }
    }

    // Gambar yang ditempel guru dipasangkan ke soal lewat sel pojok kiri
    // atasnya, jadi gambar yang menutupi baris lain tetap milik baris tempat
    // ia ditempel. Gambar "Place in Cell" Excel 365 punya koleksinya sendiri.
    // Gambar di luar blok soal mana pun diabaikan. Isinya belum dibaca di sini,
    // supaya gambar di blok yang ternyata kosong tidak ikut tersimpan.
    private static function tempelan(Worksheet $kertas, array $bacaan): array
    {
        $hasil = [];

        foreach ([...$kertas->getDrawingCollection(), ...$kertas->getInCellDrawingCollection()] as $satu) {
            [$kolom, $baris] = Coordinate::indexesFromString($satu->getCoordinates());
            $tempat = $bacaan['letak'][$baris] ?? null;

            if ($tempat === null) {
                continue;
            }

            // Gambar di baris A sampai E (menurun) atau kolom PILIHAN A sampai
            // E (mendatar) jadi gambar pilihan itu, sejak 19 November 2026.
            $huruf = $tempat['bagian'] ?? ($bacaan['kolom_pilihan'][$kolom] ?? null);
            $pilihan = array_search($huruf, TemplateSoal::HURUF, true);

            $kunci = match (true) {
                $tempat['bagian'] === 'CERITA' || ($tempat['bagian'] === null && $kolom === $bacaan['kolom_cerita']) => 'cerita',
                $pilihan !== false => $pilihan,
                default => 'soal',
            };

            $hasil[$tempat['soal']][$kunci][] = $satu;
        }

        return $hasil;
    }

    // Disimpan lewat GambarSoal, jadi gambar dari Excel ikut dikecilkan ke
    // WebP 800 piksel seperti gambar yang diunggah. Kunci angka 0 sampai 4
    // adalah gambar pilihan A sampai E.
    private static function simpanTempelan(array $tempat, array &$pesan): array
    {
        $hasil = ['soal' => null, 'cerita' => null, 'pilihan' => array_fill(0, count(TemplateSoal::HURUF), null)];

        foreach ($tempat as $jenis => $daftar) {
            if (count($daftar) > 1) {
                $pesan[] = match (true) {
                    $jenis === 'cerita' => 'ada lebih dari satu gambar di CERITA, sisakan satu',
                    is_int($jenis) => 'ada lebih dari satu gambar di pilihan '.TemplateSoal::HURUF[$jenis].', sisakan satu',
                    default => 'ada lebih dari satu gambar di soal ini, sisakan satu',
                };

                continue;
            }

            $nama = GambarSoal::simpanIsi(self::isiGambar($daftar[0]));

            if (is_int($jenis)) {
                $hasil['pilihan'][$jenis] = $nama;
            } else {
                $hasil[$jenis] = $nama;
            }

            if ($nama === null) {
                $pesan[] = 'gambar yang ditempel tidak terbaca, simpan sebagai JPG atau PNG lalu tempel lagi';
            }
        }

        return $hasil;
    }

    // Berkas xlsx menyimpan gambar sebagai berkas di dalam zip, berkas xls lama
    // sebagai gambar GD.
    private static function isiGambar(BaseDrawing $gambar): string
    {
        if ($gambar instanceof MemoryDrawing) {
            ob_start();
            imagepng($gambar->getImageResource());

            return ob_get_clean();
        }

        return rescue(fn () => file_get_contents($gambar->getPath()), '', false);
    }

    // Dibaca dari nama bagian yang ada di berkas, ditambah nama lembar dan
    // tulisan di atas judul yang ditulis TemplateSoal. PG dan PG kompleks
    // bagiannya sama persis. Esai tidak punya bagian khusus lagi sejak SKOR
    // MAKSIMAL dibuang 12 Oktober 2026, jadi dikenali lewat sebutan ESAI,
    // atau lewat SKOR MAKSIMAL di berkas lama.
    private static function jenis(Worksheet $kertas, int $barisJudul, array $nama): ?string
    {
        $sebutan = $kertas->getTitle();

        for ($baris = 1; $baris < $barisJudul; $baris++) {
            $sebutan .= ' '.self::teks($kertas->getCell([1, $baris])->getValue());
        }

        $sebutan = mb_strtoupper($sebutan);

        if (in_array('KUNCI', $nama, true)) {
            return match (true) {
                str_contains($sebutan, 'KATEGORI') => 'kategori',
                str_contains($sebutan, 'KOMPLEKS') => 'pgk',
                default => 'pg',
            };
        }

        return in_array('SKOR MAKSIMAL', $nama, true) || str_contains($sebutan, 'ESAI') ? 'esai' : null;
    }

    // Baris judul dicari, bukan dipatok di baris 7, dan kolomnya dikenali lewat
    // nama, bukan letak. Dulu satu baris yang disisipkan guru di atas membuat
    // baris contoh terbaca sebagai soal.
    private static function cariJudul(Worksheet $kertas): ?array
    {
        $akhir = Coordinate::columnIndexFromString($kertas->getHighestDataColumn());

        for ($baris = 1; $baris <= 20; $baris++) {
            $kolom = [];

            for ($nomor = 1; $nomor <= $akhir; $nomor++) {
                $nama = self::namaBagian($kertas->getCell([$nomor, $baris])->getValue());

                if ($nama !== '') {
                    $kolom[$nama] ??= $nomor;
                }
            }

            if (isset($kolom['SOAL']) || isset($kolom['BAGIAN'], $kolom['ISI'])) {
                return ['baris' => $baris, 'kolom' => $kolom];
            }
        }

        return null;
    }

    // "GAMBAR (boleh kosong)" dikenali sebagai GAMBAR, dan "PILIHAN A" di
    // bentuk mendatar sama dengan "A" di bentuk menurun.
    private static function namaBagian(mixed $nilai): string
    {
        $nama = preg_replace(['/\(.*?\)/u', '/\s+/u'], ['', ' '], self::teks($nilai));

        return preg_replace('/^PILIHAN /u', '', mb_strtoupper(trim($nama)));
    }

    // Sel berisi gambar "Place in Cell" terbaca sebagai objek gambar, bukan
    // teks. Dulu diubah paksa jadi teks dan guru mendapat halaman galat.
    // Gambarnya diambil lewat tempelan.
    private static function teks(mixed $nilai): string
    {
        return $nilai instanceof BaseDrawing ? '' : (string) $nilai;
    }

    // Satu baris satu soal, kolomnya bernama. Gambar di kolom CERITA jadi
    // gambar cerita, gambar di kolom lain jadi gambar soal baris itu.
    private static function bacaMendatar(Worksheet $kertas, array $judul): array
    {
        $kolom = $judul['kolom'];
        $isi = [];
        $letak = [];
        $terakhir = ImporSiswa::barisTerakhir($kertas);

        for ($baris = $judul['baris'] + 1; $baris <= $terakhir; $baris++) {
            $isi[$baris] = self::susunIsi(
                fn (string $nama) => isset($kolom[$nama]) ? self::sel($kertas, $kolom[$nama], $baris) : '',
            );
            $letak[$baris] = ['soal' => $baris, 'bagian' => null];
        }

        return [
            'nama' => array_keys($kolom),
            'isi' => $isi,
            'letak' => $letak,
            'kolom_cerita' => $kolom['CERITA'] ?? null,
            'kolom_pilihan' => array_flip(array_intersect_key($kolom, array_flip(TemplateSoal::HURUF))),
        ];
    }

    // Satu soal satu blok baris, nama bagiannya di kolom BAGIAN dan isinya di
    // kolom ISI. Blok baru mulai di CERITA, atau di SOAL kalau blok yang
    // sedang dibaca sudah punya SOAL, jadi blok tanpa baris CERITA tetap
    // terpisah. Baris tanpa nama bagian diabaikan. Nomor baris soal adalah
    // baris SOAL-nya, yang ditunjuk pesan kesalahan.
    private static function bacaMenurun(Worksheet $kertas, array $judul): array
    {
        $nama = [];
        $blok = [];
        $barisAkhir = ImporSiswa::barisTerakhir($kertas);

        for ($baris = $judul['baris'] + 1; $baris <= $barisAkhir; $baris++) {
            $bagian = self::namaBagian($kertas->getCell([$judul['kolom']['BAGIAN'], $baris])->getValue());

            if ($bagian === '') {
                continue;
            }

            $nama[$bagian] = true;
            $terakhir = end($blok);

            if ($terakhir === false || $bagian === 'CERITA' || ($bagian === 'SOAL' && isset($terakhir['isi']['SOAL']))) {
                $blok[] = ['baris' => $baris, 'isi' => []];
            }

            $nomor = array_key_last($blok);
            $blok[$nomor]['isi'][$bagian] = self::sel($kertas, $judul['kolom']['ISI'], $baris);
            $blok[$nomor]['letak'][$baris] = $bagian;

            if ($bagian === 'SOAL') {
                $blok[$nomor]['baris'] = $baris;
            }
        }

        $isi = [];
        $letak = [];

        foreach ($blok as $satu) {
            $isi[$satu['baris']] = self::susunIsi(fn (string $nama) => $satu['isi'][$nama] ?? '');

            foreach ($satu['letak'] as $baris => $bagian) {
                $letak[$baris] = ['soal' => $satu['baris'], 'bagian' => $bagian];
            }
        }

        return ['nama' => array_keys($nama), 'isi' => $isi, 'letak' => $letak, 'kolom_cerita' => null, 'kolom_pilihan' => []];
    }

    private static function sel(Worksheet $kertas, int $kolom, int $baris): string
    {
        $nilai = $kertas->getCell([$kolom, $baris])->getValue();

        return $nilai instanceof BaseDrawing ? '' : trim(TeksRumus::dariSel($nilai));
    }

    private static function susunIsi(callable $ambil): array
    {
        return [
            'teks' => $ambil('SOAL'),
            'pilihan' => array_map($ambil, TemplateSoal::HURUF),
            'kunci' => mb_strtoupper($ambil('KUNCI')),
            'gambar' => $ambil('GAMBAR'),
            'cerita' => self::rapikanCerita($ambil('CERITA')),
        ];
    }

    // Cerita yang sama disalin ke tiap soalnya, dan selisih spasi di
    // salinannya dulu memecahnya jadi dua cerita. Baris baru tetap dijaga.
    private static function rapikanCerita(string $teks): string
    {
        $baris = array_map(
            fn (string $satu) => trim(preg_replace('/\s+/u', ' ', $satu)),
            preg_split('/\R/u', $teks),
        );

        return trim(implode("\n", $baris));
    }

    private static function kosongSemua(array $isi): bool
    {
        $rata = array_merge(
            array_diff_key($isi, ['pilihan' => true]),
            $isi['pilihan'] ?? [],
        );

        return count(array_filter($rata, fn ($nilai) => $nilai !== '')) === 0;
    }

    // Pesan tidak menyebut "kolom", karena di bentuk menurun SOAL dan KUNCI
    // adalah baris.
    private static function susunPilihanGanda(array $isi, int $baris, string $jenis): array
    {
        $kesalahan = [];
        $pilihan = $isi['pilihan'];
        $ganda = $jenis === 'pgk';
        // Pilihan terisi kalau bertulisan atau bergambar.
        $terisi = array_map(fn ($teks, $gambar) => $teks !== '' || $gambar !== null, $pilihan, $isi['gambar_pilihan']);

        if ($isi['teks'] === '') {
            $kesalahan[] = 'SOAL masih kosong';
        }

        if (count(array_filter($terisi)) < 2) {
            $kesalahan[] = 'pilihan jawabannya kurang dari dua';
        }

        $kunci = self::kunci($isi['kunci'], $terisi, $ganda);

        if ($kunci['pesan'] !== null) {
            $kesalahan[] = $kunci['pesan'];
        }

        return [
            'baris' => $baris,
            'jenis' => $jenis,
            'teks' => $isi['teks'],
            'pilihan' => $pilihan,
            'kunci' => $ganda ? $kunci['nomor'] : ($kunci['nomor'][0] ?? null),
            // Layar periksa menghitung ulang kesalahan sendiri, dan tanpa ini
            // kunci F hanya terbaca "KUNCI masih kosong" padahal sudah diisi.
            'pesan_kunci' => $kunci['pesan'],
            'cerita' => $isi['cerita'] ?: null,
            'kesalahan' => $kesalahan,
        ];
    }

    // Pilihan ganda biasa satu huruf, pilihan ganda kompleks beberapa huruf
    // dipisah koma. Keduanya dibaca jadi daftar nomor pilihan. Spasi, titik
    // koma, dan titik juga diterima sebagai pemisah, karena guru menulis
    // "A C" atau "B." tanpa berpikir dua kali.
    //
    // Satu huruf yang salah mengosongkan seluruh kunci, bukan dipotong. Dulu
    // A,C dengan pilihan C kosong terbaca A saja, lolos pemeriksaan layar, dan
    // soalnya tersimpan dengan satu jawaban benar tanpa guru sadar.
    private static function kunci(string $tulisan, array $terisi, bool $ganda): array
    {
        $salah = fn (string $pesan) => ['nomor' => [], 'pesan' => $pesan];

        if ($tulisan === '') {
            return $salah('KUNCI masih kosong, tandai mana jawaban yang benar');
        }

        $huruf = preg_split('/[\s,;.]+/u', $tulisan, -1, PREG_SPLIT_NO_EMPTY);

        if (! $ganda && count($huruf) > 1) {
            return $salah('kuncinya ditulis '.$tulisan.', pilihan ganda biasa hanya boleh satu huruf');
        }

        $nomor = [];

        foreach ($huruf as $satu) {
            $temu = array_search($satu, TemplateSoal::HURUF, true);

            if ($temu === false) {
                return $salah('kuncinya ditulis '.$satu.', seharusnya huruf A sampai E');
            }

            if (! $terisi[$temu]) {
                return $salah('kunci jawabannya '.$satu.' tetapi pilihan '.$satu.' kosong');
            }

            $nomor[] = $temu;
        }

        $nomor = array_unique($nomor);
        sort($nomor);

        return ['nomor' => $nomor, 'pesan' => null];
    }

    // Huruf B di sini berarti Benar, bukan pilihan B. Aman, karena jenisnya
    // dibaca dari nama lembar Soal PG Kategori.
    private static function susunKategori(array $isi, int $baris): array
    {
        $kesalahan = [];

        if ($isi['teks'] === '') {
            $kesalahan[] = 'SOAL masih kosong';
        }

        $kunci = match ($isi['kunci']) {
            'BENAR', 'B' => 0,
            'SALAH', 'S' => 1,
            default => null,
        };

        $pesanKunci = match (true) {
            $kunci !== null => null,
            $isi['kunci'] === '' => 'KUNCI masih kosong, isi Benar atau Salah',
            default => 'kuncinya ditulis '.$isi['kunci'].', seharusnya Benar atau Salah',
        };

        if ($pesanKunci !== null) {
            $kesalahan[] = $pesanKunci;
        }

        return [
            'baris' => $baris,
            'jenis' => 'kategori',
            'teks' => $isi['teks'],
            'pilihan' => PenulisSoal::PILIHAN_KATEGORI,
            'kunci' => $kunci,
            'pesan_kunci' => $pesanKunci,
            'cerita' => $isi['cerita'] ?: null,
            'kesalahan' => $kesalahan,
        ];
    }

    private static function susunEsai(array $isi, int $baris): array
    {
        $kesalahan = [];

        if ($isi['teks'] === '') {
            $kesalahan[] = 'SOAL masih kosong';
        }

        // Tanpa skor. Tiap esai bernilai 10, dan SKOR MAKSIMAL di berkas lama
        // diabaikan.
        return [
            'baris' => $baris,
            'jenis' => 'esai',
            'teks' => $isi['teks'],
            'pilihan' => ['', '', '', '', ''],
            'kunci' => null,
            'cerita' => $isi['cerita'] ?: null,
            'kesalahan' => $kesalahan,
        ];
    }
}
