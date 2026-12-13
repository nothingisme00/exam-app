<?php

namespace App\Support;

use App\Models\Jawaban;
use App\Models\PaketUjian;
use App\Models\PesertaUjian;
use App\Models\PilihanSoal;
use App\Models\Soal;
use Illuminate\Support\Collection;

// Analisis butir soal. Angka mentah saja tidak berguna karena guru bukan ahli
// statistik, jadi setiap ukuran datang bersama labelnya dan saran tindakannya.
class AnalisisButir
{
    // Daya beda butuh minimal sekitar tiga puluh peserta. Di bawah itu
    // angkanya menyesatkan, jadi disembunyikan saja.
    public const PESERTA_MINIMAL = 30;

    private const PORSI_KELOMPOK = 0.27;

    private const AMBANG_PENGECOH = 5.0;

    public static function hitung(PaketUjian $paket): array
    {
        $peserta = $paket->peserta()->where('status', 'dikumpulkan')->orderByDesc('skor')->get();
        // Urutan yang sama dengan layar paket dan lembar jawaban, supaya nomor
        // soal di analisis sama dengan nomor yang dilihat guru di sana.
        $soal = UrutanSoal::urutkan($paket->soal()->with('pilihan')->orderBy('pivot_urutan')->get());
        $jawaban = Jawaban::whereIn('peserta_id', $peserta->pluck('id'))->get()->groupBy('soal_id');

        $cukup = $peserta->count() >= self::PESERTA_MINIMAL;
        $ukuran = max(1, (int) round($peserta->count() * self::PORSI_KELOMPOK));
        $atas = $peserta->take($ukuran)->pluck('id')->all();
        $bawah = $peserta->reverse()->take($ukuran)->pluck('id')->all();

        // Dengan soal pengacak, tidak semua peserta menerima tiap soal. Soal
        // yang hanya diterima separuh kelas harus dihitung dari separuh itu,
        // kalau tidak ia terlihat dua kali lebih sukar dari kenyataannya.
        $penerima = fn (Soal $satu) => $peserta
            ->filter(fn (PesertaUjian $orang) => $orang->soal_terpilih === null
                || in_array($satu->id, $orang->soal_terpilih, true))
            ->pluck('id')
            ->all();

        return $soal
            ->map(function (Soal $satu, int $urut) use ($penerima, $jawaban, $cukup, $atas, $bawah) {
                $idPenerima = $penerima($satu);

                // Nomor diambil sebelum diurutkan menurut masalahnya. Dulu
                // layar memberi nomor dari urutan sesudahnya, jadi "1." adalah
                // soal paling bermasalah, bukan soal nomor satu.
                return ['nomor' => $urut + 1, ...self::satuButir(
                    $satu,
                    $jawaban->get($satu->id, collect()),
                    count($idPenerima),
                    $cukup ? array_values(array_intersect($atas, $idPenerima)) : null,
                    $cukup ? array_values(array_intersect($bawah, $idPenerima)) : null,
                )];
            })
            // Pembanding sortBy menerima dua baris sekaligus. Yang hanya
            // membaca satu baris mengacak urutannya, jadi soal bermasalah
            // tidak selalu naik ke atas. Lihat KeadaanPeserta.
            ->sortBy([
                fn (array $a, array $b) => ($a['perlu_diperiksa'] ? 0 : 1) <=> ($b['perlu_diperiksa'] ? 0 : 1),
                fn (array $a, array $b) => ($a['daya_beda'] ?? 1) <=> ($b['daya_beda'] ?? 1),
                fn (array $a, array $b) => $a['kesukaran'] <=> $b['kesukaran'],
            ])
            ->values()
            ->all();
    }

    private static function satuButir(
        Soal $soal,
        Collection $jawaban,
        int $jumlahPeserta,
        ?array $atas,
        ?array $bawah,
    ): array {
        $bobot = (float) $soal->pivot->bobot;
        $benar = $jawaban->filter(fn (Jawaban $satu) => (float) $satu->skor === $bobot);

        $kesukaran = $jumlahPeserta > 0 ? round($benar->count() / $jumlahPeserta, 2) : 0.0;
        $dayaBeda = $atas === null ? null : self::dayaBeda($benar, $atas, $bawah);

        return [
            'soal_id' => $soal->id,
            'jenis' => $soal->jenis,
            'teks' => $soal->teks,
            'bobot' => $soal->pivot->bobot,
            'jumlah_benar' => $benar->count(),
            // Nilai sebagian PG kompleks, ditulis di samping benar penuh.
            'jumlah_sebagian' => $soal->jenis === 'pgk'
                ? $jawaban->filter(fn (Jawaban $satu) => (float) $satu->skor > 0 && (float) $satu->skor < $bobot)->count()
                : 0,
            // "Benar 17 dari 18 siswa" di rincian analisis soal.
            'jumlah_peserta' => $jumlahPeserta,
            'kesukaran' => $kesukaran,
            'label_kesukaran' => self::labelKesukaran($kesukaran),
            'saran_kesukaran' => self::saranKesukaran($kesukaran),
            'daya_beda' => $dayaBeda,
            'label_daya_beda' => $dayaBeda === null ? null : self::labelDayaBeda($dayaBeda),
            'saran_daya_beda' => $dayaBeda === null ? null : self::saranDayaBeda($dayaBeda),
            'sebaran' => self::sebaran($soal, $jawaban, $jumlahPeserta),
            // Ditandai sebelum nilai dirilis supaya guru sempat memeriksa
            // apakah kuncinya salah ketik.
            'perlu_diperiksa' => ($dayaBeda !== null && $dayaBeda < 0) || $kesukaran < 0.15,
        ];
    }

