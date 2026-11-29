<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Soal;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Unduh soal paket ke Excel berbentuk template, keputusan pemilik produk 17
// November 2026. Satu template hanya satu jenis soal, jadi satu berkas per
// jenis. Berkasnya bisa diunggah balik lewat Unggah Excel tanpa diubah.
//
// Penjaga hak dan segel ada di controller pemanggilnya, guru dan operator.
class EksporSoal
{
    private const JENIS = ['pg', 'pgk', 'kategori', 'esai'];

    private const SEBUTAN = [
        'pg' => 'Pilihan_Ganda',
        'pgk' => 'PG_Kompleks',
        'kategori' => 'PG_Kategori',
        'esai' => 'Esai',
    ];

    // Dari soal yang sudah dimuat halaman paket, tanpa query baru.
    public static function ringkas(Collection $soal): array
    {
        $jumlah = $soal->countBy('jenis');

        return collect(self::JENIS)
            ->filter(fn (string $jenis) => $jumlah->has($jenis))
            ->map(fn (string $jenis) => ['jenis' => $jenis, 'jumlah' => $jumlah[$jenis]])
            ->values()
            ->all();
    }

    public static function unduh(PaketUjian $paket, string $jenis): StreamedResponse
    {
        abort_unless(in_array($jenis, self::JENIS, true), 404);

        // Urutan yang sama dengan halaman paket dan layar siswa.
        $soal = UrutanSoal::urutkan($paket->soal()->with(['pilihan', 'stimulus'])->orderBy('pivot_urutan')->get())
            ->where('jenis', $jenis)
            ->values();

        abort_if($soal->isEmpty(), 404);

        $lembar = TemplateSoal::buat($jenis, self::blok($soal, $jenis));

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            'Soal_'.self::SEBUTAN[$jenis].'_'.($paket->sekolah->adalahLatihan() ? 'Simulasi_' : '').Str::slug($paket->nama, '_').'.xlsx',
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // Cerita ditulis lengkap di soal pertamanya dalam berkas ini, lalu SAMA,
    // persis seperti petunjuk template. Cerita yang soalnya campur jenis
    // ditulis lengkap di tiap berkas, dan impor menyatukan cerita yang
    // teksnya sama persis.
    //
    // Yang tidak ikut karena template tidak punya tempatnya: gembok pilihan,
    // soal yang tidak diacak, dan bobot.
    private static function blok(Collection $soal, string $jenis): array
    {
        $ceritaSebelumnya = null;

        return $soal->map(function (Soal $satu) use ($jenis, &$ceritaSebelumnya) {
            // Urut huruf lewat urutan, bukan nomor baris yang sengaja diacak.
            $pilihan = $satu->pilihan->sortBy('urutan')->values();
            $benar = $pilihan->keys()->filter(fn (int $urut) => $pilihan[$urut]->benar)->values();

            $isi = [
                'SOAL' => $satu->teks,
                'gambar' => $satu->gambar,
                'gambar_cerita' => null,
                'KUNCI' => match ($jenis) {
                    'esai' => '',
                    'kategori' => PenulisSoal::PILIHAN_KATEGORI[$benar->first() ?? -1] ?? '',
                    default => $benar->map(fn (int $urut) => TemplateSoal::HURUF[$urut])->implode(','),
                },
            ];

            if (in_array($jenis, ['pg', 'pgk'], true)) {
                foreach (TemplateSoal::HURUF as $urut => $huruf) {
                    $isi[$huruf] = $pilihan[$urut]->teks ?? '';
                    $isi['gambar_pilihan'][$urut] = $pilihan[$urut]->gambar ?? null;
                }
            }

            if ($satu->stimulus !== null) {
                $sama = $satu->stimulus_id === $ceritaSebelumnya;
                $isi['CERITA'] = $sama ? 'SAMA' : $satu->stimulus->teks;
                $isi['gambar_cerita'] = $sama ? null : $satu->stimulus->gambar;
            }

            $ceritaSebelumnya = $satu->stimulus_id;

            return $isi;
        })->all();
    }
}
