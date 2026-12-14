<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Beranda operator berupa papan paket, keputusan pemilik produk 27 September
// 2026. Isinya hanya urusan soal: apa yang menunggu tindakan, lalu semua
// paket beserta kemajuan soalnya. Data induk cukup muncul sebagai satu pita
// kalau belum lengkap, karena tanpa mapel dan kelas guru tidak bisa membuat
// paket.
//
// Tiap angka di sini harus bisa ditindaklanjuti dari barisnya sendiri. Tidak
// ada kartu statistik yang hanya enak dilihat.
class BerandaOperator
{
    // Sekolah tanpa pengawas tidak membuka ruang sendiri, jadi langkah Hari
    // ujian menyebut pekerjaan yang tersisa untuk operator, 27 November 2026.
    public static function untuk(int $sekolahId, bool $pakaiPengawas = true): array
    {
        $tahun = TahunAjaran::aktif($sekolahId);
        // Satu tenggat per jenis ujian. Pil di judul menyebut yang terdekat dan
        // belum lewat, atau yang terakhir lewat kalau semuanya sudah lewat.
        $semuaPeriode = $tahun ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->orderBy('tenggat')->get() : collect();
        $sisaHari = $semuaPeriode->mapWithKeys(fn (PeriodeSetoran $satu) => [
            $satu->jenis_ujian => (int) now()->startOfDay()->diffInDays($satu->tenggat, false),
        ]);
        $periode = $semuaPeriode->first(fn (PeriodeSetoran $satu) => $sisaHari[$satu->jenis_ujian] >= 0)
            ?? $semuaPeriode->last();

        $paket = $tahun ? self::paket($tahun) : collect();
        $bertarget = $paket->whereNotNull('target');

        $kurang = self::kurangDataInduk($sekolahId, $tahun);
        $tanpaAgama = self::siswaTanpaAgama($sekolahId, $tahun);
        $kalimat = array_filter([
            $kurang === [] ? null : 'Belum ada '.self::rangkai(array_keys($kurang)).'.',
            $tanpaAgama > 0 ? $tanpaAgama.' siswa belum diisi agamanya.' : null,
        ]);
        $kalimatKurang = $kalimat === [] ? null : implode(' ', $kalimat);
        // Agama paling cepat diisi lewat unggah ulang Excel siswa, karena siswa
        // yang sudah terdaftar dilengkapi agamanya.
        $alamatKurang = $kurang === [] ? ($tanpaAgama > 0 ? '/operator/siswa/impor' : null) : reset($kurang);

        return [
            'kurangDataInduk' => $kalimatKurang,
            'alamatDataInduk' => $alamatKurang,
            'alur' => self::alur($tahun, $paket, $kalimatKurang, $alamatKurang, $semuaPeriode, $pakaiPengawas),
            'periode' => $periode ? [
                'jenis_ujian' => $periode->jenis_ujian,
                'tenggat' => $periode->tenggat->translatedFormat('j M Y'),
                'sisa_hari' => $sisaHari[$periode->jenis_ujian],
            ] : null,
            'ringkasan' => [
                'terkumpul' => $bertarget->sum(fn (array $satu) => min($satu['jumlah_soal'], $satu['target'])),
                'target' => $bertarget->sum('target'),
                'jumlah_paket' => $paket->count(),
                'siswa' => $tahun ? self::siswaBertarget($tahun) : 0,
            ],
            'perluTindakan' => self::perluTindakan($paket, $sisaHari),
            'paket' => $paket->all(),
        ];
    }

