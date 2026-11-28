<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Support\Pengaturan;
use App\Support\PerpanjangLangganan;
use App\Support\TampilanSekolah;
use App\Support\TandaTangan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Satu halaman berisi dua pekerjaan yang sama sama jarang dibuka, yaitu tahun
// ajaran dan tampilan sekolah, atas permintaan pemilik produk 4 Oktober 2026.
// Yang menyimpan tetap TahunAjaranController dan TampilanController, jadi di
// sini hanya ada pembacaannya. Langganan dan Akun saya menyusul di bawahnya.
// Simulasi pindah ke menu sendiri 22 November 2026.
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
            // Alamat tercetak di kop daftar hadir, diisi operator sejak 28
            // November 2026. Kolomnya sama dengan yang diisi superadmin.
            'alamatSekolah' => $sekolah->alamat,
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
            // Operator latihan simulasi tidak melihat Langganan.
            'adalahLatihan' => $sekolah->latihan_untuk_id !== null,
            // Sakelar mode pengawas, disimpan lewat /pengawas/mode.
            'pakaiPengawas' => $sekolah->pakaiPengawas(),
        ]);
    }
}
