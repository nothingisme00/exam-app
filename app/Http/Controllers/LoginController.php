<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\BatasAkun;
use App\Support\TampilanSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Satu pintu masuk untuk semua peran. Semua mengetik username di kolom
// identitas. Username siswa dan guru dibuat sistem sejak 3 Oktober 2026.
class LoginController extends Controller
{
    // Jeda dalam detik menurut jumlah kegagalan berturut turut. Dua kegagalan
    // pertama tidak diberi jeda supaya salah ketik biasa tidak menghukum siapapun.
    private const JEDA = [0, 0, 5, 10, 20, 40, 60];

    private const UMUR_CATATAN = 900;

    // Alamat sekolah seperti /gim sudah menunjuk satu sekolah, jadi pilihan
    // sekolah tidak perlu muncul. Pengikatannya di routes/web.php.
    public function create(Request $request, ?Sekolah $sekolahMasuk = null): Response
    {
        // Petunjuk di bawah kotak isian, bisa diganti operator sekolah.
        $petunjuk = TampilanSekolah::isi(TampilanSekolah::tamu($request))['pesan_masuk'];

        if ($sekolahMasuk !== null) {
            return Inertia::render('Masuk', [
                'sekolah' => [],
                'sekolahId' => $sekolahMasuk->id,
                'petunjuk' => $petunjuk,
            ]);
        }

        $sekolah = Sekolah::where('aktif', true)->orderBy('nama')->get(['id', 'nama']);

        return Inertia::render('Masuk', [
            // Pilihan sekolah hanya muncul kalau memang ada lebih dari satu.
            // Di sekolah tunggal, layar masuk siswa tidak boleh bertambah
            // satu langkahpun.
            'sekolah' => $sekolah->count() > 1 ? $sekolah->all() : [],
            'petunjuk' => $petunjuk,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $request->validate([
            'identitas' => ['required', ...BatasAkun::username()],
            'kata_sandi' => ['required', ...BatasAkun::kataSandi()],
            'sekolah_id' => ['nullable', 'integer'],
        ], BatasAkun::pesan('identitas', 'kata_sandi'), [
            'identitas' => 'username',
            'kata_sandi' => 'kata sandi',
        ]);

        $kunci = $this->kunci($isian['identitas'], $request->ip());

        if ($detik = $this->sisaJeda($kunci)) {
            throw ValidationException::withMessages([
                'identitas' => "Tunggu {$detik} detik lalu coba lagi.",
            ]);
        }

        $sekolah = Sekolah::where('aktif', true)
            ->when($isian['sekolah_id'] ?? null, fn ($isi, $id) => $isi->whereKey($id))
            ->orderBy('nama')
            ->first();

        $masuk = $sekolah !== null && Auth::attempt([
            'identitas' => $isian['identitas'],
            'sekolah_id' => $sekolah->id,
            'aktif' => true,
            'password' => $isian['kata_sandi'],
        ]);

        // Superadmin bukan warga sekolah manapun, jadi dicoba terpisah.
        // Urutannya sesudah, supaya percobaan pertama tetap milik warga
        // sekolah yang jumlahnya jauh lebih banyak.
        if (! $masuk) {
            $masuk = Auth::attempt([
                'identitas' => $isian['identitas'],
                'sekolah_id' => null,
                'aktif' => true,
                'password' => $isian['kata_sandi'],
            ]);
        }

        if (! $masuk) {
            $this->catatGagal($kunci);

            // Yang mengetik angka saja hampir pasti masih memakai NISN atau
            // NIP. Pesannya tidak membaca database, jadi tidak membocorkan
            // apakah nomor itu terdaftar.
            throw ValidationException::withMessages([
                'identitas' => ctype_digit($isian['identitas'])
                    ? 'Masuk memakai username, misalnya hkrt48217. NISN dan NIP tidak dipakai untuk masuk.'
                    : 'Username atau kata sandi belum cocok. Periksa lagi lalu coba sekali lagi.',
            ]);
        }

        Cache::forget($kunci);
        Cache::forget($kunci.':boleh');

        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();

        // Superadmin yang sudah menyalakan kode dari HP belum benar benar
        // masuk sampai kodenya diketik. Yang belum menyalakan masuk biasa,
        // lalu middleware dua-langkah menyuruhnya menyalakan.
        if ($pengguna->peran === Peran::Superadmin
            && config('app.superadmin_dua_langkah')
            && $pengguna->dua_langkah_rahasia !== null) {
            return DuaLangkahController::tunggu($request, $pengguna);
        }

        $request->session()->regenerate();
        $pengguna->forceFill(['terakhir_masuk_pada' => now()])->save();

        // HP guru diingat supaya username dan kata sandi hanya diketik lagi
        // saat ganti perangkat, keputusan pemilik produk 3 Oktober 2026.
        // Siswa sengaja tidak, karena PC lab dipakai bergantian.
        if ($pengguna->peran === Peran::Guru) {
            Auth::login($pengguna, remember: true);
        }

        return redirect()->route($pengguna->peran->beranda());
    }

    // Kembali ke alamat masuk sekolahnya sendiri, karena PC lab dipakai
    // bergantian oleh siswa sekolah yang sama.
    public function destroy(Request $request): RedirectResponse
    {
        $sekolah = $request->user()->sekolah;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($sekolah ? TampilanSekolah::alamatMasuk($sekolah) : route('masuk'));
    }

    private function kunci(string $identitas, ?string $ip): string
    {
        return 'masuk:'.sha1(mb_strtolower($identitas).'|'.$ip);
    }

    // Yang disimpan angka detik, bukan objek waktu. Laravel 13 menolak
    // membuka kembali objek apapun dari cache lewat cache.serializable_classes,
    // supaya kunci aplikasi yang bocor tidak bisa dipakai menjalankan kode
    // lewat rantai objek. Menyimpan angka membuat aturan itu tidak perlu
    // dilonggarkan.
    private function sisaJeda(string $kunci): int
    {
        $bolehPada = (int) Cache::get($kunci.':boleh', 0);

        return max(0, $bolehPada - now()->getTimestamp());
    }

    // Jeda makin panjang, tetapi akun tidak pernah dibekukan. Pembekuan akun
    // membuka jalan untuk menyabotase akun orang lain di pagi hari ujian.
    private function catatGagal(string $kunci): void
    {
        $gagal = (int) Cache::get($kunci, 0) + 1;
        $jeda = self::JEDA[min($gagal, count(self::JEDA) - 1)];

        Cache::put($kunci, $gagal, self::UMUR_CATATAN);

        if ($jeda > 0) {
            Cache::put($kunci.':boleh', now()->addSeconds($jeda)->getTimestamp(), self::UMUR_CATATAN);
        }
    }
}