    private static function dayaBeda(Collection $benar, array $atas, array $bawah): float
    {
        $idBenar = $benar->pluck('peserta_id')->all();

        $proporsi = fn (array $kelompok) => count($kelompok) === 0
            ? 0.0
            : count(array_intersect($kelompok, $idBenar)) / count($kelompok);

        return round($proporsi($atas) - $proporsi($bawah), 2);
    }

    private static function sebaran(Soal $soal, Collection $jawaban, int $jumlahPeserta): array
    {
        if ($soal->jenis === 'esai') {
            return [];
        }

        return $soal->pilihan->sortBy('urutan')->values()
            ->map(function (PilihanSoal $pilihan) use ($jawaban, $jumlahPeserta) {
                $pemilih = $jawaban
                    ->filter(fn (Jawaban $satu) => in_array($pilihan->id, $satu->pilihan_ids ?? [], true))
                    ->count();

                $persen = $jumlahPeserta > 0 ? round($pemilih / $jumlahPeserta * 100, 1) : 0.0;

                return [
                    'id' => $pilihan->id,
                    'teks' => $pilihan->teks,
                    'gambar' => GambarSoal::alamat($pilihan->gambar),
                    'benar' => $pilihan->benar,
                    'persen' => $persen,
                    // Pengecoh yang hampir tidak dipilih siapapun tidak
                    // berfungsi dan sebaiknya diganti.
                    'tidak_berfungsi' => ! $pilihan->benar && $persen < self::AMBANG_PENGECOH,
                ];
            })
            ->all();
    }

    private static function labelKesukaran(float $nilai): string
    {
        return match (true) {
            $nilai > 0.70 => 'Mudah',
            $nilai >= 0.30 => 'Sedang',
            default => 'Sukar',
        };
    }

    private static function saranKesukaran(float $nilai): string
    {
        return match (true) {
            $nilai < 0.15 => 'Hampir tidak ada yang benar. Periksa dulu kuncinya.',
            $nilai > 0.90 => 'Hampir semua benar. Pertimbangkan diganti.',
            default => 'Tingkat kesukarannya wajar.',
        };
    }

    private static function labelDayaBeda(float $nilai): string
    {
        return match (true) {
            $nilai >= 0.40 => 'Sangat baik',
            $nilai >= 0.30 => 'Baik',
            $nilai >= 0.20 => 'Perlu revisi',
            default => 'Rendah',
        };
    }

    private static function saranDayaBeda(float $nilai): string
    {
        return match (true) {
            $nilai < 0 => 'Siswa yang menguasai materi justru lebih banyak salah. Hampir selalu kuncinya keliru.',
            $nilai < 0.20 => 'Soal ini tidak membedakan siapa yang menguasai materi. Sebaiknya dibuang.',
            $nilai < 0.30 => 'Perbaiki susunan kalimat atau pengecohnya.',
            default => 'Soal ini membedakan dengan baik.',
        };
    }

