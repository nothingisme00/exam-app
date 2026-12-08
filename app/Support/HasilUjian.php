<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Hasil ujian seluruh sekolah untuk operator, keputusan pemilik produk
// 3 Desember 2026. Dipakai layar Hasil ujian dan berkas Excel-nya, supaya
// keduanya tidak berbeda pendapat tentang mapel mana yang sudah lengkap.
// Berkasnya berupa leger per jenjang: satu tabel per kelas, kolom per mapel.
//
// Hanya UTS dan UAS. Ulangan harian milik gurunya sendiri, PRD bagian 7.12.
class HasilUjian
{
    public const AGAMA = 'agama';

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

    // paket: satu butir per paket, urut jenjang lalu mapel.
    // jenjang: tiap jenjang yang punya paket, untuk tombol jenjang di layar.
    // kelas: blok leger per kelas, hanya kalau diminta, karena berkasnya saja
    // yang memakainya.
    public static function untuk(TahunAjaran $tahun, string $jenis, bool $denganLeger = false): array
    {
        $paket = PaketUjian::where('sekolah_id', $tahun->sekolah_id)
            ->where('tahun_ajaran_id', $tahun->id)
            ->where('jenis_ujian', $jenis)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->with(['mapel:id,nama,jurusan,agama', 'pembuat:id,nama', 'kelas:kelas.id,kelas.nama'])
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
            return ['paket' => collect(), 'jenjang' => collect(), 'kelas' => collect()];
        }

        $peserta = PesertaUjian::whereIn('paket_id', $paket->modelKeys())
            ->with(['siswa:id,nama,nomor_induk,jurusan,agama', 'sesi:id,status,jadwal_selesai'])
            ->get();

        // Satu kepesertaan per siswa per mapel, di paket mana pun bermapel
        // sama. Siswa yang tidak datang lalu ikut susulan punya dua, dan yang
        // dipakai yang paling jauh, sama dengan NilaiRapor::nilaiUjian.
        $mapelPaket = $paket->pluck('mapel_id', 'id');
        $ikutMapel = [];

        foreach ($peserta as $satu) {
            $mapelId = $mapelPaket[$satu->paket_id];
            $ikutMapel[$mapelId][$satu->siswa_id] = self::lebihJauh($ikutMapel[$mapelId][$satu->siswa_id] ?? null, $satu);
        }

