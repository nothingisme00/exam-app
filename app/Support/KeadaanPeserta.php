<?php

namespace App\Support;

use App\Http\Middleware\PesertaUjianAktif;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Baris peserta seperti yang dilihat pengawas. Dipakai papan pantau satu
// ruang dan halaman cari peserta lintas ruang, supaya siswa yang sama selalu
// disebut dengan keadaan yang sama di kedua layar.
class KeadaanPeserta
{
    private const DIAM_DIANGGAP_TERPUTUS_MENIT = 2;

    public const JEDA_LAPOR_TIDAK_HADIR_MENIT = 15;

    // Yang bermasalah naik ke atas sendiri, supaya pengawas tidak perlu
    // menyisir daftar tiga puluh nama untuk menemukan satu yang nyangkut.
    public const URUTAN = ['terputus' => 0, 'belum_masuk' => 1, 'mengerjakan' => 2, 'selesai' => 3];

    // NISN hanya untuk kotak cari Semua siswa hari ini milik operator. Papan
    // pantau tidak membawanya, karena HP pengawas bisa milik orang luar
    // sekolah. Audit 9 Oktober 2026.
    //
    // Absen hanya untuk papan pantau satu ruang, yang menulis nomor sama
    // dengan daftar hadir kertas, supaya layar lain tidak bertambah query.
    public static function daftar(Builder|Relation $query, bool $denganNisn = false, bool $denganAbsen = false): Collection
    {
        $batas = now()->subMinutes(self::DIAM_DIANGGAP_TERPUTUS_MENIT);

        $peserta = $query
            ->with([
                'siswa:id,nama,identitas,nomor_induk',
                'siswa.kelas:id,nama,tahun_ajaran_id',
                'paket' => fn ($isi) => $isi->select('id', 'nama', 'mapel_id', 'durasi_menit')->withCount('soal'),
                'paket.mapel:id,nama',
                'sesi:id,tahun_ajaran_id,ruangan,status,jadwal_mulai,jadwal_selesai',
                'dikumpulkanOleh:id,nama',
            ])
            ->withCount('jawaban')
            ->get();

        // Kelas dibaca di tahun ajaran sesi, sama dengan lembar cetaknya.
        $kelas = fn (PesertaUjian $satu) => $satu->siswa->kelas->firstWhere('tahun_ajaran_id', $satu->sesi->tahun_ajaran_id);
        $absen = $denganAbsen ? AbsenKelas::nomor($peserta->map(fn (PesertaUjian $satu) => $kelas($satu)?->id)) : [];

        // Siswa yang punya beberapa ujian di satu jadwal susulan hanya tampil
        // sekali, di ujian yang sedang gilirannya, dengan tulisan ujian
        // sesudahnya. Ujian yang masih antre disembunyikan, supaya daftar
        // hadir, angka, dan pita tidak hadir tidak menghitungnya. Lihat
        // UjianBeruntun, keputusan pemilik produk 7 Desember 2026.
        $sejadwal = $peserta->sortBy('id')->groupBy(fn (PesertaUjian $satu) => $satu->sesi_id.'|'.$satu->siswa_id);
        $saudara = fn (PesertaUjian $satu) => $sejadwal[$satu->sesi_id.'|'.$satu->siswa_id];

        // Dengan soal pengacak tiap siswa menerima sebagian soal paket saja,
        // jadi pembandingnya soal miliknya sendiri.
        $jumlahSoal = fn (PesertaUjian $satu) => $satu->soal_terpilih === null
            ? $satu->paket->soal_count
            : count($satu->soal_terpilih);

        return $peserta
            ->reject(fn (PesertaUjian $satu) => UjianBeruntun::baca(
                $saudara($satu)->filter(fn (PesertaUjian $lain) => $lain->id < $satu->id)
            )['antre'])
            ->map(fn (PesertaUjian $satu) => [
                'id' => $satu->id,
                'sesi_id' => $satu->sesi_id,
                'ruangan' => $satu->sesi->ruangan,
                'nama' => $satu->siswa->nama,
                'identitas' => $satu->siswa->identitas,
                ...($denganNisn ? ['nomor_induk' => $satu->siswa->nomor_induk] : []),
                ...($denganAbsen ? ['absen' => $absen[$kelas($satu)?->id][$satu->siswa_id] ?? null] : []),
                'paket' => $satu->paket->nama,
                // Daftar hadir ruang gabungan dikelompokkan per mapel, sama
                // dengan lembar cetaknya. Sejak 18 November 2026.
                'mapel' => $satu->paket->mapel->nama,
                'kelas' => $kelas($satu)?->nama ?? '',
                'keadaan' => $keadaan = self::keadaan($satu, $batas),
                // Berapa lama HP siswa yang terputus tidak berkabar, supaya
                // pengawas bisa membedakan kedipan jaringan dari HP yang mati.
                'diam_menit' => $keadaan === 'terputus'
                    ? (int) floor(self::kabarTerakhir($satu)->diffInMinutes(now()))
                    : null,
                'hadir' => $satu->hadir,
                'tidak_hadir' => self::tidakHadir($satu),
                // Sesudah jam selesai ruang, siswa yang belum mulai tidak bisa
                // mulai lagi dan ikut jadwal susulan. Tandai hadir dan Izinkan
                // dari rumah tidak ditawarkan untuknya. 21 November 2026.
                'masih_bisa_mulai' => $bisaMulai = PesertaUjianAktif::masihBisaMulai($satu->sesi),
                // Pita kuning siswa tidak hadir di layar Pengawasan operator
                // baru menghitungnya 15 menit sesudah jam mulai, keputusan
                // pemilik produk 22 November 2026, supaya siswa yang hanya
                // terlambat sebentar tidak ikut tersebut. Lencana Tidak hadir
                // dan Izinkan dari rumah tetap langsung ada.
                'perlu_keputusan' => self::tidakHadir($satu)
                    && $satu->sesi->status !== 'ditutup'
                    && $bisaMulai
                    && now()->gte($satu->sesi->jadwal_mulai->copy()->addMinutes(self::JEDA_LAPOR_TIDAK_HADIR_MENIT)),
                'sesi_dibuka' => $satu->sesi->status !== 'terjadwal',
                'sesi_ditutup' => $satu->sesi->status === 'ditutup',
                'terjawab' => $satu->jawaban_count,
                'jumlah_soal' => $jumlahSoal($satu),
                'sisa_detik' => $satu->waktu_selesai
                    ? max(0, (int) now()->diffInSeconds($satu->waktu_selesai, false))
                    : null,
                'pernah_dibuka_kembali' => $satu->jumlah_buka_kembali > 0,
                'pengawas_boleh_buka_kembali' => WewenangPengawas::pengawasBolehBukaKembali($satu),
                // Tidak dibuka kembali selagi ujian lain siswa itu di jadwal
                // yang sama sedang dikerjakan, supaya dua ujian tidak berjalan
                // bersamaan di HP yang hanya memegang satu ujian.
                'menit_buka_kembali' => $saudara($satu)->contains(fn (PesertaUjian $lain) => $lain->id !== $satu->id && $lain->status === 'mengerjakan')
                    ? null
                    : self::menitBukaKembali($satu),
                // Semua ujian siswa itu di jadwal susulan yang sama, urut
                // dikerjakan, supaya pengawas tahu ia sedang ujian ke berapa.
                // Null untuk siswa satu ujian. 8 Desember 2026.
                'urutan' => $saudara($satu)->count() > 1
                    ? $saudara($satu)->map(fn (PesertaUjian $lain) => [
                        'mapel' => $lain->paket->mapel->nama,
                        'selesai' => $lain->status === 'dikumpulkan',
                        'ini' => $lain->id === $satu->id,
                        'terjawab' => $lain->jawaban_count,
                        'jumlah_soal' => $jumlahSoal($lain),
                        'keluar' => $lain->jumlah_keluar,
                    ])->values()->all()
                    : null,
                'dikumpulkan_oleh' => $satu->dikumpulkanOleh?->nama,
                'dari_rumah' => $satu->dari_rumah,
                'jumlah_keluar' => $satu->jumlah_keluar,
                // Keluar halaman dan menunggu Izinkan lanjut. Sejak 12
                // November 2026 keluar halaman mengunci, atas keputusan sadar
                // pemilik produk walaupun layar yang mati sendiri ikut.
                'terkunci' => $satu->terkunci && $satu->status === 'mengerjakan',
                ...self::waktuTerlambat($satu),
            ])
            // Pembanding sortBy dipanggil dengan dua baris sekaligus. Dulu
            // hanya membaca baris pertama, jadi yang terputus tidak naik.
            // Nama tanpa membedakan huruf besar, sama dengan daftar hadir.
            // Siswa yang terkunci keluar halaman paling atas, keputusan pemilik
            // produk 22 November 2026, supaya pengawas yang mendengar alarm
            // langsung melihat namanya tanpa menggulir. Papan pantau satu ruang
            // lalu mengikuti buku absen, supaya nomornya naik berurutan.
            ->sortBy([
                fn ($a, $b) => $b['terkunci'] <=> $a['terkunci'],
                fn ($a, $b) => self::URUTAN[$a['keadaan']] <=> self::URUTAN[$b['keadaan']],
                fn ($a, $b) => $denganAbsen ? strnatcasecmp($a['kelas'], $b['kelas']) : 0,
                fn ($a, $b) => $denganAbsen ? ($a['absen'] ?? PHP_INT_MAX) <=> ($b['absen'] ?? PHP_INT_MAX) : 0,
                fn ($a, $b) => strnatcasecmp($a['nama'], $b['nama']),
            ])
            ->values();
    }