    // Alur kerja di paling atas beranda, permintaan pemilik produk 12 November
    // 2026, yang mengembalikan sebagian tahapan berurutan sebelum 27 September.
    // Statusnya dibaca dari paket dan periode yang sudah dimuat, ditambah satu
    // query jadwal. Langkah nilai dan rapor tidak pernah bercentang, karena
    // pekerjaan itu berjalan sampai akhir semester. Kalimatnya pendek seperti
    // rancangan Opsi A 14 Desember 2026, karena tampil di bawah tiap langkah.
    private static function alur(?TahunAjaran $tahun, Collection $paket, ?string $kalimatKurang, ?string $alamatKurang, Collection $periode, bool $pakaiPengawas): array
    {
        $jadwal = $tahun === null ? collect() : SesiUjian::where('tahun_ajaran_id', $tahun->id)
            ->bukanUlangan()
            ->get(['status', 'jadwal_mulai']);

        $diajukan = $paket->where('status', 'diajukan')->count();
        $draf = $paket->where('status', 'draf')->count();
        $terkunci = $paket->whereIn('status', ['terkunci', 'selesai']);
        $tanpaPeserta = $terkunci->where('jumlah_peserta', 0)->count();
        $hariIni = $jadwal->filter(fn (SesiUjian $satu) => $satu->jadwal_mulai->isToday())->count();

        // Tombol Buka langsung ke tindakannya, keputusan pemilik produk 3
        // Desember 2026: ketentuan yang belum diatur, paket menunggu pertama
        // dengan urutan yang sama dengan daftar Paket ujian, dan paket disetujui
        // pertama yang belum dijadwalkan.
        $belumDiatur = $tahun === null ? null : collect(PaketUjian::JENIS_UJIAN)
            ->first(fn (string $jenis) => $periode->where('jenis_ujian', $jenis)->whereNotNull('jumlah_soal_ditulis')->isEmpty());
        $periksa = $paket->firstWhere('status', 'diajukan');
        $jadwalkan = $paket->where('status', 'terkunci')->firstWhere('jumlah_peserta', 0);

        return [
            [
                'judul' => 'Data master',
                'kalimat' => 'Mapel, guru, dan siswa',
                'alamat' => $alamatKurang ?? '/operator/mapel',
                'selesai' => $kalimatKurang === null,
                'keterangan' => $kalimatKurang,
            ],
            [
                'judul' => 'Ketentuan soal',
                'kalimat' => 'Jumlah soal, durasi, tenggat',
                'alamat' => $belumDiatur ? '/operator/setoran?atur='.$belumDiatur : '/operator/setoran',
                'selesai' => $periode->whereNotNull('jumlah_soal_ditulis')->isNotEmpty(),
                'keterangan' => $tahun && $periode->whereNotNull('jumlah_soal_ditulis')->isEmpty() ? 'Belum diatur' : null,
            ],
            [
                'judul' => 'Periksa paket',
                'kalimat' => 'Periksa lalu kunci soal',
                'alamat' => $periksa ? '/operator/paket/'.$periksa['id'] : '/operator/paket',
                'selesai' => $paket->isNotEmpty() && $diajukan + $draf === 0,
                'keterangan' => match (true) {
                    $tahun === null => null,
                    $paket->isEmpty() => 'Belum ada paket',
                    $diajukan > 0 => $diajukan.' menunggu diperiksa',
                    $draf > 0 => $draf.' masih ditulis guru',
                    default => null,
                },
            ],
            [
                'judul' => 'Jadwal ujian',
                'kalimat' => 'Ruang, jam, dan siswa',
                'alamat' => $jadwalkan ? '/operator/sesi/jadwalkan?paket='.$jadwalkan['id'] : '/operator/sesi',
                'selesai' => $terkunci->isNotEmpty() && $tanpaPeserta === 0,
                'keterangan' => $tanpaPeserta > 0 ? $tanpaPeserta.' paket belum dijadwalkan' : null,
            ],
            [
                'judul' => 'Hari ujian',
                'kalimat' => $pakaiPengawas ? 'Buka ruang, pantau siswa' : 'Bagikan token, pantau siswa',
                'alamat' => '/pengawas',
                'selesai' => $jadwal->isNotEmpty() && $jadwal->every(fn (SesiUjian $satu) => $satu->status === 'ditutup'),
                'keterangan' => $hariIni > 0 ? $hariIni.' ruang hari ini' : null,
            ],
            [
                'judul' => 'Nilai dan rapor',
                'kalimat' => 'Koreksi dan kemajuan rapor',
                'alamat' => '/operator/rapor',
                'selesai' => null,
                'keterangan' => null,
            ],
        ];
    }

