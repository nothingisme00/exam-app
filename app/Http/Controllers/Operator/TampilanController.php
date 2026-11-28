<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\LogoRequest;
use App\Http\Requests\Operator\TampilanRequest;
use App\Http\Requests\Operator\TandaTanganRequest;
use App\Support\TampilanSekolah;
use App\Support\TandaTangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

// Operator mengatur tampilan sekolahnya sendiri, keputusan pemilik produk
// 30 September 2026. Ada di kelompok /operator, jadi ikut hanya bisa dibaca
// saat masa berlangganan sekolah habis. Layarnya ada di PengaturanController
// sejak 4 Oktober 2026, jadi di sini tinggal yang menyimpan.
class TampilanController extends Controller
{
    public function update(TampilanRequest $request): RedirectResponse
    {
        $isian = $request->validated();

        // Isian kosong tidak disimpan, jadi kembali ke nilai bawaan di
        // TampilanSekolah::BAWAAN. Kedua logo dan tanda tangan punya alamatnya
        // sendiri dan dibawa apa adanya.
        // Alamat tidak ikut jsonb tampilan, karena kolomnya sekolah.alamat
        // yang juga diisi superadmin.
        $sekolah = $request->user()->sekolah;
        $sekolah->update([
            'alamat' => $isian['alamat'] ?? null,
            'tampilan' => [
                ...Arr::only($sekolah->tampilan, ['logo', 'logo_kedua', 'ttd_kepala']),
                ...array_filter(Arr::except($isian, 'alamat'), fn ($nilai) => $nilai !== null),
            ],
        ]);

        return back()->with('berhasil', 'Tampilan sekolah sudah disimpan.');
    }

    // Logo dikirim sendiri begitu dipilih, terpisah dari isian lain, supaya
    // pratinjaunya langsung berganti tanpa menunggu tombol simpan.
    public function logo(LogoRequest $request): RedirectResponse
    {
        return $this->pasang($request, 'logo');
    }

    public function hapusLogo(Request $request): RedirectResponse
    {
        TampilanSekolah::hapusLogo($request->user()->sekolah);

        return back()->with('berhasil', 'Logo sudah dihapus.');
    }

    // Logo kedua tercetak di kiri kartu ujian, keputusan pemilik produk
    // 18 November 2026.
    public function logoKedua(LogoRequest $request): RedirectResponse
    {
        return $this->pasang($request, 'logo_kedua');
    }

    public function hapusLogoKedua(Request $request): RedirectResponse
    {
        TampilanSekolah::hapusLogo($request->user()->sekolah, 'logo_kedua');

        return back()->with('berhasil', 'Logo kedua sudah dihapus.');
    }

    // Tanda tangan kepala sekolah untuk kartu ujian dan rapor, latarnya
    // dibuang di TandaTangan::bersihkan.
    public function tandaTangan(TandaTanganRequest $request): RedirectResponse
    {
        if (! TandaTangan::simpan($request->user()->sekolah, $request->file('ttd'))) {
            throw ValidationException::withMessages(['ttd' => TandaTangan::PESAN]);
        }

        return back()->with('berhasil', 'Tanda tangan sudah dipasang.');
    }

    public function hapusTandaTangan(Request $request): RedirectResponse
    {
        TandaTangan::hapus($request->user()->sekolah);

        return back()->with('berhasil', 'Tanda tangan sudah dihapus.');
    }

    private function pasang(LogoRequest $request, string $kunci): RedirectResponse
    {
        TampilanSekolah::simpanLogo($request->user()->sekolah, $request->file('logo'), $kunci);

        return back()->with('berhasil', 'Logo sudah dipasang.');
    }
}
