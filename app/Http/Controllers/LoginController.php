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
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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

    // Satu sekolah keluar lewat satu IP, jadi jeda yang dikunci username dan
    // IP bisa dipakai teman satu wifi untuk menahan akun orang lain. Perangkat
    // yang pernah berhasil masuk ke satu akun diberi kuki penanda, dan gagal
    // masuk dari perangkat itu dihitung terpisah. Kukinya dikunci Laravel,
    // jadi tidak bisa dipalsukan. Audit keamanan November 2026.
    private const KUKI = 'perangkat_masuk';

    private const KUKI_MAKS_AKUN = 20;

    private const UMUR_KUKI_MENIT = 525600;

    // Tiap gagal masuk menahan satu proses server sekitar 0,4 detik, dan
    // username yang berganti tiap kali tidak pernah kena jeda. Lebih dari ini
    // per menit dari satu IP ditolak sebelum kata sandi dicocokkan. Perangkat
    // yang dikenal akunnya tidak ikut dihitung, supaya banjir dari wifi
    // sekolah tidak menahan HP siswa yang pernah masuk. Angka 100 pilihan
    // pemilik produk 11 November 2026.
    private const BATAS_GAGAL_IP = 100;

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

        // Sekolah latihan punya alamat masuknya sendiri, jadi tidak pernah
        // menambah pilihan di layar masuk sekolah sungguhan.
        $sekolah = Sekolah::sungguhan()->where('aktif', true)->orderBy('nama')->get(['id', 'nama']);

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

        $perangkat = $this->perangkat($request);
        $sidik = sha1(mb_strtolower($isian['identitas']));
        $dikenal = in_array($sidik, $perangkat['akun'], true);
        $kunciIp = $dikenal ? null : 'masuk-ip:'.sha1((string) $request->ip());

        if ($kunciIp !== null && RateLimiter::tooManyAttempts($kunciIp, self::BATAS_GAGAL_IP)) {
            throw ValidationException::withMessages([
                'identitas' => 'Terlalu banyak percobaan masuk dari jaringan ini. Tunggu '.RateLimiter::availableIn($kunciIp).' detik lalu coba lagi.',
            ]);
        }

        $kunci = $this->kunci($isian['identitas'], $dikenal ? 'perangkat:'.$perangkat['id'] : $request->ip());

        // Satu percobaan per username dan IP pada satu waktu. Tanpa pemesanan
        // ini permintaan yang tiba bersamaan sama sama lolos jeda sebelum
        // kegagalan pertama sempat dicatat. Cache::add di PostgreSQL satu
        // pernyataan insertOrIgnore, jadi atomik. Audit November 2026.
        if (! Cache::add($kunci.':sedang', 1, 10)) {
            throw ValidationException::withMessages([
                'identitas' => 'Tunggu sebentar lalu coba lagi.',
            ]);
        }

        try {
            return $this->cobaMasuk($request, $isian, $kunci, $kunciIp, $perangkat, $sidik);
        } finally {
            Cache::forget($kunci.':sedang');
        }
    }

    private function cobaMasuk(Request $request, array $isian, string $kunci, ?string $kunciIp, array $perangkat, string $sidik): RedirectResponse
    {
        if ($detik = $this->sisaJeda($kunci)) {
            throw ValidationException::withMessages([
                'identitas' => "Tunggu {$detik} detik lalu coba lagi.",
            ]);
        }

        // Tanpa sekolah_id hanya sekolah sungguhan. Akun latihan selalu masuk
        // lewat alamat sekolah latihannya, yang mengirim sekolah_id.
        $sekolah = Sekolah::where('aktif', true)
            ->when(
                $isian['sekolah_id'] ?? null,
                fn ($isi, $id) => $isi->whereKey($id),
                fn ($isi) => $isi->sungguhan(),
            )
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

            if ($kunciIp !== null) {
                RateLimiter::hit($kunciIp, 60);
            }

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

        $this->ingatPerangkat($perangkat, $sidik);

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

        // Sesudah invalidate, karena tandanya disimpan di sesi yang baru.
        // PC lab dipakai bergantian, dan tanpa ini tombol Kembali menampilkan
        // halaman orang sebelumnya dari riwayat browser.
        Inertia::clearHistory();

        return redirect($sekolah ? TampilanSekolah::alamatMasuk($sekolah) : route('masuk'));
    }

    // Isi kuki yang rusak atau belum ada dianggap perangkat baru.
    private function perangkat(Request $request): array
    {
        $isi = json_decode((string) $request->cookie(self::KUKI), true);

        if (is_array($isi) && is_string($isi['id'] ?? null) && is_array($isi['akun'] ?? null)) {
            return ['id' => $isi['id'], 'akun' => array_values(array_filter($isi['akun'], 'is_string'))];
        }

        return ['id' => Str::random(40), 'akun' => []];
    }

    // Akun terakhir di depan. PC lab dipakai bergantian, jadi daftarnya
    // dibatasi supaya kukinya tidak tumbuh terus.
    private function ingatPerangkat(array $perangkat, string $sidik): void
    {
        $akun = array_slice([$sidik, ...array_diff($perangkat['akun'], [$sidik])], 0, self::KUKI_MAKS_AKUN);

        Cookie::queue(self::KUKI, json_encode(['id' => $perangkat['id'], 'akun' => $akun]), self::UMUR_KUKI_MENIT);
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
        Cache::add($kunci, 0, self::UMUR_CATATAN);
        $gagal = (int) Cache::increment($kunci);
        $jeda = self::JEDA[min($gagal, count(self::JEDA) - 1)];

        if ($jeda > 0) {
            Cache::put($kunci.':boleh', now()->addSeconds($jeda)->getTimestamp(), self::UMUR_CATATAN);
        }
    }
}