    // Yang kurang beserta halaman tempat mengisinya, urut seperti mengisinya.
    // Tombol pita menuju yang pertama. Dulu selalu ke Pengaturan, padahal
    // mapel, guru, dan siswa diisi di halamannya sendiri.
    private static function kurangDataInduk(int $sekolahId, ?TahunAjaran $tahun): array
    {
        $kelas = $tahun ? Kelas::where('tahun_ajaran_id', $tahun->id)->pluck('id') : collect();
        $kurang = [];

        if ($tahun === null) {
            $kurang['tahun ajaran'] = '/operator/pengaturan';
        }

        if (Mapel::where('sekolah_id', $sekolahId)->count() === 0) {
            $kurang['mata pelajaran'] = '/operator/mapel';
        }

        // Formulir kelas ada di layar Siswa sejak 4 Oktober 2026.
        if ($kelas->isEmpty()) {
            $kurang['kelas'] = '/operator/siswa';
        }

        if (Pengguna::where('sekolah_id', $sekolahId)->where('peran', Peran::Guru)
            ->where('aktif', true)->count() === 0) {
            $kurang['akun guru'] = '/operator/staf';
        }

        if ($kelas->isEmpty() || Pengguna::where('peran', Peran::Siswa)
            ->whereHas('kelas', fn ($isi) => $isi->whereIn('kelas.id', $kelas))->count() === 0) {
            $kurang['data siswa'] = '/operator/siswa';
        }

        return $kurang;
    }

    // Siswa yang agamanya kosong diam diam tidak ikut ujian agama manapun,
    // permintaan pemilik produk 28 November 2026. Hanya dihitung kalau sekolah
    // punya mapel agama, karena tanpa itu agama siswa tidak dipakai.
    private static function siswaTanpaAgama(int $sekolahId, ?TahunAjaran $tahun): int
    {
        if ($tahun === null || ! Mapel::where('sekolah_id', $sekolahId)->whereNotNull('agama')->exists()) {
            return 0;
        }

        return Pengguna::where('sekolah_id', $sekolahId)
            ->where('peran', Peran::Siswa)
            ->whereNull('agama')
            ->whereHas('kelas', fn ($isi) => $isi->where('kelas.tahun_ajaran_id', $tahun->id))
            ->count();
    }

    // Siswa berbeda di kelas tujuan paket bertarget, untuk dasar hitungan di
    // kartu kertas. Kelas yang hanya dituju paket agama atau jurusan terhitung
    // seluruh anggotanya, jadi angkanya bisa sedikit lebih besar. Ulangan
    // harian tidak pernah bertarget, jadi tidak ikut.
    private static function siswaBertarget(TahunAjaran $tahun): int
    {
        return DB::table('paket_kelas as pk')
            ->join('paket_ujian as p', 'p.id', '=', 'pk.paket_id')
            ->join('anggota_kelas as ak', 'ak.kelas_id', '=', 'pk.kelas_id')
            ->where('p.tahun_ajaran_id', $tahun->id)
            ->whereNotNull('p.jumlah_soal_ditulis')
            ->distinct()
            ->count('ak.siswa_id');
    }

