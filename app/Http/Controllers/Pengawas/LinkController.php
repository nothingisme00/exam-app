<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\KlaimLinkRequest;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\BukaRuang;
use App\Support\LinkPengawas;
use App\Support\WewenangPengawas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// Satu link per ruang, dikirim operator lewat WhatsApp. Pembukanya mengetik
// nama, lalu dibuatkan akun peran pengawas yang hanya memegang ruang itu,
// supaya namanya tercatat di setiap tindakan.
//
// Link berfungsi seperti kunci, karena pemegangnya bisa melihat token dan
// menandai hadir. Karena itu ia hanya berlaku di jam tugas, terkunci di HP
// pertama yang membukanya, dan mati begitu operator menggantinya.
class LinkController extends Controller
{
    // Dipakai juga link bersama di JagaController, supaya HP yang sama
    // dikenali lewat pintu manapun.
    public const KUKI = 'perangkat_pengawas';

    public const UMUR_KUKI_MENIT = 60 * 24;

    public function buka(Request $request, string $kunci): Response|RedirectResponse
    {
        $sesi = SesiUjian::where('kunci_pengawas', $kunci)->first();
        $orang = $request->user();

        // Operator yang mengecek linknya sendiri tidak boleh mengunci link itu
        // ke laptopnya, kalau tidak pengawas aslinya justru ditolak.
        if ($sesi !== null && $orang?->peran === Peran::Operator
            && $orang->sekolah_id === $sesi->tahunAjaran->sekolah_id) {
            return redirect('/pengawas/sesi/'.$sesi->id);
        }

        $halangan = $this->halangan($request, $sesi);

        if ($halangan !== null) {
            return $this->halaman($halangan, $sesi, $kunci);
        }

        // Kuki cocok berarti HP yang sama. Ini jalan pulang kalau sesi masuk
        // pengawas sudah habis di tengah ujian.
        if ($this->sudahDibuka($sesi)) {
            return $this->masukkan($request, $sesi, null);
        }

        return $this->halaman('isi_nama', $sesi, $kunci);
    }

    public function klaim(KlaimLinkRequest $request, string $kunci): RedirectResponse
    {
        $isian = $request->validated();

        $perangkat = $request->cookie(self::KUKI) ?: Str::random(40);

        // Dikunci per baris supaya dua HP yang menekan bersamaan tidak sama
        // sama menjadi pengawas ruang itu.
        $sesi = DB::transaction(function () use ($request, $kunci, $isian, $perangkat) {
            $sesi = SesiUjian::where('kunci_pengawas', $kunci)->lockForUpdate()->first();

            if ($this->halangan($request, $sesi) !== null) {
                return null;
            }

            if (! $this->sudahDibuka($sesi)) {
                $pengawas = Pengguna::create([
                    'sekolah_id' => $sesi->tahunAjaran->sekolah_id,
                    'peran' => Peran::Pengawas,
                    'nama' => trim($isian['nama']),
                    'identitas' => 'pengawas-'.Str::lower(Str::random(12)),
                    'kata_sandi' => Str::random(40),
                ]);

                $sesi->forceFill([
                    'pengawas_id' => $pengawas->id,
                    'perangkat_pengawas' => self::sidik($perangkat),
                ])->save();
            }

            return $sesi;
        });

        // Halangan ditampilkan ulang oleh halaman link itu sendiri.
        if ($sesi === null) {
            return redirect(LinkPengawas::ruang($kunci));
        }

        return $this->masukkan($request, $sesi, $perangkat);
    }

    private function halangan(Request $request, ?SesiUjian $sesi): ?string
    {
        if ($sesi === null) {
            return 'mati';
        }

        // Operator mematikan mode pengawas. Data linknya tidak dihapus, jadi
        // link yang sama berlaku lagi begitu mode pengawas dinyalakan.
        if (! $sesi->tahunAjaran->sekolah->pakaiPengawas()) {
            return 'tanpa_pengawas';
        }

        $hpSama = $this->sudahDibuka($sesi)
            && hash_equals($sesi->perangkat_pengawas, self::sidik($request->cookie(self::KUKI)));

        // HP yang memegang ruang ini boleh kembali sampai ruangnya tertutup
        // sendiri, supaya sempat menekan Tutup sesi sesudah jam selesai. HP
        // lain dan link yang belum dibuka berhenti di akhir tugas.
        $akhir = $hpSama ? WewenangPengawas::akhirPegang($sesi) : WewenangPengawas::akhirTugas($sesi);

        if ($sesi->status === 'ditutup' || now()->gt($akhir)) {
            return 'selesai';
        }

        if (! WewenangPengawas::dalamJamTugas($sesi, pemegang: $hpSama)) {
            return 'belum_jamnya';
        }

        if ($this->sudahDibuka($sesi) && ! $hpSama) {
            return 'hp_lain';
        }

        return null;
    }

    private function sudahDibuka(SesiUjian $sesi): bool
    {
        return $sesi->perangkat_pengawas !== null && $sesi->pengawas_id !== null;
    }

    private function masukkan(Request $request, SesiUjian $sesi, ?string $perangkat): RedirectResponse
    {
        $pengawas = $sesi->pengawas()->firstOrFail();

        // Pengawas yang membuka linknya lagi selagi masih masuk tidak
        // dimasukkan ulang, sama dengan lembar jaga. Dulu nomor sesinya selalu
        // diganti, dan papan pantau di tab lain yang sedang bertanya bisa ikut
        // terputus. 22 November 2026.
        if (! $request->user()?->is($pengawas)) {
            Auth::login($pengawas);
            $request->session()->regenerate();
        }

        $balik = redirect('/pengawas/sesi/'.$sesi->id);

        return $perangkat === null ? $balik : $balik->withCookie(cookie(self::KUKI, $perangkat, self::UMUR_KUKI_MENIT));
    }

    private function halaman(string $keadaan, ?SesiUjian $sesi, string $kunci): Response
    {
        return Inertia::render('Pengawas/Masuk', [
            'keadaan' => $keadaan,
            'alamat' => LinkPengawas::ruang($kunci),
            'sesi' => $sesi === null ? null : [
                'nama' => $sesi->nama,
                'ruangan' => $sesi->ruangan,
                'mulai' => $sesi->jadwal_mulai->translatedFormat('j F Y, H:i'),
                'selesai' => $sesi->jadwal_selesai->translatedFormat('H:i'),
                'bisa_dibuka' => $sesi->jadwal_mulai->copy()
                    ->subMinutes(WewenangPengawas::JEDA_SEBELUM_MULAI_MENIT)
                    ->translatedFormat('H:i'),
                // Jam Buka sesi di papan pantau, ditulis terpisah dari jam link
                // bisa dibuka. 1 Desember 2026.
                'token_mulai' => BukaRuang::bisaDibukaMulai($sesi)->format('H:i'),
            ],
        ]);
    }

    public static function sidik(?string $perangkat): string
    {
        return hash('sha256', (string) $perangkat);
    }
}
