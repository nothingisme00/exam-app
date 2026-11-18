<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\GambarSoal;
use App\Support\TampilanSekolah;
use App\Support\TandaTangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Operator mengatur tampilan sekolahnya sendiri, keputusan pemilik produk
// 30 September 2026. Ada di kelompok /operator, jadi ikut hanya bisa dibaca
// saat masa berlangganan sekolah habis. Layarnya ada di PengaturanController
// sejak 4 Oktober 2026, jadi di sini tinggal yang menyimpan.
class TampilanController extends Controller
{
    // Aturan 6: kata gagal dan error tidak boleh muncul di layar siswa. Satu
    // siswa yang membacanya membuat satu ruangan ikut panik, siapapun yang
    // menulisnya. Kegagalan dan digagalkan ikut tertolak dengan sengaja.
    private const TANPA_KATA_PANIK = 'not_regex:/gagal|error/i';

    public function update(Request $request): RedirectResponse
    {
        $isian = $request->validate([
            'warna' => ['required', Rule::in(array_keys(TampilanSekolah::WARNA))],
            'nama_aplikasi' => ['nullable', 'string', 'max:40'],
            'sebutan_uts' => ['nullable', 'string', 'max:30'],
            'sebutan_uas' => ['nullable', 'string', 'max:30'],
            'nama_lengkap_uts' => ['nullable', 'string', 'max:40'],
            'nama_lengkap_uas' => ['nullable', 'string', 'max:40'],
            'sebutan_nomor_kepala' => ['nullable', Rule::in(TampilanSekolah::SEBUTAN_NOMOR_KEPALA)],
            'pesan_masuk' => ['nullable', 'string', 'max:300', self::TANPA_KATA_PANIK],
            'tata_tertib' => ['nullable', 'string', 'max:400', self::TANPA_KATA_PANIK],
            'pesan_selesai' => ['nullable', 'string', 'max:300', self::TANPA_KATA_PANIK],
            // Ruang di kartu ujian sempit, dua kartu sebaris di kertas A4.
            'catatan_kartu' => ['nullable', 'string', 'max:150', self::TANPA_KATA_PANIK],
            'pesan_guru' => ['nullable', 'string', 'max:500'],
            'kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'kota' => ['nullable', 'string', 'max:50'],
        ], [
            'not_regex' => 'Ganti kata gagal atau error. Kata itu membuat siswa panik saat ujian.',
        ]);

        // Isian kosong tidak disimpan, jadi kembali ke nilai bawaan di
        // TampilanSekolah::BAWAAN. Kedua logo dan tanda tangan punya alamatnya
        // sendiri dan dibawa apa adanya.
        $sekolah = $request->user()->sekolah;
        $sekolah->update(['tampilan' => [
            ...Arr::only($sekolah->tampilan, ['logo', 'logo_kedua', 'ttd_kepala']),
            ...array_filter($isian, fn ($nilai) => $nilai !== null),
        ]]);

        return back()->with('berhasil', 'Tampilan sekolah sudah disimpan.');
    }

    // Logo dikirim sendiri begitu dipilih, terpisah dari isian lain, supaya
    // pratinjaunya langsung berganti tanpa menunggu tombol simpan.
    public function logo(Request $request): RedirectResponse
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
    public function logoKedua(Request $request): RedirectResponse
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
    public function tandaTangan(Request $request): RedirectResponse
    {
        $request->validate(
            ['ttd' => ['required', ...GambarSoal::ATURAN]],
            ['ttd.dimensions' => GambarSoal::PESAN_SISI],
        );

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

    private function pasang(Request $request, string $kunci): RedirectResponse
    {
        $request->validate(
            ['logo' => ['required', ...GambarSoal::ATURAN]],
            ['logo.dimensions' => GambarSoal::PESAN_SISI],
        );

        TampilanSekolah::simpanLogo($request->user()->sekolah, $request->file('logo'), $kunci);

        return back()->with('berhasil', 'Logo sudah dipasang.');
    }
}