    private static function paket(TahunAjaran $tahun): Collection
    {
        $semua = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->bukanUlangan()
            ->with(['mapel:id,nama,jurusan,agama', 'pembuat:id,nama', 'kelas:kelas.id'])
            // Esai dan siswa yang sudah mengumpulkan untuk perkiraan kertas,
            // lihat hitungKertas di resources/js/setoran.js.
            ->withCount([
                'soal',
                'peserta',
                'soal as esai_count' => fn ($soal) => $soal->where('jenis', 'esai'),
                'peserta as selesai_count' => fn ($peserta) => $peserta->where('status', 'dikumpulkan'),
            ])
            // Paket terbaru dibuat paling atas, permintaan pemilik produk 21
            // November 2026. Paket yang genting sudah naik di Perlu tindakan.
            ->orderByDesc('id')
            ->get();
        $siswa = SasaranMapel::jumlahSiswaPaket($semua);
        $tenggat = SetoranSoal::tenggat($tahun->id);

        return $semua
            ->map(fn (PaketUjian $paket) => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                // Di bawah nama mapel di tabel beranda, misalnya Kelas XI · DKV.
                'jurusan' => $paket->mapel->jurusan ?? $paket->mapel->agama,
                'guru' => $paket->pembuat?->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'jenjang' => PaketUjian::namaTingkat($paket->tingkat),
                'tingkat_angka' => $paket->tingkat,
                'siswa' => $siswa[$paket->id],
                'status' => $paket->status,
                'jumlah_soal' => $paket->soal_count,
                'target' => $paket->jumlah_soal_ditulis,
                'dikerjakan' => $paket->jumlah_soal_dikerjakan,
                'esai' => $paket->esai_count,
                'selesai' => $paket->selesai_count,
                'jumlah_peserta' => $paket->peserta_count,
                'dikembalikan' => $paket->dikembalikan(),
                'terlambat' => SetoranSoal::terlambat($paket, $tenggat),
            ]);
    }

    // Diurutkan menurut kegentingan. Tenggat yang sudah lewat paling atas,
    // karena tiap hari yang lewat mempersempit waktu memeriksa.
    // Sisa hari dibaca per jenis ujian paketnya.
    private static function perluTindakan(Collection $paket, Collection $sisaHari): array
    {
        $lewat = $paket
            ->filter(fn (array $satu) => ($sisaHari[$satu['jenis_ujian']] ?? 0) < 0 && $satu['status'] === 'draf'
                && $satu['target'] !== null && $satu['jumlah_soal'] < $satu['target'])
            ->map(fn (array $satu) => [
                ...$satu,
                'alasan' => $satu['jumlah_soal'].'/'.$satu['target'].' soal · lewat tenggat '.(-$sisaHari[$satu['jenis_ujian']]).' hari',
                'tombol' => 'Lihat',
            ]);

        $diajukan = $paket
            ->where('status', 'diajukan')
            ->map(fn (array $satu) => [...$satu, 'alasan' => 'Menunggu diperiksa', 'tombol' => 'Periksa']);

        $tanpaTarget = $paket
            ->filter(fn (array $satu) => $satu['target'] === null && in_array($satu['status'], ['draf', 'diajukan'], true))
            ->map(fn (array $satu) => [...$satu, 'alasan' => 'Belum ada target soal', 'tombol' => 'Isi target']);

        // Paket disetujui yang belum punya siswa, langsung ke formulir
        // Jadwalkan ujian dengan paketnya terpilih, 3 Desember 2026.
        $belumDijadwalkan = $paket
            ->filter(fn (array $satu) => $satu['status'] === 'terkunci' && $satu['jumlah_peserta'] === 0)
            ->map(fn (array $satu) => [
                ...$satu,
                'alasan' => 'Disetujui, belum dijadwalkan',
                'tombol' => 'Jadwalkan',
                'alamat' => '/operator/sesi/jadwalkan?paket='.$satu['id'],
            ]);

        return $lewat->concat($diajukan)->concat($tanpaTarget)->concat($belumDijadwalkan)
            ->unique('id')
            ->map(fn (array $satu) => ['alamat' => '/operator/paket/'.$satu['id'], ...$satu])
            ->values()
            ->all();
    }

    private static function rangkai(array $kata): string
    {
        if (count($kata) === 1) {
            return $kata[0];
        }

        $akhir = array_pop($kata);

        return implode(', ', $kata).' dan '.$akhir;
    }
}