    public static function rekap(PaketUjian $paket): array
    {
        // Bobot yang dipakai salinan di paket_soal, bukan bobot terkini di
        // bank soal. Benar berarti skor penuh, untuk semua tipe termasuk esai.
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis'])->keyBy('id');
        $benarPer = [];
        $perJenis = [];
        $sebagianPer = [];

        foreach (Jawaban::whereIn('peserta_id', $paket->peserta()->select('id'))->get() as $satu) {
            $milik = $soal[$satu->soal_id] ?? null;

            if ($milik === null || $satu->skor === null) {
                continue;
            }

            $jenis = $milik->jenis;
            $penuh = (float) $satu->skor === (float) $milik->pivot->bobot;
            $benarPer[$satu->peserta_id] = ($benarPer[$satu->peserta_id] ?? 0) + ($penuh ? 1 : 0);
            // Esai dicatat jumlah skornya, tipe lain jumlah benarnya,
            // keputusan pemilik produk 13 Desember 2026.
            $perJenis[$satu->peserta_id][$jenis] = ($perJenis[$satu->peserta_id][$jenis] ?? 0)
                + ($jenis === 'esai' ? (float) $satu->skor : ($penuh ? 1 : 0));
            // PG kompleks bisa bernilai sebagian, dihitung terpisah supaya
            // tidak terbaca salah.
            if ($jenis === 'pgk' && ! $penuh && (float) $satu->skor > 0) {
                $sebagianPer[$satu->peserta_id] = ($sebagianPer[$satu->peserta_id] ?? 0) + 1;
            }
        }

        $peserta = $paket->peserta()
            ->with([
                'siswa:id,nama,identitas,nomor_induk',
                // Siswa yang naik kelas punya kelas di beberapa tahun ajaran.
                'siswa.kelas' => fn ($kelas) => $kelas->where('tahun_ajaran_id', $paket->tahun_ajaran_id),
                'dikumpulkanOleh:id,nama',
            ])
            ->get()
            // Siswa susulan punya baris tidak datang di ruang pertama dan baris
            // di ruang susulan. Yang ditulis cukup satu, yang paling jauh.
            ->groupBy('siswa_id')
            ->map(fn ($milik) => $milik->reduce(fn ($pilih, PesertaUjian $satu) => HasilUjian::lebihJauh($pilih, $satu)))
            ->values();

        // Layar rekap guru dipilah per kelas dan urut buku absen, sama
        // dengan daftar hadir, keputusan pemilik produk 4 Desember 2026.
        $absen = AbsenKelas::nomor($peserta->map(fn (PesertaUjian $satu) => $satu->siswa->kelas->first()?->id));

        return $peserta
            ->sortByDesc(fn (PesertaUjian $satu) => $satu->nilai ?? -1)
            ->values()
            ->map(fn (PesertaUjian $satu) => [
                'id' => $satu->id,
                'nama' => $satu->siswa->nama,
                'identitas' => $satu->siswa->identitas,
                'nomor_induk' => $satu->siswa->nomor_induk,
                'kelas' => $satu->siswa->kelas->first()?->nama ?? '',
                'kelas_id' => $satu->siswa->kelas->first()?->id,
                'tingkat' => $satu->siswa->kelas->first()?->tingkat,
                'jenjang' => PaketUjian::namaTingkat($satu->siswa->kelas->first()?->tingkat),
                'absen' => $absen[$satu->siswa->kelas->first()?->id][$satu->siswa_id] ?? null,
                'status' => $satu->status,
                'nilai' => $satu->nilai === null ? null : (float) $satu->nilai,
                'skor' => $satu->skor === null ? null : (float) $satu->skor,
                'jumlah_benar' => $benarPer[$satu->id] ?? 0,
                'per_jenis' => $perJenis[$satu->id] ?? [],
                'sebagian' => $sebagianPer[$satu->id] ?? 0,
                'lama_menit' => $satu->mulai_pada && $satu->dikumpulkan_pada
                    ? (int) round($satu->mulai_pada->diffInMinutes($satu->dikumpulkan_pada))
                    : null,
                'dirilis' => $satu->dirilis,
                'pernah_dibuka_kembali' => $satu->jumlah_buka_kembali > 0,
                'dikumpulkan_oleh' => $satu->dikumpulkanOleh?->nama,
                'dari_rumah' => $satu->dari_rumah,
                'jumlah_keluar' => $satu->jumlah_keluar,
            ])
            ->all();
    }

    private const NAMA_PENDEK = ['pg' => 'PG', 'pgk' => 'PG kompleks', 'kategori' => 'PG kategori', 'esai' => 'Esai'];

    // Kolom Benar dan Salah per tipe di rekap, cetak, dan Excel. Kosong kalau
    // paket hanya satu tipe, karena angkanya sama dengan kolom total. Jumlah
    // soal tiap tipe sama untuk semua siswa sejak undian per tipe.
    public static function kolomJenis(PaketUjian $paket): array
    {
        $soal = $paket->soal()->get(['soal.id', 'soal.jenis', 'soal.stimulus_id']);
        $komposisi = PengundiSoal::komposisi($soal, $paket->jumlah_soal_dikerjakan);

        if (count($komposisi) < 2) {
            return [];
        }

        return collect($komposisi)
            ->map(fn (array $isi, string $jenis) => $jenis === 'esai'
                ? ['jenis' => $jenis, 'nama' => self::NAMA_PENDEK[$jenis], 'maks' => (float) $soal->where('jenis', 'esai')->sum('pivot.bobot')]
                : ['jenis' => $jenis, 'nama' => self::NAMA_PENDEK[$jenis], 'soal' => $isi['dikerjakan'], 'sebagian' => $jenis === 'pgk'])
            ->values()
            ->all();
    }
}
