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
    private const URUTAN_PAKET = ['kurang' => 0, 'diajukan' => 1, 'draf' => 2, 'terkunci' => 3, 'selesai' => 4];

    public static function untuk(int $sekolahId): array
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
        $kalimatKurang = $kurang === [] ? null : 'Belum ada '.self::rangkai(array_keys($kurang)).'.';
        $alamatKurang = $kurang === [] ? null : reset($kurang);

        return [
            'kurangDataInduk' => $kalimatKurang,
            'alamatDataInduk' => $alamatKurang,
            'alur' => self::alur($tahun, $paket, $kalimatKurang, $alamatKurang, $semuaPeriode),
            'periode' => $periode ? [
                'jenis_ujian' => $periode->jenis_ujian,
                'tenggat' => $periode->tenggat->translatedFormat('j M'),
                'sisa_hari' => $sisaHari[$periode->jenis_ujian],
            ] : null,
            'ringkasan' => [
                'terkumpul' => $bertarget->sum(fn (array $satu) => min($satu['jumlah_soal'], $satu['target'])),
                'target' => $bertarget->sum('target'),
                'jumlah_paket' => $paket->count(),
            ],
            'perluTindakan' => self::perluTindakan($paket, $sisaHari),
            'paket' => $paket
                // Pembanding sortBy menerima dua baris sekaligus. Yang hanya
                // membaca satu baris mengacak urutannya, lihat KeadaanPeserta.
                ->sortBy([
                    fn (array $a, array $b) => self::URUTAN_PAKET[self::golongan($a)] <=> self::URUTAN_PAKET[self::golongan($b)],
                    fn (array $a, array $b) => strcmp($a['nama'], $b['nama']),
                ])
                ->values()
                ->all(),
        ];
    }

    // Alur kerja di paling atas beranda, permintaan pemilik produk 12 November
    // 2026, yang mengembalikan sebagian tahapan berurutan sebelum 27 September.
    // Statusnya dibaca dari paket dan periode yang sudah dimuat, ditambah satu
    // query jadwal. Langkah nilai dan rapor tidak pernah bercentang, karena
    // pekerjaan itu berjalan sampai akhir semester.
    private static function alur(?TahunAjaran $tahun, Collection $paket, ?string $kalimatKurang, ?string $alamatKurang, Collection $periode): array
    {
        $jadwal = $tahun === null ? collect() : SesiUjian::where('tahun_ajaran_id', $tahun->id)
            ->bukanUlangan()
            ->get(['status', 'jadwal_mulai']);

        $diajukan = $paket->where('status', 'diajukan')->count();
        $draf = $paket->where('status', 'draf')->count();
        $terkunci = $paket->whereIn('status', ['terkunci', 'selesai']);
        $tanpaPeserta = $terkunci->where('jumlah_peserta', 0)->count();
        $hariIni = $jadwal->filter(fn (SesiUjian $satu) => $satu->jadwal_mulai->isToday())->count();

        return [
            [
                'judul' => 'Data induk',
                'kalimat' => 'Isi mapel, guru, dan siswa.',
                'alamat' => $alamatKurang ?? '/operator/mapel',
                'selesai' => $kalimatKurang === null,
                'keterangan' => $kalimatKurang,
            ],
            [
                'judul' => 'Ketentuan soal',
                'kalimat' => 'Tetapkan jumlah soal, durasi, dan tenggat.',
                'alamat' => '/operator/setoran',
                'selesai' => $periode->whereNotNull('jumlah_soal_ditulis')->isNotEmpty(),
                'keterangan' => $tahun && $periode->whereNotNull('jumlah_soal_ditulis')->isEmpty() ? 'Belum diatur' : null,
            ],
            [
                'judul' => 'Periksa paket',
                'kalimat' => 'Periksa soal kiriman guru, lalu kunci.',
                'alamat' => '/operator/paket',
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
                'kalimat' => 'Atur ruang, jam, dan siswa.',
                'alamat' => '/operator/sesi',
                'selesai' => $terkunci->isNotEmpty() && $tanpaPeserta === 0,
                'keterangan' => $tanpaPeserta > 0 ? $tanpaPeserta.' paket belum dijadwalkan' : null,
            ],
            [
                'judul' => 'Hari ujian',
                'kalimat' => 'Buka ruang dan pantau siswa.',
                'alamat' => '/pengawas',
                'selesai' => $jadwal->isNotEmpty() && $jadwal->every(fn (SesiUjian $satu) => $satu->status === 'ditutup'),
                'keterangan' => $hariIni > 0 ? $hariIni.' ruang hari ini' : null,
            ],
            [
                'judul' => 'Nilai dan rapor',
                'kalimat' => 'Pantau koreksi dan kemajuan rapor.',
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

    private static function paket(TahunAjaran $tahun): Collection
    {
        $semua = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->bukanUlangan()
            ->with(['mapel:id,nama,jurusan,agama', 'pembuat:id,nama', 'kelas:kelas.id'])
            ->withCount(['soal', 'peserta'])
            ->get();
        $siswa = SasaranMapel::jumlahSiswaPaket($semua);
        $tenggat = SetoranSoal::tenggat($tahun->id);

        return $semua
            ->map(fn (PaketUjian $paket) => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'guru' => $paket->pembuat?->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'jenjang' => PaketUjian::namaTingkat($paket->tingkat),
                'tingkat_angka' => $paket->tingkat,
                'siswa' => $siswa[$paket->id],
                'status' => $paket->status,
                'jumlah_soal' => $paket->soal_count,
                'target' => $paket->jumlah_soal_ditulis,
                'jumlah_peserta' => $paket->peserta_count,
                'dikembalikan' => $paket->status === 'draf' && $paket->catatan_panitia !== null,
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

        return $lewat->concat($diajukan)->concat($tanpaTarget)
            ->unique('id')
            ->values()
            ->all();
    }

    private static function golongan(array $paket): string
    {
        if ($paket['status'] === 'draf' && $paket['target'] !== null && $paket['jumlah_soal'] < $paket['target']) {
            return 'kurang';
        }

        return $paket['status'];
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
