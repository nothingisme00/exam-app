<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\TampilanSekolah;
use App\Support\TandaTangan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

// Kartu ujian tercetak. Token ruangan sengaja tidak ikut dicetak, karena token
// adalah bukti hadir yang ditulis pengawas di papan tulis saat sesi dimulai.
class KartuController extends Controller
{
    public function cetak(Request $request, Kelas $kelas): View
    {
        $this->pastikanMilikSekolah($request, $kelas);

        // Hanya siswa yang dicentang di menu Siswa (?siswa=12,15), keputusan
        // pemilik produk 1 Desember 2026. Disaring di dalam relasi siswa kelas
        // ini, jadi nomor siswa kelas lain tidak pernah tercetak.
        $pilihan = $request->query('siswa');
        $hanyaSiswa = is_string($pilihan)
            ? array_map('intval', array_filter(explode(',', $pilihan), 'ctype_digit'))
            : null;

        return self::tampilkan($request, collect([$kelas]), $request->user()->sekolah, $hanyaSiswa);
    }

    // Semua kelas tahun ajaran aktif sekaligus, satu lembar per kelas,
    // keputusan pemilik produk 22 November 2026.
    public function semua(Request $request): View
    {
        $sekolah = $request->user()->sekolah;

        return self::tampilkan($request, self::kelasBersiswa($sekolah), $sekolah);
    }

    // Kelas tahun ajaran aktif yang punya siswa, urut jenjang lalu nama. Dipakai
    // juga Cetak semua kartu di simulasi. Kosong berarti tidak ada yang dicetak.
    public static function kelasBersiswa(Sekolah $sekolah): Collection
    {
        $kelas = Kelas::where('sekolah_id', $sekolah->id)
            ->whereRelation('tahunAjaran', 'aktif', true)
            ->whereHas('siswa')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        abort_if($kelas->isEmpty(), 404);

        return $kelas;
    }

