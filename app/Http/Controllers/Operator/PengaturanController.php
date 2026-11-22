<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Support\Pengaturan;
use App\Support\PerpanjangLangganan;
use App\Support\SimulasiSekolah;
use App\Support\TampilanSekolah;
use App\Support\TandaTangan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Satu halaman berisi dua pekerjaan yang sama sama jarang dibuka, yaitu tahun
// ajaran dan tampilan sekolah, atas permintaan pemilik produk 4 Oktober 2026.
// Yang menyimpan tetap TahunAjaranController dan TampilanController, jadi di
// sini hanya ada pembacaannya. Langganan dan Akun saya menyusul di bawahnya.
class PengaturanController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolah = $request->user()->sekolah;

        return Inertia::render('Operator/Pengaturan', [
            'tahunAjaran' => TahunAjaran::where('sekolah_id', $sekolah->id)
                ->withCount('kelas')
                ->orderByDesc('nama')->orderByDesc('semester')
                ->get()
                ->map(fn (TahunAjaran $tahun) => [
                    'id' => $tahun->id,
                    'nama' => $tahun->nama,
                    'semester' => $tahun->semester,
                    'aktif' => $tahun->aktif,
                    'jumlah_kelas' => $tahun->kelas_count,
                    'tanggal_rapor_tengah' => $tahun->tanggal_rapor_tengah?->toDateString(),
                    'tanggal_rapor_akhir' => $tahun->tanggal_rapor_akhir?->toDateString(),
                ]),
            'nilai' => $tampilan = TampilanSekolah::isi($sekolah),
            'logoKedua' => TampilanSekolah::alamatBerkas($tampilan['logo_kedua']),
            'bawaan' => [...TampilanSekolah::BAWAAN, 'nama_aplikasi' => Pengaturan::ambil('nama_aplikasi')],
            'pilihanWarna' => TampilanSekolah::WARNA,
            'pilihanNomorKepala' => TampilanSekolah::SEBUTAN_NOMOR_KEPALA,
            'ttdKepala' => TandaTangan::alamat($sekolah),
            // Tanggal pratinjau tanda tangan ditulis server, karena data bahasa
            // Indonesia di Chrome lama belum tentu ada.
            'hariIni' => now()->translatedFormat('j F Y'),
            'alamatMasuk' => TampilanSekolah::alamatMasuk($sekolah),
            'langganan' => PerpanjangLangganan::ringkasan($sekolah),
            'surelOperator' => $request->user()->email,
            'akun' => [
                'nama' => $request->user()->nama,
                'username' => $request->user()->identitas,
            ],
            // Operator latihan tidak melihat Simulasi dan Langganan.
            'adalahLatihan' => $sekolah->latihan_untuk_id !== null,
            'latihan' => ($latihan = $sekolah->latihan()->first()) ? SimulasiSekolah::ringkasan($latihan) : null,
            'siswaLatihanPalingBanyak' => SimulasiSekolah::SISWA_PALING_BANYAK,
        ]);
    }
}
