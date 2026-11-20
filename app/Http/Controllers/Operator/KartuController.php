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

// Kartu ujian tercetak. Token ruangan sengaja tidak ikut dicetak, karena token
// adalah bukti hadir yang ditulis pengawas di papan tulis saat sesi dimulai.
class KartuController extends Controller
{
    public function cetak(Request $request, Kelas $kelas): View
    {
        $this->pastikanMilikSekolah($request, $kelas);

        return self::tampilkan($request, $kelas, $request->user()->sekolah);
    }

    // Dipakai juga kartu siswa simulasi, yang kelasnya milik sekolah latihan.
    public static function tampilkan(Request $request, Kelas $kelas, Sekolah $sekolah): View
    {
        $siswa = $kelas->siswa()
            ->orderByRaw('anggota_kelas.nomor_absen nulls last')
            ->orderBy('nama')
            ->get(['pengguna.id', 'nama', 'identitas', 'nomor_induk', 'kata_sandi_kartu'])
            ->map(fn (Pengguna $satu) => [
                'nama' => $satu->nama,
                'identitas' => $satu->identitas,
                'nomor_induk' => $satu->nomor_induk,
                'kata_sandi' => $satu->kata_sandi_kartu,
            ]);

        $tampilan = TampilanSekolah::isi($sekolah);
        $sebutan = TampilanSekolah::sebutan($sekolah);
        $ujian = self::ujian($kelas, $request->query('ujian'));
        // QR di tiap kartu, sama untuk semua siswa, keputusan pemilik produk
        // 20 November 2026. url() mengikuti alamat yang dibuka operator, jadi
        // kartu yang dicetak lewat localhost tidak bisa dibuka HP siswa.
        $alamatMasuk = TampilanSekolah::alamatMasuk($sekolah);

        return view('kartu', [
            'alamatMasuk' => $alamatMasuk,
            'alamatLokal' => in_array(parse_url($alamatMasuk, PHP_URL_HOST), ['localhost', '127.0.0.1'], true),
            'sekolah' => $sekolah->nama,
            'logo' => TampilanSekolah::alamatBerkas($tampilan['logo']),
            'logoKedua' => TampilanSekolah::alamatBerkas($tampilan['logo_kedua']),
            'kelas' => $kelas,
            'tahunAjaran' => $kelas->tahunAjaran->nama,
            'siswa' => $siswa,
            'catatan' => $tampilan['catatan_kartu'],
            'ujian' => $ujian,
            'sebutanUjian' => $sebutan[$ujian],
            'judulUjian' => TampilanSekolah::namaLengkap($sekolah)[$ujian],
            'pilihan' => collect(PaketUjian::JENIS_UJIAN)->mapWithKeys(fn (string $jenis) => [
                $jenis => ['sebutan' => $sebutan[$jenis], 'alamat' => $request->url().'?ujian='.$jenis],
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
    private static function ujian(Kelas $kelas, mixed $pilihan): string
    {
        if (in_array($pilihan, PaketUjian::JENIS_UJIAN, true)) {
            return $pilihan;
        }

        return PaketUjian::join('paket_kelas', 'paket_kelas.paket_id', '=', 'paket_ujian.id')
            ->where('paket_kelas.kelas_id', $kelas->id)
            ->whereIn('jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->orderByDesc('paket_ujian.id')
            ->value('jenis_ujian') ?? PaketUjian::JENIS_UJIAN[0];
    }
}