    // Dipakai juga kartu siswa simulasi, yang kelasnya milik sekolah latihan.
    /** @param Collection<int, Kelas> $kelas */
    public static function tampilkan(Request $request, Collection $kelas, Sekolah $sekolah, ?array $hanyaSiswa = null): View
    {
        // Tab jenjang untuk Cetak semua kartu, keputusan pemilik produk 1
        // Desember 2026. Berupa alamat (?jenjang=10), sama dengan daftar hadir.
        $tingkat = $kelas->pluck('tingkat')->unique()->sort()->values();
        $diminta = $request->query('jenjang');
        $jenjang = $tingkat->count() > 1 && is_string($diminta) && ctype_digit($diminta) && $tingkat->containsStrict((int) $diminta)
            ? (int) $diminta
            : null;
        $tabJenjang = [];

        if ($tingkat->count() > 1) {
            $kelas->loadCount('siswa');
            $tab = fn (?int $nilai, string $label) => [
                'label' => $label,
                'kartu' => $kelas->when($nilai !== null, fn ($isi) => $isi->where('tingkat', $nilai))->sum('siswa_count'),
                'alamat' => $nilai === null ? $request->fullUrlWithoutQuery(['jenjang']) : $request->fullUrlWithQuery(['jenjang' => $nilai]),
                'aktif' => $nilai === $jenjang,
            ];
            $tabJenjang = [$tab(null, 'Semua'), ...$tingkat->map(fn (int $satu) => $tab($satu, PaketUjian::namaTingkat($satu)))];
        }

        if ($jenjang !== null) {
            $kelas = $kelas->where('tingkat', $jenjang)->values();
        }

        // Satu kelompok per kelas, dicetak satu lembar sendiri.
        $kelompok = $kelas->map(fn (Kelas $satu) => [
            'kelas' => $satu->nama,
            'siswa' => $satu->siswa()
                ->when($hanyaSiswa !== null, fn ($query) => $query->whereIn('pengguna.id', $hanyaSiswa))
                ->orderByRaw('anggota_kelas.nomor_absen nulls last')
                ->orderBy('nama')
                ->get(['pengguna.id', 'nama', 'identitas', 'nomor_induk', 'kata_sandi_kartu'])
                ->map(fn (Pengguna $siswa) => [
                    'nama' => $siswa->nama,
                    'identitas' => $siswa->identitas,
                    'nomor_induk' => $siswa->nomor_induk,
                    'kata_sandi' => $siswa->kata_sandi_kartu,
                ]),
        ]);
        $jumlahKartu = $kelompok->sum(fn (array $satu) => $satu['siswa']->count());

        abort_if($hanyaSiswa !== null && $jumlahKartu === 0, 404);

        $tampilan = TampilanSekolah::isi($sekolah);
        $sebutan = TampilanSekolah::sebutan($sekolah);
        // Kartu simulasi berjudul simulasi dan bertanda air SIMULASI,
        // keputusan pemilik produk 22 November 2026. Kopnya nama dan logo
        // sekolah asli, karena sekolah latihan sengaja tanpa logo.
        $simulasi = $sekolah->adalahLatihan();
        $kop = $simulasi ? TampilanSekolah::isi($induk = Sekolah::findOrFail($sekolah->latihan_untuk_id)) : $tampilan;
        $ujian = self::ujian($kelas, $request->query('ujian'));
        // QR di tiap kartu, sama untuk semua siswa, keputusan pemilik produk
        // 20 November 2026. url() mengikuti alamat yang dibuka operator, jadi
        // kartu yang dicetak lewat localhost tidak bisa dibuka HP siswa.
        $alamatMasuk = TampilanSekolah::alamatMasuk($sekolah);

        return view('kartu', [
            'alamatMasuk' => $alamatMasuk,
            'alamatLokal' => in_array(parse_url($alamatMasuk, PHP_URL_HOST), ['localhost', '127.0.0.1'], true),
            'simulasi' => $simulasi,
            'sekolah' => $simulasi ? $induk->nama : $sekolah->nama,
            'logo' => TampilanSekolah::alamatBerkas($kop['logo']),
            'logoKedua' => TampilanSekolah::alamatBerkas($kop['logo_kedua']),
            'judulHalaman' => $kelas->count() === 1 ? $kelas->first()->nama : ($jenjang ? PaketUjian::namaTingkat($jenjang) : 'semua kelas'),
            'tabJenjang' => $tabJenjang,
            'kelompok' => $kelompok,
            'jumlahKartu' => $jumlahKartu,
            'tahunAjaran' => $kelas->first()->tahunAjaran->nama,
            'ujian' => $ujian,
            'sebutanUjian' => $sebutan[$ujian],
            'judulUjian' => TampilanSekolah::namaLengkap($sekolah)[$ujian],
            // fullUrlWithQuery supaya pilihan kelas di alamat (?kelas=)
            // tidak hilang saat ganti judul ujian.
            'pilihan' => collect(PaketUjian::JENIS_UJIAN)->mapWithKeys(fn (string $jenis) => [
                $jenis => ['sebutan' => $sebutan[$jenis], 'alamat' => $request->fullUrlWithQuery(['ujian' => $jenis])],
            ]),
            // Tanda tangan memakai isian rapor, bertanggal hari kartu dicetak.
            'kepala' => $tampilan['kepala_sekolah'],
            'nipKepala' => $tampilan['nip_kepala_sekolah'],
            'sebutanNomorKepala' => $tampilan['sebutan_nomor_kepala'],
            'ttdKepala' => TandaTangan::alamat($sekolah),
            'tempatTanggal' => ($tampilan['kota'] ? $tampilan['kota'].', ' : '').now()->translatedFormat('j F Y'),
        ]);
    }

    // Judul kartu menyebut ujiannya, keputusan pemilik produk 18 November
    // 2026. Operator memilihnya di halaman cetak. Tanpa pilihan, dipakai jenis
    // paket terbaru untuk kelas itu, karena paket UAS dibuat sesudah paket UTS.
    private static function ujian(Collection $kelas, mixed $pilihan): string
    {
        if (in_array($pilihan, PaketUjian::JENIS_UJIAN, true)) {
            return $pilihan;
        }

        return PaketUjian::join('paket_kelas', 'paket_kelas.paket_id', '=', 'paket_ujian.id')
            ->whereIn('paket_kelas.kelas_id', $kelas->pluck('id'))
            ->whereIn('jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->orderByDesc('paket_ujian.id')
            ->value('jenis_ujian') ?? PaketUjian::JENIS_UJIAN[0];
    }
}
