<?php

namespace App\Support;

use App\Models\BukuNilai;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

// Halaman utama guru menjawab sekarang harus apa, karena guru memakai
// aplikasi ini beberapa kali setahun dan pasti lupa caranya setiap kali.
// Sejak 19 November 2026 di atasnya ada kartu paket milik guru, tiap kartu
// satu tautan ke paketnya, jadi tetap bisa ditindaklanjuti dari kartunya.
class PekerjaanGuru
{
    public const KARTU_PAKET = 6;

    public static function untuk(Pengguna $guru): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return [];
        }

        $jenisRapor = self::jenisRapor($tahun);

        return [
            ...self::paketDikembalikan($guru, $tahun),
            ...self::hasilUjian($guru, $tahun),
            ...self::belumAdaPaket($guru, $tahun),
            ...self::setoranSoal($guru, $tahun),
            ...($jenisRapor ? self::bukuNilai($guru, $tahun, $jenisRapor) : []),
            ...($jenisRapor ? self::rapor($guru, $tahun, $jenisRapor) : []),
        ];
    }

    // Paket yang masih berjalan, draf paling dulu karena di sanalah guru
    // masih bekerja. Paket selesai tetap ada di menu Paket ujian.
    public static function paketSaya(Pengguna $guru): array
    {
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if ($tahun === null) {
            return ['daftar' => [], 'jumlah' => 0];
        }

        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->where('status', '!=', 'selesai')
            ->withCount('soal')
            ->orderByRaw("case status when 'draf' then 0 when 'diajukan' then 1 else 2 end")
            ->orderByDesc('id')
            ->get();
        $periode = PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->get()->keyBy('jenis_ujian');

        return [
            'jumlah' => $paket->count(),
            'daftar' => $paket->take(self::KARTU_PAKET)->map(fn (PaketUjian $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'status' => $satu->status,
                'dikembalikan' => $satu->status === 'draf' && $satu->catatan_panitia !== null,
                'jumlah_soal' => $satu->soal_count,
                'target' => $satu->jumlah_soal_ditulis,
                // Ulangan harian yang sudah dijadwalkan disegel sampai jam
                // ulangan, jadi rumahnya halaman Jadwal, sama dengan daftar
                // Paket ujian.
                'alamat' => '/guru/paket/'.$satu->id.($satu->jenis_ujian === PaketUjian::ULANGAN && $satu->status !== 'draf' ? '/jadwal' : ''),
                ...self::tenggat($satu->status === 'draf' ? $periode->get($satu->jenis_ujian)?->tenggat : null),
            ])->values()->all(),
        ];
    }

    // Satu tagihan per jenis ujian yang targetnya sudah ditetapkan operator
    // tetapi belum punya satu paket pun dari guru ini. Satu paket sudah cukup,
    // karena aplikasi tidak tahu guru mengajar mapel apa saja. Tanpa target
    // guru belum bisa membuat paket, jadi tidak ditagih.
    private static function belumAdaPaket(Pengguna $guru, TahunAjaran $tahun): array
    {
        $sudahAda = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->distinct()
            ->pluck('jenis_ujian');
        $sebutan = TampilanSekolah::sebutan($guru->sekolah);

        return PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('jumlah_soal_ditulis')
            ->whereNotIn('jenis_ujian', $sudahAda)
            ->orderBy('tenggat')
            ->get()
            ->map(fn (PeriodeSetoran $periode) => [
                'jenis' => 'paket_baru',
                'judul' => 'Buat paket '.($sebutan[$periode->jenis_ujian] ?? $periode->jenis_ujian),
                'diminta' => $periode->jumlah_soal_ditulis,
                ...self::tenggat($periode->tenggat),
                'alamat' => '/guru/paket/baru?jenis='.$periode->jenis_ujian,
                'tombol' => 'Buat paket',
            ])
            ->all();
    }

    private static function tenggat($tenggat): array
    {
        return [
            'sisa_hari' => $tenggat ? (int) now()->startOfDay()->diffInDays($tenggat, false) : null,
            'tenggat' => $tenggat?->translatedFormat('j F Y'),
        ];
    }

    // Paling atas karena guru tidak bisa melanjutkan apapun sebelum ini
    // diperbaiki.
    private static function paketDikembalikan(Pengguna $guru, TahunAjaran $tahun): array
    {
        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->where('status', 'draf')
            ->whereNotNull('catatan_panitia')
            ->get()
            ->map(fn (PaketUjian $paket) => [
                'jenis' => 'dikembalikan',
                'judul' => 'Paket '.$paket->nama.' dikembalikan operator',
                'catatan' => $paket->catatan_panitia,
                'alamat' => '/guru/paket/'.$paket->id,
                'tombol' => 'Perbaiki paket',
            ])
            ->all();
    }

    // Esai yang menunggu koreksi, lalu nilai yang siap dirilis. Keduanya hanya
    // sesudah ujiannya selesai, karena layar koreksi masih menolak sebelum itu.
    //
    // Esai yang belum dinilai dihitung dari pasangan siswa dan soal esai
    // dikurangi jawaban yang sudah berskor, bukan dari baris tanpa skor. Baris
    // esai yang dikosongkan siswa baru dibuat saat daftar Hasil dibuka, jadi
    // dulu beranda tidak menghitungnya dan bisa menyebut nilai siap dirilis.
    private static function hasilUjian(Pengguna $guru, TahunAjaran $tahun): array
    {
        $koreksi = [];
        $rilis = [];

        $paket = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('dibuat_oleh', $guru->id)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->whereNull('jawaban_dibuang_pada')
            ->withCount([
                'peserta as dikumpulkan' => fn ($isi) => $isi->where('status', 'dikumpulkan'),
                'peserta as belum_dirilis' => fn ($isi) => $isi->where('status', 'dikumpulkan')->where('dirilis', false),
                'soal as jumlah_esai' => fn ($isi) => $isi->where('jenis', 'esai'),
            ])
            ->get();

        foreach ($paket as $satu) {
            if ($satu->dikumpulkan === 0 || KoreksiEsai::alasanBelumBisa($satu) !== null) {
                continue;
            }

            $belum = $satu->jumlah_esai === 0 ? 0 : $satu->dikumpulkan * $satu->jumlah_esai
                - Jawaban::whereIn('soal_id', $satu->soal()->where('jenis', 'esai')->select('soal.id'))
                    ->whereIn('peserta_id', $satu->peserta()->where('status', 'dikumpulkan')->select('id'))
                    ->whereNotNull('skor')
                    ->count();

            if ($belum > 0) {
                $koreksi[] = [
                    'jenis' => 'koreksi',
                    'judul' => $belum.' jawaban esai menunggu koreksi',
                    'paket' => $satu->nama,
                    'jumlah' => $belum,
                    'alamat' => '/guru/hasil/'.$satu->id.'/koreksi',
                    'tombol' => 'Mulai koreksi',
                ];
            } elseif ($satu->belum_dirilis > 0) {
                $rilis[] = [
                    'jenis' => 'rilis',
                    'judul' => 'Nilai '.$satu->nama.' siap dirilis',
                    'jumlah' => $satu->belum_dirilis,
                    'alamat' => '/guru/hasil',
                    'tombol' => 'Buka hasil',
                ];
            }
        }

        return [...$koreksi, ...$rilis];
    }

    // Satu tagihan per paket draf yang soalnya belum mencapai target dari
    // operator. Tenggatnya dari periode setoran jenis ujian paket itu, kalau
    // sudah ditetapkan. Dulu baris pertama saja, jadi paket UAS bisa
    // bertenggat UTS.
    private static function setoranSoal(Pengguna $guru, TahunAjaran $tahun): array
    {
        $periode = PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->get()->keyBy('jenis_ujian');

        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->where('status', 'draf')
            ->whereNotNull('jumlah_soal_ditulis')
            ->where('dibuat_oleh', $guru->id)
            ->with('mapel:id,nama')
            ->withCount('soal')
            ->get()
            ->filter(fn (PaketUjian $paket) => $paket->soal_count < $paket->jumlah_soal_ditulis)
            ->map(function (PaketUjian $paket) use ($periode) {
                $tenggat = $periode->get($paket->jenis_ujian)?->tenggat;

                return [
                    'jenis' => 'setoran',
                    'judul' => 'Soal '.$paket->nama.' belum lengkap',
                    'mapel' => $paket->mapel->nama,
                    'terkumpul' => $paket->soal_count,
                    'diminta' => $paket->jumlah_soal_ditulis,
                    ...self::tenggat($tenggat),
                    'alamat' => '/guru/paket/'.$paket->id,
                    'tombol' => 'Tulis soal',
                ];
            })
            ->values()
            ->all();
    }

    // Tagihan buku nilai dan rapor baru muncul sesudah operator mengisi
    // tanggal rapor, pilihan pemilik produk 19 November 2026, supaya guru
    // tidak dikejar sepanjang semester. Rapor tengah dulu, akhir sesudah
    // tanggal tengahnya lewat.
    private static function jenisRapor(TahunAjaran $tahun): ?string
    {
        $tengah = $tahun->tanggal_rapor_tengah;
        $akhir = $tahun->tanggal_rapor_akhir;

        if ($akhir && ($tengah === null || $tengah->lt(today()))) {
            return 'akhir';
        }

        return $tengah ? 'tengah' : null;
    }

    private static function tanggalRapor(TahunAjaran $tahun, string $jenis)
    {
        return $jenis === 'tengah' ? $tahun->tanggal_rapor_tengah : $tahun->tanggal_rapor_akhir;
    }

    // Buku yang sudah dikirim akhir sudah terkunci, jadi tidak ditagih rapor
    // tengah lagi.
    private static function bukuNilai(Pengguna $guru, TahunAjaran $tahun, string $jenis): array
    {
        $kata = $jenis === 'tengah' ? 'tengah semester' : 'akhir semester';

        return BukuNilai::where('guru_id', $guru->id)
            ->whereHas('kelas', fn ($kelas) => $kelas->where('tahun_ajaran_id', $tahun->id))
            ->whereNull('dikirim_akhir_pada')
            ->when($jenis === 'tengah', fn ($isi) => $isi->whereNull('dikirim_tengah_pada'))
            ->with(['mapel:id,nama', 'kelas:id,nama,tingkat'])
            ->get()
            ->sortBy([['kelas.tingkat', 'asc'], ['kelas.nama', 'asc'], ['mapel.nama', 'asc']])
            ->map(fn (BukuNilai $buku) => [
                'jenis' => 'buku_nilai',
                'judul' => 'Kirim buku nilai '.$buku->mapel->nama.' '.$buku->kelas->nama,
                'rapor' => $kata,
                ...self::tenggat(self::tanggalRapor($tahun, $jenis)),
                'alamat' => '/guru/nilai/'.$buku->id,
                'tombol' => 'Buka buku nilai',
            ])
            ->values()
            ->all();
    }

    // Kelas yang walinya guru ini. Mapel belum terkirim dibaca lewat
    // KemajuanRapor, sama dengan layar rapor wali kelas, dan siswa belum diisi
    // memakai aturan "Belum diisi" di RaporKelas.vue: tanpa isian rapor jenis
    // itu dan tanpa ekskul.
    private static function rapor(Pengguna $guru, TahunAjaran $tahun, string $jenis): array
    {
        $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)
            ->where('wali_kelas_id', $guru->id)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        if ($kelas->isEmpty()) {
            return [];
        }

        $kemajuan = KemajuanRapor::untuk($kelas);
        $belumDiisi = DB::table('anggota_kelas as a')
            ->whereIn('a.kelas_id', $kelas->pluck('id'))
            ->whereNotExists(fn ($isi) => $isi->from('rapor_siswa as r')
                ->whereColumn('r.kelas_id', 'a.kelas_id')
                ->whereColumn('r.siswa_id', 'a.siswa_id')
                ->where('r.jenis', $jenis))
            ->whereNotExists(fn ($isi) => $isi->from('ekskul_siswa as e')
                ->whereColumn('e.kelas_id', 'a.kelas_id')
                ->whereColumn('e.siswa_id', 'a.siswa_id'))
            ->groupBy('a.kelas_id')
            ->selectRaw('a.kelas_id, count(*) as jumlah')
            ->pluck('jumlah', 'kelas_id');

        return $kelas->map(function (Kelas $satu) use ($kemajuan, $belumDiisi, $jenis, $tahun) {
            $milik = $kemajuan[$satu->id];
            $mapel = collect($milik['buku'])->where($jenis, false)->count() + count($milik['belum_dipegang']);
            $siswa = (int) ($belumDiisi[$satu->id] ?? 0);

            return $mapel === 0 && $siswa === 0 ? null : [
                'jenis' => 'rapor',
                'judul' => 'Rapor '.($jenis === 'tengah' ? 'tengah semester ' : 'akhir semester ').$satu->nama,
                'mapel_belum' => $mapel,
                'siswa_belum' => $siswa,
                ...self::tenggat(self::tanggalRapor($tahun, $jenis)),
                'alamat' => '/guru/rapor/'.$satu->id,
                'tombol' => 'Buka rapor',
            ];
        })->filter()->values()->all();
    }
}
