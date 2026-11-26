<?php

namespace App\Support;

use App\Models\BukuNilai;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Satu pintu untuk isi buku nilai dan hitungan nilai rapor (PRD 7.11).
// Rumus di sini kembar dengan resources/js/nilai.js, yang dipakai layar supaya
// angka akhir langsung berubah saat guru mengetik. Contoh tesnya sama di
// tests/Unit/NilaiRaporTest.php dan tests/js/nilai.test.js. Kalau satu
// diubah, ubah yang lain. Yang masuk rapor selalu hitungan di sini, saat Kirim.
final class NilaiRapor
{
    public const JENIS = ['tengah', 'akhir'];

    // Kolom yang kosong dihitung nol, keputusan pemilik produk. Buku tanpa
    // kolom harian berarti bagian harian tidak ikut dihitung.
    public static function harian(array $nilai, int $jumlahKolom): ?float
    {
        return $jumlahKolom === 0 ? null : array_sum($nilai) / $jumlahKolom;
    }

    // Nilai tiap kolom harian satu siswa. Kolom ulangan harian memakai angka
    // pengganti guru, kalau kosong angka dari ulangannya. Penjumlahan larik,
    // bukan array_merge, karena array_merge menomori ulang kunci angka.
    public static function nilaiHarian(array $baris): array
    {
        $ulangan = array_filter(
            array_map(fn (array $satu) => $satu['aplikasi'], $baris['ulangan'] ?? []),
            fn ($nilai) => $nilai !== null,
        );

        return $baris['harian'] + $ulangan;
    }

    // Rata rata berbobot dari bagian yang terisi. Bagian yang kosong tidak
    // ikut, jadi buku yang UAS-nya kosong tetap bisa dikirim. Rapor tengah
    // semester hanya memakai harian dan UTS.
    public static function akhir(array $bobot, array $bagian, string $jenis): ?int
    {
        if ($jenis === 'tengah') {
            $bobot['uas'] = 0;
        }

        $jumlah = 0.0;
        $pembagi = 0;

        foreach (['harian', 'uts', 'uas'] as $kunci) {
            if ($bagian[$kunci] === null || $bobot[$kunci] === 0) {
                continue;
            }

            $jumlah += $bobot[$kunci] * $bagian[$kunci];
            $pembagi += $bobot[$kunci];
        }

        return $pembagi === 0 ? null : (int) round($jumlah / $pembagi);
    }

    public static function kalimat(array $aturan, ?int $nilai, ?string $ganti): ?string
    {
        if ($ganti !== null && $ganti !== '') {
            return $ganti;
        }

        if ($nilai === null) {
            return null;
        }

        return match (true) {
            $nilai >= $aturan['batas_atas'] => $aturan['kalimat_atas'],
            $nilai >= $aturan['batas_bawah'] => $aturan['kalimat_tengah'],
            default => $aturan['kalimat_bawah'],
        };
    }

    public static function aturan(BukuNilai $buku): array
    {
        return [
            'bobot' => ['harian' => $buku->bobot_harian, 'uts' => $buku->bobot_uts, 'uas' => $buku->bobot_uas],
            'batas_atas' => $buku->batas_atas,
            'batas_bawah' => $buku->batas_bawah,
            'kalimat_atas' => $buku->kalimat_atas,
            'kalimat_tengah' => $buku->kalimat_tengah,
            'kalimat_bawah' => $buku->kalimat_bawah,
        ];
    }

    // Satu baris per siswa kelas buku itu yang ikut mapelnya, urut absen lalu
    // nama. Buku Agama Kristen hanya berisi siswa Kristen, dan buku Desain
    // Grafis hanya siswa DKV, sejak 13 November 2026. Kirim membekukan baris
    // ini, jadi rapor ikut. Angka dari aplikasi ujian dan angka pengganti
    // dikirim terpisah, supaya layar bisa menampilkan keduanya.
    // Kueri siswa satu buku, dipakai juga BukuNilaiController untuk siswa yang
    // boleh diisi nilainya.
    public static function siswa(BukuNilai $buku)
    {
        return SasaranMapel::saring($buku->kelas->siswa(), $buku->mapel);
    }

