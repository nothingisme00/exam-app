<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Http\Middleware\WajibDuaLangkah;
use App\Models\Pengguna;
use App\Support\JejakSuperadminPencatat;
use App\Support\KodeDuaLangkah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Kode 6 angka dari HP untuk superadmin, keputusan pemilik produk 13 Oktober
// 2026. Superadmin bisa memperpanjang semua sekolah dan masuk sebagai operator
// mana pun, jadi kata sandi saja terlalu tipis. Kalau HP hilang, kodenya
// dimatikan dari server lewat ujian:matikan-dua-langkah. Kode cadangan
// sekali pakai menyusul di hari yang sama, supaya HP yang hilang tidak
// langsung berarti harus membuka server.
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

    // Satu isian untuk dua macam kode: 6 angka berarti kode dari HP, selain
    // itu dibaca sebagai kode cadangan.
    public function masuk(Request $request): RedirectResponse
    {
        $kode = $request->validate(['kode' => ['required', 'string', 'max:20']], [], ['kode' => 'kode'])['kode'];
        $pengguna = $this->menunggu($request);

        if ($pengguna === null) {
            return redirect('/masuk')->with('pesan', 'Waktunya habis. Masuk lagi dari awal.');
        }

        $cadangan = preg_match('/^\d{6}$/', $kode) !== 1;

        if ($cadangan && ! $this->pakaiCadangan($pengguna, $kode)) {
            throw ValidationException::withMessages(['kode' => 'Kode cadangan belum cocok atau sudah pernah dipakai.']);
        }

        if (! $cadangan && ! $this->pakai($pengguna, KodeDuaLangkah::langkahCocok($pengguna->dua_langkah_rahasia, $kode, $pengguna->dua_langkah_terakhir))) {
            throw ValidationException::withMessages(['kode' => 'Kode belum cocok. Ketik kode yang sedang tampil di HP.']);
        }

        $request->session()->forget(self::SESI);
        Auth::login($pengguna);
        $request->session()->regenerate();
        $request->session()->put(WajibDuaLangkah::SESI, KodeDuaLangkah::sidikSesi($pengguna->dua_langkah_rahasia));
        $pengguna->forceFill(['terakhir_masuk_pada' => now()])->save();

        $tujuan = redirect()->route($pengguna->peran->beranda());

        if (! $cadangan) {
            return $tujuan;
        }

        $sisa = count($pengguna->fresh()->dua_langkah_cadangan ?? []);
        JejakSuperadminPencatat::catat($request, 'kode_cadangan_dipakai', "Masuk memakai kode cadangan. Sisa {$sisa}.");

        return $tujuan->with('pesan', $sisa > 2
            ? "Kode cadangan terpakai. Sisa {$sisa}."
            : "Kode cadangan terpakai. Sisa {$sisa}. Buat kode baru di Pengaturan.");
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
        // Sesi lama yang masih memegang rahasia calon tidak boleh menimpa kode
        // yang sudah dinyalakan pemiliknya di perangkat lain.
        if ($request->user()->dua_langkah_rahasia !== null) {
            return redirect('/superadmin');
        }

        $kode = $request->validate(['kode' => ['required', 'digits:6']], [], ['kode' => 'kode'])['kode'];
        $rahasia = $request->session()->get('calon_dua_langkah');
        $langkah = $rahasia ? KodeDuaLangkah::langkahCocok($rahasia, $kode) : null;

        if ($langkah === null) {
            throw ValidationException::withMessages(['kode' => 'Kode belum cocok. Ketik kode yang sedang tampil di HP.']);
        }

        $kodeCadangan = KodeDuaLangkah::cadanganBaru();

        $request->user()->forceFill([
            'dua_langkah_rahasia' => $rahasia,
            'dua_langkah_terakhir' => $langkah,
            'dua_langkah_cadangan' => array_map(KodeDuaLangkah::sidikCadangan(...), $kodeCadangan),
        ])->save();
        $request->session()->forget('calon_dua_langkah');
        $request->session()->regenerate();
        $request->session()->put(WajibDuaLangkah::SESI, KodeDuaLangkah::sidikSesi($rahasia));
        KodeDuaLangkah::hapusSesiLain($request->user()->id, $request->session()->getId());

        JejakSuperadminPencatat::catat($request, 'dua_langkah_dinyalakan', 'Kode dari HP dinyalakan.');

        return redirect('/superadmin/dua-langkah/cadangan')->with('kode_cadangan', $kodeCadangan);
    }

    // Kode aslinya hanya ada di flash sesi untuk satu permintaan ini. Memuat
    // ulang halaman tidak menampilkannya lagi, karena yang tersimpan tinggal
    // sidiknya.
    public function cadangan(Request $request): Response|RedirectResponse
    {
        $kode = $request->session()->get('kode_cadangan');

        return $kode
            ? Inertia::render('Superadmin/KodeCadangan', ['kode' => $kode])
            : redirect('/superadmin/pengaturan');
    }

    // Kode lama langsung tidak berlaku, termasuk yang belum dipakai.
    public function buatCadangan(Request $request): RedirectResponse
    {
        if ($request->user()->dua_langkah_rahasia === null) {
            return redirect('/superadmin/dua-langkah');
        }

        $kode = KodeDuaLangkah::cadanganBaru();

        $request->user()->forceFill([
            'dua_langkah_cadangan' => array_map(KodeDuaLangkah::sidikCadangan(...), $kode),
        ])->save();

        JejakSuperadminPencatat::catat($request, 'kode_cadangan_dibuat', 'Kode cadangan baru dibuat.');

        return redirect('/superadmin/dua-langkah/cadangan')->with('kode_cadangan', $kode);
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

    // Dicoret dari larik dalam satu pernyataan bersyarat, dengan alasan yang
    // sama dengan pakai.
    private function pakaiCadangan(Pengguna $pengguna, string $kode): bool
    {
        $sidik = KodeDuaLangkah::sidikCadangan($kode);

        return DB::update(
            'update pengguna set dua_langkah_cadangan = dua_langkah_cadangan - ?::text, updated_at = now()
             where id = ? and dua_langkah_cadangan @> jsonb_build_array(?::text)',
            [$sidik, $pengguna->id, $sidik],
        ) === 1;
    }
}
