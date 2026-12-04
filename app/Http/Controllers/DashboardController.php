<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Support\BerandaOperator;
use App\Support\DaftarSekolah;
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
        ]);
    }

    // Angka kecil, kartu paket milik guru, daftar pekerjaan, dan hasil ujian
    // terakhir disusun PekerjaanGuru. Kolom kanan berisi ujian terdekat dan
    // kalender, keduanya dari satu jadwal JadwalGuru.
    public function guru(Request $request): Response
    {
        $jadwal = JadwalGuru::untuk($request->user());

        return Inertia::render('Guru/Beranda', [
            'angka' => PekerjaanGuru::angka($request->user()),
            'paket' => PekerjaanGuru::paketSaya($request->user()),
            'pekerjaan' => PekerjaanGuru::untuk($request->user()),
            'hasil' => PekerjaanGuru::hasilTerakhir($request->user()),
            'terdekat' => JadwalGuru::terdekat($jadwal),
            'tanggal' => TanggalPenting::guru($request->user(), $jadwal),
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