    public static function baris(BukuNilai $buku): Collection
    {
        $kolom = $buku->kolom->pluck('id');
        $harian = DB::table('nilai_harian')->whereIn('kolom_id', $kolom)->get()->groupBy('siswa_id');
        $tulisan = DB::table('nilai_buku')->where('buku_nilai_id', $buku->id)->get()->keyBy('siswa_id');
        $ujian = self::nilaiUjian($buku);
        $ulangan = self::nilaiUlangan($buku);

        return self::siswa($buku)
            ->orderByRaw('anggota_kelas.nomor_absen nulls last')
            ->orderBy('nama')
            ->get(['pengguna.id', 'nama'])
            ->map(function (Pengguna $siswa) use ($harian, $tulisan, $ujian, $ulangan) {
                $milik = $tulisan->get($siswa->id);

                return [
                    'siswa_id' => $siswa->id,
                    'nama' => $siswa->nama,
                    'nomor_absen' => $siswa->pivot->nomor_absen,
                    // Untuk kolom ulangan harian, angka di sini adalah angka
                    // pengganti guru. Angka dari ulangannya ada di 'ulangan'.
                    'harian' => ($harian->get($siswa->id) ?? collect())
                        ->mapWithKeys(fn ($satu) => [$satu->kolom_id => (int) $satu->nilai])->all(),
                    'ulangan' => $ulangan[$siswa->id] ?? [],
                    'uts' => [...($ujian[$siswa->id]['UTS'] ?? ['aplikasi' => null, 'menunggu' => false]), 'ganti' => self::angka($milik?->uts_ganti)],
                    'uas' => [...($ujian[$siswa->id]['UAS'] ?? ['aplikasi' => null, 'menunggu' => false]), 'ganti' => self::angka($milik?->uas_ganti)],
                    'deskripsi' => $milik?->deskripsi,
                ];
            })
            ->values();
    }

    // Nilai akhir dan kalimat satu siswa untuk satu jenis rapor.
    public static function hitung(array $aturan, array $baris, int $jumlahKolom, string $jenis): array
    {
        $nilai = self::akhir($aturan['bobot'], [
            'harian' => self::harian(array_values(self::nilaiHarian($baris)), $jumlahKolom),
            'uts' => $baris['uts']['ganti'] ?? $baris['uts']['aplikasi'],
            'uas' => $baris['uas']['ganti'] ?? $baris['uas']['aplikasi'],
        ], $jenis);

        return ['nilai' => $nilai, 'deskripsi' => self::kalimat($aturan, $nilai, $baris['deskripsi'])];
    }

    // Membekukan nilai akhir dan kalimat tiap siswa. Rapor hanya membaca
    // salinan ini, karena nilai harian berjalan terus sesudah rapor tengah
    // semester dikirim. Kirim akhir semester sekaligus mengunci buku.
    public static function kirim(BukuNilai $buku, string $jenis): void
    {
        $aturan = self::aturan($buku);
        $jumlahKolom = $buku->kolom->count();

        $salinan = self::baris($buku)->map(fn (array $satu) => [
            'buku_nilai_id' => $buku->id,
            'siswa_id' => $satu['siswa_id'],
            'jenis' => $jenis,
            ...self::hitung($aturan, $satu, $jumlahKolom, $jenis),
        ])->all();

        DB::transaction(function () use ($buku, $jenis, $salinan) {
            DB::table('nilai_rapor')->where('buku_nilai_id', $buku->id)->where('jenis', $jenis)->delete();
            DB::table('nilai_rapor')->insert($salinan);
            $buku->update([$jenis === 'tengah' ? 'dikirim_tengah_pada' : 'dikirim_akhir_pada' => now()]);
        });
    }