    // Papan pantau bertanya tiap 5 detik lewat penanda ini, dan baru mengambil
    // daftar lengkap kalau penandanya berubah. Satu query agregat, supaya HP
    // pengawas di jaringan sekolah tidak mengunduh tiga puluh baris siswa tiap
    // 5 detik.
    //
    // Jumlah jawaban ikut sejak 18 November 2026, sama dengan hitungan
    // terjawab di daftar, supaya angka terjawab di papan berubah dalam
    // beberapa detik, bukan menunggu penyegaran penuh tiap 30 detik. Keadaan
    // terputus tetap tidak ikut, karena berubah oleh waktu, bukan oleh data.
    public static function penanda(SesiUjian $sesi): string
    {
        return implode('-', [$sesi->status, $sesi->token, ...self::angkaPeserta($sesi->peserta()->toBase(), true)]);
    }

    // Penanda semua ruang sekolah itu hari ini, untuk beranda Pengawasan dan
    // Semua siswa hari ini milik operator, yang bertanya tiap 5 detik sejak 2
    // Desember 2026. Sidik sesinya menangkap ruang baru, ruang dihapus, ganti
    // jam, buka, tutup, dan pengawas yang masuk lewat link. Beranda tanpa
    // jumlah jawaban, karena tabelnya tidak menulis terjawab dan tanpa itu
    // berandanya memuat ulang tiap ada jawaban masuk.
    public static function penandaHariIni(int $sekolahId, bool $denganJawaban): string
    {
        $sesi = SesiUjian::query()
            ->whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $sekolahId))
            ->whereDate('jadwal_mulai', today());

        $sidik = (clone $sesi)->toBase()->selectRaw(
            "count(*) as semua, md5(coalesce(string_agg(concat_ws(':', id, status, token, pengawas_id, ruangan,
                jadwal_mulai, jadwal_selesai), ',' order by id), '')) as sidik",
        )->first();

        $angka = self::angkaPeserta(
            PesertaUjian::query()->toBase()->whereIn('sesi_id', (clone $sesi)->select('id')),
            $denganJawaban,
        );

        // Pesan operator ke pengawas dan yang sudah dibaca, supaya tanda dibaca
        // di beranda ikut berganti dalam satu putaran. 3 Desember 2026.
        $pesan = DB::table('pesan_pengawas')->whereIn('sesi_id', (clone $sesi)->select('id'))
            ->selectRaw('count(*) as semua, count(dibaca_pada) as dibaca')->first();

        return implode('-', [...array_values((array) $sidik), ...$angka, ...array_values((array) $pesan)]);
    }

    // Agregat peserta yang dibaca kedua penanda, supaya kolomnya ditulis
    // sekali. Buka kembali ikut sejak 2 Desember 2026, karena siswa yang masih
    // mengerjakan lalu diberi waktu lagi tidak mengubah kolom lain.
    private static function angkaPeserta(QueryBuilder $peserta, bool $denganJawaban): array
    {
        $angka = (clone $peserta)->selectRaw(
            "count(*) as semua, coalesce(sum(jumlah_keluar), 0) as keluar,
            coalesce(sum(jumlah_buka_kembali), 0) as buka_kembali,
            count(*) filter (where terkunci) as terkunci,
            count(*) filter (where status = 'mengerjakan') as mengerjakan,
            count(*) filter (where status = 'dikumpulkan') as dikumpulkan,
            count(*) filter (where hadir) as hadir,
            count(*) filter (where dari_rumah) as dari_rumah",
        )->when($denganJawaban, fn ($isi) => $isi->selectSub(
            DB::table('jawaban')->selectRaw('count(*)')->whereIn('peserta_id', (clone $peserta)->select('id')),
            'jawaban',
        ))->first();

        return array_values((array) $angka);
    }

    // Tidak dicentang pengawas saat ruangnya dibuka, atau ditambahkan operator
    // sesudahnya. Sebelum ruang dibuka daftar hadirnya belum diisi, jadi belum
    // ada yang bisa disebut tidak hadir. Ini juga laporan pengawas untuk
    // operator, yang lalu memutuskan boleh tidaknya mengerjakan dari rumah.
    public static function tidakHadir(PesertaUjian $peserta): bool
    {
        return $peserta->sesi->status !== 'terjadwal'
            && $peserta->status === 'belum_masuk'
            && ! $peserta->hadir;
    }

    // Siswa yang datang terlambat ditandai hadir lewat dua tombol menit,
    // misalnya 60 menit sampai jam sesi atau 90 menit penuh, keputusan
    // pemilik produk 4 Oktober 2026. Dua tombol itu hanya muncul kalau waktu
    // penuhnya memang melewati jam selesai sesi.
    private static function waktuTerlambat(PesertaUjian $peserta): array
    {
        $selesaiSesi = $peserta->sesi->jadwal_selesai;
        $durasi = $peserta->paket->durasi_menit;
        $menitSesi = max(0, (int) floor(now()->diffInMinutes($selesaiSesi, false)));

        return [
            'sampai_jam_sesi' => $peserta->sampai_jam_sesi,
            'waktu_bisa_dipotong' => self::tidakHadir($peserta) && $durasi !== null && $menitSesi >= 1
                && now()->addMinutes($durasi)->gt($selesaiSesi),
            'menit_sampai_jam_sesi' => $menitSesi,
            'durasi_menit' => $durasi,
            'jam_selesai_sesi' => $selesaiSesi->format('H:i'),
        ];
    }

    // Buka kembali memberi lagi sisa waktu siswa saat HP-nya terakhir
    // mengirim, dihitung dari jam tombol ditekan, keputusan pemilik produk 9
    // Oktober 2026. Siswa yang HP-nya masih mengirim cukup diizinkan masuk
    // ulang, jadi hanya yang selesai dan yang terputus. Paling sedikit satu
    // menit, karena kiriman terakhir bisa jatuh di kelonggaran sesudah waktu
    // habis.
    public static function menitBukaKembali(PesertaUjian $peserta): ?int
    {
        $keadaan = self::keadaan($peserta, now()->subMinutes(self::DIAM_DIANGGAP_TERPUTUS_MENIT));

        if (! in_array($keadaan, ['selesai', 'terputus'], true)) {
            return null;
        }

        $sisa = self::kabarTerakhir($peserta)->diffInSeconds($peserta->waktu_selesai, false);

        return max(1, (int) ceil($sisa / 60));
    }

    private static function keadaan(PesertaUjian $peserta, Carbon $batas): string
    {
        if ($peserta->status === 'dikumpulkan') {
            return 'selesai';
        }

        if ($peserta->status === 'belum_masuk') {
            return 'belum_masuk';
        }

        $kabarTerakhir = self::kabarTerakhir($peserta);

        return $kabarTerakhir !== null && $kabarTerakhir->lt($batas) ? 'terputus' : 'mengerjakan';
    }

    // HP yang berkabar lagi sesudah diam selama batas Terputus di papan pantau,
    // dibaca sebelum terakhir_sinkron diperbarui. Satu aturan dengan keadaan
    // terputus, supaya Laporan gladi dan papan pantau sependapat. Sejak 28
    // November 2026.
    public static function sempatTerputus(PesertaUjian $peserta): bool
    {
        return (bool) self::kabarTerakhir($peserta)?->lt(now()->subMinutes(self::DIAM_DIANGGAP_TERPUTUS_MENIT));
    }

    private static function kabarTerakhir(PesertaUjian $peserta): ?Carbon
    {
        return $peserta->terakhir_sinkron ?? $peserta->mulai_pada;
    }
}
