<?php

namespace App\Http\Controllers;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Support\BerandaOperator;
use App\Support\DaftarSekolah;
use App\Support\InfoRilis;
use App\Support\JadwalGuru;
use App\Support\PekerjaanGuru;
use App\Support\PerpanjangLangganan;
use App\Support\TampilanSekolah;
use App\Support\TanggalPenting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Halaman utama tiap peran.
class DashboardController extends Controller
{
    // Pintu masuk tunggal yang mengantar tiap orang ke halamannya sendiri.
    public function index(Request $request): RedirectResponse
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $request->user();

        return $pengguna
            ? redirect()->route($pengguna->peran->beranda())
            : redirect()->route('masuk');
    }

    // Superadmin tidak punya sekolah, jadi berandanya berisi daftar sekolah
    // yang dia layani beserta keadaan langganannya. Yang perlu ditindaki
    // naik ke atas, yaitu yang langganannya habis atau hampir habis.
    public function superadmin(): Response
    {
        $sekolah = DaftarSekolah::ringkas();

        return Inertia::render('Superadmin/Beranda', [
            'sekolah' => $sekolah,
            'perlu' => DaftarSekolah::perluDitindaki($sekolah),
            'tenang' => DaftarSekolah::tenang($sekolah),
            'ringkasan' => DaftarSekolah::ringkasan(),
            'tanggal' => TanggalPenting::superadmin($sekolah),
        ]);
    }

    // Papan paket: apa yang menunggu tindakan, lalu semua paket beserta
    // kemajuan soalnya. Perhitungannya ada di BerandaOperator.
    public function operator(Request $request): Response
    {
        return Inertia::render('Operator/Beranda', [
            ...BerandaOperator::untuk($request->user()->sekolah_id, $request->user()->sekolah->pakaiPengawas()),
            'langganan' => PerpanjangLangganan::ringkasan($request->user()->sekolah),
            // Chip ujian di atas judul, rancangan Opsi A 14 Desember 2026.
            'namaUjian' => TampilanSekolah::namaLengkap($request->user()->sekolah),
        ]);
    }

    // Kartu paket, daftar pekerjaan, dan empat angka disusun PekerjaanGuru,
    // mengikuti gambar contoh pemilik produk 4 Desember 2026. Kartu paket dan
    // kalender memakai satu jadwal dari JadwalGuru.
    public function guru(Request $request): Response
    {
        $guru = $request->user();
        $jadwal = JadwalGuru::untuk($guru);
        $pekerjaan = PekerjaanGuru::untuk($guru);

        // Tombol Periksa dan rilis nilai di kartu Perlu dikerjakan membuka kartu
        // rilis langsung di beranda, 8 Desember 2026. Hanya tugas pertama,
        // karena isinya membaca analisis butir.
        if (($pekerjaan[0]['jenis'] ?? null) === 'rilis') {
            $pekerjaan[0]['info'] = InfoRilis::isi(PaketUjian::findOrFail($pekerjaan[0]['paket_id']));
        }

        return Inertia::render('Guru/Beranda', [
            'angka' => PekerjaanGuru::angka($guru),
            'paket' => PekerjaanGuru::paketSaya($guru, $jadwal, $pekerjaan[0]['paket_id'] ?? null),
            'pekerjaan' => $pekerjaan,
            'tanggal' => TanggalPenting::guru($guru, $jadwal),
            'berikutnya' => PekerjaanGuru::berikutnya($jadwal),
            'aktivitas' => PekerjaanGuru::aktivitas($guru, $jadwal),
            // Ditulis server, karena data bahasa Indonesia di Chrome lama belum
            // tentu ada, sama dengan beranda siswa.
            'hariIni' => now()->translatedFormat('l, j F Y'),
            // Ditulis operator di halaman Tampilan sekolah, misalnya tenggat
            // atau rapat. Kosong berarti tidak tampil.
            'pesanOperator' => TampilanSekolah::isi($request->user()->sekolah)['pesan_guru'],
        ]);
    }

    public function siswa(): Response
    {
        return Inertia::render('Siswa/Beranda');
    }
}