    public static function kembalikan(BukuNilai $buku, string $jenis): void
    {
        DB::transaction(function () use ($buku, $jenis) {
            DB::table('nilai_rapor')->where('buku_nilai_id', $buku->id)->where('jenis', $jenis)->delete();
            $buku->update([$jenis === 'tengah' ? 'dikirim_tengah_pada' : 'dikirim_akhir_pada' => null]);
        });
    }

    public static function alasanBelumKirim(BukuNilai $buku, string $jenis): ?string
    {
        if ($buku->dikirimPada($jenis) !== null) {
            return 'Sudah dikirim.';
        }

        if (blank($buku->kalimat_atas) || blank($buku->kalimat_tengah) || blank($buku->kalimat_bawah)) {
            return 'Tulis ketiga kalimat capaian dulu.';
        }

        // Berbeda dengan UTS yang bagiannya dilewati selama menunggu, nilai
        // ulangan yang belum dikoreksi akan terhitung nol.
        $menunggu = DB::table('kolom_nilai as k')
            ->join('paket_ujian as p', 'p.id', '=', 'k.paket_id')
            ->join('peserta_ujian as pu', 'pu.paket_id', '=', 'k.paket_id')
            ->join('anggota_kelas as ak', fn ($gabung) => $gabung
                ->on('ak.siswa_id', '=', 'pu.siswa_id')
                ->where('ak.kelas_id', $buku->kelas_id))
            ->where('k.buku_nilai_id', $buku->id)
            ->where('pu.status', 'dikumpulkan')
            ->whereNull('pu.nilai')
            ->orderBy('k.urutan')
            ->first(['k.nama', 'p.dibuat_oleh']);

        if ($menunggu === null) {
            return null;
        }

        // Kolom ulangan guru lain yang terlanjur masuk sebelum 25 November
        // 2026 tidak bisa dikoreksi pemegang buku, jadi kolomnya yang dihapus.
        return (int) $menunggu->dibuat_oleh === $buku->guru_id
            ? 'Koreksi esai '.$menunggu->nama.' dulu.'
            : 'Esai '.$menunggu->nama.' milik guru lain belum dikoreksi. Hapus kolomnya lewat tombol Ubah nama.';
    }

    // Satu kolom harian per ulangan harian, dibuat sendiri begitu ada siswa
    // kelas ini yang mengumpulkan, keputusan pemilik produk 30 Oktober 2026.
    // Dinamai dari tanggal ulangannya dan boleh diganti guru. Dipanggil
    // sebelum buku dibaca dan sebelum dikirim. Buku yang sudah dikirim akhir
    // semester tidak berubah lagi.
    //
    // Hanya ulangan buatan pemegang buku, keputusan pemilik produk yang
    // dikerjakan 25 November 2026. Dulu ulangan guru lain bermapel sama ikut
    // masuk, dan esainya yang belum dikoreksi menahan Kirim pemegang buku.
    public static function siapkanKolomUlangan(BukuNilai $buku): void
    {
        // Buku yang dilepas operator tidak punya pemegang, jadi tidak ada
        // ulangan yang masuk.
        if ($buku->terkunci() || $buku->guru_id === null) {
            return;
        }

        $baru = PesertaUjian::query()
            ->join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
            ->join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
            ->join('anggota_kelas as ak', fn ($gabung) => $gabung
                ->on('ak.siswa_id', '=', 'peserta_ujian.siswa_id')
                ->where('ak.kelas_id', $buku->kelas_id))
            ->where('p.sekolah_id', $buku->sekolah_id)
            ->where('p.tahun_ajaran_id', $buku->kelas->tahun_ajaran_id)
            ->where('p.mapel_id', $buku->mapel_id)
            ->where('p.jenis_ujian', PaketUjian::ULANGAN)
            ->where('p.dibuat_oleh', $buku->guru_id)
            ->where('peserta_ujian.status', 'dikumpulkan')
            ->whereNotExists(fn ($ada) => $ada->from('kolom_nilai')
                ->whereColumn('kolom_nilai.paket_id', 'p.id')
                ->where('kolom_nilai.buku_nilai_id', $buku->id))
            ->groupBy('p.id')
            ->selectRaw('p.id, min(s.jadwal_mulai) as mulai')
            ->orderBy('mulai')
            ->toBase()
            ->get();

        if ($baru->isEmpty()) {
            return;
        }

        $urutan = (int) DB::table('kolom_nilai')->where('buku_nilai_id', $buku->id)->max('urutan');

        // Dua kunjungan bersamaan tertahan indeks unik buku dan paket.
        DB::table('kolom_nilai')->insertOrIgnore($baru->values()->map(fn ($satu, int $urut) => [
            'buku_nilai_id' => $buku->id,
            'paket_id' => $satu->id,
            'nama' => 'UH '.Carbon::parse($satu->mulai)->translatedFormat('j M'),
            'urutan' => $urutan + $urut + 1,
        ])->all());

        $buku->unsetRelation('kolom');
    }

