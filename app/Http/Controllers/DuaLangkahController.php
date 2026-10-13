<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\JejakSuperadminPencatat;
use App\Support\KodeDuaLangkah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Kode 6 angka dari HP untuk superadmin, keputusan pemilik produk 13 Oktober
// 2026. Superadmin bisa memperpanjang semua sekolah dan masuk sebagai operator
// mana pun, jadi kata sandi saja terlalu tipis. Kalau HP hilang, kodenya
// dimatikan dari server lewat ujian:matikan-dua-langkah.
class DuaLangkahController extends Controller
{
    public const SESI = 'menunggu_kode';

    public const BATAS_DETIK = 300;

    // Dipanggil LoginController sesudah kata sandinya cocok. Belum masuk,
    // hanya diingat di sesi sampai kodenya diketik.
    public static function tunggu(Request $request, Pengguna $pengguna): RedirectResponse
    {
        Auth::logout();
        $request->session()->regenerate();
        $request->session()->put(self::SESI, ['id' => $pengguna->id, 'sampai' => now()->getTimestamp() + self::BATAS_DETIK]);

        return redirect('/masuk/kode');
    }

    public function minta(Request $request): Response|RedirectResponse
    {
        return $this->menunggu($request)
            ? Inertia::render('MasukKode')
            : redirect('/masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $kode = $request->validate(['kode' => ['required', 'digits:6']], [], ['kode' => 'kode'])['kode'];
        $pengguna = $this->menunggu($request);

        if ($pengguna === null) {
            return redirect('/masuk')->with('pesan', 'Waktunya habis. Masuk lagi dari awal.');
        }

        if (! $this->pakai($pengguna, KodeDuaLangkah::langkahCocok($pengguna->dua_langkah_rahasia, $kode, $pengguna->dua_langkah_terakhir))) {
            throw ValidationException::withMessages(['kode' => 'Kode belum cocok. Ketik kode yang sedang tampil di HP.']);
        }

        $request->session()->forget(self::SESI);
        Auth::login($pengguna);
        $request->session()->regenerate();
        $pengguna->forceFill(['terakhir_masuk_pada' => now()])->save();

        return redirect()->route($pengguna->peran->beranda());
    }

    public function siapkan(Request $request): Response|RedirectResponse
    {
        if ($request->user()->dua_langkah_rahasia !== null) {
            return redirect('/superadmin');
        }

        // Rahasia calon di sesi sampai kodenya terbukti cocok, supaya memuat
        // ulang halaman tidak membuat QR baru yang sudah dipindai tidak berlaku.
        $rahasia = $request->session()->get('calon_dua_langkah') ?? KodeDuaLangkah::rahasiaBaru();
        $request->session()->put('calon_dua_langkah', $rahasia);

        return Inertia::render('Superadmin/DuaLangkah', [
            'rahasia' => $rahasia,
            'alamat' => KodeDuaLangkah::alamat($rahasia, $request->user()->identitas),
        ]);
    }

    public function nyalakan(Request $request): RedirectResponse
    {
        $kode = $request->validate(['kode' => ['required', 'digits:6']], [], ['kode' => 'kode'])['kode'];
        $rahasia = $request->session()->get('calon_dua_langkah');
        $langkah = $rahasia ? KodeDuaLangkah::langkahCocok($rahasia, $kode) : null;

        if ($langkah === null) {
            throw ValidationException::withMessages(['kode' => 'Kode belum cocok. Ketik kode yang sedang tampil di HP.']);
        }

        $request->user()->forceFill([
            'dua_langkah_rahasia' => $rahasia,
            'dua_langkah_terakhir' => $langkah,
        ])->save();
        $request->session()->forget('calon_dua_langkah');

        JejakSuperadminPencatat::catat($request, 'dua_langkah_dinyalakan', 'Kode dari HP dinyalakan.');

        return redirect('/superadmin')->with('berhasil', 'Kode dari HP sudah menyala.');
    }

    private function menunggu(Request $request): ?Pengguna
    {
        $tunggu = $request->session()->get(self::SESI);

        if ($tunggu === null || $tunggu['sampai'] < now()->getTimestamp()) {
            return null;
        }

        return Pengguna::where('peran', Peran::Superadmin)
            ->where('aktif', true)
            ->whereNotNull('dua_langkah_rahasia')
            ->find($tunggu['id']);
    }

    // Dicatat dengan syarat langkahnya masih lebih baru, dalam satu
    // pernyataan, supaya dua kiriman bersamaan dengan kode yang sama tidak
    // sama sama lolos.
    private function pakai(Pengguna $pengguna, ?int $langkah): bool
    {
        return $langkah !== null && Pengguna::whereKey($pengguna->id)
            ->where(fn ($isi) => $isi->whereNull('dua_langkah_terakhir')->orWhere('dua_langkah_terakhir', '<', $langkah))
            ->update(['dua_langkah_terakhir' => $langkah]) === 1;
    }
}
