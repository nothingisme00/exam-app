<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Hasil ujian seluruh sekolah untuk operator, keputusan pemilik produk
// 3 Desember 2026. Dipakai layar Hasil ujian dan berkas Excel-nya, supaya
// keduanya tidak berbeda pendapat tentang mapel mana yang sudah lengkap.
//
// Hanya UTS dan UAS. Ulangan harian milik gurunya sendiri, PRD bagian 7.12.
class HasilUjian
{
    // Jenis ujian yang sudah punya paket disetujui di tahun ajaran itu,
    // terbaru dulu, jadi yang pertama dipakai sebagai pilihan bawaan.
    public static function jenisAda(TahunAjaran $tahun): array
    {
        return PaketUjian::where('sekolah_id', $tahun->sekolah_id)
            ->where('tahun_ajaran_id', $tahun->id)
            ->whereIn('jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->orderByDesc('id')
            ->pluck('jenis_ujian')
            ->unique()
            ->values()
            ->all();
    }

    // Satu butir per paket, urut jenjang lalu mapel. Jumlah benar dibaca dari
    // jawaban mentah, jadi hanya dihitung untuk berkas Excel.
    public static function untuk(TahunAjaran $tahun, string $jenis, bool $denganBenar = false): Collection
    {
        $paket = PaketUjian::where('sekolah_id', $tahun->sekolah_id)
            ->where('tahun_ajaran_id', $tahun->id)
            ->where('jenis_ujian', $jenis)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->with(['mapel:id,nama,jurusan,agama', 'pembuat:id,nama', 'kelas:kelas.id'])
            ->withCount([
                'peserta as dikumpulkan' => fn ($isi) => $isi->where('status', 'dikumpulkan'),
                'peserta as dirilis' => fn ($isi) => $isi->where('status', 'dikumpulkan')->where('dirilis', true),
                'soal as jumlah_esai' => fn ($isi) => $isi->where('jenis', 'esai'),
            ])
            ->get()
            ->sort(fn (PaketUjian $a, PaketUjian $b) => [$a->tingkat === null, $a->tingkat] <=> [$b->tingkat === null, $b->tingkat]
                ?: strnatcasecmp($a->mapel->nama, $b->mapel->nama)
                ?: strnatcasecmp($a->nama, $b->nama))
            ->values();

        if ($paket->isEmpty()) {
            return collect();
        }

        $ids = $paket->modelKeys();

        $peserta = PesertaUjian::whereIn('paket_id', $ids)
            ->with(['siswa:id,nama,nomor_induk,jurusan,agama', 'sesi:id,status,jadwal_selesai'])
            ->get();

        // Siswa yang sudah punya kepesertaan di salah satu paket mapel itu
        // tidak ditulis Belum dijadwalkan di paket lain bermapel sama, karena
        // ia sudah ada di lembar paket tempat ia ikut. Sama dengan aturan
        // JadwalSiswa::sudahIkut.
        $mapelPaket = $paket->pluck('mapel_id', 'id');
        $ikutMapel = [];

        foreach ($peserta as $satu) {
            $ikutMapel[$mapelPaket[$satu->paket_id]][$satu->siswa_id] = true;
        }

        // Semua kelas tahun ini sekaligus, untuk nama kelas, absen, dan siswa
        // kelas tujuan yang tidak pernah dijadwalkan.
        $kelasSiswa = [];
        $absen = [];
        $anggota = [];

        foreach (Kelas::where('tahun_ajaran_id', $tahun->id)->with('siswa:id,nama,nomor_induk,jurusan,agama')->get() as $kelas) {
            $anggota[$kelas->id] = $kelas->siswa;

            foreach (AbsenKelas::urutkan($kelas->siswa) as $letak => $siswa) {
                $kelasSiswa[$siswa->id] ??= $kelas->nama;
                $absen[$siswa->id] ??= $letak + 1;
            }
        }

        $tersegel = SegelPaket::tersegelBanyak($paket);
        $esaiBerskor = self::esaiBerskor($ids);
        $benar = $denganBenar ? self::jumlahBenar($ids) : collect();

        return $paket->map(function (PaketUjian $satu) use ($peserta, $ikutMapel, $kelasSiswa, $absen, $anggota, $tersegel, $esaiBerskor, $benar, $denganBenar) {
            // Sesudah dibuang, baris jawabannya tidak ada lagi, dan pembuangan
            // memang menolak selama masih ada esai yang belum dinilai.
            $esaiBelum = $satu->jumlah_esai === 0 || $satu->jawaban_dibuang_pada !== null
                ? 0
                : max(0, $satu->dikumpulkan * $satu->jumlah_esai - (int) $esaiBerskor->get($satu->id, 0));

            $keadaan = match (true) {
                $tersegel->get($satu->id, false) => 'belum_ujian',
                KoreksiEsai::alasanBelumBisa($satu) !== null => 'berjalan',
                $esaiBelum > 0 => 'esai',
                default => 'lengkap',
            };

            // Sesudah jawaban dibuang, jumlah benarnya tidak bisa dihitung lagi.
            $adaBenar = $denganBenar && $satu->jawaban_dibuang_pada === null;
            $baris = self::baris($satu, $peserta->where('paket_id', $satu->id), $ikutMapel, $kelasSiswa, $anggota, $benar, $adaBenar);

            $baris = $baris
                ->sort(fn (array $a, array $b) => UrutKelas::banding($a['kelas'], $b['kelas'])
                    ?: ($absen[$a['siswa_id']] ?? PHP_INT_MAX) <=> ($absen[$b['siswa_id']] ?? PHP_INT_MAX)
                    ?: strnatcasecmp($a['nama'], $b['nama']))
                ->values();

            return [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'mapel' => $satu->mapel->nama,
                'tingkat' => $satu->tingkat,
                'jenjang' => PaketUjian::namaTingkat($satu->tingkat),
                'guru' => $satu->pembuat?->nama,
                'siswa' => $baris->count(),
                'dikumpulkan' => $satu->dikumpulkan,
                'belum_dijadwalkan' => $baris->where('status', null)->count(),
                'esai_belum' => $esaiBelum,
                'dirilis' => $satu->dikumpulkan > 0 && $satu->dirilis >= $satu->dikumpulkan,
                'jawaban_dibuang' => $satu->jawaban_dibuang_pada !== null,
                'keadaan' => $keadaan,
                'keadaan_teks' => match ($keadaan) {
                    'belum_ujian' => 'Belum ujian',
                    'berjalan' => 'Ujian belum selesai',
                    'esai' => $esaiBelum.' esai belum dikoreksi',
                    'lengkap' => 'Lengkap',
                },
                'baris' => $baris->all(),
            ];
        });
    }

    // Satu baris per siswa. Siswa yang tidak datang lalu ikut susulan punya
    // dua kepesertaan di paket yang sama, dan yang ditulis hanya yang paling
    // jauh: dikumpulkan terakhir, lalu mengerjakan, lalu belum masuk terakhir.
    private static function baris(PaketUjian $paket, Collection $peserta, array $ikutMapel, array $kelasSiswa, array $anggota, Collection $benar, bool $adaBenar): Collection
    {
        $urutan = ['dikumpulkan' => 0, 'mengerjakan' => 1, 'belum_masuk' => 2];

        $hasil = $peserta
            ->groupBy('siswa_id')
            ->map(fn (Collection $milik) => $milik
                ->sort(fn (PesertaUjian $a, PesertaUjian $b) => $urutan[$a->status] <=> $urutan[$b->status]
                    ?: $b->dikumpulkan_pada <=> $a->dikumpulkan_pada
                    ?: $b->id <=> $a->id)
                ->first())
            ->map(fn (PesertaUjian $satu) => [
                'siswa_id' => $satu->siswa_id,
                'kelas' => $kelasSiswa[$satu->siswa_id] ?? '',
                'nisn' => $satu->siswa->nomor_induk,
                'nama' => $satu->siswa->nama,
                'status' => $satu->status,
                'nilai' => $satu->nilai === null ? null : (float) $satu->nilai,
                'menunggu' => $satu->status === 'dikumpulkan' && $satu->nilai === null,
                'benar' => $satu->status === 'dikumpulkan' && $adaBenar ? (int) $benar->get($satu->id, 0) : null,
                'keterangan' => self::keterangan($satu),
            ]);

        // Siswa kelas tujuan yang cocok dengan mapelnya tetapi tidak pernah
        // dijadwalkan, supaya tidak ada siswa yang hilang diam diam dari berkas.
        foreach ($paket->kelas as $kelas) {
            foreach ($anggota[$kelas->id] ?? [] as $siswa) {
                if (isset($ikutMapel[$paket->mapel_id][$siswa->id]) || $hasil->has($siswa->id) || ! SasaranMapel::berlaku($paket->mapel, $siswa)) {
                    continue;
                }

                $hasil->put($siswa->id, [
                    'siswa_id' => $siswa->id,
                    'kelas' => $kelasSiswa[$siswa->id] ?? '',
                    'nisn' => $siswa->nomor_induk,
                    'nama' => $siswa->nama,
                    'status' => null,
                    'nilai' => null,
                    'menunggu' => false,
                    'benar' => null,
                    'keterangan' => 'Belum dijadwalkan',
                ]);
            }
        }

        return $hasil->values();
    }

    private static function keterangan(PesertaUjian $satu): string
    {
        return match ($satu->status) {
            'dikumpulkan' => RekapNilaiExcel::catatan([
                'dari_rumah' => $satu->dari_rumah,
                'jumlah_keluar' => $satu->jumlah_keluar,
                'pernah_dibuka_kembali' => $satu->jumlah_buka_kembali > 0,
            ]),
            'mengerjakan' => 'Sedang mengerjakan',
            default => $satu->sesi->status === 'ditutup' || $satu->sesi->jadwal_selesai->isPast()
                ? 'Tidak ikut ujian'
                : 'Belum ujian',
        };
    }

    private static function esaiBerskor(array $ids): Collection
    {
        return DB::table('jawaban as j')
            ->join('peserta_ujian as pu', 'pu.id', '=', 'j.peserta_id')
            ->join('soal as s', 's.id', '=', 'j.soal_id')
            ->whereIn('pu.paket_id', $ids)
            ->where('pu.status', 'dikumpulkan')
            ->where('s.jenis', 'esai')
            ->whereNotNull('j.skor')
            ->groupBy('pu.paket_id')
            ->selectRaw('pu.paket_id, count(*) as jumlah')
            ->pluck('jumlah', 'paket_id');
    }

    // Satu query untuk semua paket. Benar berarti skornya penuh, sama dengan
    // AnalisisButir::rekap yang dipakai rekap guru.
    private static function jumlahBenar(array $ids): Collection
    {
        return DB::table('jawaban as j')
            ->join('peserta_ujian as pu', 'pu.id', '=', 'j.peserta_id')
            ->join('paket_soal as ps', fn ($gabung) => $gabung
                ->on('ps.paket_id', '=', 'pu.paket_id')
                ->on('ps.soal_id', '=', 'j.soal_id'))
            ->whereIn('pu.paket_id', $ids)
            ->where('pu.status', 'dikumpulkan')
            ->whereColumn('j.skor', 'ps.bobot')
            ->groupBy('j.peserta_id')
            ->selectRaw('j.peserta_id, count(*) as jumlah')
            ->pluck('jumlah', 'peserta_id');
    }
}
