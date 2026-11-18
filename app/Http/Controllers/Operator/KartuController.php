<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\TampilanSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

// Kartu ujian tercetak. Token ruangan sengaja tidak ikut dicetak, karena token
// adalah bukti hadir yang ditulis pengawas di papan tulis saat sesi dimulai.
class KartuController extends Controller
{
    public function cetak(Request $request, Kelas $kelas): View
    {
        $this->pastikanMilikSekolah($request, $kelas);

        return self::tampilkan($kelas, $request->user()->sekolah);
    }

    // Dipakai juga kartu siswa simulasi, yang kelasnya milik sekolah latihan.
    public static function tampilkan(Kelas $kelas, Sekolah $sekolah): View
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

        return view('kartu', [
            'sekolah' => $sekolah->nama,
            'logo' => TampilanSekolah::alamatBerkas($tampilan['logo']),
            'logoKedua' => TampilanSekolah::alamatBerkas($tampilan['logo_kedua']),
            'kelas' => $kelas,
            'tahunAjaran' => $kelas->tahunAjaran->nama,
            'siswa' => $siswa,
            'catatan' => $tampilan['catatan_kartu'],
            // Tanda tangan memakai isian rapor, bertanggal hari kartu dicetak.
            'kepala' => $tampilan['kepala_sekolah'],
            'nipKepala' => $tampilan['nip_kepala_sekolah'],
            'tempatTanggal' => ($tampilan['kota'] ? $tampilan['kota'].', ' : '').now()->translatedFormat('j F Y'),
        ]);
    }
}