        // Semua kelas tahun ini sekaligus, untuk siswa kelas tujuan yang tidak
        // pernah dijadwalkan dan untuk blok leger.
        $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)
            ->with(['siswa:id,nama,nomor_induk,jurusan,agama', 'waliKelas:id,nama'])
            ->get();
        $anggota = $kelas->mapWithKeys(fn (Kelas $satu) => [$satu->id => $satu->siswa]);

        // Siswa kelas tujuan yang cocok dengan mapelnya, per paket.
        $sasaran = $paket->mapWithKeys(fn (PaketUjian $satu) => [
            $satu->id => $satu->kelas
                ->flatMap(fn (Kelas $tujuan) => $anggota[$tujuan->id] ?? [])
                ->filter(fn ($siswa) => SasaranMapel::berlaku($satu->mapel, $siswa))
                ->unique('id'),
        ]);

        $tersegel = SegelPaket::tersegelBanyak($paket);
        $esaiBerskor = self::esaiBerskor($paket->modelKeys());

        $ringkas = $paket->map(function (PaketUjian $satu) use ($peserta, $ikutMapel, $sasaran, $tersegel, $esaiBerskor) {
            // Sesudah dibuang, baris jawabannya tidak ada lagi, dan pembuangan
            // memang menolak selama masih ada esai yang belum dinilai.
            $esaiBelum = $satu->jumlah_esai === 0 || $satu->jawaban_dibuang_pada !== null
                ? 0
                : max(0, $satu->dikumpulkan * $satu->jumlah_esai - (int) $esaiBerskor->get($satu->id, 0));

            // Siswa yang sudah ikut paket lain bermapel sama tidak ditagih di
            // sini, karena ia sudah tercatat di sana. Sama dengan aturan
            // JadwalSiswa::sudahIkut.
            $belumDijadwalkan = $sasaran[$satu->id]
                ->reject(fn ($siswa) => isset($ikutMapel[$satu->mapel_id][$siswa->id]))
                ->count();

            // Siswa yang belum mengumpulkan di mapel ini, dari kepesertaan
            // terbaiknya, jadi yang sudah mengerjakan susulan tidak terhitung.
            $milik = $peserta->where('paket_id', $satu->id)->unique('siswa_id');
            $belumIkut = $milik->filter(fn (PesertaUjian $orang) => $ikutMapel[$satu->mapel_id][$orang->siswa_id]->status !== 'dikumpulkan')
                ->count() + $belumDijadwalkan;
            $siswa = $milik->count() + $belumDijadwalkan;

            // Belum semua ujian tetap belum lengkap, tetapi boleh dicetak dan
            // diunduh, keputusan pemilik produk 8 Desember 2026.
            $keadaan = match (true) {
                $tersegel->get($satu->id, false) => 'belum_ujian',
                KoreksiEsai::alasanBelumBisa($satu) !== null => 'berjalan',
                $esaiBelum > 0 => 'esai',
                $belumIkut > 0 => 'belum_semua',
                default => 'lengkap',
            };

            return [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'mapel' => $satu->mapel->nama,
                // Untuk tombol Umum, tiap jurusan, dan Agama di layar.
                'jurusan' => $satu->mapel->jurusan,
                'agama' => $satu->mapel->agama,
                'tingkat' => $satu->tingkat,
                'jenjang' => PaketUjian::namaTingkat($satu->tingkat) ?? 'Lainnya',
                'guru' => $satu->pembuat?->nama,
                'rombel' => $satu->kelas->pluck('nama')->values(),
                'siswa' => $siswa,
                'dikumpulkan' => $siswa - $belumIkut,
                'belum_ikut' => $belumIkut,
                'belum_dijadwalkan' => $belumDijadwalkan,
                'esai_belum' => $esaiBelum,
                'dirilis' => $satu->dikumpulkan > 0 && $satu->dirilis >= $satu->dikumpulkan,
                'keadaan' => $keadaan,
                'keadaan_teks' => match ($keadaan) {
                    'belum_ujian' => 'Belum ujian',
                    'berjalan' => 'Ujian belum selesai',
                    'esai' => $esaiBelum.' esai belum dikoreksi',
                    'belum_semua' => $belumIkut.' belum ujian',
                    'lengkap' => 'Lengkap',
                },
            ];
        });

        // Paket tanpa jenjang jadi Lainnya, dengan kunci kosong dari pluck.
        $jenjang = $ringkas->pluck('jenjang', 'tingkat')->map(function (string $nama, $tingkat) use ($kelas) {
            $tingkat = $tingkat === '' ? null : (int) $tingkat;
            $milik = $kelas->where('tingkat', $tingkat)->filter(fn (Kelas $satu) => $satu->siswa->isNotEmpty());

            return [
                'tingkat' => $tingkat,
                'nama' => $nama,
                'kelas' => $milik->count(),
                'siswa' => $milik->sum(fn (Kelas $satu) => $satu->siswa->count()),
            ];
        })->values();

        $leger = $denganLeger ? self::leger($paket, $peserta, $ikutMapel, $kelas, $sasaran) : collect();

        return [
            'paket' => $ringkas,
            'jenjang' => $jenjang,
            'kelas' => $leger,
        ];
    }

    // Satu blok per kelas berisi seluruh anggotanya urut absen, dan kolom
    // mapel yang diikuti atau ditagihkan ke paling sedikit satu siswanya.
    private static function leger(Collection $paket, Collection $peserta, array $ikutMapel, Collection $kelas, Collection $sasaran): Collection
    {
        $mapel = $paket->pluck('mapel')->unique('id');

        // Semua mapel agama jadi satu kolom, karena tiap siswa hanya punya
        // satu. Tanpa ini kelas campur agama punya kolom yang separuhnya strip.
        $kunci = fn (Mapel $satu) => $satu->agama !== null ? self::AGAMA : 'm'.$satu->id;

        // Pendidikan Agama dulu seperti rapor, lalu mapel umum, lalu mapel
        // jurusan, masing masing urut nama seperti menu Mata pelajaran.
        // Kolomnya bernama Pendidikan Agama kalau berisi lebih dari satu
        // mapel agama, selain itu nama mapelnya sendiri.
        $satuAgama = $mapel->whereNotNull('agama')->count() === 1;
        $judul = $mapel
            ->sort(fn (Mapel $a, Mapel $b) => self::kelompok($a) <=> self::kelompok($b) ?: strnatcasecmp($a->nama, $b->nama))
            ->mapWithKeys(fn (Mapel $satu) => [$kunci($satu) => $satu->agama !== null && ! $satuAgama ? 'Pendidikan Agama' : $satu->nama]);

        $pilihan = [];

        foreach ($ikutMapel as $mapelId => $milik) {
            $k = $kunci($mapel->firstWhere('id', $mapelId));

            foreach ($milik as $siswaId => $satu) {
                $pilihan[$siswaId][$k] = self::lebihJauh($pilihan[$siswaId][$k] ?? null, $satu);
            }
        }

        $ditagih = [];

        foreach ($paket as $satu) {
            foreach ($sasaran[$satu->id] as $siswa) {
                $ditagih[$siswa->id][$kunci($satu->mapel)] = true;
            }
        }

        $blok = $kelas
            ->sort(fn (Kelas $a, Kelas $b) => $a->tingkat <=> $b->tingkat ?: UrutKelas::banding($a->nama, $b->nama))
            ->map(fn (Kelas $satu) => self::blok($satu->nama, $satu->tingkat, $satu->waliKelas?->nama, AbsenKelas::urutkan($satu->siswa), $judul, $pilihan, $ditagih));

        // Siswa peserta yang tidak punya kelas di tahun ini tetap ditulis, di
        // jenjang paket yang ia ikuti.
        $berkelas = $kelas->flatMap(fn (Kelas $satu) => $satu->siswa->pluck('id'))->flip();
        $tanpaKelas = $peserta->reject(fn (PesertaUjian $satu) => $berkelas->has($satu->siswa_id))->unique('siswa_id');

        foreach ($tanpaKelas->groupBy(fn (PesertaUjian $satu) => $paket->firstWhere('id', $satu->paket_id)->tingkat) as $tingkat => $milik) {
            $siswa = $milik->pluck('siswa')->sort(fn ($a, $b) => strnatcasecmp($a->nama, $b->nama))->values();
            $blok->push(self::blok('Tanpa kelas', $tingkat === '' ? null : (int) $tingkat, null, $siswa, $judul, $pilihan, $ditagih, false));
        }

        return $blok->filter(fn (array $satu) => $satu['kolom'] !== [])->values();
    }

    private static function blok(string $nama, ?int $tingkat, ?string $wali, Collection $siswa, Collection $judul, array $pilihan, array $ditagih, bool $berabsen = true): array
    {
        $kolom = $judul
            ->filter(fn (string $teks, string $k) => $siswa->contains(fn ($satu) => isset($pilihan[$satu->id][$k]) || isset($ditagih[$satu->id][$k])))
            ->map(fn (string $teks, string $k) => ['kunci' => $k, 'judul' => $teks])
            ->values()
            ->all();

        return [
            'nama' => $nama,
            'tingkat' => $tingkat,
            'wali' => $wali,
            'kolom' => $kolom,
            'siswa' => $siswa->values()->map(fn ($satu, int $urut) => [
                'absen' => $berabsen ? $urut + 1 : null,
                'nisn' => $satu->nomor_induk,
                'nama' => $satu->nama,
                'sel' => collect($kolom)->mapWithKeys(fn (array $k) => [
                    $k['kunci'] => self::sel($pilihan[$satu->id][$k['kunci']] ?? null, isset($ditagih[$satu->id][$k['kunci']])),
                ])->all(),
                'catatan' => collect($kolom)
                    ->map(function (array $k) use ($pilihan, $satu) {
                        $ikut = $pilihan[$satu->id][$k['kunci']] ?? null;
                        $catatan = $ikut?->status === 'dikumpulkan' ? self::catatan($ikut) : '';

                        return $catatan === '' ? null : $k['judul'].': '.$catatan;
                    })
                    ->filter()
                    ->implode('; '),
            ])->all(),
        ];
    }

    // Isi satu sel leger: angka nilai, atau tulisan yang menjelaskan kenapa
    // tidak ada angkanya.
    private static function sel(?PesertaUjian $ikut, bool $ditagih): array
    {
        if ($ikut === null) {
            return ['nilai' => null, 'teks' => $ditagih ? 'Belum jadwal' : '—'];
        }

        return match ($ikut->status) {
            'dikumpulkan' => $ikut->nilai === null
                ? ['nilai' => null, 'teks' => 'Menunggu']
                : ['nilai' => (float) $ikut->nilai, 'teks' => null],
            'mengerjakan' => ['nilai' => null, 'teks' => 'Mengerjakan'],
            default => ['nilai' => null, 'teks' => $ikut->sesi->status === 'ditutup' || $ikut->sesi->jadwal_selesai->isPast()
                ? 'Tidak ikut'
                : 'Belum ujian'],
        };
    }

    private static function catatan(PesertaUjian $satu): string
    {
        return RekapNilaiExcel::catatan([
            'dari_rumah' => $satu->dari_rumah,
            'jumlah_keluar' => $satu->jumlah_keluar,
            'pernah_dibuka_kembali' => $satu->jumlah_buka_kembali > 0,
        ]);
    }

    // Kepesertaan yang paling jauh dari dua: dikumpulkan terakhir, lalu
    // mengerjakan, lalu belum masuk terakhir. Dipakai juga rekap nilai guru
    // supaya siswa susulan hanya ditulis sekali.
    public static function lebihJauh(?PesertaUjian $a, PesertaUjian $b): PesertaUjian
    {
        if ($a === null) {
            return $b;
        }

        $urutan = ['dikumpulkan' => 0, 'mengerjakan' => 1, 'belum_masuk' => 2];

        return ($urutan[$a->status] <=> $urutan[$b->status]
            ?: $b->dikumpulkan_pada <=> $a->dikumpulkan_pada
            ?: $b->id <=> $a->id) <= 0 ? $a : $b;
    }

    private static function kelompok(Mapel $mapel): int
    {
        return match (true) {
            $mapel->agama !== null => 0,
            $mapel->jurusan === null => 1,
            default => 2,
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
}