    private static function angka(mixed $nilai): ?int
    {
        return $nilai === null ? null : (int) $nilai;
    }

    // UTS dan UAS dari aplikasi ujian, dari paket bermapel sama di tahun
    // ajaran kelas itu, siapapun pembuatnya. Siswa yang ikut susulan memakai
    // pengumpulan terakhirnya. Nilai kosong berarti masih ditahan karena esai
    // belum dikoreksi. Tidak menunggu tanda dirilis.
    private static function nilaiUjian(BukuNilai $buku): array
    {
        $hasil = [];

        PesertaUjian::query()
            ->join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
            ->join('anggota_kelas as ak', fn ($gabung) => $gabung
                ->on('ak.siswa_id', '=', 'peserta_ujian.siswa_id')
                ->where('ak.kelas_id', $buku->kelas_id))
            ->where('p.sekolah_id', $buku->sekolah_id)
            ->where('p.tahun_ajaran_id', $buku->kelas->tahun_ajaran_id)
            ->where('p.mapel_id', $buku->mapel_id)
            // Ulangan harian punya kolomnya sendiri, lihat nilaiUlangan.
            ->whereIn('p.jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->where('peserta_ujian.status', 'dikumpulkan')
            ->selectRaw('DISTINCT ON (peserta_ujian.siswa_id, p.jenis_ujian) peserta_ujian.siswa_id, p.jenis_ujian, peserta_ujian.nilai')
            ->orderBy('peserta_ujian.siswa_id')
            ->orderBy('p.jenis_ujian')
            ->orderByDesc('peserta_ujian.dikumpulkan_pada')
            ->toBase()
            ->get()
            ->each(function ($satu) use (&$hasil) {
                $hasil[$satu->siswa_id][$satu->jenis_ujian] = [
                    'aplikasi' => $satu->nilai === null ? null : (float) $satu->nilai,
                    'menunggu' => $satu->nilai === null,
                ];
            });

        return $hasil;
    }

    // Nilai tiap kolom ulangan harian, dari pengumpulan terakhir tiap siswa.
    // Bentuknya sama dengan UTS dan UAS, supaya layar memperlakukannya sama.
    private static function nilaiUlangan(BukuNilai $buku): array
    {
        $hasil = [];

        PesertaUjian::query()
            ->join('kolom_nilai as k', fn ($gabung) => $gabung
                ->on('k.paket_id', '=', 'peserta_ujian.paket_id')
                ->where('k.buku_nilai_id', $buku->id))
            ->where('peserta_ujian.status', 'dikumpulkan')
            ->selectRaw('DISTINCT ON (peserta_ujian.siswa_id, k.id) peserta_ujian.siswa_id, k.id as kolom_id, peserta_ujian.nilai')
            ->orderBy('peserta_ujian.siswa_id')
            ->orderBy('k.id')
            ->orderByDesc('peserta_ujian.dikumpulkan_pada')
            ->toBase()
            ->get()
            ->each(function ($satu) use (&$hasil) {
                $hasil[$satu->siswa_id][$satu->kolom_id] = [
                    'aplikasi' => $satu->nilai === null ? null : (float) $satu->nilai,
                    'menunggu' => $satu->nilai === null,
                ];
            });

        return $hasil;
    }
}
